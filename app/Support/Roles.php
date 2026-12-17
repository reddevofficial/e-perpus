<?php

namespace App\Support;

/**
 * Canonical role and permission names.
 *
 * Permissions follow a "<resource>.<action>" convention so that new screens
 * can be wired without scattering magic strings. Filament's implicit
 * policy discovery still applies; these names are used for explicit
 * authorization checks and for the seeded role definitions.
 */
final class Roles
{
    public const Administrator = 'administrator';

    public const Librarian = 'librarian';

    /**
     * Student account holder. Students can sign in only to their own
     * self-service area; they never get staff permissions.
     */
    public const Student = 'student';

    /** Staff roles that may enter the admin panel. */
    public const ALL = [self::Administrator, self::Librarian];

    public const Permissions = [
        // Master data
        'categories.view', 'categories.create', 'categories.update', 'categories.delete',
        'authors.view', 'authors.create', 'authors.update', 'authors.delete',
        'publishers.view', 'publishers.create', 'publishers.update', 'publishers.delete',
        'books.view', 'books.create', 'books.update', 'books.delete',
        'book_copies.view', 'book_copies.create', 'book_copies.update', 'book_copies.delete',
        'students.view',

        // Circulation
        'visits.view', 'visits.create',
        'borrowing_requests.view', 'borrowing_requests.process', 'borrowing_requests.reject',
        'loans.view', 'loans.create', 'loans.return',

        // Reports
        'reports.view',

        // System
        'users.view', 'users.create', 'users.update', 'users.delete',
        'settings.view', 'settings.update',
        'activity_logs.view',
    ];

    /** Permissions granted to librarians (read + circulation, no system admin). */
    public const LibrarianPermissions = [
        'categories.view',
        'authors.view',
        'publishers.view',
        'books.view', 'books.create', 'books.update',
        'book_copies.view', 'book_copies.create', 'book_copies.update',
        'students.view',
        'visits.view', 'visits.create',
        'borrowing_requests.view', 'borrowing_requests.process', 'borrowing_requests.reject',
        'loans.view', 'loans.create', 'loans.return',
        'reports.view',
        'activity_logs.view',
    ];
}
