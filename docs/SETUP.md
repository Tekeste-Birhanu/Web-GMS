# Setup and Deployment

## Prerequisites

- PHP `8.2` or newer
- Composer
- Node.js `18` or newer and npm
- MySQL `8` or newer

## Environment Setup

1. Install dependencies:

```bash
composer install
npm install
```

2. Prepare environment file and app key:

```bash
cp .env.example .env
php artisan key:generate
```

3. Configure `.env` values:

- `APP_URL`
- `DB_*` (database connection)
- `MAIL_*` (for OTP and notification emails)
- `ADMIN_*` (initial admin account)

4. Run database migrations and seed admin user:

```bash
php artisan migrate --seed
```

5. Build frontend assets:

```bash
npm run build
```

## Local Development

Run processes in separate terminals:

```bash
php artisan serve
php artisan queue:listen --tries=1 --timeout=0
npm run dev
```

Or use:

```bash
composer run dev
```

## Scheduler

The project schedules daily admin summary notifications at `00:05`.

Run scheduler in production:

```bash
php artisan schedule:work
```

Manual command:

```bash
php artisan gms:notify-daily-admin-summary
php artisan gms:notify-daily-admin-summary --date=2026-03-05
```

## Test Execution

```bash
php artisan test
```
