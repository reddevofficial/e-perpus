# Testing

The suite uses **Pest 4** on a dedicated MySQL/MariaDB test database. Tests never run against the
school attendance database and never touch the development database.

## One-time setup

```sql
CREATE DATABASE e_perpus_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE absensi_test   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

`.env.testing` (git-ignored) supplies the credentials; `phpunit.xml` fixes the database names:

```dotenv
DB_DATABASE=e_perpus_test
DB_ABSENSI_DATABASE=absensi_test
CACHE_STORE=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
BCRYPT_ROUNDS=4
```

Run:

```bash
php artisan test
php artisan test --filter=Scanner
php artisan test --compact
```

MariaDB/MySQL is required. The double-lending guarantee relies on a generated column and unique
index, which SQLite does not reproduce.

## How fixtures work

- `RefreshDatabase` migrates `e_perpus_test` and wraps each test in a transaction.
- `tests/TestCase.php` seeds roles and permissions for every test.
- `setUpAttendanceDatabase()` in `tests/Pest.php` drops and rebuilds `classes`/`students` in
  `absensi_test` and inserts three students: active, second active, inactive.
- Helpers `adminUser()`, `librarianUser()`, `makeBookWithCopies()`, `pendingRequestFor()`,
  `pairedScannerDeviceSession()` and `activeLoanForStudent()` keep tests short.

## Required scenarios

| # | Requirement | Test |
| --- | --- | --- |
| 1 | Administrator can sign in to `/admin` | `Auth/AuthorizationTest` → *allows an active administrator…* |
| 2 | Inactive/unprivileged accounts are denied | `Auth/AuthorizationTest` → *denies admin panel access…* |
| 3 | Librarian can run circulation but not system admin | `Auth/AuthorizationTest` → *lets librarians run circulation…* |
| 4 | Valid UUID resolves student identity | `Attendance/StudentLookupServiceTest` → *normalises student identity…* |
| 5 | Malformed and unknown UUIDs are rejected | `Attendance/StudentLookupServiceTest` → *rejects a malformed/unknown UUID* |
| 6 | Inactive students are rejected | `Attendance/StudentLookupServiceTest` → *rejects inactive students* |
| 7 | Attendance database failure fails closed | `Attendance/StudentLookupServiceTest` → *fails closed…*; `Scanner/ScannerScanTest` → *fails safely…* |
| 8 | Unpaired or inactive tablets cannot scan | `Scanner/ScannerScanTest` → *rejects scans from an unpaired/inactive tablet* |
| 9 | Pairing validates code + PIN and throttles | `Scanner/ScannerPairingTest` → pairing tests |
| 10 | Scan creates a pending request only | `Scanner/ScannerScanTest` → *creates a pending request from a verified scan* |
| 11 | Duplicate scans are suppressed | `Scanner/ScannerScanTest` → *ignores repeated reads…* and *prevents a second pending request…* |
| 12 | Overdue students and limits block scanning | `Scanner/ScannerScanTest` → *blocks a student who reached…* / *with overdue books* |
| 13 | Books searchable by ISBN/title/author/inventory | `Reporting/ReportsTest` → *searches books by ISBN, title, author…* |
| 14 | Loan creation moves stock and closes request | `Borrowing/LoanServiceTest` → *creates a loan, moves stock…* |
| 15 | Taken copies are refused with rollback | `Borrowing/LoanServiceTest` → *refuses a copy already on loan*, *rolls back completely…* |
| 16 | A copy can never be open on two loans | `Borrowing/LoanServiceTest` → *prevents the database from holding two open items…* |
| 17 | Limits and overdue blocks are re-checked at processing | `Borrowing/LoanServiceTest` → *cannot lend more copies…*, *blocks a student with overdue copies…* |
| 18 | Full and partial returns update inventory | `Return/ReturnServiceTest` → *completes a loan…*, *supports a partial return…* |
| 19 | Damaged returns go to maintenance | `Return/ReturnServiceTest` → *moves a damaged copy to maintenance…* |
| 20 | Overdue detection and reporting/export | `Reporting/ReportsTest` → *detects overdue loans…*, report page and CSV tests |

Additional coverage: snapshot immutability after attendance changes, duplicate-title rule,
completed-loan return rejection, foreign loan item rejection, CSV authorization, admin report page
rendering and Filament pending-request table visibility.

## Test inventory

| File | Focus |
| --- | --- |
| `tests/Feature/Auth/AuthorizationTest.php` | Login, roles, panel and report access |
| `tests/Feature/Attendance/StudentLookupServiceTest.php` | Attendance mapping, inactivity, fail-closed |
| `tests/Feature/Scanner/ScannerPairingTest.php` | Pairing, PIN, activation, throttling |
| `tests/Feature/Scanner/ScannerScanTest.php` | Scan endpoint, dedupe, limits, failure responses |
| `tests/Feature/Borrowing/LoanServiceTest.php` | Transactions, locking, limits, snapshots |
| `tests/Feature/Return/ReturnServiceTest.php` | Partial/full returns, conditions, consistency |
| `tests/Feature/Reporting/ReportsTest.php` | Search, overdue, reports, CSV, Filament table |

## Troubleshooting

| Symptom | Fix |
| --- | --- |
| `Unknown database 'e_perpus_test'` | create the two test databases |
| Access denied | `.env.testing` credentials |
| Roles missing / `RoleDoesNotExist` | ensure `tests/TestCase.php` still seeds `RolePermissionSeeder` |
| Attendance tests skip or fail | `absensi_test` must exist and use the same driver |
| Unique index error on SQLite | run tests on MariaDB/MySQL |
| Date-based assertions fail near midnight | tests use `today()`; run with `APP_TIMEZONE=Asia/Jakarta` |
