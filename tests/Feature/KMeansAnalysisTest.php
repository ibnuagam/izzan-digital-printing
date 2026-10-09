<?php

namespace Tests\Feature;

use App\Models\AnalysisRun;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\AnalysisDataset;
use App\Services\KMeans;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class KMeansAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private function rows(): array
    {
        return array_map(fn ($i) => ['code' => 'S'.$i, 'service' => 'Simulasi', 'month' => '2026-01', 'frequency' => $i, 'volume' => $i], [1, 2, 9, 10]);
    }

    public function test_manual_centroids_sse_and_minmax_are_reproducible(): void
    {
        $r = KMeans::analyze($this->rows(), 2);
        $this->assertEqualsWithDelta(2 / 81, $r['sse'], 1e-10);
        $this->assertEqualsCanonicalizing([1.5, 9.5], array_column($r['clusters'], 'frequency'));
        $this->assertEquals([0, 0], $r['rows'][0]['normalized']);
        $this->assertEquals([1, 1], $r['rows'][3]['normalized']);
        $this->assertSame($r, KMeans::analyze($this->rows(), 2));
        $this->assertEqualsWithDelta((15 / 17 + 13 / 15 + 13 / 15 + 15 / 17) / 4, $r['silhouette'], 1e-10);
    }

    public function test_singleton_silhouette_is_zero_and_constant_feature_is_safe(): void
    {
        $this->assertEqualsWithDelta((.9 + 8 / 9) / 3, KMeans::silhouette([[0, 0], [1, 0], [10, 0]], [0, 0, 1]), 1e-10);
        $rows = $this->rows();
        foreach ($rows as &$row) {
            $row['volume'] = 1;
        }unset($row);
        $r = KMeans::analyze($rows, 2);
        $this->assertSame([0.0, 0.0, 0.0, 0.0], array_column(array_column($r['rows'], 'normalized'), 1));
    }

    public function test_identical_points_cannot_be_forced_into_two_clusters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $rows = $this->rows();
        foreach ($rows as &$row) {
            $row['frequency'] = 1;
            $row['volume'] = 1;
        }unset($row);
        KMeans::analyze($rows, 2);
    }

    public function test_admin_csv_run_is_saved_and_manager_customer_permissions_are_enforced(): void
    {
        $this->travelTo(Carbon::parse('2026-10-03 12:00:00', 'Asia/Jakarta'));
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $csv = "service_code,service_name,month,unit,frequency,volume\n";
        foreach ($this->rows() as $row) {
            $csv .= $row['code'].',Simulasi,2026-01,pcs,'.$row['frequency'].','.$row['volume']."\n";
        }
        $data = ['source' => 'csv', 'unit' => 'pcs', 'from' => '2026-01-01', 'to' => '2026-01-31', 'k' => 2, 'reason' => 'Percobaan simulasi dengan dua cluster', 'data_label' => 'simulasi', 'coverage' => 1, 'dataset' => UploadedFile::fake()->createWithContent('data.csv', $csv)];
        $this->post('/admin/analysis', $data)->assertSessionHasNoErrors()->assertRedirect('/admin/analysis/1');
        $run = AnalysisRun::firstOrFail();
        $this->assertCount(4, $run->result['rows']);
        $this->get('/admin/analysis')->assertOk();
        $this->get('/admin/analysis/1')->assertOk()->assertSee('Karakteristik cluster');
        $this->get('/admin/analysis/1/export')->assertOk();
        $this->get('/admin/analysis/template/csv')->assertOk();
        $this->post('/admin/analysis', array_replace($data, ['from' => '2026-01-02']))->assertSessionHasErrors('to');
        $this->actingAs(User::factory()->create(['role' => 'manajer']));
        $this->get('/manajer/analysis/1')->assertOk();
        $this->post('/admin/analysis', $data)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'pelanggan']));
        $this->get('/admin/analysis/1')->assertForbidden();
        $this->get('/manajer/analysis/1/export')->assertForbidden();
    }

    public function test_csv_rejects_duplicates_mixed_units_and_outside_period(): void
    {
        foreach (["A,Contoh,2026-01,pcs,1,10\nA,Contoh,2026-01,pcs,2,20\n", "A,Contoh,2026-01,m2,1,10\n", "A,Contoh,2025-12,pcs,1,10\n"] as $body) {
            $f = tempnam(sys_get_temp_dir(), 'analysis');
            file_put_contents($f, "service_code,service_name,month,unit,frequency,volume\n".$body);
            try {
                AnalysisDataset::csv($f, '2026-01-01', '2026-01-31', 'pcs');
                $this->fail('Dataset tidak valid lolos');
            } catch (\InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            } finally {
                unlink($f);
            }
        }
    }

    public function test_application_dataset_uses_completed_orders_jakarta_month_and_separate_units(): void
    {
        $u = User::factory()->create();
        $service = Service::create(['code' => 'TEST', 'name' => 'Brosur', 'unit' => 'pcs', 'is_active' => true]);
        $base = ['user_id' => $u->id, 'service_id' => $service->id, 'service_name' => 'Brosur', 'unit' => 'pcs', 'quantity' => 100, 'volume' => '100', 'design_mode' => 'upload', 'delivery_method' => 'pickup', 'status' => 'completed', 'created_at' => '2026-01-31 17:00:00'];
        foreach ([['A', 'completed', 'pcs', '2026-01-31 17:00:00'], ['B', 'collected', 'pcs', '2026-02-02 00:00:00'], ['C', 'cancelled', 'pcs', '2026-02-02 00:00:00'], ['D', 'completed', 'm2', '2026-02-02 00:00:00'], ['E', 'pending', 'pcs', '2026-02-02 00:00:00'], ['F', 'completed', 'pcs', '2026-01-31 16:59:59']] as [$number,$status,$unit,$date]) {
            Order::create(array_replace($base, ['number' => $number, 'status' => $status, 'unit' => $unit, 'created_at' => $date]));
        }
        $rows = AnalysisDataset::orders('2026-02-01', '2026-02-28', 'pcs');
        $this->assertCount(1, $rows);
        $this->assertSame(2, $rows[0]['frequency']);
        $this->assertSame('200.0000', $rows[0]['volume']);
        $this->assertSame('2026-02', $rows[0]['month']);
        $this->assertCount(2, $rows[0]['order_ids']);
    }
}
