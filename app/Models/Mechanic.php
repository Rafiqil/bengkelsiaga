<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mechanic extends Model
{
    protected $fillable = [
        'user_id', 'phone', 'address', 'specialization', 'is_available',
        'commission_rate', 'last_latitude', 'last_longitude', 'last_located_at',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'commission_rate' => 'decimal:2',
            'last_latitude' => 'float',
            'last_longitude' => 'float',
            'last_located_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function locations(): HasMany { return $this->hasMany(MechanicLocation::class); }
}