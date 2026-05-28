# Rohobot Garage — Web-Based Garage Management System (Web-GMS)

Final Year Project for the Department of Information Systems.

## Project Summary

Web-GMS is a single-branch garage operations platform built with Laravel 12. It digitizes customer intake, service request workflows, mechanic assignment, parts issuance, invoicing, receipts, reports, and audit trails.

## Core Modules

- Authentication and profile management
- Email verification with OTP for newly registered customers
- Role-based dashboards and permissions
- Service request lifecycle and status history
- Multi-mechanic assignment and lead mechanic support
- Inventory control and part request handoff
- Invoice issuing, payment recording, receipt generation, and Chapa online payments (test mode)
- Reporting and audit logs
- In-app notifications

## Roles and Access

- `admin`: user management, reports, audit logs, notifications, paid receipts
- `receptionist`: request intake, assignment, approvals queue, invoice issue/pay
- `chief_mechanic`: request oversight, assignment, status updates, part workflows
- `mechanic`: assigned jobs, progress updates, part requests, receipt access for assigned jobs
- `inventory_manager`: parts catalog, stock movements, issue/deny part requests
- `customer`: registration, vehicles, service request creation, tracking, feedback, receipt view

## Current Implementation Status

Implemented:

- OTP email verification for new customer registration
- Manual payment recording by receptionist (`cash`, `bank_transfer`, `mobile_money`, `other`)
- In-app notifications and email notifications (verification and selected workflow events)
- In-app low-stock alerts for inventory managers
- Daily admin summary command via scheduler
- Weekly full database dump command via scheduler (`gms:backup-database`) with retention cleanup
- Chapa payment gateway (initialize, callback, webhook verification) — **test/sandbox mode only** (not live production keys)

Not implemented in current code:

- SMS gateway integration
- Offline-first sync mode
- Multi-branch coordination

## Demo Credentials (Seeded)

Seeded demo accounts are created by the database seeder. Update these in `.env` before running `php artisan migrate --seed`.

Note: in the current codebase, only the `admin` role is seeded by default (see `database/seeders/AdminUserSeeder.php`).

- Admin: `ADMIN_EMAIL` / `ADMIN_PASSWORD`
- Other roles (receptionist, chief mechanic, mechanic, inventory manager, customer) are not seeded by default.
- Create them via the app UI/registration flow or extend the seeders if you want one-command demo setup.

The default values are listed in `.env.example`.

## Tech Stack

- PHP 8.2+
- Laravel 12
- MySQL 8+
- Blade + Tailwind CSS + Alpine.js
- PHPUnit for automated testing

## Requirements

- PHP 8.2+
- Composer 2+
- Node.js 18+ (npm included)
- MySQL 8+

## Quick Start

1. Clone repository and install dependencies:

```bash
git clone https://github.com/Tekeste-Birhanu/Web-GMS.git
cd Web-GMS
composer install
npm install
```

2. Configure environment:

```bash
cp .env.example .env
php artisan key:generate
```

3. Set database and mail values in `.env`, then migrate and seed:

```bash
php artisan migrate --seed
php artisan storage:link
```

4. Build frontend assets:

```bash
npm run build
```

5. Run the app:

```bash
php artisan serve
php artisan queue:listen --tries=1 --timeout=0
```

If you prefer hot-reload during development, use `npm run dev` instead of `npm run build`.

Optional (one command local startup):

```bash
composer run dev
```

## Chapa payments (test mode)

Online payments use the [Chapa](https://developer.chapa.co) API. This project was developed and demonstrated using **Chapa test (sandbox) credentials**, not live production keys.

- Use test keys from the Chapa dashboard (secret keys are typically prefixed with `CHASECK_TEST-`).
- Configure in `.env`:
  - `CHAPA_SECRET_KEY` — test secret key
  - `CHAPA_PUBLIC_KEY` — test public key (if used)
  - `CHAPA_WEBHOOK_SECRET` — webhook signing secret from Chapa
  - `CHAPA_BASE_URL=https://api.chapa.co/v1`
- Follow Chapa’s sandbox documentation for test checkout; **no real money** is charged in test mode.
- **Live mode** (production merchant keys) is not enabled for this academic release. Complete Chapa onboarding and replace keys before accepting real payments.

## Common Issues

- Database connection fails: verify `DB_*` in `.env` and ensure MySQL is running.
- Database backup fails: verify `mysqldump`/`pg_dump` is installed and available in server `PATH`, and check `DB_BACKUP_*` values.
- `APP_KEY` missing: run `php artisan key:generate`.
- Emails not sending: check `MAIL_*` and ensure the queue worker is running.
- No notifications: run `php artisan queue:listen`.
- Chapa checkout fails: set `CHAPA_SECRET_KEY` (test key) and `CHAPA_BASE_URL`; ensure the customer has an email on their profile.

## Automated Database Backups

- Scheduled job: `gms:backup-database`
- Default schedule: weekly on Sunday at `02:00` (server time)
- Dump location: `storage/app/backups/database`
- Retention: keeps latest `8` dump files by default and deletes older files

Manual run:

```bash
php artisan gms:backup-database
```

Optional flags:

```bash
php artisan gms:backup-database --connection=mysql --keep=8
```

Environment settings:

- `DB_BACKUP_PATH` (default: `app/backups/database`)
- `DB_BACKUP_KEEP_WEEKS` (default: `8`)
- `DB_BACKUP_TIMEOUT_SECONDS` (default: `900`)
- `DB_BACKUP_WEEKLY_DAY` (0=Sunday ... 6=Saturday)
- `DB_BACKUP_TIME` (default: `02:00`)
- `DB_BACKUP_MYSQL_BINARY` / `DB_BACKUP_PG_BINARY`

## Homepage CMS (Admin)

- Route: `Admin > Homepage Content`
- This page supports inline editing of public homepage text content.
- Changes are published when admin clicks `Save & Publish`.
- Unsaved drafts are auto-saved locally in the browser for recovery.

## Testing

Run all tests:

```bash
php artisan test
```

Reference: as of March 10, 2026, the suite passes with `84` tests.

## Default Admin Seeder

Admin seed values are read from environment variables:

- `ADMIN_NAME`
- `ADMIN_EMAIL`
- `ADMIN_PHONE`
- `ADMIN_PASSWORD`

These are defined in `.env.example` and can be changed before running `php artisan migrate --seed`.

## Security Note

- Do not commit or share real `.env` credentials.
- Each contributor should create their own `.env` with their own mail/payment credentials.

## Module Walkthrough (Submission)

- Admin: user management, reports export, audit logs, homepage editor, testimonials approval.
- Receptionist: service request intake, approvals queue, invoice issue and payment confirmation.
- Chief Mechanic: team assignment and request status oversight.
- Mechanic: assigned requests, progress updates, part requests.
- Inventory Manager: parts catalog, stock movements, issue/deny requests.
- Customer: registration, vehicles, request tracking dashboard, feedback, receipt access.

## Known Limits

- Chapa is integrated for development/demo in **test mode only**; live production payments are not enabled.
- SMS notifications not integrated.
- Single-branch scope only.

## Screenshots Checklist

Capture and include these as part of your submission package (screenshots folder/file locations can vary):

- Admin: dashboard, reports (with export), audit logs, homepage editor, testimonials moderation.
- Receptionist: approvals queue, invoice issue/pay.
- Chief Mechanic: assignments view, status updates.
- Mechanic: assigned request details, part request.
- Inventory Manager: inventory list, part requests, low stock alert.
- Customer: dashboard with progress, requests list, feedback form, receipt view.

## Additional Documentation

Include the following documents in your submission package:
- Setup and Deployment notes
- Implementation Status and Gaps
- Final Submission Checklist
