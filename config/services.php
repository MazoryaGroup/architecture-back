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
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'group_id'  => env('TELEGRAM_GROUP_ID'),
    ],
    'smsir' => [
        'api_key' => env('SMSIR_API_KEY'),
        'line_number' => env('SMSIR_LINE_NUMBER'),
        'template_id' => env('SMSIR_OTP_TEMPLATE_ID'),
    ],
    'zarinpal' => [

        'mode' => env('ZARINPAL_MODE', 'sandbox'),

        'live_enabled' => env('ZARINPAL_LIVE_ENABLED', false),

        'sandbox_merchant_id' => env(
            'ZARINPAL_SANDBOX_MERCHANT_ID'
        ),

        'live_merchant_id' => env(
            'ZARINPAL_LIVE_MERCHANT_ID'
        ),

        'callback_url' => env(
            'ZARINPAL_CALLBACK_URL'
        ),
        'frontend_return_url' => env(
            'ZARINPAL_FRONTEND_RETURN_URL'
        ),
        'recovery_enabled' => env(
            'ZARINPAL_RECOVERY_ENABLED',
            false
        ),

    ],
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'analysis_model' => env(
            'OPENAI_ANALYSIS_MODEL',
            'gpt-6.2-sol'
        ),
        'max_output_tokens' => (int) env(
            'OPENAI_MAX_OUTPUT_TOKENS',
            8000
        ),
        'image_model' => env(
            'OPENAI_IMAGE_MODEL',
            'gpt-image-2.6-sunburst'
        ),

        'image_quality' => env(
            'OPENAI_IMAGE_QUALITY',
            'medium'
        ),

        'image_size' => env(
            'OPENAI_IMAGE_SIZE',
            '1536x1024'
        ),
    ],
    'skybox' => [

        'api_key' => env('SKYBOX_API_KEY'),

        'model_version' => (int) env(
            'SKYBOX_MODEL_VERSION',
            4
        ),

        'style_id' => (int) env(
            'SKYBOX_STYLE_ID',
            0
        ),

        'variant_id' => (int) env(
            'SKYBOX_VARIANT_ID',
            1
        ),
        'prompt_max_chars' => (int) env(
            'SKYBOX_PROMPT_MAX_CHARS', 600
        ),

        'negative_max_chars' => (int) env(
            'SKYBOX_NEGATIVE_MAX_CHARS', 250
        ),

    ],

];
