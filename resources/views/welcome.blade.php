<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Rohobot Garage | Garage Management System</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f6faf9] text-[#181c1c] selection:bg-[#008080] selection:text-white" style="font-family: 'Inter', sans-serif;">
    <nav class="fixed left-0 top-0 z-50 w-full border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('homepage') }}" class="text-xl font-black tracking-tighter text-slate-900">
                Rohobot Garage
            </a>

            <div class="hidden items-center gap-8 text-sm font-medium tracking-wide md:flex">
                <a class="border-b-2 border-teal-600 pb-1 text-teal-600" href="{{ route('homepage') }}">Home</a>
                <a class="text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#requests">Services</a>
                <a class="text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#overview">About Us</a>
                <a class="text-slate-600 transition-colors duration-200 hover:text-slate-900" href="#reports">Contact</a>
            </div>

            <div class="flex items-center gap-3 sm:gap-4">
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 transition-colors duration-200 hover:text-slate-900">Login</a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded-lg bg-[#006565] px-5 py-2 text-sm font-bold text-white transition-all hover:bg-[#008080] active:scale-95">Get Started</a>
                @endif
            </div>
        </div>
    </nav>

    <main class="pt-16">
        <section id="overview" class="relative flex min-h-[82vh] items-center overflow-hidden">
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
                    <h1 class="mb-6 text-5xl font-black leading-tight tracking-tight md:text-6xl">
                        Run service requests, inventory, and approvals from one dashboard.
                    </h1>
                    <p class="mb-8 max-w-xl text-xl leading-8 text-slate-100 opacity-90">
                        Rohobot Garage connects reception, mechanics, inventory, and finance so every vehicle moves through intake, repair, billing, and handover with clear status updates.
                    </p>
                    <div class="flex flex-wrap gap-4">
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-xl bg-[#008080] px-8 py-4 text-lg font-bold text-white transition-all active:scale-95 hover:bg-[#006565]">Get Started</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section id="requests" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24">
            <div class="mb-12 text-center md:text-left">
                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">Core Modules</p>
                <h2 class="text-3xl font-black text-slate-900 md:text-4xl">Our Services</h2>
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

        <section id="tracking" class="overflow-hidden bg-slate-900 py-20 text-white sm:py-24 lg:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col items-center gap-12 lg:flex-row lg:gap-16">
                    <div class="relative lg:w-1/2">
                        <div class="absolute -left-12 -top-12 h-64 w-64 rounded-full bg-[#006565]/20 blur-3xl"></div>
                        <img
                            alt="Industrial Dashboard"
                            class="relative z-10 rounded-2xl border border-slate-800 shadow-2xl"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuCDET636T93TGA-aQh6sRod5aAhgP7RLLVgCYQJGqGvKMsXgHfOHz8hioDfZXnokGCs6qwuXEhdc_rvL3sC_E741mB0eDp5o-aeASXfovz4PsvaYRDfKScPovJ-qYpJndPuqN03WsbZB4I2Yc2iwohPEx8E1oQldklBQokiSovfUHrxVbMWSYqYV30mhKpw4EC_lHi9mnscq3JS8vRxLZAu7W7aCmrpYanF3_3ua7vD3LHMcNgsL2AFocC9FIPgxUzu97WqRREE8Eo"
                        >
                    </div>

                    <div class="space-y-12 lg:w-1/2">
                        <div>
                            <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-[#93f2f2]">Workflow Visibility</p>
                            <h2 class="mb-6 text-4xl font-black">Built around role-based garage operations</h2>
                            <p class="max-w-2xl text-base leading-8 text-slate-400 md:text-lg">
                                Receptionists, mechanics, inventory managers, and finance staff each get the views they need to keep requests moving and avoid manual handoff errors.
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-8 border-t border-slate-800 pt-8">
                            <div>
                                <div class="mb-1 text-3xl font-bold text-[#008080] md:text-[2rem]">40%</div>
                                <div class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Role Views</div>
                            </div>
                            <div>
                                <div class="mb-1 text-3xl font-bold text-[#008080] md:text-[2rem]">24/7</div>
                                <div class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Live Status Updates</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="reports" class="bg-slate-50 py-20 sm:py-24">
            <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                <h2 class="mb-12 text-3xl font-black text-slate-900">Why the system stays organized</h2>
                <div class="grid grid-cols-1 gap-10 md:grid-cols-3">
                    <div class="flex flex-col items-center">
                        <div class="mb-4 text-[#008080]">
                            <span class="material-symbols-outlined text-5xl" aria-hidden="true">lock</span>
                        </div>
                        <h3 class="mb-2 text-xl font-semibold text-slate-900">Audit Trail</h3>
                        <p class="max-w-xs text-sm leading-6 text-slate-600">Track changes across requests, approvals, invoices, and stock movements for accountability.</p>
                    </div>
                    <div class="flex flex-col items-center">
                        <div class="mb-4 text-[#008080]">
                            <span class="material-symbols-outlined text-5xl" aria-hidden="true">cloud_done</span>
                        </div>
                        <h3 class="mb-2 text-xl font-semibold text-slate-900">Notifications</h3>
                        <p class="max-w-xs text-sm leading-6 text-slate-600">Keep teams updated when a request changes status, parts are issued, or approvals are ready.</p>
                    </div>
                    <div class="flex flex-col items-center">
                        <div class="mb-4 text-[#008080]">
                            <span class="material-symbols-outlined text-5xl" aria-hidden="true">verified_user</span>
                        </div>
                        <h3 class="mb-2 text-xl font-semibold text-slate-900">Role Access</h3>
                        <p class="max-w-xs text-sm leading-6 text-slate-600">Control what reception, mechanics, inventory, and admin users can see and update.</p>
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
                        <a href="{{ route('login') }}" class="rounded-xl bg-[#006565] px-10 py-4 text-lg font-bold text-white transition-all hover:-translate-y-1 hover:shadow-xl">Open Dashboard</a>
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
</body>
</html>