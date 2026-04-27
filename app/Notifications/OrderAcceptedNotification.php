<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use App\Channels\AfricasTalkingChannel;
use App\Models\Order;

class OrderAcceptedNotification extends Notification implements ShouldQueue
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
            'content' => "Local Farm Connect: Farmer {$this->order->farmer->name} has accepted your Order #{$this->order->order_number}. They will prepare it for delivery.",
            'type' => 'order_accepted'
        ];
    }
}
