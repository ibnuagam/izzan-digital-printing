<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Service;
use App\Models\ServiceMaterial;
use App\Models\StockMovement;
use App\Services\InventoryLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $r)
    {
        $d = $r->validate(['q' => ['nullable', 'string', 'max:150'], 'level' => ['nullable', Rule::in(['low', 'empty', 'healthy'])]]);
        $q = Material::query();
        if (! empty($d['level'])) {
            $q->where('is_active', true);
        }
        if ($s = trim($d['q'] ?? '')) {
            $q->where(fn ($q) => $q->where('name', 'like', '%'.$s.'%')->orWhere('code', 'like', '%'.$s.'%'));
        }
        if (($d['level'] ?? '') === 'low') {
            $q->whereColumn('stock', '<=', 'minimum_stock')->where('stock', '>', 0);
        }
        if (($d['level'] ?? '') === 'empty') {
            $q->where('stock', 0);
        }
        if (($d['level'] ?? '') === 'healthy') {
            $q->whereColumn('stock', '>', 'minimum_stock');
        }

        return view('inventory.index', ['materials' => $q->orderBy('name')->paginate(15)->withQueryString(), 'counts' => ['total' => Material::count(), 'low' => Material::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->where('stock', '>', 0)->count(), 'empty' => Material::where('is_active', true)->where('stock', 0)->count()]]);
    }

    public function show(Request $r, Material $material)
    {
        $d = $r->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => array_merge(['nullable', 'date_format:Y-m-d'], $r->filled('from') ? ['after_or_equal:from'] : []), 'type' => ['nullable', Rule::in(array_keys(StockMovement::TYPES))]]);
        $q = $material->movements()->with('order', 'user', 'reversal');
        if (! empty($d['from'])) {
            $q->whereDate('occurred_on', '>=', $d['from']);
        }if (! empty($d['to'])) {
            $q->whereDate('occurred_on', '<=', $d['to']);
        }if (! empty($d['type'])) {
            $q->where('type', $d['type']);
        }

        return view('inventory.show', ['material' => $material, 'movements' => $q->orderByDesc('id')->paginate(20)->withQueryString()]);
    }

    private function data(Request $r): array
    {
        return $r->validate(['submission_key' => ['required', 'uuid'], 'quantity' => ['required'], 'waste' => ['nullable'], 'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->timezone('Asia/Jakarta')->toDateString()], 'reference' => ['nullable', 'string', 'max:150'], 'note' => ['required', 'string', 'max:2000']]);
    }

    public function store(Request $r, Material $material)
    {
        $d = $this->data($r);
        $d += $r->validate(['type' => ['required', Rule::in(['opening', 'incoming', 'adjustment_in', 'adjustment_out'])]]);
        InventoryLedger::post($material, $d, $r->user()->id);

        return back()->with('status', 'Pergerakan bahan tersimpan. Saldo diperbarui.');
    }

    public function usage(Request $r, Material $material)
    {
        $d = $this->data($r);
        $d += $r->validate(['order_id' => ['required', 'integer', 'exists:orders,id']]);
        $d['type'] = 'usage';
        InventoryLedger::post($material, $d, $r->user()->id);

        return back()->with('status', 'Pemakaian aktual dan bahan terbuang tercatat; stok berkurang.');
    }

    public function reverse(Request $r, StockMovement $movement)
    {
        $d = $r->validate(['submission_key' => ['required', 'uuid'], 'note' => ['required', 'string', 'max:2000']]);
        InventoryLedger::reverse($movement, $d, $r->user()->id);

        return back()->with('status', 'Transaksi pembalik tercatat. Riwayat asli tetap tersimpan.');
    }

    public function recipeStatus(Request $r, Service $service, ServiceMaterial $recipe)
    {
        abort_unless($recipe->service_id === $service->id, 404);
        $d = $r->validate(['is_active' => ['required', 'boolean']]);
        $recipe->update($d);

        return back()->with('status', 'Status acuan bahan diperbarui; riwayat pemakaian tetap tersimpan.');
    }

    public function recipe(Request $r, Service $service)
    {
        $d = $r->validate(['material_id' => ['required', 'integer', 'exists:materials,id'], 'basis' => ['required', Rule::in(['quantity', 'volume'])], 'factor' => ['required'], 'note' => ['nullable', 'string', 'max:1000']]);
        $factor = InventoryLedger::amount($d['factor'], 'factor');
        if (bccomp($factor, '0', 4) <= 0) {
            throw ValidationException::withMessages(['factor' => 'Koefisien harus lebih dari nol.']);
        }
        DB::transaction(function () use ($service, $d, $factor) {
            $s = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $m = Material::whereKey($d['material_id'])->lockForUpdate()->firstOrFail();
            if (! $m->is_active) {
                throw ValidationException::withMessages(['material_id' => 'Pilih bahan aktif.']);
            }ServiceMaterial::updateOrCreate(['service_id' => $s->id, 'material_id' => $m->id], ['basis' => $d['basis'], 'factor' => $factor, 'note' => $d['note'] ?? null, 'is_active' => true]);
        });

        return back()->with('status', 'Acuan bahan layanan disimpan. Ini estimasi; tidak mengurangi stok otomatis.');
    }
}
