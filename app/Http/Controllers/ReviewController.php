<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Customer endpoint: Submit a review
     */
    public function store(Request $request)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'order_id' => 'nullable|exists:orders,id',
        ]);

        $review = Review::create([
            'customer_id' => auth()->id(), // Adjust if using customer guard/auth
            'order_id' => $request->order_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return response()->json([
            'message' => 'Review submitted successfully',
            'review' => $review
        ], 201);
    }

    /**
     * Customer endpoint: List logged-in customer's reviews
     */
    public function customerIndex()
    {
        $reviews = Review::where('customer_id', auth()->id())
            ->with('order:id,order_number')
            ->latest()
            ->get();

        return response()->json($reviews);
    }

    /**
     * Admin endpoint: List all reviews across the platform
     */
    public function adminIndex()
    {
        $reviews = Review::with(['customer:id,name,email,phone', 'order:id,order_number'])
            ->latest()
            ->get();

        return response()->json($reviews);
    }

    /**
     * Admin endpoint: Delete a review if necessary
     */
    public function destroy($id)
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return response()->json(['message' => 'Review deleted successfully']);
    }
}