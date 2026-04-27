<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SMSService
{
    /**
     * Send an SMS using Africa's Talking API
     *
     * @param string $phone
     * @param string $message
     * @return array
     */
    public function send(string $phone, string $message): array
    {
        try {
            // Format phone number to 254XXXXXXXXX
            $formattedPhone = $this->formatPhoneNumber($phone);

            $username = env('AFRICASTALKING_APP_USERNAME', 'sandbox');
            $apiKey = env('AFRICASTALKING_APP_API_KEY');
            $senderId = env('AFRICASTALKING_APP_SENDER_ID');

            // Using Laravel's HTTP Client for bulletproof execution even if package fails
            $url = $username === 'sandbox' 
                ? 'https://api.sandbox.africastalking.com/version1/messaging'
                : 'https://api.africastalking.com/version1/messaging';

            $payload = [
                'username' => $username,
                'to'       => '+' . $formattedPhone,
                'message'  => $message,
            ];

            if (!empty($senderId)) {
                $payload['from'] = $senderId;
            }

            $response = Http::asForm()
                ->withHeaders([
                    'Accept' => 'application/json',
                    'apiKey' => $apiKey,
                ])
                ->post($url, $payload);

            $status = $response->successful() ? 'success' : 'failed';
            
            // Log to database
            SmsLog::create([
                'phone' => $formattedPhone,
                'message' => $message,
                'status' => $status,
                'response' => $response->body(),
            ]);

            return [
                'success' => $response->successful(),
                'response' => $response->json(),
            ];

        } catch (\Exception $e) {
            Log::error("SMS Sending failed: " . $e->getMessage());
            
            SmsLog::create([
                'phone' => $phone,
                'message' => $message,
                'status' => 'error',
                'response' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Format phone number to 254XXXXXXXXX
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Remove all non-numeric characters
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);

        // If starts with 0 (e.g. 0712345678), replace with 254
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '254' . ltrim($cleanPhone, '0');
        }

        return $cleanPhone;
    }
}
