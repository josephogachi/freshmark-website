<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $order;

    public function __construct($order)
    {
        $this->order = $order;
    }

    // Delivery channels: dashboard bell + email
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** Short payment description used in the email and the dashboard. */
    private function paymentText(): string
    {
        if ($this->order->payment_status === 'paid') {
            return 'Paid';
        }

        return $this->order->payment_method === 'pay_on_delivery'
            ? 'Not paid (pay on delivery or pickup)'
            : 'Not paid';
    }

    private function scheduledText(): string
    {
        $time = $this->order->collection_time;

        if (! $time) {
            return 'N/A';
        }

        try {
            return Carbon::parse($time)->format('l, d F Y \a\t H:i');
        } catch (\Throwable $e) {
            return (string) $time;
        }
    }

    // 1. The email
    public function toMail(object $notifiable): MailMessage
    {
        $order    = $this->order;
        $customer = $order->customer;
        $isPaid   = $order->payment_status === 'paid';
        $tag      = $isPaid ? 'Paid' : ($order->payment_method === 'pay_on_delivery' ? 'Pay on delivery' : 'Unpaid');

        $details = [
            '**Order number:** ' . $order->order_number,
            '**Customer:** ' . ($customer->name ?? 'N/A'),
            '**Phone:** ' . ($customer->phone ?? 'N/A'),
            '**Payment:** ' . $this->paymentText(),
            '**Order total:** KES ' . number_format((float) $order->total_amount, 2),
            '**Scheduled time:** ' . $this->scheduledText(),
        ];

        return (new MailMessage)
            ->subject('New Online Order ' . $order->order_number . ' (' . $tag . ')')
            ->greeting('Hello ' . ($notifiable->name ?? 'Team') . ',')
            ->line('A new laundry order has been placed online.')
            ->line(implode("  \n", $details))
            ->line('**Pickup details:** ' . ($order->special_instructions ?: 'N/A'))
            ->action('View Order Dashboard', url('/admin/orders'))
            ->line('Please sign in to process this order.')
            ->salutation('Regards, FreshMark Order System');
    }

    // 2. The dashboard (bell) entry
    public function toDatabase(object $notifiable): array
    {
        $customerName = $this->order->customer->name ?? 'a customer';

        return [
            'title'    => 'New Online Order',
            'message'  => 'Order ' . $this->order->order_number . ' from ' . $customerName
                . ' for KES ' . number_format((float) $this->order->total_amount, 2)
                . ' (' . $this->paymentText() . ')',
            'order_id' => $this->order->id,
            'type'     => 'order',
        ];
    }
}