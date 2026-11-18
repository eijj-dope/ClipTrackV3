<?php

// Shop details and message settings. Values come from your .env file (see README-INTEGRATIONS.txt).
return [
    'name' => env('SHOP_NAME', 'ClipTop Barbers'),
    'address' => env('SHOP_ADDRESS', '123 Sample Street, Batangas City'),
    'phone' => env('SHOP_PHONE', '0917 000 0000'),

    // A Google Maps link to the shop. Used for the "Get directions" link in emails. Optional.
    'maps_url' => env('SHOP_MAPS_URL', ''),

    // Email is on. Texts (SMS) are OFF until you set NOTIFY_SMS=true in .env, because every text costs money.
    'notify' => [
        'email' => filter_var(env('NOTIFY_EMAIL', true), FILTER_VALIDATE_BOOLEAN),
        'sms' => filter_var(env('NOTIFY_SMS', false), FILTER_VALIDATE_BOOLEAN),
    ],

    // Face + ID check at login for people who registered their face and ID (Face and ID page).
    // Set BIOMETRIC_LOGIN=false in .env to switch it off (for example while testing without a camera).
    'biometric_login' => filter_var(env('BIOMETRIC_LOGIN', true), FILTER_VALIDATE_BOOLEAN),

    'sms' => [
        // log = only write texts to storage/logs/laravel.log (safe for testing, costs nothing)
        // semaphore = really send through Semaphore (needs SEMAPHORE_API_KEY and load/credits)
        'driver' => env('SMS_DRIVER', 'log'),
        'sender' => env('SMS_SENDER_NAME', ''),
        'semaphore_key' => env('SEMAPHORE_API_KEY', ''),
        'textbee_key'       => env('TEXTBEE_API_KEY', ''),
        'textbee_device_id' => env('TEXTBEE_DEVICE_ID', ''),
    ],
];
