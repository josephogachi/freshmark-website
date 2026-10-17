<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model {
    use HasFactory;
    protected $fillable = ['stock_item_id', 'item_name', 'quantity', 'total_cost', 'purchase_date', 'supplier'];
    public function stockItem() { return $this->belongsTo(StockItem::class); }
}