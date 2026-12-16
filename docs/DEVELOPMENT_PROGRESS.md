# E-Perpus — Development Progress

> Maintained after every development session. Status is **verified** by tests and inspection, never assumed.

## Project Overview

- **Name:** E-Perpus — School Library Management System
- **Stack:** Laravel 13.43 (PHP 8.3+), Filament 5 + Livewire 4, Blade + Tailwind CSS 4 + Alpine.js, html5-qrcode, MariaDB/MySQL, Pest 4, spatie/laravel-permission
- **Architecture:** Three layers — presentation (Filament admin + Blade/Alpine scanner), HTTP (controllers, form requests, middleware, rate limiters), services (all business rules in `app/Services`). The ownership database (`mysql`) holds library data; the attendance database (`absensi`) is an external, read-only connection whose schema is fully configurable (`config/absensi.php`). Detailed design: `docs/architecture.md`, `docs/erd.md`.

---

## Implementation Status

Audit basis: code inspection + full test suite. Feature checklist is reused across audits.

| Feature | Status | Evidence | Remaining Work |
|---|---|---|---|
| Laravel foundation | COMPLETED | Laravel 13 scaffold, all 17 migrations ran (26 tables in dev DB), HTTP + scanner routes registered | — |
| Authentication | COMPLETED | Filament auth, inactive-user and role checks tested | — |
| Filament admin panel | COMPLETED | Panel boots, resources/pages render in tests | — |
| Authorization / RBAC | COMPLETED | `spatie/laravel-permission`, roles (Administrator, Librarian), granular permissions, policies; authorization test suite green | — |
| Book management (master data) | COMPLETED | Books (soft delete), categories, authors, publishers, ISBN search | — |
| Book inventory | COMPLETED | Unique inventory numbers/barcodes, status & condition workflow, DB-level open-copy guard, guarded loans against status tampering, safe delete of copies with loan history | — |
| Students directory (master data) | COMPLETED | `/admin/students` read-only roster from the attendance DB: search (name/NISN/UUID), class + status filters, detail modal (identity + loans/on-loan/overdue/pending + 10 recent loans); `students.view` permission; no write actions; 11 tests | — |
| Card → request visibility | COMPLETED | Pending requests refresh every 5 s on the list and in the nav badge; every rejected scan is logged with reason + device; `library:check-card <uuid>` explains any card read-only; desk fallback “New request from card” uses the same service | — |
| Attendance integration | COMPLETED (verified against the local ICT Project DB, read-only SELECT) | `StudentLookupService` reads `absensi.murid` via the `absensi` connection: UUID v4, `status = 'aktif'`, soft-delete aware, class composed from `rombel`+`tingkat`+`jurusan`+`indeks`; fail-closed; 12 integration tests | Production hardening: switch to the dedicated SELECT-only account (user action, SQL in `docs/attendance-integration.md`) |
| Card scanning | COMPLETED | Scan listener on **Circulation → Borrowing requests** (invisible capture script, UUID validation, request creation, duplicate protection, per-staff throttling, notifications, rejection logging); no separate scanner page; 8 tests | USB/Bluetooth scanner hardware at the desk |
| Borrowing requests | COMPLETED | Verified UUID → pending request (snapshots, unique `pending_key`), **automatic expiry** (`library:expire-requests` + lazy release on rescan), staff Cancel/Reject/Process with audit log | — |
| Staff borrowing | COMPLETED | `LoanService` transactional loan, row locks, eligibility re-check, copy availability reload; accepts Carbon **or** date strings from Filament pickers | — |
| Returns | COMPLETED | `ReturnService` partial/full returns, condition handling (damaged → maintenance), loan completion; accepts Carbon or date strings | — |
| Reports | COMPLETED | Most borrowed, inventory, borrowing report, student history, **overdue summary** (per copy, days late, totals) + CSV export with permission guard | — |
| Overdue monitoring | COMPLETED | Single overdue definition (`Loan.active` + `due_date < today` in app timezone + open item) shared by report page, dashboard widget, CSV and `library:overdue-summary` daily snapshot; no automatic status change | Optional external notification channel (only with admin approval) |
| Dashboard | COMPLETED | Stats overview, pending badge, trend chart, recent loans, **overdue books widget** | — |
| Settings | COMPLETED | Typed key/value settings with config fallbacks, admin Settings page | — |
| Activity log | COMPLETED | Append-only audit across scanner, requests, loans, returns, settings, devices | — |
| Automated testing | COMPLETED | 149 tests / 494 assertions green; Pint clean; frontend build clean | Add browser/E2E for scan → borrow → return later |
| Student accounts | COMPLETED | Students sign in with their **NIPD** (`murid.nipd` → `users.nipd`) and the date of birth as password (`ddmmyyyy`, e.g. `17012009`); email is internal only; `student` role with no permissions, admin panel explicitly denied; 15 student-account/portal login tests | — |
| Student self-service (`/siswa`) | COMPLETED | Login page is now NIPD-based (see Student accounts); catalogue has category + sort (newest/popular) filters; pagination uses the themed `x-siswa.pagination` component; Livewire 4 **multi-file components** (`resources/views/livewire/siswa/*`) with Tailwind 4 + Alpine.js (mobile menu, password toggle, copy email): email + date-of-birth login, “Pinjaman saya”, “Riwayat saya”, “Profil & kartu” (live identity + QR card), “Jelajah buku” with live search/availability and a book detail page; all data scoped to the signed-in student's UUID, staff rejected; 21 tests | Optional self-service request/booking from the portal (not requested) |
| Student dashboard & reading engagement | COMPLETED | `/siswa` digital-library dashboard in the Teal–Ink palette: sidebar navigation (Dashboard, Jelajah buku, Buku saya, Riwayat baca, Bookmark, Progres baca, Notifikasi, Profil, Keluar), sticky header (greeting, date, GET search, notification badge, profile chip), featured hero, four derived statistics, “Lanjutkan membaca” with progress bars, recommended and popular books; new `bookmarks` + `reading_progress` tables (unique per student+book) with `BookmarkService` / `ReadingProgressService`, bookmark toggle on every card and the hero, progress slider on the book page, notifications derived from overdue/soon-due loans; 9 dashboard tests + 21 portal tests | Reading progress is self-reported (page/percent) because no e-book reader exists; notifications are derived, not stored |

**Overall verified progress: ~96%.** Remaining work is operational (read-only DB account, deployment
hardening), not functional.

---

## Development History

### Session 14 — 2026-11-26 (student digital-library dashboard, green palette)

**Request:** build a polished, production-quality student dashboard recreating the Dribbble
“Digital Book Library Dashboard” layout, replacing the cream palette with a modern scheme, using real
database data, the existing Blade + Tailwind + Livewire stack, without touching the Filament admin
panel. Final palette (**Teal–Ink**, chosen after the first green proposal was rejected): primary
`#0F766E`, dark `#134E4A`, secondary `#0D9488`, soft `#CCFBF1`, light `#F0FDFA`, canvas `#F7FAFA`,
ink `#0F2A28`, muted `#6B8A85`, line `#DDEDEA`.

**Design tokens** — `resources/css/app.css` `@theme` gained `--color-canvas`, `--color-ink`,
`--color-muted`, `--color-line` and `--color-brand-{50,100,200,500,700,900}`; every student page uses
those tokens instead of ad-hoc `emerald`/`slate` classes.

**Layout** — `resources/views/livewire/siswa/layouts/app.blade.php` was rewritten: fixed white sidebar
(`w-64`, active item `bg-brand-700 text-white`, notification badge), slide-in drawer on mobile
(Alpine `sidebar` state + overlay), sticky blurred header with Indonesian date + greeting, GET search
form to `/siswa/buku?q=`, notification bell with count, profile chip with initials, `max-w-7xl` main
column, footer and a toast stack listening to the `notify` browser event. The guest layout uses the
same canvas/ink tokens.

**New pages (Livewire MFC)** — `siswa.dashboard` (`/siswa`), `siswa.bookmarks` (`/siswa/bookmark`),
`siswa.progress` (`/siswa/progres`), `siswa.notifications` (`/siswa/notifikasi`). Rebuilt the existing
`siswa.books`, `siswa.book`, `siswa.loans`, `siswa.history`, `siswa.profile` views on the same tokens.
`/siswa` used to redirect to `/siswa/pinjaman`; it is now the dashboard, and login redirects there.

**Backend (real data only)** —
- `database/migrations/2026_11_26_090000_create_bookmarks_table.php` and
  `..._090100_create_reading_progress_table.php`: `uuid student_uuid` (attendance UUID, no local
  students table), `book_id` FK cascade, unique pair, index.
- `app/Models/Bookmark.php`, `app/Models/ReadingProgress.php` (scopes `forStudent`, `unfinished`).
- `app/Services/Student/BookmarkService.php` (`isBookmarked`, `toggle`, `bookmarkedIds`, `count`).
- `app/Services/Student/ReadingProgressService.php` (`forBook`, `update` clamped 0..100, `unfinished`,
  `summary`, `percentFor`).
- `app/Services/Student/StudentDashboardService.php`: Indonesian greeting, `forDashboard`, `stats`
  (books read via `distinct book_copies.book_id`, books reading, bookmarks, 30-day activity), `featured`
  (most borrowed, newest fallback), `recommended` (available books, prefers borrowed categories,
  excludes titles already on loan to the student), `popular`, `notifications` (derived from overdue and
  ≤3-day loans — no notifications table).
- `app/Support/Student/InteractsWithStudentArea.php`: `studentUuid()` (403 when the account has no
  attendance UUID) and `toggleBookmark()` dispatching the `notify` event.

**Components** — `x-siswa.book-card` (cover, bookmark icon button, category chip, meta),
`x-siswa.cover` (public disk cover or green gradient fallback), `x-siswa.section-heading`.

**Dashboard sections** — featured hero (badge, title, author, 3-line description, category/year/
availability chips, “Lihat & pinjam”, bookmark toggle, layered cover), four compact statistics,
“Lanjutkan membaca” cards with progress bars, “Rekomendasi untukmu” grid and “Buku populer” ranked
list with borrow counts. Empty states are honest (“Belum ada rekomendasi”, “Belum ada bookmark”, …).

**Reading progress & bookmarks** — bookmark toggle works from the dashboard hero, every book card and
the book detail page; the book page has a progress slider (`0..100`) plus a save button and a
“Anda sedang meminjam buku ini” notice. The progress page lists every started book with percentage and
last-read date; the notifications page links to “Buku saya”.

**Verification** — `php artisan test` → **149 passed (494 assertions)** (new
`tests/Feature/Students/StudentDashboardTest.php` with 9 tests: hero/stats/sections, real statistics,
empty states, continue reading percentage, bookmark toggle persistence + page listing, progress save,
0..100 clamping, overdue notification, no-notification state); `./vendor/bin/pint --test` clean;
`npm run build` clean (CSS 95.42 kB); `php artisan migrate` created the two new tables. Visual
appearance was **not** screenshotted — layout was verified through rendered HTML and DOM classes only.
`tests/Pest.php` gained a `studentPortalUser()` helper.

**Environment note** — the student portal is still reached with a student account created by
`php artisan library:student-account <uuid>`; students cannot enter the Filament panel.

### Session 12 — 2026-11-25 (student portal rebuilt as Livewire MFC + Alpine)

**Request:** change the student frontend to Laravel Livewire using **MFC** (multiple file components)
with Tailwind + Alpine.js.

**What changed**
- The `/siswa` pages are no longer plain controllers + Blade views. Each page is a Livewire 4
  **multi-file component** under `resources/views/livewire/siswa/<name>/` (`<name>.php` class +
  `<name>.blade.php` view) and is routed with `Route::livewire()`:

  | Component | Page | Notes |
  |---|---|---|
  | `siswa.login` | `/siswa/login` | `wire:submit`, live validation, `session()->regenerate()`, `last_login_at`, redirects an already signed-in student straight to their loans |
  | `siswa.loans` | `/siswa/pinjaman` | read-only `with()` data, countdown badge from `Loan::isOverdue()/daysOverdue()` |
  | `siswa.history` | `/siswa/riwayat` | `WithPagination`, 10 per page |
  | `siswa.profile` | `/siswa/profil` | live attendance identity + `StudentQrCode` SVG card |
  | `siswa.books` | `/siswa/buku` | `#[Url(as: 'q')]` search + `wire:model.live.debounce.300ms`, `WithPagination`, `clearSearch()` |
  | `siswa.book` | `/siswa/buku/{book}` | route-model-bound `Book`, 404 for unknown ids |

- Layouts are Livewire page layouts with `{{ $slot }}`: `livewire.siswa.layouts.app` (header, nav,
  user block, logout) and `livewire.siswa.layouts.guest` (login). Titles come from `#[Title]`.
- Alpine.js is used for the mobile menu (`x-data`/`x-show`/`x-cloak`), the password show/hide toggle,
  the “copy email” button. `[x-cloak] { display: none !important }`
  was added to `resources/css/app.css`.
- `wire:navigate` links between pages, `wire:loading` spinners on login and book search.
- Deleted `app/Http/Controllers/Student/StudentPortalController.php` and `resources/views/siswa/**`.
  `StudentAuthController` now only handles `POST /siswa/logout` (works without JS state).
  `EnsureStudent` still guards every student route.
- Routes: `Route::livewire('login'|'pinjaman'|'riwayat'|'profil'|'buku'|'buku/{book}')`, `/siswa`
  redirects to `/siswa/pinjaman`, logout stays a POST route.

**Two issues found and fixed**
1. `use Throwable;` inside an MFC class file (global namespace) raises “use statement with
   non-compound name has no effect”, which Laravel turns into an exception → now `catch (\Throwable)`.
2. MFC naming: a component named `siswa.auth.login` requires the directory
   `.../siswa/auth/login/login.php`; the files lived one level too high. The login component is now
   `siswa.login` in `livewire/siswa/login/`.
3. `request()->session()` is not available inside a Livewire unit test request; the component uses
   the `session()` store helper instead, which behaves the same in real requests.

**Tests** — `tests/Feature/Students/StudentPortalTest.php` rewritten for Livewire (21 tests): login
through `Livewire::test('siswa.login')` (success, validation, wrong password, staff rejected),
redirect for an already signed-in student, `wire:snapshot` markers prove pages are Livewire
components, own-loans isolation, overdue badge, history, profile + QR SVG, book grid/cover URLs,
live search + `clearSearch()` + `?q=` deep link, detail page, fully-borrowed notice, 404, logout,
missing `student_uuid`, inactive account.

**Verified** — `php artisan test` → **140 passed (454 assertions)**; `./vendor/bin/pint --test` PASS
(203 files); `npm run build` PASS. Live check with `php artisan serve`: `/siswa/login` → 200 with
`livewire.js`, `wire:snapshot` and Alpine `x-data` present alongside the compiled `app-*.css`.

### Session 11 — 2026-11-25 (student self-service area `/siswa`, plain Laravel)

**Request:** build the `/siswa` student panel using plain Laravel (not Filament) with
“Pinjaman saya”, “Riwayat saya”, “Profil & kartu”, and “Daftar buku” (cover images + titles with a
detail page).

**Routing and guards**
- `routes/web.php` adds the `siswa.` route group: `siswa.login` (GET/POST, `guest` + `throttle:6,1`),
  `siswa.logout`, `siswa.home`, `siswa.loans`, `siswa.history`, `siswa.profile`, `siswa.books`,
  `siswa.books.show`.
- `App\Http\Middleware\EnsureStudent` (alias `student.area`, registered in `bootstrap/app.php`)
  redirects guests to `siswa.login` and logs out + `403` for staff or inactive accounts.
- `App\Http\Controllers\Student\StudentAuthController` — login validates email/password,
  `Auth::attempt` + session regeneration, rejects non-student/inactive accounts, stamps
  `last_login_at`, redirects to `siswa.loans`; logout invalidates the session.
- `App\Http\Controllers\Student\StudentPortalController` — every query is scoped by
  `Auth::user()->student_uuid`, so one student can never read another student's loans.

**Pages** (`resources/views/siswa/**`, Tailwind 4, responsive, Indonesian UI)
- `loans` — active loans with `loan_number`, borrowed date, due date, `Terlambat N hari` badge from the
  single source of truth `Loan::isOverdue()/daysOverdue()`, per-title rows with covers, counter
  `x / max_books_per_student`.
- `history` — completed loans paginated by `returned_at`, per copy with condition label; total loans.
- `profile` — identity read live from the attendance DB (`StudentLookupService::findOrNull()`), account
  block, and a scannable student card containing `App\Support\StudentQrCode` (SVG, payload = the same
  attendance UUID the desk scanner reads). If the attendance DB is unreachable the
  page still renders with a notice instead of failing.
- `books` — cover grid (2/3/4 columns) with search on title/author/ISBN, per-book availability
  `Tersedia N dari M`; `books.show` — large cover, metadata, availability banner, description, and an
  “Anda sedang meminjam buku ini” note.
- Shared component `resources/views/components/siswa/cover.blade.php` uses
  `Storage::disk('public')->url($book->cover_image)` and falls back to a generated title card when a
  book has no cover.

**Bug found while testing:** `App\Support\QrCode` collided case-insensitively with
`chillerlan\QRCode\QRCode` (“Cannot redeclare class”) — the helper is now
`App\Support\StudentQrCode`.

**Test isolation:** `tests/Support/IctAttendanceSchema::configure()` now centralises the
`config('absensi.*')` override (`.env.testing` still carries the legacy flat `students`/`classes`
shape); `StudentDirectoryTest` and the new portal test both use it.

**Tests** — new `tests/Feature/Students/StudentPortalTest.php` (18 tests): guest redirect, login page,
DOB-password login + `last_login_at`, wrong password, staff rejected at login and inside the area,
own-loans-only isolation, overdue badge, history with condition, profile identity + QR SVG, book grid
with cover URL + detail links + availability, search filter, detail page, fully-borrowed notice, 404,
logout, account without `student_uuid`, inactive account.

**Verified** — `php artisan test` → **137 passed (429 assertions)**; `./vendor/bin/pint --test` PASS
(198 files); `npm run build` PASS. Live check with `php artisan serve`: `/siswa/login` → HTTP 200
containing “Masuk area siswa”, `/siswa/pinjaman` → 302 to `/siswa/login` for guests.
`php artisan route:list` shows the 9 `siswa*` routes. Student/staff separation unchanged.

### Session 10 — 2026-11-25 (student date of birth + student login password)

**Request:** the attendance database now exposes `murid.tanggal_lahir`; show it on the student and
use it as the student account password, e.g. `17012009`.

**Attendance mapping (read-only, verified with `absensi:inspect`)**
- `absensi.columns.birth_date` (`ABSENSI_COLUMN_BIRTH_DATE`, default `tanggal_lahir`, `date NOT NULL`).
- Projection selects `murid.tanggal_lahir as birth_date`; it is guarded by
  `hasColumn()` so a legacy/partial schema degrades to `NULL` instead of breaking every query.
- `StudentLookupService::normaliseDate()` converts any incoming value to `Y-m-d`;
  `StudentData::$birthDate` carries it and `toArray()`/cache round-trips it.

**Directory**
- New **Date of birth** column (`d M Y`) and a row in the detail modal identity block.

**Student login**
- `users.student_uuid` (nullable, unique) migration — one account per student, staff rows stay NULL.
- `App\Support\Roles::Student` (`student`, no permissions) and the seeder creates it;
  `User::canAccessPanel()` explicitly denies the student role.
- `StudentAccountService::provision()/provisionByUuid()`: idempotent (matched by `student_uuid`),
  email = `{NISN}@{STUDENT_EMAIL_DOMAIN}`, password = `StudentData::defaultPassword()` which formats
  the date of birth with `STUDENT_PASSWORD_FORMAT` (default `dmY` → `17012009`).
- `php artisan library:student-account <uuid> [--password=]` prints email/role/password source and
  never echoes the derived password.
- Missing date of birth raises `StudentWithoutBirthDateException` rather than inventing a password.

**Verified against the real attendance database (read-only):** card `f907aea2-…` →
`'Ahcmad Shuu' Giyannuur`, `tanggal_lahir` 2009-12-13 → password `13122009`; running the command
created `91298678@student.e-perpus.local` with role `student`, `Hash::check('13122009')` true, and
`canAccessPanel(admin)` **denied**. `/admin/students` rendered HTTP 200 with the birth-date column and
real `d M Y` values.

**Tests** — new `tests/Feature/Students/StudentAccountTest.php` (10 tests: DOB read, `ddmmyyyy`
format, provisioning, idempotency, override, missing DOB, panel denial, command output, unknown card,
seeded role) plus birth-date assertions in `Students/StudentDirectoryTest`.
- `php artisan test` → **119 passed (371 assertions)**; Pint PASS.
- `tests/Support/IctAttendanceSchema.php` now builds `tempat_lahir` + `tanggal_lahir` like the real
  table.

**Not done yet (needs a product decision):** the student-facing self-service area (which pages a
student sees after logging in). Accounts exist and are secured; no student screen was invented.

### Session 9 — 2026-11-22 (scan capture moved onto the Borrowing requests page)

**Request:** delete `/admin/scan`; the scan must be received **on the Borrowing requests page**
itself with **no UI change** — backend only: a scan creates the request that then appears in the
table.

**Removed**
- `App\Filament\Pages\ScanStation`, its view `filament/pages/scan-station.blade.php`, the
  `admin/scan` route and the status panel/session list UI.

**Added / changed**
- `resources/views/filament/partials/scan-capture.blade.php`: a small script injected through the
  panel render hook `PanelsRenderHook::BODY_END` in `AdminPanelProvider`, but only on
  `filament.admin.resources.borrowing-requests.index`. It buffers keyboard-wedge input (350 ms idle
  or Enter/Tab), extracts the UUID and calls `Livewire.dispatch('scan-card', { uuid })`.
  Keystrokes typed into `INPUT`/`TEXTAREA`/`SELECT`/contenteditable are ignored, so search boxes and
  dialogs are unaffected.
- `ListBorrowingRequests::scan()` with `#[On('scan-card')]`: UUID validation, per-staff throttle
  (`scanner.scans_per_minute`), `BorrowingRequestService::createFromScan()`, Filament notification
  per outcome and structured logging (`Scan created borrowing request` / `Scan rejected`). The table
  re-renders with the new pending row; no new button, page or panel was added.

**Tests** — `tests/Feature/Scanner/ScanOnListPageTest.php` (8 tests) replaces `ScanStationTest`:
scan creates the request and the row is visible (`assertCanSeeTableRecords`), the `scan-card`
browser event works, duplicate/unknown/inactive/malformed scans write nothing, throttling, no
`/admin/scan` or `/scanner` routes, capture script only on the request list, and input fields are
excluded.
- `php artisan test` → **109 passed (346 assertions)**; Pint PASS; `npm run build` PASS.
- Real renders (admin session): `/admin/borrowing-requests` HTTP 200 **with** the capture script,
  `/admin/books` and `/admin` HTTP 200 **without** it.
- The script was extracted and executed in Node: one dispatch with the correct UUID, and keystrokes
  typed into an input produced no dispatch.

### Session 8 — 2026-11-22 (public scanner removed; scanning lives in the admin panel) — *superseded by Session 9*

**Request:** delete `/scanner`; scanning must happen inside the admin panel and go straight to a
borrowing request without any text input.

**Removed**
- Routes `GET /scanner`, `GET /scanner/hardware`, `POST /scanner/pair`, `POST /scanner/unpair`,
  `POST /scanner/scan` and the whole scanner route group.
- `ScannerController`, `EnsureScannerDevice` middleware (and its alias), `PairScannerRequest`,
  `ScanRequest`, the `scanner-pairing`/`scanner-scan` rate limiters.
- Views `resources/views/scanner/**`, JS `resources/js/scanner.js` and
  `resources/js/scanner-hardware.js`, their `vite.config.js` entries.
- The `ScannerDevices` Filament resource, its policy, and device creation in `DemoSeeder`
  (`DEMO_SCANNER_PAIRING_CODE` dropped). The `scanner_devices` table, `ScannerDevice` model and the
  nullable `borrowing_requests.scanner_device_id` column remain for historical audit.

**Added**
- `app/Filament/Pages/ScanStation.php` (**Circulation → Scan station**, `/admin/scan`,
  permission `borrowing_requests.process`): Livewire `scan(string $uuid)` action that validates the
  UUID, throttles per staff member (`scanner.scans_per_minute`, default 20), calls
  `BorrowingRequestService::createFromScan()` and reports
  *Request created / Already requested / Card not recognized / Student is not active /
  Borrowing not allowed / Verification unavailable / Too many scans / Scan failed*.
  Every outcome is logged with the staff id, and the session panel keeps the last 8 scans.
- `resources/views/filament/pages/scan-station.blade.php`: Alpine keyboard-wedge capture
  (`x-on:keydown.window`, 350 ms idle flush **or** Enter/Tab suffix), UUID regex, keystrokes typed
  into real form fields ignored, WebAudio tone per result, status panel + session list.
- Settings: the unused *auto reset* and *duplicate window* fields were replaced by
  **Maximum scans per minute**; `config/library.php` now has a single `scanner.scans_per_minute`.

**Behaviour**
- No pairing, no camera, no HTTPS requirement — a signed-in librarian account is enough.
- A scan creates only a pending request; stock and loans are untouched until staff process it.
- Unauthenticated or unpermitted access to `/admin/scan` is redirected/forbidden; `/scanner` is 404.

**Tests** — new `tests/Feature/Scanner/ScanStationTest.php` (8 tests) replaces
`ScannerPairingTest`, `ScannerScanTest` and `HardwareScannerTest`; `AuthorizationTest`,
`BorrowingRequestLifecycleTest`, `CardRequestFlowTest` and `IctProjectIntegrationTest` now drive the
Livewire page. `php artisan test` → **109 passed (350 assertions)**; Pint PASS; `npm run build` PASS;
real `/admin/scan` render returned HTTP 200 with the listening panel, and the extracted Alpine
capture object was parsed and simulated in Node (only the scanned UUID is submitted; keystrokes in
text inputs are ignored).

**Known issues:** the admin tab must stay open and focused (browser limitation), and a scanner
configured with non-Enter/Tab suffixes may emit stray characters into the buffer — configure a plain
Enter suffix. The desk fallback (**New request from card**) remains for paste-based entry.


### Session 7 — 2026-11-22 (hardware barcode/QR scanner station) — *superseded by Session 8*

**Request:** replace the tablet camera with an iWare barcode scanner (HID mode) that reads QR codes,
without opening the “New request from card” text box.

**Design:** browser security forbids background camera/keyboard capture from a closed page, so a
hardware scanner is supported by giving the desk a dedicated **listening page**: the scanner types
the UUID as keyboard input, the page buffers it and posts to the same `/scanner/scan` endpoint. No
text box is touched by staff and no camera is used.

**Implementation**
- New route `GET /scanner/hardware` (`scanner.hardware`) → `ScannerController::hardware()`; the
  device/library/lookup logic was factored into `currentDevice()` and `libraryDetails()` so both
  scanner modes share it.
- New view `resources/views/scanner/hardware.blade.php`: pairing gate (shared partial
  `scanner/partials/pairing.blade.php`), large state panel (idle / verifying / success / duplicate /
  blocked / offline / not paired), always-focused UUID input, session scan list with count, and mode
  links between camera and hardware pages.
- New `resources/js/scanner-hardware.js` (registered in `vite.config.js`): keyboard buffer with
  350 ms idle flush **and** Enter/Tab suffix support, UUID extraction, client-side duplicate guard,
  419/429/403/404/422/503 handling with audible tones, CSRF header, focus recovery on click/visibility.
- Camera page header gained a **Barcode scanner** link; hardware page has **Camera mode**.

**Behaviour**
- Scanner suffixes are flexible: Enter, Tab or no suffix all submit correctly.
- The station works over plain HTTP (no camera → no secure-context requirement).
- Server-side guarantees are unchanged: pairing, throttling, duplicate protection, eligibility,
  snapshots and audit logging all run through the existing endpoint.

**Tests** — new `tests/Feature/Scanner/HardwareScannerTest.php` (5 tests): pairing gate, ready state
with device name + scan URL + capture field, cross-links between modes, unpaired scan rejection, and
request creation from a scanner payload.
- `php artisan test` — **126 passed (427 assertions)**; Pint PASS (201 files); `npm run build` PASS
  (new `scanner-hardware` asset emitted); real page render against the dev DB returned HTTP 200 with
  the paired device and the built JS.

**Known issues:** the page must stay open/focused (browser limitation); if the scanner adds prefixes
or non-Enter suffixes those characters reach the buffer and the UUID is still extracted, but the
scanner should be configured with a plain Enter/Tab suffix.

### Session 6 — 2026-11-22 (bugfix: date pickers vs Carbon type)

**Reported error**

> `App\Services\Borrowing\LoanService::borrow(): Argument #4 ($borrowedAt) must be of type
> Carbon\CarbonInterface, string given`, called from `ProcessBorrowingRequestAction` line 106.

**Cause:** Filament `DatePicker` submits plain `Y-m-d` strings, while `LoanService::borrow()` and
`ReturnService::process()` declared `CarbonInterface` parameters. The service bodies already parsed
the value (`Carbon::parse()`), so only the type declaration was wrong — the UI path was impossible
to complete even though the service logic was correct.

**Fix**
- `LoanService::borrow()` accepts `CarbonInterface|string $borrowedAt, $dueDate` (still normalised to
  start of day and still refuses a due date before the borrowing date).
- `ReturnService::process()` accepts `CarbonInterface|string $returnedAt` and normalises once at the
  start.
- No caller changes needed; the same methods still accept Carbon from tests/commands.

**Tests** — new `tests/Feature/Borrowing/DateInputTest.php` (5 tests): loan from strings, loan from
Carbon, return from a string date, due-before-borrowed still rejected, and the **real Filament
`process` action** executed with picker strings (the exact failing path) producing a loan and
flipping the request to `borrowed`.
- `php artisan test` — **121 passed (403 assertions)**; Pint PASS.

### Session 5 — 2026-11-22 (scan → borrowing request flow, diagnostics)

**Reported issue:** scanning a real student card did not create a borrowing request, so nothing
appeared on the borrowing page.

**Investigation (evidence first)**
- Card `f907aea2-fb48-4248-b211-fba0f0a99962` exists in the live attendance DB: `'Ahcmad Shuu'
  Giyannuur`, `status = aktif`, class `XI TKI`, NISN 91298678 — no soft delete, 0 loans, 0 pending.
- Running `BorrowingRequestService::createFromScan()` for that UUID inside a rolled-back
  transaction produced `REQ-…` normally, so the server-side path was never broken.
- `borrowing_requests` was empty and only test noise was in the log, so the POST never reached a
  successful path: the request failed earlier on the tablet (session/pairing, camera, or throttling).
- Root cause: failures were **silent** — rejected scans returned JSON but left no trace, and the
  desk had no way to see what a card would do.

**Changes**
- `ScannerController::scan()` now logs every outcome (`Scanner created borrowing request`,
  `Scanner scan rejected: …`) with UUID and device code; `EnsureScannerDevice` logs unpaired scan
  attempts.
- New `php artisan library:check-card {uuid} [--json]` — read-only diagnosis: UUID format, attendance
  DB reachability, found/active, pending request, on-loan vs limit, overdue copies, and a verdict
  (`READY` / `WOULD NOT CREATE A REQUEST …`). Never writes.
- Desk fallback `CreateBorrowingRequestFromCardAction` (“New request from card”) on the borrowing
  list: paste the card UUID and get the identical pending request via the same service.
- Borrowing requests list polling 15 s → 5 s so a scan appears almost immediately.
- Docs: user guide now documents the automatic appearance, the process step (ISBN → inventory
  numbers), the diagnostic command, and a tablet-message → cause → fix table.

**Tests**
- New `tests/Feature/Borrowing/CardRequestFlowTest.php` (8 tests): command READY / malformed /
  unknown / inactive / pending verdicts, desk action creates exactly one pending request and never
  duplicates, and rejected scans log the reason with the device code.
- `php artisan test` — **116 passed (387 assertions)**; Pint PASS (199 files).

**Known issues:** none functional. A real tablet must still be paired (device code + PIN) on the same
host used for scanning; that is the most common reason a scan shows “not paired” instead of a request.

### Session 4 — 2026-11-21 (read-only student directory)

**Request:** “buat pada data master untuk membuat panel data muridnya” — expose the student roster
inside Master Data.

**Design decision (constraint preserved):** students are **not** imported into E-Perpus. The panel is
a read-only directory over the attendance database, so there is no duplicate student table, no sync
job and no write path to the ICT Project database.

**Implementation**
- `StudentLookupService` refactored so one projection serves both the scanner and the directory:
  - `applyDirectorySelect()` (joins + aliases, now reusable on any builder),
  - `query()` returns an Eloquent builder over `AttendanceStudent`,
  - `findRow()`, `applySearch()`, `applyClassFilter()`, `applyActiveFilter()`, `classOptions()`,
    `hasActiveColumn()`, `isRowActive()` keep all attendance SQL in the audited service,
  - `classExpression()` resolves the class alias without `WHERE`-on-alias tricks.
- `app/Models/Attendance/AttendanceStudent.php` — read-only Eloquent model (attendance connection,
  table/uuid column from config, `save()` and `delete()` throw `LogicException`).
- `app/Filament/Pages/Students/StudentDirectory.php` — `Master Data → Students` at `/admin/students`:
  name/student-number/class columns, attendance-status badge, copyable card UUID, search filter,
  class filter, status filter, detail modal, fail-closed empty state. No create/edit/delete actions.
- `resources/views/filament/pages/students/{directory,detail}.blade.php`.
- `OverdueSummaryService::queryForStudent()` so the modal's overdue count uses the single overdue
  definition instead of a copy of the rule.
- `App\Support\Roles`: new `students.view` permission (all permissions + librarian list); seeder
  re-run on the dev database.
- Tests: new `tests/Feature/Students/StudentDirectoryTest.php` (11 tests) and shared
  `tests/Support/IctAttendanceSchema.php` now used by both attendance test files.

**Verification**
- `php artisan test` — **108 passed (366 assertions)**; `./vendor/bin/pint --test` PASS (196 files).
- Against the **real** ICT Project database: 1,640 students listed, 49 class options resolved,
  class filter (33 students in `X ANM A`), active/inactive filters (1,640 / 0), name search, and the
  page rendered `HTTP 200` for a real administrator and a real librarian with real names/classes.
- No write statements against `murid`; a test asserts the row count is unchanged after loading the
  page.

**Known issues:** none functional. The directory is only as fresh as the attendance database, which
is exactly the intent; production still needs the read-only DB account (Session 3 item).

### Session 3 — 2026-11-21 (ICT Project database integration)

**Audit findings**
- ICT Project (`/home/ghaizan/Work/ICT-project`, Laravel) uses MariaDB database `absensi`
  (1,640 rows in `murid`, 49 `rombel`) — the same database E-Perpus targets. No HTTP calls involved.
- E-Perpus already had the `absensi` connection, `config/absensi.php`, `absensi:inspect` and
  `StudentLookupService`, but the mapping was a guess (`students`/`classes`) and the connection
  used `localhost`, which failed with SQLSTATE[HY000] [2002] (socket mismatch).

**Verified schema (read-only inspection)**
- `murid(id, uuid char(36) unique, nama, nipd, nisn, rombel_id, status default 'aktif', deleted_at)`
- `rombel(id, tingkat_id, jurusan_id, indeks_id, deleted_at)`; `tingkat/jurusan/indeks(id, nama)`
- QR cards hold `murid.uuid`: UUID **v4**, RFC 4122 variant (200 sampled rows), 36 characters.
- Active student = `status = 'aktif'`; soft-deleted rows must be rejected.

**Implementation**
- `config/database.php`: connection `absensi` now reads `ABSENSI_DB_*` (driver, host, port, database,
  username, password, socket, timeout, SSL CA) with the legacy `DB_ABSENSI_*` names as fallback.
- `config/absensi.php`: reconciled to the verified schema (`murid`, `nama`, `nisn`, `status`,
  `active_value = aktif`, `deleted_at`), documented primary key, and a flexible class resolver:
  ordered `joins` + `name_expression` (multi-table class name), with the legacy single-join and flat
  column paths preserved.
- `StudentLookupService`: validates every configured identifier before interpolation, validates the
  class-name expression against a token whitelist, applies soft-delete filtering only when the column
  exists, keeps UUID validation before any query, caching and fail-closed behaviour.
- `CreateAttendanceDemoData`: hard guard so the demo command can never create/drop tables in the real
  ICT database (requires the simulated `students` mapping and a disposable DB name).
- `InspectAttendanceDatabase`: fixed a schema-scope bug — MySQL lists tables from every non-system
  schema, so equally named tables (e.g. `murid` in `absensi` and `absensi_test`) were reported twice.
  The command now restricts output to the connection's own database and de-duplicates names.
- `.env` (dev) switched to `ABSENSI_DB_*` + `127.0.0.1`; `.env.example`/`.env.testing.example`
  updated with placeholders only.

**Files created**
- `tests/Feature/Attendance/IctProjectIntegrationTest.php`

**Files modified**
- `config/database.php`, `config/absensi.php`
- `app/Services/Student/StudentLookupService.php`
- `app/Console/Commands/CreateAttendanceDemoData.php`, `app/Console/Commands/InspectAttendanceDatabase.php`
- `.env` (local, not committed), `.env.example`, `.env.testing.example`
- `docs/attendance-integration.md` (rewritten), `docs/deployment.md`, `docs/testing.md`,
  `docs/DEVELOPMENT_PROGRESS.md`

**Database changes:** none. No migrations, no tables created in E-Perpus or in the ICT Project DB.
All attendance access is SELECT-only.

**Real verification (not mocked)**
- `php artisan absensi:inspect --table=murid` → reports the live schema above.
- A one-off read-only smoke run through `StudentLookupService`: connection available, real card UUID
  found, `status=aktif`, class composed as `XI TKI 1`-style, student number present, unknown and
  malformed UUIDs rejected. (Script deleted afterwards.)

**Tests executed**
- `php artisan test` — **97 passed (326 assertions)** (85 → 97, +12 attendance integration tests).
- `./vendor/bin/pint` — PASS (192 files); `php -l` on all changed PHP files — clean.
- `php artisan migrate:status` — all migrations ran; `php artisan route:list` — 42 routes.
- `npm run build` — PASS (no frontend changes).

**Known issues / remaining** — production must use the dedicated SELECT-only MariaDB account;
credentials are still the local `root` account in `.env` until the user creates `e_perpus_ro`
(SQL provided, no account or grant was created by this session).

### Session 2 — 2026-11-21 (daily overdue summary)

**Features implemented**
- New `Reporting\OverdueSummaryService` — the single source of truth for “overdue”:
  loan still `active`, `due_date` before today in the **application timezone**, and at least one
  `loan_item` without `returned_at`. Returns per-copy rows (student, class, inventory number,
  title, borrowed date, due date, days late) and totals (late loans, copies not returned, students).
- `Reports → Overdue summary` Filament page (`/admin/overdue-report`): searchable table with
  navigation badge, live headline totals and CSV export (`reports.export` → `overdue`), guarded by
  the existing `reports.view` permission.
- Dashboard widget `OverdueBooks` (compact list, polls every 60 s) sharing the same query.
- `library:overdue-summary` command: prints the summary, writes
  `storage/app/private/overdue-summaries/YYYY-MM-DD.json` + `latest.json`, and records an
  `overdue.summary_generated` audit entry. Supports `--json` and `--only-when-overdue`.
- Scheduler entry: daily at 07:00 in the app timezone, `withoutOverlapping()`. No external
  notifications (email/chat) are sent — nothing leaves the server without configuration/approval.
- Overdue never mutates data: no loan is auto-completed/auto-cancelled, no copy status changes.

**Files created**
- `app/Services/Reporting/OverdueSummaryService.php`
- `app/Filament/Pages/Reports/OverdueReport.php`
- `app/Filament/Widgets/OverdueBooks.php`
- `app/Console/Commands/GenerateOverdueSummary.php`
- `tests/Feature/Reporting/OverdueSummaryTest.php`

**Files modified**
- `app/Http/Controllers/Reports/ReportExportController.php` (new `overdue` CSV report)
- `app/Providers/Filament/AdminPanelProvider.php` (register widget)
- `routes/console.php` (daily schedule)
- `README.md`, `docs/architecture.md`, `docs/deployment.md`, `docs/user-guide.md`
- `docs/DEVELOPMENT_PROGRESS.md`

**Database changes:** none. No new tables, columns or migrations — the summary is derived from
`loans` + `loan_items` + `book_copies` + `books`, and snapshots live on the local disk.

**Tests executed**
- `php artisan test` — **85 passed (292 assertions)** (74 → 85, +11 overdue tests).
- `./vendor/bin/pint` — PASS (191 files).
- `php artisan schedule:list` — `library:expire-requests` (every minute) and
  `library:overdue-summary` (07:00 Asia/Jakarta).
- `php artisan library:overdue-summary` on the dev database — snapshot written and inspected.

**Covered scenarios:** not yet due, due exactly today, overdue (days counted), fully returned,
completed-with-open-item (excluded), partially returned (only the open copy counted), timezone
boundary (23:30 on due date vs 00:30 next day), command snapshot/audit, report page + widget
rendering, permission denial, CSV content.

**Known issues** — none blocking. Snapshot storage is local; a multi-server deployment would need a
shared disk (documented in `docs/deployment.md`).

### Session 1 — 2026-11-21 (progress audit)

**Features implemented**
- Pending request lifecycle completion:
  - New runtime setting `borrowing.pending_request_ttl_minutes` (default 30, 0 = disabled).
  - `library:expire-requests` command + Laravel scheduler entry (every minute, no overlap).
  - Stale pending requests auto-cancel with audit entries (`borrowing_request.expired`).
  - Lazy release: a student's stale request is released on their next scan, so they do not wait for the scheduler.
  - New staff **Cancel** action (table + detail page) using the previously-unused `Cancelled` status.
- Inventory integrity hardening:
  - `BookCopy::hasOpenLoan() / hasLoanHistory() / isLendable()`.
  - `LoanService` refuses copies whose status was reset to available while an open loan item still exists (prevents unhandled unique-index QueryException).
  - Book copy edit form disables status editing while the copy is on loan.
  - Delete of a copy with loan history is blocked (row action hidden; bulk delete skips them with a notification).

**Files created**
- `app/Console/Commands/ExpirePendingBorrowingRequests.php`
- `app/Filament/Resources/BorrowingRequests/Actions/CancelBorrowingRequestAction.php`
- `tests/Feature/Borrowing/BorrowingRequestLifecycleTest.php`
- `tests/Feature/Borrowing/InventoryIntegrityTest.php`
- `docs/DEVELOPMENT_PROGRESS.md`

**Files modified**
- `config/library.php`, `app/Services/Settings/SettingsService.php`, `app/Filament/Pages/Settings.php`
- `app/Models/BorrowingRequest.php`, `app/Models/BookCopy.php`
- `app/Services/Borrowing/BorrowingRequestService.php`, `app/Services/Borrowing/LoanService.php`
- `app/Filament/Resources/BookCopies/Schemas/BookCopyForm.php`, `app/Filament/Resources/BookCopies/Tables/BookCopiesTable.php`
- `app/Filament/Resources/BorrowingRequests/Tables/BorrowingRequestsTable.php`, `app/Filament/Resources/BorrowingRequests/Pages/ViewBorrowingRequest.php`
- `routes/console.php`, `.env.example`
- `README.md`, `docs/architecture.md`, `docs/deployment.md`, `docs/user-guide.md`

**Migrations created:** none (setting is data, seeded via `SettingsSeeder`).

**Tests executed**
- `php artisan test` — **74 passed (234 assertions)**.
- `./vendor/bin/pint --test` — PASS (186 files).
- `npm run build` — PASS.
- `php artisan schedule:list` — `library:expire-requests` every minute.
- Seeded `borrowing.pending_request_ttl_minutes = 30` into dev DB.

**Known issues** — none blocking. `storage/logs/laravel.log` contains only expected "fail closed"
attendance errors from the test environment.

---

## Next Development Tasks (prioritized)

1. **Create the read-only attendance account** (`e_perpus_ro`, SELECT on `murid`, `rombel`, `tingkat`,
   `jurusan`, `indeks`), then switch `ABSENSI_DB_*` to it — user action, SQL in
   `docs/attendance-integration.md`.
2. **Live end-to-end check**: pair a tablet, scan a real student card, process one loan, return it.
3. **Print student QR cards** from the new directory (batch PDF with name, class and UUID) — user
   action to confirm card layout/size.
4. **Optional overdue reminder channel** (email/WhatsApp) — only after an administrator configures
   and approves a channel.
5. **E2E browser tests** (Playwright) for scan → borrow → return journey.

---

## External Dependencies

- **Attendance database (ICT Project)**: MariaDB database `absensi`, owned by the attendance system.
  Verified schema: `murid` + `rombel` + `tingkat` + `jurusan` + `indeks` (see
  `docs/attendance-integration.md`). Required env: `ABSENSI_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD`
  plus the `ABSENSI_*` mapping variables. **Still needed from the school: a SELECT-only account** so
  E-Perpus stops using the local `root` credentials; no other schema information is outstanding.
  The app is fail-closed: no student is accepted when the connection is down or the mapping is wrong.
- **Deployment**: PHP 8.3+, MySQL/MariaDB, and the scheduler cron entry
  `* * * * * cd <app> && php artisan schedule:run >> /dev/null 2>&1` (required for request expiry
  and the daily overdue snapshot). Overdue snapshots are files under
  `storage/app/private/overdue-summaries/`; a multi-server setup needs a shared disk. A tablet gives
  the scanner `getUserMedia`; HTTPS is needed for the camera.

### Session 15 — 2026-11-26 (Teal–Ink palette + school identity fix)

**Requests:** (1) replace the green palette with a preferred option; (2) the school is
**SMKN 2 Banjarmasin**, not SMK Negeri 1.

- **Palette** — `resources/css/app.css` `@theme` switched to Teal–Ink: `brand-50 #F0FDFA`,
  `brand-100 #CCFBF1`, `brand-200 #99F6E4`, `brand-500 #0D9488`, `brand-700 #0F766E`,
  `brand-900 #134E4A`; `canvas #F7FAFA`, `ink #0F2A28`, `muted #6B8A85`, `line #DDEDEA`. Two
  hardcoded green-tinted cover shadows and one `bg-slate-50` were switched to token colours, so no
  green/slate leftovers remain in the student area. Only tokens changed — no markup or route change.
- **School name** — `LIBRARY_SCHOOL` default and `.env.example` now `SMKN 2 Banjarmasin`;
  the `settings` row `library.school` was corrected to the same value.
- **Bug found while fixing it:** the student area reads `config('library.school')`, but **Admin →
  Settings only wrote the settings table**, so edits there never reached the portal. New
  `AppServiceProvider::applyStoredLibraryIdentity()` copies stored `library.name`,
  `library.school` and `library.tagline` over the config values at boot (guarded by try/catch for
  un-migrated databases, cached reads).
- **Verified:** `npm run build` clean and the bundle contains the new teal tokens;
  `php artisan test tests/Feature/Students` → 51 passed (188 assertions); Pint clean;
  `CACHE_STORE=array php artisan tinker` shows `config('library.school') = SMKN 2 Banjarmasin`.
  With the live cache the old value persisted because `storage/framework/cache/data` is owned by
  the `apache` user and the CLI cannot delete those files (`cache:clear` failed) — the running site
  keeps the stale name until the cache is cleared as the web-server user.

### Session 16 — 2026-11-26 (school logo everywhere)

**Request:** replace every logo in the project with the SMKN 2 Banjarmasin crest
(`~/Pictures/logo/logo_smkn_2.png`).

- **Assets** — added `public/images/smkn-2-logo.png` (500×500 master, transparent), plus
  `smkn-2-logo-512.png`, `smkn-2-logo-192.png` (what the UI loads: 40 px at 4× DPR),
  `favicon.png` (64 px) and `apple-touch-icon.png` (180 px). `public/favicon.ico` was an empty
  0-byte placeholder and is now a real multi-size icon (16/32/48) generated from the crest.
  The old `public/images/e-perpus-logo.svg` was deleted; no references remain.
- **Filament admin** — `AdminPanelProvider` `->brandLogo(asset('images/smkn-2-logo-192.png'))` and
  `->favicon(asset('images/favicon.png'))`, so the admin login screen, sidebar and browser tab use
  the school crest.
- **Student area** — the crest is rendered bare (`object-contain`, no tile, border or background) in the
  sidebar, on the student login card and next to the school name on the QR student card in the profile
  page. Both student layouts emit `<link rel="icon">` (ico + png) and `apple-touch-icon`.
- **Presentation** — per the follow-up request, no white tile/border/background is drawn behind the
  image anywhere; the transparent PNG is shown as-is.
- **Verified:** `php artisan test tests/Feature/Students` → 51 passed (190 assertions; the login test
  now also asserts the logo and favicon); full suite 149 passed (494 assertions); Pint clean; live
  `php artisan serve` (with `CACHE_STORE=array`) → `/siswa/login` and `/admin/login` both 200 and
  reference `images/smkn-2-logo-192.png`; `smkn-2-logo-192.png`, `favicon.png`,
  `apple-touch-icon.png`, `favicon.ico` all return 200 with the right content type.
- **Environment caveat (unchanged from Session 15):** `storage/framework/views` and
  `storage/framework/cache/data` contain files owned by the `apache` user, so CLI runs cannot modify
  them. Stale compiled views returned 500 (`touch(): Utime failed`) until they were deleted; the file
  cache still cannot be flushed from the CLI. The deployed site must run
  `sudo -u apache php artisan optimize:clear` (or `chown -R <deploy-user>:apache storage/framework`)
  to pick up the new logo, the teal palette and the corrected school name.

### Session 17 — 2026-11-26 (student login page redesign)

**Request:** make the student login page look better.

- The single centred card became a **two-panel screen**: a teal brand panel (gradient
  `brand-900 → brand-700 → brand-500`, soft radial highlights) with the bare crest, `E-Perpus` +
  school name, headline “Perpustakaan digital sekolah, dalam satu layar.”, three benefit points
  (loans/due dates, digital student card, bookmarks & progress) and an optional footer with **real**
  catalogue figures (`Book::count()` titles, available `BookCopy` count) — nothing is mocked; the
  figures are hidden when the catalogue is empty.
- **Form panel** — compact brand header on mobile, clearer hierarchy (“Masuk area siswa” + helper),
  card with leading icons in both inputs, inline password hint (`ddmmyyyy`), Alpine show/hide with
  eye icons and proper `aria-label`, “Ingat saya di perangkat ini”, loading spinner state, and an
  error alert with icon. Below the card: password-reset guidance and the staff panel link.
- `resources/views/livewire/siswa/layouts/guest.blade.php` no longer wraps the slot in `max-w-md`, so
  the login component controls its own grid; only the login page uses this layout.
- **Verified:** `php artisan test tests/Feature/Students/StudentPortalTest.php` → 23 passed
  (94 assertions; two new tests cover the brand-panel figures and the empty-catalogue case); full
  suite 151 passed (502 assertions); Pint clean; `npm run build` clean; live `php artisan serve
  (CACHE_STORE=array) GET /siswa/login` → 200, 15,501 bytes, containing the two-panel grid, the
  benefits, `Ingat saya`, the crest (twice: desktop panel + mobile header) and the figures
  `13` titles / `36` available copies from the dev database.
  Layout was verified through rendered HTML only — no screenshot.

### Session 18 — 2026-11-26 (student login switches from email to NIPD)

**Request:** the attendance API now exposes `nipd`; students must sign in to E-Perpus with their NIPD
instead of an email address.

- **Mapping** — `config/absensi.php` gained `columns.nipd` (`ABSENSI_COLUMN_NIPD`, default `nipd`);
  `StudentLookupService::applyDirectorySelect()` projects it as `nipd` only when the column exists
  (`hasColumn` guard), so older attendance schemas keep working. `StudentData` carries `?string $nipd`
  through `fromArray()`/`toArray()`/`normalise()`. `.env.example` and
  `docs/attendance-integration.md` document the new variable.
- **Local account** — migration `2026_11_27_090000_add_nipd_to_users_table.php` adds
  `users.nipd` (`varchar 30`, nullable, unique) and `User::$fillable` accepts it.
  `StudentAccountService::provision()` stores `$student->nipd`; `emailFor()` now derives the internal
  email from the NIPD (falling back to NISN, then the UUID tail). The email is only a unique
  identifier for the users table — nothing is mailed and it can no longer be used to sign in.
- **Login** — `siswa.login` validates `nipd` (not `email`), resolves `User::where('nipd', …)` and
  verifies the hash with `Hash::check`; a dummy bcrypt hash is checked when no account matches so an
  unknown NIPD and a wrong password take the same time. Inactive/staff accounts are still rejected
  after authentication. The form uses `inputmode="numeric"`, `autocomplete="username"` and an
  ID-card icon; the brand panel lists “Masuk pakai NIPD”.
- **Profile** — the identity card shows the NIPD (with a copy button) instead of the email, and the
  QR student card prints the NIPD next to the class.
- **Command** — `library:student-account` prints `NIPD (username)` and `NISN`; the password is still
  never printed.
- **Verified** — full suite **153 passed (512 assertions)** (new tests: unknown NIPD rejected, the old
  email rejected, NIPD stored on the account, command shows the NIPD). Real read-only check of
  `absensi.murid`: 1,640 rows, 0 blank NIPD, 1,640 distinct. Re-provisioned the live dev account
  (NIPD `11987`) and confirmed `users.nipd = murid.nipd`, `Hash::check(<date of birth>)` true, and
  that the old NISN email no longer resolves to any user. `/siswa/login` renders with
  `wire:model="nipd"` and no `type="email"` field. Pint clean, `npm run build` clean, `migrate` OK.

### Session 19 — 2026-11-26 (catalogue category + popularity filters)

**Request:** add a category filter and a “most popular” filter to the “Jelajah buku” page.

- `siswa.books` gained two URL-bound properties (`?kategori=` and `?urut=`) plus
  `setCategory()`, `setSort()` and `resetFilters()`; every change resets pagination. The sort value is
  validated against a whitelist (`populer`, `terbaru`), so an unknown `?urut=` value silently falls
  back to alphabetical instead of reaching the query.
- Filter bar: horizontally scrollable category chips (only categories that actually contain books, via
  `whereHas('books')`), and a segmented “Urutkan” control — **Judul A–Z**, **Terbaru** (newest id),
  **Paling populer** (`loan_items_count` desc, then title). In popular mode each card shows
  “N× dipinjam” instead of the availability count.
- Result summary states the count, the search term, the category and the active ordering, with a
  “Hapus semua filter” action; the empty state also offers that action when filters are active.
- **Verified:** new `tests/Feature/Students/BookCatalogueFilterTest.php` (8 tests: chips only for used
  categories, category filtering, popularity ordering by real loan items, newest ordering, filters read
  from the URL, resetFilters, empty state, unknown sort ignored). Full catalogue filter file → 8 passed
  (29 assertions); full suite **161 passed (541 assertions)**; Pint clean; `npm run build` clean.
  Render against the dev database shows 5 category chips and the three sort options, and switching to
  `populer` renders “diurutkan dari yang paling populer” with real “N× dipinjam” figures.

### Session 20 — 2026-11-26 (themed pagination)

**Request:** make the pagination match the site theme.

- The catalogue and the reading history no longer call the default `links()`. A shared Blade component,
  `resources/views/components/siswa/pagination.blade.php` (`<x-siswa.pagination :paginator="…" label="buku" />`),
  renders a rounded `border-line`/`bg-white` bar with:
  - a range summary (“Menampilkan 1–12 dari 13 buku”), pluralised by the `label` prop,
  - chevron previous/next buttons wired to Livewire (`previousPage`/`nextPage`) with disabled states,
  - numbered buttons with ellipses for long ranges and the active page as `bg-brand-700 text-white`
    (`aria-current="page"`),
  - a compact “Halaman X dari Y” line on mobile, and `window.scrollTo({top: 0})` on every page change.
- The pagination only renders when `hasPages()` is true, so single-page results stay clean.
- Removed the unused default pagination views that `vendor:publish --tag=laravel-pagination` had copied
  into `resources/views/vendor/pagination` (Livewire uses its own grayscale views, which are now
  bypassed entirely).
- **Verified:** `tests/Feature/Students/StudentPaginationTest.php` (8 tests: range summary + themed
  classes, moving to page 2, hidden when a single page, page reset on filter change, history
  pagination, no `dark:bg-gray-800` default markup, previous page, total count); file → 8 passed
  (25 assertions); full suite **169 passed (566 assertions)**; Pint clean; `npm run build` clean.
  Dev-database render: range `1–12 of 13`, `gotoPage(2` button, active page marker, and page 2 exposes
  the previous button. Test helpers now avoid `CategoryFactory` for bulk books because its unique word
  pool holds only eight values per process.


### Session 21 — 2026-11-27 (student emails removed)

**Request:** can the student email simply be left empty, since students log in with their NIPD?

Yes. Migration `2026_11_27_100000_make_users_email_nullable` makes `users.email` nullable and clears
every student row (`student_uuid IS NOT NULL`). Staff accounts keep their email because the Filament
admin panel still signs them in with it.

- `StudentAccountService::provision()` no longer writes an email (the `emailFor()` fallback chain and
  the unused `Str` import were deleted).
- `config/library.php` `students.email_domain`, `.env.example` `STUDENT_EMAIL_DOMAIN` and their docs
  were removed; the `students` config block keeps only `password_format`.
- Filament `UserForm`: email is `required()` only for non-student records
  (`fn ($record) => ! $record?->isStudent()`), with a helper text saying staff-only. The Users table
  shows `—` ("NIPD login") for empty emails.
- Unique constraint: MariaDB allows multiple NULLs in a unique index, so any number of student
  accounts may share an empty email.
- **Verified:** added test "keeps the student email empty and allows many empty emails" (17 accounts
  + agnostics in `StudentAccountTest` now expect `email == null`); updated the old-email login test to
  use a plain fake address. Full suite **170 passed (570 assertions)**; Pint PASS (220 files).
  Dev DB: 1 student account, 0 with email, dev account email NULL and profile page still shows only
  the NIPD; admin Users list renders with the email-less student row visible.
- Paper trail: docs/architecture.md + docs/user-guide.md updated; README untouched.

### Session 22 — 2026-11-27 (automatic student accounts)

**Request:** new students added to the attendance database should get an E-Perpus account
automatically, without running a command per student.

The attendance database is read-only (no triggers/events there), so "automatic" has two halves:

1. **On first login (instant).** `siswa.login` looks up the typed NIPD in `users`; when no account
   exists it calls `StudentLookupService::findByNipd()` and provisions the account on the spot
   (`library.students.auto_provision`, env `STUDENT_AUTO_PROVISION`, default `true`). Every failure
   (unknown NIPD, inactive, deleted, missing DOB, attendance DB down) is swallowed and logged, so the
   visitor still sees only the generic "NIPD atau password salah" message.
2. **Scheduled bulk sync (catch-up).** `App\Services\Student\StudentAccountSyncService::sync()` streams
   every active, non-deleted student (`StudentLookupService::activeStudents()` — a lazy cursor, no
   full-table array), skips accounts that already exist, provisions the rest and returns
   `inspected/created/existing/failed`. Command: `php artisan library:sync-student-accounts`
   (`--dry-run`, `--limit=`). Scheduled in `routes/console.php` as `hourlyAt(15)` with
   `withoutOverlapping()`.

Supporting changes:
- `StudentLookupService::findByNipd()` (config-driven NIPD column, `hasColumn()` guard) and
  `activeStudents()` (lazy cursor, only `isActive` rows; connection failures are converted inside the
  generator so the command can report them).
- `StudentLookupService::__construct(?string $connection = null)` now reads `absensi.connection` when no
  explicit connection is passed (previously a hard default of `absensi`, which ignored config and made
  the "database unreachable" path untestable).
- `phpunit.xml` now sets `VIEW_COMPILED_PATH=./storage/framework/testing/views`: the Livewire MFC cache
  under `storage/framework/views/livewire` belongs to `apache` on this machine, so recompiling an edited
  component used to fail with `tempnam(): file created in the system's temporary directory`.
- Docs: `.env.example` gained `STUDENT_AUTO_PROVISION`.

**Verified:** `tests/Feature/Students/StudentAccountSyncTest.php` (14 tests) covers bulk create,
idempotent re-run, skipped deleted/inactive students, dry run, `--limit`, the console command, the
unreachable-database exit code, first-login provisioning, wrong password (account created, no session),
unknown/deleted/inactive NIPDs (nothing provisioned), the config switch, `findByNipd()` and the active
stream. Full suite **184 passed (634 assertions)**; Pint PASS (223 files).
Dev database: `library:sync-student-accounts` → inspected 1640, created 999, existing 641, failed 0
(4m40s); afterwards **1640 student accounts, 1640 with NIPD, 1640 distinct, 0 with email, 0 inactive**,
plus 2 staff accounts. `php artisan schedule:list` shows the hourly run at minute 15, and
`findByNipd('11987')` resolves the dev student with DOB `2009-12-13`.

### Session 23 — 2026-11-27 (student photo on the profile page)

**Request:** take the student photo from the attendance website's API and show it on the student
profile, and make that page look better.

**Where the photo comes from.** Auditing the ICT Project (the attendance app) showed two sources:
1. `murid.image_path` in the shared database (already readable through our SELECT-only connection);
   the file itself is served publicly at `{ABSENSI_PUBLIC_URL}/storage/{image_path}` (verified: HTTP
   200 on an existing photo).
2. The ICT Project's read-only "SKENDA Library" API (`GET /api/v1/library/students/{uuid}`, Sanctum
   token with the `library-read` ability) which returns `photo_url`. It is reachable but closed
   without a token (401), and creating a token would be a write on the attendance database — so it
   stays opt-in.

`App\Services\Student\StudentPhotoService::urlFor($uuid, $nipd, $photoPath)` prefers source 1 (no HTTP
at all, no token), then source 2 when `ABSENSI_API_*` is configured. Only absolute `http(s)` URLs
survive validation, failures are logged and swallowed (the page never breaks), API answers are cached
(`ABSENSI_PHOTO_CACHE_TTL`, default 6 h).

**Config:** `absensi.columns.photo` (`image_path`), `absensi.photo_base_url` (`ABSENSI_PUBLIC_URL`),
`absensi.api.{enabled,base_url,token,timeout,cache_ttl}` (`ABSENSI_API_*`). `StudentData` gained
`photoPath` and the lookup projection now selects `photo_path` behind a `hasColumn()` guard.

**UI:** new `x-siswa.avatar` component (photo over an initials monogram; the `<img>` removes itself on
error so a broken URL degrades to initials, and initials ignore punctuation in names). `/siswa/profil`
was rebuilt: gradient hero with a 96 px avatar, name, class and status chips, copyable NIPD, a
three-tile row (Sedang dipinjam / Total pinjaman / Terlambat — the last counted through
`Loan::scopeOverdue`), a "Data kesiswaan" definition list, a restyled student card that now carries the
photo thumbnail, and an "Akun" panel (username, password = date of birth, lost-password guidance).
Last sign-in moved to the page header.

**Verified:** `tests/Feature/Students/StudentProfilePhotoTest.php` (9 tests) — DB path builds
`{base}/storage/...` with zero HTTP calls, absolute URLs pass through, monogram fallback when no photo,
API fallback with the Bearer token, caching (two renders → one request), connection failure still
renders, `javascript:` URL rejected, token never rendered, and completely inert when unconfigured.
Full suite **193 passed (656 assertions)**; Pint PASS (225 files); `npm run build` PASS.
Live check: `urlFor(dev uuid, '11987', 'murid/xi-tki/ahcmad-shuu-giyannuur-91298678-20261113204446.png')`
→ `http://ict-project.test/storage/murid/...png` (HTTP 200).

**Blocker (data, not code):** `murid.image_path` is empty for **0 of 1640** rows in the local attendance
database, even though photo files exist under ICT's `storage/app/public/murid/`. Until ICT writes those
paths (Manajemen → Foto Murid, or its import), every student shows the initials monogram by design.

### Session 24 — 2026-11-27 (header avatar uses the photo, student card removed)

**Request:** drop the student card from the profile page and use the student photo (not initials) in
the navigation header.

- `/siswa/profil` no longer renders the "Kartu pelajar" panel; `StudentQrCode` and the UUID line were
  removed from the component. The page keeps: identity hero with avatar, three loan tiles, "Data
  kesiswaan" and the "Akun" panel; the grid is now hero (full width) + 2/1 split below. Page title
  changed to "Profil & pengaturan".
- Header chip (`layouts/siswa/app.blade.php`) replaced the initials circle with `x-siswa.avatar`
  (`rounded-full`, `size-8`) and gained `aria-label="Buka profil"`. The photo is resolved by
  `StudentPhotoService::forUser($user)`, which reads `murid.image_path` once and memoises per request;
  `StudentPhotoService` is now a container singleton so the header and the page share that memo.
  Without a photo the chip still shows initials.
- **Verified:** `StudentProfilePhotoTest` grew to 11 tests (header chip shows the photo URL, header falls
  back to initials, page has no "Kartu pelajar"); `StudentPortalTest` profile test updated to the new
  content. Full suite **195 passed (666 assertions)**; Pint PASS (225 files); `npm run build` PASS.
  `docs/user-guide.md` route table updated.

### Session 25 — 2026-11-27 (bugfix: recording a return crashed)

**Reported error:** `Object of class App\Enums\BookCondition could not be converted to string` when
recording a return from the Loan page.

**Root cause (reproduced with a test before touching code):** `ReturnService::process()` normalised the
per-copy condition with `BookCondition::tryFrom((string) $value)`. Filament hands the repeater state
back with the **enum instance** in `condition`, and casting an enum to string is a fatal `Error` in PHP.
The audit-log payload also carried the raw value.

**Fixes**
- `ReturnService` gained a private `condition(mixed): BookCondition` normaliser: enum instance → itself,
  string → `tryFrom()` (unknown/missing → `Good`). The audit log now always records `->value`, so the
  payload is JSON-safe.
- `ReturnLoanAction` normalises the repeater rows (`normaliseItems()`) before calling the service, so
  the boundary stays string-only even if the form state is an enum.
- Second, pre-existing crash found while testing the same flow: `ReturnLoanAction` referenced
  `LoanResource` without importing it, so a *successful* return died on `successRedirectUrl` with
  `Class "App\Filament\Resources\Loans\Actions\LoanResource" not found`. Import added.

**Verified:** `tests/Feature/Return/ReturnActionTest.php` (2 tests, drives `ViewLoan` + the `return`
action with an enum condition and with a plain string) plus 2 new service tests (enum accepted →
copy moves to maintenance; unknown/missing condition → `Good`). `tests/Feature/Return` → **12 passed
(41 assertions)**; full suite **199 passed (686 assertions)**; Pint PASS (226 files).

### Session 26 — 2026-11-27 (nomor induk buku naming + scan-to-return on the Loans page)

**Requests:** rename "Inventory number" to **Nomor Induk Buku**, and fix that scanning a book's
nomor induk on the Loans page did not open the return dialog.

**Naming (UI only, the DB column stays `inventory_number`)**
- Labels updated: `BookCopyForm`, `CopiesRelationManager`, `BookCopiesTable` ("Nomor Induk"),
  `ReturnLoanAction`, `ViewLoan` entry, `InventoryReport`, `OverdueReport`, `OverdueBooks`,
  `ProcessBorrowingRequestAction` (modal description, book search label, available-copies label).
- Export headers now say `Nomor Induk Buku` in `ReportExportController` (inventory + overdue) and in
  `library:overdue-summary`. `ReportsTest` expectation updated; `docs/user-guide.md` reworded.

**Scan → return dialog (the bug)**
There was no scan listener on the Loans page at all: the capture script only ran on the Borrowing
requests route (`scan-capture.blade.php` was hard-wired to that route and only accepted UUIDs), so a
book code there did nothing.
- `scan-capture.blade.php` became route-aware: `borrowing-requests.index` keeps the UUID card mode
  (`scan-card`), `loans.index` accepts a copy code — `[0-9A-Za-z._/-]{3,64}` — and dispatches
  `scan-book` with the exact case, ignoring keystrokes inside inputs.
- `LoanItem::scopeOpenForCode($code)` matches an un-returned item by `inventory_number` **or**
  `barcode` (empty code → no match).
- `ListLoans::scanBook()` is throttled (`library.scanner.scans_per_minute`), logs every outcome, opens
  the table's `return` action with `mountTableAction('return', $loanKey)` and notifies with title,
  student and loan number. Unknown / not-on-loan / already-returned copies get a red
  "Tidak ada pinjaman aktif" notice and nothing is written.

**Verified:** `tests/Feature/Scanner/ScanBookOnLoansPageTest.php` (7 tests): opens the dialog for the
scanned nomor induk, works via barcode, records the return from that dialog, warns for a copy that is
not on loan, warns for an unknown code, ignores an already-returned copy, and throttles rapid scans.
Full suite **206 passed (716 assertions)**; Pint PASS (227 files); `npm run build` PASS.
Live dev check: `openForCode('INV-133701')` → loan `LN-20261122-HCKNRXCFCV` (same item), unknown code →
0 matches, and `ListLoans` mounted `return` on record 2 for that scan.

### Session 27 — 2026-11-27 (colourful stat cards on the student dashboard)

**Request:** the dashboard cards should have colourful backgrounds, not coloured text.

- The four stat cards on `/siswa` (`resources/views/livewire/siswa/dashboard/dashboard.blade.php`) now
  carry their own colour via a `bg-gradient-to-br` tint plus a matching border, while the value and
  label stay neutral (`text-ink` / `text-muted`):
  - Buku selesai → `from-teal-100 to-teal-50` / border `teal-200`, icon chip `bg-teal-600`
  - Sedang dibaca → `amber` tint, chip `bg-amber-500`
  - Bookmark → `violet` tint, chip `bg-violet-600`
  - Aktivitas 30 hari → `rose` tint, chip `bg-rose-600`
- Colours live next to each stat in the loop (`card` / `chip` keys), so a palette change stays a data
  edit rather than markup surgery.
- **Verified:** new test "gives every stat card its own coloured background" (all four gradients, two
  chips, and the old plain-white card class gone); `StudentDashboardTest` → **10 passed (46 assertions)**;
  full suite **207 passed (724 assertions)**; Pint PASS (227 files); `npm run build` PASS, and the built
  CSS contains every new utility (`from-teal-100`, `bg-amber-500`, `bg-violet-600`, `bg-rose-600`, …).
  Dashboard render on the dev account shows all four gradients and zero white stat cards.

### Session 28 — 2026-11-27 (admin panel styled like the student portal)

**Requests:** colour the *dashboard cards* on the admin dashboard (the previous card change was applied
to the student dashboard by mistake), then match the whole staff panel UI to the frontend style.

**Admin dashboard cards**
- `app/Filament/Widgets/LibraryStats.php`: dropped every `->color()` (Filament colours the *text*) and
  tagged each card with `ep-stat ep-stat--{emerald,sky,amber,violet,indigo,rose}` via
  `->extraAttributes(['class' => …])`.
- `resources/views/filament/partials/dashboard-card-styles.blade.php` (new, wired to
  `PanelsRenderHook::HEAD_END`) holds the tint rules: a `linear-gradient` per card from CSS variables,
  plus dark-mode twins. `LibraryStats` markup stays Filament-native; only a class name is added.

**Panel ↔ frontend parity (CSS only, no Filament markup rewritten)**
- New Vite entry `resources/css/filament/admin/theme.css` → `->viteTheme()`; it imports Filament's base
  theme and then restyles Filament's own classes with the Teal–Ink tokens from `resources/css/app.css`:
  canvas `#F7FAFA` body, white sidebar with teal active pills and uppercase group labels, translucent
  topbar with hairline border, cards/tables/sections as `1rem`-radius surfaces with `#DDEDEA` borders and
  a soft teal shadow, uppercase muted table headers, teal hover rows, rounded inputs with a teal focus
  ring, pill badges and rounded buttons. Every colour rule has a `.dark` twin.
- The rules are intentionally unlayered: unlayered CSS outranks Tailwind's `@layer utilities`, so one
  rule beats the `bg-white`/`rounded-xl` utilities Filament puts on those elements.
- Panel provider: `->colors(['primary' => Color::Teal, 'gray' => Color::Slate, …])` (was Emerald),
  `->font('Instrument Sans')`, and a `HEAD_START` hook printing `Vite::fonts()` so the panel loads the
  same self-hosted Instrument Sans files as the frontend.
- `vite.config.js` gained the theme as a third entry.

**Verified:** built `npm run build` → `theme-*.css` (707 kB / 72 kB gzip) containing every new rule, and
the panel HTML references it along with the font preload + `@font-face` and
`--font-family: 'Instrument Sans'`; `--primary-600` is teal (`oklch(0.6 0.118 184.704)`).
New tests: `DashboardStatCardsTest` (3) and `AdminPanelThemeTest` (4 — theme asset link, self-hosted
font, teal primary, teal-ink rules present in the built CSS). Full suite **214 passed (753 assertions)**;
Pint PASS (229 files). Not verified visually (no screenshots available): the layout was checked through
rendered HTML and the compiled stylesheet.

### Session 29 — 2026-11-27 (interface language: Bahasa Indonesia / English)

**Request:** add a setting to choose Indonesian or English.

**Infrastructure**
- `config/library.php`: `locales` (`id` → Bahasa Indonesia, `en` → English) plus
  `default_locale` (env `LIBRARY_DEFAULT_LOCALE`, default `id`). Adding a language = one config line
  plus a `lang/<code>/panel.php` file.
- `app/Support/Locale.php`: `supported()`, `codes()`, `isSupported()`, `default()`, `current()`,
  `label()`, `apply()` — every externally supplied code passes through `isSupported()`, so a stale or
  hand-crafted value never reaches `App::setLocale()`.
- `app/Http/Middleware/SetLocale.php`: resolves the user's saved `locale`, then the session, then the
  default, and mirrors the result back into the session. Registered in the `web` group
  (`bootstrap/app.php`) **and** in the panel's own middleware list, because the Filament panel does not
  run the `web` group.
- Migration `2026_11_27_110000_add_locale_to_users_table.php` → `users.locale` (`varchar(5)`, nullable);
  `User::$fillable` accepts it.
- `AppServiceProvider` listens for `Illuminate\Auth\Events\Login` and copies the account's language into
  the session, so the preference follows a user to a new device without needing the authenticated user
  inside the middleware.
- `GET /locale/{locale}` → `LocaleController` (`locale.update`): validates, stores session + user row,
  redirects back (falls back to the dashboard). Plain link, so it works without JavaScript on the panel,
  the student portal and the login pages.

**Where the switcher appears**
- Panel avatar menu: one entry per language, built as `Action`s with **closure labels** (the panel is
  built before the locale middleware runs, so hard-coded labels would be one request behind), the active
  one carrying a badge.
- Panel login form (`AUTH_LOGIN_FORM_AFTER` hook → `filament.partials.locale-switcher`).
- Student profile → **Akun** → *Bahasa tampilan* (pill buttons, `aria-current` on the active one).

**Our own copy, extracted**
- New `lang/{id,en}/panel.php` (navigation, groups, widget headings, `language`, `active`,
  `language_hint`).
- Navigation labels/groups of the 10 resources and report pages moved from static properties to
  `getNavigationLabel()` / `getNavigationGroup()` returning `__('panel.nav.*')` / `__('panel.groups.*')`
  (a property initializer cannot call a translator); `AdminPanelProvider` registers the same translated
  group names and the widget headings use `__('panel.widgets.*')`.
- Filament's own strings (Save, Cancel, filters, pagination, validation), dates and `<html lang>` follow
  the locale automatically.

**Verified**
- New `tests/Feature/Localization/LocaleSwitcherTest.php` (8 tests): supported codes and default; the
  switch persists on user + session; panel navigation renders Indonesian *and* English (and Filament's
  own "Dasbor"/"Dashboard"); a guest keeps the choice through the session; an unknown code is rejected
  with a `locale` validation error and nothing is saved; the student profile shows both options.
- Live HTTP check on the dev server: `GET /locale/en` then `/admin/login` → `<html lang="en">`,
  "Sign in", "Email address"; `GET /locale/id` → `<html lang="id">`, "Masuk", "Kata sandi".
- `BorrowingRequestLifecycleTest` now asserts `__('panel.nav.borrowing_requests')` instead of the
  hard-coded English label. Full suite **222 passed (786 assertions)**; Pint PASS (236 files);
  `npm run build` PASS.
- Not localised yet (documented): the student pages' own Indonesian copy and the per-field labels inside
  forms/tables remain as authored — next step if English student pages are needed.

### Session 30 — 2026-11-27 (field labels translated + themed sidebar scrollbar)

**Part 1 — the panel's own copy is now bilingual**
- Two one-off extraction passes moved every literal staff-facing string into
  `lang/{en,id}/fields.php` (133 keys): `->label()`, `Section::make()`, `Fieldset::make()`,
  `->modalHeading()`, `->placeholder()`, `->helperText()`, `->modalDescription()`,
  `->emptyStateHeading()`, `->emptyStateDescription()` and stat `->description()` — 31 files rewritten to
  `__('fields.…')`.
- Enum labels moved to `lang/{en,id}/enum.php`; `BookCondition`, `BookCopyStatus`,
  `BorrowingRequestStatus` and `LoanStatus` now return `__('enum.'.$this->value)` (badges, filters and
  table values follow the language).
- Kept as-is on purpose: identifiers (`ISBN`, `NIPD`, `UUID`) and the school's own term
  **Nomor Induk Buku** (used for both languages, since that wording was requested explicitly).

**Part 2 — sidebar scrollbar themed**
- `resources/css/filament/admin/theme.css` gained a `.fi-sidebar-nav` block: `scrollbar-width: thin`,
  `scrollbar-color` in brand teal, a 6 px `::-webkit-scrollbar` with a rounded thumb
  (`rgb(13 148 136 / .45)`, solid `#0F766E` on hover), transparent track, `scrollbar-gutter: stable` so
  collapsing the sidebar does not shift labels, `overscroll-behavior: contain`, plus dark-mode twins.

**Verified**
- `tests/Feature/Localization/PanelTranslationTest.php` (6 tests): both languages key-for-key in sync
  (`fields`, `panel`, `enum`), no orphan `fields.*` key, loan table renders Indonesian labels and English
  labels (and not the other language), enum labels switch, form hints switch.
- Live dev check on real data: `ListLoans` → "No. peminjaman"/"Jatuh tempo" vs "Loan #"/"Due";
  `ListBookCopies` → "Tersedia"/"Baik" vs "Available"/"Good".
- Rebuilt assets: built theme contains the `.fi-sidebar-nav::-webkit-scrollbar` rules.
- `StudentPortalTest` and `StudentDirectoryTest` now assert translated labels instead of hard-coded
  English ones. Full suite **228 passed (811 assertions)**; Pint PASS (241 files); `npm run build` PASS.
- Not verified visually (no screenshots): the scrollbar and layout were checked in the compiled CSS.

### Session 31 — 2026-11-27 (no wrapper box around the six dashboard stat cards)

**Request:** remove the bordered container that wrapped the six LibraryStats cards.

- Cause: Filament v5 renders `StatsOverviewWidget` content inside a section marked
  `fi-sc-section` + `fi-section fi-section-not-contained`, and our panel theme gave **every**
  `.fi-section` a white card (border, radius, shadow). That turned the wrapper into one big box behind
  the six cards.
- Fix in `resources/css/filament/admin/theme.css`: the card rule now targets
  `.fi-section:not(.fi-section-not-contained)` (and the dark-mode twin does the same), so only real
  contained sections become cards. `.fi-wi-stats-overview-stat` keeps its own border/radius, so the six
  coloured cards are unchanged and only the outer box disappears.
- **Verified:** rebuilt theme CSS contains
  `.fi-section:not(.fi-section-not-contained)` and `.fi-wi-stats-overview-stat,.fi-dropdown-panel`;
  new test "leaves the stats-overview wrapper borderless" also asserts the widget markup really carries
  `fi-section-not-contained` (so the exclusion matches the real element). Full suite
  **229 passed (814 assertions)**; Pint PASS (241 files); `npm run build` PASS. Not verified visually.

### Session 32 — 2026-11-27 (student area visual polish)

**Sidebar (`livewire/siswa/layouts/app.blade.php`)**
- Wider panel (`w-72`, content `lg:pl-72`), soft vertical gradient (`white → brand-50/70`), logo in a white
  rounded tile with a soft shadow.
- Nav items grew to `text-[15px]`, `py-3`, `rounded-2xl`, each icon in its own tile; the active item is a
  teal gradient pill with a soft glow, hover nudges the row slightly. Notification badge enlarged.
- Bottom block is now an identity card (avatar + name + "Profil & pengaturan") plus a larger logout row.
- Decorative gradient blobs were removed again on request — the sidebar background is a plain gradient now.

**Dashboard (`livewire/siswa/dashboard`)**
- New hero band: greeting with the student's first name (the component now passes `auth()->user()->name`
  into `StudentDashboardService::forDashboard`), short pitch, two CTAs, and three translucent facts.
- Stat cards were reverted to **neutral**: white card, `border-line`, icon tile in `brand-50`/`brand-700`,
  value `text-ink`. No per-card gradient/colour any more (per request), no decorative blobs.

**Shared components**
- `x-siswa.page-header` (icon tile + title + right slot) used by Jelajah buku, Buku saya, Riwayat baca,
  Bookmark, Progres baca and Notifikasi.
- `x-siswa.empty-state` (plain white panel, flat icon tile, title, description, optional CTA) replaces every
  dashed placeholder box.

**Reading surfaces**
- Cover art enlarged on **Buku saya** (`w-20 sm:w-24`) and **Riwayat baca** (`w-16 sm:w-20`) with a soft
  drop shadow and rounded corners.
- Loan cards gained a "masa pinjam" timeline bar (teal → amber at 75% → rose when overdue).
- Book cards: hover border tint, cover zoom on hover, availability chip on a canvas pill.

**Scrollbars**
- `resources/css/app.css` and `resources/css/filament/admin/theme.css` now ship a slim themed scrollbar:
  7 px (6 px inside the student nav), fully rounded semi-transparent teal thumb, transparent track, teal
  on hover; `scrollbar-gutter: stable` on the student nav.

**Verified**
- New `tests/Feature/Students/StudentSidebarTest.php` (2 tests): built CSS really contains the 7 px teal
  scrollbar rules, and the rendered layout uses `w-72` / `lg:pl-72` / `text-[15px]` / `siswa-nav`.
- `StudentDashboardTest` now asserts neutral stat cards (`border border-line bg-white px-4 py-3.5`) and the
  absence of the old colour classes.
- Full suite **231 passed (825 assertions)**; Pint PASS (242 files); `npm run build` PASS.
- Not verified visually (no screenshots in this environment); checks are CSS/HTML based.

### Session 33 — 2026-11-27 (student area: bilingual, lighter dashboard, bigger covers)

**The student area is now fully bilingual** (this fixes “English does not work in the student panel”):
- New `lang/{id,en}/siswa.php` (~150 keys, grouped by screen: `nav`, `app`, `common`, `dashboard`,
  `books`, `book`, `loans`, `history`, `bookmarks`, `progress`, `notifications`, `profile`, `login`,
  `pagination`, `card`, `titles`, `greetings`).
- Every student Blade file now reads from it: sidebar + top bar, dashboard, catalogue, book detail, loans,
  history, bookmarks, progress, notifications, profile, login, and the shared components
  (`book-card`, `cover`, `section-heading`, `pagination`, `empty-state` callers).
- Server-side copy too: `StudentDashboardService::greeting()` and the derived notifications
  (overdue / due-soon) are translated, and so are the login validation messages and the “progress saved”
  toast in `book.php`.
- Page `<title>` is now derived from the route in the layout instead of a static `#[Title]` attribute
  (an attribute cannot call a translator), so the browser tab follows the language as well.
- The student default stays Indonesian (`LIBRARY_DEFAULT_LOCALE`); switching on the profile page
  (or `GET /locale/en`) changes the whole area.

**Dashboard trimmed**
- The four stat cards (“Buku selesai”, “Sedang dibaca”, “Bookmark”, “Aktivitas 30 hari”) were removed on
  request; the same three figures still live in the hero band (“Sedang dibaca”, “Sudah tamat”, “Disimpan”).

**Bigger covers**
- “Buku populer” cover now matches the history table: `w-20 sm:w-24` with a soft shadow.
- Buku saya `w-24 sm:w-28`, Riwayat baca `w-20 sm:w-24`.

**Verified**
- New `tests/Feature/Localization/StudentAreaTranslationTest.php` (4 tests): `lang/{id,en}/siswa.php` are
  key-for-key identical; `/locale/en` makes `/siswa/pinjaman` render “My books / Reading history /
  Profile & settings” and the dashboard “Recommended for you / Popular books”; switching back restores
  Indonesian; the login page and the greeting are translated.
- `StudentDashboardTest` now asserts the stat-card section is gone (and that the hero facts stay).
- Full suite **236 passed (848 assertions)**; Pint PASS (246 files); `npm run build` PASS.
- Not verified visually (no screenshots here); checks are HTML/CSS based.

### Session 34 — 2026-11-27 (entry point, panel path, error pages, dark mode, lazy images)

**Site entry → student login.** `GET /` no longer sends visitors to the staff login: guests land on
`/siswa/login`, an authenticated student lands on `/siswa/dashboard` (`routes/web.php` `home`).

**Staff panel moved to `/petugas`.** `AdminPanelProvider::path('petugas')`; every Filament URL and route
name follows, and the CSV export moved with it (`/petugas/reports/export/{report}`) so nothing is left on
`/admin` — `/admin` and `/admin/login` now 404.

**Branded, bilingual error pages.** `resources/views/errors/` gains a shared `layout.blade.php` (crest,
status chip, icon tile, actions) plus `401, 403, 404, 419, 429, 500, 503` and a `minimal` fallback for any
other code. Copy lives in `lang/{id,en}/errors.php` (`title`, `message`, `action`); unknown codes fall back
to `default`. 500/503 get a “Muat ulang / Reload” action; guests are pointed at `/siswa/login`, signed-in
users at the dashboard. Debug mode still shows the developer page locally.

**Dark mode is black-green, not green.** The panel's dark surfaces were deep teal (`#0a2b28`, `#06201e`,
`#0d2f2c`), which read as “all green”. They are now three near-black neutrals with only a faint green cast —
canvas `#060b0a`, sidebar/topbar `#0b1211`, cards/inputs `#101817`/`#0a100f` — while the accents (active nav
pill, links, focus ring) stay teal. Dark twins were also added for the stats-overview cards and modals,
which previously fell back to the *light* card rule.

**Lazy images.** `<x-siswa.cover>` now ships `loading` (`lazy` by default, `eager` for hero covers),
`decoding="async"` and `fetchpriority="high"` for eager covers; `<x-siswa.avatar>` added `decoding="async"`;
the brand crests decode asynchronously. Filament's own table image columns already ship `loading="lazy"`.

**Verified**
- New `tests/Feature/Errors/ErrorPageTest.php` (11): unknown address renders the branded 404; every shipped
  code renders its own page; 500 with `APP_DEBUG=false` shows our page (not “Whoops”, not the exception
  message); the switcher renders the English copy; `lang/{id,en}/errors.php` stay key-for-key.
- New `tests/Feature/Students/ImageLoadingTest.php` (3): catalogue covers are lazy, the book-detail cover is
  eager + high priority, the avatar decodes asynchronously.
- `AuthorizationTest` +1 (panel at `/petugas`, `/admin` 404); `StudentPortalTest` +2 (root redirects);
  `AdminPanelThemeTest` +1 (dark tokens, and no `#0a2b28`/`#0d2f2c` left in the built CSS).
- Full suite **254 passed (913 assertions)**; Pint PASS; `npm run build` PASS.
- Not verified visually (no browser here) — the checks are HTML/CSS assertions.

### Session 34b — sidebar header bugfix

**Bug (from screenshot):** the literal text `decoding="async"` was printed under the school logo at the
top of the student sidebar, and the logo/brand name looked crowded.

**Cause:** when lazy-loading attributes were added, the sidebar `<img …>` tag was single-line, so the new
`decoding="async"` landed *after* the tag's `>` instead of inside it. It became a text node inside the
logo's `grid place-items-center` tile, which then held two items (logo + text) and pushed the brand text
over the logo.

**Fix:** the attribute now sits inside the `<img …>` tag (`resources/views/livewire/siswa/layouts/app.blade.php`);
the same attribute in the login page and the error layout was re-indented to make it unambiguous.

**Regression guard:** `tests/Feature/Students/ImageLoadingTest.php` gained “never leaks image attributes into
the page as text” — every `<img>` in the dashboard must carry `decoding="async"`, and once all `<img>` tags are
stripped the HTML must contain no `decoding=` / `fetchpriority=` / `referrerpolicy=` left over.

Verified: full suite **255 passed (921 assertions)**, Pint PASS. Rendered sidebar header inspected in the
HTML response (logo img + “E-Perpus” + school line, no stray text).

### Session 35 — student accounts survive `migrate:fresh --seed`

**Problem:** `migrate:fresh --seed` empties `users`, so every account provisioned from the ICT Project
attendance database vanished. Only the hourly `library:sync-student-accounts` schedule (or a first login,
via `STUDENT_AUTO_PROVISION`) brought them back.

**Fix — a seeding step, not a new table.** `database/seeders/StudentAccountSeeder.php` walks the active
students in the attendance database (read-only) and re-creates the missing accounts through the existing
`StudentAccountSyncService`, so the NIPD/date-of-birth rules stay in one place:
- `DatabaseSeeder` now calls `RolePermissionSeeder` → `SettingsSeeder` → `StudentAccountSeeder`
  (`DemoSeeder` still only runs outside production).
- Idempotent: accounts matched by `users.student_uuid` are skipped, nothing is duplicated.
- Console-only niceties: a progress bar with `created / existing / failed` counters, a closing summary and
  the first 10 skipped students. Inside tests (no command) it stays silent.
- Unreachable attendance database → a warning plus the exact command to run later, never a failed seed.
- New config switches (`.env.example`): `STUDENT_SEED_ON_MIGRATE` (default `true`) and
  `STUDENT_SEED_LIMIT` (default `0` = all; set e.g. `25` for a quick check).
- `StudentAccountSyncService::sync()` gained an optional `?callable $onInspected` third argument
  (additive) so the seeder can report progress without duplicating the loop.

**Runtime:** one bcrypt hash per account, so ~1,600 students take a few minutes; measured 3 accounts in
~0.9 s on this machine. Re-seeding an already populated database is instant (everything `existing`).

**Verified**
- New `tests/Feature/Students/StudentAccountSeederTest.php` (6): accounts recreated from the attendance
  schema with NIPD + `student` role and no email; second run creates nothing; `seed_on_migrate=false`
  creates nothing; `seed_limit` honoured; unreachable attendance database does not throw; `DatabaseSeeder`
  references the new seeder.
- Real console run: `STUDENT_SEED_LIMIT=3 php artisan db:seed --class=StudentAccountSeeder` → “3 created,
  0 already existed, 0 failed”, progress bar rendered; second run → “0 created, 2 existing”.
- Full suite **261 passed (932 assertions)**; Pint PASS.

### Session 35b — README rewritten as a handover document

`README.md` was rewritten for whoever continues the project (adik kelas):
- Correct entry points: `/` → `/siswa/login`, staff panel at **`/petugas`** (the old README still said
  `/admin` everywhere), scanning on `/petugas/borrowing-requests`.
- New **“Student accounts (important)”** section: where UUID/NIPD/password come from, the three automatic
  paths (seeding → `StudentAccountSeeder`, hourly `library:sync-student-accounts` at `:15`, first-login
  provisioning) and the manual commands, explicitly including
  `php artisan library:sync-student-accounts   # alternatif/manual, kapan pun`.
- `.env` switches documented: `STUDENT_AUTO_PROVISION`, `STUDENT_SEED_ON_MIGRATE`, `STUDENT_SEED_LIMIT`,
  `STUDENT_PASSWORD_FORMAT`, plus the read-only `ABSENSI_DB_*` block and `absensi:inspect`/`absensi:demo`.
- New **“Continuing development (read this first)”**: workflow, house rules (services over Blade,
  transactions + `lockForUpdate`, two-language keys in both `lang/` trees, token-only theming,
  attendance DB read-only), a “where things live” map, testing baseline (**261 tests / 932 assertions**)
  and the deployment pitfalls (`sudo -u apache php artisan optimize:clear`, `npm run build`, cron for
  `schedule:run`).
- Feature list refreshed: no more “QR student card” in the student area (removed earlier), mentions
  Nomor Induk Buku scanning, bilingual UI and branded error pages; stack table now Laravel ^13.17/PHP 8.3+.
- Demo credentials corrected to the real defaults (`admin@e-perpus.com`, `petugas@e-perpus.com`).

### Session 35c — school crest on the README header

- `README.md` now opens with the centered **SMKN 2 Banjarmasin crest**
  (`public/images/smkn-2-logo-512.png`), the product name and a one-line identity
  (“Sistem Informasi Perpustakaan SMKN 2 Banjarmasin · Laravel 13 · Filament 5 · Livewire 4 ·
  Tailwind CSS 4”). The image was checked against the crest artwork (shield, “SEKOLAH MENENGAH
  KEJURUAN NEGERI 2”, “SMKN 2 BANJARMASIN” ribbon), so the right file is referenced.
- The logo was already used by the app itself; a test now pins it down for the panel too:
  `AdminPanelThemeTest` “shows the SMKN 2 Banjarmasin crest as the panel brand logo and favicon”
  (brand logo `images/smkn-2-logo-192.png` + `images/favicon.png` in the panel HTML). The student
  login and the error pages were already covered by `StudentPortalTest` and `ErrorPageTest`.
- Full suite **262 passed (935 assertions)**; Pint PASS.

### Session 36 — book detail page redesigned

`resources/views/livewire/siswa/book/book.blade.php` was rebuilt around a clear reading order
(hero → details → action column → related titles), still tokens-only and fully bilingual:

- **Breadcrumb** with a chevron separator and a truncated title.
- **Hero card**: cover on a soft teal plate (offset plate kept), status pill (“Tersedia di rak” /
  “Sedang dipinjam”), “Anda sedang meminjam buku ini” badge, category chip, title, “oleh <author> ·
  <publisher>”, and three fact tiles (ketersediaan, total dipinjam, jumlah halaman).
- **Description card** with a book icon heading and comfortable 7-unit line height.
- **Specification block** (new): publisher, year, pages, ISBN (mono), category and total borrowed as a
  two-column `dl` with hairline rows and an em dash for empty values.
- **Sticky action column**: availability card with the bookmark button (now a filled teal primary that
  turns into a soft teal “saved” state with `aria-pressed`), reading progress card (percent badge,
  gradient track, 0–100% scale, hint, save button) and the help card.
- **Related strip** (new): up to six other books from the same category, cover + title + author +
  availability dot, hidden for books without a category. Backed by
  `Book::query()->withCount(['copies as available_copies' => …])->whereKeyNot(…)` in
  `book.php::relatedBooks()` — one query, no N+1 (the card only reads the counted column).

New `lang/{id,en}/siswa.php` keys under `book`: `details, specs, specs_hint, publisher_label,
year_label, pages_label, isbn_label, category_label, borrowed_label, availability, copies_count,
on_shelf, out_now, by, related, related_hint, empty_value`.

**Verified**
- New `tests/Feature/Students/BookDetailPageTest.php` (4): facts + specification block render
  (author, publisher, year, ISBN, availability, on-shelf pill, description); the related strip lists
  same-category books and excludes other categories and the current book; no strip without a category;
  labels switch to English.
- Existing guarantees still hold: `StudentPortalTest` (availability sentence, “Semua eksemplar sedang
  dipinjam”, description, “320 halaman”, bookmark + reading progress save), `ImageLoadingTest`
  (eager hero cover) and `StudentAreaTranslationTest` (key-for-key `lang` parity).
- Full suite **266 passed (961 assertions)**; Pint PASS; `npm run build` PASS.
- Verified through rendered HTML and tests, not a screenshot.

### Session 36b — “Rekomendasi buku terkait” strip at the bottom of the book page

- New bottom section on `/siswa/buku/{book}` (below the category strip): **“Rekomendasi buku terkait”**
  with the hint “Buku dari penulis yang sama dan pilihan populer lainnya.”
- Filled in stages, at most six books, never repeating the current book or an earlier pick:
  same **author** → same **category** → most recent catalogue titles (fallback). Availability is
  counted in SQL (`withCount(['copies as available_copies' => …])`), so the cards stay N+1-free.
  Hidden entirely when nothing else exists.
- Extracted `resources/views/components/siswa/book-tile.blade.php` (cover, title, author, availability
  dot), now shared by the category strip and the recommendation strip — the markup existed twice.
- New `lang/{id,en}` keys under `book`: `recommended`, `recommended_hint`.

**Bug found while testing:** the exclusion list was rebuilt from the *picked* rows after each stage, so
an empty first stage cleared it and the fallback stage could re-suggest the current book. It is now
merged and de-duplicated (`array_unique([...$excluded, ...$picked->modelKeys()])`), and a test pins the
behaviour (“never recommends the current book”).

**Verified**
- `BookDetailPageTest` now has 7 tests: recommendations appear below the category strip, the strip’s
  content is checked in isolation, the current book never appears again, a lone book renders no
  section, and the section switches to English.
- Full suite **269 passed (974 assertions)**; Pint PASS; `npm run build` PASS.

### Session 36c — book strips: wider cards, no more “lonjong”

- Both strips on `/siswa/buku/{book}` (category + recommendations) went from
  `lg:grid-cols-5 xl:grid-cols-6` to **`grid-cols-2 sm:grid-cols-3 lg:grid-cols-4`** with `gap-3`/`sm:gap-4`,
  i.e. the same density as the catalogue. Six narrow columns made each card tall and thin; at roughly
  ~290 px per card the 3:4 cover reads as a book, not a sliver.
- `components/siswa/book-tile.blade.php` scaled up to match the wider card: padding `p-3`, title
  `text-sm`, author and availability `text-xs`, slightly looser vertical rhythm.
- Each strip now shows up to **8** books (exactly two rows of four on desktop) instead of 6, so the grid
  no longer ends with a half-empty row.
- Regression test: `BookDetailPageTest` “keeps the book strips four across so the cards are not narrow”
  asserts `sm:gap-4 lg:grid-cols-4` and that `lg:grid-cols-5` / `xl:grid-cols-6` never come back.
- Full suite **270 passed (978 assertions)**; Pint PASS; `npm run build` PASS. Layout verified by markup +
  test, not by screenshot.

### Session 37 — 2026-12-01 (Indonesian only: English language feature removed)

**Request:** make the whole site Indonesian and remove the English language option.

- **Language switcher removed:** deleted `app/Support/Locale.php`, `Http/Controllers/LocaleController.php`,
  `Http/Middleware/SetLocale.php`, the `locale.update` route, the panel user-menu language entries, the
  login-screen switcher partial and the *Bahasa tampilan* block on `/siswa/profil`. `lang/en` is gone and
  `config/library.php` no longer has `locales`/`default_locale`.
- `users.locale` dropped (new migration `drop_locale_from_users_table`), removed from `User::$fillable`;
  `APP_LOCALE`, `APP_FALLBACK_LOCALE` and `APP_FAKER_LOCALE` are now `id`, `id`, `id_ID`.
- **Hard-coded English copy translated:** all Filament page titles, navigation groups and model labels
  (Data Induk / Sirkulasi / Sistem), the master-data resources (Kategori, Penulis, Penerbit, Buku), field
  and column labels, dashboard stat cards, chart heading/dataset, every notification and modal text for
  scan/borrow/return/cancel/reject, student directory + detail modal, CSV export headers and enum values,
  activity-log action labels, exception messages and audit descriptions.
- Tests: bilingual tests deleted; translation tests now assert Indonesian only and that no English label
  leaks into the panel; all suite expectations updated to the Indonesian notifications.
- Full suite **259 passed (921 assertions)**; Pint PASS.

### Session 38 — 2026-12-01 (physical copies: barcode removed)

- The physical copy form and both copy tables now show only **Nomor Induk Buku, Kondisi, Status and
  Catatan**. The barcode input/column is gone, as is the derived "Kali dipinjamkan" column.
- `book_copies.barcode` is dropped (migration `drop_barcode_from_book_copies_table`), removed from
  `BookCopy::$fillable` and the factory. The desk scanner on the Loans page now matches a copy by
  `inventory_number` only (`LoanItem::openForCode`); the barcode-scan test was deleted.
- Relation manager titled **Eksemplar Fisik**, and the copy form helper texts translated.
- Full suite **258 passed (919 assertions)**; Pint PASS.
