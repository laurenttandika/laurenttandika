<?php

return [

    /*
    |--------------------------------------------------------------------------
    | UWAKA Safari Morogoro
    |--------------------------------------------------------------------------
    |
    | Defaults for the registration and contribution system. Values that the
    | administrators manage at runtime (contribution amount, registration
    | status, participant password, ...) live in the "settings" table; the
    | values below are only the initial defaults and security parameters.
    |
    */

    'default_contribution_amount' => (int) env('UWAKA_DEFAULT_CONTRIBUTION', 40000),

    /*
    | Number of minutes a participant stays "signed in" after entering the
    | shared registration password.
    */
    'participant_access_lifetime' => (int) env('UWAKA_PARTICIPANT_ACCESS_MINUTES', 60),

    /*
    | Number of days a participant's private edit link remains valid. When the
    | link expires an administrator can regenerate a new one.
    */
    'edit_link_lifetime_days' => (int) env('UWAKA_EDIT_LINK_DAYS', 180),

    /*
    | Identification document upload constraints.
    */
    'documents' => [
        'disk' => env('UWAKA_DOCUMENT_DISK', 'identity_documents'),
        'max_kilobytes' => 10240,
        'allowed_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        ],
    ],

    /*
    | Aggregated public statistics include participants who did not consent
    | to public display only when at least this many such participants exist.
    | This prevents visitors from deducing an individual's payment by
    | subtracting the visible rows from the totals.
    */
    'public_stats_min_hidden' => (int) env('UWAKA_PUBLIC_STATS_MIN_HIDDEN', 3),

    /*
    | Phone verification for the private edit link. There is no SMS provider
    | integrated yet, so this must remain disabled until one is implemented.
    */
    'phone_verification' => [
        'enabled' => false,
        'driver' => env('UWAKA_SMS_DRIVER'),
    ],

];
