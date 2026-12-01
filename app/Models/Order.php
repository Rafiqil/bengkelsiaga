<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'customer_id', 'vehicle_id', 'mechanic_id', 'service_category_id',
        'problem_description', 'notes', 'latitude', 'longitude', 'address', 'status',
        'labor_cost', 'additional_cost', 'additional_cost_note', 'parts_total', 'total_amount',
        'mechanic_notes', 'payment_status',
        'accepted_at', 'arrived_at', 'started_at', 'completed_at', 'paid_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'labor_cost' => 'decimal:2',
            'additional_cost' => 'decimal:2',
            'parts_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'accepted_at' => 'datetime',
            'arrived_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function mechanic(): BelongsTo { return $this->belongsTo(Mechanic::class); }
    public function category(): BelongsTo { return $this->belongsTo(ServiceCategory::class, 'service_category_id'); }
    public function histories(): HasMany { return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at'); }
    public function services(): HasMany { return $this->hasMany(OrderService::class); }
    public function parts(): HasMany { return $this->hasMany(OrderPart::class); }
    public function rejections(): HasMany { return $this->hasMany(OrderRejection::class); }
    public function locations(): HasMany { return $this->hasMany(MechanicLocation::class); }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }
    public function receipt(): HasOne { return $this->hasOne(Receipt::class); }
    public function review(): HasOne { return $this->hasOne(Review::class); }
    public function photos(): HasMany { return $this->hasMany(OrderPhoto::class)->orderBy('id'); }

    public function isActive(): bool
    {
        return ! in_array($this->status, [OrderStatus::PembayaranSelesai, OrderStatus::Dibatalkan], true);
    }
}