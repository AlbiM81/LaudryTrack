<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'owner_id',
        'order_code',
        'service_id',
        'customer_name',
        'service_type',
        'weight_kg',
        'quantity',
        'unit',
        'price_per_kg',
        'unit_price',
        'estimated_days',
        'total',
        'status',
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
            'estimated_days' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
