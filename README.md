# Rohobot Garage — Web-Based Garage Management System (Web-GMS)

Final Year Project, Department of Information Systems.

Web-GMS is a single-branch garage operations platform built with Laravel 12. It digitizes customer intake, service request workflows, mechanic assignment, parts issuance, invoicing, receipts, reports, and audit trails.

## Features

- Authentication, profile management, and OTP email verification for new customers
- Role-based dashboards and permissions
- Service request lifecycle with status history
- Multi-mechanic assignment with lead mechanic support
- Inventory control, part request handoff, and in-app low-stock alerts
- Invoicing, manual payment recording (`cash`, `bank_transfer`, `mobile_money`, `other`), receipts, and Chapa online payments (test mode)
- Reports and audit logs
- In-app and email notifications (verification and selected workflow events)
- Daily admin summary and weekly database backup via scheduler
- Admin homepage CMS

## Roles

| Role | Access |
|------|--------|
| `admin` | User management, reports export, audit logs, notifications, paid receipts, homepage editor, testimonial approval |
| `receptionist` | Request intake, assignment, approvals queue, invoice issue/payment |
| `chief_mechanic` | Request oversight, team assignment, status updates, part workflows |
| `mechanic` | Assigned jobs, progress updates, part requests, receipts for assigned jobs |
| `inventory_manager` | Parts catalog, stock movements, issue/deny part requests |
| `customer` | Registration, vehicles, request creation and tracking, feedback, receipt view |

## Tech Stack

PHP 8.2+, Laravel 12, MySQL 8+, Blade + Tailwind CSS + Alpine.js, PHPUnit

**Requirements:** PHP 8.2+, Composer 2+, Node.js 18+ (with npm), MySQL 8+

## Quick Start

```bash
git clone https://github.com/Tekeste-Birhanu/Web-GMS.git
cd Web-GMS
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set database and mail values in `.env`, then:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build          # or `npm run dev` for hot-reload
php artisan serve
php artisan queue:listen --tries=1 --timeout=0
```

Optional one-command local startup: `composer run dev`

## Demo Credentials

Only the `admin` role is seeded by default (`database/seeders/AdminUserSeeder.php`), using `ADMIN_EMAIL` / `ADMIN_PASSWORD`. Defaults are in `.env.example`; update them in `.env` before running `php artisan migrate --seed`.

Other roles are not seeded. Create them through the app UI or registration flow, or extend the seeders for one-command demo setup.

## Chapa Payments (Test Mode Only)

Online payments use the [Chapa](https://developer.chapa.co) API (initialize, callback, webhook verification). The project was developed and demonstrated with Chapa **test (sandbox)** credentials. No real money is charged, and live mode is not enabled in this academic release. To accept real payments, complete Chapa onboarding and replace the keys.

Configure in `.env`:

- `CHAPA_SECRET_KEY`: test secret key (usually prefixed `CHASECK_TEST-`)
- `CHAPA_PUBLIC_KEY`: test public key (if used)
- `CHAPA_WEBHOOK_SECRET`: webhook signing secret from Chapa
- `CHAPA_BASE_URL=https://api.chapa.co/v1`

## Automated Database Backups

The `gms:backup-database` job runs weekly on Sunday at `02:00` (server time). Dumps are saved to `storage/app/backups/database`, and the latest 8 are kept by default.

Manual run:

```bash
php artisan gms:backup-database
php artisan gms:backup-database --connection=mysql --keep=8   # optional flags
```

Environment settings: `DB_BACKUP_PATH` (default `app/backups/database`), `DB_BACKUP_KEEP_WEEKS` (`8`), `DB_BACKUP_TIMEOUT_SECONDS` (`900`), `DB_BACKUP_WEEKLY_DAY` (0=Sunday … 6=Saturday), `DB_BACKUP_TIME` (`02:00`), `DB_BACKUP_MYSQL_BINARY` / `DB_BACKUP_PG_BINARY`.

## Homepage CMS (Admin)

Go to `Admin > Homepage Content` to edit public homepage text inline. Changes go live when you click `Save & Publish`. Unsaved drafts are auto-saved locally in the browser for recovery.

## Testing

```bash
php artisan test
```

## Common Issues

- **Database connection fails:** check `DB_*` in `.env` and make sure MySQL is running.
- **Database backup fails:** make sure `mysqldump`/`pg_dump` is in the server `PATH`, and check `DB_BACKUP_*` values.
- **`APP_KEY` missing:** run `php artisan key:generate`.
- **Emails not sending or no notifications:** check `MAIL_*` and make sure `php artisan queue:listen` is running.
- **Chapa checkout fails:** set `CHAPA_SECRET_KEY` (test key) and `CHAPA_BASE_URL`, and make sure the customer has an email on their profile.

## Known Limits

- Chapa is test mode only; live payments are not enabled
- No SMS gateway integration
- No offline-first sync mode
- Single-branch scope only (no multi-branch coordination)
