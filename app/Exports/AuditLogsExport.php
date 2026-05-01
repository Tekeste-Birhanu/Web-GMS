<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AuditLogsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, \App\Models\AuditLog>  $logs
     * @param  array<string, string>  $actionLabels
     */
    public function __construct(
        private readonly Collection $logs,
        private readonly array $actionLabels
    ) {
    }

    public function collection(): Collection
    {
        return $this->logs;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Time',
            'Actor Name',
            'Actor Email',
            'Action',
            'Action Label',
            'Resource Type',
            'Resource ID',
            'Request Method',
            'Request Path',
            'IP Address',
            'Metadata',
        ];
    }

    /**
     * @param  \App\Models\AuditLog  $log
     * @return array<int, string|null>
     */
    public function map($log): array
    {
        return [
            $log->created_at?->format('Y-m-d H:i:s'),
            $log->actor?->name ?? 'System',
            $log->actor?->email ?? '',
            $log->action,
            $this->actionLabels[$log->action] ?? $log->action,
            class_basename((string) $log->auditable_type),
            (string) $log->auditable_id,
            $log->request_method,
            $log->request_path,
            $log->ip_address,
            ! empty($log->metadata) ? json_encode($log->metadata, JSON_UNESCAPED_UNICODE) : '',
        ];
    }
}
