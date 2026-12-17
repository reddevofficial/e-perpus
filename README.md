<p align="center">
  <img src="public/images/smkn-2-logo-512.png" alt="Logo SMKN 2 Banjarmasin" width="132">
</p>

<h1 align="center">E-Perpus</h1>

<p align="center">
  Sistem Informasi Perpustakaan <strong>SMKN 2 Banjarmasin</strong><br>
  Laravel 13 · Filament 5 · Livewire 4 · Tailwind CSS 4
</p>

---

E-Perpus is a complete library circulation system for a school library, built as one Laravel
application with **two separate interfaces**:

| Interface | URL | Who | Looks like |
| --- | --- | --- | --- |
| Staff panel (Filament 5) | `/petugas` | administrators, librarians | Teal–Ink dashboard, sidebar navigation |
| Student area (Livewire 4 MFC) | `/siswa` | students | mobile-first digital library, same palette |

Opening the site root `/` sends visitors to the **student login** (`/siswa/login`); a signed-in
student goes straight to `/siswa`. The staff panel is not linked from the public pages — it is
reached by typing `/petugas`.

```
QR scan  ->  UUID verified against attendance DB  ->  visit recorded (+ pending request when borrowing)
         ->  staff selects book + physical copy  ->  loan created  ->  inventory updated
```

A scan **never** creates a loan, reserves a copy or changes stock. Only a librarian can turn a
verified request into a loan, and the physical copy is locked and re-validated at that moment.

## Features

- **Staff panel** (`/petugas`) with a role-aware dashboard and four navigation groups:
  Master Data, Circulation, Reports, System.
- **Card scanning on the Pengunjung and Permintaan Peminjaman pages**: a USB/Bluetooth barcode scanner
  reads a student QR card as keyboard input, and staff choose between a visit only and borrowing, with
  duplicate protection and throttling. Every visit is listed with its arrival time. A copy's **Nomor Induk Buku** is scanned the same way
  on the Loans page to return copies.
- **Master data**: categories, authors, publishers, books (soft deleted), physical copies with a
  unique **Nomor Induk Buku**, condition, status and notes, and a **read-only students directory** (search, class and
  status filters, date of birth, detail modal with live identity plus borrowing figures).
- **Student accounts**: username is the **NIPD**, password is the **date of birth** (`yyyymmdd`,
  e.g. `20090117`), both read from the attendance database. Accounts are created automatically (see
  [Student accounts](#student-accounts-important)).
- **Student self-service area** (`/siswa`, Livewire 4 multi-file components + Tailwind 4 + Alpine.js):
  dashboard hero with reading figures, catalogue with search/filters/pagination, book detail with
  bookmark, active loans with a “masa pinjam” timeline, return history,
  bookmarks, derived notifications (due soon / overdue) and a profile page with photo.
  Every page is scoped to the signed-in student's attendance UUID; staff accounts are rejected.
- **Circulation**: pending borrowing requests with automatic expiry of abandoned scans, staff
  cancel/reject, loans with multiple items, partial and full returns, damaged-copy handling, overdue
  tracking, and a daily overdue snapshot written to storage (no external notifications).
- **Attendance integration (read-only)**: student identity is read directly from the ICT Project
  MariaDB database (`absensi.murid`) through the `absensi` connection — no HTTP calls, no writes,
  no migrations, never `ALTER`/`DROP` over there. Table/column mapping is configurable and fails
  closed when the database is unreachable or a student is unknown/inactive.
- **Reports**: most borrowed books, inventory, borrowing report, student history, daily overdue
  summary (per copy, with days late) and CSV export.
- **System**: staff accounts and roles, runtime library settings, activity log.
- **Indonesian-only UI** for the panel **and** the student area, including enum labels, validation
  messages, error pages, page titles and exports.
- **Integrity**: stock movement happens inside `DB::transaction` with `lockForUpdate`, plus a
  database unique index that makes a second open loan for the same copy impossible.

## Stack

| Layer | Technology |
| --- | --- |
| Framework | Laravel 13 (`^13.17`), PHP 8.3+ |
| Staff panel | Filament 5 + Livewire 4 |
| Student area | Livewire 4 multi-file components + Blade + Tailwind CSS 4 + Alpine.js |
| Scanner | keyboard-wedge (HID) barcode/QR readers |
| Database | MariaDB / MySQL (+ a second, read-only connection to the attendance DB) |
| Tests | Pest 4 |
| Permissions | spatie/laravel-permission |

## Quick start (local)

```bash
# 1. prerequisites: PHP 8.3+, Composer, Node 20+, MariaDB/MySQL
composer install
cp .env.example .env
php artisan key:generate

# 2. create an empty database for E-Perpus, then set DB_* in .env

# 3. schema + roles + settings + student accounts from the attendance DB
php artisan migrate --seed

# 4. assets
npm install && npm run build

# 5. run
php artisan serve
```

Then open:

- Student area: <http://localhost:8000/> (redirects to `/siswa/login`)
- Staff panel: <http://localhost:8000/petugas>
- Desk scanner: <http://localhost:8000/petugas/borrowing-requests>

### Attendance database (student identity)

Student names, NIPD, class and date of birth come from the ICT Project database. Point the
read-only `absensi` connection at it in `.env`:

```env
ABSENSI_DB_HOST=127.0.0.1
ABSENSI_DB_PORT=3306
ABSENSI_DB_DATABASE=absensi
ABSENSI_DB_USERNAME=e_perpus_ro     # account with GRANT SELECT only
ABSENSI_DB_PASSWORD=...
```

Never point this at a connection with write rights, and never create/drop tables there. Verify the
mapping before trusting it — the inspect output is the source of truth:

```bash
php artisan absensi:inspect
```

No attendance database at hand? `php artisan absensi:demo` builds a simulated one (dev only) so the
panel and the student area can be exercised offline.

### Demo data

With `DEMO_ADMIN_PASSWORD` set, the non-production seeder also creates:

| What | Value |
| --- | --- |
| Administrator | `DEMO_ADMIN_EMAIL` (default `admin@e-perpus.com`) |
| Librarian | `DEMO_LIBRARIAN_EMAIL` (default `petugas@e-perpus.com`) |
| Password | `DEMO_ADMIN_PASSWORD` |
| Sample student | `9f1b7a10-1111-4a1b-8c1a-000000000101` (Ayu Lestari, XI PPLG A) |

The demo seeder refuses to run in production.

## Student accounts (important)

Student logins are **not** created by hand and **not** stored in the attendance database. They are
derived from it:

| Field | Source |
| --- | --- |
| `users.student_uuid` | `murid.uuid` (the QR code on the student card) |
| `users.nipd` (username) | `murid.nipd` |
| password | `murid.tanggal_lahir` formatted `dmmyyyy` |
| name | `murid.nama` |
| email | always `NULL` (students sign in with NIPD) |

Accounts are kept in step automatically:

1. **On seeding** — `php artisan migrate --seed` (or `migrate:fresh --seed`) ends with
   `StudentAccountSeeder`, which recreates one account per active student. This is why a fresh
   database does not lose your student logins.
2. **On a schedule** — `library:sync-student-accounts` runs hourly at minute `:15` (needs the server
   cron running `php artisan schedule:run` every minute).
3. **On first login** — the student login page provisions the account on demand
   (`STUDENT_AUTO_PROVISION`).

Manual / on-demand alternatives:

```bash
php artisan library:sync-student-accounts                  # alternatif/manual, kapan pun
php artisan library:sync-student-accounts --dry-run        # report only, writes nothing
php artisan library:sync-student-accounts --limit=25       # inspect only the first 25 students
php artisan library:student-account <uuid>                 # one student, by attendance UUID
php artisan library:student-account <uuid> --password=...  # one student, explicit password
```

Both are idempotent: existing accounts (matched by `student_uuid`) are skipped. A full run over
~1,600 students takes a few minutes because each account hashes its own password.

Relevant `.env` switches:

```env
STUDENT_AUTO_PROVISION=true    # create the account on first login
STUDENT_SEED_ON_MIGRATE=true   # rebuild accounts during db:seed (default true)
STUDENT_SEED_LIMIT=0           # 0 = all active students; set e.g. 25 for a quick check
STUDENT_PASSWORD_FORMAT=Ymd    # Ymd => 20090117
```

## Common commands

```bash
php artisan test                               # full Pest suite (261 tests, ~3 min)
php artisan migrate --seed                     # schema + roles/settings + student accounts
php artisan library:sync-student-accounts      # alternatif/manual, kapan pun
php artisan library:student-account <uuid>     # create/refresh one student login
php artisan library:issue-admin                # create the first administrator interactively
php artisan library:expire-requests            # release abandoned pending scans (scheduled every minute)
php artisan library:overdue-summary            # write today's overdue snapshot (scheduled daily 07:00)
php artisan library:check-card <uuid>          # diagnose a card scan without writing data
php artisan absensi:inspect                    # list attendance tables/columns
php artisan absensi:demo                       # create simulated attendance data (dev only)
npm run build                                  # compile Tailwind + panel assets
```

## Continuing development (read this first)

You do **not** start from scratch — extend what is here. Workflow used so far:
**audit → classify → prioritize → implement → test → document → report**.

1. **Read before writing.** `docs/DEVELOPMENT_PROGRESS.md` is the session log: what exists, what was
   tried, what is blocked. `docs/architecture.md` explains the layers.
2. **Keep the existing structure**
   - business rules live in `app/Services/**` (never in Blade or Filament pages);
   - Livewire pages call those services; Filament resources stay thin;
   - multi-step stock changes run in `DB::transaction` with `lockForUpdate`;
   - never add a duplicate table/migration/service for something that already exists.
3. **Two languages, always.** Any new copy needs a key in **both** `lang/id/*.php` and
   `lang/en/*.php` (`panel.php`, `fields.php`, `enum.php`, `siswa.php`, `errors.php`).
   `PanelTranslationTest` and `StudentAreaTranslationTest` compare the files key-for-key, so adding
   one side only fails the suite.
4. **Theming is token-only.** Colours live in `resources/css/app.css` (`@theme`) for the student area
   and `resources/css/filament/admin/theme.css` for the panel. Do not hardcode hex values in markup.
   Panel dark mode is *black-green* (near-black surfaces, teal accents only).
5. **Attendance DB is read-only.** `SELECT` only. No writes, no schema changes, no migrations, no
   triggers. Never copy the whole student table into E-Perpus — read it live.
6. **Add a test for behaviour you change**, then run `php artisan test` **and**
   `./vendor/bin/pint --test` before saying it is done.
7. **Update `docs/DEVELOPMENT_PROGRESS.md`** at the end of every session, and never mark something
   complete that you did not verify.

### Where things live

| Path | Contents |
| --- | --- |
| `app/Services/**` | business logic: borrowing, return, student, reporting, settings |
| `app/Filament/**` | staff panel resources, pages, widgets, custom actions |
| `resources/views/livewire/siswa/**` | student area pages (`*.php` component + `*.blade.php` view) |
| `resources/views/components/siswa/**` | shared student UI (cover, avatar, pagination, page header…) |
| `resources/views/errors/**` | branded Indonesian error pages (401/403/404/419/429/500/503) |
| `app/Support/**` | small value helpers (`Roles`, `StudentQrCode`, …) |
| `lang/id/**` | Indonesian copy (panel, fields, enum, siswa, errors) |
| `tests/Feature/**` | Pest tests grouped by feature (Attendance, Borrowing, Scanner, Students, …) |
| `docs/**` | architecture, ERD, attendance integration, deployment, testing, user guide, progress |

### Testing

```bash
php artisan test                       # everything
php artisan test tests/Feature/Students # one group
./vendor/bin/pint --test               # code style gate
```

Tests need a disposable `absensi_test` database for the attendance schema fixtures
(`tests/Support/IctAttendanceSchema.php`); the live attendance database is never touched. See
[docs/testing.md](docs/testing.md). Current baseline: **261 tests / 932 assertions**.

### Deployment pitfalls (they have bitten us)

- `storage/framework/{views,cache/data}` may be owned by the web user. When `php artisan
  cache:clear`/`optimize:clear` fails from your shell, run it as the web user:
  `sudo -u apache php artisan optimize:clear`.
- After changing CSS or JS, `npm run build` on the server, then clear caches — otherwise the old
  assets keep being served.
- The scheduler only works if cron runs `php artisan schedule:run` every minute.
- Full checklist: [docs/deployment.md](docs/deployment.md).

## Documentation

| Document | Contents |
| --- | --- |
| [docs/architecture.md](docs/architecture.md) | Layers, services, circulation workflow, design decisions |
| [docs/erd.md](docs/erd.md) | Entity relationship diagram and table notes |
| [docs/attendance-integration.md](docs/attendance-integration.md) | Attendance DB mapping, inspection, fail-closed behaviour |
| [docs/deployment.md](docs/deployment.md) | Production deployment, env vars, scheduler, backups |
| [docs/user-guide.md](docs/user-guide.md) | Daily use for librarians, scan station setup |
| [docs/testing.md](docs/testing.md) | Test coverage, database setup, running the suite |
| [docs/DEVELOPMENT_PROGRESS.md](docs/DEVELOPMENT_PROGRESS.md) | Session-by-session log, decisions, known blockers |

## Roles

| Role | Can do |
| --- | --- |
| Administrator | Everything: master data, circulation, reports, staff, settings, logs |
| Librarian | Master data (except delete), circulation, returns, reports, activity log |
| Student | Student area `/siswa` only: own loans, own history, own profile, book catalogue |

## License

MIT.
