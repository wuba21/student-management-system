## TINISHU METTI HIGH SCHOOL

[![license](https://img.shields.io/badge/license-AGPL-blue.svg)](https://www.gnu.org/licenses/agpl-3.0)
[![php](https://img.shields.io/badge/php-7.2-brightgreen.svg?logo=php)](https://www.php.net)
[![laravel](https://img.shields.io/badge/laravel-6.x-orange.svg?logo=laravel)](https://laravel.com)

> **TINISHU METTI HIGH SCHOOL** — *Learn | Grow | Shine* (Est. 2023)

School Management System for **TINISHU METTI HIGH SCHOOL** ([https://tinishumettischool.com](https://tinishumettischool.com)), built with Laravel and hosted at [https://github.com/wuba21/student-management-system](https://github.com/wuba21/student-management-system).

## Index

- [Have a Query?](#have-a-query)
- [Demo](#demo)
- [Features](#features)
- [Installation](#installation)
  - [Installing dependencies](#installing-dependencies)
  - [Download and setup](#download-and-setup)
  - [Use the app](#use-the-app)
- [Documentation](#documentation)
- [Changelog/Timeline](#timeline)
- [Screenshot](#screenshot)
- [Contributing](#contributing)
  - [To-do](#to-do)
  - [Contributers](#contributers)
- [Issues](#issues)
- [License](#license)

## Have a query

[:arrow_up: Back to top](#index)

:mega: Website: [https://tinishumettischool.com](https://tinishumettischool.com)

:mega: Send us an email: [tininshumettischool@gmail.com](mailto:tininshumettischool@gmail.com)

## Demo

[:arrow_up: Back to top](#index)

#### Portal Access

- Website: [https://tinishumettischool.com](https://tinishumettischool.com)
- App login: [https://tinishumettischool.com/login](https://tinishumettischool.com/login)

  Initial accounts (`tms_superadmin` / `wubante92@gmail.com` and `tms_admin` / `admin@tinishumettischool.com`) are created during seeding with randomly generated passwords printed once to the setup console (or overridden via `SEED_*` environment variables). Change passwords immediately after first login.

## Features

[:arrow_up: Back to top](#index)

| Community Edition                            |              Enterprise Edition              |
| -------------------------------------------- | :------------------------------------------: |
| Academic Year manage                         |             Academic Year manage             |
| Academic Calendar Setup                      |           Academic Calendar Setup            |
| Institute Setup                              |               Institute Setup                |
| Class & Section Manage                       |            Class & Section Manage            |
| Subject & Teacher Manage                     |           Subject & Teacher Manage           |
| Student Admission                            |              Student Admission               |
| Student Attendance                           |              Student Attendance              |
| Exam & Grading Rules                         |             Exam & Grading Rules             |
| Marks & Result                               |       Easy Marks Entry & Result Manage       |
| Student Promotion                            |  Dynamic and more advance Student Promotion  |
| Employees Manage                             |               Employees Manage               |
| Employees Attendance                         |             Employees Attendance             |
| Employees Leave                              |               Employees Leave                |
|                                              |            Employees Work Outside            |
|                                              |              SMS Gateway Setup               |
|                                              |            Email & SMS Templating            |
|                                              |      Attendance notification email/sms       |
|                                              |           Id Card templates Manage           |
|                                              |       Employee & Student id card print       |
| User & Role manage with permission grid(ACL) | User & Role manage with permission grid(ACL) |
| User wise Dashboard                          |             User wise Dashboard              |
| Report Settings                              |               Report Settings                |
| Only 5 Reports                               |               **40+** Reports                |
| Dynamic Front Website                        |            Dynamic Front Website             |
| Website Management Panel                     |           Website Management Panel           |
| Photo Gallery                                |                Photo Gallery                 |
| Event Manage                                 |                 Event Manage                 |
| Google Analytics                             |               Google Analytics               |
| User Notification                            |              User Notification               |
|                                              |               Online Admission               |
|                                              |         Online Admit Card & Payslip          |
|                                              |                 Notice Board                 |
|                                              |  Student & Employee Id card bulk/mass print  |
|                                              |                Account Manage                |
|                                              |                Budget Manage                 |
|                                              |                Account Heads                 |
|                                              |               Student Invoice                |
|                                              |           Income / Expense Manage            |
|                                              |                   Payroll                    |
|                                              |               Salary Template                |
|                                              |           Employee Salary Payment            |
|                                              |          Hostel & Collection Manage          |
|                                              |                Library Manage                |
|                                              |        Issue book and fine collection        |
|                                              |           Academic Calendar Print            |
|                                              |          Bulk SMS and Email Sending          |
|                                              |               **40+** Reports                |

## Installation

[:arrow_up: Back to top](#index)

#### Installing dependencies

- PHP >= 7.2
- OpenSSL PHP Extension
- PDO PHP Extension
- Mbstring PHP Extension
- Tokenizer PHP Extension
- XML PHP Extension
- Ctype PHP Extension
- JSON PHP Extension
- MySQL >= 5.6 `OR` MariaDB >= 10.1
- `laravel-userstamps` Eloquent package [**Installed via Composer**]
- NodeJS, npm, webpack

#### Download and setup

- Clone the repo

  **For Windows run below commands before cloning the Repo.**

  ```
  git config --global core.eol lf
  git config --global core.autocrlf false
  ```

  ```
  $ git clone https://github.com/wuba21/student-management-system.git school-management-system
  ```

- change directory
  ```
  $ cd school-management-system
  ```
- Copy sample `env` file and change configuration according to your need in ".env" file and create Database
  ```
  $ cp .env.example .env
  ```
- Install php libraries
  ```
  $ composer install
  ```
- Setup application
 - Setup application 
- Setup application
 - Setup application 
- Setup application

  - Method 1: By one command

    ```
    # setup Tinishu Metti School without demo data
    $ php artisan fresh-install

    # setup Tinishu Metti School with demo data
    $ php artisan fresh-install --with-data
     # OR
    $ php artisan fresh-install -d
    ```

  - Method 2: Step by step

    ```
    $ php artisan storage:link
    $ php artisan key:generate --ansi

    # Create database tables and load essential data
    $ php artisan migrate
    $ php artisan db:seed

    # Load demo data
    $ php artisan db:seed --class DemoSiteDataSeeder
    $ php artisan db:seed --class DemoAppDataSeeder

    # Clear all caches
    $ php artisan view:clear
    $ php artisan route:clear
    $ php artisan config:clear
    $ php artisan cache:clear
    ```

- Install frontend(css,js) dependency libraries and bundle them
  ```
  $ npm install
  $ npm run backend-prod
  $ npm run frontend-prod
  ```
- Start development server
  ```
  $ php artisan serve
  ```

#### Use the app

[:arrow_up: Back to top](#index)

- Website: [http://localhost:8000](http://localhost:8000)
- App login: [http://localhost:8000/login](http://localhost:8000/login)

  Use the `tms_superadmin` or `tms_admin` credentials printed during `php artisan fresh-install` (or configured via `SEED_*` in `.env`).

## Documentation

[:arrow_up: Back to top](#index)

- [https://github.com/wuba21/student-management-system](https://github.com/wuba21/student-management-system)

## Timeline

- [Check Here](CHANGELOG.md)

## Screenshot

[:arrow_up: Back to top](#index)

- ![Dashboard](screenshot/ce/dashboard.png)

## Contributing

[:arrow_up: Back to top](#index)

Contributions and pull requests are welcome at [wuba21/student-management-system](https://github.com/wuba21/student-management-system)!

#### To-do

- [ ] Add **unit & integration**. Like real quick!
- [ ] Add shortcut link for create things. i.e: `student`, `attendance`, `marks` etc
- [ ] Add new UI theme version **AdminLTE**
- [ ] Update Jquery with datetime picker library

#### Maintainer

- [wuba21](https://github.com/wuba21) — [https://github.com/wuba21/student-management-system](https://github.com/wuba21/student-management-system)

## Issues

[:arrow_up: Back to top](#index)

- If you faced any problems, first check previous issue list. If doesn't exists then create a new one.
- You can report the bugs at the [issue tracker](https://github.com/wuba21/student-management-system/issues)
- If you discover a security vulnerability within the application, please send an e-mail to [wubante92@gmail.com](mailto:wubante92@gmail.com). All security vulnerabilities will be promptly addressed.

## License

[:arrow_up: Back to top](#index)

Copyright (c) **TINISHU METTI HIGH SCHOOL**.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published
by the Free Software Foundation, either version 3 of the License, or any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <http://www.gnu.org/licenses/>.

All Frameworks and libraries are distributed with it's own license.

**As it is a free(free as in freedom) software. To keep the credit for this works, you should
not remove application footer information text**

**Why AGPL? [Read Here](https://www.gnu.org/licenses/why-affero-gpl.html)**
