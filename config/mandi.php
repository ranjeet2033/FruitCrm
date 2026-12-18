<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WebSerial Weighing Scale Integration
    |--------------------------------------------------------------------------
    | When enabled, the Inward/Challan screen activates the WebSerial API
    | "Connect Scale" button to stream live weights from a serial indicator.
    */
    'webserial_enabled' => (bool) env('MANDI_WEBSERIAL_ENABLED', false),
    'upi_gateway_enabled' => (bool) env('MANDI_UPI_GATEWAY_ENABLED', false),
];
