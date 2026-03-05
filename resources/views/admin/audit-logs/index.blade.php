<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Audit Logs</h2>
            @if (! $isPrint)
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('admin.audit-logs.export', request()->query()) }}"
                        class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Export CSV
                    </a>
                    <a
                        href="{{ route('admin.audit-logs.index', array_merge(request()->query(), ['print' => 1])) }}"
                        target="_blank"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Print
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    <style>
        @media print {
            .audit-print-title {
                display: block !important;
            }

            .audit-table-wrap {
                overflow: visible !important;
            }

            .audit-table {
                width: 100% !important;
                table-layout: fixed !important;
            }

            .audit-table th,
            .audit-table td {
                padding: 0.2rem 0.35rem !important;
                font-size: 0.625rem !important;
                line-height: 1.25 !important;
                vertical-align: top !important;
            }

            .audit-table th:nth-child(1),
            .audit-table td:nth-child(1) { width: 14% !important; }

            .audit-table th:nth-child(2),
            .audit-table td:nth-child(2) { width: 19% !important; }

            .audit-table th:nth-child(3),
            .audit-table td:nth-child(3) { width: 14% !important; }

            .audit-table th:nth-child(4),
            .audit-table td:nth-child(4) { width: 9% !important; }

            .audit-table th:nth-child(5),
            .audit-table td:nth-child(5) { width: 14% !important; word-break: break-word !important; }

            .audit-table th:nth-child(6),
            .audit-table td:nth-child(6) { width: 30% !important; }

            .audit-pre {
                max-height: none !important;
                overflow: visible !important;
                white-space: pre-wrap !important;
                word-break: break-word !important;
                font-size: 0.5625rem !important;
                line-height: 1.2 !important;
            }
        }
    </style>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="hidden audit-print-title">
                <h1 class="text-2xl font-bold text-gray-900">Audit Logs</h1>
                <p class="text-sm text-gray-600 mt-1">
                    Action: {{ $selectedAction !== '' ? ($actionLabels[$selectedAction] ?? $selectedAction) : 'All' }},
                    Date: {{ $dateFrom !== '' ? $dateFrom : 'Any' }} to {{ $dateTo !== '' ? $dateTo : 'Any' }}
                </p>
            </div>

            @if (! $isPrint)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 print:hidden">
                    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                        <div class="md:col-span-2">
                            <x-input-label for="search" :value="__('Search')" />
                            <x-text-input id="search" name="search" type="text" class="mt-1 block w-full" :value="$search" placeholder="Action, user, path, IP" />
                        </div>
                        <div>
                            <x-input-label for="action" :value="__('Action')" />
                            <select id="action" name="action" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">All actions</option>
                                @foreach ($actions as $action)
                                    <option value="{{ $action }}" @selected($selectedAction === $action)>{{ $actionLabels[$action] ?? $action }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="date_from" :value="__('From Date')" />
                            <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full" :value="$dateFrom" />
                        </div>
                        <div>
                            <x-input-label for="date_to" :value="__('To Date')" />
                            <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full" :value="$dateTo" />
                        </div>
                        <div class="flex gap-2">
                            <x-primary-button>Filter</x-primary-button>
                            <a href="{{ route('admin.audit-logs.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Clear</a>
                        </div>
                    </form>
                </div>
            @else
                <div class="text-sm text-gray-600">
                    <span class="font-semibold">Printed filters:</span>
                    Action: <span class="font-semibold">{{ $selectedAction !== '' ? ($actionLabels[$selectedAction] ?? $selectedAction) : 'All' }}</span>,
                    Date: <span class="font-semibold">{{ $dateFrom !== '' ? $dateFrom : 'Any' }}</span> to <span class="font-semibold">{{ $dateTo !== '' ? $dateTo : 'Any' }}</span>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto audit-table-wrap">
                    <table class="min-w-full divide-y divide-gray-200 audit-table">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Time</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Actor</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Action</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Resource</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Path</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($logs as $log)
                                <tr class="align-top">
                                    <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        <p class="font-semibold text-gray-900">{{ $log->actor?->name ?? 'System' }}</p>
                                        <p class="text-xs text-gray-500">{{ $log->actor?->email ?? '-' }}</p>
                                        <p class="text-xs text-gray-500">{{ $log->ip_address ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm"><span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ $actionLabels[$log->action] ?? $log->action }}</span></td>
                                    <td class="px-4 py-3 text-xs text-gray-600">
                                        <p>{{ class_basename((string) $log->auditable_type) ?: '-' }}</p>
                                        <p>#{{ $log->auditable_id ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600">
                                        <p>{{ $log->request_method ?? '-' }}</p>
                                        <p class="break-all">/{{ $log->request_path ?? '' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-700">
                                        @if (! empty($log->metadata))
                                            <pre class="whitespace-pre-wrap break-words text-xs text-gray-600 audit-pre">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">No audit logs found for selected filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (! $isPrint)
                    <div class="border-t border-gray-200 px-4 py-3">{{ $logs->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    @if ($isPrint)
        <script>
            window.addEventListener('load', () => window.print());
        </script>
    @endif
</x-app-layout>

