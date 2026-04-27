<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use App\Channels\AfricasTalkingChannel;
use App\Models\Payout;

class PayoutCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $payout;

    public function __construct(Payout $payout)
    {
        $this->payout = $payout;
    }

    public function via($notifiable)
    {
        return [AfricasTalkingChannel::class];
    }

    public function toAfricasTalking($notifiable)
    {
        $farmerShare = $this->payout->amount;
        return [
            'content' => "Local Farm Connect: Payment of KES{$farmerShare} (KES{$this->payout->order->total_amount} - 5% fee) for Order #{$this->payout->order->order_number} sent to your M-Pesa.",
            'type' => 'payout_completed'
        ];
    }
}
