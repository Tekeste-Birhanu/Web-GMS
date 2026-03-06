<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Notifications') }}</h2>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <x-secondary-button type="submit">{{ __('Mark All Read') }}</x-secondary-button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @if (session('status') === 'notifications-read')
                <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ __('All notifications marked as read.') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 space-y-3">
                    @forelse ($notifications as $notification)
                        @php
                            $title = $notification->data['title'] ?? __('Notification');
                            $message = $notification->data['message'] ?? '';

                            if (! empty($notification->data['title_key'])) {
                                $title = __($notification->data['title_key']);
                            }

                            if (! empty($notification->data['message_key'])) {
                                $message = __($notification->data['message_key'], $notification->data['message_params'] ?? []);
                            }
                        @endphp
                        <a href="{{ $notification->data['url'] ?? '#' }}" class="block rounded-md border p-4 {{ $notification->read_at ? 'border-gray-200 bg-white' : 'border-indigo-200 bg-indigo-50' }}">
                            <p class="font-semibold text-gray-800">{{ $title }}</p>
                            <p class="text-sm text-gray-700 mt-1">{{ $message }}</p>
                            <p class="text-xs text-gray-500 mt-2">{{ $notification->created_at->diffForHumans() }}</p>
                        </a>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('No notifications yet.') }}</p>
                    @endforelse

                    <div class="pt-2">{{ $notifications->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

