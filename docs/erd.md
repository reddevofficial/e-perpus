# Entity Relationship Diagram

E-Perpus owns every table below except the `absensi` block. The attendance database is external,
read-only and never joined in normal queries; student identity is copied into circulation rows as
snapshots.

```mermaid
erDiagram
    USERS ||--o{ LOANS : "staff_id"
    USERS ||--o{ BOOK_RETURNS : "processed_by"
    USERS ||--o{ BORROWING_REQUESTS : "processed_by"
    USERS ||--o{ SCANNER_DEVICES : "created_by"
    USERS ||--o{ ACTIVITY_LOGS : "user_id"

    CATEGORIES ||--o{ BOOKS : has
    AUTHORS ||--o{ BOOKS : writes
    PUBLISHERS ||--o{ BOOKS : publishes

    BOOKS ||--o{ BOOK_COPIES : "physical copies"
    BOOKS ||--o{ LOAN_ITEMS : "through copies"

    SCANNER_DEVICES ||--o{ BORROWING_REQUESTS : scans
    BORROWING_REQUESTS |o--o{ VISITS : "reason of"
    USERS ||--o{ VISITS : records

    BORROWING_REQUESTS ||--o| LOANS : becomes
    LOANS ||--o{ LOAN_ITEMS : contains
    BOOK_COPIES ||--o{ LOAN_ITEMS : lent
    LOANS ||--o{ BOOK_RETURNS : "return events"
    BOOK_RETURNS ||--o{ LOAN_ITEMS : closes

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        boolean is_active
        timestamp last_login_at
        timestamps
    }

    CATEGORIES {
        bigint id PK
        string name UK
        string slug UK
        text description
        timestamps
    }

    AUTHORS {
        bigint id PK
        string name
        string nationality
        text biography
        timestamps
    }

    PUBLISHERS {
        bigint id PK
        string name UK
        string city
        string phone
        string email
        timestamps
    }

    BOOKS {
        bigint id PK
        bigint category_id FK
        bigint author_id FK
        bigint publisher_id FK
        string title
        string isbn UK
        year publication_year
        string language
        text synopsis
        timestamps
        timestamp deleted_at
    }

    BOOK_COPIES {
        bigint id PK
        bigint book_id FK
        string inventory_number UK
        enum condition
        enum status
        string location
        date acquired_at
        text notes
        timestamps
    }

    SCANNER_DEVICES {
        bigint id PK
        string code UK
        string name
        string pairing_code_hash
        string location
        boolean is_active
        timestamp last_seen_at
        bigint created_by FK
        timestamps
    }

    BORROWING_REQUESTS {
        bigint id PK
        string request_number UK
        uuid student_uuid
        string student_name_snapshot
        string student_number_snapshot
        string student_class_snapshot
        enum status
        uuid pending_key "unique when pending, null otherwise"
        timestamp requested_at
        bigint processed_by FK
        timestamp processed_at
        text rejection_reason
        bigint scanner_device_id FK   -- legacy, NULL for scan-station requests
        timestamps
    }

    VISITS {
        bigint id PK
        uuid student_uuid "unique together with visit_date"
        string student_name_snapshot
        string student_number_snapshot
        string student_class_snapshot
        date visit_date
        timestamp visited_at
        bigint borrowing_request_id FK
        bigint recorded_by FK
        timestamps
    }

    LOANS {
        bigint id PK
        string loan_number UK
        bigint borrowing_request_id FK
        uuid student_uuid
        string student_name_snapshot
        string student_number_snapshot
        string student_class_snapshot
        bigint staff_id FK
        timestamp borrowed_at
        date due_date
        timestamp returned_at
        enum status
        text notes
        timestamps
    }

    LOAN_ITEMS {
        bigint id PK
        bigint loan_id FK
        bigint book_copy_id FK
        bigint book_return_id FK
        timestamp returned_at
        enum return_condition
        bigint open_copy_id "generated, unique while open"
    }

    BOOK_RETURNS {
        bigint id PK
        bigint loan_id FK
        bigint processed_by FK
        timestamp returned_at
        text notes
        timestamps
    }

    SETTINGS {
        bigint id PK
        string key UK
        text value
        string type
        string group
        timestamps
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        text description
        string subject_type
        bigint subject_id
        json properties
        string ip_address
        timestamps
    }

    STUDENTS {
        uuid uuid PK
        string nisn
        string name
        bigint class_id FK
        boolean is_active
    }

    CLASSES {
        bigint id PK
        string name
    }

    CLASSES ||--o{ STUDENTS : has
```

`STUDENTS` and `CLASSES` are illustrative only: real table and column names come from
`config/absensi.php`, and the application resolves the configured names dynamically.

## Table notes

### `loan_items.open_copy_id`

A MySQL/MariaDB generated `STORED` column:

```sql
open_copy_id BIGINT GENERATED ALWAYS AS (IF(returned_at IS NULL, book_copy_id, NULL)) STORED
UNIQUE KEY loan_items_open_copy_unique (open_copy_id)
```

Because MySQL treats `NULL` values as distinct in a unique index, a copy may appear on any number
of completed loans but only once while it is still out. This is the last line of defence against
double lending, after the service-level row locks.

### Snapshots versus references

Circulation rows keep `student_uuid` for traceability but never rely on the attendance database
for display. `student_name_snapshot`, `student_number_snapshot` and `student_class_snapshot` are
written when the request is created and copied to the loan, so historical records stay correct
when a student is renamed, moves class, or graduates.

### Why `pending_key`

A partial unique index is not portable, so `pending_key` stores the student UUID while a request
is `pending`, and `NULL` once processed. The database therefore rejects concurrent duplicate
requests, while completed requests do not block future visits.

### Activity log

`activity_logs` is append-only. Records include `loan.created`, `loan.partially_returned`,
`loan.completed`, `borrowing_request.created`, `borrowing_request.rejected`, plus master-data and
configuration changes. `subject_type`/`subject_id` is a polymorphic pointer; `properties` keeps
detail such as inventory numbers and due dates.
