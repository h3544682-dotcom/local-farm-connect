<?php

return [
    'mpesa' => [
        'env' => env('MPESA_ENV', 'sandbox'),
        'key' => env('MPESA_CONSUMER_KEY'),
        'secret' => env('MPESA_CONSUMER_SECRET'),
        'shortcode' => env('MPESA_SHORTCODE', '174379'),
        'passkey' => env('MPESA_PASSKEY'),
        'b2c_shortcode' => env('MPESA_B2C_SHORTCODE', '600999'),
        'b2c_initiator' => env('MPESA_B2C_INITIATOR', 'testapi'),
        'b2c_security' => env('MPESA_B2C_SECURITY_CREDENTIAL'),
    ],
    'at' => [
        'username' => env('AT_USERNAME', 'sandbox'),
        'key' => env('AT_API_KEY'),
        'sender_id' => env('AT_SENDER_ID'),
    ],
];
