<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockItem extends Model {
    use HasFactory;
    protected $fillable = ['name', 'category', 'current_quantity', 'unit'];
    public function purchases() { return $this->hasMany(Purchase::class); }
}