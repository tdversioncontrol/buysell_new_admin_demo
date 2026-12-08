<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'api_url' => env('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite'),
    ],

    'license_validator' => [
        'url' => env('LICENSE_VALIDATOR_URL', 'https://license.tdcatalog.com/home/validator'),
        'item_id' => env('LICENSE_VALIDATOR_ITEM_ID', '51588129'),
        'key' => env('APPSECRET'),
        'connect_timeout' => env('LICENSE_VALIDATOR_CONNECT_TIMEOUT', 5),
        'timeout' => env('LICENSE_VALIDATOR_TIMEOUT', 30),
    ],

    // Leave unset until the replacement server provides these API contracts.
    'license_reset' => [
        'url' => env('LICENSE_RESET_URL', ''),
        'support_url' => env('LICENSE_RESET_SUPPORT_URL', ''),
        'domain_verify_url' => env('LICENSE_DOMAIN_VERIFY_URL', ''),
        'domain_reset_url' => env('LICENSE_DOMAIN_RESET_URL', ''),
    ],

    'license_status' => [
        'url' => env('LICENSE_STATUS_URL', 'https://license.tdcatalog.com/api/license/status'),
        'key' => env('APPSECRET'),
        'connect_timeout' => env('LICENSE_STATUS_CONNECT_TIMEOUT', 5),
        'timeout' => env('LICENSE_STATUS_TIMEOUT', 10),
    ],

    // Renewal endpoints default to siblings of LICENSE_STATUS_URL on the same license server.
    'license_renewal' => [
        'plans_url' => env('LICENSE_PLANS_URL', preg_replace('#/license/status/?$#', '/plans', env('LICENSE_STATUS_URL', 'https://license.tdcatalog.com/api/license/status'))),
        'order_url' => env('LICENSE_RENEWAL_ORDER_URL', preg_replace('#/license/status/?$#', '/license/renew/order', env('LICENSE_STATUS_URL', 'https://license.tdcatalog.com/api/license/status'))),
        'verify_url' => env('LICENSE_RENEWAL_VERIFY_URL', preg_replace('#/license/status/?$#', '/license/renew/verify', env('LICENSE_STATUS_URL', 'https://license.tdcatalog.com/api/license/status'))),
        'project_id' => env('LICENSE_PROJECT_ID', 2),
        'connect_timeout' => env('LICENSE_RENEWAL_CONNECT_TIMEOUT', 5),
        'timeout' => env('LICENSE_RENEWAL_TIMEOUT', 15),
    ],

];
