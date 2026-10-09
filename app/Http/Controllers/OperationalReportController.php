<?php

namespace App\Http\Controllers;

use App\Services\OperationalReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OperationalReportController extends Controller
{
    private function data(Request $request): array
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

        return OperationalReport::build($from, $to);
    }

    public function dashboard(Request $request)
    {
        return view('operations.dashboard', ['report' => $this->data($request)]);
    }

    public function index(Request $request)
    {
        return view('operations.report', ['report' => $this->data($request)]);
    }

    public function print(Request $request)
    {
        return response()->view('operations.print', ['report' => $this->data($request)])->header('Cache-Control', 'no-store, private');
    }
}
