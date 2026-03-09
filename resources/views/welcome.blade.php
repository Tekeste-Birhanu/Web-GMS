<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $content = $content ?? \App\Support\HomepageContent::defaults();
        $testimonials = $testimonials ?? collect();
    @endphp
    <title>{{ $content['page_title'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus+jakarta+sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    <style>
        :root {
            --bg: #f4f7fb;
            --surface: #ffffff;
            --surface-soft: #f8fafc;
            --ink: #0f172a;
            --muted: #475569;
            --line: #d7dee8;
            --brand: #123b7a;
            --brand-strong: #0e2f60;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 12% 5%, #dbeafe 0%, transparent 34%),
                radial-gradient(circle at 88% 6%, #e2e8f0 0%, transparent 28%),
                linear-gradient(180deg, #f8fbff 0%, var(--bg) 100%);
        }

        .container {
            max-width: 1160px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .nav {
            position: sticky;
            top: 0;
            z-index: 20;
            backdrop-filter: blur(10px);
            background: rgba(248, 251, 255, .9);
            border-bottom: 1px solid var(--line);
        }

        .nav-inner {
            min-height: 74px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: .01em;
        }

        .lang {
            display: flex;
            align-items: center;
            gap: 6px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
            padding: 5px;
        }

        .lang b {
            margin: 0 7px 0 8px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .05em;
            font-size: 11px;
        }

        .lang button {
            border: 0;
            border-radius: 8px;
            padding: 7px 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .hero {
            padding: 72px 0 46px;
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 24px;
            align-items: center;
        }

        .badge {
            display: inline-block;
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            color: var(--brand);
            border-radius: 999px;
            padding: 7px 12px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        h1 {
            margin: 18px 0 14px;
            font-size: clamp(2.15rem, 4.4vw, 3.7rem);
            line-height: 1.05;
            letter-spacing: -0.03em;
        }

        .lead {
            margin: 0;
            color: var(--muted);
            font-size: 1.05rem;
            line-height: 1.8;
            max-width: 58ch;
        }

        .cta {
            margin-top: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            border-radius: 12px;
            padding: 13px 18px;
            font-size: .95rem;
            font-weight: 800;
            border: 1px solid transparent;
            transition: all .16s ease;
        }

        .btn-main {
            background: var(--brand);
            color: #fff;
        }
        .btn-main:hover { background: var(--brand-strong); }

        .btn-alt {
            background: var(--surface);
            color: var(--ink);
            border-color: var(--line);
        }
        .btn-alt:hover { background: var(--surface-soft); }

        .metrics {
            margin-top: 24px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .metric {
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
            padding: 12px;
        }

        .metric strong {
            display: block;
            font-size: 1.2rem;
            color: var(--brand);
        }

        .metric span {
            font-size: .8rem;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .04em;
            font-weight: 700;
        }

        .panel {
            border: 1px solid var(--line);
            border-radius: 18px;
            background: var(--surface);
            padding: 20px;
            box-shadow: 0 20px 44px rgba(15, 23, 42, .08);
        }

        .panel h3 {
            margin: 0 0 10px;
            font-size: 1.18rem;
        }

        .panel p {
            margin: 0;
            color: var(--muted);
            line-height: 1.7;
            font-size: .95rem;
        }

        .panel-list {
            margin: 16px 0 0;
            padding: 0;
            list-style: none;
            display: grid;
            gap: 10px;
        }

        .panel-list li {
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--surface-soft);
            padding: 10px 12px;
            font-size: .9rem;
            color: #334155;
            font-weight: 600;
        }

        .section-title {
            margin: 0;
            font-size: 1.45rem;
            letter-spacing: -0.01em;
        }

        .section-sub {
            margin: 8px 0 0;
            color: var(--muted);
            line-height: 1.7;
        }

        .grid {
            margin-top: 18px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .card {
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--surface);
            padding: 16px;
        }

        .card h4 {
            margin: 0 0 8px;
            font-size: 1rem;
        }

        .card p {
            margin: 0;
            color: var(--muted);
            font-size: .93rem;
            line-height: 1.65;
        }

        .testimonials {
            margin-top: 24px;
        }

        .testimonial-grid {
            margin-top: 14px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .testimonial-card {
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--surface);
            padding: 16px;
        }

        .testimonial-meta {
            margin-top: 10px;
            font-size: .82rem;
            color: var(--muted);
        }

        .final {
            margin-top: 20px;
            border: 1px solid #bfdbfe;
            border-radius: 16px;
            background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%);
            padding: 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .final h3 {
            margin: 0 0 5px;
            font-size: 1.24rem;
        }

        .final p {
            margin: 0;
            color: #334155;
            font-size: .94rem;
        }

        footer {
            margin-top: 24px;
            padding: 16px 0 26px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: .9rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 10px;
        }

        @media (max-width: 980px) {
            .hero { grid-template-columns: 1fr; }
            .grid { grid-template-columns: 1fr 1fr; }
            .testimonial-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 700px) {
            .container { padding: 0 16px; }

            .nav-inner {
                min-height: auto;
                padding: 10px 0;
                gap: 8px;
                align-items: center;
            }

            .brand {
                font-size: .98rem;
                gap: 10px;
            }

            .brand svg {
                height: 30px !important;
            }

            .lang {
                width: auto;
                gap: 4px;
                padding: 4px;
                border-radius: 10px;
                margin-left: auto;
            }

            .lang b {
                display: none;
            }

            .lang button {
                min-width: 44px;
                padding: 7px 10px;
            }

            .hero {
                padding-top: 34px;
                gap: 18px;
            }

            h1 {
                margin: 14px 0 12px;
                font-size: clamp(2rem, 9vw, 2.6rem);
                line-height: 1.08;
            }

            .lead {
                font-size: 1rem;
                line-height: 1.7;
            }

            .cta {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .cta .btn {
                width: 100%;
                padding: 12px 14px;
            }

            .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .metrics .metric:last-child { grid-column: 1 / -1; }
            .grid { grid-template-columns: 1fr; }
            .testimonial-grid { grid-template-columns: 1fr; }

            .panel {
                padding: 16px;
            }

            .final {
                padding: 16px;
            }

            .final .cta {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="nav">
        <div class="container nav-inner">
            <div class="brand">
                <x-application-logo style="height: 34px; width: auto;" />
                <span>{{ $content['brand_name'] }}</span>
            </div>

            <div class="lang">
                <b>{{ __('Language') }}</b>
                <form method="POST" action="{{ route('locale.switch') }}" style="margin:0;">
                    @csrf
                    <input type="hidden" name="locale" value="en">
                    <button type="submit" style="background: {{ app()->getLocale() === 'en' ? '#123b7a' : '#fff' }}; color: {{ app()->getLocale() === 'en' ? '#fff' : '#334155' }};">EN</button>
                </form>
                <form method="POST" action="{{ route('locale.switch') }}" style="margin:0;">
                    @csrf
                    <input type="hidden" name="locale" value="am">
                    <button type="submit" style="background: {{ app()->getLocale() === 'am' ? '#123b7a' : '#fff' }}; color: {{ app()->getLocale() === 'am' ? '#fff' : '#334155' }};">AM</button>
                </form>
            </div>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <div>
                <span class="badge">{{ $content['location_badge'] }}</span>
                <h1>{{ $content['hero_title'] }}</h1>
                <p class="lead">
                    {{ $content['hero_lead'] }}
                </p>

                <div class="cta">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="btn btn-main">{{ __('Login') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-alt">{{ __('Register') }}</a>
                    @endif
                </div>

                <div class="metrics">
                    <div class="metric"><strong>{{ $content['metric_1_value'] }}</strong><span>{{ $content['metric_1_label'] }}</span></div>
                    <div class="metric"><strong>{{ $content['metric_2_value'] }}</strong><span>{{ $content['metric_2_label'] }}</span></div>
                    <div class="metric"><strong>{{ $content['metric_3_value'] }}</strong><span>{{ $content['metric_3_label'] }}</span></div>
                </div>
            </div>

            <aside class="panel">
                <h3>{{ $content['panel_title'] }}</h3>
                <p>
                    {{ $content['panel_body'] }}
                </p>
                <ul class="panel-list">
                    <li>{{ $content['panel_item_1'] }}</li>
                    <li>{{ $content['panel_item_2'] }}</li>
                    <li>{{ $content['panel_item_3'] }}</li>
                    <li>{{ $content['panel_item_4'] }}</li>
                </ul>
            </aside>
        </section>

        <section>
            <h2 class="section-title">{{ $content['section_title'] }}</h2>
            <p class="section-sub">{{ $content['section_sub'] }}</p>

            <div class="grid">
                <article class="card">
                    <h4>{{ $content['card_1_title'] }}</h4>
                    <p>{{ $content['card_1_body'] }}</p>
                </article>
                <article class="card">
                    <h4>{{ $content['card_2_title'] }}</h4>
                    <p>{{ $content['card_2_body'] }}</p>
                </article>
                <article class="card">
                    <h4>{{ $content['card_3_title'] }}</h4>
                    <p>{{ $content['card_3_body'] }}</p>
                </article>
                <article class="card">
                    <h4>{{ $content['card_4_title'] }}</h4>
                    <p>{{ $content['card_4_body'] }}</p>
                </article>
                <article class="card">
                    <h4>{{ $content['card_5_title'] }}</h4>
                    <p>{{ $content['card_5_body'] }}</p>
                </article>
                <article class="card">
                    <h4>{{ $content['card_6_title'] }}</h4>
                    <p>{{ $content['card_6_body'] }}</p>
                </article>
            </div>
        </section>

        @if ($testimonials->isNotEmpty())
            <section class="testimonials">
                <h2 class="section-title">{{ __('Customer Testimonials') }}</h2>
                <p class="section-sub">{{ __('Published feedback approved by admin.') }}</p>
                <div class="testimonial-grid">
                    @foreach ($testimonials as $testimonial)
                        <article class="testimonial-card">
                            <p>{{ $testimonial->comment }}</p>
                            <p class="testimonial-meta">
                                {{ str_repeat('★', (int) $testimonial->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $testimonial->rating)) }}
                                | {{ $testimonial->customer?->name ?? __('Customer') }}
                                @if ($testimonial->serviceRequest?->vehicle_plate)
                                    | {{ $testimonial->serviceRequest->vehicle_plate }}
                                @endif
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="final">
            <div>
                <h3>{{ $content['final_title'] }}</h3>
                <p>{{ $content['final_sub'] }}</p>
            </div>
            <div class="cta" style="margin-top:0;">
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="btn btn-main">Get Started</a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="btn btn-alt">Create Account</a>
                @endif
            </div>
        </section>

        <footer>
            <span>{{ $content['footer_left'] }}</span>
            <span>{{ $content['footer_right'] }}</span>
        </footer>
    </main>
</body>
</html>
