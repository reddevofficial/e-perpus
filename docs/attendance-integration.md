# Attendance Database Integration (ICT Project)

Student identity belongs to the school attendance website (ICT Project, `http://ict-project.test`).
E-Perpus **never** calls that website over HTTP. It reads the same MariaDB database directly through
a dedicated, read-only connection named `absensi`.

Verified on the local development machine against the ICT Project database `absensi`
(1,640 student rows, 49 rombel rows). Table and column names are configuration — no attendance
identifier is hard-coded in application or test code.

## Two connections

| Connection | Owner | Access |
| --- | --- | --- |
| `mysql` (default) | E-Perpus | read/write, own migrations |
| `absensi` | ICT Project | read-only queries from `StudentLookupService` only |

`config/database.php`:

```dotenv
ABSENSI_DB_CONNECTION=mysql
ABSENSI_DB_HOST=127.0.0.1
ABSENSI_DB_PORT=3306
ABSENSI_DB_DATABASE=absensi
ABSENSI_DB_USERNAME=eperpus_reader
ABSENSI_DB_PASSWORD=
ABSENSI_DB_TIMEOUT=3
# optional TLS
# ABSENSI_DB_SSL_CA=/etc/ssl/certs/school-ca.pem
```

Use `127.0.0.1` rather than `localhost`: the PHP PDO socket path and the MariaDB socket do not always
match, which produces `SQLSTATE[HY000] [2002] No such file or directory`. TCP avoids that.

The older `DB_ABSENSI_*` variable names are still accepted as a fallback, so existing environments
(including `phpunit.xml`) keep working. New deployments should use `ABSENSI_DB_*`.

## Verified ICT Project schema

Discovered with `php artisan absensi:inspect` on the live local database, never assumed:

| Table | Columns that matter here |
| --- | --- |
| `murid` | `id` (PK), `uuid` (unique, char 36), `nama`, `nipd` (unique), `nisn` (unique), `tempat_lahir`, `tanggal_lahir` (date, not null), `rombel_id`, `status` (default `aktif`, indexed), `deleted_at` |
| `rombel` | `id` (PK), `tingkat_id`, `jurusan_id`, `indeks_id`, `deleted_at` |
| `tingkat` | `id` (PK), `nama` (e.g. `XI`) |
| `jurusan` | `id` (PK), `nama` (e.g. `TKI`), `deleted_at` |
| `indeks` | `id` (PK), `nama` (e.g. `1`) |

- QR cards contain `murid.uuid`: RFC 4122 UUID **version 4**, lowercase, 36 characters
  (200 sampled rows: version `4` only, variant `8/9/a/b`). The existing validator already accepts it.
- A student is **active** when `murid.status = 'aktif'`. Only that value exists today, but the check
  is string-based so future statuses (`lulus`, `pindah`, …) automatically count as inactive.
- `murid` uses soft deletes. Rows with `deleted_at` set are treated as **not found**.
- The class name is not stored on the student row; it is composed as
  `tingkat.nama · jurusan.nama · indeks.nama` through `rombel`.
- `murid.nipd` is the student's username for the E-Perpus student area (`/siswa/login`). It is copied
  into `users.nipd` when the account is provisioned and is unique in both databases (1,640 rows, 0
  blanks, 0 duplicates at the time of writing). If `nipd` is missing the mapping degrades to `NULL`
  and that student cannot sign in until the column is restored.
- `murid.tanggal_lahir` is the only source of a student's date of birth. E-Perpus uses it for the
  student directory and derives the student account password from it
  (`Ymd` → `20090117`, see `config/library.php` → `students.password_format`). If the column is
  missing, the mapping degrades to `NULL` and account provisioning refuses to run rather than
  inventing a password.

## Mapping (`config/absensi.php`)

```dotenv
ABSENSI_CONNECTION=absensi
ABSENSI_STUDENT_TABLE=murid
ABSENSI_PRIMARY_KEY=id
ABSENSI_COLUMN_UUID=uuid
ABSENSI_COLUMN_NAME=nama
ABSENSI_COLUMN_NUMBER=nisn
ABSENSI_COLUMN_NIPD=nipd
ABSENSI_COLUMN_BIRTH_DATE=tanggal_lahir
ABSENSI_COLUMN_CLASS=            # empty: class is joined
ABSENSI_COLUMN_ACTIVE=status
ABSENSI_ACTIVE_VALUE=aktif
ABSENSI_DELETED_AT_COLUMN=deleted_at
ABSENSI_CLASS_TABLE=             # empty: use the multi-join below
ABSENSI_CLASS_EXPRESSION="CONCAT_WS(' ', tingkat.nama, jurusan.nama, indeks.nama)"
```

The multi-join itself is declared in `config/absensi.php` (arrays do not fit in env files):

```php
'class_join' => [
    'joins' => [
        ['table' => 'rombel',  'first' => 'murid.rombel_id',  'second' => 'rombel.id'],
        ['table' => 'tingkat', 'first' => 'rombel.tingkat_id', 'second' => 'tingkat.id'],
        ['table' => 'jurusan', 'first' => 'rombel.jurusan_id', 'second' => 'jurusan.id'],
        ['table' => 'indeks',  'first' => 'rombel.indeks_id',  'second' => 'indeks.id'],
    ],
    'name_expression' => "CONCAT_WS(' ', tingkat.nama, jurusan.nama, indeks.nama)",
],
```

All table and column identifiers are validated (`[A-Za-z0-9_]+`, optional `table.column`) before they
are used in SQL, and the class-name expression is validated against a strict token whitelist, so a
misconfigured value fails loudly instead of injecting SQL.

For a schema with a flat class column, set `ABSENSI_COLUMN_CLASS=class_name` and leave
`ABSENSI_CLASS_TABLE` empty plus remove the `joins`/`name_expression` block. For a single class table,
set `ABSENSI_CLASS_TABLE`, `ABSENSI_CLASS_FOREIGN_KEY`, `ABSENSI_CLASS_OWNER_KEY`,
`ABSENSI_CLASS_NAME_COLUMN` — that legacy path is still supported and is used by the test suite.

## Read-only database account

The integration must not use `root`. Create a least-privilege account once, signed in as a MariaDB
administrator (the password is chosen by you and never committed):

```sql
CREATE USER 'e_perpus_ro'@'127.0.0.1' IDENTIFIED BY '<strong-password>';

GRANT SELECT ON `absensi`.`murid`   TO 'e_perpus_ro'@'127.0.0.1';
GRANT SELECT ON `absensi`.`rombel`  TO 'e_perpus_ro'@'127.0.0.1';
GRANT SELECT ON `absensi`.`tingkat` TO 'e_perpus_ro'@'127.0.0.1';
GRANT SELECT ON `absensi`.`jurusan` TO 'e_perpus_ro'@'127.0.0.1';
GRANT SELECT ON `absensi`.`indeks`  TO 'e_perpus_ro'@'127.0.0.1';

FLUSH PRIVILEGES;
```

`absensi:inspect` reads `information_schema`, which MariaDB already exposes for the tables the
account may read. If you prefer the command to list every attendance table, grant
`SELECT ON absensi.*` instead — still read-only.

Then update `.env`:

```dotenv
ABSENSI_DB_USERNAME=eperpus_ro
ABSENSI_DB_PASSWORD=<the password you chose>
```

and verify:

```bash
php artisan config:clear
php artisan absensi:inspect --table=murid
php artisan tinker --execute="dump(app(App\Services\Student\StudentLookupService::class)->isAvailable());"
```

Until this account exists, E-Perpus keeps working with the current credentials, but using `root`
permanently is not acceptable for production.

## Discovering the real schema

```bash
php artisan absensi:inspect                 # all tables
php artisan absensi:inspect --table=murid   # one table
```

The command lists tables and columns via `Schema::connection('absensi')` and reports an explicit
error when the connection fails. Re-run it after any attendance schema change.

## Lookup behaviour

`App\Services\Student\StudentLookupService`:

1. Normalises and validates the UUID (strict RFC 4122, version 1–8, variant 8/9/a/b). A malformed
   value is rejected **before** any database query.
2. Builds the query from the configured table, columns, joins, active rule, soft-delete rule and
   additional conditions.
3. Runs it with the configured connection timeout.
4. Caches successful identities for `ABSENSI_CACHE_TTL` seconds (default 30, `0` disables).
5. Returns a `StudentData` DTO: `uuid`, `name`, `studentNumber`, `className`, `isActive`.

Failure handling is **fail closed** (`'fail_closed' => true`):

| Situation | Exception | Message on the Borrowing requests page |
| --- | --- | --- |
| UUID malformed (client) | rejected by the page before any request | *Not a student card* |
| UUID malformed (server) | `ScanStation::scan()` regex guard | *Not a student card* |
| Student not found (or soft deleted) | `StudentNotFoundException` | *Card not recognized* |
| Student inactive (`status != aktif`) | `StudentInactiveException` | *Student is not active* |
| Database unreachable/timeout | `AttendanceDatabaseUnavailableException` | *Verification unavailable* |

No request, loan or partial record is written on any of these paths. A format-valid UUID is never
treated as a valid student: it must exist in `murid` and pass the active check.

## Student photos on the profile page

`/siswa/profil` shows the student photo. It comes from the attendance website, never from E-Perpus:

1. **Preferred (no HTTP, no token):** `murid.image_path` (read through the existing read-only
   connection) plus `ABSENSI_PUBLIC_URL` → the `<img>` src is `{ABSENSI_PUBLIC_URL}/storage/{image_path}`.
2. **Optional API:** when enabled with `ABSENSI_API_ENABLED=true`, `ABSENSI_API_BASE_URL` and a Sanctum
   token with the `library-read` ability, `GET {base}/students/{uuid}` (falling back to
   `/students/by-nis/{nipd}` on 404) supplies `photo_url`.

Only absolute `http(s)` URLs are accepted. Every photo failure is logged and shows the initials
monogram — the profile can never break because of the photo. The API reply is cached for 6 hours
(`ABSENSI_PHOTO_CACHE_TTL`). Photos only appear once the attendance database actually carries
`image_path` values (ICT Project: Manajemen → Foto Murid).

## Student directory (`Master Data → Students`)

Administrators and librarians with `students.view` get a read-only roster at `/admin/students`:

- Rows come from the same `StudentLookupService` projection (`uuid`, name, student number, composed
  class, active marker) through `App\Models\Attendance\AttendanceStudent`, an Eloquent model bound
  to the `absensi` connection whose `save()` and `delete()` throw.
- Search (name / NISN / UUID), class filter and attendance-status filter are implemented in the
  service (`applySearch`, `applyClassFilter`, `applyActiveFilter`, `classOptions`) so the SQL lives
  in one audited place, not in the screen.
- **Detail** shows the live identity block plus E-Perpus-only borrowing figures (total loans, copies
  on loan, overdue copies via `OverdueSummaryService::queryForStudent()`, pending requests, ten most
  recent loans).
- Soft-deleted students never appear; inactive students do, with an `Inactive` badge, because staff
  need to see them — scanning still refuses to borrow to them.
- There is no create/edit/delete action anywhere in the directory. E-Perpus keeps no duplicate
  student table.

## Automatic account creation

Students show up in the attendance database (usually from a Dapodik/ICT import) before anyone touches
E-Perpus, and that database is read-only for us — no triggers, no writes. Accounts are therefore created
automatically in two places:

| When | What runs | Effect |
| --- | --- | --- |
| First student login | `siswa.login` → `StudentLookupService::findByNipd()` → `StudentAccountService::provision()` | That one account is created immediately, so a student imported this morning can sign in this afternoon |
| Every hour at :15 | `php artisan library:sync-student-accounts` (scheduler) | Every active, non-deleted student missing an account gets one |

The login path swallows and logs every failure (unknown NIPD, inactive/deleted student, missing date of
birth, unreachable database) so the visitor only ever sees the generic "NIPD atau password salah"
message. The scheduler run is idempotent and reports `inspected / created / existing / failed`.

Manual tools remain for exceptions: `php artisan library:student-account <uuid>` for one student, and
`php artisan library:sync-student-accounts --dry-run --limit=20` to preview a run.
`STUDENT_AUTO_PROVISION=false` disables login-time creation (the scheduler keeps running).

## Borrowing flow

1. Student shows the student card; the library tablet scans the QR and posts the UUID.
2. E-Perpus verifies the UUID against the ICT Project database (this connection).
3. A pending borrowing request is created with an **immutable snapshot** of name, NISN, class and
   UUID, so history stays readable if the attendance record changes later.
4. Staff pick the book (ISBN/title) and the physical copy (inventory number), then confirm the loan.

Students can also sign in at `/siswa` with their NIPD to see their own loans, history and catalogue;
the desk scanner remains the way books are borrowed.

## Local development

`php artisan absensi:demo` creates a **simulated** `students`/`classes` schema for development and
tests. It refuses to run in production **and** refuses to write when the mapping points at the real
schema (`ABSENSI_STUDENT_TABLE != students`) or when the target database does not look disposable
(name ending in `_dev`, `_test`, `_demo`, or `ABSENSI_DEMO_DATABASE`). The real ICT Project database
is read-only for E-Perpus, so the demo command can never create or drop tables there.

With the ICT database available locally, the demo command is not needed — the real connection serves
development.

## Tests

Automated tests never touch the real attendance database. `phpunit.xml` points the `absensi`
connection at `absensi_test`.

- `tests/Pest.php::setUpAttendanceDatabase()` builds a minimal `students`/`classes` schema (legacy
  single-join mapping) for the general scan-station/borrowing tests.
- `tests/Feature/Attendance/IctProjectIntegrationTest.php` recreates the **real ICT shape**
  (`murid` + `rombel` + `tingkat` + `jurusan` + `indeks`) in `absensi_test` and overrides
  `config/absensi.php` accordingly, covering: active student (class composed), soft-deleted student,
  inactive status, unknown UUID, malformed UUID (no query issued), connection failure (fail closed),
  snapshot creation, and card-scan success/inactive/unknown through the Borrowing requests page.
- A test repoints the connection to a missing database to prove fail-closed behaviour.
- `tests/Support/IctAttendanceSchema.php` builds the ICT shape once for both ICT test files;
  `tests/Feature/Students/StudentDirectoryTest.php` covers the read-only directory (render,
  permission denial, soft-delete exclusion, search/class/status filters, detail modal, read-only
  model guarantees, and that a page load never writes to `murid`).

## Security checklist

- [ ] Attendance credentials are read-only and separate from the library credentials.
- [ ] `ABSENSI_DB_*` is set in the server environment, not committed.
- [ ] TLS enabled when the attendance DB is on another host.
- [ ] `php artisan absensi:inspect` output reviewed after attendance schema changes.
- [ ] `fail_closed` remains `true`.
- [ ] No INSERT/UPDATE/DELETE is ever executed on the attendance connection.
