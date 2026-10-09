<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceMaterial;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\PrintingInventoryDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private function material(string $unit = 'lembar'): Material
    {
        return Material::create(['code' => 'B-'.uniqid(), 'name' => 'Kertas simulasi', 'unit' => $unit, 'is_active' => true, 'minimum_stock' => 10]);
    }

    private function admin(): User
    {
        $a = User::factory()->create(['role' => 'admin']);
        $this->actingAs($a);

        return $a;
    }

    private function payload(string $type = 'incoming', string $qty = '100'): array
    {
        return ['type' => $type, 'quantity' => $qty, 'submission_key' => (string) Str::uuid(), 'occurred_on' => now()->timezone('Asia/Jakarta')->toDateString(), 'note' => 'Transaksi simulasi'];
    }

    private function order(): Order
    {
        $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
        $s = Service::create(['code' => 'S-'.uniqid(), 'name' => 'Cetak', 'unit' => 'pcs', 'base_price' => 1000, 'minimum_quantity' => 1, 'is_active' => true]);
        $this->post('/pelanggan/orders', ['service_id' => $s->id, 'quantity' => 20, 'design_mode' => 'assistance', 'customer_notes' => 'Simulasi', 'delivery_method' => 'pickup'])->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    public function test_receipts_adjustments_and_replays_keep_exact_balances_and_history(): void
    {
        $this->admin();
        $m = $this->material('m2');
        $d = $this->payload('opening', '10,125');
        $this->post('/admin/inventory/'.$m->id, $d)->assertSessionHasNoErrors();
        $this->post('/admin/inventory/'.$m->id, $d)->assertSessionHasNoErrors();
        $this->assertSame('10.1250', $m->fresh()->stock);
        $this->assertSame(1, $m->movements()->count());
        $this->post('/admin/inventory/'.$m->id, $this->payload('opening'))->assertSessionHasErrors('type');
        $this->post('/admin/inventory/'.$m->id, $this->payload('adjustment_out', '0.125'))->assertSessionHasNoErrors();
        $this->assertSame('10.0000', $m->fresh()->stock);
        $this->get('/admin/inventory?level=low')->assertOk()->assertSee($m->name);
        $this->get('/admin/inventory/'.$m->id)->assertOk()->assertSee('Riwayat kartu stok');
    }

    public function test_actual_usage_and_waste_are_atomic_and_trace_order(): void
    {
        $order = $this->order();
        $this->admin();
        $m = $this->material();
        $this->post('/admin/inventory/'.$m->id, $this->payload())->assertSessionHasNoErrors();
        $d = $this->payload('usage', '20') + ['order_id' => $order->id, 'waste' => '5'];
        $this->post('/admin/inventory/'.$m->id.'/usage', $d)->assertSessionHasErrors('order_id');
        $order->update(['status' => 'processing']);
        $this->post('/admin/inventory/'.$m->id.'/usage', $d)->assertSessionHasNoErrors();
        $this->post('/admin/inventory/'.$m->id.'/usage', $d)->assertSessionHasNoErrors();
        $this->assertSame('75.0000', $m->fresh()->stock);
        $row = $order->stockMovements()->firstOrFail();
        $this->assertSame('5.0000', $row->waste);
        $this->assertSame('-25.0000', $row->delta);
        $this->assertSame('lembar', $row->unit);
        $this->post('/admin/inventory/'.$m->id.'/usage', array_replace($d, ['submission_key' => (string) Str::uuid(), 'quantity' => 100]))->assertSessionHasErrors('quantity');
        $this->assertSame('75.0000', $m->fresh()->stock);
        $this->assertSame(1, $order->stockMovements()->count());
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertDontSee('Pemakaian bahan pesanan');
    }

    public function test_reversals_restore_usage_and_never_delete_or_double_reverse(): void
    {
        $this->admin();
        $m = $this->material();
        $this->post('/admin/inventory/'.$m->id, $this->payload())->assertSessionHasNoErrors();
        $this->post('/admin/inventory/'.$m->id, $this->payload('adjustment_out', '20'))->assertSessionHasNoErrors();
        $row = $m->movements()->latest('id')->first();
        $d = ['submission_key' => (string) Str::uuid(), 'note' => 'Jumlah salah, balik'];
        $this->post('/admin/stock-movements/'.$row->id.'/reverse', $d)->assertSessionHasNoErrors();
        $this->post('/admin/stock-movements/'.$row->id.'/reverse', $d)->assertSessionHasNoErrors();
        $this->assertSame('100.0000', $m->fresh()->stock);
        $this->assertSame(3, $m->movements()->count());
        $this->assertNotNull($row->fresh()->reversal);
        $this->post('/admin/stock-movements/'.$row->id.'/reverse', array_replace($d, ['submission_key' => (string) Str::uuid()]))->assertSessionHasErrors('note');
        $reverse = $row->fresh()->reversal;
        $this->post('/admin/stock-movements/'.$reverse->id.'/reverse', array_replace($d, ['submission_key' => (string) Str::uuid()]))->assertSessionHasErrors('note');
    }

    public function test_reversing_incoming_stock_cannot_make_balance_negative(): void
    {
        $this->admin();
        $m = $this->material();
        $this->post('/admin/inventory/'.$m->id, $this->payload())->assertSessionHasNoErrors();
        $incoming = $m->movements()->first();
        $this->post('/admin/inventory/'.$m->id, $this->payload('adjustment_out', '20'))->assertSessionHasNoErrors();
        $this->post('/admin/stock-movements/'.$incoming->id.'/reverse', ['submission_key' => (string) Str::uuid(), 'note' => 'Batalkan penerimaan'])->assertSessionHasErrors('quantity');
        $this->assertSame('80.0000', $m->fresh()->stock);
    }

    public function test_unit_history_cannot_change_and_stock_cannot_be_injected_via_master(): void
    {
        $this->admin();
        $m = $this->material();
        $this->post('/admin/inventory/'.$m->id, $this->payload())->assertSessionHasNoErrors();
        $d = ['code' => $m->code, 'name' => $m->name, 'unit' => 'kg', 'is_active' => 1, 'stock' => 999, 'minimum_stock' => 10];
        $this->put('/admin/materials/'.$m->id, $d)->assertSessionHasErrors('unit');
        $this->put('/admin/materials/'.$m->id, array_replace($d, ['unit' => 'lembar']))->assertSessionHasNoErrors();
        $this->assertSame('100.0000', $m->fresh()->stock);
        $this->assertSame('lembar', $m->fresh()->unit);
    }

    public function test_access_is_admin_write_manager_read_and_customer_denied(): void
    {
        $m = $this->material();
        $this->actingAs(User::factory()->create(['role' => 'manajer']));
        $this->get('/manajer/inventory')->assertOk();
        $this->get('/manajer/inventory/'.$m->id)->assertOk();
        $this->post('/admin/inventory/'.$m->id, $this->payload())->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
        $this->get('/manajer/inventory')->assertForbidden();
        $this->get('/admin/inventory/'.$m->id)->assertForbidden();
        $this->post('/admin/inventory/'.$m->id, $this->payload())->assertForbidden();
        $this->post('/logout');
        $this->get('/admin/inventory')->assertRedirect('/login');
        $this->assertSame('0.0000', $m->fresh()->stock);
    }

    public function test_fractional_piece_future_date_and_inactive_material_are_rejected(): void
    {
        $this->admin();
        $m = $this->material();
        $this->post('/admin/inventory/'.$m->id, $this->payload('incoming', '0.5'))->assertSessionHasErrors('quantity');
        $this->post('/admin/inventory/'.$m->id, $this->payload('incoming', '1.00000'))->assertSessionHasErrors('quantity');
        $this->post('/admin/inventory/'.$m->id, array_replace($this->payload(), ['occurred_on' => now()->addDays(2)->toDateString()]))->assertSessionHasErrors('occurred_on');
        $m->update(['is_active' => false]);
        $this->post('/admin/inventory/'.$m->id, $this->payload())->assertSessionHasErrors('material_id');
        $this->assertSame(0, $m->movements()->count());
    }

    public function test_recipe_estimate_rounds_discrete_units_without_deducting_stock(): void
    {
        $order = $this->order();
        $this->admin();
        $m = $this->material();
        $this->post('/admin/services/'.$order->service_id.'/materials', ['material_id' => $m->id, 'basis' => 'quantity', 'factor' => '0,125', 'note' => 'Simulasi'])->assertSessionHasNoErrors();
        $this->assertSame('0.1250', ServiceMaterial::first()->factor);
        $order->update(['status' => 'processing']);
        $this->get('/admin/inventory/'.$m->id)->assertOk()->assertSee('data-estimate="3 lembar"', false);
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertDontSee('Perkiraan: 3 lembar');
        $this->assertSame('0.0000', $m->fresh()->stock);
        $this->assertSame(0, $m->movements()->count());
    }

    public function test_recipe_can_be_disabled_and_date_filters_work_without_from_date(): void
    {
        $order = $this->order();
        $this->admin();
        $m = $this->material();
        $this->post('/admin/services/'.$order->service_id.'/materials', ['material_id' => $m->id, 'basis' => 'quantity', 'factor' => '1'])->assertSessionHasNoErrors();
        $recipe = ServiceMaterial::firstOrFail();
        $order->update(['status' => 'processing']);
        $this->post('/admin/services/'.$order->service_id.'/materials/'.$recipe->id.'/status', ['is_active' => 0])->assertSessionHasNoErrors();
        $this->get('/admin/inventory/'.$m->id)->assertOk()->assertDontSee('data-estimate="20 lembar"', false);
        $this->post('/admin/services/'.$order->service_id.'/materials/'.$recipe->id.'/status', ['is_active' => 1])->assertSessionHasNoErrors();
        $this->get('/admin/inventory/'.$m->id)->assertOk()->assertSee('data-estimate="20 lembar"', false);
        $this->get('/admin/inventory/'.$m->id.'?to='.now()->timezone('Asia/Jakarta')->toDateString())->assertOk();
        $this->get('/admin/inventory/'.$m->id.'?from=2026-10-02&to=2026-10-01')->assertSessionHasErrors('to');
    }

    public function test_demo_seed_is_repeatable_and_preserves_modified_stock_and_names(): void
    {
        $this->app->instance('env', 'local');
        $this->admin();
        $this->app->instance('env', 'local');
        $this->seed(PrintingInventoryDemoSeeder::class);
        $this->app->instance('env', 'testing');
        $m = Material::where('code', 'SIM-BHN-NCR')->firstOrFail();
        $m->update(['name' => 'NCR yang diedit']);
        $this->post('/admin/inventory/'.$m->id, $this->payload('incoming', '10'))->assertSessionHasNoErrors();
        $count = StockMovement::count();
        $this->app->instance('env', 'local');
        $this->seed(PrintingInventoryDemoSeeder::class);
        $this->app->instance('env', 'testing');
        $this->assertSame($count, StockMovement::count());
        $this->assertSame('2010.0000', $m->fresh()->stock);
        $this->assertSame('NCR yang diedit', $m->fresh()->name);
        $this->assertSame(6, Service::where('code', 'like', 'SIM-LYN-%')->count());
    }
}
