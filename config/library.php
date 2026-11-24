<?php

return [

    'notifications' => [

        /*
        |--------------------------------------------------------------------------
        | Notification Channels
        |--------------------------------------------------------------------------
        |
        | Channels used for loan reminders and payment updates. The database
        | channel powers the in-app bell; add "mail" to also send e-mail using
        | the configured mailer.
        |
        */

        'channels' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('LIBRARY_NOTIFICATION_CHANNELS', 'database')),
        ))),

        /*
        |--------------------------------------------------------------------------
        | Due Reminder Window
        |--------------------------------------------------------------------------
        |
        | Number of days before the due date that a reminder is sent.
        |
        */

        'due_reminder_days' => (int) env('LIBRARY_DUE_REMINDER_DAYS', 2),
    ],

];
