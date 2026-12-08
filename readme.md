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

4. Initialize the database. **`fresh-install` drops and recreates all database
   tables**, so run it only against a new or disposable database:

   ```sh
   php artisan fresh-install
   ```

   To load demo records and sample website content into that fresh database:

   ```sh
   php artisan fresh-install --with-data
   ```

   The `fresh-install` command creates the storage link, generates the
   application key, runs migrations, and seeds essential data.

5. Build the frontend assets:

   ```sh
   npm ci
   npm run backend-prod
   npm run frontend-prod
   ```

6. Start the local development server:

   ```sh
   php artisan serve
   ```

   Open <http://127.0.0.1:8000> or the login page at
   <http://127.0.0.1:8000/login>.

For an existing database, back it up before applying migrations. Do not run
`fresh-install` on a database containing data you need to keep. Apply migrations
using `php artisan migrate` only after configuring and backing up that database.

## Seeded administrator accounts

The `tms_superadmin` and `tms_admin` usernames are configurable with the
`SEED_*` environment variables. Seeded passwords are randomly generated unless
you set `SEED_SUPERADMIN_PASSWORD` and `SEED_ADMIN_PASSWORD`; the seeder prints
the credentials during seeding. Treat that output as secret and change the
passwords after first login. Never commit passwords or populated `.env` files.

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
