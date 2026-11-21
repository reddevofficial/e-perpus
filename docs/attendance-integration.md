# Attendance Database Integration

Student identity belongs to the school attendance website. E-Perpus only reads it, through a
dedicated connection named `absensi`. Table names, column names and the active-student rule are
all configuration — no attendance identifier is hard-coded in application or test code.

## Two connections

| Connection | Owner | Access |
| --- | --- | --- |
| `mysql` (default) | E-Perpus | read/write, own migrations |
| `absensi` | Attendance system | read-only queries from `StudentLookupService` only |

Connection settings (`config/database.php`):

```dotenv
DB_ABSENSI_DRIVER=mysql
DB_ABSENSI_HOST=127.0.0.1
DB_ABSENSI_PORT=3306
DB_ABSENSI_DATABASE=absensi
DB_ABSENSI_USERNAME=eperpus_reader
DB_ABSENSI_PASSWORD=secret
DB_ABSENSI_TIMEOUT=3
# optional TLS
DB_ABSENSI_SSL_CA=/etc/ssl/certs/school-ca.pem
```

Use a database account granted only `SELECT` on the student and class tables.

## Mapping

All mapping lives in `config/absensi.php` and reads environment variables:

```dotenv
ABSENSI_STUDENT_TABLE=students
ABSENSI_COLUMN_UUID=uuid
ABSENSI_COLUMN_NAME=name
ABSENSI_COLUMN_NUMBER=nisn
ABSENSI_COLUMN_ACTIVE=is_active
ABSENSI_ACTIVE_VALUE=1

# Class stored in a separate table:
ABSENSI_COLUMN_CLASS=
ABSENSI_CLASS_TABLE=classes
ABSENSI_CLASS_FOREIGN_KEY=class_id
ABSENSI_CLASS_OWNER_KEY=id
ABSENSI_CLASS_NAME_COLUMN=name
```

Or class stored flat on the student table:

```dotenv
ABSENSI_COLUMN_CLASS=class_name
ABSENSI_CLASS_TABLE=
```

Extra conditions can be added in `config/absensi.php` (not env), for example to hide archived
students:

```php
'additional_conditions' => [
    ['deleted_at', '=', null],
],
```

## Discovering the real schema

Never guess the attendance schema. Against the configured connection run:

```bash
php artisan absensi:inspect
```

The command lists tables and their columns using `Schema::connection('absensi')`, and reports an
explicit error when the connection fails. Configure the mapping from its output, then verify with
one scan using a real student card.

## Lookup behaviour

`App\Services\Student\StudentLookupService`:

1. Normalises and validates the UUID (strict RFC 4122 format).
2. Builds a query from the configured table, columns, optional class join, active rule and
   additional conditions.
3. Runs it with the configured connection timeout.
4. Caches successful identities for `ABSENSI_CACHE_TTL` seconds (default 30, `0` disables).
5. Returns a `StudentData` DTO: `uuid`, `name`, `studentNumber`, `className`, `isActive`.

Failure handling is **fail closed** (`'fail_closed' => true`):

| Situation | Exception | Scanner response |
| --- | --- | --- |
| UUID malformed | validation (`ScanRequest`) | 422 |
| Student not found | `StudentNotFoundException` | 404 `invalid` |
| Student inactive | `StudentInactiveException` | 403 `inactive` |
| Database unreachable/timeout | `AttendanceDatabaseUnavailableException` | 503 `unavailable` |

No request, loan or partial record is written on any of these paths.

## Local development

Create a simulated attendance database:

```bash
php artisan absensi:demo
```

The command creates the configured tables and a few students. It refuses to run when
`APP_ENV=production`. Demo student UUIDs:

| UUID | Student | Status |
| --- | --- | --- |
| `9f1b7a10-1111-4a1b-8c1a-000000000101` | Ayu Lestari (XI PPLG A) | active |
| `9f1b7a10-1111-4a1b-8c1a-000000000102` | Bagas Pratama (XI PPLG A) | active |
| `9f1b7a10-1111-4a1b-8c1a-000000000103` | Citra Maharani (X PPLG A) | active |
| `9f1b7a10-1111-4a1b-8c1a-000000000104` | Dimas Saputra (XII PPLG A) | active |
| `9f1b7a10-1111-4a1b-8c1a-000000000105` | Eka Wijaya (X PPLG A) | active |
| `9f1b7a10-1111-4a1b-8c1a-000000000106` | Fajar Nugroho (XII PPLG A) | inactive |

## Tests

Automated tests never touch the school attendance database. `phpunit.xml` points the `absensi`
connection at `absensi_test`, and each test builds disposable `classes`/`students` tables with
`setUpAttendanceDatabase()` in `tests/Pest.php`. A test explicitly repoints the connection to a
missing database to prove fail-closed behaviour.

## Security checklist

- [ ] Attendance credentials are read-only and separate from the library credentials.
- [ ] `DB_ABSENSI_*` is set in the server environment, not committed.
- [ ] TLS enabled when the attendance DB is on another host.
- [ ] `php artisan absensi:inspect` output reviewed after attendance schema changes.
- [ ] `fail_closed` remains `true`.
