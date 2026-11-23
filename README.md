# E-Perpus — School Library Management System

E-Perpus is a complete library circulation system for a school library. Students identify
themselves with the student card (QR containing the student UUID from the school attendance
system), the desk barcode scanner validates that UUID against the attendance database, and staff
finish the transaction at the circulation desk.

```
QR scan  ->  UUID verified against attendance DB  ->  pending request
         ->  staff selects book + physical copy  ->  loan created  ->  inventory updated
```

A scan **never** creates a loan, reserves a copy, or changes stock. Only a librarian can turn a
verified request into a loan, and the physical copy is locked and re-validated at that moment.

## Features

- **Filament admin panel** (`/admin`) with a role-aware dashboard and four navigation groups:
  Master Data, Circulation, Reports, System.
- **Card scanning on the Borrowing requests page**: a USB/Bluetooth barcode scanner reads a student
  QR card as keyboard input and the pending borrowing request appears in the table — no typing, no
  text box, no extra screen, with duplicate protection and throttling.
- **Master data**: categories, authors, publishers, books (soft deleted), physical copies with
  unique inventory numbers and barcodes, and a **read-only students directory** (search, class and
  status filters, date of birth, detail modal with live identity plus E-Perpus borrowing figures).
- **Student accounts**: `php artisan library:student-account <uuid>` creates the student's login
  with the **date of birth as password** (`ddmmyyyy`, e.g. `17012009`) and the **NIPD** read from the
  attendance database as username.
- **Student self-service portal** (`/siswa`, Livewire 4 **multi-file components** with Tailwind +
  Alpine.js, separate from the admin panel): a green digital-library dashboard (sidebar navigation,
  greeting/search header, featured hero, derived statistics, “continue reading” progress, recommended
  and popular books), active loans with due/overdue state, return history, bookmarks, reading
  progress, derived notifications, profile with a QR student card, and a book catalogue with cover
  images, live search and a book detail page. Every page is scoped to the signed-in student's
  attendance UUID; staff accounts are rejected.
- **Circulation**: pending borrowing requests (with automatic expiry of abandoned scans, plus
  staff cancel/reject), loans with multiple items, partial and full returns, damaged-copy
  handling, overdue tracking and a scheduled daily overdue summary written to storage (no
external notifications).
- **External attendance integration**: reads student identity directly from the ICT Project MariaDB
  database (`absensi.murid`) through the read-only `absensi` connection — no HTTP calls. Mapping
  (table, columns, joins, active status, soft deletes) is fully configurable and fails closed when
  the database cannot be reached or a student is unknown/inactive.
- **Reports**: most borrowed books, inventory, borrowing report, student history, **daily overdue
  summary** (per copy, with days late), CSV export.
- **System**: staff accounts and roles, runtime library settings, activity log.
- **Integrity**: all stock movement happens in `DB::transaction` with `lockForUpdate`, plus a
  database-level unique index that makes a second open loan for the same copy impossible.

## Stack

| Layer | Technology |
| --- | --- |
| Framework | Laravel 13.43 (PHP 8.3+) |
| Admin | Filament 5 + Livewire 4 |
| Public UI | Blade + Tailwind CSS 4 + Alpine.js |
| Scanner | keyboard-wedge (HID) barcode/QR readers |
| Database | MariaDB / MySQL |
| Tests | Pest 4 |
| Permissions | spatie/laravel-permission |

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
# create an empty database, then set the DB_* values in .env
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

`php artisan migrate --seed` creates roles, permissions, default settings and — only when
`DEMO_ADMIN_PASSWORD` is set — demo library data. For a production install omit `--seed` after
creating your first administrator, see [docs/deployment.md](docs/deployment.md).

Open:

- Admin panel: <http://localhost:8000/admin>
- Scanning: open <http://localhost:8000/admin/borrowing-requests> and use the desk scanner

### Demo data

With `DEMO_ADMIN_PASSWORD` set, the demo seeder creates:

| What | Value |
| --- | --- |
| Administrator | `DEMO_ADMIN_EMAIL` (`admin@e-perpus.test`) |
| Librarian | `DEMO_LIBRARIAN_EMAIL` (`librarian@e-perpus.test`) |
| Password | `DEMO_ADMIN_PASSWORD` |
| Sample student | `9f1b7a10-1111-4a1b-8c1a-000000000101` (Ayu Lestari, XI PPLG A) |

The sample student lives in the simulated attendance DB created by
`php artisan absensi:demo`. The demo seeder refuses to run in production.

## Documentation

| Document | Contents |
| --- | --- |
| [docs/architecture.md](docs/architecture.md) | Layers, services, circulation workflow, design decisions |
| [docs/erd.md](docs/erd.md) | Entity relationship diagram and table notes |
| [docs/attendance-integration.md](docs/attendance-integration.md) | Attendance DB mapping, inspection, fail-closed behaviour |
| [docs/deployment.md](docs/deployment.md) | Production deployment, env vars, scheduler, backups |
| [docs/user-guide.md](docs/user-guide.md) | Daily use for librarians and scan station setup |
| [docs/testing.md](docs/testing.md) | Test coverage, database setup, running the suite |

## Common commands

```bash
php artisan test                     # full Pest suite
php artisan absensi:inspect          # list attendance tables/columns
php artisan absensi:demo             # create simulated attendance data (dev only)
php artisan migrate --seed           # schema + roles/settings (+ demo when configured)
php artisan library:issue-admin      # create the first administrator interactively
php artisan library:student-account  # create/refresh one student login (password = date of birth)
php artisan library:expire-requests  # release abandoned pending scans (scheduled every minute)
php artisan library:overdue-summary  # write today's overdue snapshot (scheduled daily at 07:00)
npm run build                        # compile Tailwind and panel assets
```

## Roles

| Role | Can do |
| --- | --- |
| Administrator | Everything: master data, circulation, reports, staff, settings, logs |
| Librarian | Master data (except delete), circulation, returns, reports, activity log |
| Student | Student area `/siswa` only: own loans, own history, own profile card, book catalogue |

## License

MIT.
