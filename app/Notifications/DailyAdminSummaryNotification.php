<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DailyAdminSummaryNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $date,
        private readonly int $requestsCreated,
        private readonly int $approvedJobs,
        private readonly int $closedJobs,
        private readonly float $paymentsReceivedAmount,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $amount = number_format($this->paymentsReceivedAmount, 2);

        return [
            'title' => 'Daily Admin Summary',
            'message' => "{$this->date}: {$this->requestsCreated} requests, {$this->approvedJobs} approved, {$this->closedJobs} closed, ETB {$amount} received.",
            'url' => route('reports.index', [
                'period' => 'daily',
                'date' => $this->date,
            ], false),
            'report_date' => $this->date,
            'requests_created' => $this->requestsCreated,
            'approved_jobs' => $this->approvedJobs,
            'closed_jobs' => $this->closedJobs,
            'payments_received_amount' => $this->paymentsReceivedAmount,
        ];
    }
}

