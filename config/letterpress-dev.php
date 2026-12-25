<?php

use Typefoundry\Letterpress\Inspection\Compatibility\CompatibilityChecker;
use Typefoundry\Letterpress\Preview\EmailPreviewController;

return [
    // The preview has no access control and sends test emails: on in APP_ENV=local only. true or false: always, never
    'enabled' => env('LETTERPRESS_PREVIEW'),

    // The URL of the preview: http://localhost/_email
    'path' => '_email',

    // Where the Mailables and the classes with #[AsEmail] are
    'directories' => [app_path('Mail')],

    // More classes, from other places: [App\Orders\OrderShipped::class]
    'emails' => [],

    // The languages of the switch of the preview: ['en', 'de']
    'locales' => [],

    // The files of an error open in the IDE: 'phpstorm', 'vscode'...
    'editor' => env('LETTERPRESS_EDITOR'),

    // The mail clients of the Inbox view, in this order
    'inbox_clients' => EmailPreviewController::INBOX_CLIENTS,

    // The mail clients the emails are checked for against Can I email: families ("gmail") or clients ("gmail.android")
    'compatibility_clients' => CompatibilityChecker::DEFAULT_CLIENTS,
];
