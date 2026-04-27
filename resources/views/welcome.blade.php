<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Rohobot Garage</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f6faf9] text-[#181c1c] selection:bg-[#008080] selection:text-white" style="font-family: 'Inter', sans-serif;">
    <nav class="fixed left-0 top-0 z-50 w-full border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('homepage') }}" class="flex items-center gap-3 text-xl font-black tracking-tighter text-slate-900" aria-label="{{ config('app.name', 'Rohobot Garage') }}">
                <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'Rohobot Garage') }}" class="h-6 w-6 md:h-12 md:w-12 object-contain" />
                <span class="hidden sm:inline-block leading-none">Rohobot Garage</span>
            </a>

            <div class="hidden items-center gap-8 text-sm font-medium tracking-wide md:flex">
                <a data-nav-link data-nav-target="home" class="text-slate-600 transition-colors duration-200 hover:text-slate-900" href="{{ route('homepage') }}#home">{{ __('Home') }}</a>
                <a data-nav-link data-nav-target="services" class="text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#services">{{ __('Services') }}</a>
                <a data-nav-link data-nav-target="about" class="text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#about">{{ __('About Us') }}</a>
                <a data-nav-link data-nav-target="contact" class="text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#contact">{{ __('Contact') }}</a>
            </div>

            <div class="flex items-center gap-3 sm:gap-4">
                @include('components.lang-switch')
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 transition-colors duration-200 hover:text-slate-900">{{ __('Login') }}</a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded-lg bg-[#006565] px-5 py-2 text-sm font-bold text-white transition-all hover:bg-[#008080] active:scale-95">{{ __('Get Started') }}</a>
                @endif
            </div>
        </div>
    </nav>

    <main class="pt-16">
        <section id="home" class="relative flex min-h-[84vh] items-center overflow-hidden">
            <div class="absolute inset-0 z-0">
                <img
                    alt="High-end Automotive Repair"
                    class="h-full w-full object-cover"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuBak3YV32x_srRFzH0Zw5zeCuY7rK8Scl2BjjeNANQYruliKRAyH64Pky8DH5W92DsX1SR1YdFaXgzpn2zJGFbKknLcAUMhtDjUUQWyllEjDKP3Mq22dzaowLyoTUg4xKpWFTN34Fr0UpC4Ah8dwomDJFKVOojW_BK80hfL41BOgxr1Hnb7fFWMM5GDYCEHGZn-a2mhp1es6_Aa_oF9sKEK2YIKMvVXmxEmv0gnGu2ZcmqttmneQwShxVD9cDOLFGm7buEdLvXtb0o"
                >
                <div class="absolute inset-0 bg-slate-900/60 backdrop-brightness-50"></div>
            </div>

            <div class="relative z-10 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl text-white">
                    <h1 class="mb-6 text-4xl font-black leading-tight tracking-tight md:text-5xl">
                        Requests, inventory, approvals - One dashboard.
                    </h1>
                    <p class="mb-8 max-w-xl text-xl leading-8 text-slate-100 opacity-90">
                        Rohobot Garage connects reception, mechanics, inventory, and finance so every vehicle moves through intake, repair, billing, and handover with clear status updates.
                    </p>
                    <div class="flex flex-wrap gap-4">
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-xl bg-[#008080] px-8 py-4 text-lg font-bold text-white transition-all active:scale-95 hover:bg-[#006565]">{{ __('Get Started') }}</a>
                            @endif
                    </div>
                </div>
            </div>
        </section>

        <section id="services" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24">
            <div class="mb-12 text-center md:text-left">
                <h2 class="text-3xl font-black text-slate-900 md:text-4xl">{{ __('Services') }}</h2>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <article class="group rounded-xl border border-slate-200 bg-white p-8 transition-all hover:border-[#008080]">
                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-lg bg-slate-50 text-[#006565] transition-all group-hover:bg-[#008080] group-hover:text-white">
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">engineering</span>
                    </div>
                    <h3 class="mb-4 text-xl font-semibold text-slate-900">Repair & Maintenance</h3>
                    <ul class="mt-2 space-y-2 text-sm text-slate-600">
                        <li>Oil changes & fluid services</li>
                        <li>Brake, suspension & wheel work</li>
                        <li>Engine diagnostics & tune-ups</li>
                        <li>Electrical, AC & battery services</li>
                        <li>Scheduled maintenance packages</li>
                    </ul>
                </article>

                <article class="group rounded-xl border border-slate-200 bg-white p-8 transition-all hover:border-[#008080]">
                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-lg bg-slate-50 text-[#006565] transition-all group-hover:bg-[#008080] group-hover:text-white">
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">query_stats</span>
                    </div>
                    <h3 class="mb-4 text-xl font-semibold text-slate-900">Job Tracking & Scheduling</h3>
                    <ul class="mt-2 space-y-2 text-sm text-slate-600">
                        <li>Vehicle check-in & service logging</li>
                        <li>Technician assignment & estimated timelines</li>
                        <li>Repair progress tracking & approvals</li>
                        <li>Customer updates & pickup scheduling</li>
                    </ul>
                </article>

                <article class="group rounded-xl border border-slate-200 bg-white p-8 transition-all hover:border-[#008080]">
                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-lg bg-slate-50 text-[#006565] transition-all group-hover:bg-[#008080] group-hover:text-white">
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">analytics</span>
                    </div>
                    <h3 class="mb-4 text-xl font-semibold text-slate-900">Parts & Billing</h3>
                    <ul class="mt-2 space-y-2 text-sm text-slate-600">
                        <li>Parts inventory & low-stock alerts</li>
                        <li>Purchase orders & supplier tracking</li>
                        <li>Invoice creation & payment tracking</li>
                        <li>Daily summaries & audit-friendly records</li>
                    </ul>
                </article>
            </div>
        </section>

        <section id="about" class="overflow-hidden bg-slate-900 py-20 text-white sm:py-24 lg:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col items-center gap-12 lg:flex-row lg:gap-16">
                    <div class="relative lg:w-1/2">
                        <div class="absolute -left-12 -top-12 h-64 w-64 rounded-full bg-[#006565]/20 blur-3xl"></div>
                        <img
                            alt="Garage photo"
                            class="relative z-10 rounded-2xl shadow-2xl object-cover w-full h-[360px] md:h-[440px]"
                            src="{{ asset('images/about.png') }}"
                            loading="lazy"
                        >
                    </div>

                    <div class="space-y-12 lg:w-1/2">
                        <div>
                            <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-[#93f2f2]">{{ __('About Us') }}</p>
                            <h2 class="mb-6 text-4xl font-black">{{ __('Built for organized, transparent garage service') }}</h2>
                            <p class="max-w-2xl text-base leading-8 text-slate-400 md:text-lg">
                                Rohobot Garage brings reception, mechanics, inventory, and finance into one clear workflow so customers get faster updates, teams avoid handoff errors, and every vehicle stays visible from intake to pickup.
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-8 border-t border-slate-800 pt-8">
                            <div>
                                <div class="mb-1 text-3xl font-bold text-[#008080] md:text-[2rem]">40%</div>
                                <div class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Connected Roles</div>
                            </div>
                            <div>
                                <div class="mb-1 text-3xl font-bold text-[#008080] md:text-[2rem]">24/7</div>
                                <div class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Live Updates</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="contact" class="bg-slate-50 py-20 sm:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-3xl text-center">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">{{ __('Contact') }}</p>
                    <h2 class="text-3xl font-black text-slate-900 sm:text-4xl">{{ __('Get in touch with Rohobot Garage') }}</h2>
                    <p class="mt-4 text-base leading-7 text-slate-600 sm:text-lg">
                        Reach out for service updates, appointment questions, or garage support. We respond through email and phone during business hours.
                    </p>
                </div>

                <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-[#008080]">
                            <span class="material-symbols-outlined text-3xl" aria-hidden="true">mail</span>
                        </div>
                        <h3 class="mb-2 text-xl font-semibold text-slate-900">Email</h3>
                        <a class="text-sm font-medium text-teal-700 hover:text-teal-800" href="mailto:rohobotgarage.app@gmail.com">rohobotgarage.app@gmail.com</a>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-[#008080]">
                            <span class="material-symbols-outlined text-3xl" aria-hidden="true">call</span>
                        </div>
                        <h3 class="mb-2 text-xl font-semibold text-slate-900">Phone</h3>
                        <a class="text-sm font-medium text-teal-700 hover:text-teal-800" href="tel:+251912345678">+251 91 234 5678</a>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-[#008080]">
                            <span class="material-symbols-outlined text-3xl" aria-hidden="true">schedule</span>
                        </div>
                        <h3 class="mb-2 text-xl font-semibold text-slate-900">Business Hours</h3>
                        <p class="text-sm text-slate-600">Monday to Saturday, 8:30 AM - 6:00 PM</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="relative overflow-hidden bg-white py-20 sm:py-24">
            <div class="relative z-10 mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
                <h2 class="mb-8 text-4xl font-black leading-tight text-slate-900 md:text-5xl">
                    Ready to manage your garage in one system?
                </h2>
                <p class="mb-12 text-lg text-slate-600 md:text-xl">
                    Use a single workflow for requests, inventory, approvals, invoices, and service history.
                </p>
                <div class="flex flex-col justify-center gap-6 sm:flex-row">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-xl bg-[#006565] px-10 py-4 text-lg font-bold text-white transition-all hover:-translate-y-1 hover:shadow-xl">{{ __('Open Dashboard') }}</a>
                    @endif
                </div>
            </div>
            <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-transparent via-[#006565] to-transparent opacity-20"></div>
        </section>
    </main>

    <footer class="border-t border-slate-800 bg-slate-900 py-12">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-4 sm:px-6 md:flex-row lg:px-8">
            <div>
                <span class="mb-4 block text-lg font-bold text-white">Rohobot Garage</span>
                <p class="text-xs uppercase tracking-widest text-slate-400">
                    © 2024 Rohobot Garage Management System. Requests, inventory, approvals, and reports.
                </p>
            </div>
            <div class="flex flex-wrap gap-6 text-xs uppercase tracking-widest sm:gap-8">
                <a class="text-slate-400 transition-colors hover:text-teal-400 hover:underline" href="#">Terms</a>
                <a class="text-slate-400 transition-colors hover:text-teal-400 hover:underline" href="#">Privacy</a>
                <a class="text-slate-400 transition-colors hover:text-teal-400 hover:underline" href="#">Support</a>
            </div>
        </div>
    </footer>

    <script>
        (() => {
            const navLinks = Array.from(document.querySelectorAll('[data-nav-link]'));
            const sectionIds = ['home', 'services', 'about', 'contact'];
            const sections = sectionIds
                .map((id) => document.getElementById(id))
                .filter(Boolean);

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
            window.addEventListener('hashchange', syncActiveNav);
            window.addEventListener('load', syncActiveNav);
            syncActiveNav();
        })();
    </script>
</body>
</html>