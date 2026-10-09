<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\Service;
use App\Models\ServiceMaterial;
use App\Models\User;
use App\Services\InventoryLedger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PrintingInventoryDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \RuntimeException('Seeder simulasi hanya untuk local.');
        }$admin = User::where('role', 'admin')->firstOrFail();
        $specs = [
            'IVORY' => ['Kertas ivory A4', 'lembar', 'Kertas', 200, 50],
            'CARTON' => ['Art carton A3 untuk undangan', 'lembar', 'Kertas', 200, 50],
            'BLANKO' => ['Blanko undangan', 'pcs', 'Undangan', 500, 100],
            'AMPL' => ['Amplop undangan', 'pcs', 'Finishing', 500, 100],
            'PITA' => ['Pita finishing undangan', 'm', 'Finishing', 100, 10],
            'NCR' => ['Kertas NCR A5 dua rangkap', 'lembar', 'Nota', 2000, 500],
            'KRAFT' => ['Kertas kraft sampul nota', 'lembar', 'Nota', 100, 30],
            'LEM' => ['Lem penjilidan', 'kg', 'Finishing', 2, 0.5],
            'BADAN' => ['Badan stempel otomatis', 'pcs', 'Stempel', 20, 5],
            'KARET' => ['Karet stempel', 'm2', 'Stempel', 0.02, 0.03],
            'TINTA' => ['Tinta stempel', 'kg', 'Stempel', 0.3, 0.5],
        ];
        $materials = [];
        foreach ($specs as $code => [$name,$unit,$category,$stock,$minimum]) {
            $m = Material::firstOrCreate(['code' => 'SIM-BHN-'.$code], ['name' => $name.' (simulasi)', 'unit' => $unit, 'category' => $category, 'minimum_stock' => $minimum, 'location' => 'Rak simulasi '.$category, 'description' => 'Contoh pengembangan berdasarkan jenis produk pada referensi pengguna. Spesifikasi, stok, dan konsumsi belum dikonfirmasi dengan toko.', 'is_active' => true]);
            $materials[$code] = $m;
            if ($m->wasRecentlyCreated) {
                InventoryLedger::post($m, ['type' => 'opening', 'quantity' => (string) $stock, 'occurred_on' => now()->timezone('Asia/Jakarta')->toDateString(), 'note' => 'Stok awal DUMMY PENGEMBANGAN, bukan stok nyata toko.', 'submission_key' => (string) Str::uuid()], $admin->id);
            }
        }
        $products = [
            'UND-CUSTOM' => ['Undangan custom', 'pcs', 1400, [['CARTON', '0.25'], ['PITA', '0.2']]],
            'SERT' => ['Sertifikat', 'lembar', 3500, [['IVORY', '1']]],
            'STEMPEL' => ['Stempel otomatis', 'pcs', 60000, [['BADAN', '1'], ['KARET', '0.0025'], ['TINTA', '0.0001']]],
            'UND' => ['Undangan', 'pcs', 1000, [['BLANKO', '1']]],
            'NOTA' => ['Nota per buku', 'buku', 30000, [['NCR', '100'], ['KRAFT', '2'], ['LEM', '0.01']]],
            'UND-AMPL' => ['Undangan amplop', 'pcs', null, [['BLANKO', '1'], ['AMPL', '1']]],
        ];
        foreach ($products as $code => [$name,$unit,$price,$recipe]) {
            $s = Service::firstOrCreate(['code' => 'SIM-LYN-'.$code], ['name' => $name.' (simulasi)', 'unit' => $unit, 'base_price' => $price, 'minimum_quantity' => 1, 'is_active' => true, 'description' => 'Contoh berdasarkan katalog referensi pengguna. Harga simulasi; minta pemeriksaan admin. Nota contoh 50 set dua rangkap per buku.']);
            foreach ($recipe as [$material,$factor]) {
                ServiceMaterial::firstOrCreate(['service_id' => $s->id, 'material_id' => $materials[$material]->id], ['basis' => 'quantity', 'factor' => $factor, 'note' => 'Koefisien SIMULASI. Periksa format, susunan cetak, ukuran dan bahan aktual sebelum produksi.']);
            }
        }
        $spanduk = Service::where('code', 'DEMO-LYN-01')->first();
        $flexi = Material::where('code', 'DEMO-BHN-01')->first();
        if ($spanduk && $flexi) {
            ServiceMaterial::firstOrCreate(['service_id' => $spanduk->id, 'material_id' => $flexi->id], ['basis' => 'volume', 'factor' => '1', 'note' => 'Simulasi 1 m² bahan per 1 m² volume; belum termasuk terbuang.']);
        }
    }
}
