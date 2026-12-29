# SmartApply – PHP Online Student Registration Portal

PHP (`8.3+`) + PDO (`SQLite`, `MySQL`, & `PostgreSQL`) conversion of **SmartApply – Online Student Registration Portal** for the **BCSL504 Web Technology Lab** assignment. The original Python Flask + SQLite application in the parent folder remains untouched as a backup.

---

## Features Preserved & Enhanced

- **HTML5, CSS3, JavaScript, jQuery 3.7.1, PHP & PDO SQL**: Identical white & royal-blue responsive UI matching the reference design.
- **Public Portal (`index.php` & `contact.php`)**: Hero overview, admission workflow, live course catalog filterable by category with jQuery, direct **Apply for This Course** pre-fill links, and AJAX contact helpdesk form.
- **Student Registration (`register.php`)**: 4-section online application form with jQuery client-side validation + password strength meter + PHP server-side validation, duplicate email protection, sequential Application ID generation (`SA-YYYY-XXXX`), `password_hash(..., PASSWORD_BCRYPT)`, and CSRF token verification (`hash_equals`).
- **Immediate Submitted Details & Print Support (`dashboard.php`)**: Immediately after registration succeeds, the applicant is signed in and redirected to `dashboard.php?submitted=1` displaying the full **Submitted Application Summary**, generated Application ID, 3-step live tracker, and a working **Print Application** button backed by `@media print` CSS rules.
- **Student & Admin Dashboards (`login.php`, `dashboard.php`, `admin/*`)**: Separate student and administrator sessions, KPI counters, parameterized search + course/status filters, live jQuery table filtering, Admissions Officer remarks, modal status updates, deletion confirmation, and printable individual student records.

---

## Local Execution (PHP Built-In Server — Zero Database Setup)

1. Open PowerShell inside `SmartApplyPortal\php`:
   ```powershell
   cd C:\Users\mr\Chetan-Web-Technology\SmartApplyPortal\php
   ```
2. Start PHP's built-in development server with the included router:
   ```powershell
   php -S 127.0.0.1:8080 router.php
   ```
   On the first request, `includes/db.php` automatically initializes all schema tables (`admins`, `courses`, `students`, `contact_messages`, `app_settings`) and loads the 6 academic programs once. No default admin or student passwords are created automatically.
3. Complete initial administrator setup once at `http://127.0.0.1:8080/setup.php` (or set `ADMIN_EMAIL` and `ADMIN_PASSWORD` environment variables before starting).
4. Open in your browser:
   - **Home Portal:** `http://127.0.0.1:8080/`
   - **One-Time Admin Setup:** `http://127.0.0.1:8080/setup.php` (permanently locks once completed)
   - **Registration Form:** `http://127.0.0.1:8080/register.php`
   - **Student Login:** `http://127.0.0.1:8080/login.php`
   - **Admin Login:** `http://127.0.0.1:8080/admin/login.php`

### XAMPP / Apache Subfolder Execution
Copy or symlink this `php/` folder into `C:\xampp\htdocs\smartapply` and browse to `http://localhost/smartapply/`. `includes/config.php` detects the subfolder path automatically, and `.htaccess` supports both `.php` filenames and clean URLs (`/setup`, `/register`, `/admin/student/4`).

---

## Secure Initial Setup (No Default Passwords)

No hardcoded administrator or student accounts are seeded by default. Student accounts are created exclusively when applicants register via `/register.php`.

### Option A: Environment Variables (Recommended for Render / Docker)
Configure these environment variables in your platform dashboard (never commit real passwords to `.env` or Git):
- `ADMIN_USERNAME` (optional, defaults to `admin`)
- `ADMIN_EMAIL` (required for automatic bootstrap)
- `ADMIN_PASSWORD` (required, minimum 10 characters including letters and numbers; hashed via `password_hash(..., PASSWORD_BCRYPT)`)
- `ADMIN_FULL_NAME` and `ADMIN_ROLE` (optional display metadata)

When the application initializes for the first time, the initial administrator is created once and recorded in `app_settings` (`initial_setup_completed = '1'`). Subsequent restarts never overwrite or recreate accounts.

### Option B: Interactive One-Time Web Setup (`/setup.php`)
If `ADMIN_EMAIL` / `ADMIN_PASSWORD` are not provided, open `/setup.php` (`/setup`) to create the initial administrator interactively in the browser:
- Set an optional `SETUP_TOKEN` environment variable beforehand to protect `/setup.php` until the first administrator is registered.
- Once completed, `/setup.php` permanently locks itself and returns HTTP `403` on any future visits or restarts.

---

## Cloud Hosting Guide

This `php/` folder is structured as a standalone deployable root for cloud platforms:

### Option 1: Docker / Render / Railway / Fly.io (Recommended)
1. Push the repository (or the `php/` directory) to GitHub.
2. Create a new **Web Service** on **Render** or **Railway**:
   - Set **Root Directory** to `php`
   - Select **Docker** environment (uses `php/Dockerfile` with PHP 8.3 Apache, `pdo_sqlite`, `pdo_mysql`, `pdo_pgsql`, `mod_rewrite`, and dynamic `$PORT` binding).
3. For persistent data across restarts/redeploys:
   - **With Render PostgreSQL (Recommended)**: Create a Render PostgreSQL database and link/set `DATABASE_URL` (`postgresql://...` or `postgres://...`) in your Web Service environment variables, along with `ADMIN_EMAIL` + `ADMIN_PASSWORD` (or `SETUP_TOKEN` for `/setup.php`). `includes/db.php` automatically creates all PostgreSQL tables (`database/schema_pgsql.sql`) on first request and runs one-time admin bootstrap if configured.
   - **With MySQL (e.g., Railway MySQL / Aiven)**: Set environment variables `DB_DRIVER=mysql`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (or `MYSQL_URL`).
   - **With SQLite on Render Persistent Disk**: Mount a disk at `/var/data` and set `SQLITE_PATH=/var/data/smartapply.sqlite`.

### Option 2: Shared PHP + MySQL Hosting (InfinityFree, cPanel, 000webhost, Hostinger)
1. Upload the contents of `php/` into your site's `htdocs/` or `public_html/` folder via File Manager or FTP.
2. Create a MySQL database & user in your hosting control panel.
3. Optional: import `database/schema_mysql.sql` via phpMyAdmin (or let `includes/db.php` initialize and seed automatically on first page load).
4. Copy `.env.example` to `.env` in the web root and fill in:
   ```ini
   DB_DRIVER=mysql
   DB_HOST=your-mysql-host
   DB_PORT=3306
   DB_NAME=your-database-name
   DB_USER=your-mysql-user
   DB_PASS=your-mysql-password
   ```
   `.htaccess` blocks direct HTTP downloads of `.env`, `includes/`, `database/`, `*.sqlite`, and `*.sql`.
