<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockUsage extends Model
{
    protected $fillable = ['stock_item_id', 'quantity_used', 'usage_date', 'notes'];

    /**
     * Define the relationship to the StockItem model.
     * This matches the ->with('stockItem') call in your InventoryController.
     */
    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}