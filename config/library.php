<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Library identity
    |--------------------------------------------------------------------------
    */

    'name' => env('LIBRARY_NAME', 'E-Perpus'),
    'school' => env('LIBRARY_SCHOOL', 'SMKN 2 Banjarmasin'),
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
        // Minutes a pending scan stays actionable. Older requests are cancelled
        // automatically so a student who walked away is not blocked forever.
        // 0 disables expiry (requests then need manual cancellation).
        'pending_request_ttl_minutes' => (int) env('LIBRARY_PENDING_REQUEST_TTL_MINUTES', 30),
    ],

    'scanner' => [
        // Card scans accepted from one staff member per minute while on the
        // Borrowing requests page.
        'scans_per_minute' => (int) env('LIBRARY_SCANNER_SCANS_PER_MINUTE', 20),
    ],

    'students' => [
        // Default password of a student account is the date of birth from the
        // attendance database, formatted with this PHP date pattern.
        // dmY => 15032010 (15 March 2010).
        'password_format' => env('STUDENT_PASSWORD_FORMAT', 'dmY'),
        // Create the account on the first login when the student already exists
        // in the attendance database but not yet in E-Perpus.
        'auto_provision' => (bool) env('STUDENT_AUTO_PROVISION', true),
        // Rebuild the student accounts from the attendance database when the
        // database is (re)seeded — `migrate:fresh --seed` empties `users`.
        'seed_on_migrate' => (bool) env('STUDENT_SEED_ON_MIGRATE', true),
        // Seed only the first N students (0 = every active student).
        'seed_limit' => (int) env('STUDENT_SEED_LIMIT', 0),
    ],

    'returns' => [
        'allow_partial' => true,
    ],

    /*
    | Interface languages offered to staff and students. Adding one here is
    | enough for the switcher to show it; the routes and middleware validate
    | against this list, so an unknown value is ignored.
    */
    'locales' => [
        'id' => 'Bahasa Indonesia',
        'en' => 'English',
    ],

    // Language used until a user picks one.
    'default_locale' => env('LIBRARY_DEFAULT_LOCALE', 'id'),

];
