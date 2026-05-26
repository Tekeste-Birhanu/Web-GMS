<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Details - {{ $user->name }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .print-card { box-shadow: none !important; border: 1px solid #e5e7eb; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900">
    <div class="mx-auto max-w-4xl p-6">
        <div class="mb-4 flex items-center justify-between no-print">
            <a href="{{ route('admin.users.show', $user) }}" class="text-sm font-semibold text-teal-600 hover:text-teal-800">{{ __('Back') }}</a>
            <button onclick="window.print()" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">{{ __('Print') }}</button>
        </div>

        <div class="print-card rounded-lg bg-white p-6 md:p-8 shadow-sm">
            <div class="mb-6 border-b border-gray-200 pb-4">
                <h1 class="text-2xl font-semibold">{{ __('User Details') }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ __('Printed by') }} {{ $printedBy->name }} {{ __('on') }} {{ $printedAt->format('Y-m-d H:i') }}</p>
            </div>

            <div class="grid gap-6 md:grid-cols-[220px_1fr]">
                <div>
                    @if ($user->profile_photo_path)
                        <div class="h-52 w-52 rounded-md border border-gray-200 bg-gray-50 p-1">
                            <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-full w-full rounded object-contain">
                        </div>
                    @else
                        <div class="h-52 w-52 rounded-md bg-gray-100 border border-gray-200 flex items-center justify-center text-5xl font-semibold text-gray-500">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Name') }}</p>
                        <p class="mt-1 text-lg font-semibold">{{ $user->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Email') }}</p>
                        <p class="mt-1">{{ $user->email }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Phone') }}</p>
                        <p class="mt-1">{{ $user->phone ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Role') }}</p>
                        <p class="mt-1">{{ str_replace('_', ' ', ucfirst($user->role)) }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Status') }}</p>
                        <p class="mt-1">{{ $user->is_active ? __('Active') : __('Inactive') }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Address') }}</p>
                        <p class="mt-1">{{ $user->address ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Created') }}</p>
                        <p class="mt-1">{{ optional($user->created_at)->format('Y-m-d H:i') }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Last Updated') }}</p>
                        <p class="mt-1">{{ optional($user->updated_at)->format('Y-m-d H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
