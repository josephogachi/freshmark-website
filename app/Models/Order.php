<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use SoftDeletes;

   protected $fillable = [
        'order_number',
        'tracking_barcode',
        'customer_id',
        'branch_id',
        'status',
        'payment_status',
        'payment_method',
        'delivery_method', 
        'total_amount',
        'discount',
        'collection_time',
        'special_instructions',
    ];
    
    protected $casts = [
        'total_amount' => 'decimal:2',
        'discount' => 'decimal:2',        // Added cast
        'collection_time' => 'datetime',  // Added cast
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}