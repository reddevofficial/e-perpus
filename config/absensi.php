<?php

/*
|--------------------------------------------------------------------------
| Attendance Database Mapping (Student Identity)
|--------------------------------------------------------------------------
|
| The school attendance website (ICT Project) owns student identity. Its
| schema is NOT owned by E-Perpus, so every table and column name is
| configurable here. Never hard-code attendance column names inside
| application code.
|
| Verified against the local ICT Project MariaDB (database `absensi`):
|
|   murid(id, uuid, nama, nipd, nisn, tanggal_lahir, ..., rombel_id, status, deleted_at)
|   rombel(id, tahun_masuk, tingkat_id, jurusan_id, indeks_id, ...)
|   tingkat(id, nama), jurusan(id, nama), indeks(id, nama)
|
| Student QR cards contain `murid.uuid` (RFC 4122 UUID v4).
| A student counts as active when `murid.status = 'aktif'`; soft-deleted rows
| (`murid.deleted_at`) are never accepted.
|
| Run `php artisan absensi:inspect` against the real database to re-discover
| the schema before changing this file.
|
*/

$studentTable = env('ABSENSI_STUDENT_TABLE', 'murid');
$legacyClassTable = env('ABSENSI_CLASS_TABLE');

/*
| Class names are not stored on the student row: they are composed from
| `rombel` + `tingkat` + `jurusan` + `indeks`. When a single legacy join table
| is configured (ABSENSI_CLASS_TABLE), that simpler join wins instead.
*/
$defaultClassJoins = [
    ['table' => 'rombel', 'first' => "{$studentTable}.rombel_id", 'second' => 'rombel.id'],
    ['table' => 'tingkat', 'first' => 'rombel.tingkat_id', 'second' => 'tingkat.id'],
    ['table' => 'jurusan', 'first' => 'rombel.jurusan_id', 'second' => 'jurusan.id'],
    ['table' => 'indeks', 'first' => 'rombel.indeks_id', 'second' => 'indeks.id'],
];

return [

    /*
    | Logical connection name defined in config/database.php. Uses the
    | dedicated ABSENSI_DB_* environment variables (read-only account).
    */
    'connection' => env('ABSENSI_CONNECTION', 'absensi'),

    /*
    | Table that stores students.
    */
    'table' => $studentTable,

    /*
    | Primary key of the student table. Not used for the lookup itself (the
    | UUID is), but documented so integrators know what identifies a row.
    */
    'primary_key' => env('ABSENSI_PRIMARY_KEY', 'id'),

    /*
    | Columns used to read student identity. The UUID column is mandatory.
    | Set `class` to null when the class is resolved through joins.
    */
    'columns' => [
        'uuid' => env('ABSENSI_COLUMN_UUID', 'uuid'),
        'name' => env('ABSENSI_COLUMN_NAME', 'nama'),
        'student_number' => env('ABSENSI_COLUMN_NUMBER', 'nisn'),
        // Nomor Induk Peserta Didik. Students log in to E-Perpus with this
        // number, so it is read from the attendance database, never typed.
        'nipd' => env('ABSENSI_COLUMN_NIPD', 'nipd'),
        // Date of birth. Used for display and as the default password of the
        // student's E-Perpus account (see config/library.php students section).
        'birth_date' => env('ABSENSI_COLUMN_BIRTH_DATE', 'tanggal_lahir'),
        // Relative photo path, e.g. `murid/x-pplg-b/nama-siswa-1234.jpg`.
        'photo' => env('ABSENSI_COLUMN_PHOTO', 'image_path'),
        'class' => env('ABSENSI_COLUMN_CLASS') ?: null,
        'is_active' => env('ABSENSI_COLUMN_ACTIVE', 'status'),
    ],

    /*
    | Optional class resolution.
    |
    | Preferred: `joins` (ordered list of left joins) plus `name_expression`,
    | which lets the class name be composed from several tables. Table and
    | column identifiers are validated before being used in SQL; the
    | expression is validated against a strict token whitelist.
    |
    | Legacy: a single `table` + `foreign_key` + `owner_key` + `name_column`.
    */
    'class_join' => [
        'table' => $legacyClassTable,
        'foreign_key' => env('ABSENSI_CLASS_FOREIGN_KEY', 'class_id'),
        'owner_key' => env('ABSENSI_CLASS_OWNER_KEY', 'id'),
        'name_column' => env('ABSENSI_CLASS_NAME_COLUMN', 'name'),

        'joins' => $legacyClassTable ? [] : $defaultClassJoins,

        'name_expression' => env('ABSENSI_CLASS_EXPRESSION')
            ?: "CONCAT_WS(' ', tingkat.nama, jurusan.nama, indeks.nama)",
    ],

    /*
    | Value that marks a student record as active, compared as a string.
    | Example for the ICT Project: 'aktif'. Set to null to treat every row
    | as active (not recommended).
    */
    'active_value' => env('ABSENSI_ACTIVE_VALUE'),

    /*
    | Soft-delete column on the student table. Rows where this column is not
    | null are treated as unknown students. The column is used only when it
    | actually exists, so schemas without soft deletes keep working.
    */
    'soft_delete_column' => env('ABSENSI_DELETED_AT_COLUMN', 'deleted_at'),

    /*
    | Optional extra where clauses applied to every lookup, as an array of
    | [column, operator, value] entries. Useful to exclude archived students.
    | Example: [['status', '=', 'aktif']]
    */
    'additional_conditions' => [],

    /*
    | Deny access when the external database cannot be queried. Must remain
    | true: unverified identity can never be accepted.
    */
    'fail_closed' => true,

    /*
    | Seconds to cache a successful student lookup. 0 disables caching.
    */
    'cache_ttl' => (int) env('ABSENSI_CACHE_TTL', 30),

    /*
    | Connection timeout (seconds) used by the health check and lookups.
    */
    'timeout' => (int) env('ABSENSI_DB_TIMEOUT', env('DB_ABSENSI_TIMEOUT', 3)),

    /*
    | The attendance website (ICT Project) exposes a read-only "SKENDA Library"
    | API. E-Perpus reads student identity from the shared database, but the
    | student photo is only published through this API (murid.image_path is
    | resolved to an absolute URL there). Leave the base URL/token empty to keep
    | the integration off; the profile then shows the initials monogram.
    |
    |   GET {base_url}/students/{uuid}  → data.photo_url
    |
    | The token is a Laravel Sanctum token with the `library-read` ability.
    */
    /*
    | Public base URL of the attendance website (the host that serves
    | `/storage/...`). When set, `murid.image_path` is turned into a photo URL
    | without any HTTP call; the API below is only used when this is empty.
    */
    'photo_base_url' => env('ABSENSI_PUBLIC_URL'),

    'api' => [
        'enabled' => (bool) env('ABSENSI_API_ENABLED', false),
        'base_url' => env('ABSENSI_API_BASE_URL'),
        'token' => env('ABSENSI_API_TOKEN'),
        'timeout' => (int) env('ABSENSI_API_TIMEOUT', 4),
        // How long a photo answer (found or missing) is cached, in seconds.
        'cache_ttl' => (int) env('ABSENSI_PHOTO_CACHE_TTL', 21600),
    ],

];
