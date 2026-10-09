<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const TYPES = ['opening' => 'Stok awal', 'incoming' => 'Bahan masuk', 'usage' => 'Pemakaian pesanan', 'adjustment_in' => 'Koreksi tambah', 'adjustment_out' => 'Koreksi kurang', 'reversal' => 'Pembalik transaksi'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'waste' => 'decimal:4', 'delta' => 'decimal:4', 'balance_before' => 'decimal:4', 'balance_after' => 'decimal:4', 'occurred_on' => 'date'];
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reversal()
    {
        return $this->hasOne(self::class, 'reverses_id');
    }
}
