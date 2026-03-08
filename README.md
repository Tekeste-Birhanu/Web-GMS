# Web-Based Garage Management System (Web-GMS)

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
- Invoice issuing, payment recording, and receipt generation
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

Not implemented in current code:

- Chapa payment gateway integration
- SMS gateway integration
- Offline-first sync mode
- Multi-branch coordination

## Tech Stack

- PHP 8.2+
- Laravel 12
- MySQL 8+
- Blade + Tailwind CSS + Alpine.js
- PHPUnit for automated testing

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

Reference: as of March 6, 2026, the suite passes with `64` tests.

## Default Admin Seeder

Admin seed values are read from environment variables:

- `ADMIN_NAME`
- `ADMIN_EMAIL`
- `ADMIN_PHONE`
- `ADMIN_PASSWORD`

These are defined in `.env.example` and can be changed before running `php artisan migrate --seed`.

## Additional Documentation

- [Setup and Deployment](docs/SETUP.md)
- [Implementation Status and Gaps](docs/IMPLEMENTATION_STATUS.md)
- [Final Submission Checklist](docs/SUBMISSION_CHECKLIST.md)
