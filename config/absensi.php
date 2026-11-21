<?php

/*
|--------------------------------------------------------------------------
| Attendance Database Mapping (Student Identity)
|--------------------------------------------------------------------------
|
| The school attendance website owns student identity. Its schema is NOT
| owned by E-Perpus, so every table and column name is configurable here.
| Never hard-code attendance column names inside application code.
|
| Run `php artisan absensi:inspect` against the real database to discover
| the available tables, then configure the mapping below.
|
| Supported lookup:
|   - Flat class column on the student table (`columns.class`)
|   - Joined class table (`class_join`)
|
*/

return [

    /*
    | Logical connection name defined in config/database.php.
    */
    'connection' => env('ABSENSI_CONNECTION', 'absensi'),

    /*
    | Table that stores students.
    */
    'table' => env('ABSENSI_STUDENT_TABLE', 'students'),

    /*
    | Columns used to read student identity. The UUID column is mandatory.
    | Set `class` to null when the class is resolved through `class_join`.
    */
    'columns' => [
        'uuid' => env('ABSENSI_COLUMN_UUID', 'uuid'),
        'name' => env('ABSENSI_COLUMN_NAME', 'name'),
        'student_number' => env('ABSENSI_COLUMN_NUMBER', 'nisn'),
        'class' => env('ABSENSI_COLUMN_CLASS', 'class_name'),
        'is_active' => env('ABSENSI_COLUMN_ACTIVE', null),
    ],

    /*
    | Optional join used when class names live in a separate table.
    |
    | Example:
    |   'table'        => 'classes',
    |   'foreign_key'  => 'class_id',   // on the students table
    |   'owner_key'    => 'id',         // on the classes table
    |   'name_column'  => 'name',
    */
    'class_join' => [
        'table' => env('ABSENSI_CLASS_TABLE'),
        'foreign_key' => env('ABSENSI_CLASS_FOREIGN_KEY', 'class_id'),
        'owner_key' => env('ABSENSI_CLASS_OWNER_KEY', 'id'),
        'name_column' => env('ABSENSI_CLASS_NAME_COLUMN', 'name'),
    ],

    /*
    | Value that marks a student record as active. Set to null to disable
    | the check. Example: 'active' or 1.
    */
    'active_value' => env('ABSENSI_ACTIVE_VALUE'),

    /*
    | Optional extra where clauses applied to every lookup, as an array of
    | [column, operator, value] entries. Useful to exclude archived students.
    | Example: [['deleted_at', '=', null]]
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
    'timeout' => (int) env('DB_ABSENSI_TIMEOUT', 3),

];
