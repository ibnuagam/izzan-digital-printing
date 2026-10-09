<?php

namespace App\Http\Controllers;

use App\Models\AnalysisRun;
use App\Services\AnalysisDataset;
use App\Services\KMeans;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AnalysisController extends Controller
{
    public function index()
    {
        return view('analysis.index', ['runs' => AnalysisRun::with('user')->latest()->paginate(15)]);
    }

    public function show(AnalysisRun $analysis)
    {
        return view('analysis.show', ['run' => $analysis, 'result' => $analysis->result]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['source' => 'required|in:orders,csv', 'unit' => 'required|in:pcs,lembar,buku,m,m2,kg,roll', 'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from', 'k' => 'required|integer|min:2|max:6', 'data_label' => 'required|in:simulasi,operasional_belum_divalidasi', 'reason' => 'required|string|min:10|max:1000', 'dataset' => 'nullable|required_if:source,csv|file|max:1024', 'coverage' => 'accepted']);
        $a = CarbonImmutable::parse($d['from'], 'Asia/Jakarta');
        $b = CarbonImmutable::parse($d['to'], 'Asia/Jakarta');
        if ($a->day !== 1 || $b->day !== $b->daysInMonth || $a->diffInMonths($b->startOfMonth()) > 23 || $b->endOfDay()->isFuture()) {
            throw ValidationException::withMessages(['to' => 'Gunakan bulan penuh yang telah berakhir, rentang maksimal 24 bulan.']);
        }
        try {
            $rows = $d['source'] === 'csv' ? AnalysisDataset::csv($request->file('dataset')->getRealPath(), $d['from'], $d['to'], $d['unit']) : AnalysisDataset::orders($d['from'], $d['to'], $d['unit']);
            $result = KMeans::analyze($rows, (int) $d['k']);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['dataset' => $e->getMessage()]);
        }
        $run = AnalysisRun::create(['user_id' => $request->user()->id, 'source' => $d['source'], 'unit' => $d['unit'], 'from' => $d['from'], 'to' => $d['to'], 'data_label' => $d['data_label'], 'reason' => $d['reason'], 'result' => $result]);

        return redirect()->route('admin.analysis.show', $run)->with('status', 'Analisis tersimpan sebagai snapshot.');
    }

    public function template()
    {
        return response("service_code,service_name,month,unit,frequency,volume\nSIM-A,Layanan A simulasi,2026-01,pcs,2,20\nSIM-A,Layanan A simulasi,2026-02,pcs,3,25\nSIM-A,Layanan A simulasi,2026-03,pcs,10,200\nSIM-B,Layanan B simulasi,2026-01,pcs,12,250\nSIM-B,Layanan B simulasi,2026-02,pcs,25,600\nSIM-B,Layanan B simulasi,2026-03,pcs,28,650\n")->header('Content-Type', 'text/csv')->header('Content-Disposition', 'attachment; filename="contoh-kmeans-SIMULASI.csv"');
    }

    public function export(AnalysisRun $analysis)
    {
        return response()->streamDownload(function () use ($analysis) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['service_code', 'service_name', 'month', 'unit', 'frequency', 'volume', 'normalized_frequency', 'normalized_volume', 'cluster'], ',', '"', '');
            foreach ($analysis->result['rows'] as $r) {
                $name = $r['service'];
                if (preg_match('/^[=+@\-\t\r]/', $name)) {
                    $name = "'".$name;
                }fputcsv($f, [$r['code'], $name, $r['month'], $analysis->unit, $r['frequency'], $r['volume'], ...$r['normalized'], $r['cluster']], ',', '"', '');
            }fclose($f);
        }, 'analisis-'.$analysis->id.'.csv', ['Content-Type' => 'text/csv']);
    }
}
