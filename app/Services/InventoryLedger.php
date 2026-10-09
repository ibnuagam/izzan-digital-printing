<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Order;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryLedger
{
    public static function display(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $parts = explode('.', ltrim($value, '-'), 2);
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $parts[0]);
        $fraction = rtrim($parts[1] ?? '', '0');

        return ($negative ? '-' : '').$whole.($fraction !== '' ? ','.$fraction : '');
    }

    public static function amount(mixed $value, string $field = 'quantity'): string
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw ValidationException::withMessages([$field => 'Isi jumlah angka, misalnya 100 atau 2,5.']);
        }
        $s = str_replace(',', '.', trim((string) $value));
        if (! preg_match('/^\d{1,10}(?:\.\d{1,4})?$/D', $s)) {
            throw ValidationException::withMessages([$field => 'Gunakan angka tanpa pemisah ribuan, maksimal empat desimal. Contoh: 1000 atau 2,5.']);
        }

        return bcadd($s, '0', 4);
    }

    public static function post(Material $material, array $data, int $userId): StockMovement
    {
        return DB::transaction(function () use ($material, $data, $userId) {
            // Kunci pesanan terlebih dahulu, lalu bahan, searah dengan alur pesanan.
            $order = isset($data['order_id']) ? Order::whereKey($data['order_id'])->lockForUpdate()->firstOrFail() : null;
            $m = Material::whereKey($material->id)->lockForUpdate()->firstOrFail();
            $existing = StockMovement::where('submission_key', $data['submission_key'])->first();
            if ($existing) {
                abort_unless($existing->material_id === $m->id && $existing->user_id === $userId && $existing->order_id === ($order?->id), 409);

                return $existing;
            }
            $quantity = self::amount($data['quantity']);
            $waste = self::amount($data['waste'] ?? '0', 'waste');
            if (! in_array($data['type'], ['opening', 'incoming', 'usage', 'adjustment_in', 'adjustment_out'], true)) {
                throw ValidationException::withMessages(['type' => 'Jenis pergerakan tidak valid.']);
            }
            if (! $m->is_active) {
                throw ValidationException::withMessages(['material_id' => 'Bahan nonaktif tidak dapat dipakai dalam transaksi baru.']);
            }
            if (in_array($m->unit, ['pcs', 'lembar', 'buku'], true) && ((bccomp($quantity, bcdiv($quantity, '1', 0), 4) !== 0) || (bccomp($waste, bcdiv($waste, '1', 0), 4) !== 0))) {
                throw ValidationException::withMessages(['quantity' => 'Satuan pcs, lembar, dan buku memakai jumlah bulat.']);
            }
            $total = bcadd($quantity, $waste, 4);
            if (bccomp($total, '0', 4) <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah pemakaian dan bahan terbuang harus lebih dari nol.']);
            }
            if ($data['type'] !== 'usage' && bccomp($waste, '0', 4) > 0) {
                throw ValidationException::withMessages(['waste' => 'Bahan terbuang dicatat bersama pemakaian pesanan.']);
            }
            if ($data['type'] === 'usage' && (! $order || ! in_array($order->status, ['processing', 'completed'], true))) {
                throw ValidationException::withMessages(['order_id' => 'Pemakaian hanya dicatat saat pesanan diproses atau selesai sebelum diserahkan.']);
            }
            if ($data['type'] !== 'usage' && $order) {
                throw ValidationException::withMessages(['order_id' => 'Hanya pemakaian yang dihubungkan ke pesanan.']);
            }
            if ($data['type'] === 'opening' && $m->movements()->exists()) {
                throw ValidationException::withMessages(['type' => 'Stok awal hanya dapat dicatat sebelum pergerakan pertama. Gunakan bahan masuk atau koreksi.']);
            }
            $delta = in_array($data['type'], ['usage', 'adjustment_out'], true) ? bcsub('0', $total, 4) : $total;
            $after = bcadd($m->stock, $delta, 4);
            self::checkBalance($after);
            $row = StockMovement::create(['material_id' => $m->id, 'order_id' => $order?->id, 'user_id' => $userId, 'submission_key' => $data['submission_key'], 'type' => $data['type'], 'material_name' => $m->name, 'unit' => $m->unit, 'quantity' => $quantity, 'waste' => $waste, 'delta' => $delta, 'balance_before' => $m->stock, 'balance_after' => $after, 'occurred_on' => $data['occurred_on'], 'reference' => $data['reference'] ?? null, 'note' => $data['note']]);
            $m->stock = $after;
            $m->save();

            return $row;
        });
    }

    private static function checkBalance(string $after): void
    {
        if (bccomp($after, '0', 4) < 0) {
            throw ValidationException::withMessages(['quantity' => 'Stok tidak mencukupi. Catat penerimaan bahan atau periksa jumlah pemakaian.']);
        }
        if (bccomp($after, '9999999999.9999', 4) > 0) {
            throw ValidationException::withMessages(['quantity' => 'Stok melebihi batas penyimpanan.']);
        }
    }

    public static function reverse(StockMovement $movement, array $data, int $userId): StockMovement
    {
        return DB::transaction(function () use ($movement, $data, $userId) {
            $m = Material::whereKey($movement->material_id)->lockForUpdate()->firstOrFail();
            $original = StockMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();
            $existing = StockMovement::where('submission_key', $data['submission_key'])->first();
            if ($existing) {
                abort_unless($existing->reverses_id === $original->id && $existing->user_id === $userId, 409);

                return $existing;
            }
            if ($original->type === 'reversal' || $original->reversal()->exists()) {
                throw ValidationException::withMessages(['note' => 'Transaksi ini sudah dibalik atau merupakan pembalik.']);
            }
            $delta = bcsub('0', $original->delta, 4);
            $after = bcadd($m->stock, $delta, 4);
            self::checkBalance($after);
            $row = StockMovement::create(['material_id' => $m->id, 'order_id' => $original->order_id, 'user_id' => $userId, 'reverses_id' => $original->id, 'submission_key' => $data['submission_key'], 'type' => 'reversal', 'material_name' => $original->material_name, 'unit' => $original->unit, 'quantity' => bccomp($delta, '0', 4) >= 0 ? $delta : bcsub('0', $delta, 4), 'waste' => 0, 'delta' => $delta, 'balance_before' => $m->stock, 'balance_after' => $after, 'occurred_on' => now()->timezone('Asia/Jakarta')->toDateString(), 'reference' => 'Pembalik #'.$original->id, 'note' => $data['note']]);
            $m->stock = $after;
            $m->save();

            return $row;
        });
    }
}
