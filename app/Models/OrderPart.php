<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPart extends Model
{
    protected $fillable = ['order_id', 'spare_part_id', 'name', 'price', 'qty'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'qty' => 'integer'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }

    public function subtotal(): float { return (float) $this->price * $this->qty; }
}