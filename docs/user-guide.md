# User Guide

## Signing in

Open `/admin` and use the staff email and password. Accounts are created by an administrator in
**System → Staff accounts**. The panel is unavailable to inactive accounts and to accounts without
the administrator or librarian role.

| Role | Typical user |
| --- | --- |
| Administrator | Head librarian, IT coordinator |
| Librarian | Circulation desk staff |

Students do not log in to the admin panel. They use the separate student area at `/siswa`
(see **Student area** below).

## Student area (`/siswa`)

Students log in at `/siswa/login` with their **NIPD** (Nomor Induk Peserta Didik, read from the
attendance database and shown in **Master Data → Students**) and their **date of birth as password**
(`ddmmyyyy`, e.g. `17012009`). Email addresses are no longer accepted as a username. Staff accounts
and inactive accounts are rejected there. The student area can only change the student's own
bookmarks and reading progress — every other figure is read-only. The pages are
Livewire components (Tailwind + Alpine.js), so JavaScript must be enabled in the student's browser.

| Page | Contents |
| --- | --- |
| Dashboard (`/siswa`) | Greeting, four derived statistics (books finished, currently reading, bookmarks, 30-day activity), a featured hero of the most borrowed title, “Lanjutkan membaca” with progress bars, recommended books and a ranked “Buku populer” list |
| Buku saya | Active loans, borrowed date and due date, `Terlambat N hari` badge, titles with covers, `x / limit` counter |
| Riwayat baca | Returned items (paginated) with return condition and total loan count |
| Bookmark | Books the student saved by pressing the bookmark icon on any card; the empty state explains how to add one |
| Progres baca | Every book the student started, with percentage, last-read date and a shortcut to continue; progress is entered on the book page |
| Notifikasi | Reminders derived from real loans: overdue items and items due within three days (no notifications table, so nothing is marked read) |
| Profil & pengaturan | Identity from the attendance database (name, NISN, NIPD, class, date of birth), the student photo from the attendance website, loan counters, and account guidance |
| Jelajah buku | Book grid with covers, live search on title/author/ISBN, availability per title, bookmark button, and a detail page with description, availability and a reading-progress slider |

Student passwords are derived from the official date of birth and are never displayed by E-Perpus.
If a card is lost or a password must change, the librarian runs
`php artisan library:student-account <uuid> --password=…`.

## Daily workflow at the desk

### 1. Scan the student card

Open **Circulation → Borrowing requests** and leave it open — that is also where the request will
appear. The iWare barcode/QR scanner types the card identifier into the page; staff never type
anything and never click a text box. On every scan the page:

- validates the UUID against the attendance database,
- checks that the student may borrow,
- creates a **pending request**,
- adds the new pending request to the table straight away, and
- shows a short notification with the student name and request number.

A scan does not reserve a copy and does not create a loan. If the student walks away, staff can
press **Cancel** on the request (or simply wait): unprocessed requests expire automatically after
the configured lifetime (default 30 minutes) and the student may scan again. No stock is affected.

#### The request appears automatically

The new pending request shows up on **Circulation → Borrowing requests** without a manual reload:
the table refreshes every 5 seconds and the menu badge shows how many requests are waiting. Every
scan is also logged with the signed-in staff member, so the history is attributable.

#### If a scan does not create a request

Every rejected scan is logged with its reason. From the server:

```bash
php artisan library:check-card <uuid>        # verdict + reason, read-only
php artisan library:check-card <uuid> --json # same, for scripts
```

Notifications on the Borrowing requests page:

| Message | Cause | Fix |
| --- | --- | --- |
| *Not a student card* | The scanned code does not contain a UUID | Use the school QR card; check the scanner's QR symbology |
| *Card not recognized* | UUID not in the attendance database | Check the card and `library:check-card` output |
| *Student is not active* | `status != aktif` in the attendance database | Contact the attendance admin |
| *Already requested* | The student already has a pending request | Process or cancel the existing request |
| *Borrowing not allowed* | Overdue copies or the borrowing limit | Return the overdue books / finish the current loan |
| *Verification unavailable* | Attendance database unreachable | Check the `absensi` connection; do not lend manually |
| *Too many scans* | Scan throttle (default 20/min per staff member) | Wait a minute |
| *Scan failed* | Unexpected server error | Try again, then check `storage/logs/laravel.log` |

If the scanner itself cannot be used on the spot, staff can create the identical request from the
desk: **Circulation → Borrowing requests → New request from card**, paste the UUID, and continue
with *Process* as usual. It uses the same service, validation and duplicate protection.

### 2. Process the request

1. Open **Circulation → Borrowing requests** (a badge shows how many are pending).
2. Open the request and press **Process borrowing**.
3. Type the **ISBN** or title in the book field (searching ISBN, title, author or nomor induk buku).
4. Select one or more available physical copies (nomor induk buku) for that title.
5. Confirm the borrowing date and due date (defaults come from Settings).
6. Press **Create loan**.

The loan is created, copies move to `borrowed`, and the request disappears from the pending list.
If the student has reached the limit, has overdue books, or a copy was taken in the meantime, the
process is refused with an explanation and nothing is changed.

### 3. Return books

1. Open **Circulation → Loans** and either scan the book's **nomor induk buku** (or barcode) with the
   desk scanner — the *Record return* dialog opens for the loan that holds it — or search by student
   or loan number.
2. Press **Return**.
3. Tick the copies being returned and set each copy's condition.
4. Save.

Partial returns are supported. The loan stays active until every item is back. A damaged copy goes
to `maintenance` instead of `available`, so it cannot be lent again until repaired.

### 4. Overdue books

Loans whose due date has passed are highlighted and listed under the **Overdue** filter. Students
with overdue items are blocked when scanning until they return them (configurable in Settings).

## Barcode / QR scanner setup

Scanning happens on the **Borrowing requests** page, so it needs no pairing, no camera and no
HTTPS — a signed-in staff account is enough.

1. Sign in to `/admin` on the desk computer with a librarian or administrator account.
2. Open **Circulation → Borrowing requests** (an account without `borrowing_requests.process`
   cannot open it).
3. Leave that page open and focused. The listener exists only on this page, and keystrokes typed
   into a visible input, search box or dialog are ignored, so nobody is hijacked while working.
4. Configure the scanner (once, with the scanner's manual or vendor tool):

| Setting | Value |
| --- | --- |
| Interface mode | HID / keyboard wedge (not virtual COM port) |
| QR code symbology | Enabled |
| Suffix | Enter (Tab or no suffix also work; prefix/suffix characters such as `F1` or `%` should be off) |
| Keyboard layout | US / English (the UUID is plain hexadecimal) |
| Repeat / continuous mode | Off (single trigger per scan) |

5. Trigger a scan with a student card. The request appears in the table and a *Borrowing request
   created* notification is shown, within a second.

Notes:

- Scanning is throttled per staff member (Settings → **Maximum scans per minute**, default 20).
- A second pending request for the same student is refused with *Already requested*; the request
  must be processed or cancelled first.
- Nothing is written to the attendance database; the card is only trusted for the UUID, and name,
  number and class always come from the attendance record.
- The old public `/scanner` tablet page and the separate scan station page have been removed: the
  Borrowing requests page is the single place to scan. Camera and paste entry are available through
  **New request from card**.

## Master data

**Master Data** contains categories, authors, publishers, books, book copies and a read-only
**Students** directory.

### Students (read-only)

`Master Data → Students` lists the student roster straight from the ICT Project attendance
database. Nothing on this screen creates, edits or deletes a student: E-Perpus never copies the
roster into its own tables.

- Search by name, student number (NISN) or card UUID.
- Filter by class or attendance status; soft-deleted and inactive students stay visible here for
  administrative checking, but the scan station still refuses to borrow to an inactive card.
- Each row shows the **date of birth** read from the attendance database (`murid.tanggal_lahir`).
- **Detail** opens the identity block (name, student number, class, date of birth, attendance status, card UUID)
  plus E-Perpus borrowing figures: total loans, copies on loan, overdue copies, pending requests and
  the ten most recent loans.
- If the attendance database cannot be reached the list shows a clear message instead of stale data.

### Student accounts

Students may have an E-Perpus login. The **password is the student's date of birth**, written as
`ddmmyyyy` — a student born 17 January 2009 signs in with `17012009`. The date comes from the
attendance database and is never typed by staff.

- Username: the student's **NIPD**, copied from `murid.nipd` in the attendance database when the
  account is created or refreshed.
- The account keeps an internal email (`{NIPD}@student.e-perpus.local`) only because the users table
  requires one; no mail is sent to it and it cannot be used to sign in.
- Create or refresh one account:

```bash
php artisan library:student-account <uuid>             # password from date of birth
php artisan library:student-account <uuid> --password=  # explicit override
```

- Re-running the command refreshes the same account (one account per student) and resets the
  password to the current date of birth.
- Accounts are created **automatically**: the scheduler runs `php artisan library:sync-student-accounts`
  every hour at :15 for every active student missing an account, and a student who signs in for the
  first time gets their account created on the spot. The command below is only needed to refresh one
  known student (`--dry-run` previews, `--limit=20` caps a run).
- Students are prevented from entering the staff admin panel; the account exists for their own
  self-service area.
- Changing the password format: `STUDENT_PASSWORD_FORMAT` (`dmY` = `17012009`, the default).
- Student accounts have **no email address** (the column is empty); the NIPD is their only username.
  Staff accounts keep an email because the admin panel signs them in with it.

Recommended order for new stock:

1. Create or select category, author and publisher.
2. Create the book (title, ISBN, year, synopsis).
3. Add one **book copy** per physical item with a unique nomor induk buku and barcode.
4. Optionally print the barcode and attach it to the copy.

Deleting a book soft-deletes it; copies and loan history remain for reporting. Nomor induk buku
are unique across the library.

## Reports

| Report | Use |
| --- | --- |
| Most borrowed books | Collection development, popular titles |
| Book inventory | Stock take, condition, status |
| Borrowing report | Transactions in a date range, status and counts |
| Student history | One student's borrowing record, searchable by name/number/class |
| Overdue summary | Every copy past its due date with days late, per student |

Every report exports CSV (UTF-8 with BOM, ready for Excel) using the same filters as the screen.

### Daily overdue summary

**Reports → Overdue summary** lists every physical copy that is still out after its due date:
total late loans, total copies not returned, total students, plus student name, nomor induk buku,
title, borrowing date, due date and days late. The dashboard shows the same data in a compact
widget.

A loan is late only when the due date is **before today** in the library timezone (`Asia/Jakarta`
by default); a book due today is still on time. The report never changes loan status — a loan
stays `active` until the copy is actually returned.

`php artisan library:overdue-summary` runs daily at 07:00 (configurable in `routes/console.php`)
and writes `storage/app/private/overdue-summaries/YYYY-MM-DD.json` plus `latest.json`. Snapshots
are informational only: no email or chat notification is sent.

## Settings

**System → Settings** controls:

- Library name, school, tagline.
- Maximum copies per student, loan duration, pending request limit.
- Pending request lifetime (minutes) before an unprocessed scan expires automatically; `0` disables
expiry and requests then need manual cancellation.
- Overdue blocking, multiple copies of one title.
- Maximum card scans per minute at the scan station (throttle).

Changes apply immediately to new scans and requests. Existing loans keep the dates they were
created with.

## Interface language (Indonesian / English)

The panel and the student pages can be used in Indonesian or English.

- **Staff:** open the avatar menu at the top right and choose **Bahasa Indonesia** or **English**.
  The active language is marked. The choice is saved on your account, so it follows you to another
  browser.
- **Guests:** the same two links sit under the staff login form, and are remembered in the session.
- **Students:** `/siswa/profil` → **Akun** panel → *Bahasa tampilan*.

The language covers the panel's own copy as well: navigation, page and section titles, every field
label, table columns, helper texts, modal descriptions, empty states, enum badges (good/fair/damaged,
available/borrowed/…), Filament's buttons/filters/pagination/validation and all dates.

The default for new accounts is `LIBRARY_DEFAULT_LOCALE` (`id` unless changed in `.env`). Adding another
language means adding it to `config/library.php` → `locales` plus `lang/<code>/{panel,fields,enum}.php`
files.

## Activity log

**System → Activity log** records circulation and configuration events with actor, time, subject
and details. Use it to trace who processed a request, rejected one, or changed settings.
