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


    <div class="py-3">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <div class="bg-white shadow-sm sm:rounded-lg p-4 shrink-0">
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
                            <x-input-label for="date_from" :value="__('Date Range')" />
                            <div class="mt-1 flex flex-wrap items-end gap-2">
                                <div>
                                    <label for="date_from" class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500">From</label>
                                    <input id="date_from" name="date_from" type="date" class="h-10 w-36 rounded-md border-gray-300 bg-white shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $dateFrom }}" />
                                </div>
                                <span class="mb-2 text-xs text-gray-400">to</span>
                                <div>
                                    <label for="date_to" class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500">To</label>
                                    <input id="date_to" name="date_to" type="date" class="h-10 w-36 rounded-md border-gray-300 bg-white shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $dateTo }}" />
                                </div>
                            </div>
                        </div>
                        <div>
                            <x-input-label for="filter_by" :value="__('Filter By')" />
                            <select id="filter_by" name="filter_by" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                <option value="">Choose filter</option>
                                <option value="ip" @selected($filterBy === 'ip')>IP Address</option>
                                <option value="email" @selected($filterBy === 'email')>Email</option>
                                <option value="user" @selected($filterBy === 'user')>User</option>
                                <option value="path" @selected($filterBy === 'path')>Request Path</option>
                                <option value="action" @selected($filterBy === 'action')>Action Key</option>
                                <option value="security" @selected($filterBy === 'security')>Security Events</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="filter_value" :value="__('Value')" />
                            <input id="filter_value" name="filter_value" type="text" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm" value="{{ $filterValue }}" placeholder="Type value to search" />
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
                        @if($selectedAction || $dateFrom || $dateTo || $filterBy || $filterValue)
                            <div class="text-sm text-gray-500">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-teal-100 text-teal-800">
                                    {{ collect([$selectedAction ? $actionLabels[$selectedAction] ?? $selectedAction : null, $dateFrom, $dateTo, $filterBy && $filterValue ? $filterBy.':'.$filterValue : null])->filter()->count() }} filter(s) active
                                </span>
                            </div>
                        @endif
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg flex-1 min-h-0 flex flex-col">
                <div class="overflow-auto audit-table-wrap flex-1 min-h-0">
                    <table class="min-w-[800px] w-full divide-y divide-gray-200 audit-table">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-1.5 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Time</th>
                                <th class="px-3 py-1.5 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Actor</th>
                                <th class="px-3 py-1.5 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Action</th>
                                <th class="px-3 py-1.5 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Resource</th>
                                <th class="px-3 py-1.5 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Path</th>
                                <th class="px-3 py-1.5 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($logs as $log)
                                @php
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
                                <tr class="align-top">
                                    <td class="px-3 py-1.5 text-xs text-gray-600 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td class="px-3 py-1.5 text-xs text-gray-700 leading-4">
                                        <p class="font-semibold text-gray-900">{{ $log->actor?->name ?? 'System' }}</p>
                                        <p class="text-xs text-gray-500">
                                            {{ $log->actor?->email ?? '-' }} <span aria-hidden="true">•</span> {{ $log->ip_address ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-3 py-1.5 text-xs"><span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ $actionLabels[$log->action] ?? $log->action }}</span></td>
                                    <td class="px-3 py-1.5 text-xs text-gray-600 leading-4">
                                        <p>{{ class_basename((string) $log->auditable_type) ?: '-' }}</p>
                                        <p>#{{ $log->auditable_id ?? '-' }}</p>
                                    </td>
                                    <td class="px-3 py-1.5 text-xs text-gray-600 leading-4">
                                        <p>{{ $log->request_method ?? '-' }}</p>
                                        <p class="max-w-[18rem] truncate">/{{ $log->request_path ?? '' }}</p>
                                    </td>
                                    <td class="px-3 py-1.5 text-xs text-gray-700">
                                        <button
                                            type="button"
                                            data-open-audit-detail
                                            data-detail='@json($detailPayload)'
                                            class="inline-flex items-center rounded-md border border-gray-300 px-2 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                        >
                                            View
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-6 text-center text-sm text-gray-500">No audit logs found for selected filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-4 py-2 shrink-0 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs text-gray-500">
                        {{ $logs->currentPage() }}/{{ $logs->lastPage() }} ({{ $logs->total() }} logs)
                    </p>
                    <div class="flex items-center gap-2">
                        @if ($logs->onFirstPage())
                            <span class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-400 cursor-not-allowed">
                                Previous
                            </span>
                        @else
                            <a href="{{ $logs->previousPageUrl() }}" class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                Previous
                            </a>
                        @endif

                        @if ($logs->hasMorePages())
                            <a href="{{ $logs->nextPageUrl() }}" class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                Next
                            </a>
                        @else
                            <span class="inline-flex items-center rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-400 cursor-not-allowed">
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

