<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'description', 'unit', 'is_active', 'minimum_stock', 'category', 'location'])]
class Material extends Model
{
    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'stock' => 'decimal:4', 'minimum_stock' => 'decimal:4'];
    }
}
