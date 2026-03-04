<?php

use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use App\Notifications\DailyAdminSummaryNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;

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

    $approvedJobs = ServiceRequestHistory::query()
        ->where('to_status', 'approved')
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
        $approvedJobs,
        $closedJobs,
        $paymentsReceivedAmount,
    ));

    $this->info('Daily admin summary sent for '.$targetDate->toDateString().' to '.$admins->count().' admin user(s).');

    return self::SUCCESS;
})->purpose('Send daily in-app summary notification to active admins');

Schedule::command('gms:notify-daily-admin-summary')
    ->dailyAt('00:05')
    ->withoutOverlapping();
