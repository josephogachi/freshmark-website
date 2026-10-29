<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class AdminNewOrderAlert extends Notification
{
    use Queueable;

    public $order;

    /**
     * Extra details passed from the controller:
     * distance_km, latitude, longitude, pickup_address, testing_mode
     */
    public $details;

    public function __construct($order, array $details = [])
    {
        $this->order   = $order;
        $this->details = $details;
    }

    // This notification is sent by email only
    public function via($notifiable)
    {
        return ['mail'];
    }

    /** Join "Label: value" pairs into one block with line breaks between them. */
    private function block(array $rows): string
    {
        $lines = [];
        foreach ($rows as $label => $value) {
            $lines[] = '**' . $label . ':** ' . $value;
        }

        return implode("  \n", $lines);
    }

    public function toMail($notifiable)
    {
        $order    = $this->order;
        $customer = $order->customer;
        $d        = $this->details;

        // ---- Payment ----
        $isPaid = $order->payment_status === 'paid';
        $amount = 'KES ' . number_format((float) $order->total_amount, 2);

        if ($isPaid) {
            $paymentStatus = 'Paid';
            $amountDue     = 'KES 0.00 (already paid)';
            $subjectTag    = 'Paid';
        } elseif ($order->payment_method === 'pay_on_delivery') {
            $paymentStatus = 'Not paid. The customer will pay on delivery or pickup.';
            $amountDue     = $amount;
            $subjectTag    = 'Pay on delivery';
        } else {
            $paymentStatus = 'Not paid';
            $amountDue     = $amount;
            $subjectTag    = 'Unpaid';
        }

        // ---- Location ----
        $pickupAddress = $d['pickup_address'] ?? $order->special_instructions ?? 'N/A';

        $distance = isset($d['distance_km'])
            ? $d['distance_km'] . ' km from the shop'
            : 'Not available (the customer did not share their location)';

        $lat    = $d['latitude'] ?? null;
        $lng    = $d['longitude'] ?? null;
        $mapUrl = ($lat !== null && $lng !== null)
            ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng
            : null;

        // ---- Scheduled time ----
        $time = $order->collection_time;
        if ($time && ! $time instanceof Carbon) {
            try {
                $time = Carbon::parse($time);
            } catch (\Throwable $e) {
                $time = null;
            }
        }
        $timeText = $time ? $time->format('l, d F Y \a\t H:i') : (string) $order->collection_time;

        // ---- Build the email ----
        $mail = (new MailMessage)
            ->subject('New Online Order ' . $order->order_number . ' (' . $subjectTag . ')')
            ->greeting('Hello Team,')
            ->line('A new pickup request has been submitted online and requires your attention.')

            ->line('### Customer')
            ->line($this->block([
                'Name'  => $customer->name ?? 'N/A',
                'Phone' => $customer->phone ?? 'N/A',
                'Email' => $customer->email ?? 'N/A',
            ]))

            ->line('### Payment')
            ->line($this->block([
                'Status'            => $paymentStatus,
                'Amount to collect' => $amountDue,
            ]))

            ->line('### Pickup Details')
            ->line($this->block([
                'Pickup point'   => $pickupAddress,
                'Distance'       => $distance,
                'Scheduled time' => $timeText,
            ]));

        if ($mapUrl) {
            $mail->line('[View the pickup location on Google Maps](' . $mapUrl . ')');
        }

        // ---- Order summary ----
        $mail->line('### Order Summary')
            ->line('**Order number:** ' . $order->order_number);

        $itemLines = [];
        foreach ($order->items ?? [] as $item) {
            $name        = $item->pricingRule->item_name ?? 'Item';
            $itemLines[] = '- ' . $name . ' x ' . $item->quantity . ' (KES ' . number_format((float) $item->subtotal, 2) . ')';
        }
        if ($itemLines) {
            $mail->line(implode("\n", $itemLines));
        }

        $totals = [];
        if ((float) $order->discount > 0) {
            $totals['Loyalty discount'] = 'KES ' . number_format((float) $order->discount, 2);
        }
        $totals['Order total'] = $amount;
        $mail->line($this->block($totals));

        if (! empty($d['testing_mode'])) {
            $mail->line('Note: the system is in testing mode, so the pickup zone restriction is not enforced.');
        }

        return $mail
            ->action('View Order Dashboard', url('https://freshmarkdrycleaners.co.ke/login'))
            ->line('Please sign in to contact the customer and assign a rider.')
            ->salutation('Regards, FreshMark Order System');
    }
}