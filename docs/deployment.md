# Deployment Guide

## Requirements

| Component | Minimum |
| --- | --- |
| PHP | 8.3 (8.4 tested) |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` or `imagick` |
| Database | MariaDB 10.6+ or MySQL 8.0+ |
| Node.js (build only) | 20+ |
| Web server | Nginx or Apache, HTTPS required for the scanner camera |

## 1. Server preparation

```bash
sudo apt install nginx mariadb-server php8.3-fpm php8.3-mysql php8.3-mbstring \
     php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-gd
```

Create the databases and a least-privilege user:

```sql
CREATE DATABASE e_perpus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'eperpus'@'localhost' IDENTIFIED BY 'strong-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
    ON e_perpus.* TO 'eperpus'@'localhost';

-- Read-only account for the attendance database (separate server or schema)
GRANT SELECT ON absensi.students TO 'eperpus'@'localhost';
GRANT SELECT ON absensi.classes  TO 'eperpus'@'localhost';
FLUSH PRIVILEGES;
```

## 2. Application

```bash
cd /var/www
git clone <repository> e-perpus
cd e-perpus

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate

# build assets locally or on CI, then upload public/build and public/images
npm ci && npm run build

php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=SettingsSeeder --force
php artisan library:issue-admin
```

Never run `DemoSeeder` in production: it refuses unless `DEMO_ADMIN_PASSWORD` is set and
`APP_ENV` is not `production`. `library:issue-admin` creates the first administrator securely.

Set ownership and permissions:

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

## 3. Environment variables

### Application

| Variable | Production value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://perpustakaan.sekolah.sch.id` |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `APP_LOCALE` | `id` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` (or `redis`) |
| `QUEUE_CONNECTION` | `sync` (no queued jobs required) |
| `LOG_CHANNEL` | `daily` |

### Library database

| Variable | Notes |
| --- | --- |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT` | database host |
| `DB_DATABASE` | `e_perpus` |
| `DB_USERNAME`, `DB_PASSWORD` | service account |

### Attendance database (read-only)

| Variable | Notes |
| --- | --- |
| `DB_ABSENSI_HOST`, `DB_ABSENSI_PORT` | attendance DB host |
| `DB_ABSENSI_DATABASE` | attendance schema |
| `DB_ABSENSI_USERNAME`, `DB_ABSENSI_PASSWORD` | **SELECT-only** user |
| `DB_ABSENSI_TIMEOUT` | seconds, default 3 |
| `DB_ABSENSI_SSL_CA` | optional CA path for TLS |
| `ABSENSI_STUDENT_TABLE` | e.g. `students` |
| `ABSENSI_COLUMN_UUID` | column holding the QR UUID |
| `ABSENSI_COLUMN_NAME` | student name column |
| `ABSENSI_COLUMN_NUMBER` | student number (NISN) column |
| `ABSENSI_COLUMN_CLASS` | class column, or blank when joined |
| `ABSENSI_COLUMN_ACTIVE` | active flag column, blank to disable |
| `ABSENSI_ACTIVE_VALUE` | value meaning active, e.g. `1` |
| `ABSENSI_CLASS_TABLE` | optional class table |
| `ABSENSI_CLASS_FOREIGN_KEY` | FK on the student table |
| `ABSENSI_CLASS_OWNER_KEY` | PK on the class table |
| `ABSENSI_CLASS_NAME_COLUMN` | class name column |
| `ABSENSI_CACHE_TTL` | identity cache seconds, default 30 |

Consult [attendance-integration.md](attendance-integration.md) and run
`php artisan absensi:inspect` against the real database before going live.

### Scanner and borrowing defaults

| Variable | Default |
| --- | --- |
| `LIBRARY_MAX_BOOKS_PER_STUDENT` | 3 |
| `LIBRARY_LOAN_DURATION_DAYS` | 7 |
| `LIBRARY_MAX_PENDING_REQUESTS` | 1 |
| `LIBRARY_BLOCK_WHEN_OVERDUE` | true |
| `LIBRARY_ALLOW_MULTIPLE_COPIES` | false |
| `LIBRARY_SCANNER_RESET_SECONDS` | 6 |
| `LIBRARY_SCANNER_DUPLICATE_SECONDS` | 10 |
| `LIBRARY_SCANNER_PAIRING_ATTEMPTS` | 5 |
| `LIBRARY_SCANNER_SCANS_PER_MINUTE` | 20 |

Runtime values are managed in **Admin → Settings** and stored in the `settings` table, with the
environment values acting as fallbacks.

## 4. Web server

Nginx example:

```nginx
server {
    listen 443 ssl http2;
    server_name perpustakaan.sekolah.sch.id;

    root /var/www/e-perpus/public;
    index index.php;

    client_max_body_size 20m;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

**HTTPS is required** for the tablet camera (`getUserMedia`). Without a secure context the scanner
falls back to manual UUID entry only.

## 5. Performance and maintenance

```bash
php artisan optimize            # config + route + view cache
php artisan filament:optimize
php artisan storage:link        # only if you add uploaded files
php artisan migrate --force     # after each release
php artisan optimize:clear      # before debugging
```

No queue worker or scheduler is required for core circulation. If you add notifications later,
run `php artisan queue:work` and add the standard scheduler cron entry:

```cron
* * * * * cd /var/www/e-perpus && php artisan schedule:run >> /dev/null 2>&1
```

## 6. Backups

```bash
mysqldump --single-transaction --routines e_perpus | gzip > /backup/e_perpus-$(date +%F).sql.gz
```

Keep at least 30 daily backups. Back up `storage/app` if you enable file uploads. The attendance
database is owned by the attendance team and should not be backed up by this application.

## 7. Upgrades

```bash
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
sudo systemctl reload php8.3-fpm
```

## 8. Smoke test after deploy

1. `GET /up` returns 200.
2. `/admin/login` loads over HTTPS; an administrator can sign in.
3. **Settings** saves and reloads.
4. **Scanner devices** creates a device and shows a one-time pairing PIN.
5. Tablet pairs at `/scanner`, rear camera opens, a real student card produces a pending request.
6. Staff processes that request; a copy's status becomes `borrowed`.
7. Return it; the copy is `available` again.
8. CSV export from a report downloads.

## 9. Troubleshooting

| Symptom | Check |
| --- | --- |
| Scanner shows `unavailable` | `DB_ABSENSI_*`, network/firewall, `php artisan absensi:inspect` |
| Camera does not start | HTTPS, browser camera permission, `navigator.mediaDevices` support |
| Pairing PIN rejected | device active, PIN regenerated, watch for throttle (wait 60 s) |
| "No available copies" | copy statuses in **Book copies**, book filters on the request form |
| 403 in admin | role/permission, `is_active` flag |
| 419 on scan | tablet session expired; pair the device again |
