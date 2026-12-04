<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\AnalysisDataset;
use App\Services\SalesDataset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesDatasetTest extends TestCase
{
    use RefreshDatabase;

    private function seedOrders(): array
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $banner = Service::create(['code' => 'SVC-A', 'name' => 'Spanduk', 'unit' => 'm2', 'is_active' => true]);
        $card = Service::create(['code' => 'SVC-B', 'name' => 'Kartu nama', 'unit' => 'pcs', 'is_active' => true]);
        $n = 0;
        $make = function (Service $service, string $status, string $volume, string $createdAt) use ($customer, &$n) {
            Order::create(['number' => 'DS-'.++$n, 'user_id' => $customer->id, 'service_id' => $service->id, 'service_name' => $service->name, 'unit' => $service->unit, 'quantity' => 1, 'volume' => $volume, 'design_mode' => 'upload', 'delivery_method' => 'pickup', 'status' => $status, 'final_total' => '1000', 'created_at' => $createdAt]);
        };
        $make($banner, 'completed', '10', '2026-08-10 03:00:00');
        $make($banner, 'collected', '5.5', '2026-08-20 03:00:00');
        $make($banner, 'cancelled', '99', '2026-08-21 03:00:00');
        $make($banner, 'shipped', '8', '2026-09-05 03:00:00');
        $make($card, 'collected', '100', '2026-08-15 03:00:00');
        $make($card, 'processing', '50', '2026-08-16 03:00:00');

        return [$banner, $card];
    }

    public function test_service_month_dataset_matches_analysis_template_and_excludes_unfinished_orders(): void
    {
        [$banner, $card] = $this->seedOrders();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $csv = $this->get('/admin/reports/dataset?from=2026-08-01&to=2026-09-30&type=service_month')->assertOk()->streamedContent();
        $this->assertSame("service_code,service_name,month,unit,frequency,volume\nSVC-A,Spanduk,2026-08,m2,2,15.5000\nSVC-A,Spanduk,2026-09,m2,1,8.0000\nSVC-B,\"Kartu nama\",2026-08,pcs,1,100.0000\n", $csv);

        $only = $this->get('/admin/reports/dataset?from=2026-08-01&to=2026-09-30&type=service_month&services[]='.$banner->id)->streamedContent();
        $path = tempnam(sys_get_temp_dir(), 'ds');
        file_put_contents($path, $only);
        $rows = AnalysisDataset::csv($path, '2026-08-01', '2026-09-30', 'm2');
        unlink($path);
        $this->assertCount(2, $rows);
        $this->assertSame([2, 1], array_column($rows, 'frequency'));
    }

    public function test_excel_format_uses_semicolon_decimal_comma_and_still_imports(): void
    {
        $this->seedOrders();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $csv = $this->get('/admin/reports/dataset?from=2026-08-01&to=2026-09-30&type=service_month&format=excel')->assertOk()->streamedContent();
        $this->assertSame("\xEF\xBB\xBFservice_code;service_name;month;unit;frequency;volume\nSVC-A;Spanduk;2026-08;m2;2;15,5000\nSVC-A;Spanduk;2026-09;m2;1;8,0000\nSVC-B;\"Kartu nama\";2026-08;pcs;1;100,0000\n", $csv);
        $path = tempnam(sys_get_temp_dir(), 'ds');
        file_put_contents($path, $csv);
        $rows = AnalysisDataset::csv($path, '2026-08-01', '2026-09-30', 'm2');
        unlink($path);
        $this->assertCount(2, $rows);
        $this->assertSame('15.5000', $rows[0]['volume']);
    }

    public function test_transaction_dataset_has_one_row_per_finished_order_and_manager_can_download(): void
    {
        $this->seedOrders();
        $this->actingAs(User::factory()->create(['role' => 'manajer']));
        $lines = explode("\n", trim($this->get('/manajer/reports/dataset?from=2026-08-01&to=2026-09-30&type=transactions')->assertOk()->streamedContent()));
        $this->assertSame(implode(',', SalesDataset::TRANSACTION_HEADER), $lines[0]);
        $this->assertCount(5, $lines);
        $this->assertStringContainsString('DS-1,2026-08-10,SVC-A,Spanduk,m2,1,,,10.0000,completed,1000.00', $lines[1]);
    }

    public function test_dataset_validation_roles_and_formula_guard(): void
    {
        $this->seedOrders();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/reports/dataset?from=2026-08-02&to=2026-09-30&type=service_month')->assertSessionHasErrors('type');
        $this->get('/admin/reports/dataset?from=2026-08-02&to=2026-09-30&type=transactions')->assertOk();
        $this->get('/admin/reports/dataset?from=2026-08-01&to=2026-09-30&type=other')->assertSessionHasErrors('type');
        $this->get('/admin/reports/dataset?from=2026-08-01&to=2026-09-30&type=transactions&services[]=999999')->assertSessionHasErrors('services.0');
        $this->assertSame("'=SUM(A1)", SalesDataset::safe('=SUM(A1)'));
        $this->assertSame('Spanduk', SalesDataset::safe('Spanduk'));
        $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
        $this->get('/admin/reports/dataset?from=2026-08-01&to=2026-09-30&type=transactions')->assertForbidden();
        $this->get('/manajer/reports/dataset?from=2026-08-01&to=2026-09-30&type=transactions')->assertForbidden();
    }
}
