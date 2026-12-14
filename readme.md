# Tinishu Metti School Management System

[![License: AGPL v3 or later](https://img.shields.io/badge/license-AGPL--3.0--or--later-blue.svg)](LICENSE)

Customized school management system maintained by **wubante**.

- Website: <https://github.com/wuba21/student-management-system>
- Repository: <https://github.com/wuba21/student-management-system>
- Support: <mailto:wubante92@gmail.com>

Built with Laravel 6. Preserve existing copyright notices and license terms
when redistributing this repository.

## Architecture

- **Backend:** Laravel 6 application using PHP 7.2–7.x and Composer.
- **Persistence:** Eloquent ORM with MySQL or MariaDB.
- **Web UI:** Laravel Blade templates for the administration portal and school
  website.
- **Frontend assets:** JavaScript and CSS compiled with Laravel Mix and npm.
- **Routing:** Laravel web, website, API, and console routes.
- **Application structure:** Controllers, middleware, models, view composers,
  migrations, and seeders under the standard Laravel directories.

## Features

- Academic years, classes, sections, and subjects.
- Student admission, profiles, and attendance.
- Teacher and employee profiles, attendance, and leave management.
- Exams, grading rules, marks, and results.
- User roles and permissions.
- School website content, events, galleries, and contact settings.
- Reports and printable school documents.

## Ethiopian secondary grades

The application supports configuring classes, streams, subjects, sections,
enrollment, exams, and marks. Installations do not automatically create any
school-specific curriculum or academic records. Configure these only after
the school has authorized and verified its structure and applicable rules.

The class form accepts a configurable stream/group label. Its registration code
must be unique, and neither code may be a prefix of another because codes are
included in student registration numbers.

`EthiopianEducationStructureSeeder` remains available for an explicitly
authorized setup. It adds fixed Grade 9–12 class records and registration codes;
review those values before running
`php artisan db:seed --class=EthiopianEducationStructureSeeder`. It is not part
of the installation or system initialization commands.

## Requirements

- PHP **7.2 through 7.x** with OpenSSL, PDO/MySQL, Mbstring, Tokenizer, XML,
  Ctype, and JSON extensions.
- Composer.
- MySQL 5.6+ or MariaDB 10.1+.
- Node.js and npm.

The project targets Laravel 6 and declares PHP `^7.2`; use a compatible PHP 7.x
runtime. Newer PHP versions may require a framework/dependency upgrade.

## Local setup

1. Clone the repository and enter the project directory:

   ```sh
   git clone https://github.com/wuba21/student-management-system.git
   cd student-management-system
   ```

2. Create a local environment file and configure the application URL, database,
   mail, and other environment-specific values:

   ```sh
   cp .env.example .env
   ```

   On PowerShell, use `Copy-Item .env.example .env`. Keep `.env` private and
   out of Git. Do not copy production credentials into `.env.example`.

3. Install PHP dependencies:

   ```sh
   composer install
   ```

4. Install the schema. This runs pending migrations and does not reset or seed
   the database:

   ```sh
   php artisan school:install
   ```

5. Initialize application roles and permissions separately. This is safe to
   repeat and does not create users, school settings, or academic records:

   ```sh
   php artisan system:init
   ```

   The legacy `fresh-install` command is now a non-destructive convenience
   wrapper for these two steps. It no longer runs `migrate:fresh` or creates
   school records. A first administrator must be provisioned through an
   authorized account-setup process; the default seeded administrator accounts
   are no longer created.

6. Demo data is destructive and must only be used with a dedicated disposable
   local/testing database. Set `APP_ENV` to `local` or `testing`, set
   `DEMO_SEEDING_ENABLED=true`, and set `DEMO_SEED_DATABASE` to exactly the
   same database name as `DB_DATABASE` before running:

   ```sh
   php artisan demo:seed
   ```

   The command refuses to run unless all safeguards match. Demo seeders replace
   academic and website demo data and remove selected stored media. Never point
   them at a database containing real school records. `fresh-install
   --with-data` is also guarded by the same checks.

7. Build the frontend assets:

   ```sh
   npm ci
   npm run backend-prod
   npm run frontend-prod
   ```

8. Start the local development server:

   ```sh
   php artisan serve
   ```

   Open <http://127.0.0.1:8000> or the login page at
   <http://127.0.0.1:8000/login>.

For an existing database, back it up and review pending migrations before
running `php artisan school:install`. The command applies pending migrations
only; it does not drop or recreate the database. Keep `.env` private and never
commit passwords or populated environment files.

The legacy browser maintenance endpoints are disabled unless the application
is running locally, `DEVELOPER_MODE_ENABLED=true`, and a private
`DEVELOPER_ROUTE_TOKEN` is configured. They require an authenticated Admin and
POST requests. Prefer the corresponding Artisan commands for routine setup.
For production HTTPS deployments, set `SESSION_SECURE_COOKIE=true`; leave it
false only for local HTTP development.

## Real-time notifications

The notification bell uses Laravel Reverb and private per-user channels.
After copying `.env.example`, generate unique application credentials with
`php artisan reverb:install`, then build the backend assets with
`npm run backend-prod`.

Run both long-lived processes during development:

```sh
php artisan reverb:start
php artisan queue:work --tries=3
```

In production, supervise both processes so they restart after failures and
deployments. Configure `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`, and
`REVERB_ALLOWED_ORIGINS` for the public WebSocket endpoint and site origin.
Terminate TLS at the web server or reverse proxy, and keep
`REVERB_APP_SECRET` private. The queue worker is required to deliver broadcast
notifications; the database notification history remains available without a
WebSocket connection.

## System logs, exports, and queued mail

The **System Log** sidebar is visible to superadmins only and contains activity
audit history, the existing read-only Laravel log viewer, and database backup
history/downloads. Backups are stored on the private local disk and include all
database tables. ZIP is the default format; superadmins can switch to an
uncompressed SQL/SQLite file, change the retention period, or disable automatic
expiration from Backup Settings. Each backup can be downloaded or permanently
deleted; deletion and expiration are recorded in the audit history. A web-based
database restore is intentionally not provided.

Backup expiration runs daily at 02:00 through Laravel's scheduler. On Windows,
configure Task Scheduler to run `php artisan schedule:run` from the project
directory every minute, or keep `php artisan schedule:work` running.

Student and user tables offer CSV downloads and a print view that can be saved
as PDF from the browser's print dialog. Export access follows the associated
list permission, and export actions are recorded in the audit history.

Email verification and password-reset notifications use the database queue.
Run a worker in production with `php artisan queue:work --tries=3`. Without a
worker, messages remain safely queued instead of blocking the request. For
local development without a worker, set `QUEUE_CONNECTION=sync` in the private
`.env` file to send queued notifications synchronously. Existing accounts with
an email address are marked verified by migration; new account forms require an
email address, and changing an account's address requires verification again.

Superadmins are prompted to enroll an authenticator app at sign-in; the prompt
appears once per session, and they can continue using the app and enroll later.
Once enabled, authenticator verification is required at sign-in. Recovery codes
are shown once and stored as hashes. Five failed password attempts within 15
minutes lock an account for 15 minutes; login and password-reset endpoints
also have request throttles. Custom 403, 404, and 500 pages are used when
`APP_DEBUG=false`; debug mode intentionally displays Laravel's detailed
exception page for local troubleshooting.

SQLite backups use the active database file directly. MySQL backups resolve
`mysqldump` from `DB_MYSQLDUMP_PATH`, the active server's `bin` directory, or
the application process `PATH`, in that order. PostgreSQL backups require
`pg_dump` to be available to the application process.

## Screenshots

| Administration dashboard | Administration menu |
| --- | --- |
| ![Dashboard](screenshot/ce/dashboard.png) | ![Menu](screenshot/ce/menu.png) |

![Student profile](screenshot/ce/profile-st.png)

## Project metadata

- Composer package: `wuba21/student-management-system`
- npm package: `tinishu-metti-school-management-system`
- Maintainer: [wubante](https://github.com/wuba21) <<wubante92@gmail.com>>
- Version metadata: `3.0.1`

Dependencies retain their upstream package names, namespaces, and licenses.

## Contributing and support

Please open issues or pull requests in the
[GitHub repository](https://github.com/wuba21/student-management-system).
For support, email <wubante92@gmail.com>.

## License and attribution

This project is distributed under the **GNU Affero General Public License,
version 3 or (at your option) any later version**. See [LICENSE](LICENSE) for
the license text. Preserve existing copyright notices and license terms when
redistributing the project. **wubante** maintains this repository; dependencies
retain their original authors' notices and licenses.
