<?php

declare(strict_types=1);

use Billplz\Laravel\ConfigHelper;

return [
    /*
    |--------------------------------------------------------------------------
    | API key
    |--------------------------------------------------------------------------
    | Used for Basic authentication against the Billplz API.
    */
    'api_key' => (string) ConfigHelper::env('BILLPLZ_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | X-Signature key (webhooks)
    |--------------------------------------------------------------------------
    | Secret used to verify webhook payloads (HMAC-SHA256).
    */
    'x_signature_key' => (string) ConfigHelper::env('BILLPLZ_X_SIGNATURE_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Sandbox
    |--------------------------------------------------------------------------
    | When true (default), use sandbox hosts. Set false for production.
    */
    'sandbox' => filter_var(ConfigHelper::env('BILLPLZ_SANDBOX', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Default HTTP API version prefix (v3, v4, v5)
    |--------------------------------------------------------------------------
    | Resources may override per-endpoint generation.
    */
    'default_api_version' => (string) ConfigHelper::env('BILLPLZ_DEFAULT_API_VERSION', 'v3'),

    /*
    |--------------------------------------------------------------------------
    | Route paths (callback + webhook)
    |--------------------------------------------------------------------------
    | Use these values when registering routes to the package controllers (see Laravel README).
    | Add webhook_path to VerifyCsrfToken::$except (no leading slash).
    */
    'webhook_path' => 'webhooks/billplz',
    'callback_path' => 'payments/billplz/return',

    /*
    | Query string key Billplz appends on callback_url redirect (check API docs for your version).
    */
    'callback_bill_id_query' => 'id',

    /*
    |--------------------------------------------------------------------------
    | Package routes (optional)
    |--------------------------------------------------------------------------
    | When enabled, this package automatically registers the webhook and callback
    | endpoints using the controllers shipped by the package.
    |
    | Defaults:
    | - middleware: ['api'] (avoids CSRF, sessions, and cookies by default)
    | - names: billplz.webhook, billplz.callback
    |
    | You can disable this and register routes manually if you need full control.
    */
    'routes' => [
        'enabled' => true,
        'middleware' => ['api'],
    ],
];
