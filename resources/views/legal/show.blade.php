@extends('layouts.marketing')

@section('title', __('legal_pages.'.$page.'.title').' — '.$brandName)

@section('content')
    @php
        $prefix = 'legal_pages.'.$page;
        $sections = trans($prefix.'.sections');
        $sections = is_array($sections) ? $sections : [];
    @endphp

    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
        <header class="border-b border-slate-100 pb-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-[#008080]">{{ __('legal_pages.page_label') }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ __($prefix.'.title') }}</h1>
            <p class="mt-3 text-sm text-slate-500">{{ __($prefix.'.updated') }}</p>
            <p class="mt-6 text-base leading-7 text-slate-600">{{ __($prefix.'.intro') }}</p>
        </header>

        <div class="mt-8 space-y-8">
            @foreach ($sections as $section)
                <section>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $section['heading'] ?? '' }}</h2>
                    <div class="mt-3 space-y-3 text-sm leading-7 text-slate-600 sm:text-base">
                        @foreach ($section['paragraphs'] ?? [] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        @if ($page === 'support')
            <section class="mt-10 rounded-xl border border-teal-100 bg-teal-50/50 p-6">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('legal_pages.support.contact_heading') }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('legal_pages.support.contact_intro') }}</p>

                @if (filled($footerLocation))
                    <p class="mt-4 flex items-center gap-2 text-sm text-slate-600">
                        <svg class="h-4 w-4 shrink-0 text-[#008080]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        {{ $footerLocation }}
                    </p>
                @endif

                @if (! empty($contactCards))
                    <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                        @foreach ($contactCards as $card)
                            @php
                                $card = is_array($card) ? $card : [];
                                $href = trim((string) ($card['href'] ?? ''));
                            @endphp
                            <li class="rounded-lg border border-slate-200 bg-white p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $card['title'] ?? '' }}</p>
                                @if ($href !== '')
                                    <a href="{{ $href }}" class="mt-2 block text-sm font-medium text-[#008080] hover:text-[#006565]">{{ $card['body'] ?? '' }}</a>
                                @else
                                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $card['body'] ?? '' }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <a href="{{ route('homepage') }}#contact" class="mt-6 inline-flex items-center text-sm font-semibold text-[#008080] hover:text-[#006565]">
                    {{ __('legal_pages.support.visit_contact') }}
                    <svg class="ms-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </section>
        @endif
    </article>
@endsection
