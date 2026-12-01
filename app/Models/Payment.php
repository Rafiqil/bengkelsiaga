<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'method', 'amount', 'status', 'reference', 'is_demo', 'paid_at', 'confirmed_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_demo' => 'boolean', 'paid_at' => 'datetime'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function confirmer(): BelongsTo { return $this->belongsTo(User::class, 'confirmed_by'); }
    public function receipt(): HasOne { return $this->hasOne(Receipt::class); }

    public function methodLabel(): string
    {
        return match ($this->method) {
            'tunai' => 'Tunai',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            default => $this->method,
        };
    }
}