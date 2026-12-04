<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\OperationalReport;
use App\Services\SalesDataset;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperationalReportController extends Controller
{
    private function range(Request $request): array
    {
        $today = CarbonImmutable::now('Asia/Jakarta');
        $dates = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d']]);
        $from = $dates['from'] ?? $today->startOfMonth()->toDateString();
        $to = $dates['to'] ?? $today->toDateString();
        $start = CarbonImmutable::parse($from, 'Asia/Jakarta');
        $end = CarbonImmutable::parse($to, 'Asia/Jakarta');
        if ($start > $end) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }
        if ($end > $today->startOfDay()) {
            throw ValidationException::withMessages(['to' => 'Pilih tanggal sampai hari ini.']);
        }
        if ($start->diffInDays($end) > 365) {
            throw ValidationException::withMessages(['to' => 'Rentang laporan maksimal 366 hari.']);
        }

        return [$from, $to];
    }

    private function data(Request $request): array
    {
        return OperationalReport::build(...$this->range($request));
    }

    public function dashboard(Request $request)
    {
        return view('operations.dashboard', ['report' => $this->data($request)]);
    }

    public function index(Request $request)
    {
        return view('operations.report', ['report' => $this->data($request), 'services' => Service::orderBy('name')->get(['id', 'code', 'name', 'unit'])]);
    }

    public function print(Request $request)
    {
        return response()->view('operations.print', ['report' => $this->data($request)])->header('Cache-Control', 'no-store, private');
    }

    public function dataset(Request $request)
    {
        [$from, $to] = $this->range($request);
        $d = $request->validate(['type' => ['required', Rule::in(['transactions', 'service_month'])], 'services' => ['nullable', 'array', 'max:100'], 'services.*' => ['integer', 'exists:services,id'], 'format' => ['nullable', Rule::in(['excel', 'csv'])]]);
        if ($d['type'] === 'service_month') {
            $start = CarbonImmutable::parse($from, 'Asia/Jakarta');
            $end = CarbonImmutable::parse($to, 'Asia/Jakarta');
            if ($start->day !== 1 || $end->day !== $end->daysInMonth) {
                throw ValidationException::withMessages(['type' => 'Dataset layanan-bulan memerlukan bulan penuh: mulai tanggal 1 dan berakhir di tanggal terakhir bulan.']);
            }
        }
        $ids = array_map('intval', $d['services'] ?? []);
        $label = $d['type'] === 'transactions' ? 'transaksi' : 'layanan-bulan';
        // "excel": titik koma + desimal koma + BOM agar terbuka rapi per kolom di Excel Indonesia (tetap bisa diunggah ke analisis).
        $excel = ($d['format'] ?? 'csv') === 'excel';
        $sep = $excel ? ';' : ',';
        $fmt = fn (array $row) => $excel ? array_map(fn ($v) => is_string($v) && preg_match('/^-?\d+\.\d+$/', $v) ? str_replace('.', ',', $v) : $v, $row) : $row;

        return response()->streamDownload(function () use ($d, $from, $to, $ids, $excel, $sep, $fmt) {
            $f = fopen('php://output', 'w');
            if ($excel) {
                fwrite($f, "\xEF\xBB\xBF");
            }
            if ($d['type'] === 'transactions') {
                fputcsv($f, SalesDataset::TRANSACTION_HEADER, $sep, '"', '');
                foreach (SalesDataset::transactions($from, $to, $ids) as $row) {
                    fputcsv($f, $fmt($row), $sep, '"', '');
                }
            } else {
                fputcsv($f, SalesDataset::SERVICE_MONTH_HEADER, $sep, '"', '');
                foreach (SalesDataset::serviceMonths($from, $to, $ids) as $row) {
                    fputcsv($f, $fmt($row), $sep, '"', '');
                }
            }
            fclose($f);
        }, 'dataset-'.$label.'-'.$from.'-sd-'.$to.'.csv', ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store, private']);
    }
}
