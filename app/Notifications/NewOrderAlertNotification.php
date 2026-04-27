<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use App\Channels\AfricasTalkingChannel;
use App\Models\Order;

class NewOrderAlertNotification extends Notification implements ShouldQueue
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
            'content' => "New Order! You have a new order #{$this->order->order_number} for KES {$this->order->total_amount}. Dial *384# to accept.",
            'type' => 'new_order'
        ];
    }
}
