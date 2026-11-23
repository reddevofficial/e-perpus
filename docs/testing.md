# Testing

The suite uses **Pest 4** on a dedicated MySQL/MariaDB test database. Tests never run against the
school attendance database and never touch the development database.

## One-time setup

```sql
CREATE DATABASE e_perpus_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE absensi_test   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

`.env.testing` (git-ignored) supplies the credentials; `phpunit.xml` fixes the database names
(legacy `DB_ABSENSI_*` names are still honoured; `ABSENSI_DB_DATABASE` is the preferred name):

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
php artisan test --filter=ScanOnListPage
php artisan test --compact
```

MariaDB/MySQL is required. The double-lending guarantee relies on a generated column and unique
index, which SQLite does not reproduce.

## How fixtures work

- `RefreshDatabase` migrates `e_perpus_test` and wraps each test in a transaction.
- `tests/TestCase.php` seeds roles and permissions for every test.
- `setUpAttendanceDatabase()` in `tests/Pest.php` drops and rebuilds `classes`/`students` in
  `absensi_test` and inserts three students: active, second active, inactive.
- Helpers `adminUser()`, `librarianUser()`, `makeBookWithCopies()`, `pendingRequestFor()` and
  `activeLoanForStudent()` keep tests short.
- Card scans are tested through the Livewire page
  `App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests`
  (`Livewire::test(...)->call('scan', $uuid)` or `->dispatch('scan-card', uuid: ...)`), exactly what
  the desk scanner triggers.

## Required scenarios

| # | Requirement | Test |
| --- | --- | --- |
| 1 | Administrator can sign in to `/admin` | `Auth/AuthorizationTest` → *allows an active administrator…* |
| 2 | Inactive/unprivileged accounts are denied | `Auth/AuthorizationTest` → *denies admin panel access…* |
| 3 | Librarian can run circulation but not system admin | `Auth/AuthorizationTest` → *lets librarians run circulation…* |
| 4 | Valid UUID resolves student identity | `Attendance/StudentLookupServiceTest` → *normalises student identity…* |
| 5 | Malformed and unknown UUIDs are rejected | `Attendance/StudentLookupServiceTest` → *rejects a malformed/unknown UUID* |
| 6 | Inactive students are rejected | `Attendance/StudentLookupServiceTest` → *rejects inactive students* |
| 7 | Attendance database failure fails closed | `Attendance/StudentLookupServiceTest` → *fails closed…*; `Scanner/ScanOnListPageTest` → danger status, no request written |
| 8 | Only permitted staff can scan | `Scanner/ScanOnListPageTest` → *only lets staff who may process requests open the scan station* |
| 9 | Scan throttling per staff member | `Scanner/ScanOnListPageTest` → *throttles scans from one staff member* |
| 10 | Scan creates a pending request only | `Scanner/ScanOnListPageTest` → *creates a pending request from a scanned card and shows it in the table* |
| 11 | Duplicate scans are suppressed | `Scanner/ScanOnListPageTest` → *refuses a second pending request for the same student* |
| 12 | Overdue students and limits block scanning | `Attendance/IctProjectIntegrationTest` → *returns a clear error for an inactive student…*; `Borrowing/*` eligibility tests |
| 13 | Non-UUID input is ignored | `Scanner/ScanOnListPageTest` → *ignores input that is not a student uuid* |
| 14 | Student password is the date of birth (`ddmmyyyy`) | `Students/StudentAccountTest` → *creates a student account whose password is the date of birth* |
| 15 | Student accounts never reach the staff panel | `Students/StudentAccountTest` → *keeps student accounts out of the admin panel* |
| 16 | Students log in at `/siswa` with their date of birth | `Students/StudentPortalTest` → *logs a student in with the date of birth password* (`Livewire::test('siswa.login')`), *rejects a wrong password…* |
| 17 | The student area only shows the student's own loans | `Students/StudentPortalTest` → *shows only the signed-in student active loans* |
| 18 | Staff cannot open the student area | `Students/StudentPortalTest` → *keeps staff accounts out of the student area / student login* |
| 19 | Book catalogue shows covers, search and availability | `Students/StudentPortalTest` → *lists books with covers…*, *filters the book list by search term*, *shows the book detail page…* |
| 20 | Books searchable by ISBN/title/author/inventory | `Reporting/ReportsTest` → *searches books by ISBN, title, author…* |
| 21 | Loan creation moves stock and closes request | `Borrowing/LoanServiceTest` → *creates a loan, moves stock…* |
| 22 | Taken copies are refused with rollback | `Borrowing/LoanServiceTest` → *refuses a copy already on loan*, *rolls back completely…* |
| 23 | A copy can never be open on two loans | `Borrowing/LoanServiceTest` → *prevents the database from holding two open items…* |
| 24 | Limits and overdue blocks are re-checked at processing | `Borrowing/LoanServiceTest` → *cannot lend more copies…*, *blocks a student with overdue copies…* |
| 25 | Full and partial returns update inventory | `Return/ReturnServiceTest` → *completes a loan…*, *supports a partial return…* |
| 26 | Damaged returns go to maintenance | `Return/ReturnServiceTest` → *moves a damaged copy to maintenance…* |
| 27 | Overdue detection and reporting/export | `Reporting/ReportsTest` → *detects overdue loans…*, report page and CSV tests |

Additional coverage: snapshot immutability after attendance changes, duplicate-title rule,
completed-loan return rejection, foreign loan item rejection, CSV authorization, admin report page
rendering and Filament pending-request table visibility.

Current totals: **140 tests / 454 assertions** (`php artisan test`).

## Test inventory

| File | Focus |
| --- | --- |
| `tests/Feature/Auth/AuthorizationTest.php` | Login, roles, panel and report access |
| `tests/Feature/Attendance/StudentLookupServiceTest.php` | Attendance mapping, inactivity, fail-closed |
| `tests/Feature/Scanner/ScanOnListPageTest.php` | Scan listener on the request list, success/duplicate/error states, throttling, capture script scope |
| `tests/Feature/Students/StudentAccountTest.php` | Date of birth reading, `ddmmyyyy` password, account provisioning, command, panel denial |
| `tests/Feature/Students/StudentPortalTest.php` | `/siswa` Livewire components: login/logout, `wire:snapshot` pages, own-loans isolation, overdue badge, history, profile + QR card, book grid/live search/detail, staff and inactive denial |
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
