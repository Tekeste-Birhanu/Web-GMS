<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Customer Testimonials') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-3">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if (session('status') === 'testimonial-approved')
                        <div
                            x-data="{ show: true }"
                            x-show="show"
                            x-transition
                            x-init="setTimeout(() => show = false, 3000)"
                            class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700"
                        >
                            {{ __('Testimonial approved and published.') }}
                        </div>
                    @endif

                    @if (session('status') === 'testimonial-removed')
                        <div
                            x-data="{ show: true }"
                            x-show="show"
                            x-transition
                            x-init="setTimeout(() => show = false, 3000)"
                            class="mb-4 rounded-md bg-amber-50 p-3 text-sm text-amber-700"
                        >
                            {{ __('Testimonial removed from homepage.') }}
                        </div>
                    @endif

                    @if ($errors->has('testimonial'))
                        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
                            {{ $errors->first('testimonial') }}
                        </div>
                    @endif

                    <div class="mb-5">
                        <p class="text-sm text-gray-600">{{ __('Approve customer feedback comments to publish them on the homepage.') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-[640px] w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Request') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Customer') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Rating') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Comment') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Status') }}</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($feedbackItems as $feedback)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3">
                                            <a href="{{ route('service-requests.show', $feedback->serviceRequest) }}" class="font-semibold text-teal-600 hover:text-teal-800">
                                                #{{ $feedback->service_request_id }}
                                            </a>
                                            <p class="text-xs text-gray-500">{{ $feedback->serviceRequest?->vehicle_plate ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-2">
                                                @if ($feedback->customer?->profile_photo_path)
                                                    <img src="{{ asset('storage/'.$feedback->customer->profile_photo_path) }}" alt="{{ $feedback->customer->name }}" class="h-8 w-8 rounded-full object-cover border border-gray-200">
                                                @else
                                                    <div class="h-8 w-8 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-xs font-semibold text-gray-500">{{ strtoupper(substr($feedback->customer?->name ?? '-', 0, 1)) }}</div>
                                                @endif
                                                <span class="text-sm text-gray-900">{{ $feedback->customer?->name ?? '-' }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-1">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    @if ($i <= $feedback->rating)
                                                        <svg class="h-4 w-4 text-amber-400 fill-current" viewBox="0 0 20 20">
                                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                        </svg>
                                                    @else
                                                        <svg class="h-4 w-4 text-gray-300 fill-current" viewBox="0 0 20 20">
                                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                        </svg>
                                                    @endif
                                                @endfor
                                                <span class="text-xs text-gray-500 ml-1">{{ $feedback->rating }}/5</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="max-w-xs">
                                                <p class="text-sm text-gray-900 line-clamp-3">{{ $feedback->comment }}</p>
                                                <p class="text-xs text-gray-500 mt-1">{{ optional($feedback->submitted_at)->format('Y-m-d H:i') ?? optional($feedback->created_at)->format('Y-m-d H:i') }}</p>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $feedback->is_homepage_approved ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700' }}">
                                                {{ $feedback->is_homepage_approved ? 'Approved' : 'Pending' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            @if ($feedback->is_homepage_approved)
                                                <form method="POST" action="{{ route('admin.testimonials.unapprove', $feedback) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-sm font-semibold text-amber-600 hover:text-amber-700">
                                                        Remove
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.testimonials.approve', $feedback) }}" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-sm font-semibold text-green-600 hover:text-green-700">
                                                        Approve
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                                            {{ __('No feedback comments available for moderation yet.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $feedbackItems->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
