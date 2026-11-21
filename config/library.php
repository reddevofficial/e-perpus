<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Library identity
    |--------------------------------------------------------------------------
    */

    'name' => env('LIBRARY_NAME', 'E-Perpus'),
    'school' => env('LIBRARY_SCHOOL', 'SMK Negeri'),
    'tagline' => env('LIBRARY_TAGLINE', 'Electronic Library Management System'),

    /*
    |--------------------------------------------------------------------------
    | Default borrowing rules
    |--------------------------------------------------------------------------
    |
    | These values seed the settings table and act as safe fallbacks when a
    | setting row is missing. Librarians can change them at runtime from
    | Admin > Settings.
    |
    */

    'borrowing' => [
        'max_books_per_student' => (int) env('LIBRARY_MAX_BOOKS_PER_STUDENT', 3),
        'loan_duration_days' => (int) env('LIBRARY_LOAN_DURATION_DAYS', 7),
        'max_pending_requests' => (int) env('LIBRARY_MAX_PENDING_REQUESTS', 1),
        'block_when_overdue' => (bool) env('LIBRARY_BLOCK_WHEN_OVERDUE', true),
        'allow_multiple_copies_same_book' => (bool) env('LIBRARY_ALLOW_MULTIPLE_COPIES', false),
    ],

    'scanner' => [
        // Seconds before the scanner returns to its ready state.
        'auto_reset_seconds' => (int) env('LIBRARY_SCANNER_RESET_SECONDS', 6),
        // Identical UUID reads inside this window are ignored (camera flicker).
        'duplicate_window_seconds' => (int) env('LIBRARY_SCANNER_DUPLICATE_SECONDS', 10),
        // Failed pairing attempts per minute before throttling.
        'pairing_attempts_per_minute' => (int) env('LIBRARY_SCANNER_PAIRING_ATTEMPTS', 5),
        // Scans accepted from one device per minute.
        'scans_per_minute' => (int) env('LIBRARY_SCANNER_SCANS_PER_MINUTE', 20),
    ],

    'returns' => [
        'allow_partial' => true,
    ],

];
