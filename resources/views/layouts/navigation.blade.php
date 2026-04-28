@php
    $user = auth()->user();
    $unreadNotificationsCount = $user?->unreadNotifications()->count() ?? 0;

    // For admins show pending testimonial (feedback) count as a badge on Reviews
    $unapprovedFeedbackCount = 0;
    if ($user?->role === 'admin') {
        $unapprovedFeedbackCount = (int) \App\Models\ServiceRequestFeedback::query()
            ->where('is_homepage_approved', false)
            ->count();
    }

    $homeRoute = route('dashboard');

    $links = [];

    $links[] = [
        'label' => __('Dashboard'),
        'icon' => 'dashboard',
        'href' => route('dashboard'),
        'patterns' => ['dashboard'],
    ];

    if ($user->role === 'admin') {
        $links[] = [
            'label' => __('Users'),
            'icon' => 'users',
            'href' => route('admin.users.index'),
            'patterns' => ['admin.users.*'],
        ];
    }

    if (in_array($user->role, ['customer', 'receptionist', 'chief_mechanic', 'mechanic'], true)) {
        $links[] = [
            'label' => __('Requests'),
            'icon' => 'work-orders',
            'href' => route('service-requests.index'),
            'patterns' => ['service-requests.*'],
        ];
    }

    if ($user->role === 'admin') {
        $links[] = [
            'label' => __('Reports'),
            'icon' => 'reports',
            'href' => route('reports.index'),
            'patterns' => ['reports.*'],
        ];
        $links[] = [
            'label' => __('Reviews'),
            'icon' => 'reviews',
            'href' => route('admin.testimonials.index'),
            'patterns' => ['admin.testimonials.*'],
            'badge' => $unapprovedFeedbackCount > 0 ? (string) $unapprovedFeedbackCount : null,
        ];
    }

    if ($user->role === 'receptionist') {
        $links[] = [
            'label' => __('Approvals'),
            'icon' => 'approvals',
            'href' => route('approvals.index'),
            'patterns' => ['approvals.*'],
        ];
    }

    if ($user->role === 'customer') {
        $links[] = [
            'label' => __('Vehicles'),
            'icon' => 'vehicles',
            'href' => route('vehicles.index'),
            'patterns' => ['vehicles.*'],
        ];
    }

    if ($user->role === 'inventory_manager') {
        $links[] = [
            'label' => __('Inventory'),
            'icon' => 'inventory',
            'href' => route('inventory.index'),
            'patterns' => [
                'inventory.index',
                'inventory.create',
                'inventory.store',
                'inventory.edit',
                'inventory.update',
                'inventory.toggle-status',
                'inventory.ledger',
            ],
        ];
        $links[] = [
            'label' => __('Part Requests'),
            'icon' => 'part-requests',
            'href' => route('inventory.requests'),
            'patterns' => ['inventory.requests', 'inventory.part-requests.*'],
        ];
    }

    if ($user->role === 'admin') {
        $links[] = [
            'label' => __('Website'),
            'icon' => 'homepage',
            'href' => route('admin.website.homepage.edit'),
            'patterns' => ['admin.website.homepage.*'],
        ];
        $links[] = [
            'label' => __('Audit Logs'),
            'icon' => 'audit-logs',
            'href' => route('admin.audit-logs.index'),
            'patterns' => ['admin.audit-logs.*'],
        ];
    }

    $links[] = [
        'label' => __('Notifications'),
        'icon' => 'notifications',
        'href' => route('notifications.index'),
        'patterns' => ['notifications.*'],
        'badge' => $unreadNotificationsCount > 0 ? (string) $unreadNotificationsCount : null,
    ];

    // Reorder links to preferred sequence without removing any entries.
    // Use role-specific preferred orders so each role sees the most relevant items first.
    if ($user?->role === 'admin') {
        $desiredOrder = ['dashboard', 'users', 'reports', 'audit-logs', 'homepage', 'reviews', 'notifications'];
    } elseif ($user?->role === 'receptionist') {
        // Receptionist: focus on requests, approvals, and notifications
        $desiredOrder = ['dashboard', 'work-orders', 'approvals', 'notifications', 'vehicles', 'inventory', 'part-requests'];
    } elseif ($user?->role === 'customer') {
        // Customer: focus on their requests, vehicles and notifications
        $desiredOrder = ['dashboard', 'work-orders', 'vehicles', 'notifications', 'homepage', 'reviews'];
    } elseif ($user?->role === 'inventory_manager') {
        // Inventory manager: prioritize inventory and part requests
        $desiredOrder = ['dashboard', 'inventory', 'part-requests', 'work-orders', 'notifications', 'reports', 'audit-logs'];
    } else {
        // Default ordering for other roles
        $desiredOrder = ['dashboard', 'work-orders', 'notifications', 'vehicles', 'inventory', 'part-requests', 'homepage', 'reports', 'audit-logs', 'reviews'];
    }
    $ordered = [];
    foreach ($desiredOrder as $name) {
        foreach ($links as $i => $link) {
            if (($link['icon'] ?? '') === $name) {
                $ordered[] = $link;
                unset($links[$i]);
                break;
            }
        }
    }
    // Append any links not explicitly listed in desiredOrder
    foreach ($links as $link) {
        $ordered[] = $link;
    }
    $links = array_values($ordered);

    $isActive = static fn(array $patterns): bool => collect($patterns)->contains(static fn(string $pattern): bool => request()->routeIs($pattern));

    $icon = static function (string $name): string {
        return match ($name) {
            'dashboard' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></svg>',
            'users' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="3.5"/><path d="M20 8v6"/><path d="M23 11h-6"/></svg>',
            'work-orders' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M8 3h8"/><path d="M9 3v3"/><path d="M15 3v3"/><rect x="4" y="6" width="16" height="15" rx="2"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>',
            'reports' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 20h16"/><path d="M7 16v-5"/><path d="M12 16V8"/><path d="M17 16v-9"/></svg>',
            'reviews' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 3.5l2.7 5.47 6.03.88-4.36 4.25 1.03 6-5.4-2.84-5.4 2.84 1.03-6-4.36-4.25 6.03-.88L12 3.5z"/></svg>',
            'approvals' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8"/><path d="M8 12h5"/><path d="M9 17l2 2 4-4"/></svg>',
            'vehicles' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 13l2-5h14l2 5"/><rect x="3" y="13" width="18" height="6" rx="2"/><circle cx="7.5" cy="19" r="1.5"/><circle cx="16.5" cy="19" r="1.5"/></svg>',
            'inventory' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 8l9-5 9 5-9 5-9-5z"/><path d="M3 8v8l9 5 9-5V8"/></svg>',
            'part-requests' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.4 10.5a1 1 0 0 0 1 .8h9.4a1 1 0 0 0 1-.78L21 8H7"/></svg>',
            'homepage' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/></svg>',
            'audit-logs' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6"/><path d="M10 17h6"/></svg>',
            'notifications' => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M15 18H5a2 2 0 0 1-2-2v-1a5 5 0 0 0 2-4V9a7 7 0 1 1 14 0v2a5 5 0 0 0 2 4v1a2 2 0 0 1-2 2h-4"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>',
            default => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="8"/></svg>',
        };
    };
@endphp

<nav x-data="{ open: false }" class="print:hidden">
    <div class="lg:hidden border-b border-slate-200/90 shell-surface backdrop-blur supports-[backdrop-filter]:bg-white/75">
        <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ $homeRoute }}" class="flex min-w-0 flex-1 items-center gap-2" aria-label="{{ $brandName }}">
                <x-application-logo class="h-6 w-auto shrink-0 sm:h-8" />
                <span class="truncate text-[0.95rem] font-bold tracking-tight text-slate-900">{{ $brandName }}</span>
            </a>

            <div class="flex shrink-0 items-center gap-2">
                <button type="button" @click="open = true" class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white p-2 text-slate-700 shadow-sm hover:bg-slate-100" aria-label="{{ __('Open menu') }}">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div class="fixed inset-0 z-40 lg:hidden" x-show="open" x-cloak>
        <div class="absolute inset-0 bg-slate-900/45" @click="open = false"></div>
        <aside class="shell-sidebar absolute left-0 top-0 h-full w-72 text-slate-100 shadow-2xl">
            <div class="flex h-20 min-h-20 items-center justify-between gap-2 border-b border-slate-500/50 px-4">
                <a href="{{ $homeRoute }}" class="flex min-w-0 flex-1 items-center gap-2">
                    <x-application-logo class="h-6 w-auto shrink-0 sm:h-8" />
                    <div class="min-w-0">
                        <span class="block truncate text-[0.98rem] font-bold tracking-tight text-slate-100 sm:text-[1.0rem]">{{ $brandName }}</span>
                    </div>
                </a>
                <button type="button" @click="open = false" class="shrink-0 rounded-md border border-slate-400/40 bg-white/10 p-2 text-slate-200" aria-label="{{ __('Close menu') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="border-b border-slate-500/45 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold uppercase tracking-[0.22em] text-slate-400">{{ __('Language') }}</span>
                    <div class="flex-shrink-0 lg:hidden">
                        @include('components.lang-switch')
                    </div>
                </div>
            </div>

            <div class="h-[calc(100%-5rem)] overflow-y-auto px-3 py-4">
                <div class="space-y-1">
                    @foreach ($links as $link)
                        @php $active = $isActive($link['patterns']); @endphp
                        <a href="{{ $link['href'] }}" class="group relative flex items-center justify-between rounded-lg px-3 py-2 text-sm font-semibold transition-all duration-150 {{ $active ? 'bg-white/10 text-slate-50 ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                            <span class="absolute left-0 top-1/2 h-6 w-1 -translate-y-1/2 rounded-r-full {{ $active ? 'bg-teal-400' : 'bg-transparent group-hover:bg-teal-400/50' }}"></span>
                            <span class="flex items-center gap-2.5 ps-2">
                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-md {{ $active ? 'bg-slate-800/85 text-teal-300' : 'text-slate-400 group-hover:bg-slate-800/70 group-hover:text-slate-100' }}">
                                    {!! $icon((string) ($link['icon'] ?? 'dashboard')) !!}
                                </span>
                                <span>{{ $link['label'] }}</span>
                            </span>
                            @if (! empty($link['badge']))
                                <span class="rounded-full bg-teal-400 px-2 py-0.5 text-xs font-bold text-teal-950">{{ $link['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                <div class="mt-4 border-t border-slate-500/45 pt-3">
                    <div class="flex items-center justify-between gap-3">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-md px-1 py-1 hover:bg-white/10">
                            @if ($user->profile_photo_path)
                                <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-10 w-10 rounded-full object-cover border border-slate-400/45" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                <div class="hidden h-10 w-10 rounded-full bg-white/10 border border-slate-400/45 flex items-center justify-center text-sm font-semibold text-slate-100">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                            @else
                                <div class="h-10 w-10 rounded-full bg-white/10 border border-slate-400/45 flex items-center justify-center text-sm font-semibold text-slate-100">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                            @endif
                            <div>
                                <p class="text-sm font-semibold text-slate-100">{{ $user->name }}</p>
                            </div>
                        </a>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-rose-300 hover:bg-rose-500/15">{{ __('Log Out') }}</button>
                    </form>
                </div>
            </div>
        </aside>
    </div>

    <aside class="shell-sidebar fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-slate-500/50 lg:flex lg:flex-col">
        <div class="flex h-20 min-h-20 items-center gap-2 border-b border-slate-500/50 px-4">
            <a href="{{ $homeRoute }}" class="flex min-w-0 flex-1 items-center gap-2">
                <x-application-logo class="h-8 w-auto shrink-0" />
                <div class="min-w-0">
                    <span class="block truncate text-[1.05rem] font-bold tracking-tight text-slate-100">{{ $brandName }}</span>
                </div>
            </a>
        </div>

        <div class="flex-1 overflow-y-auto px-3 py-4">
            <div class="space-y-1">
                @foreach ($links as $link)
                    @php $active = $isActive($link['patterns']); @endphp
                    <a href="{{ $link['href'] }}" class="group relative flex items-center justify-between rounded-lg px-3 py-2 text-sm font-semibold transition-all duration-150 {{ $active ? 'bg-white/10 text-slate-50 ring-1 ring-white/10' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span class="absolute left-0 top-1/2 h-6 w-1 -translate-y-1/2 rounded-r-full {{ $active ? 'bg-teal-400' : 'bg-transparent group-hover:bg-teal-400/50' }}"></span>
                        <span class="flex items-center gap-2.5 ps-2">
                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-md {{ $active ? 'bg-slate-800/85 text-teal-300' : 'text-slate-400 group-hover:bg-slate-800/70 group-hover:text-slate-100' }}">
                                {!! $icon((string) ($link['icon'] ?? 'dashboard')) !!}
                            </span>
                            <span>{{ $link['label'] }}</span>
                        </span>
                        @if (! empty($link['badge']))
                            <span class="rounded-full bg-teal-400 px-2 py-0.5 text-xs font-bold text-teal-950">{{ $link['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

                <div class="border-t border-slate-500/45 p-4">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-md px-1 py-1 hover:bg-white/10">
                    @if ($user->profile_photo_path)
                        <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-10 w-10 rounded-full object-cover border border-slate-400/45" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                        <div class="hidden h-10 w-10 rounded-full bg-white/10 border border-slate-400/45 flex items-center justify-center text-sm font-semibold text-slate-100">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                    @else
                        <div class="h-10 w-10 rounded-full bg-white/10 border border-slate-400/45 flex items-center justify-center text-sm font-semibold text-slate-100">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                    @endif
                    <div>
                        <p class="text-sm font-semibold text-slate-100">{{ $user->name }}</p>
                    </div>
                </a>

                <div class="flex-shrink-0 lg:hidden">
                    @include('components.lang-switch')
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-rose-300 hover:bg-rose-500/15">{{ __('Log Out') }}</button>
            </form>
        </div>
    </aside>
</nav>


