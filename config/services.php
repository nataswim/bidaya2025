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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Notifications de l'application (Web Push) : clés générées une seule fois avec « php artisan push:vapid »
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:' . env('MAIL_FROM_ADDRESS', 'contact@nataswim.fr')),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Boutique : affiliation Amazon et Creators API (identifiants dans le .env, jamais dans le code)
    'amazon' => [
        'tag' => env('AMAZON_ASSOCIATE_TAG', 'nataswim-21'),
        'marketplace' => env('AMAZON_MARKETPLACE', 'www.amazon.fr'),
        'credential_id' => env('AMAZON_CREATORS_CREDENTIAL_ID'),
        'credential_secret' => env('AMAZON_CREATORS_CREDENTIAL_SECRET'),
        'token_url' => env('AMAZON_CREATORS_TOKEN_URL', 'https://api.amazon.co.uk/auth/o2/token'),
        'api_url' => env('AMAZON_CREATORS_API_URL', 'https://creatorsapi.amazon/catalog/v1'),
        // Auteur des « Avis Nataswim » dans les données structurées (Google demande le nom d'une personne)
        'review_author' => env('SHOP_REVIEW_AUTHOR', 'Hassan EL HAOUAT'),
    ],

    // Claude (Anthropic) : boutons « Optimiser avec l'IA » de la fiche produit de la boutique
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
        'api_url' => env('ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),
        'timeout' => (int) env('ANTHROPIC_TIMEOUT', 60),
    ],

];
