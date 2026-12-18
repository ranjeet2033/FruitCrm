<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WebSerial Weighing Scale Integration
    |--------------------------------------------------------------------------
    | When enabled, the Inward/Challan screen activates the WebSerial API
    | "Connect Scale" button to stream live weights from a serial indicator.
    */
    'version' => env('APP_VERSION', '1.0.0'),
    'webserial_enabled' => (bool) env('MANDI_WEBSERIAL_ENABLED', false),
    'upi_gateway_enabled' => (bool) env('MANDI_UPI_GATEWAY_ENABLED', false),
    'messaging_driver' => env('MANDI_MESSAGING_DRIVER', 'log'),
    'whatsapp' => [
        'phone_number_id' => env('MANDI_WA_PHONE_NUMBER_ID', ''),
        'access_token' => env('MANDI_WA_ACCESS_TOKEN', ''),
    ],
    'sms' => [
        'endpoint' => env('MANDI_SMS_ENDPOINT', ''),
        'api_key' => env('MANDI_SMS_API_KEY', ''),
        'sender_id' => env('MANDI_SMS_SENDER_ID', 'MANDI'),
    ],
];
