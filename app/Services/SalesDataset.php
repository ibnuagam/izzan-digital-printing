<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Dataset penjualan untuk diunduh sebagai CSV dari halaman Laporan Operasional.
 *
 * Aturan pemilihan pesanan sama dengan AnalysisDataset::orders (sumber "orders"):
 * pesanan berstatus selesai, dikirim, atau diambil, dikelompokkan menurut bulan WIB.
 * Dengan begitu dataset layanan-bulan identik dengan data yang dikelompokkan fitur K-Means
 * dan formatnya sesuai template CSV analisis.
 */
class SalesDataset
{
    public const STATUSES = ['completed', 'shipped', 'collected'];

    public const TRANSACTION_HEADER = ['order_number', 'order_date', 'service_code', 'service_name', 'unit', 'quantity', 'width', 'height', 'volume', 'status', 'final_total'];

    public const SERVICE_MONTH_HEADER = ['service_code', 'service_name', 'month', 'unit', 'frequency', 'volume'];

    /** Mencegah sel diperlakukan sebagai rumus oleh aplikasi spreadsheet. */
    public static function safe(string $value): string
    {
        return preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value;
    }

    /** Kode layanan dibersihkan agar lolos aturan impor CSV analisis (huruf, angka, tanda hubung, garis bawah; maksimal 60). */
    private static function code(mixed $code, int $id): string
    {
        $clean = substr(preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $code), 0, 60);

        return $clean !== '' ? $clean : 'SVC-'.$id;
    }

    private static function query(string $from, string $to, array $serviceIds)
    {
        $bounds = [
            CarbonImmutable::parse($from, 'Asia/Jakarta')->startOfDay()->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            CarbonImmutable::parse($to, 'Asia/Jakarta')->endOfDay()->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
        ];

        return Order::whereBetween('created_at', $bounds)
            ->whereIn('status', self::STATUSES)
            ->when($serviceIds !== [], fn ($q) => $q->whereIn('service_id', $serviceIds))
            ->orderBy('id');
    }

    /** Satu baris per pesanan. Kolom mengikuti TRANSACTION_HEADER. */
    public static function transactions(string $from, string $to, array $serviceIds = []): Generator
    {
        $codes = Service::pluck('code', 'id');
        foreach (self::query($from, $to, $serviceIds)->cursor() as $o) {
            yield [
                $o->number,
                $o->created_at->timezone('Asia/Jakarta')->format('Y-m-d'),
                self::code($codes[$o->service_id] ?? '', $o->service_id),
                self::safe((string) $o->service_name),
                $o->unit,
                $o->quantity,
                $o->width,
                $o->height,
                $o->volume,
                $o->status,
                $o->final_total,
            ];
        }
    }

    /** Satu baris per layanan per bulan. Kolom mengikuti SERVICE_MONTH_HEADER (template CSV K-Means). */
    public static function serviceMonths(string $from, string $to, array $serviceIds = []): array
    {
        $codes = Service::pluck('code', 'id');
        $rows = [];
        $names = [];
        foreach (self::query($from, $to, $serviceIds)->cursor() as $o) {
            $code = self::code($codes[$o->service_id] ?? '', $o->service_id);
            $month = $o->created_at->timezone('Asia/Jakarta')->format('Y-m');
            $key = $code.'|'.$month.'|'.$o->unit;
            $rows[$key] ??= ['code' => $code, 'month' => $month, 'unit' => $o->unit, 'frequency' => 0, 'volume' => '0.0000'];
            $rows[$key]['frequency']++;
            $rows[$key]['volume'] = bcadd($rows[$key]['volume'], (string) $o->volume, 4);
            // Satu nama per kode layanan (nama pesanan terbaru) agar lolos pemeriksaan konsistensi nama pada impor CSV.
            $names[$code] = $o->service_name;
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = [$r['code'], self::safe((string) $names[$r['code']]), $r['month'], $r['unit'], $r['frequency'], $r['volume']];
        }
        usort($out, fn ($a, $b) => [$a[0], $a[2]] <=> [$b[0], $b[2]]);

        return $out;
    }
}
