# Architecture

## Layers

```
┌─────────────────────────────────────────────────────────────┐
│ Presentation                                                │
│  Filament resources/pages (admin)   Blade + Alpine (scanner)│
├─────────────────────────────────────────────────────────────┤
│ HTTP                                                        │
│  ScannerController, ReportExportController, FormRequests    │
│  EnsureScannerDevice middleware, rate limiters              │
├─────────────────────────────────────────────────────────────┤
│ Services (all business rules live here)                     │
│  BorrowingRequestService, LoanService, ReturnService        │
│  BorrowingEligibilityService, StudentLookupService          │
│  SettingsService, ActivityLogger, DashboardStatsService     │
├─────────────────────────────────────────────────────────────┤
│ Domain                                                      │
│  Eloquent models, enums, DTOs, policies, exceptions         │
├─────────────────────────────────────────────────────────────┤
│ Data                                                        │
│  MySQL/MariaDB `mysql` connection (owned)                   │
│  MySQL/MariaDB `absensi` connection (external, read-only)   │
└─────────────────────────────────────────────────────────────┘
```

Rules enforced throughout the codebase:

- Controllers, Filament pages and Livewire components never write circulation data directly;
  they call a service.
- Services own transactions, locking and validation order.
- The attendance database is only read, through `StudentLookupService`, using configurable
  identifiers from `config/absensi.php`.

## Circulation workflow

1. **Scan** — the tablet posts a UUID to `POST /scanner/scan`.
   `EnsureScannerDevice` resolves the paired device from the session, the form request enforces
   a strict UUID format, and the rate limiter caps scans per device per minute.
2. **Verify** — `StudentLookupService` reads the student from the `absensi` connection. Unknown,
   inactive or unreachable attendance data stops the flow (fail closed).
3. **Eligibility** — `BorrowingEligibilityService` blocks students with overdue copies and
   students already at the borrowing limit.
4. **Pending request** — `BorrowingRequestService` stores a request with student snapshots.
   A unique `pending_key` column (the UUID while pending, `NULL` afterwards) prevents two
   concurrent scans from creating duplicates. No stock is touched.
5. **Staff processing** — a librarian opens the request in the admin panel, searches a book by
   ISBN/title/author/inventory, selects available physical copies, and confirms.
6. **Loan creation** — `LoanService` runs in a transaction:
   locks the request and the selected copies, re-checks status, eligibility and copy
   availability, creates `loans` + `loan_items`, marks copies `borrowed`, closes the request.
7. **Return** — `ReturnService` records a `book_returns` row and marks selected `loan_items`
   returned. The loan is completed only when no open item remains. Damaged copies go to
   `maintenance`, not `available`.

## Key services

| Service | Responsibility |
| --- | --- |
| `Student\StudentLookupService` | Configurable attendance query, UUID validation, caching, fail-closed errors, health check |
| `Borrowing\BorrowingEligibilityService` | Limits, overdue blocking, max copies, duplicate-title rule |
| `Borrowing\BorrowingRequestService` | Scan → pending request, duplicate protection |
| `Borrowing\LoanService` | Request → loan, row locking, inventory update |
| `Return\ReturnService` | Partial/full returns, condition handling, loan completion |
| `Settings\SettingsService` | Cached typed settings with config fallbacks |
| `Reporting\DashboardStatsService` | Dashboard counters and monthly trend |
| `ActivityLogger` | Append-only audit entries with actor, subject and properties |

## Enums

| Enum | Values |
| --- | --- |
| `BookCopyStatus` | available, borrowed, reserved, maintenance, lost, retired |
| `BookCondition` | good, fair, damaged, lost |
| `BorrowingRequestStatus` | pending, borrowed, rejected, cancelled |
| `LoanStatus` | active, completed, overdue (derived label), lost |

`LoanStatus::overdue` is a display state; the stored status stays `active` and the `overdue()`
scope compares `due_date` with today and requires open items.

## Data integrity

- `book_copies.inventory_number` and `barcode` are unique.
- `borrowing_requests.pending_key` is unique and nullable: the database itself rejects a second
  pending request for the same student.
- `loan_items.open_copy_id` is a generated column (`NULL` once returned, the copy id while open)
  with a unique index, so the storage engine rejects lending one copy twice even if application
  code is bypassed. This constraint exists on MySQL and MariaDB.
- All stock changes use `DB::transaction(..., attempts: 3)` and `lockForUpdate()`.
- Snapshots (`student_uuid`, name, number, class) keep historical loans readable after the
  student changes or leaves the school; loans never join the attendance database.

## Authorization

Roles and permissions are defined in `App\Support\Roles` (38 permissions). Policies exist for
every resource. Administrators additionally pass every gate through a `Gate::before` superuser
check. Filament panel access requires an active account with one of the two roles; scanner
tablets use device pairing instead of user accounts.

## Scanner security

- Pairing requires the device code plus a 6-digit PIN hashed with bcrypt.
- Pairing attempts are throttled (default 5/min); scans are throttled per device (default 20/min).
- The device id is held in the session, re-checked on every scan, and must still be active.
- Only a UUID is accepted; unknown identifiers never reach the scanner response with student data.
- Duplicate camera reads are discarded in-process and again with an atomic cache lock server side.
