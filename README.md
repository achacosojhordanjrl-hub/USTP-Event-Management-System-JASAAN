# USTP Jasaan Event Manager System – PHP version

A PHP/MySQL port of the Java Swing app (`eventmanagement2A`). It uses the **same database**
(`eventmanagement2`), the same table and column names, the same password-hash format, and the same
QR payload (`USTP-JASAAN|REG|<registration id>`), so the Java app and this site can run side by side.

## Requirements
- PHP 7.4 or newer (8.x recommended) with `pdo_mysql`, `fileinfo`/`gd` (image checks), `mbstring`, and `zip` (only for XLSX export)
- MySQL 8.x (or MariaDB 10.4+)
- Internet access in the browser for two small libraries loaded from a CDN:
  `qrcodejs` (student QR codes) and `html5-qrcode` (manager camera scanning).
  Everything else works offline.

## Setup
1. Make sure the `eventmanagement2` database exists. If it already does (from the Java app), skip to step 2.
   Otherwise import `database/eventmanagement2.sql` in MySQL Workbench / phpMyAdmin.
2. Copy this folder into your web root (e.g. XAMPP `htdocs/ems_php`) – or run PHP's built-in server:
   ```
   cd ems_php
   php -S localhost:8000
   ```
3. Database connection – defaults match the Java app (`localhost:3306`, db `eventmanagement2`, user `root`, blank password).
   To change them either set environment variables `EMS_DB_HOST`, `EMS_DB_PORT`, `EMS_DB_NAME`, `EMS_DB_USER`,
   `EMS_DB_PASSWORD`, or create `includes/config.local.php`:
   ```php
   <?php return ['db_user' => 'root', 'db_pass' => 'secret'];
   ```
4. Open `http://localhost:8000/` (or `http://localhost/ems_php/`).

On first use the app adds any missing columns (e.g. `Events.event_end_datetime`) exactly like the Java `DB.ensureCompatibility`.

## Default accounts (from eventmanagement2.sql)
| Role | Login | Password |
|---|---|---|
| Admin | admin@ustp.edu.ph | admin123 |
| School Admin | schooladmin@ustp.edu.ph | school123 |

Plain-text bootstrap passwords are upgraded to salted PBKDF2 on first login. Event managers are created by the Admin;
students register themselves (School ID = login).

## What is included
- **Student** – dashboard, browse approved events for your program, register, QR code per registration, anonymous reports (with manager replies), profile + photo + password change
- **Event Manager** – post events (image, date/time range, audience locked to own program for program departments), see own events/status, QR attendance scanner (camera or manual entry), attendance table, export XLSX / PDF / CSV, anonymous reports + replies
- **School Admin** – approve / disapprove events (reason required to disapprove), auto-refreshing list
- **Admin** – registered students (filter by program/year/section/search, enable/disable, reset password to School ID), approved events with registration counts, create/enable/disable manager accounts and change their password

## Small differences from the Java app
- Birthdate, dates and times use the browser's date/time pickers instead of typed `MM/DD/YYYY` and `h:mm AM/PM` (stored identically in the database).
- Registration requires a password of at least 6 characters; changing a password in the student profile asks for the current password.
- Attendance exports list Present students only (as in the Java exporter); you can filter by event first.

## Security notes
- All queries are prepared statements; output is HTML-escaped; every POST has a CSRF token; sessions are regenerated on login.
- `includes/` and `database/` carry an `.htaccess` that denies web access (Apache). On nginx, block those folders in your server config.
- Serve over HTTPS in production (browsers also require HTTPS, or `localhost`, for camera access).
- Change the default admin passwords after first login.

## Not tested
This port was written without access to PHP or MySQL, so it has been reviewed but not run.
Please test login, registration, posting/approving an event, registering, QR scan and the exports on your machine.
