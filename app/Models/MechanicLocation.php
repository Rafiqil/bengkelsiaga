<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MechanicLocation extends Model
{
    public $timestamps = false;

    protected $fillable = ['mechanic_id', 'order_id', 'latitude', 'longitude', 'recorded_at'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'recorded_at' => 'datetime'];
    }

    public function mechanic(): BelongsTo { return $this->belongsTo(Mechanic::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}