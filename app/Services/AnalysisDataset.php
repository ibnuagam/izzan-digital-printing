<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class AnalysisDataset
{
    public static function orders(string $from, string $to, string $unit): array
    {
        $bounds = [CarbonImmutable::parse($from, 'Asia/Jakarta')->startOfDay()->timezone(config('app.timezone'))->format('Y-m-d H:i:s'), CarbonImmutable::parse($to, 'Asia/Jakarta')->endOfDay()->timezone(config('app.timezone'))->format('Y-m-d H:i:s')];
        $rows = [];
        foreach (Order::whereBetween('created_at', $bounds)->where('unit', $unit)->whereIn('status', ['completed', 'shipped', 'collected'])->orderBy('id')->cursor() as $o) {
            $month = $o->created_at->timezone('Asia/Jakarta')->format('Y-m');
            $key = $o->service_id.'|'.$month;
            $rows[$key] ??= ['service' => $o->service_name, 'code' => (string) $o->service_id, 'month' => $month, 'frequency' => 0, 'volume' => '0.0000', 'order_ids' => []];
            $rows[$key]['frequency']++;
            $rows[$key]['volume'] = bcadd($rows[$key]['volume'], $o->volume, 4);
            $rows[$key]['order_ids'][] = $o->id;
            if (count($rows) > 300) {
                throw new InvalidArgumentException('Dataset melebihi 300 baris. Persempit periode.');
            }
        }

        return array_values($rows);
    }

    public static function csv(string $path, string $from, string $to, string $unit): array
    {
        $h = fopen($path, 'r');
        try {
            // Mendukung file dari Excel Indonesia: BOM UTF-8, pemisah titik koma, dan desimal koma.
            if (fread($h, 3) !== "\xEF\xBB\xBF") {
                rewind($h);
            }
            $start = ftell($h);
            $first = (string) fgets($h);
            fseek($h, $start);
            $d = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $header = fgetcsv($h, 0, $d, '"', '');
            if ($header !== ['service_code', 'service_name', 'month', 'unit', 'frequency', 'volume']) {
                throw new InvalidArgumentException('Header CSV tidak sesuai template.');
            }$rows = [];
            $seen = [];
            $names = [];
            $line = 1;
            while (($r = fgetcsv($h, 0, $d, '"', '')) !== false) {
                $line++;
                if (count($r) !== 6) {
                    throw new InvalidArgumentException("Kolom baris $line tidak lengkap.");
                }[$code,$name,$month,$u,$freq,$vol] = $r;
                if ($d === ';') {
                    $vol = str_replace(',', '.', $vol);
                }
                if (! preg_match('/^[A-Za-z0-9_-]{1,60}$/', $code) || mb_strlen($name) < 1 || mb_strlen($name) > 150 || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) || $u !== $unit || ! preg_match('/^[1-9]\d{0,6}$/', $freq) || ! preg_match('/^\d{1,12}(\.\d{1,4})?$/', $vol) || bccomp($vol, '0', 4) <= 0) {
                    throw new InvalidArgumentException("Nilai/satuan baris $line tidak valid; frekuensi dan volume harus positif.");
                }
                if ($month < substr($from, 0, 7) || $month > substr($to, 0, 7)) {
                    throw new InvalidArgumentException("Bulan baris $line di luar periode.");
                }if (isset($names[$code]) && $names[$code] !== $name) {
                    throw new InvalidArgumentException("Nama layanan untuk kode $code tidak konsisten.");
                }
                $names[$code] = $name;
                $key = $code.'|'.$month;
                if (isset($seen[$key])) {
                    throw new InvalidArgumentException("Duplikasi layanan-bulan di baris $line.");
                }$seen[$key] = true;
                $rows[] = ['code' => $code, 'service' => $name, 'month' => $month, 'frequency' => (int) $freq, 'volume' => $vol];
                if (count($rows) > 300) {
                    throw new InvalidArgumentException('Maksimal 300 baris.');
                }
            }

            return $rows;
        } finally {
            fclose($h);
        }
    }
}
