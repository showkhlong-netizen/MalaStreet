<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiderCodSettlement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'orders_count' => 'integer',
        'total_cash_amount' => 'decimal:2',
        'total_transfer_amount' => 'decimal:2',
        'remitted_at' => 'datetime',
    ];
}
