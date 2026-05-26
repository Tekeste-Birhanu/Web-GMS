@php
    use Illuminate\Support\Str;
    $c = $c ?? [];
    $editable = $editable ?? false;
    $heroUrl = (string) old('hero.image_url', data_get($c, 'hero.image_url', ''));
    $heroSrc = ($heroUrl !== '' && Str::startsWith($heroUrl, ['http://', 'https://'])) ? $heroUrl : asset($heroUrl !== '' ? $heroUrl : 'images/logo.png');
    $aboutPath = (string) old('about.image', data_get($c, 'about.image', 'images/about.png'));
    $aboutSrc = Str::startsWith($aboutPath, ['http://', 'https://']) ? $aboutPath : asset($aboutPath);
    $serviceCards = old('services.cards', data_get($c, 'services.cards', []));
    $contactCards = old('contact.cards', data_get($c, 'contact.cards', []));
    $brandShort = trim((string) data_get($c, 'brand_short', ''));
    if ($brandShort === '') {
        $brandShort = Str::of($brandName ?? '')->trim()->before(' ')->toString();
    }
    if ($brandShort === '') {
        $brandShort = $brandName ?? config('app.name', 'Rohobot');
    }
@endphp

{{-- Public marketing chrome only (admin preview omits nav — links are not edited here) --}}
@unless ($editable)
    <nav class="fixed left-0 top-0 z-50 w-full border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-col px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4 lg:justify-start lg:gap-8">
            <a href="{{ route('homepage') }}" class="flex min-w-0 shrink-0 items-center gap-2 text-lg font-black tracking-tighter text-slate-900 sm:gap-3 sm:text-xl" aria-label="{{ $brandName }}">
                @php
                    $logoUrl = \App\Support\WebsiteContent::get()['app_logo_url'] ?? asset('images/logo.png');
                @endphp
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="h-8 w-8 shrink-0 object-contain sm:h-10 sm:w-10 md:h-12 md:w-12" />
                <span class="hidden truncate leading-none min-[390px]:inline-block sm:hidden">{{ $brandShort }}</span>
                <span class="hidden truncate leading-none sm:inline-block">{{ $brandName }}</span>
            </a>

            <div class="hidden min-h-0 min-w-0 flex-1 items-center justify-center gap-6 text-sm font-medium tracking-wide lg:flex lg:gap-10">
                <a data-nav-link data-nav-target="home" class="whitespace-nowrap text-slate-600 transition-colors duration-200 hover:text-slate-900" href="{{ route('homepage') }}#home">{{ __('Home') }}</a>
                <a data-nav-link data-nav-target="services" class="whitespace-nowrap text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#services">{{ __('Services') }}</a>
                <a data-nav-link data-nav-target="about" class="whitespace-nowrap text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#about">{{ __('About Us') }}</a>
                <a data-nav-link data-nav-target="testimonials" class="whitespace-nowrap text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#testimonials">{{ __('Reviews') }}</a>
                <a data-nav-link data-nav-target="contact" class="whitespace-nowrap text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#contact">{{ __('Contact') }}</a>
            </div>

            <div class="flex shrink-0 items-center gap-2 border-slate-200 sm:gap-3 sm:border-l sm:ps-6 lg:gap-4">
                <div class="hidden lg:flex lg:items-center lg:gap-4">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="me-5 text-sm font-medium text-slate-600 transition-colors duration-200 hover:text-slate-900 sm:me-6">{{ __('Login') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-lg bg-[#006565] px-4 py-2 text-sm font-bold text-white shadow-sm transition-all hover:bg-[#008080] active:scale-95 sm:px-5">{{ __('Get Started') }}</a>
                    @endif
                    @include('components.lang-switch')
                </div>

                <button type="button" class="lg:hidden inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                    aria-label="{{ __('Open menu') }}" aria-expanded="false" data-marketing-nav-toggle>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
            </div>

            <div class="lg:hidden fixed inset-0 z-[60] hidden" data-marketing-nav-overlay>
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" data-marketing-nav-close></div>
                <div class="absolute left-0 right-0 top-0 border-b border-slate-200 bg-white shadow-lg">
                    <div class="mx-auto max-w-7xl px-4 sm:px-6">
                        <div class="flex h-16 items-center justify-between">
                            <span class="text-sm font-semibold text-slate-800">{{ $brandName }}</span>
                            <button type="button" class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                                aria-label="{{ __('Close menu') }}" data-marketing-nav-close>
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <div class="pb-4">
                            <div class="flex flex-col gap-2 text-base font-semibold text-slate-800">
                                <a data-nav-link data-nav-target="home" class="rounded-lg px-3 py-2 hover:bg-slate-50" href="{{ route('homepage') }}#home">{{ __('Home') }}</a>
                                <a data-nav-link data-nav-target="services" class="rounded-lg px-3 py-2 hover:bg-slate-50" href="#services">{{ __('Services') }}</a>
                                <a data-nav-link data-nav-target="about" class="rounded-lg px-3 py-2 hover:bg-slate-50" href="#about">{{ __('About Us') }}</a>
                                <a data-nav-link data-nav-target="testimonials" class="rounded-lg px-3 py-2 hover:bg-slate-50" href="#testimonials">{{ __('Reviews') }}</a>
                                <a data-nav-link data-nav-target="contact" class="rounded-lg px-3 py-2 hover:bg-slate-50" href="#contact">{{ __('Contact') }}</a>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-200 pt-4">
                                @include('components.lang-switch')
                                @if (Route::has('login'))
                                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">{{ __('Login') }}</a>
                                @endif
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-md bg-[#006565] px-4 py-2 text-sm font-bold text-white shadow-sm transition-all hover:bg-[#008080] active:scale-95">{{ __('Get Started') }}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>
@endunless

<main class="{{ $editable ? 'pt-0' : 'pt-16' }}">
    <section id="home" class="relative flex min-h-[calc(100dvh-4rem)] scroll-mt-16 items-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img alt="" class="h-full w-full object-cover" src="{{ $heroSrc }}">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-brightness-50"></div>
        </div>

        @if ($editable)
            <div class="absolute bottom-3 left-0 right-0 z-20 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <label class="sr-only" for="hero_image_url_input">{{ __('Hero background image URL or path') }}</label>
                <input id="hero_image_url_input" type="text" name="hero[image_url]" value="{{ old('hero.image_url', data_get($c, 'hero.image_url')) }}" required
                    class="w-full rounded-lg border border-white/40 bg-slate-900/80 px-3 py-2 text-xs text-white placeholder-white/50 backdrop-blur focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40"
                    placeholder="{{ __('Hero image: full URL or path under public/') }}">
                @error('hero.image_url') <p class="mt-1 text-xs text-amber-200">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="relative z-10 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl text-white">
                @if ($editable)
                    <input type="text" name="hero[title]" value="{{ old('hero.title', data_get($c, 'hero.title')) }}" required
                        class="mb-6 block w-full rounded-md border border-white/35 bg-white/10 px-2 py-2 text-4xl font-black leading-tight tracking-tight text-white placeholder-white/45 focus:border-teal-300 focus:outline-none focus:ring-2 focus:ring-teal-400/50 md:text-5xl">
                    @error('hero.title') <p class="mb-2 text-sm text-amber-200">{{ $message }}</p> @enderror
                    <textarea name="hero[lead]" rows="4" required
                        class="mb-8 block max-w-xl w-full rounded-md border border-white/35 bg-white/10 px-2 py-2 text-xl leading-8 text-slate-100 placeholder-white/45 focus:border-teal-300 focus:outline-none focus:ring-2 focus:ring-teal-400/50">{{ old('hero.lead', data_get($c, 'hero.lead')) }}</textarea>
                    @error('hero.lead') <p class="mb-2 text-sm text-amber-200">{{ $message }}</p> @enderror
                    <div class="flex flex-wrap gap-4">
                        @if (Route::has('register'))
                            <span class="inline-flex rounded-xl bg-[#008080]/80 px-8 py-4 text-lg font-bold text-white ring-1 ring-white/20">
                                {{ __('Get Started') }}
                            </span>
                        @endif
                    </div>
                @else
                    <h1 class="mb-6 text-4xl font-black leading-tight tracking-tight md:text-5xl">
                        {{ data_get($c, 'hero.title') }}
                    </h1>
                    <p class="mb-8 max-w-xl text-xl leading-8 text-slate-100 opacity-90">
                        {{ data_get($c, 'hero.lead') }}
                    </p>
                    <div class="flex flex-wrap gap-4">
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-xl bg-[#008080] px-8 py-4 text-lg font-bold text-white transition-all hover:bg-[#006565] active:scale-95">{{ __('Get Started') }}</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section id="services" class="flex min-h-[calc(100dvh-4rem)] flex-col justify-center scroll-mt-16 bg-[#f6faf9] py-16 sm:py-20">
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
        @if ($editable)
            <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="min-w-0 flex-1 text-3xl font-black text-slate-900 md:text-4xl">{{ __('Services') }}</h2>
                <button type="button" id="add-service-card" class="inline-flex shrink-0 items-center rounded-md border border-dashed border-teal-500/50 bg-teal-50 px-3 py-2 text-sm font-semibold text-teal-900 hover:bg-teal-100">
                    {{ __('Add service card') }}
                </button>
            </div>
            @error('services.cards') <p class="mb-4 text-sm text-rose-600">{{ $message }}</p> @enderror
        @else
            <div class="mb-10 text-center md:mb-12 md:text-left">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-[#008080]">{{ __('What we offer') }}</p>
                <h2 class="text-3xl font-black text-slate-900 md:text-4xl">{{ __('Services') }}</h2>
                <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-600 md:mx-0">
                    {{ __('Complete garage solutions—from routine maintenance to complex repairs.') }}
                </p>
            </div>
        @endif

        <div id="service-cards" class="flex w-full flex-wrap justify-center gap-6">
            @foreach ($serviceCards as $index => $card)
                @php
                    $card = is_array($card) ? $card : [];
                    $cardBullets = $card['bullets'] ?? [];
                    $cardBulletsText = is_array($cardBullets) ? implode("\n", $cardBullets) : (string) $cardBullets;
                @endphp
                <article class="group relative flex w-full shrink-0 flex-col rounded-xl border border-slate-200 bg-white p-8 shadow-sm transition-all hover:border-[#008080] hover:shadow-md sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)] @if($editable) ring-1 ring-teal-100 @endif" @if($editable) data-service-card-row @endif>
                    @if ($editable)
                        <button type="button" class="remove-service-card absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700" data-remove-service-card>{{ __('Remove') }}</button>
                    @endif
                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-lg bg-slate-50 text-[#006565] transition-all group-hover:bg-[#008080] group-hover:text-white">
                        @include('website.partials.marketing-icon', [
                            'slug' => $card['icon'] ?? 'build',
                            'variant' => 'service',
                            'editable' => $editable,
                        ])
                    </div>
                    @if ($editable)
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500" for="service-icon-{{ $index }}">{{ __('Icon') }}</label>
                        @include('website.partials.material-icon-select', [
                            'variant' => 'service',
                            'name' => 'services[cards]['.$index.'][icon]',
                            'selected' => (string) (old('services.cards.'.$index.'.icon') ?? $card['icon'] ?? 'build'),
                            'selectClass' => 'mb-4 block w-full service-card-icon-select',
                            'id' => 'service-icon-'.$index,
                        ])
                        @error('services.cards.'.$index.'.icon') <p class="mb-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    @endif
                    @if ($editable)
                        <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Card title') }}</label>
                        <input name="services[cards][{{ $index }}][title]" type="text" value="{{ old('services.cards.'.$index.'.title', $card['title'] ?? '') }}" required
                            class="mb-4 block w-full rounded-md border border-slate-300 text-xl font-semibold text-slate-900 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        @error('services.cards.'.$index.'.title') <p class="mb-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                        <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Bullets (one per line)') }}</label>
                        <textarea name="services[cards][{{ $index }}][bullets]" rows="6" placeholder="{{ __('One bullet per line') }}"
                            class="block w-full rounded-md border border-slate-300 font-mono text-sm text-slate-700 shadow-sm focus:border-teal-500 focus:ring-teal-500">{{ $cardBulletsText }}</textarea>
                        @error('services.cards.'.$index.'.bullets') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    @else
                        <h3 class="mb-4 text-xl font-semibold text-slate-900">{{ $card['title'] ?? '' }}</h3>
                        @if (! empty($card['bullets']) && is_array($card['bullets']))
                            <ul class="mt-auto space-y-2.5 pt-4 text-sm text-slate-600">
                                @foreach ($card['bullets'] as $line)
                                    <li class="flex gap-2">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#008080]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>{{ $line }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endif
                </article>
            @endforeach
        </div>
        </div>
    </section>

    <section id="about" class="flex min-h-[calc(100dvh-4rem)] flex-col justify-center scroll-mt-16 overflow-hidden bg-slate-900 py-16 text-white sm:py-20">
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center gap-12 lg:flex-row lg:gap-16">
                <div class="relative w-full lg:w-1/2">
                    <div class="absolute -left-12 -top-12 hidden h-64 w-64 rounded-full bg-[#006565]/20 blur-3xl md:block"></div>
                    @if ($editable)
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('About image path or URL') }}</label>
                        <input type="text" name="about[image]" value="{{ old('about.image', data_get($c, 'about.image')) }}" required
                            class="mb-3 w-full rounded-md border border-slate-600 bg-slate-800 px-2 py-2 text-sm text-white focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40">
                        @error('about.image') <p class="mb-2 text-sm text-amber-200">{{ $message }}</p> @enderror
                    @endif
                    <img alt="Garage photo" class="relative z-10 h-[360px] w-full rounded-2xl object-cover shadow-2xl md:h-[440px]" src="{{ $aboutSrc }}" loading="lazy">
                </div>

                <div class="w-full lg:w-1/2">
                    <div>
                        @if ($editable)
                            <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-[#93f2f2]">{{ __('About Us') }}</p>
                            <input type="text" name="about[heading]" value="{{ old('about.heading', data_get($c, 'about.heading')) }}" required
                                class="mb-6 block w-full rounded-md border border-slate-600 bg-slate-800/80 px-2 py-2 text-4xl font-black text-white focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40">
                            <textarea name="about[body]" rows="5" required
                                class="max-w-2xl w-full rounded-md border border-slate-600 bg-slate-800/80 px-2 py-2 text-base leading-8 text-slate-300 focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40 md:text-lg">{{ old('about.body', data_get($c, 'about.body')) }}</textarea>
                            @error('about.heading') <p class="mt-2 text-sm text-amber-200">{{ $message }}</p> @enderror
                            @error('about.body') <p class="mt-2 text-sm text-amber-200">{{ $message }}</p> @enderror
                        @else
                            <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-[#93f2f2]">{{ __('About Us') }}</p>
                            <h2 class="mb-6 text-4xl font-black">{{ data_get($c, 'about.heading') }}</h2>
                            <p class="max-w-2xl text-base leading-8 text-slate-400 md:text-lg">
                                {{ data_get($c, 'about.body') }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="testimonials" class="flex min-h-[calc(100dvh-4rem)] flex-col justify-center scroll-mt-16 bg-white py-16 sm:py-20">
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">{{ __('Reviews') }}</p>
                <h2 class="text-3xl font-black text-slate-900 sm:text-4xl">{{ __('What Our Customers Say') }}</h2>
                <p class="mt-4 text-base leading-7 text-slate-600 sm:text-lg">
                    {{ __('Real feedback from satisfied customers about our quality service and expertise.') }}
                </p>
            </div>

            <div class="mx-auto mt-12 max-w-4xl px-4 sm:px-6 lg:px-8" x-data="reviewsSlider()">
                <div class="relative">
                    <!-- Slider Container -->
                    <div class="overflow-hidden rounded-2xl">
                        <div class="flex transition-transform duration-500 ease-in-out" 
                             :style="`transform: translateX(-${currentIndex * 100}%)`">
                            @forelse ($testimonials as $testimonial)
                                <div class="w-full flex-shrink-0 px-4">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                                        <div class="mb-6 flex items-center justify-center gap-1">
                                            @for ($i = 1; $i <= 5; $i++)
                                                @if ($i <= $testimonial->rating)
                                                    <svg class="h-6 w-6 text-amber-400 fill-current" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                    </svg>
                                                @else
                                                    <svg class="h-6 w-6 text-gray-300 fill-current" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                    </svg>
                                                @endif
                                            @endfor
                                        </div>
                                        <blockquote class="mb-6 text-center text-lg text-slate-700 italic leading-relaxed">
                                            "{{ $testimonial->comment }}"
                                        </blockquote>
                                        <div class="flex items-center justify-center gap-4">
                                            @if ($testimonial->customer?->profile_photo_path)
                                                <img src="{{ asset('storage/'.$testimonial->customer->profile_photo_path) }}" alt="{{ $testimonial->customer->name }}" class="h-12 w-12 rounded-full object-cover border border-slate-200">
                                            @else
                                                <div class="h-12 w-12 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-sm font-semibold text-slate-500">{{ strtoupper(substr($testimonial->customer?->name ?? '-', 0, 1)) }}</div>
                                            @endif
                                            <div class="text-center">
                                                <p class="font-semibold text-slate-900">{{ $testimonial->customer?->name ?? __('Anonymous') }}</p>
                                                <p class="text-sm text-slate-500">{{ __('Service Request') }} #{{ $testimonial->service_request_id }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="w-full flex-shrink-0 px-4">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                                        <p class="text-slate-500">{{ __('No testimonials available yet. Check back soon!') }}</p>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    @if ($testimonials->count() > 1)
                        <button @click="prev()" 
                                class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-white/90 p-2 shadow-lg transition-all hover:bg-white hover:scale-110"
                                :disabled="currentIndex === 0"
                                :class="currentIndex === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                            <svg class="h-5 w-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                        <button @click="next()" 
                                class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-white/90 p-2 shadow-lg transition-all hover:bg-white hover:scale-110"
                                :disabled="currentIndex === {{ $testimonials->count() - 1 }}"
                                :class="currentIndex === {{ $testimonials->count() - 1 }} ? 'opacity-50 cursor-not-allowed' : ''">
                            <svg class="h-5 w-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    @endif
                </div>

                <!-- Dots Indicator -->
                @if ($testimonials->count() > 1)
                    <div class="mt-6 flex justify-center gap-2">
                        @foreach ($testimonials as $index => $testimonial)
                            <button @click="goToSlide({{ $index }})" 
                                    class="h-2 w-2 rounded-full transition-all"
                                    :class="currentIndex === {{ $index }} ? 'bg-teal-600 w-8' : 'bg-slate-300 hover:bg-slate-400'">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section id="contact" class="flex min-h-[calc(100dvh-4rem)] flex-col justify-center scroll-mt-16 bg-slate-50 py-16 sm:py-20">
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                @if ($editable)
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">{{ __('Contact') }}</p>
                    <input type="text" name="contact[heading]" value="{{ old('contact.heading', data_get($c, 'contact.heading')) }}" required
                        class="mb-3 w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-3xl font-black text-slate-900 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-4xl">
                    <textarea name="contact[intro]" rows="3" required
                        class="mt-4 w-full rounded-md border border-slate-300 bg-white px-2 py-2 text-base leading-7 text-slate-600 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-lg">{{ old('contact.intro', data_get($c, 'contact.intro')) }}</textarea>
                    @error('contact.heading') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    @error('contact.intro') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                @else
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">{{ __('Contact') }}</p>
                    <h2 class="text-3xl font-black text-slate-900 sm:text-4xl">{{ data_get($c, 'contact.heading') }}</h2>
                    <p class="mt-4 text-base leading-7 text-slate-600 sm:text-lg">
                        {{ data_get($c, 'contact.intro') }}
                    </p>
                @endif
            </div>

            @if ($editable)
                <div class="mx-auto mt-10 flex max-w-7xl flex-col items-stretch justify-end gap-3 px-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
                    <p class="flex-1 text-xs text-slate-500">{{ __('Add or remove contact cards. Optional link: mailto:, tel:, or https://') }}</p>
                    <button type="button" id="add-contact-card" class="inline-flex shrink-0 items-center rounded-md border border-dashed border-teal-500/50 bg-white px-3 py-2 text-sm font-semibold text-teal-900 shadow-sm hover:bg-teal-50">
                        {{ __('Add contact card') }}
                    </button>
                </div>
                @error('contact.cards') <p class="mx-auto mt-2 max-w-7xl px-4 text-sm text-rose-600 sm:px-6 lg:px-8">{{ $message }}</p> @enderror
            @endif

            <div id="contact-cards" class="mx-auto flex max-w-7xl flex-wrap justify-center gap-6 px-4 sm:px-6 lg:px-8 @if($editable) mt-6 @else mt-12 @endif">
                @foreach ($contactCards as $index => $card)
                    @php
                        $card = is_array($card) ? $card : [];
                        $hrefVal = old('contact.cards.'.$index.'.href', $card['href'] ?? '');
                    @endphp
                    <div class="relative w-full shrink-0 rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)] @if($editable) ring-1 ring-teal-100 @endif" @if($editable) data-contact-card-row @endif>
                        @if ($editable)
                            <button type="button" class="absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700" data-remove-contact-card>{{ __('Remove') }}</button>
                        @endif
                        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-[#008080]">
                            @include('website.partials.marketing-icon', [
                                'slug' => $card['icon'] ?? 'mail',
                                'variant' => 'contact',
                                'editable' => $editable,
                            ])
                        </div>
                        @if ($editable)
                        <label class="mb-1 block text-xs font-semibold text-slate-500" for="contact-icon-{{ $index }}">{{ __('Icon') }}</label>
                        @include('website.partials.material-icon-select', [
                            'variant' => 'contact',
                            'name' => 'contact[cards]['.$index.'][icon]',
                            'selected' => (string) (old('contact.cards.'.$index.'.icon') ?? $card['icon'] ?? 'mail'),
                            'selectClass' => 'contact-card-icon-select mb-3 w-full text-center',
                            'id' => 'contact-icon-'.$index,
                        ])
                            @error('contact.cards.'.$index.'.icon') <p class="mb-2 text-xs text-rose-600">{{ $message }}</p> @enderror
                            <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Card title') }}</label>
                            <input type="text" name="contact[cards][{{ $index }}][title]" value="{{ old('contact.cards.'.$index.'.title', $card['title'] ?? '') }}" required
                                class="mb-3 w-full rounded-md border border-slate-300 text-center text-xl font-semibold text-slate-900 focus:border-teal-500 focus:ring-teal-500">
                            @error('contact.cards.'.$index.'.title') <p class="mb-2 text-xs text-rose-600">{{ $message }}</p> @enderror
                            <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Text') }}</label>
                            <textarea name="contact[cards][{{ $index }}][body]" rows="3" required
                                class="mb-3 w-full rounded-md border border-slate-300 text-center text-sm text-slate-600 focus:border-teal-500 focus:ring-teal-500">{{ old('contact.cards.'.$index.'.body', $card['body'] ?? '') }}</textarea>
                            @error('contact.cards.'.$index.'.body') <p class="mb-2 text-xs text-rose-600">{{ $message }}</p> @enderror
                            <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Link (optional)') }}</label>
                            <input type="text" name="contact[cards][{{ $index }}][href]" value="{{ $hrefVal }}" placeholder="mailto:… tel:… https://…"
                                class="w-full rounded-md border border-slate-200 text-center text-xs text-slate-600 focus:border-teal-500 focus:ring-teal-500">
                            @error('contact.cards.'.$index.'.href') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror
                        @else
                            <h3 class="mb-2 text-xl font-semibold text-slate-900">{{ $card['title'] ?? '' }}</h3>
                            @php $h = trim((string) ($card['href'] ?? '')); @endphp
                            @if ($h !== '')
                                <a class="text-sm font-medium text-teal-700 hover:text-teal-800" href="{{ $h }}">{!! nl2br(e($card['body'] ?? '')) !!}</a>
                            @else
                                <p class="whitespace-pre-line text-sm text-slate-600">{{ $card['body'] ?? '' }}</p>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Get Started Button -->
            <div class="mt-12 text-center">
                @if (Route::has('login'))
                    @if ($editable)
                        <span class="group relative inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-teal-600 to-emerald-600 px-8 py-3 text-base font-bold text-white shadow-lg transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                            <svg class="h-5 w-5 transition-transform duration-300 group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                            {{ __('Get Started') }}
                            <div class="absolute inset-0 rounded-full bg-white opacity-0 transition-opacity duration-300 group-hover:opacity-20"></div>
                        </span>
                    @else
                        <a href="{{ route('login') }}" class="group relative inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-teal-600 to-emerald-600 px-8 py-3 text-base font-bold text-white shadow-lg transition-all duration-300 hover:scale-105 hover:shadow-2xl hover:-translate-y-1">
                            <svg class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                            {{ __('Get Started') }}
                            <div class="absolute inset-0 rounded-full bg-gradient-to-r from-white/20 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                            <div class="absolute -inset-1 rounded-full bg-gradient-to-r from-teal-600 to-emerald-600 opacity-0 blur transition-opacity duration-300 group-hover:opacity-30"></div>
                        </a>
                    @endif
                @endif
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-slate-800 bg-slate-950 text-slate-300">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-14">
            @if ($editable)
            <div class="mx-auto max-w-2xl space-y-4 rounded-xl border border-slate-700 bg-slate-900/60 p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Footer content') }}</p>
                <label class="sr-only" for="footer_brand">{{ __('Footer brand') }}</label>
                <input id="footer_brand" type="text" name="footer[brand]" value="{{ old('footer.brand', data_get($c, 'footer.brand')) }}" required class="w-full rounded-md border border-slate-600 bg-slate-800 px-3 py-2.5 text-lg font-bold text-white focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40">
                @error('footer.brand') <p class="text-sm text-amber-200">{{ $message }}</p> @enderror
                <label class="sr-only" for="footer_location">{{ __('Location') }}</label>
                <input id="footer_location" type="text" name="footer[location]" value="{{ old('footer.location', data_get($c, 'footer.location')) }}" required class="w-full rounded-md border border-slate-600 bg-slate-800 px-3 py-2 text-sm text-slate-200 focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40">
                @error('footer.location') <p class="text-sm text-amber-200">{{ $message }}</p> @enderror
                <label class="sr-only" for="footer_copyright_year">{{ __('Copyright year') }}</label>
                <input id="footer_copyright_year" type="text" name="footer[copyright_year]" value="{{ old('footer.copyright_year', data_get($c, 'footer.copyright_year')) }}" required class="w-full max-w-xs rounded-md border border-slate-600 bg-slate-800 px-3 py-2 text-sm text-slate-300 focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40" placeholder="2026">
                @error('footer.copyright_year') <p class="text-sm text-amber-200">{{ $message }}</p> @enderror
                <label class="sr-only" for="footer_rights">{{ __('Rights line') }}</label>
                <input id="footer_rights" type="text" name="footer[rights]" value="{{ old('footer.rights', data_get($c, 'footer.rights')) }}" required class="w-full rounded-md border border-slate-600 bg-slate-800 px-3 py-2 text-sm text-slate-400 focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40">
                @error('footer.rights') <p class="text-sm text-amber-200">{{ $message }}</p> @enderror
                <label class="sr-only" for="footer_developed_by">{{ __('Developed by') }}</label>
                <input id="footer_developed_by" type="text" name="footer[developed_by]" value="{{ old('footer.developed_by', data_get($c, 'footer.developed_by')) }}" required class="w-full rounded-md border border-slate-600 bg-slate-800 px-3 py-2 text-sm text-slate-400 focus:border-teal-400 focus:outline-none focus:ring-2 focus:ring-teal-400/40">
                @error('footer.developed_by') <p class="text-sm text-amber-200">{{ $message }}</p> @enderror
            </div>
            @else
            <div class="grid grid-cols-2 gap-x-8 gap-y-10 sm:gap-x-10 lg:grid-cols-12 lg:gap-x-12 lg:gap-y-0">
                <div class="col-span-2 lg:col-span-4">
                    <a href="{{ route('homepage') }}#home" class="inline-flex items-center gap-3">
                        @php
                            $logoUrl = \App\Support\WebsiteContent::get()['app_logo_url'] ?? asset('images/logo.png');
                        @endphp
                        <img src="{{ $logoUrl }}" alt="" class="h-10 w-10 object-contain" width="40" height="40">
                        <span class="text-base font-bold tracking-tight text-white">{{ data_get($c, 'footer.brand', $brandShort) }}</span>
                    </a>
                    <p class="mt-4 max-w-xs text-sm leading-6 text-slate-400">
                        {{ __('Build trust with every service. Professional garage management for customers and teams.') }}
                    </p>
                    <p class="mt-4 flex items-center gap-2 text-sm text-slate-500">
                        <svg class="h-4 w-4 shrink-0 text-teal-500/90" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        {{ data_get($c, 'footer.location') }}
                    </p>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="mt-6 inline-flex items-center text-sm font-semibold text-teal-400 transition-colors hover:text-teal-300">
                            {{ __('Get started') }}
                            <svg class="ms-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    @endif
                </div>

                <nav class="lg:col-span-2" aria-label="{{ __('Site navigation') }}">
                    <h3 class="text-sm font-semibold text-white">{{ __('Explore') }}</h3>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li><a href="#home" class="text-slate-400 transition-colors hover:text-white">{{ __('Home') }}</a></li>
                        <li><a href="#services" class="text-slate-400 transition-colors hover:text-white">{{ __('Services') }}</a></li>
                        <li><a href="#about" class="text-slate-400 transition-colors hover:text-white">{{ __('About Us') }}</a></li>
                        <li><a href="#testimonials" class="text-slate-400 transition-colors hover:text-white">{{ __('Reviews') }}</a></li>
                        <li><a href="#contact" class="text-slate-400 transition-colors hover:text-white">{{ __('Contact') }}</a></li>
                    </ul>
                </nav>

                <nav class="lg:col-span-2" aria-label="{{ __('Legal') }}">
                    <h3 class="text-sm font-semibold text-white">{{ __('Legal') }}</h3>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li><a href="{{ route('legal.terms') }}" class="text-slate-400 transition-colors hover:text-white">{{ __('Terms of Service') }}</a></li>
                        <li><a href="{{ route('legal.privacy') }}" class="text-slate-400 transition-colors hover:text-white">{{ __('Privacy Policy') }}</a></li>
                    </ul>
                </nav>

                <div class="col-span-2 lg:col-span-4">
                    <h3 class="text-sm font-semibold text-white">{{ __('Support') }}</h3>
                    <p class="mt-4 max-w-sm text-sm leading-6 text-slate-400">
                        {{ __('Questions about your service request or account? We are here to help.') }}
                    </p>
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <a href="{{ route('legal.support') }}" class="inline-flex items-center justify-center rounded-md bg-[#008080] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#006565]">
                            {{ __('Contact us') }}
                        </a>
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-md border border-slate-700 bg-slate-900/50 px-5 py-2.5 text-sm font-semibold text-slate-200 transition-colors hover:border-slate-600 hover:bg-slate-900">
                                {{ __('Customer portal') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-12 border-t border-slate-800/80 pt-8">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <p class="text-sm text-slate-500">
                        © {{ data_get($c, 'footer.copyright_year', date('Y')) }} {{ data_get($c, 'footer.brand', $brandShort) }} · {{ data_get($c, 'footer.rights', __('All rights reserved.')) }}
                    </p>
                    <nav class="flex flex-wrap items-center gap-x-1 gap-y-2 text-sm text-slate-500" aria-label="{{ __('Footer links') }}">
                        <a href="{{ route('legal.privacy') }}" class="px-2 py-1 transition-colors hover:text-slate-300">{{ __('Privacy Policy') }}</a>
                        <span class="text-slate-700" aria-hidden="true">·</span>
                        <a href="{{ route('legal.terms') }}" class="px-2 py-1 transition-colors hover:text-slate-300">{{ __('Terms of Service') }}</a>
                        <span class="text-slate-700" aria-hidden="true">·</span>
                        <a href="{{ route('legal.support') }}" class="px-2 py-1 transition-colors hover:text-slate-300">{{ __('Support') }}</a>
                    </nav>
                </div>
                @if (filled(data_get($c, 'footer.developed_by')))
                    <p class="mt-4 text-center text-xs text-slate-600 lg:text-end">{{ data_get($c, 'footer.developed_by') }}</p>
                @endif
            </div>
            @endif
    </div>
</footer>

<div id="testimonials-data" data-count="{{ $testimonials->count() }}" class="hidden" aria-hidden="true"></div>

<script>
    // Reviews Slider Component
    function reviewsSlider() {
        return {
            currentIndex: 0,
            autoplayInterval: null,
            
            init() {
                // Start autoplay
                this.startAutoplay();
                
                // Pause on hover
                this.$el.addEventListener('mouseenter', () => this.stopAutoplay());
                this.$el.addEventListener('mouseleave', () => this.startAutoplay());
                
                // Keyboard navigation
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowLeft') this.prev();
                    if (e.key === 'ArrowRight') this.next();
                });
            },
            
            next() {
                const totalSlides = Number(document.getElementById('testimonials-data')?.dataset.count ?? 0);
                if (this.currentIndex < totalSlides - 1) {
                    this.currentIndex++;
                } else {
                    this.currentIndex = 0; // Loop back to first
                }
            },
            
            prev() {
                const totalSlides = Number(document.getElementById('testimonials-data')?.dataset.count ?? 0);
                if (this.currentIndex > 0) {
                    this.currentIndex--;
                } else {
                    this.currentIndex = totalSlides - 1; // Loop to last
                }
            },
            
            goToSlide(index) {
                this.currentIndex = index;
            },
            
            startAutoplay() {
                this.stopAutoplay();
                this.autoplayInterval = setInterval(() => this.next(), 5000);
            },
            
            stopAutoplay() {
                if (this.autoplayInterval) {
                    clearInterval(this.autoplayInterval);
                    this.autoplayInterval = null;
                }
            }
        }
    }

    (() => {
        const navLinks = Array.from(document.querySelectorAll('[data-nav-link]'));
        const sectionIds = ['home', 'services', 'about', 'testimonials', 'contact'];
        const sections = sectionIds
            .map((id) => document.getElementById(id))
            .filter(Boolean);

        const overlay = document.querySelector('[data-marketing-nav-overlay]');
        const toggleBtn = document.querySelector('[data-marketing-nav-toggle]');
        const closeEls = Array.from(document.querySelectorAll('[data-marketing-nav-close]'));
        const setOverlayOpen = (open) => {
            if (!overlay) return;
            overlay.classList.toggle('hidden', !open);
            overlay.classList.toggle('block', open);
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.documentElement.classList.toggle('overflow-hidden', open);
        };

        toggleBtn?.addEventListener('click', () => setOverlayOpen(true));
        closeEls.forEach((el) => el.addEventListener('click', () => setOverlayOpen(false)));
        overlay?.querySelectorAll('a[href^="#"]').forEach((a) => {
            a.addEventListener('click', () => setOverlayOpen(false));
        });
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') setOverlayOpen(false);
        });

        const navHeight = 64;

        const setActiveLink = (targetId) => {
            navLinks.forEach((link) => {
                const isActive = link.dataset.navTarget === targetId;
                link.classList.toggle('border-b-2', isActive);
                link.classList.toggle('border-teal-600', isActive);
                link.classList.toggle('pb-1', isActive);
                link.classList.toggle('text-teal-600', isActive);
                link.classList.toggle('text-slate-600', !isActive);
            });
        };

        const scrollToSection = (id, updateHash = true) => {
            const target = document.getElementById(id);
            if (!target) {
                return;
            }

            const top = target.getBoundingClientRect().top + window.scrollY - navHeight;

            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });

            if (updateHash) {
                history.pushState(null, '', `#${id}`);
            }

            setActiveLink(id);
        };

        document.querySelectorAll('a[href^="#"]').forEach((link) => {
            const href = link.getAttribute('href') ?? '';
            const id = href.length > 1 ? href.slice(1) : '';

            if (id === '' || !document.getElementById(id)) {
                return;
            }

            link.addEventListener('click', (event) => {
                event.preventDefault();
                scrollToSection(id);
                setOverlayOpen(false);
            });
        });

        const getActiveSection = () => {
            const offset = window.scrollY + 112;
            let activeId = 'home';

            sections.forEach((section) => {
                if (offset >= section.offsetTop) {
                    activeId = section.id;
                }
            });

            return activeId;
        };

        const syncActiveNav = () => {
            setActiveLink(getActiveSection());
        };

        window.addEventListener('scroll', syncActiveNav, { passive: true });
        window.addEventListener('hashchange', () => {
            const id = window.location.hash.replace('#', '');
            if (id && document.getElementById(id)) {
                scrollToSection(id, false);
            } else {
                syncActiveNav();
            }
        });
        window.addEventListener('load', () => {
            syncActiveNav();
            const id = window.location.hash.replace('#', '');
            if (id && document.getElementById(id)) {
                requestAnimationFrame(() => scrollToSection(id, false));
            }
        });
        syncActiveNav();
    })();
</script>
