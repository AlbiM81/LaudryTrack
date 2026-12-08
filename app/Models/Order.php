<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $appends = ['is_late'];

    protected $fillable = [
        'owner_id',
        'order_code',
        'service_id',
        'customer_name',
        'customer_phone',
        'customer_whatsapp_opt_in',
        'service_type',
        'weight_kg',
        'quantity',
        'unit',
        'price_per_kg',
        'unit_price',
        'estimated_days',
        'estimated_ready_at',
        'completed_at',
        'total',
        'status',
        'payment_status',
        'payment_amount',
        'payment_method',
        'paid_at',
    ];

    protected $hidden = [
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'weight_kg' => 'decimal:2',
            'quantity' => 'decimal:2',
            'price_per_kg' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'total' => 'decimal:2',
            'payment_amount' => 'decimal:2',
            'estimated_days' => 'integer',
            'customer_whatsapp_opt_in' => 'boolean',
            'estimated_ready_at' => 'date:Y-m-d',
            'completed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getIsLateAttribute(): bool
    {
        if (
            ! $this->estimated_ready_at
            || ! in_array($this->status, ['menunggu', 'diproses'], true)
        ) {
            return false;
        }

        $referenceDate = now('Asia/Jakarta')->toDateString();

        return $referenceDate !== null
            && $referenceDate > $this->estimated_ready_at->toDateString();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(OrderNotification::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }
}
