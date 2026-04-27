<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaService
{
    protected $baseUrl;
    protected $consumerKey;
    protected $consumerSecret;
    protected $shortcode;
    protected $passkey;
    protected $callbackUrl;

    public function __construct()
    {
        $this->baseUrl = config('mpesa.environment') == 'production' 
            ? 'https://api.safaricom.co.ke' 
            : 'https://sandbox.safaricom.co.ke';
        
        $this->consumerKey = config('mpesa.consumer_key');
        $this->consumerSecret = config('mpesa.consumer_secret');
        $this->shortcode = config('mpesa.shortcode');
        $this->passkey = config('mpesa.passkey');
        $this->callbackUrl = config('mpesa.callback_url');
    }

    public function getAccessToken()
    {
        return cache()->remember('mpesa_access_token', now()->addMinutes(50), function () {
            $response = Http::withBasicAuth($this->consumerKey, $this->consumerSecret)
                ->get($this->baseUrl . '/oauth/v1/generate?grant_type=client_credentials');

            if ($response->failed()) {
                Log::error('M-Pesa Auth Failed', ['response' => $response->body()]);
                return null;
            }

            return $response->json()['access_token'];
        });
    }

    public function stkPush($phone, $amount, $orderId, $accountReference = null, $transactionDesc = null)
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) return null;

        $timestamp = now()->format('YmdHis');
        $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

        // Format phone: 2547XXXXXXXX
        $phone = preg_replace('/^0/', '254', $phone);
        $phone = preg_replace('/^\+/', '', $phone);
        if (str_starts_with($phone, '254') && strlen($phone) == 12) {
            // Already formatted
        } else {
            // Add prefix if missing or handle other cases
            $phone = '254' . ltrim($phone, '0');
        }

        $payload = [
            'BusinessShortCode' => $this->shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => round($amount),
            'PartyA' => $phone,
            'PartyB' => $this->shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => $this->callbackUrl,
            'AccountReference' => $accountReference ?? 'Order #' . $orderId,
            'TransactionDesc' => $transactionDesc ?? 'Local Farm Connect Payment',
        ];

        Log::info('M-Pesa STK Push Payload', $payload);

        $response = Http::withToken($accessToken)
            ->post($this->baseUrl . '/mpesa/stkpush/v1/processrequest', $payload);

        if ($response->failed()) {
            Log::error('M-Pesa STK Push Failed', ['response' => $response->body()]);
        }

        return $response->json();
    }

    public function b2cPayout($phone, $amount, $orderId)
    {
        // For sandbox, B2C often requires manual registration/approval of initiator
        // We will simulate the payout but log the attempt as if it were real
        Log::info('[SIMULATED MPESA B2C]', [
            'order_id' => $orderId,
            'phone' => $phone,
            'amount' => $amount,
            'note' => 'In production, this would call /mpesa/b2c/v1/paymentrequest'
        ]);

        return [
            'ResultCode' => 0,
            'ResultDesc' => 'Success',
            'ConversationID' => 'SIM_' . uniqid(),
            'OriginatorConversationID' => 'SIM_' . uniqid(),
        ];
    }
}
