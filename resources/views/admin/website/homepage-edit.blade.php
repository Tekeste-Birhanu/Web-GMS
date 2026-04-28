@push('styles')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
@endpush

<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <h2 class="text-xl font-semibold text-slate-800">{{ __('Website content') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Edit the page as visitors see it, then save.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('homepage') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    {{ __('View live site') }}
            </a>
            </div>
        </div>
    </x-slot>

    <div class="pb-10">
        <div class="mx-auto max-w-[100rem] px-4 sm:px-6 lg:px-8">
            @if (session('status') === 'website-content-updated')
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ __('Website content saved.') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">{{ __('Please fix the errors highlighted on the page.') }}</p>
                </div>
            @endif

            <form id="website-content-form" method="post" action="{{ route('admin.website.homepage.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <h3 class="text-sm font-semibold text-slate-800">{{ __('Page setup') }}</h3>
                    <p class="mt-2 text-xs text-slate-500">{{ __('Marketing homepage tab title. Brand name is used across the dashboard, login, receipts, and public site.') }}</p>
                    <label class="mt-3 block text-sm font-medium text-slate-700" for="page_title">{{ __('Page title') }}</label>
                    <input id="page_title" name="page_title" type="text" value="{{ old('page_title', $content['page_title']) }}" required
                        class="mt-1 block w-full max-w-xl rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                    @error('page_title') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    <label class="mt-4 block text-sm font-medium text-slate-700" for="brand_name">{{ __('Brand name') }}</label>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Application-wide name next to the logo and in titles where the product brand appears.') }}</p>
                    <input id="brand_name" name="brand_name" type="text" value="{{ old('brand_name', data_get($content, 'brand_name')) }}" required
                        class="mt-1 block w-full max-w-xl rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                    @error('brand_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    <label class="mt-4 block text-sm font-medium text-slate-700" for="brand_short">{{ __('Short brand (mobile)') }}</label>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Optional short label shown on small mobile widths. Leave blank to auto-use the first word of the brand name.') }}</p>
                    <input id="brand_short" name="brand_short" type="text" value="{{ old('brand_short', data_get($content, 'brand_short')) }}"
                        class="mt-1 block w-full max-w-sm rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                    @error('brand_short') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="overflow-hidden rounded-xl border-2 border-dashed border-teal-200 bg-[#f6faf9] shadow-inner" style="font-family: 'Inter', sans-serif;">
                    @include('website.partials.landing-content', ['c' => $content, 'editable' => true])
            </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-slate-200 pt-6">
                    <a href="{{ route('dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">{{ __('Cancel') }}</a>
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                        {{ __('Save changes') }}
                    </button>
                </div>
            </form>

            <template id="service-card-template">
                <article class="group relative w-full shrink-0 rounded-xl border border-slate-200 bg-white p-8 ring-1 ring-teal-100 transition-all hover:border-[#008080] sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)]" data-service-card-row>
                    <button type="button" class="remove-service-card absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700" data-remove-service-card>{{ __('Remove') }}</button>
                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-lg bg-slate-50 text-[#006565] transition-all group-hover:bg-[#008080] group-hover:text-white">
                        <span class="inline-flex items-center justify-center icon-preview"><span class="material-symbols-outlined text-[24px]" aria-hidden="true">build</span></span>
                    </div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Icon') }}</label>
                    <select name="services[cards][__INDEX__][icon]" required class="service-card-icon-select mb-4 block w-full rounded-md border border-slate-300 bg-white text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        @foreach (config('marketing_icons.service_icons', []) as $slug => $label)
                            <option value="{{ $slug }}" @selected($slug === 'build')>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Card title') }}</label>
                    <input name="services[cards][__INDEX__][title]" type="text" value="" required
                        class="mb-4 block w-full rounded-md border border-slate-300 text-xl font-semibold text-slate-900 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Bullets (one per line)') }}</label>
                    <textarea name="services[cards][__INDEX__][bullets]" rows="6" placeholder="{{ __('One bullet per line') }}"
                        class="block w-full rounded-md border border-slate-300 font-mono text-sm text-slate-700 shadow-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                </article>
            </template>

            <template id="contact-card-template">
                <div class="relative w-full shrink-0 rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm ring-1 ring-teal-100 sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)]" data-contact-card-row>
                    <button type="button" class="absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700" data-remove-contact-card>{{ __('Remove') }}</button>
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-[#008080]">
                        <span class="inline-flex items-center justify-center contact-icon-preview"><span class="material-symbols-outlined text-3xl" aria-hidden="true">mail</span></span>
                    </div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Icon') }}</label>
                    <select name="contact[cards][__INDEX__][icon]" required class="contact-card-icon-select mb-3 w-full rounded-md border border-slate-300 bg-white text-center text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        @foreach (config('marketing_icons.contact_icons', []) as $slug => $label)
                            <option value="{{ $slug }}" @selected($slug === 'mail')>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Card title') }}</label>
                    <input type="text" name="contact[cards][__INDEX__][title]" value="" required
                        class="mb-3 w-full rounded-md border border-slate-300 text-center text-xl font-semibold text-slate-900 focus:border-teal-500 focus:ring-teal-500">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Text') }}</label>
                    <textarea name="contact[cards][__INDEX__][body]" rows="3" required
                        class="mb-3 w-full rounded-md border border-slate-300 text-center text-sm text-slate-600 focus:border-teal-500 focus:ring-teal-500"></textarea>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Link (optional)') }}</label>
                    <input type="text" name="contact[cards][__INDEX__][href]" value="" placeholder="mailto:… tel:… https://…"
                        class="w-full rounded-md border border-slate-200 text-center text-xs text-slate-600 focus:border-teal-500 focus:ring-teal-500">
                    </div>
            </template>
        </div>
    </div>

    <script type="application/json" id="marketing-brand-svg-urls">{!! json_encode(\App\Support\MarketingIcon::brandSvgUrlMap()) !!}</script>
    <script>
        (() => {
            const brandSvgUrls = JSON.parse(document.getElementById('marketing-brand-svg-urls')?.textContent || '{}');

            const escapeHtml = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');

            const container = document.getElementById('service-cards');
            const template = document.getElementById('service-card-template');
            const addBtn = document.getElementById('add-service-card');
            const form = document.getElementById('website-content-form');

            const reindexServiceCards = () => {
                if (!container) return;
                container.querySelectorAll('[data-service-card-row]').forEach((row, index) => {
                    row.querySelectorAll('[name^="services[cards]"]').forEach((el) => {
                        el.name = el.name.replace(/services\[cards\]\[\d+]/, `services[cards][${index}]`);
                    });
                });
            };

            const syncIconPreview = (row) => {
                const sel = row.querySelector('select.service-card-icon-select');
                const preview = row.querySelector('.icon-preview');
                if (!sel || !preview) return;
                const sync = () => {
                    const v = (sel.value || 'build').trim() || 'build';
                    const url = brandSvgUrls[v];
                    if (url) {
                        preview.innerHTML = `<img src="${escapeHtml(url)}" alt="" class="h-6 w-6 object-contain" width="24" height="24" loading="lazy" decoding="async" />`;
                    } else {
                        preview.innerHTML = `<span class="material-symbols-outlined text-[24px]" aria-hidden="true">${escapeHtml(v)}</span>`;
                    }
                };
                sel.removeEventListener('change', sel._iconSync);
                sel.removeEventListener('input', sel._iconSync);
                sel._iconSync = sync;
                sel.addEventListener('change', sync);
                sel.addEventListener('input', sync);
                sync();
            };

            const bindServiceRow = (row) => {
                row.querySelector('[data-remove-service-card]')?.addEventListener('click', () => {
                    row.remove();
                    reindexServiceCards();
                });
                syncIconPreview(row);
            };

            container?.querySelectorAll('[data-service-card-row]').forEach(bindServiceRow);

            addBtn?.addEventListener('click', () => {
                if (!template || !container) return;
                const idx = container.querySelectorAll('[data-service-card-row]').length;
                const html = template.innerHTML.replace(/__INDEX__/g, String(idx));
                const wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                const row = wrap.firstElementChild;
                if (!row) return;
                container.appendChild(row);
                bindServiceRow(row);
                reindexServiceCards();
            });

            const contactContainer = document.getElementById('contact-cards');
            const contactTemplate = document.getElementById('contact-card-template');
            const addContactBtn = document.getElementById('add-contact-card');

            const reindexContactCards = () => {
                if (!contactContainer) return;
                contactContainer.querySelectorAll('[data-contact-card-row]').forEach((row, index) => {
                    row.querySelectorAll('[name^="contact[cards]"]').forEach((el) => {
                        el.name = el.name.replace(/contact\[cards\]\[\d+]/, `contact[cards][${index}]`);
                    });
                });
            };

            const syncContactIconPreview = (row) => {
                const sel = row.querySelector('select.contact-card-icon-select');
                const preview = row.querySelector('.contact-icon-preview');
                if (!sel || !preview) return;
                const sync = () => {
                    const v = (sel.value || 'mail').trim() || 'mail';
                    const url = brandSvgUrls[v];
                    if (url) {
                        preview.innerHTML = `<img src="${escapeHtml(url)}" alt="" class="h-8 w-8 object-contain" width="24" height="24" loading="lazy" decoding="async" />`;
                    } else {
                        preview.innerHTML = `<span class="material-symbols-outlined text-3xl" aria-hidden="true">${escapeHtml(v)}</span>`;
                    }
                };
                sel.removeEventListener('change', sel._contactIconSync);
                sel.removeEventListener('input', sel._contactIconSync);
                sel._contactIconSync = sync;
                sel.addEventListener('change', sync);
                sel.addEventListener('input', sync);
                sync();
            };

            const bindContactRow = (row) => {
                row.querySelector('[data-remove-contact-card]')?.addEventListener('click', () => {
                    row.remove();
                    reindexContactCards();
                });
                syncContactIconPreview(row);
            };

            contactContainer?.querySelectorAll('[data-contact-card-row]').forEach(bindContactRow);

            addContactBtn?.addEventListener('click', () => {
                if (!contactTemplate || !contactContainer) return;
                const idx = contactContainer.querySelectorAll('[data-contact-card-row]').length;
                const html = contactTemplate.innerHTML.replace(/__INDEX__/g, String(idx));
                const wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                const row = wrap.firstElementChild;
                if (!row) return;
                contactContainer.appendChild(row);
                bindContactRow(row);
                reindexContactCards();
            });

            form?.addEventListener('submit', () => {
                reindexServiceCards();
                reindexContactCards();
            });
        })();
    </script>
</x-app-layout>
