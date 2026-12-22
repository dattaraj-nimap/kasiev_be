<?php

$pesapalSettingsPath = base_path('config.php');
$pesapalSettings = is_file($pesapalSettingsPath) ? require $pesapalSettingsPath : [];
$pesapalSettings = is_array($pesapalSettings) && is_array($pesapalSettings['pesapal'] ?? null)
    ? $pesapalSettings['pesapal']
    : [];

return [

    'pesapal' => [
        'base_url' => $pesapalSettings['base_url'] ?? 'https://cybqa.pesapal.com/pesapalv3/api',
        'public_base_url' => $pesapalSettings['public_base_url'] ?? null,
        'consumer_key' => $pesapalSettings['consumer_key'] ?? null,
        'consumer_secret' => $pesapalSettings['consumer_secret'] ?? null,
        'ipn_id' => $pesapalSettings['ipn_id'] ?? null,
    ],

    'kasiev' => [
        'frontend_url' => env('APP_ENV') === 'local'
            ? 'http://localhost/kasiev/frontend'
            : 'https://kasiev.freehosting.dev/frontend',
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have a
    | conventional file to locate their various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
