<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\SmsMessage;

class AfricasTalkingChannel
{
    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return void
     */
    public function send($notifiable, Notification $notification)
    {
        if (!method_exists($notification, 'toAfricasTalking')) {
            return;
        }

        $messageData = $notification->toAfricasTalking($notifiable);
        $recipient = $notifiable->routeNotificationFor('africastalking') ?: $notifiable->phone;

        if (!$recipient) {
            Log::error("SMS Notification failed: No phone number for user ID " . $notifiable->id);
            return;
        }

        $username = config('services.at.username', 'sandbox');
        $apiKey = config('services.at.key');
        $from = config('services.at.sender_id', 'Sandbox');

        // Log locally first
        $smsLog = SmsMessage::create([
            'user_id' => $notifiable->id,
            'recipient_phone' => $recipient,
            'message' => $messageData['content'],
            'type' => $messageData['type'] ?? 'notification',
            'status' => 'pending'
        ]);

        if (!$apiKey) {
            Log::warning("Africa's Talking API key missing. SMS logged but not sent.");
            return;
        }

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded',
                'apikey' => $apiKey
            ])->asForm()->post('https://api.africastalking.com/version1/messaging', [
                'username' => $username,
                'to' => $recipient,
                'message' => $messageData['content'],
                'from' => $from
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $recipients = $data['SMSMessageData']['Recipients'] ?? [];
                $msgId = $recipients[0]['messageId'] ?? null;
                
                $smsLog->update([
                    'status' => 'sent',
                    'africastalking_message_id' => $msgId
                ]);
            } else {
                $smsLog->update(['status' => 'failed']);
                Log::error("Africa's Talking API Error: " . $response->body());
            }
        } catch (\Exception $e) {
            $smsLog->update(['status' => 'failed']);
            Log::error("SMS Sending Exception: " . $e->getMessage());
        }
    }
}
