<?php

/*
| Mailbox that receives non-delivery reports for the addresses this app sends
| to. Read by App\Console\Commands\ImportMailBounces.
|
| On Hostinger this is the same mailbox as MAIL_USERNAME — the envelope sender
| is the authenticated account, so NDRs come back there. Point IMAP_USERNAME at
| a dedicated mailbox instead if you ever separate them.
*/

return [
    'default' => 'default',

    'accounts' => [
        'default' => [
            'host' => env('IMAP_HOST', 'imap.hostinger.com'),
            'port' => env('IMAP_PORT', 993),
            'protocol' => env('IMAP_PROTOCOL', 'imap'),
            'encryption' => env('IMAP_ENCRYPTION', 'ssl'),
            'validate_cert' => env('IMAP_VALIDATE_CERT', true),
            'username' => env('IMAP_USERNAME'),
            'password' => env('IMAP_PASSWORD'),
            'authentication' => null,
            'folders' => [
                'processed' => env('IMAP_PROCESSED_FOLDER', 'INBOX.Bounces'),
            ],
        ],
    ],

    'options' => [
        'delimiter' => '.',
        'fetch_body' => true,
        'fetch_flags' => true,
        'soft_fail' => true,
    ],
];
