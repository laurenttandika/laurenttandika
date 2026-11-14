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

];
