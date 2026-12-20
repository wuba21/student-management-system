# Tinishu Metti High School Management System

[![License: AGPL v3 or later](https://img.shields.io/badge/license-AGPL--3.0--or--later-blue.svg)](LICENSE)

Full-featured Ethiopian High School (Grades 9–12) Management System maintained by **wubante**.

- Repository: <https://github.com/wuba21/student-management-system>
- Support: <mailto:wubante92@gmail.com>
- Language Support: **English** and **Amharic (አማርኛ)** with dual Ethiopian Calendar (`ዓ.ም.` / `E.C.`) and Gregorian Calendar (`G.C.`) formatting (`Africa/Addis_Ababa`, currency `ETB`).

---

## Core Modules & Features

### Academic & Admissions
- **Ethiopian Secondary Structure (Grades 9–12):** Configurable classes, streams, sections, subjects, academic years, and promotion workflows.
- **Admissions Workflow:** Review queue for new Grade 9 intake, transfer-in, and continuing registrations with document verification.
- **Ethiopian Academic Calendar:** Manages school events, exam periods, and semester milestones with one-click loading of official Ethiopian public & religious holidays mapped via ICU (`IntlCalendar`).
- **Exams, Grading Rules, Marks & Results:** Configurable distribution rules, marks entry/bulk edit, GPA/result calculation, and public Online Result verification.
- **Class Timetable & Homework/LMS:** Conflict-checked period schedules, teacher/student timetables, file-backed assignments, submissions, and grading.

### Students, Parents & Official Documents
- **Student & Parent Portals:** Role-filtered dashboards, child linking, attendance history, exam marksheets, invoices, and notices.
- **Bulk & Individual Student ID Cards:** Front-and-back CR80 print cards with school branding, student photo, permanent student code, Code-128 barcode, emergency parent contact, and dual G.C./E.C. issue dates.
- **Official Transcripts & Transfer Clearances:** Multi-year cumulative academic transcripts and automated fee + library clearance checks.
- **Library Management:** Book catalog, stock tracking, issue/return workflow, and overdue ETB fine calculation.

### Finance, Payroll & HRM (`ETB`)
- **Fees & Accounting (ETB):** Fee categories, class fee structures, single & bulk invoicing, receipt printing, and collection reports.
- **Ethiopian Online Fee Payments:** Integrated checkout and callback/webhook verification for **Chapa** and **Telebirr**.
- **Staff Payroll (ETB):** Configurable salary structures (housing, transport, position allowances), automated Ethiopian progressive income tax & 7%/11% pension calculation, payroll approval notifications, and payslip printing.
- **Human Resource Management:** Employee directory, leave balance tracking, employee attendance, HR policies, and **HRM Work Outside** for tracking off-campus duties (Woreda/Zone Education Office meetings, workshops, national exam invigilation, competitions).

### Communications, Website & Security
- **Multi-Provider SMS & Bilingual Templates:** Supports **AfroMessage (Ethiopia)**, custom Ethiopian HTTP SMS APIs, and **Twilio**, driven by editable English/Amharic templates (`student_absent`, `fee_payment_receipt`, `fee_due_reminder`, `exam_result_published`, `announcement_alert`, `payroll_paid`).
- **Public School Website:** Home hero/sliders, about, services, statistics, testimonials, class profiles, teachers, events, gallery, FAQ, timeline, subscribers, and SMTP Contact Us form.
- **Real-Time Notifications:** Live notification bell powered by **Laravel Reverb** WebSockets and database queues.
- **Security & Auditing:** Role-based permissions across 8 roles, optional/enrolled **TOTP 2FA** with recovery codes, login lockout throttling, immutable activity audit logs, read-only Log Viewer, and ZIP/SQL database backup manager.

---

## Requirements

- **PHP 8.3+** (verified on PHP 8.4) with `intl`, `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `gd`, and `fileinfo` extensions.
- **Laravel 13** & **Composer 2.x**.
- **MySQL 8.0+ / MariaDB 10.4+** (SQLite `:memory:` supported for PHPUnit).
- **Node.js & npm** (only when rebuilding frontend/backend Mix assets).

---

## Local Setup

1. Clone the repository and enter the project directory:

   ```sh
   git clone https://github.com/wuba21/student-management-system.git
   cd student-management-system
   ```

2. Create your environment file and configure database, mail, Reverb, payment, and SMS settings:

   ```sh
   cp .env.example .env
   ```

   On Windows PowerShell: `Copy-Item .env.example .env`. Never commit `.env` or production secrets.

3. Install PHP dependencies:

   ```sh
   composer install
   php artisan key:generate
   php artisan storage:link
   ```

4. Run database migrations:

   ```sh
   php artisan school:install
   ```

   Or `php artisan migrate`.

5. Initialize roles and permissions (idempotent — safe to re-run after updates without touching user or school records):

   ```sh
   php artisan system:init
   ```

   Provision your first Super Admin / Admin account via `UsersTableSeeder` or an authorized account-setup flow before opening the portal in production.

6. Optional — Demo seeding (local/testing only):
   Demo seeders wipe/replace sample records and require explicit safeguards in `.env` (`APP_ENV=local`, `DEMO_SEEDING_ENABLED=true`, `DEMO_SEED_DATABASE` matching `DB_DATABASE`) before running `php artisan demo:seed`. Never run on a live school database.

7. Start all runtime services in development:

   ```sh
   php artisan serve --host=127.0.0.1 --port=8001
   php artisan reverb:start --host=0.0.0.0 --port=8080
   php artisan queue:work --tries=3
   ```

   Open <http://127.0.0.1:8001> (website) or <http://127.0.0.1:8001/login> (portal).

---

## Production Deployment Checklist

- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-school-domain`, `SESSION_SECURE_COOKIE=true`, and HTTPS **Reverb** settings (`REVERB_SCHEME=https`).
- Configure real credentials for **SMTP Mail**, **AfroMessage / SMS Gateway**, and **Chapa / Telebirr** in `.env` or Super Admin Settings.
- Supervise `reverb:start` and `queue:work --tries=3`, and run `php artisan schedule:run` every minute via cron for scheduled database backup pruning.
- Cache configuration and views after `.env` changes:

  ```sh
  php artisan config:cache
  php artisan view:cache
  ```

---

## Automated Tests

Run the full PHPUnit test suite (`SQLite :memory:`):

```sh
php vendor/bin/phpunit
```

---

## Project Metadata & License

- **Composer package:** `wuba21/student-management-system` (`3.0.1`)
- **Maintainer:** [wubante](https://github.com/wuba21) (<wubante92@gmail.com>)
- **License:** **GNU Affero General Public License, version 3 or later** ([LICENSE](LICENSE)). Preserve existing copyright notices and license terms when redistributing.
