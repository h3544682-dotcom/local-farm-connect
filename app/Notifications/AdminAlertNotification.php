<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use App\Channels\AfricasTalkingChannel;

class AdminAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $data;
    protected $alertType;

    public function __construct($data, $alertType)
    {
        $this->data = $data;
        $this->alertType = $alertType;
    }

    public function via($notifiable)
    {
        return [AfricasTalkingChannel::class];
    }

    public function toAfricasTalking($notifiable)
    {
        $content = "Admin Alert: System notification.";

        if ($this->alertType === 'new_farmer') {
            $content = "New farmer registration: {$this->data->name} ({$this->data->phone}) pending approval.";
        } elseif ($this->alertType === 'payout_failure') {
            $content = "URGENT: Payout for Order #{$this->data->order_number} to farmer {$this->data->farmer->name} failed. Check admin panel.";
        }

        return [
            'content' => $content,
            'type' => 'admin_alert'
        ];
    }
}
