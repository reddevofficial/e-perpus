# Architecture

## Layers

```
┌─────────────────────────────────────────────────────────────┐
│ Presentation                                                │
│  Filament resources and Livewire pages (staff, /admin)      │
│  Livewire MFC pages (student, /siswa) — Tailwind + Alpine   │
├─────────────────────────────────────────────────────────────┤
│ HTTP                                                        │
│  ReportExportController, student logout + Livewire page     │
│  routes, EnsureStudent + auth middleware, Livewire requests │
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
- The student portal (`app/Http/Controllers/Student` for logout only, pages in
  `resources/views/livewire/siswa`) is built from Livewire multi-file components, not Filament. It
  never trusts a student identifier from the request: every component scopes its queries by the
  signed-in user's `student_uuid`, and `EnsureStudent` rejects staff or inactive accounts before a
  component runs.

## Circulation workflow

1. **Scan** — the desk USB/Bluetooth barcode scanner types the card UUID while staff are on
   **Sirkulasi → Pengunjung** or **Permintaan Peminjaman**. A small capture script on those pages
   buffers the keystrokes and dispatches Livewire's `scan-card` event. The `ScansStudentCards`
   concern enforces a strict UUID format, throttles per staff member per minute and asks whether the
   student only visits or also borrows. Nothing is written before that answer. `VisitService` then
   records the visit (one per student per day) and, for a borrower, creates and links the request.
2. **Verify** — `StudentLookupService` reads the student from the `absensi` connection. Unknown,
   inactive or unreachable attendance data stops the flow (fail closed).
3. **Eligibility** — `BorrowingEligibilityService` blocks students already at the borrowing limit and,
   when the setting is on, students with overdue copies. The visit is kept either way.
4. **Pending request** — `BorrowingRequestService` stores a request with student snapshots.
   A unique `pending_key` column (the UUID while pending, `NULL` afterwards) prevents two
   concurrent scans from creating duplicates. No stock is touched. Pending requests older than
   the configured lifetime are cancelled (`library:expire-requests`, scheduled every minute, and
   lazily on the student's next scan) so an abandoned scan cannot block the student forever.
5. **Staff processing** — a librarian opens the request in the admin panel, searches a book by
   ISBN/title/author/inventory, selects available physical copies, and confirms.
6. **Loan creation** — `LoanService` runs in a transaction:
   locks the request and the selected copies, re-checks status, eligibility and copy
   availability (status **and** the absence of an open loan item), creates `loans` + `loan_items`,
   marks copies `borrowed`, closes the request.
7. **Return** — `ReturnService` records a `book_returns` row and marks selected `loan_items`
   returned. The loan is completed only when no open item remains. Damaged copies go to
   `maintenance`, not `available`.

## Key services

| Service | Responsibility |
| --- | --- |
| `Student\StudentLookupService` | Configurable attendance query, UUID validation, caching, fail-closed errors, health check |
| `Borrowing\BorrowingEligibilityService` | Limits, overdue blocking, max copies, duplicate-title rule |
| `Borrowing\BorrowingRequestService` | Scan → pending request, duplicate protection |
| `Visits\VisitService` | Daily visit per student, first arrival time, link to the borrowing request |
| `Borrowing\LoanService` | Request → loan, row locking, inventory update |
| `Return\ReturnService` | Partial/full returns, condition handling, loan completion |
| `Settings\SettingsService` | Cached typed settings with config fallbacks |
| `Reporting\DashboardStatsService` | Dashboard counters and monthly trend |
| `Reporting\OverdueSummaryService` | Overdue definition (active loan + past due in app timezone + open item), per-copy rows, day counting; shared by report page, dashboard widget, CSV export and daily snapshot |
| `ActivityLogger` | Append-only audit entries with actor, subject and properties |

## Enums

| Enum | Values |
| --- | --- |
| `BookCopyStatus` | available, borrowed, reserved, maintenance, lost, retired |
| `BookCondition` | good, fair, damaged, lost |
| `BorrowingRequestStatus` | pending, borrowed, rejected, cancelled |
| `LoanStatus` | active, completed, overdue (derived label), lost |

`LoanStatus::overdue` is a display state; the stored status stays `active` and the `overdue()`
scope compares `due_date` with today and requires open items. Nothing in the application flips a
loan to an overdue status or cancels a loan because of time alone: `OverdueSummaryService` derives
lateness, `library:overdue-summary` snapshots it to storage, and only a real return closes the loan.

## Data integrity

- `book_copies.inventory_number` is unique.
- `borrowing_requests.pending_key` is unique and nullable: the database itself rejects a second
  pending request for the same student.
- `loan_items.open_copy_id` is a generated column (`NULL` once returned, the copy id while open)
  with a unique index, so the storage engine rejects lending one copy twice even if application
  code is bypassed. This constraint exists on MySQL and MariaDB.
- All stock changes use `DB::transaction(..., attempts: 3)` and `lockForUpdate()`.
- Snapshots (`student_uuid`, name, number, class) keep historical loans readable after the
  student changes or leaves the school; loans never join the attendance database.

### Read-only attendance reads

`StudentLookupService` is the single place that knows the attendance mapping. Scan-station lookups use
the plain query builder; the student directory (`Master Data → Students`) uses the same projection
through `AttendanceStudent`, a read-only Eloquent model whose `save()` and `delete()` throw.
`applySearch()`, `applyClassFilter()` and `applyActiveFilter()` keep the SQL in that service, so no
screen can invent its own attendance query, and nothing writes to the ICT Project database.

The projection also reads the optional date of birth (`absensi.columns.birth_date`,
`murid.tanggal_lahir`). It is normalised to `Y-m-d` in `StudentData::$birthDate` and degrades to
`NULL` when the configured column does not exist, so legacy schemas keep working.

### Student accounts

Students can hold an E-Perpus login. `StudentAccountService` provisions the account from the
attendance identity: `users.student_uuid` is unique, `users.nipd` stores `murid.nipd` and is what the
student types at `/siswa/login`, the email column is left empty (students have no school mailbox and
no other identity uses it), the role is `student` (no permissions) and the password is the
date of birth formatted with `STUDENT_PASSWORD_FORMAT` (`Ymd` → `20090117`). Login resolves the user
by NIPD and verifies the hash with `Hash::check` (a dummy hash keeps timing constant for unknown
NIPDs). `User::canAccessPanel()`
explicitly denies the `student` role, so a student account can never reach staff screens.

## Authorization

Roles and permissions are defined in `App\Support\Roles` (39 permissions plus the permission-less
`student` role). Policies exist for
every resource. Administrators additionally pass every gate through a `Gate::before` superuser
check. Filament panel access requires an active account with one of the two roles; the
scan listener lives inside a normal panel page, so scans are always attributed to the signed-in
staff member.

`students.view` guards the read-only student directory. It is granted to both roles; run
`php artisan db:seed --class=RolePermissionSeeder` after deploying so existing installs pick up
the new permission.

## Card scanning security

- The listener only exists on the Pengunjung and Permintaan Peminjaman pages, which need a signed-in
  active account. Recording a visit needs `visits.create` and borrowing needs
  `borrowing_requests.process`, so every scan is attributable to a named staff member.
- Scans are throttled per staff member (default 20/min) with the `scanner.scans_per_minute`
  setting; keystrokes typed into any form field, search box or modal input are ignored.
- Only a UUID is accepted; unknown identifiers never return student data.
- Duplicate scans are refused by the unique `pending_key` index, not by client-side timers.
- The browser never sends identity data — name and class always come from the attendance database.

## Admin panel theme

The staff panel shares the student portal's look. `resources/css/filament/admin/theme.css` is
registered with `->viteTheme()`, imports Filament's base theme, and then re-applies the Teal–Ink
palette to Filament's own component classes (`.fi-sidebar`, `.fi-topbar`, `.fi-section`, `.fi-ta-ctn`,
inputs, badges). The rules sit outside Tailwind's `@layer`s on purpose: unlayered CSS beats layered
utilities, which is what lets a single rule restyle a Filament component that already carries
`bg-white`/`rounded-xl`. Every colour rule has a `.dark` twin.

Panel settings that follow the frontend: `->colors(['primary' => Color::Teal, 'gray' => Color::Slate])`,
`->font('Instrument Sans')`, plus a `HEAD_START` render hook that prints `Vite::fonts()` so the panel
loads the same self-hosted font files as `resources/css/app.css`.

Dashboard stat cards get their colour on the card, not the text: `LibraryStats` tags each `Stat` with
an `ep-stat--<colour>` class and `filament.partials.dashboard-card-styles` (a `HEAD_END` hook) holds
the tint rules.
