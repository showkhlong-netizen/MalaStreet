<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'kitchen_step' => 'integer',
        'cooking_started_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'soup_extra' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'cash_received' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'paid_cash_amount' => 'decimal:2',
        'paid_transfer_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'completed_at' => 'datetime',
        'is_cod' => 'boolean',
        'delivery_lat' => 'float',
        'delivery_lng' => 'float',
        'delivery_fee' => 'decimal:2',
        'cod_expected_amount' => 'decimal:2',
        'cod_collected_amount' => 'decimal:2',
        'cod_change_amount' => 'decimal:2',
        'cod_remitted_at' => 'datetime',
        'rider_lat' => 'float',
        'rider_lng' => 'float',
        'rider_location_updated_at' => 'datetime',
        'rider_assigned_at' => 'datetime',
        'rider_picked_up_at' => 'datetime',
        'rider_arrived_at' => 'datetime',
        'rider_delivered_at' => 'datetime',
        'pod_lat' => 'float',
        'pod_lng' => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
