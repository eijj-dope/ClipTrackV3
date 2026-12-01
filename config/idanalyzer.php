<?php

// Face and ID check at login and registration: done by ID Analyzer (https://www.idanalyzer.com), a paid identity
// verification service. The photos are sent from OUR SERVER to ID Analyzer. The API key never goes to the browser.
//
// Set these in .env (see docs/FACE_ID_LOGIN.md):
//   IDANALYZER_API_KEY=...        your key from https://portal2.idanalyzer.com  (required)
//   IDANALYZER_REGION=us          us or eu: where your ID Analyzer account lives
//   IDANALYZER_PROFILE=security_medium   a KYC profile: a preset (security_none, security_low, security_medium,
//                                 security_high) or the ID of a profile you made in the portal
return [
    'key' => env('IDANALYZER_API_KEY', ''),
    'region' => strtolower((string) env('IDANALYZER_REGION', 'us')),
    // Only for ID Fort (on-premise) or testing. Leave empty to use the cloud address of the region.
    'base_url' => env('IDANALYZER_BASE_URL', ''),
    'profile' => env('IDANALYZER_PROFILE', 'security_medium'),
    // The answer "review" means ID Analyzer is not sure. false = treat it like a refusal (safer).
    'accept_review' => filter_var(env('IDANALYZER_ACCEPT_REVIEW', false), FILTER_VALIDATE_BOOLEAN),
    'timeout' => (int) env('IDANALYZER_TIMEOUT', 40),
    // Only if you see "cURL error 60: SSL certificate problem" (XAMPP on Windows): full path to a cacert.pem file
    // (https://curl.se/ca/cacert.pem). Same idea as TEXTBEE_CA_BUNDLE.
    'ca_bundle' => env('IDANALYZER_CA_BUNDLE', ''),
];
