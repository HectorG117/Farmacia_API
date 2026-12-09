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

    /*
    | Proyecto final: APIs de terceros. Todas las claves se leen del archivo .env
    | (en Railway: pestaña Variables). Ninguna clave secreta se envía al navegador.
    */

    // URL pública del cliente React (Vercel). Se usa para los retornos de Mercado Pago.
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    // Google Sign-In (OAuth 2.0): el mismo Client ID que usa el cliente (VITE_GOOGLE_CLIENT_ID)
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
    ],

    // Google reCAPTCHA v2 (casilla "No soy un robot")
    'recaptcha' => [
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    // Cloudinary: almacenamiento y transformación de imágenes
    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
        'folder' => env('CLOUDINARY_FOLDER', 'farmacia-vital'),
    ],

    // Mercado Pago Checkout Pro (credenciales de PRUEBA: empiezan con TEST- o APP_USR- de un usuario de prueba)
    'mercadopago' => [
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'public_key' => env('MERCADOPAGO_PUBLIC_KEY'),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET'),
        // true = redirigir a sandbox_init_point; false = init_point (recomendado con usuarios de prueba)
        'sandbox_url' => env('MERCADOPAGO_SANDBOX_URL', false),
    ],

];
