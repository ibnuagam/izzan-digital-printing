<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceMaterial extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['factor' => 'decimal:4', 'is_active' => 'boolean'];
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
