<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Audit Logs</h2>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.audit-logs.export', request()->query()) }}"
                    class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Export Excel
                </a>
            </div>
        </div>
    </x-slot>


    <div class="py-5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            <div class="bg-white shadow-sm ring-1 ring-gray-100 sm:rounded-lg shrink-0 border-t-2 border-t-teal-500/80 overflow-hidden flex flex-col">
                <div class="p-5">
                    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-end">
                            <div class="lg:col-span-4">
                                <x-input-label for="q" :value="__('Search')" />
                                <div class="mt-1 relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15z" />
                                        </svg>
                                    </span>
                                    <input id="q" name="q" type="text" class="block h-11 min-h-[44px] w-full rounded-md border-gray-300 py-0 pl-10 pr-3 leading-tight shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $search }}" placeholder="Search by IP, name, email, action, path, or method" />
                                </div>
                            </div>
                            <div class="lg:col-span-2">
                                <x-input-label for="action" :value="__('Action Type')" />
                                <select id="action" name="action" class="mt-1 block h-11 min-h-[44px] w-full rounded-md border-gray-300 py-0 leading-tight shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                    <option value="">All actions</option>
                                    @foreach ($actions as $action)
                                        <option value="{{ $action }}" @selected($selectedAction === $action)>{{ $actionLabels[$action] ?? $action }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="lg:col-span-4">
                                <x-input-label for="date_from" :value="__('Date Range')" />
                                <div class="mt-1 grid grid-cols-1 gap-2 sm:grid-cols-[1fr_auto_1fr] sm:items-center">
                                    <div class="sm:max-w-[165px]">
                                        <input id="date_from" name="date_from" type="date" class="audit-date-input h-11 min-h-[44px] w-full rounded-md border-gray-300 bg-white py-0 leading-tight shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $dateFrom }}" placeholder="From date" aria-label="From date" />
                                    </div>
                                    <span class="hidden sm:inline-flex h-11 items-center justify-center px-1 text-xs text-gray-400">to</span>
                                    <div class="sm:max-w-[165px]">
                                        <input id="date_to" name="date_to" type="date" class="audit-date-input h-11 min-h-[44px] w-full rounded-md border-gray-300 bg-white py-0 leading-tight shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $dateTo }}" placeholder="To date" aria-label="To date" />
                                    </div>
                                </div>
                            </div>
                            <div class="lg:col-span-2">
                                <x-input-label :value="__('Actions')" class="invisible select-none" />
                                <div class="mt-1 flex items-center gap-2">
                                    <x-primary-button class="h-11 px-5 py-0 leading-tight">Apply</x-primary-button>
                                    <a href="{{ route('admin.audit-logs.index') }}" class="inline-flex h-11 items-center rounded-md border border-gray-200 bg-white px-4 text-sm font-medium text-gray-600 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                                        <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                        </svg>
                                        Reset
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-3">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($selectedAction)
                                    <span class="inline-flex items-center rounded-full bg-teal-100 px-3 py-1 text-xs font-medium text-teal-800">Action: {{ $actionLabels[$selectedAction] ?? $selectedAction }}</span>
                                @endif
                                @if($dateFrom || $dateTo)
                                    <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-medium text-indigo-800">
                                        Date:
                                        {{ $dateFrom ?: 'Any' }}
                                        to
                                        {{ $dateTo ?: 'Any' }}
                                    </span>
                                @endif
                                @if($search)
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800">Search: {{ $search }}</span>
                                @endif
                                @if(! ($selectedAction || $dateFrom || $dateTo || $search))
                                    <span class="text-xs text-gray-500">No active filters</span>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
                <div class="border-t border-gray-100"></div>
                <div class="overflow-auto audit-table-wrap flex-1 min-h-0 px-5">
                    <table class="min-w-[800px] w-full divide-y divide-gray-200 audit-table">
                        <thead class="bg-gray-50/90">
                            <tr>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Time</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Actor</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Resource</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Path</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($logs as $log)
                                @php
                                    $actionBadgeClasses = match ($log->action) {
                                        'login', 'logout', 'created' => 'bg-emerald-100 text-emerald-700',
                                        'updated' => 'bg-blue-100 text-blue-700',
                                        'deleted', 'security_alert' => 'bg-rose-100 text-rose-700',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                    $detailPayload = [
                                        'time' => $log->created_at?->format('Y-m-d H:i:s'),
                                        'actor_name' => $log->actor?->name ?? 'System',
                                        'actor_email' => $log->actor?->email ?? '-',
                                        'ip' => $log->ip_address ?? '-',
                                        'action' => $actionLabels[$log->action] ?? $log->action,
                                        'action_key' => $log->action,
                                        'resource' => class_basename((string) $log->auditable_type) ?: '-',
                                        'resource_id' => $log->auditable_id ?? '-',
                                        'method' => $log->request_method ?? '-',
                                        'path' => '/'.($log->request_path ?? ''),
                                        'metadata' => ! empty($log->metadata)
                                            ? json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                                            : 'No metadata',
                                    ];
                                @endphp
                                <tr class="align-top odd:bg-white even:bg-gray-50/30 hover:bg-teal-50/30 transition-colors">
                                    <td class="px-4 py-2.5 text-xs text-gray-600 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td class="px-4 py-2.5 text-xs text-gray-700 leading-4">
                                        <p class="font-semibold text-gray-900">{{ $log->actor?->name ?? 'System' }}</p>
                                        <p class="text-xs text-gray-500">
                                            {{ $log->actor?->email ?? '-' }} <span aria-hidden="true">•</span> {{ $log->ip_address ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $actionBadgeClasses }}">{{ $actionLabels[$log->action] ?? $log->action }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-gray-600 leading-4">
                                        <p>{{ class_basename((string) $log->auditable_type) ?: '-' }}</p>
                                        <p>#{{ $log->auditable_id ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-gray-600 leading-4">
                                        <p class="font-medium text-gray-700">{{ $log->request_method ?? '-' }}</p>
                                        <p class="max-w-[20rem] truncate text-gray-500">/{{ $log->request_path ?? '' }}</p>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-gray-700">
                                        <button
                                            type="button"
                                            data-open-audit-detail
                                            data-detail='@json($detailPayload)'
                                            class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                        >
                                            View
                                        </button>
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
                <div class="border-t border-gray-100 bg-gray-50/60 px-5 py-3 shrink-0 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs text-gray-500">
                        {{ $logs->currentPage() }}/{{ $logs->lastPage() }} ({{ $logs->total() }} logs)
                    </p>
                    <div class="flex items-center gap-2">
                        @if ($logs->onFirstPage())
                            <span class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-400 cursor-not-allowed bg-white">
                                Previous
                            </span>
                        @else
                            <a href="{{ $logs->previousPageUrl() }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                Previous
                            </a>
                        @endif

                        @if ($logs->hasMorePages())
                            <a href="{{ $logs->nextPageUrl() }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                Next
                            </a>
                        @else
                            <span class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-400 cursor-not-allowed bg-white">
                                Next
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div id="audit-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4" aria-hidden="true">
            <div class="w-full max-w-3xl rounded-lg bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                    <h3 class="text-sm font-semibold text-gray-900">Audit Log Details</h3>
                    <button type="button" data-close-audit-detail class="text-gray-500 hover:text-gray-700">Close</button>
                </div>
                <div class="max-h-[70vh] overflow-auto p-4 text-sm text-gray-700">
                    <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">Time</dt><dd class="mt-1" data-detail-time></dd></div>
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">Action</dt><dd class="mt-1" data-detail-action></dd></div>
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">Actor</dt><dd class="mt-1" data-detail-actor-name></dd></div>
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">Email</dt><dd class="mt-1" data-detail-actor-email></dd></div>
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">IP</dt><dd class="mt-1" data-detail-ip></dd></div>
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">Action Key</dt><dd class="mt-1" data-detail-action-key></dd></div>
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">Resource</dt><dd class="mt-1"><span data-detail-resource></span> #<span data-detail-resource-id></span></dd></div>
                        <div><dt class="text-xs uppercase tracking-wide text-gray-500">Path</dt><dd class="mt-1"><span data-detail-method></span> <span data-detail-path></span></dd></div>
                    </dl>
                    <div class="mt-4">
                        <h4 class="text-xs uppercase tracking-wide text-gray-500">Metadata</h4>
                        <pre class="mt-1 whitespace-pre-wrap break-words rounded-md bg-gray-50 p-3 text-xs text-gray-700" data-detail-metadata></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .audit-date-input {
            height: 44px;
            min-height: 44px;
        }
    </style>

    <script>
        (() => {
            const modal = document.getElementById('audit-detail-modal');
            if (!modal) return;

            const fields = {
                time: modal.querySelector('[data-detail-time]'),
                action: modal.querySelector('[data-detail-action]'),
                actorName: modal.querySelector('[data-detail-actor-name]'),
                actorEmail: modal.querySelector('[data-detail-actor-email]'),
                ip: modal.querySelector('[data-detail-ip]'),
                actionKey: modal.querySelector('[data-detail-action-key]'),
                resource: modal.querySelector('[data-detail-resource]'),
                resourceId: modal.querySelector('[data-detail-resource-id]'),
                method: modal.querySelector('[data-detail-method]'),
                path: modal.querySelector('[data-detail-path]'),
                metadata: modal.querySelector('[data-detail-metadata]'),
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
            };

            const openModal = (detail) => {
                fields.time.textContent = detail.time ?? '';
                fields.action.textContent = detail.action ?? '';
                fields.actorName.textContent = detail.actor_name ?? '';
                fields.actorEmail.textContent = detail.actor_email ?? '';
                fields.ip.textContent = detail.ip ?? '';
                fields.actionKey.textContent = detail.action_key ?? '';
                fields.resource.textContent = detail.resource ?? '';
                fields.resourceId.textContent = detail.resource_id ?? '';
                fields.method.textContent = detail.method ?? '';
                fields.path.textContent = detail.path ?? '';
                fields.metadata.textContent = detail.metadata ?? '';

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
            };

            document.querySelectorAll('[data-open-audit-detail]').forEach((button) => {
                button.addEventListener('click', () => {
                    try {
                        const detail = JSON.parse(button.dataset.detail ?? '{}');
                        openModal(detail);
                    } catch {
                        openModal({});
                    }
                });
            });

            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            modal.querySelectorAll('[data-close-audit-detail]').forEach((button) => {
                button.addEventListener('click', closeModal);
            });

            window.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>

</x-app-layout>

