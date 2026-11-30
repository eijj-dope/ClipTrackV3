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
        // textbee = send from your own Android phone through TextBee (needs TEXTBEE_API_KEY, see docs/SMS_TEXTBEE.md)
        'driver' => env('SMS_DRIVER', 'log'),
        'sender' => env('SMS_SENDER_NAME', ''),
        'semaphore_key' => env('SEMAPHORE_API_KEY', ''),
        'textbee_key' => env('TEXTBEE_API_KEY', ''),
        'textbee_device' => env('TEXTBEE_DEVICE_ID', ''),          // optional: which phone sends (empty = your default phone)
        'textbee_sim' => env('TEXTBEE_SIM_SLOT', ''),              // optional, dual-SIM phones: 0 = SIM 1, 1 = SIM 2
        'textbee_url' => env('TEXTBEE_BASE_URL', 'https://api.textbee.dev/api/v1'),
        // Only if you see "cURL error 60: SSL certificate problem": full path to a cacert.pem file (https://curl.se/ca/cacert.pem)
        'textbee_ca_bundle' => env('TEXTBEE_CA_BUNDLE', ''),
        // Which events send a text. "all", or a list such as: confirmed,reminder,feedback
        // (events: received, confirmed, cancelled, rescheduled, reminder, feedback). Fewer texts = the free TextBee plan lasts longer.
        'events' => env('SMS_EVENTS', 'all'),
    ],
];
