# MedTrack

MedTrack is an Indonesian-language web application for medication schedule tracking and therapy history. It has Admin, Doctor, and Patient roles. It records patient-submitted confirmations and calculates adherence from schedules that have come due; it does not diagnose conditions or recommend treatment.

## Stack

- PHP 8.3 or newer with PDO MySQL and `mbstring`
- MySQL 8 or MariaDB 10.6 or newer
- HTML, CSS, JavaScript, and locally bundled Bootstrap 5.3.9
- PHP sessions for authentication; PDO prepared statements for database access
- No Composer packages are required

Bootstrap is pinned and served from `public/assets/vendor/bootstrap/`, so browser requests do not go to a CDN. Its MIT license is included beside the stylesheet.

## UI design

The PHP views use a warm teal-and-blue design system, clear text labels for schedule states, keyboard focus styles, and responsive navigation. Signed-in users see a desktop sidebar that becomes a collapsible menu on smaller screens. The Admin role page is read-only because Stage 3 defines three fixed roles; Admin assigns those roles while creating or editing accounts. Admin also manages the medication catalog, and Doctors select catalog entries when adding medicine to a therapy.

User and patient search, plus audit log search and date filters, run in the browser over the rows already loaded. The audit page currently loads the 150 most recent events and paginates those results.

## Requirements

Install or enable:

- PHP 8.3+ extensions: `pdo_mysql`, `mbstring`, `session`, and `openssl`
- MySQL 8+ or MariaDB 10.6+
- A web server with PHP support, or PHP's built-in development server

The source code and configuration are outside the web root. Configure the web server document root as this project's `public/` directory.

## Local setup

1. Copy `.env.example` to `.env` and set the local database connection values. `.env` is ignored by Git and is loaded by the application; do not commit it.

2. Import the canonical schema with a database administrator. It creates `medtrack`, all 13 application tables, and the three initial roles:

   ```bash
   mysql -u root -p < database/medtrack.sql
   ```

3. Create a dedicated database user using your MySQL/MariaDB administration tool. Use a strong private password in place of the placeholder and grant the application account only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `medtrack`.

   ```sql
   CREATE USER 'medtrack_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_PRIVATE_RANDOM_PASSWORD';
   GRANT SELECT, INSERT, UPDATE, DELETE ON medtrack.* TO 'medtrack_app'@'localhost';
   ```

4. Set `MEDTRACK_DB_HOST`, `MEDTRACK_DB_PORT`, `MEDTRACK_DB_NAME`, `MEDTRACK_DB_USER`, and `MEDTRACK_DB_PASSWORD` in `.env` to match the database user. Use the same private password created above. `MEDTRACK_DB_NAME` defaults to `medtrack`. Verify the connection and required schema before creating the first Admin:

   ```bash
   php scripts/check_database.php
   ```

   This CLI check executes `SELECT 1` and checks the 13 required tables; it does not modify the database.

5. Create the first Admin account. These prompts keep the password out of shell history:

   ```bash
   read -r -p "Initial Admin username: " MEDTRACK_INITIAL_ADMIN_USERNAME
   read -r -p "Initial Admin email: " MEDTRACK_INITIAL_ADMIN_EMAIL
   read -r -p "Initial Admin name: " MEDTRACK_INITIAL_ADMIN_NAME
   read -r -s -p "Initial Admin password (12+ characters): " MEDTRACK_INITIAL_ADMIN_PASSWORD
   printf '\n'
   export MEDTRACK_INITIAL_ADMIN_USERNAME MEDTRACK_INITIAL_ADMIN_EMAIL MEDTRACK_INITIAL_ADMIN_NAME MEDTRACK_INITIAL_ADMIN_PASSWORD
   php scripts/create_admin.php
   unset MEDTRACK_INITIAL_ADMIN_PASSWORD
   ```

   The setup script refuses to create a second initial Admin. Use the Admin dashboard for later accounts.

6. Start the local server from the project root:

   ```bash
   php -S 127.0.0.1:8000 -t public public/router.php
   ```

7. Open `http://127.0.0.1:8000`. Sign in as Admin, create Doctor and Patient accounts, add their access assignment under **Penugasan**, and add medicines under **Data master obat**. Doctors can then create therapies and schedules for assigned patients.

### Demo accounts and role walkthrough

To create demo accounts for the roles that do not yet have an account, run this command from the project root after configuring the database:

```bash
php scripts/seed_demo_data.php
```

The script keeps the existing Admin account and password, creates active `demo.dokter` and `demo.pasien` accounts, and prints each newly generated password once. It is safe to run again: existing demo accounts are reused without changing their passwords, and existing schedules or confirmations are not overwritten. Store the printed passwords privately; the demo accounts use the clearly labeled `@medtrack.test` email domain.

The seeded records are artificial examples, not medical instructions or real consumption records. They provide a complete walkthrough:

- **Admin:** sign in with the existing Admin account; review the demo accounts and their active status under **Pengguna** (you can briefly deactivate and reactivate a demo account to try status management), the Doctor–Patient link under **Penugasan**, the labeled catalog item under **Data master obat**, and seed actions under **Audit log**.
- **Dokter:** sign in as `demo.dokter`; open the assigned demo Patient, review the adherence summary, and inspect the clearly labeled demo therapy, medicine, and schedule.
- **Pasien:** sign in as `demo.pasien`; review the schedule and sample history. At seeding time, today's schedules are left unconfirmed; choose a due, pending row under **Jadwal obat** to try the confirmation workflow. Any confirmation saved is a demo record and cannot be edited.

The demo medication and therapy are explicitly labeled as simulations. Do not use them to guide real medication use. MedTrack does not replace consultation with a healthcare professional.

### Upgrade from the earlier project schema

For a database created with migrations `001` and `002`, back it up first and test the upgrade on a copy. Migration `003_stage3_schema.sql` expects both earlier migrations to be present. To move an old `medtrack_db` database into the Stage 3 database name, export its tables, import them into `medtrack`, then run:

```bash
mysqldump -u root -p medtrack_db > storage/backups/medtrack-before-stage3.sql
mysql -u root -p -e "CREATE DATABASE medtrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p medtrack < storage/backups/medtrack-before-stage3.sql
mysql -u root -p medtrack < database/migrations/003_stage3_schema.sql
```

The migration copies profile names to `users.name`, then removes redundant profile name columns, renames the role and date/note fields, and drops the transient `login_attempts` table and legacy `medication_logs.created_at` column. Login throttling now uses a private file under `storage/rate-limits/`. Keep the backup until the upgraded app has been checked.

### Upgrade an existing Stage 3 database

For an existing Stage 3 database, first create a private backup with `php scripts/backup_database.php`. Then run the migration runner to add session revocation, password reset tokens, and reminder delivery tracking. The migration account needs temporary `CREATE` and `ALTER` privileges; do not grant those privileges to the normal web application account. The migration credentials can be entered for one command without storing them in `.env`:

```bash
read -r -p "Migration database username: " MEDTRACK_MIGRATION_DB_USER
read -r -s -p "Migration database password: " MEDTRACK_MIGRATION_DB_PASSWORD
printf '\n'
export MEDTRACK_MIGRATION_DB_USER MEDTRACK_MIGRATION_DB_PASSWORD
php scripts/migrate.php
unset MEDTRACK_MIGRATION_DB_USER MEDTRACK_MIGRATION_DB_PASSWORD
```

The runner records migration checksums in `schema_migrations`. It recognizes the canonical schema as a baseline and skips migrations already represented in that schema. Take a backup first because MySQL DDL statements cannot be rolled back as one transaction.

## Configuration

Available environment values are listed in `.env.example`. The application defaults to `Asia/Jakarta`. Set `MEDTRACK_FORCE_SECURE_COOKIES=true` when HTTPS terminates at a reverse proxy and PHP cannot detect HTTPS directly. Database and SMTP credentials must stay outside `public/` and source control.

The Stage 3 baseline creates the fixed role keys `admin`, `doctor`, and `patient`. Role changes are restricted to these values. The Admin manages accounts, medication catalog entries, and access assignments but does not see or edit therapy data. The canonical schema is `database/medtrack.sql`; `database/migrations/001_initial_schema.sql` and `002_erd_attributes.sql` remain as the upgrade starting point for older installs. Stage 3 does not define an active flag for catalog medicines, so the UI preserves entries and does not delete them from history.

Medication frequency and usage dates belong to `therapy_medications`; each schedule batch stores individual dated events. Frequency stores a pattern and times, for example `weekly:1,3,5@08:00,20:00` (Monday, Wednesday, Friday); if schedule batches use different patterns or times it becomes `custom`. `schedule_date` and `schedule_time` store local values in the configured application timezone (default `Asia/Jakarta`), not UTC timestamps. Login throttling data is stored outside the database in a private file under `storage/rate-limits/`; the database also contains password reset and reminder delivery tables.

Design decisions: schedules store individual events rather than recurrence rules; removing a doctor-patient assignment deletes the current access relation and keeps the action in the append-only audit log; therapy medication entries are retained as history, so a regimen change should be recorded in a new therapy instead of rewriting old schedule and confirmation records. Therapy date changes are rejected if they would place an existing medicine period or schedule outside the therapy range. Re-generating an overlapping schedule range does not duplicate existing date/time events. A schedule without a log is still pending, while adherence counts it only after it is due. Account removal is handled by setting the account inactive so related history remains intact.

## Security controls

- Passwords are stored with PHP `password_hash()` and checked with `password_verify()`.
- Session IDs rotate after login; idle sessions expire after 30 minutes. Cookies are HttpOnly and SameSite, and Secure when served over HTTPS.
- Every POST route checks a CSRF token. GET routes do not change application data.
- Password recovery uses a single-use, expiring token stored as a hash. Configure the SMTP values in `.env` before enabling account recovery for real users.
- Optional schedule reminders are delivered by the CLI job; they contain a link to the app and do not include medication names or doses.
- Health status is available at `/health` and returns only `ok` or `unavailable`; it does not reveal database details.
- Doctor adherence and Admin audit reports can be downloaded as CSV. CSV cells beginning with spreadsheet formulas are neutralized. The browser print action can also save visible reports as PDF.
- Role checks and doctor/patient ownership checks run on the server for every protected request.
- Login failures are rate limited. Login messages do not identify whether a username exists.
- PDO runs with native prepared statements. User-controlled values are validated and HTML output is escaped.
- Errors shown to users are generic. Technical errors are written to `storage/logs/`, which is outside the web root. Login rate-limit data is kept in `storage/rate-limits/`; ensure both private storage directories are not web-accessible. Audit logs omit passwords and session tokens.
- Use simulated records only for development and demonstrations. For deployment, use HTTPS, disable PHP `display_errors`, use private environment variables and least-privilege database credentials, restrict file permissions, and test the backup/restore process.

## Testing and security review

Run the built-in checks:

```bash
php tests/run.php
find app config public scripts tests -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php scripts/check_database.php
```

`tests/security-checklist.md` maps the PRD's ST-01 through ST-10 checks and the Stage 6–11 authentication, RBAC, account, assignment, therapy, schedule, medication catalog, patient confirmation, adherence, audit, frontend, and security scenarios to manual steps. See `tests/security-report.md` for the Stage 11 scope and results. The runner loads focused suites from `tests/unit/` for validation, security, request/response handling, rate limiting, routing, schedule generation, and adherence calculations. End-to-end checks require `pdo_mysql`, an isolated MySQL/MariaDB database, and separate simulated role accounts.

## Backups

Keep backups outside `public/`. The backup script reads the configured DB credentials, writes a timestamped SQL backup with private permissions, and removes temporary credential files after completion:

```bash
php scripts/backup_database.php
```

To automate local backups, schedule the command with cron after configuring `.env`, and add an operator-managed retention and off-site encryption policy. Test restoration into a separate database before relying on a backup.

## Container deployment

For a local container run, copy `.env.example` to `.env`, set `MEDTRACK_DB_USER`, `MEDTRACK_DB_PASSWORD`, and `MEDTRACK_DB_ROOT_PASSWORD`, and set `MEDTRACK_APP_URL=http://127.0.0.1:8080`. The Compose database initializer creates the application account with CRUD-only permissions; use a 64-character hex value for `MEDTRACK_DB_PASSWORD` (for example, generate one with `openssl rand -hex 32`). Then start the PHP-FPM, Nginx, and MySQL services:

```bash
docker compose up --build -d
```

Open `http://127.0.0.1:8080`. Compose creates a persistent database and storage volume. The bundled Nginx service serves HTTP only; terminate HTTPS at a configured reverse proxy before making the app available outside a trusted development network. The MySQL initialization script runs only when its data volume is empty.

For Docker backups, run the MySQL-native client inside the database container and redirect the SQL stream to a private file on the host. This avoids client authentication plugin mismatches:

```bash
install -d -m 700 storage/backups
umask 077
backup_file="storage/backups/medtrack-$(date +%Y%m%d-%H%M%S).sql"
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_APP_PASSWORD" mysqldump --single-transaction --skip-lock-tables --no-tablespaces --default-character-set=utf8mb4 -h 127.0.0.1 -u "$MYSQL_APP_USER" medtrack' > "$backup_file"
test -s "$backup_file"
chmod 600 "$backup_file"
```

The PHP backup script is intended for host installations with a compatible MySQL or MariaDB dump client.

## Release package

Create a zip archive without `.git`, `.env`, backup files, logs, rate-limit files, or generated release archives:

```bash
python3 scripts/package_release.py
```

The generated file is written to `dist/`, which Git ignores. The archive includes `.env.example`; create a separate private `.env` on the target server.

## Deployment and documentation

- [Deployment guide](docs/DEPLOYMENT.md): verified local environment, production configuration, web server setup, file permissions, backup/restore, release rollback, and smoke tests.
- [Technical documentation](docs/TECHNICAL.md): architecture, routes, schema relationships, role permissions, and security controls.
- [User guide](docs/USER_GUIDE.md): instructions for Admin, Doctor, and Patient.
- [Stage 11 security report](tests/security-report.md): tested scope and open test coverage.

## Main project structure

```text
app/                Controllers, middleware, repositories, services, views, and core utilities
config/             Application and database configuration
database/            Stage 3 schema and earlier upgrade migrations
deploy/             Nginx and least-privilege MySQL initialization for containers
docs/                Deployment, technical, and user documentation
public/             Web root, local assets, and front controller
routes/             HTTP route definitions
scripts/            Migration, database check/backup, release packaging, Admin setup, demo data, and reminders
storage/            Private logs and backup location
tests/              Focused unit suites, aggregator, and security checklists
```
