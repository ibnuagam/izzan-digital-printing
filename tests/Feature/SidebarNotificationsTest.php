<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SidebarNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function order(): Order
    {
        $user = User::factory()->create(['role' => 'pelanggan']);
        $this->actingAs($user);
        $service = Service::create(['code' => 'B-'.uniqid(), 'name' => 'Cetak uji', 'unit' => 'pcs', 'base_price' => 1000, 'minimum_quantity' => 1, 'is_active' => true]);
        $this->post('/pelanggan/orders', ['service_id' => $service->id, 'quantity' => 1, 'design_mode' => 'assistance', 'customer_notes' => 'Uji', 'delivery_method' => 'pickup'])->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    private function message(Order $order, User $user): OrderMessage
    {
        return $order->messages()->create(['user_id' => $user->id, 'sender_role' => $user->role, 'body' => 'Pesan baru', 'submission_key' => (string) Str::uuid()]);
    }

    private function payment(Order $order, string $status = 'pending'): Payment
    {
        return $order->payments()->create(['user_id' => $order->user_id, 'submission_key' => (string) Str::uuid(), 'method' => 'bca_demo', 'method_label' => 'BCA', 'amount' => 1000, 'sender_name' => 'Uji', 'paid_on' => now()->toDateString(), 'proof_path' => 'uji.jpg', 'status' => $status]);
    }

    public function test_chat_badges_clear_only_when_conversation_is_opened_and_ignore_own_messages(): void
    {
        $order = $this->order();
        $customer = auth()->user();
        $admin = User::factory()->create(['role' => 'admin']);
        $message = $this->message($order, $customer);
        $this->message($order, $admin);
        $this->actingAs($admin);
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 1, 'payments' => 0]);
        $this->get('/admin/chat')->assertOk();
        $this->assertNull($message->fresh()->read_at);
        $this->get('/admin/chat/'.$order->id)->assertOk();
        $this->assertNotNull($message->fresh()->read_at);
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 0]);
        $this->actingAs($customer);
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 1, 'payments' => 0]);
        $this->get('/pelanggan/chat/'.$order->id)->assertOk();
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 0]);
    }

    public function test_live_read_endpoint_is_scoped_and_does_not_read_messages_after_visible_id(): void
    {
        $order = $this->order();
        $customer = auth()->user();
        $admin = User::factory()->create(['role' => 'admin']);
        $first = $this->message($order, $customer);
        $later = $this->message($order, $customer);
        $this->actingAs($admin);
        $this->postJson('/admin/chat/'.$order->id.'/read', ['through' => $first->id])->assertNoContent();
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNull($later->fresh()->read_at);
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 1, 'payments' => 0]);
        $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
        $this->postJson('/pelanggan/chat/'.$order->id.'/read', ['through' => $later->id])->assertNotFound();
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 0]);
        $this->assertNull($later->fresh()->read_at);
        $this->actingAs(User::factory()->create(['role' => 'manajer']));
        $this->getJson('/notifications/counts')->assertForbidden();
    }

    public function test_payment_badge_clears_on_read_without_verifying_and_customer_sees_review_results(): void
    {
        $order = $this->order();
        $customer = auth()->user();
        $payment = $this->payment($order);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 1]);
        $this->get('/admin/payments')->assertOk();
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 0]);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->admin_seen_at);
        $payment->update(['status' => 'rejected', 'review_note' => 'Uji']);
        $this->actingAs($customer);
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 1]);
        $this->get('/pelanggan/orders/'.$order->id)->assertOk();
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 0]);
        $this->assertNotNull($payment->fresh()->customer_seen_at);
    }

    public function test_filtered_payment_page_only_marks_visible_items_and_other_customer_sees_no_counts(): void
    {
        $one = $this->order();
        $first = $this->payment($one);
        $two = $this->order();
        $second = $this->payment($two);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/payments?q='.$one->number)->assertOk();
        $this->assertNotNull($first->fresh()->admin_seen_at);
        $this->assertNull($second->fresh()->admin_seen_at);
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 1]);
        $first->update(['status' => 'verified']);
        $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
        $this->getJson('/notifications/counts')->assertExactJson(['chat' => 0, 'payments' => 0]);
        $this->get('/pelanggan/payments')->assertOk();
        $this->assertNull($first->fresh()->customer_seen_at);
    }

    public function test_orders_have_no_production_panel_and_stock_card_has_usage_form(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $material = Material::create(['code' => 'BHN', 'name' => 'Bahan', 'unit' => 'pcs', 'is_active' => true]);
        $this->get('/admin/orders/'.$order->id)->assertOk()->assertDontSee('PRODUKSI &amp; BAHAN', false)->assertDontSee('Pemakaian bahan pesanan');
        $this->get('/admin/inventory/'.$material->id)->assertOk()->assertSee('STOK SAAT INI')->assertSee('Pemakaian bahan pesanan')->assertDontSee('SALDO SAAT INI');
        $this->post('/admin/orders/'.$order->id.'/materials', [])->assertNotFound();
    }
}
