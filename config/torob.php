<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Torob Integration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Torob API v3 product sync endpoint, the
    | /torob/v1/orders tracking endpoint and the outbound product webhook.
    |
    */

    // EdDSA (ed25519) JWT validation key (PEM public key Torob signs tokens with).
    'public_key' => env('TOROB_PUBLIC_KEY', 'MCowBQYDK2VwAyEAUvFTNNUggovAYyvrN/UhlwTuESv2+uHHf7VpHxdFCgo='),

    // Base64url-encoded 32-byte Ed25519 seed used ONLY to issue local dev tokens
    // via `php artisan torob:token`. Verify with TOROB_PUBLIC_KEY above.
    'dev_signing_seed' => env('TOROB_DEV_SIGNING_SEED', 'KG8q6w0ol+1NhwjW7Z/GbdSkuDcM4+u1Ph4oZ2y5D3A='),

    // Verification tolerances (seconds)
    'leeway' => (int) env('TOROB_JWT_LEEWAY', 60),

    // API endpoints
    'endpoints' => [
        'webhook' => env('TOROB_WEBHOOK_ENDPOINT', 'https://api.torob.com/update/webhook/v1/'),
        'orders_url_placeholder' => env('TOROB_ORDERS_URL_PLACEHOLDER', 'https://api.yourstore.com/torob/v1/orders'),
    ],

];