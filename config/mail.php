<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

    /*
    | Whether registration validates the email domain with a live MX lookup.
    | On by default. Disabled under phpunit so the suite does not depend on a
    | resolver, and so fixture domains like example.com — which publish a null MX
    | per RFC 7505 — do not fail validation.
    */
    'validate_email_dns' => env('MAIL_VALIDATE_EMAIL_DNS', true),

    /*
    |--------------------------------------------------------------------------
    | Bounce Codes That Suppress An Address
    |--------------------------------------------------------------------------
    |
    | RFC 3463 enhanced status codes that mean the recipient mailbox genuinely
    | does not exist. Only these set users.email_bounced_at.
    |
    | Every OTHER 5.x.x is permanent but not an invalid address — 5.7.x is a
    | policy/spam/DMARC rejection, 5.4.x is routing, 5.2.2 is a full mailbox that
    | usually recovers. Suppressing on those would cut off valid users precisely
    | when a provider starts throttling us, which is the failure this list exists
    | to prevent. They are counted and logged instead.
    |
    | Deliberately an explicit list rather than a "5.1." prefix: 5.1.7 and 5.1.8
    | describe a bad SENDER address, which says nothing about the recipient.
    |
    */

    'bounce_suppress_codes' => [
        '5.1.1',   // bad destination mailbox address
        '5.1.2',   // bad destination system address
        '5.1.3',   // bad destination mailbox address syntax
        '5.1.6',   // mailbox has moved, no forwarding address
        '5.1.10',  // recipient address has a null MX
    ],
    // 'reply_to' => [
    //     'address' => env('MAIL_REPLY_TO_ADDRESS'),
    //     'name' => env('MAIL_REPLY_TO_NAME', env('MAIL_FROM_NAME')),
    // ],

];
