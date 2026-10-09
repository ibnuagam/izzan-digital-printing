<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Services\OperationalReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationalReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_receipts_and_order_outstanding_have_separate_date_bases(): void
    {
        $user = User::factory()->create(['role' => 'pelanggan']);
        $service = Service::create(['code' => 'TEST', 'name' => 'Brosur', 'unit' => 'pcs', 'is_active' => true]);
        $base = ['user_id' => $user->id, 'service_id' => $service->id, 'service_name' => 'Brosur', 'unit' => 'pcs', 'quantity' => 100, 'volume' => '100', 'design_mode' => 'upload', 'delivery_method' => 'pickup', 'status' => 'confirmed', 'final_total' => '250000', 'created_at' => '2026-09-30 17:00:00'];
        $order = Order::create($base + ['number' => 'TEST-1']);
        foreach ([['verified', '100000', '2026-09-29 12:00:00'], ['verified', '50000', '2026-10-01 12:00:00'], ['pending', '90000', null], ['rejected', '10000', '2026-10-01 12:00:00']] as [$status,$amount,$date]) {
            Payment::create(['order_id' => $order->id, 'user_id' => $user->id, 'submission_key' => (string) Str::uuid(), 'method' => 'bca', 'method_label' => 'Simulasi', 'amount' => $amount, 'sender_name' => 'Simulasi', 'paid_on' => '2026-10-01', 'proof_path' => 'dummy', 'status' => $status, 'reviewed_at' => $date]);
        }
        Order::create(array_replace($base, ['number' => 'TEST-2', 'status' => 'cancelled']));
        Order::create(array_replace($base, ['number' => 'TEST-3', 'created_at' => '2026-09-30 16:59:59']));
        $report = OperationalReport::build('2026-10-01', '2026-10-02');
        $this->assertSame(2, $report['orders']);
        $this->assertSame('250000.00', $report['accepted']);
        $this->assertSame('50000.00', $report['receipts']);
        $this->assertSame('100000.00', $report['outstanding']);
        $this->assertSame([2, 0], array_column($report['trend'], 'count'));
        $this->assertSame('100.0000', $report['services'][0]['quantity']);
        $this->assertSame(1, $report['pending_proofs']);
    }

    public function test_report_pages_print_and_date_validation_are_role_scoped(): void
    {
        foreach (['admin', 'manajer'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get('/'.$role.'/reports')->assertOk()->assertSee('Laporan');
            $this->get('/'.$role.'/reports/print')->assertOk()->assertSee('Cetak / Simpan PDF');
            $this->get('/'.$role.'/reports?from=2026-09-02&to=2026-09-01')->assertSessionHasErrors('to');
            $this->get('/'.$role.'/reports?from=2020-01-01&to=2026-09-01')->assertSessionHasErrors('to');
        }
        $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
        $this->get('/admin/reports')->assertForbidden();
        $this->get('/manajer/reports/print')->assertForbidden();
    }
}
