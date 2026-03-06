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
            'title' => __('Daily Admin Summary'),
            'message' => __(':date: :requests requests, :closed closed, ETB :amount received.', [
                'date' => $this->date,
                'requests' => $this->requestsCreated,
                'closed' => $this->closedJobs,
                'amount' => $amount,
            ]),
            'title_key' => 'Daily Admin Summary',
            'message_key' => ':date: :requests requests, :closed closed, ETB :amount received.',
            'message_params' => [
                'date' => $this->date,
                'requests' => $this->requestsCreated,
                'closed' => $this->closedJobs,
                'amount' => $amount,
            ],
            'url' => route('reports.index', [
                'period' => 'daily',
                'date' => $this->date,
            ], false),
            'report_date' => $this->date,
            'requests_created' => $this->requestsCreated,
            'closed_jobs' => $this->closedJobs,
            'payments_received_amount' => $this->paymentsReceivedAmount,
        ];
    }
}
