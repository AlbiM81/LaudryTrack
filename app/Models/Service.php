<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'price',
        'unit',
        'estimated_days',
    ];

    protected $hidden = [
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'price' => 'decimal:2',
            'estimated_days' => 'integer',
        ];
    }
}
