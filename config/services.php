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

    'advanta_sms' => [
        'base_url' => env('ADVANTA_SMS_BASE_URL', 'https://quicksms.advantasms.com/api/services'),
        'partner_id' => env('ADVANTA_SMS_PARTNER_ID'),
        'api_key' => env('ADVANTA_SMS_API_KEY'),
        'shortcode' => env('ADVANTA_SMS_SHORTCODE'),
        'timeout' => (int) env('ADVANTA_SMS_TIMEOUT', 15),
    ],

    'africastalking' => [
        'base_url' => env('AFRICASTALKING_BASE_URL'),
        'username' => env('AFRICASTALKING_USERNAME'),
        'api_key' => env('AFRICASTALKING_API_KEY'),
        'sender_id' => env('AFRICASTALKING_SENDER_ID'),
        'timeout' => (int) env('AFRICASTALKING_TIMEOUT', 15),
    ],

];
