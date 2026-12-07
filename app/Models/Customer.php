<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
        ];
    }

    protected $fillable = [
        'owner_id',
        'name',
        'phone_number',
    ];

    protected $hidden = [
        'owner_id',
    ];
}
