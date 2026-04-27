<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-800">{{ __('Customer Testimonials') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Approve customer feedback comments to publish them on the homepage.') }}</p>
            </div>
            <a href="{{ route('homepage') }}" target="_blank" class="inline-flex w-full items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto">
                {{ __('View Homepage') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('status') === 'testimonial-approved')
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ __('Testimonial approved and published.') }}
                </div>
            @endif

            @if (session('status') === 'testimonial-removed')
                <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    {{ __('Testimonial removed from homepage.') }}
                </div>
            @endif

            @if ($errors->has('testimonial'))
                <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first('testimonial') }}
                </div>
            @endif

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-[860px] divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Request') }}</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Customer') }}</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Rating') }}</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Comment') }}</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($feedbackItems as $feedback)
                            <tr>
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    <a href="{{ route('service-requests.show', $feedback->serviceRequest) }}" class="font-semibold text-teal-600 hover:text-teal-800">
                                        #{{ $feedback->service_request_id }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ $feedback->serviceRequest?->vehicle_plate ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $feedback->customer?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-700">{{ $feedback->rating }}/5</td>
                                <td class="px-4 py-3 text-sm text-slate-700 max-w-xl">
                                    <p class="whitespace-pre-wrap">{{ $feedback->comment }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ optional($feedback->submitted_at)->format('Y-m-d H:i') ?? optional($feedback->created_at)->format('Y-m-d H:i') }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if ($feedback->is_homepage_approved)
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">{{ __('Approved') }}</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ __('Pending') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-sm">
                                    @if ($feedback->is_homepage_approved)
                                        <form method="POST" action="{{ route('admin.testimonials.unapprove', $feedback) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                {{ __('Remove') }}
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.testimonials.approve', $feedback) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                                <button type="submit" class="inline-flex items-center rounded-md bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-700">
                                                {{ __('Approve') }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">{{ __('No feedback comments available for moderation yet.') }}</td>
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
</x-app-layout>
