# User Guide

## Signing in

Open `/admin` and use the staff email and password. Accounts are created by an administrator in
**System → Staff accounts**. The panel is unavailable to inactive accounts and to accounts without
the administrator or librarian role.

| Role | Typical user |
| --- | --- |
| Administrator | Head librarian, IT coordinator |
| Librarian | Circulation desk staff |

Students never log in.

## Daily workflow at the desk

### 1. Student scans the card

On the tablet, open `/scanner` (pair the tablet once, see below). The student holds the QR card in
front of the rear camera. The scanner:

- validates the UUID against the attendance database,
- checks that the student may borrow,
- creates a **pending request**, and
- shows the student name, class and request number.

A scan does not reserve a copy and does not create a loan. If the student walks away, staff simply
reject the pending request; no stock is affected.

If the camera is unavailable, tap **Enter UUID manually** and type the UUID printed on the card.

### 2. Process the request

1. Open **Circulation → Borrowing requests** (a badge shows how many are pending).
2. Open the request and press **Process**.
3. Search the book by ISBN, title, author or inventory number.
4. Select one or more available physical copies (inventory numbers).
5. Confirm the borrowing date and due date (defaults come from Settings).
6. Save.

The loan is created, copies move to `borrowed`, and the request disappears from the pending list.
If the student has reached the limit, has overdue books, or a copy was taken in the meantime, the
process is refused with an explanation and nothing is changed.

### 3. Return books

1. Open **Circulation → Loans**, find the loan (search by student, loan number or scan the
   inventory number).
2. Press **Return**.
3. Tick the copies being returned and set each copy's condition.
4. Save.

Partial returns are supported. The loan stays active until every item is back. A damaged copy goes
to `maintenance` instead of `available`, so it cannot be lent again until repaired.

### 4. Overdue books

Loans whose due date has passed are highlighted and listed under the **Overdue** filter. Students
with overdue items are blocked at the scanner until they return them (configurable in Settings).

## Scanner tablet setup

1. **System → Scanner devices → New**.
2. Enter a code (for example `TAB-DESK1`), a name and location.
3. Save; a one-time 6-digit PIN is displayed. It is hashed immediately and cannot be shown again.
4. On the tablet open `https://<host>/scanner`, enter the code and PIN, then **Pair**.
5. Tap **Start camera** and allow camera access. Use fullscreen for kiosk mode.

Security notes:

- Each tablet holds its own session; **Unpair** clears it.
- Deactivating a device in the admin panel blocks it on the next scan.
- Pairing and scanning are rate limited.
- The same card read twice within a few seconds is ignored, and a second pending request for the
  same student is refused.

Scanner status messages:

| Status | Meaning |
| --- | --- |
| `success` | Request created; send the student to the desk |
| `duplicate` | Card just scanned, or a pending request already exists |
| `invalid` | UUID not found in the attendance database |
| `inactive` | Student is marked inactive |
| `blocked` | Overdue books or borrowing limit reached |
| `unavailable` | Attendance database cannot be reached; do not lend manually |
| `error` | Unexpected error; try again or check logs |

The original card is never trusted for anything except the UUID; the attendance record is the
source of truth for name and class.

## Master data

**Master Data** contains categories, authors, publishers, books and book copies.

Recommended order for new stock:

1. Create or select category, author and publisher.
2. Create the book (title, ISBN, year, synopsis).
3. Add one **book copy** per physical item with a unique inventory number and barcode.
4. Optionally print the barcode and attach it to the copy.

Deleting a book soft-deletes it; copies and loan history remain for reporting. Inventory numbers
are unique across the library.

## Reports

| Report | Use |
| --- | --- |
| Most borrowed books | Collection development, popular titles |
| Book inventory | Stock take, condition, status |
| Borrowing report | Transactions in a date range, status and counts |
| Student history | One student's borrowing record, searchable by name/number/class |

Every report exports CSV (UTF-8 with BOM, ready for Excel) using the same filters as the screen.

## Settings

**System → Settings** controls:

- Library name, school, tagline.
- Maximum copies per student, loan duration, pending request limit.
- Overdue blocking, multiple copies of one title.
- Scanner auto-reset and duplicate window.

Changes apply immediately to new scans and requests. Existing loans keep the dates they were
created with.

## Activity log

**System → Activity log** records circulation and configuration events with actor, time, subject
and details. Use it to trace who processed a request, rejected one, or changed settings.
