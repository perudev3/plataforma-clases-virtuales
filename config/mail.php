<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mail Driver
    |--------------------------------------------------------------------------
    |
    | Laravel 7 uses the "driver" key and the top-level SMTP settings below.
    | Gmail SMTP credentials are supplied through the server's .env file.
    |
    */

    'driver' => env('MAIL_DRIVER', 'smtp'),

    'host' => env('MAIL_HOST', 'smtp.gmail.com'),

    'port' => env('MAIL_PORT', 587),

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'peru.dev3@gmail.com'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'ESIPEC Campus Virtual')),
    ],

    'encryption' => env('MAIL_ENCRYPTION', 'tls'),

    'username' => env('MAIL_USERNAME', 'peru.dev3@gmail.com'),

    'password' => env('MAIL_PASSWORD', ''),

    'sendmail' => env('MAIL_SENDMAIL', '/usr/sbin/sendmail -bs'),

    'markdown' => [
        'theme' => 'default',

        'paths' => [
            resource_path('views/vendor/mail'),
        ],
    ],

];
