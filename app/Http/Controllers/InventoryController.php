<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\StockUsage;
use App\Models\Purchase;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    // --- STOCK MANAGEMENT ---
    public function getStock()
    {
        return response()->json(StockItem::orderBy('category')->get());
    }

    public function storeStockItem(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:255', // e.g., Detergent, Packaging
            'current_quantity' => 'numeric|min:0',
            'unit' => 'nullable|string|max:50', // e.g., Ltrs, Kgs, Pcs
        ]);

        $item = StockItem::create($validated);
        return response()->json(['message' => 'Stock item added', 'item' => $item], 201);
    }

    // --- STOCK USAGE & DAILY DEDUCTIONS ---
    public function getUsage()
    {
        // Fetches usage logs and includes the related stock item name and unit
        $usages = StockUsage::with('stockItem')->orderBy('usage_date', 'desc')->get();
        return response()->json($usages);
    }

    public function recordUsage(Request $request)
    {
        $validated = $request->validate([
            'stock_item_id' => 'required|exists:stock_items,id',
            'quantity_used' => 'required|numeric|min:0.01',
            'usage_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        // Find the stock item and mathematically deduct the quantity used
        $stockItem = StockItem::findOrFail($validated['stock_item_id']);
        
        // Optional safety check: Prevent negative inventory if preferred, or allow it
        $stockItem->current_quantity -= $validated['quantity_used'];
        $stockItem->save();

        // Save the usage log
        $usage = StockUsage::create($validated);

        return response()->json([
            'message' => 'Stock usage recorded and inventory deducted successfully',
            'usage' => $usage->load('stockItem')
        ], 201);
    }

    // --- PURCHASES ---
    public function getPurchases()
    {
        return response()->json(Purchase::with('stockItem')->orderBy('purchase_date', 'desc')->get());
    }

    public function storePurchase(Request $request)
    {
        $validated = $request->validate([
            'stock_item_id' => 'nullable|exists:stock_items,id',
            'item_name' => 'required|string|max:255',
            'quantity' => 'nullable|numeric|min:0',
            'total_cost' => 'required|numeric|min:0',
            'purchase_date' => 'required|date',
            'supplier' => 'nullable|string|max:255',
        ]);

        $purchase = Purchase::create($validated);

        // Auto-increment the stock if this purchase is linked to a tracked stock item
        if ($purchase->stock_item_id && $purchase->quantity) {
            $stockItem = StockItem::find($purchase->stock_item_id);
            if ($stockItem) {
                $stockItem->current_quantity += $purchase->quantity;
                $stockItem->save();
            }
        }

        return response()->json(['message' => 'Purchase recorded successfully', 'purchase' => $purchase], 201);
    }
}