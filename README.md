# 🏋️ IRONHOUSE GYM: Gym Management System

A full gym management web app built with **PHP** and **MySQL/MariaDB**. It has a public website for visitors and four role-based dashboards for admin, front desk, trainers and members.

**Live demo:** https://ironhousegym.freedev.app (use the demo buttons on the login page)

![Admin dashboard](docs/screenshots/admin-dashboard.jpg)

## ✨ Features

| Role | What they can do |
|------|------------------|
| **Visitor** | Browse plans, trainers and equipment on the public site and send a join enquiry |
| **Admin** | Club overview, staff management (add, edit and remove trainers and front desk staff, including shifts, rates and salary), member list, reports (revenue by month and plan, check-ins, every receipt), equipment and membership plans, password reset requests |
| **Front desk** | Member check-in, register members (from scratch or from a website enquiry), edit members and change their plan, renewals list (expiring, expired, unpaid), generate receipts with a live preview, view, print and void receipts, handle enquiries and renewal requests |
| **Trainer** | Assigned members with latest stats, add, edit and delete body measurements with a weight chart, notes and workout plans for each member, booked sessions (mark done or cancel) |
| **Member** | Plan status and expiry, payment history with printable receipts, visit history, book one-to-one sessions with their trainer, trainer notes, request a renewal, progress chart, gym info |

Everyone can edit their own profile and change their password. "Forgot password?" sends a request that the admin answers by setting a temporary password, because free hosting has no email server.

## 📸 Screenshots

| Public site | Login |
|---|---|
| ![Home](docs/screenshots/home.jpg) | ![Login](docs/screenshots/login.jpg) |
| **Reports** | **Front desk** |
| ![Reports](docs/screenshots/admin-reports.jpg) | ![Front desk](docs/screenshots/frontdesk.jpg) |
| **Trainer** | **Member** |
| ![Trainer](docs/screenshots/trainer.jpg) | ![Member](docs/screenshots/member.jpg) |

## 🛠️ Tech Stack

- **Backend:** PHP 8.0+ (mysqli, prepared statements)
- **Database:** MySQL 8 / MariaDB 10.4+
- **Frontend:** Tailwind CSS 3 (compiled to `assets/css/app.css`, so no build step is needed to run it) and vanilla JS
- **Hosting:** XAMPP locally, InfinityFree for the live demo

## 🚀 Setup (XAMPP)

1. Copy this folder into `C:\xampp\htdocs\` (or `/opt/lampp/htdocs/` on Linux).
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), create a database called `gym_management_system`, then **Import** `gym_management_system.sql`.
4. If your MySQL user or password isn't the XAMPP default (`root` / empty), edit `includes/db_connect.php`.
5. Visit `http://localhost/gym_management_system/`.

**Upgrading an older install?** Run `database/2026-12-features.sql` once on your existing database to add the new tables. A fresh import of `gym_management_system.sql` already includes them.

### Deploying (free, InfinityFree)

1. Create a hosting account and a MySQL database.
2. Import `gym_management_system.sql` in phpMyAdmin.
3. Upload the project into `htdocs` (the `Design` folder isn't needed).
4. Put the database host, name, user and password into `includes/db_connect.php`.

### Changing styles

The pages use Tailwind classes. After editing classes in any `.php` file, rebuild the CSS:

```
npx tailwindcss@3 -c tailwind.config.js -i assets/css/tailwind.src.css -o assets/css/app.css --minify
```

## 🔑 Demo Logins

| Role | Email | Password |
|------|-------|----------|
| Admin | lutfursayem@gmail.com | admin123 |
| Front desk | nusratjahan@gmail.com | rec123 |
| Trainer | mdjahan@gmail.com | trainer123 |
| Member | tanvirahmed@gmail.com | mem1 |

The seed data stores these as plain text so they're easy to try. Each one is replaced with a secure hash the first time it logs in. Every new password (registration, staff accounts, password change, reset) is hashed straight away.

## 📁 Folder Structure

```
gym_management_system/
├── index.php                 # public site + enquiry form
├── login.php / logout.php / forgot_password.php
├── dashboard_redirect.php    # routes each role to its dashboard
├── gym_management_system.sql # schema + demo data
├── database/                 # upgrade scripts for existing installs
├── includes/
│   ├── db_connect.php
│   ├── session_check.php     # login check, require_role(), e() escaping helper
│   ├── password.php          # password check (hashes + legacy plain text)
│   ├── layout.php            # page shell, sidebar, cards, charts, shared queries
│   ├── profile.php           # "Your profile" card for staff
│   └── images.php            # photo lookup (images/<key>.jpg)
├── dashboard/
│   ├── admin/        admin, staff, members, reports, manage_equipment, manage_membership_plan
│   ├── receptionist/ receptionist, attendance, register_member, manage_members, renewals,
│   │                 generate_receipts, receipts, receipt (printable), enquiries
│   ├── trainer/      trainer, manage_measurements (progress, notes)
│   └── member/       member
├── assets/css/       tailwind.src.css → app.css
├── assets/js/script.js
├── images/           photos for the site
├── docs/screenshots/
└── tests/password_test.php
```

## 🔒 Security

- Passwords hashed with `password_hash()` (bcrypt). Plain-text seed passwords are upgraded on first login.
- Every query uses prepared statements, so there's no SQL injection.
- Every page checks the user's role, so a member can't open admin pages by typing the URL. Members can only open their own receipts.
- All output is HTML-escaped, so there's no XSS.
- Changes and deletes happen only via POST. The session cookie is `HttpOnly` and `SameSite=Lax`.
- Receipts are voided, not deleted, so payment history is never lost. Members and staff with linked records can't be deleted.
- The forgot-password form gives the same answer whether or not the email exists. The public enquiry form has a spam honeypot.

## 🧪 Tests

```
php tests/password_test.php
```

On Windows XAMPP, if `php` isn't on your PATH, use `C:\xampp\php\php.exe tests/password_test.php`.

## 👨‍💻 Contributors

- MD. LUTFUR RAHMAN (Backend + DB + Overall Flow + Frontend Redesign)
- MD. Kamrul Hasan (Receptionist panel Old)
- Sadik Ullah (Trainer panel Old)
