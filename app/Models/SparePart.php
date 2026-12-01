<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SparePart extends Model
{
    protected $fillable = ['sku', 'name', 'vehicle_type', 'price', 'stock', 'min_stock', 'is_active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany { return $this->hasMany(InventoryTransaction::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }

    public function scopeLowStock(Builder $q): Builder
    {
        return $q->whereColumn('stock', '<=', 'min_stock');
    }

    public function isLowStock(): bool { return $this->stock <= $this->min_stock; }
}