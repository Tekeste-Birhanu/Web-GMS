<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Audit Logs</h2>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.audit-logs.export', request()->query()) }}"
                    class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Export CSV
                </a>
            </div>
        </div>
    </x-slot>


    <div class="py-3">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex flex-wrap items-end gap-4">
                        <div>
                            <x-input-label for="action" :value="__('Action Type')" />
                            <select id="action" name="action" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                <option value="">All actions</option>
                                @foreach ($actions as $action)
                                    <option value="{{ $action }}" @selected($selectedAction === $action)>{{ $actionLabels[$action] ?? $action }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="date_range" :value="__('Date Range')" />
                            <div class="mt-1 flex gap-2">
                                <input id="date_from" name="date_from" type="date" class="w-32 rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $dateFrom }}" />
                                <input id="date_to" name="date_to" type="date" class="w-32 rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $dateTo }}" />
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <x-primary-button>Apply Filters</x-primary-button>
                            <a href="{{ route('admin.audit-logs.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                                Reset
                            </a>
                        </div>
                        @if($selectedAction || $dateFrom || $dateTo)
                            <div class="text-sm text-gray-500">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-teal-100 text-teal-800">
                                    {{ collect([$selectedAction ? $actionLabels[$selectedAction] ?? $selectedAction : null, $dateFrom, $dateTo])->filter()->count() }} filter(s) active
                                </span>
                            </div>
                        @endif
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto audit-table-wrap">
                    <table class="min-w-[800px] w-full divide-y divide-gray-200 audit-table">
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
                <div class="border-t border-gray-200 px-4 py-3">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>

</x-app-layout>

