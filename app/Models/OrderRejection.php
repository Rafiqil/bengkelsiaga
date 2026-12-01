<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderRejection extends Model
{
    protected $fillable = ['order_id', 'mechanic_id'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function mechanic(): BelongsTo { return $this->belongsTo(Mechanic::class); }
}