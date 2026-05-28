<?php

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use App\Notifications\DailyAdminSummaryNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Process\Process;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('gms:notify-daily-admin-summary {--date= : Date in YYYY-MM-DD format}', function () {
    $dateOption = (string) $this->option('date');

    try {
        $targetDate = $dateOption !== ''
            ? CarbonImmutable::parse($dateOption)
            : CarbonImmutable::yesterday();
    } catch (\Throwable) {
        $this->error('Invalid --date value. Use YYYY-MM-DD.');

        return self::FAILURE;
    }

    $start = $targetDate->startOfDay();
    $end = $targetDate->endOfDay();

    $requestsCreated = ServiceRequest::query()
        ->whereBetween('created_at', [$start, $end])
        ->count();

    $closedJobs = ServiceRequestHistory::query()
        ->where('to_status', 'closed')
        ->whereBetween('created_at', [$start, $end])
        ->count();

    $paymentsReceivedAmount = (float) Invoice::query()
        ->where('status', 'paid')
        ->whereNotNull('paid_at')
        ->whereBetween('paid_at', [$start, $end])
        ->sum('total_amount');

    $admins = User::query()
        ->where('role', 'admin')
        ->where('is_active', true)
        ->get();

    if ($admins->isEmpty()) {
        $this->warn('No active admin users found.');

        return self::SUCCESS;
    }

    Notification::send($admins, new DailyAdminSummaryNotification(
        $targetDate->toDateString(),
        $requestsCreated,
        $closedJobs,
        $paymentsReceivedAmount,
    ));

    $this->info('Daily admin summary sent for '.$targetDate->toDateString().' to '.$admins->count().' admin user(s).');

    return self::SUCCESS;
})->purpose('Send daily in-app summary notification to active admins');

Artisan::command('gms:backup-database {--connection= : Database connection name} {--keep= : Number of latest dumps to keep}', function () {
    $connectionName = (string) ($this->option('connection') ?: config('database.default'));
    $connection = config("database.connections.{$connectionName}");

    if (! is_array($connection)) {
        $this->error("Database connection [{$connectionName}] is not configured.");

        return self::FAILURE;
    }

    $driver = (string) ($connection['driver'] ?? '');

    if (! in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
        $this->error("Database driver [{$driver}] is not supported for automated dump.");

        return self::FAILURE;
    }

    $databaseName = (string) ($connection['database'] ?? '');

    if ($databaseName === '') {
        $this->error("Database name is missing for connection [{$connectionName}].");

        return self::FAILURE;
    }

    $backupRelativePath = trim((string) env('DB_BACKUP_PATH', 'app/backups/database'), '/\\');
    $backupDirectory = storage_path($backupRelativePath);
    File::ensureDirectoryExists($backupDirectory);

    $timestamp = CarbonImmutable::now()->format('Ymd_His');
    $dumpPath = $backupDirectory.DIRECTORY_SEPARATOR."{$connectionName}_{$timestamp}.sql";

    $host = (string) ($connection['host'] ?? '127.0.0.1');
    $port = (string) ($connection['port'] ?? ($driver === 'pgsql' ? '5432' : '3306'));
    $username = (string) ($connection['username'] ?? '');
    $password = (string) ($connection['password'] ?? '');
    $socket = (string) ($connection['unix_socket'] ?? '');
    $timeout = (int) env('DB_BACKUP_TIMEOUT_SECONDS', 900);

    try {
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $binary = (string) env('DB_BACKUP_MYSQL_BINARY', 'mysqldump');
            $args = [
                $binary,
                '--single-transaction',
                '--quick',
                '--skip-lock-tables',
                "--host={$host}",
                "--port={$port}",
                "--user={$username}",
                "--result-file={$dumpPath}",
            ];

            if ($socket !== '') {
                $args[] = "--socket={$socket}";
            }

            if ($password !== '') {
                $args[] = "--password={$password}";
            }

            $args[] = $databaseName;
            $process = new Process($args);
        } else {
            $binary = (string) env('DB_BACKUP_PG_BINARY', 'pg_dump');
            $args = [
                $binary,
                '--format=plain',
                '--no-owner',
                '--no-privileges',
                "--host={$host}",
                "--port={$port}",
                "--username={$username}",
                "--file={$dumpPath}",
                $databaseName,
            ];

            $process = new Process($args, null, array_filter([
                'PGPASSWORD' => $password !== '' ? $password : null,
            ]));
        }

        $process->setTimeout($timeout > 0 ? $timeout : 900);
        $process->run();
    } catch (\Throwable $exception) {
        Log::error('Database backup command failed to run.', [
            'connection' => $connectionName,
            'driver' => $driver,
            'error' => $exception->getMessage(),
        ]);
        $this->error('Database backup failed to start. Check logs and verify dump binaries are installed.');

        return self::FAILURE;
    }

    if (! isset($process) || ! $process->isSuccessful()) {
        Log::error('Database backup command failed.', [
            'connection' => $connectionName,
            'driver' => $driver,
            'exit_code' => $process?->getExitCode(),
            'error_output' => trim((string) $process?->getErrorOutput()),
            'output' => trim((string) $process?->getOutput()),
        ]);
        $this->error('Database backup failed. Check logs for process output.');

        return self::FAILURE;
    }

    $keepRequested = (int) ($this->option('keep') ?: env('DB_BACKUP_KEEP_WEEKS', 8));
    $keep = max(1, $keepRequested);

    $backupFiles = collect(File::files($backupDirectory))
        ->filter(fn (\SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.sql'))
        ->sortByDesc(fn (\SplFileInfo $file): int => $file->getMTime())
        ->values();

    $deletedCount = 0;

    foreach ($backupFiles->slice($keep) as $oldFile) {
        File::delete($oldFile->getPathname());
        $deletedCount++;
    }

    $this->info("Database backup completed: {$dumpPath}");
    $this->info("Retention applied: kept {$keep} latest dump(s), deleted {$deletedCount} old file(s).");

    return self::SUCCESS;
})->purpose('Create a full database dump and prune old backup files');

Schedule::command('gms:notify-daily-admin-summary')
    ->dailyAt('00:05')
    ->withoutOverlapping();

Schedule::command('gms:backup-database')
    ->weeklyOn((int) env('DB_BACKUP_WEEKLY_DAY', 0), (string) env('DB_BACKUP_TIME', '02:00'))
    ->withoutOverlapping();
