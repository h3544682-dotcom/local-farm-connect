<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use App\Channels\AfricasTalkingChannel;
use App\Models\Order;

class OrderPaidNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function via($notifiable)
    {
        return [AfricasTalkingChannel::class];
    }

    public function toAfricasTalking($notifiable)
    {
        return [
            'content' => "Local Farm Connect: Payment for Order #{$this->order->order_number} confirmed. KES{$this->order->total_amount}. Farmer will prepare your order.",
            'type' => 'order_paid'
        ];
    }
}
