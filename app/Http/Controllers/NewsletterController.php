<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NewsletterController extends Controller
{
    // Public method: Subscribe from the frontend footer
    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:newsletter_subscribers,email'
        ], [
            'email.unique' => 'This email is already subscribed!'
        ]);

        NewsletterSubscriber::create(['email' => $request->email]);
        
        return response()->json(['message' => 'Successfully subscribed!']);
    }

    // Admin method: Get all subscribers
    public function index()
    {
        return response()->json(NewsletterSubscriber::orderBy('created_at', 'desc')->get());
    }

    // Admin method: Delete a subscriber
    public function destroy($id)
    {
        $subscriber = NewsletterSubscriber::findOrFail($id);
        $subscriber->delete();
        
        return response()->json(['message' => 'Subscriber removed.']);
    }

    // Admin method: Send Bulk Email Broadcast
    public function bulkEmail(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:150',
            'message' => 'required|string'
        ]);

        $subscribers = NewsletterSubscriber::pluck('email');

        if ($subscribers->isEmpty()) {
            return response()->json(['message' => 'No subscribers found.'], 400);
        }

        $successCount = 0;

        foreach ($subscribers as $email) {
            try {
                Mail::raw($request->message, function ($mail) use ($email, $request) {
                    $mail->to($email)
                         ->subject($request->subject);
                });
                $successCount++;
            } catch (\Exception $e) {
                Log::error("Failed to send newsletter to {$email}: " . $e->getMessage());
                // Continue to the next email even if one fails
            }
        }

        return response()->json([
            'message' => "Emails dispatched successfully to {$successCount} subscribers."
        ]);
    }
}