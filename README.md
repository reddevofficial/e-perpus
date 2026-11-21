# E-Perpus — School Library Management System

E-Perpus is a complete library circulation system for a school library. Students identify
themselves with the student card (QR containing the student UUID from the school attendance
system), the library tablet validates that UUID against the attendance database, and staff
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
- **Tablet scanner** (`/scanner`) with device pairing, camera scanning, manual UUID fallback,
  duplicate-read protection, throttling and audible feedback.
- **Master data**: categories, authors, publishers, books (soft deleted), physical copies with
  unique inventory numbers and barcodes.
- **Circulation**: pending borrowing requests, loans with multiple items, partial and full
  returns, damaged-copy handling, overdue tracking.
- **External attendance integration**: reads student identity from a separate, read-only
  `absensi` connection whose table and column names are fully configurable. Fails closed when
  the attendance database cannot be reached.
- **Reports**: most borrowed books, inventory, borrowing report, student history, CSV export.
- **System**: staff accounts and roles, scanner devices, runtime library settings, activity log.
- **Integrity**: all stock movement happens in `DB::transaction` with `lockForUpdate`, plus a
  database-level unique index that makes a second open loan for the same copy impossible.

## Stack

| Layer | Technology |
| --- | --- |
| Framework | Laravel 13.43 (PHP 8.3+) |
| Admin | Filament 5 + Livewire 4 |
| Public UI | Blade + Tailwind CSS 4 + Alpine.js |
| Scanner | html5-qrcode |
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
- Tablet scanner: <http://localhost:8000/scanner>

### Demo data

With `DEMO_ADMIN_PASSWORD` set, the demo seeder creates:

| What | Value |
| --- | --- |
| Administrator | `DEMO_ADMIN_EMAIL` (`admin@e-perpus.test`) |
| Librarian | `DEMO_LIBRARIAN_EMAIL` (`librarian@e-perpus.test`) |
| Password | `DEMO_ADMIN_PASSWORD` |
| Scanner code | `TAB-DEMO1` |
| Scanner PIN | `DEMO_SCANNER_PAIRING_CODE` (`246810`) |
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
| [docs/user-guide.md](docs/user-guide.md) | Daily use for librarians and scanner setup |
| [docs/testing.md](docs/testing.md) | Test coverage, database setup, running the suite |

## Common commands

```bash
php artisan test                     # full Pest suite
php artisan absensi:inspect          # list attendance tables/columns
php artisan absensi:demo             # create simulated attendance data (dev only)
php artisan migrate --seed           # schema + roles/settings (+ demo when configured)
php artisan library:issue-admin      # create the first administrator interactively
npm run build                        # compile Tailwind and scanner JS
```

## Roles

| Role | Can do |
| --- | --- |
| Administrator | Everything: master data, circulation, reports, staff, scanner devices, settings, logs |
| Librarian | Master data (except delete), circulation, returns, reports, activity log |
| Scanner device | No login. Authorized per device through `/scanner` pairing only |

There is intentionally no student login.

## License

MIT.
