<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vehicle extends Model
{
    protected $fillable = ['customer_id', 'type', 'brand', 'model', 'plate_number'];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }

    public function label(): string
    {
        return trim("{$this->brand} {$this->model}");
    }
}