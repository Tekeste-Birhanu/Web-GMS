@php
    $user = auth()->user();
    $unreadNotificationsCount = $user?->unreadNotifications()->count() ?? 0;

    $homeRoute = in_array($user->role, ['customer'], true)
        ? route('service-requests.index')
        : route('dashboard');

    $links = [];

    if ($user->role !== 'customer') {
        $links[] = [
            'label' => __('Dashboard'),
            'href' => route('dashboard'),
            'patterns' => ['dashboard'],
        ];
    }

    if ($user->role === 'admin') {
        $links[] = [
            'label' => __('User Management'),
            'href' => route('admin.users.index'),
            'patterns' => ['admin.users.*'],
        ];
    }

    if (in_array($user->role, ['customer', 'receptionist', 'chief_mechanic', 'mechanic'], true)) {
        $links[] = [
            'label' => __('Service Requests'),
            'href' => route('service-requests.index'),
            'patterns' => ['service-requests.*'],
        ];
    }

    if ($user->role === 'admin') {
        $links[] = [
            'label' => __('Reports'),
            'href' => route('reports.index'),
            'patterns' => ['reports.*'],
        ];
    }

    if ($user->role === 'receptionist') {
        $links[] = [
            'label' => __('Approvals'),
            'href' => route('approvals.index'),
            'patterns' => ['approvals.*'],
        ];
    }

    if ($user->role === 'customer') {
        $links[] = [
            'label' => __('Vehicles'),
            'href' => route('vehicles.index'),
            'patterns' => ['vehicles.*'],
        ];
    }

    if ($user->role === 'inventory_manager') {
        $links[] = [
            'label' => __('Inventory'),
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
            'label' => __('Pending Part Requests'),
            'href' => route('inventory.requests'),
            'patterns' => ['inventory.requests', 'inventory.part-requests.*'],
        ];
    }

    $links[] = [
        'label' => __('Notifications'),
        'href' => route('notifications.index'),
        'patterns' => ['notifications.*'],
        'badge' => $unreadNotificationsCount > 0 ? (string) $unreadNotificationsCount : null,
    ];

    if ($user->role === 'admin') {
        $links[] = [
            'label' => __('Audit Logs'),
            'href' => route('admin.audit-logs.index'),
            'patterns' => ['admin.audit-logs.*'],
        ];
    }

    $isActive = static fn(array $patterns): bool => collect($patterns)->contains(static fn(string $pattern): bool => request()->routeIs($pattern));
@endphp

<nav x-data="{ open: false }" class="print:hidden">
    <div class="lg:hidden border-b border-gray-200 bg-white">
        <div class="flex h-16 items-center justify-between px-4 sm:px-6">
            <a href="{{ $homeRoute }}" class="flex items-center gap-2">
                <x-application-logo class="h-9 w-auto fill-current text-gray-800" />
                <span class="text-sm font-semibold text-gray-800">Web-GMS</span>
            </a>

            <button @click="open = true" class="inline-flex items-center justify-center rounded-md border border-gray-300 p-2 text-gray-700 hover:bg-gray-50" aria-label="{{ __('Open menu') }}">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <div class="fixed inset-0 z-40 lg:hidden" x-show="open" x-cloak>
        <div class="absolute inset-0 bg-black/40" @click="open = false"></div>
        <aside class="absolute left-0 top-0 h-full w-72 bg-white shadow-xl">
            <div class="flex h-16 items-center justify-between border-b border-gray-200 px-4">
                <a href="{{ $homeRoute }}" class="flex items-center gap-2">
                    <x-application-logo class="h-9 w-auto fill-current text-gray-800" />
                    <span class="text-sm font-semibold text-gray-800">Web-GMS</span>
                </a>
                <button @click="open = false" class="rounded-md border border-gray-300 p-2 text-gray-700" aria-label="{{ __('Close menu') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="h-[calc(100%-4rem)] overflow-y-auto px-3 py-4">
                <div class="space-y-1">
                    @foreach ($links as $link)
                        @php $active = $isActive($link['patterns']); @endphp
                        <a href="{{ $link['href'] }}" class="flex items-center justify-between rounded-md px-3 py-2 text-sm font-medium {{ $active ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                            <span>{{ $link['label'] }}</span>
                            @if (! empty($link['badge']))
                                <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">{{ $link['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                <div class="mt-6 border-t border-gray-200 pt-4">
                    <div class="flex items-center gap-3">
                        @if ($user->profile_photo_path)
                            <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-10 w-10 rounded-full object-cover border border-gray-200">
                        @else
                            <div class="h-10 w-10 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-sm font-semibold text-gray-500">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                        @endif
                        <div>
                            <p class="text-sm font-semibold text-gray-800">{{ $user->name }}</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center justify-between rounded-md border border-gray-200 px-3 py-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Language') }}</span>
                        <div class="flex items-center gap-1">
                            <form method="POST" action="{{ route('locale.switch') }}">
                                @csrf
                                <input type="hidden" name="locale" value="en">
                                <button type="submit" class="rounded px-2 py-1 text-xs font-semibold {{ app()->getLocale() === 'en' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">EN</button>
                            </form>
                            <form method="POST" action="{{ route('locale.switch') }}">
                                @csrf
                                <input type="hidden" name="locale" value="am">
                                <button type="submit" class="rounded px-2 py-1 text-xs font-semibold {{ app()->getLocale() === 'am' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">አማ</button>
                            </form>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="mt-3 block rounded-md px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">{{ __('Profile') }}</a>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                        @csrf
                        <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-rose-700 hover:bg-rose-50">{{ __('Log Out') }}</button>
                    </form>
                </div>
            </div>
        </aside>
    </div>

    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-gray-200 bg-white lg:flex lg:flex-col">
        <div class="flex h-16 items-center gap-2 border-b border-gray-200 px-4">
            <a href="{{ $homeRoute }}" class="flex items-center gap-2">
                <x-application-logo class="h-9 w-auto fill-current text-gray-800" />
                <span class="text-sm font-semibold text-gray-800">Web-GMS</span>
            </a>
        </div>

        <div class="flex-1 overflow-y-auto px-3 py-4">
            <div class="space-y-1">
                @foreach ($links as $link)
                    @php $active = $isActive($link['patterns']); @endphp
                    <a href="{{ $link['href'] }}" class="flex items-center justify-between rounded-md px-3 py-2 text-sm font-medium {{ $active ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                        <span>{{ $link['label'] }}</span>
                        @if (! empty($link['badge']))
                            <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">{{ $link['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        <div class="border-t border-gray-200 p-4">
            <div class="flex items-center gap-3">
                @if ($user->profile_photo_path)
                    <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-10 w-10 rounded-full object-cover border border-gray-200">
                @else
                    <div class="h-10 w-10 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-sm font-semibold text-gray-500">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                @endif
                <div>
                    <p class="text-sm font-semibold text-gray-800">{{ $user->name }}</p>
                </div>
            </div>

            <div class="mt-3 flex items-center justify-between rounded-md border border-gray-200 px-3 py-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Language') }}</span>
                <div class="flex items-center gap-1">
                    <form method="POST" action="{{ route('locale.switch') }}">
                        @csrf
                        <input type="hidden" name="locale" value="en">
                        <button type="submit" class="rounded px-2 py-1 text-xs font-semibold {{ app()->getLocale() === 'en' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">EN</button>
                    </form>
                    <form method="POST" action="{{ route('locale.switch') }}">
                        @csrf
                        <input type="hidden" name="locale" value="am">
                        <button type="submit" class="rounded px-2 py-1 text-xs font-semibold {{ app()->getLocale() === 'am' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">አማ</button>
                    </form>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="mt-3 block rounded-md px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">{{ __('Profile') }}</a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-rose-700 hover:bg-rose-50">{{ __('Log Out') }}</button>
            </form>
        </div>
    </aside>
</nav>

