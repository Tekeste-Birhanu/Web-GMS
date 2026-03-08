<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-slate-800">{{ __('Homepage Editing Mode') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Click any highlighted text to edit inline, then save to publish.') }}</p>
            </div>
            <a href="{{ route('homepage') }}" target="_blank" class="inline-flex items-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                {{ __('Open Public Homepage') }}
            </a>
        </div>
    </x-slot>

    @php
        $v = fn (string $key): string => (string) old($key, $content[$key] ?? '');
        $fields = [
            'brand_name',
            'page_title',
            'location_badge',
            'hero_title',
            'hero_lead',
            'metric_1_value',
            'metric_1_label',
            'metric_2_value',
            'metric_2_label',
            'metric_3_value',
            'metric_3_label',
            'panel_title',
            'panel_body',
            'panel_item_1',
            'panel_item_2',
            'panel_item_3',
            'panel_item_4',
            'section_title',
            'section_sub',
            'card_1_title',
            'card_1_body',
            'card_2_title',
            'card_2_body',
            'card_3_title',
            'card_3_body',
            'card_4_title',
            'card_4_body',
            'card_5_title',
            'card_5_body',
            'card_6_title',
            'card_6_body',
            'final_title',
            'final_sub',
            'footer_left',
            'footer_right',
        ];
        $limits = [
            'brand_name' => 120,
            'page_title' => 180,
            'location_badge' => 120,
            'hero_title' => 255,
            'hero_lead' => 1200,
            'metric_1_value' => 40,
            'metric_1_label' => 80,
            'metric_2_value' => 40,
            'metric_2_label' => 80,
            'metric_3_value' => 40,
            'metric_3_label' => 80,
            'panel_title' => 160,
            'panel_body' => 1000,
            'panel_item_1' => 160,
            'panel_item_2' => 160,
            'panel_item_3' => 160,
            'panel_item_4' => 160,
            'section_title' => 180,
            'section_sub' => 800,
            'card_1_title' => 120,
            'card_1_body' => 600,
            'card_2_title' => 120,
            'card_2_body' => 600,
            'card_3_title' => 120,
            'card_3_body' => 600,
            'card_4_title' => 120,
            'card_4_body' => 600,
            'card_5_title' => 120,
            'card_5_body' => 600,
            'card_6_title' => 120,
            'card_6_body' => 600,
            'final_title' => 180,
            'final_sub' => 600,
            'footer_left' => 180,
            'footer_right' => 180,
        ];
        $fieldMeta = [];
        foreach ($fields as $field) {
            $fieldMeta[$field] = [
                'label' => ucwords(str_replace('_', ' ', $field)),
                'max' => $limits[$field] ?? 255,
            ];
        }
    @endphp

    <style>
        .editor-wrap { max-width: 1140px; margin: 0 auto; padding: 0 16px; }
        .editor-toolbar {
            position: sticky;
            top: 0;
            z-index: 15;
            margin: 18px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border: 1px solid #d7dee8;
            border-radius: 14px;
            background: #ffffff;
            padding: 12px;
        }
        .editor-status { font-size: 0.9rem; color: #475569; }
        .editor-actions { display: flex; gap: 10px; }
        .editor-preview {
            border: 1px solid #d7dee8;
            border-radius: 18px;
            background: radial-gradient(circle at 12% 5%, #dbeafe 0%, transparent 34%), linear-gradient(180deg, #f8fbff 0%, #f4f7fb 100%);
            padding: 22px;
        }
        .meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
        .meta-card { border: 1px solid #d7dee8; border-radius: 12px; background: #fff; padding: 10px; }
        .meta-card-label { font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 5px; }
        .hero { display: grid; grid-template-columns: 1.08fr .92fr; gap: 22px; align-items: start; }
        .badge {
            display: inline-block;
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            color: #123b7a;
            border-radius: 999px;
            padding: 7px 12px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .hero h1 { margin: 14px 0 12px; font-size: clamp(2rem, 4.2vw, 3.35rem); line-height: 1.08; letter-spacing: -0.03em; color: #0f172a; }
        .lead { margin: 0; color: #475569; font-size: 1.02rem; line-height: 1.72; }
        .cta { margin-top: 24px; display: flex; gap: 10px; flex-wrap: wrap; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            padding: 11px 18px;
            font-size: .95rem;
            font-weight: 800;
            border: 1px solid transparent;
        }
        .btn-main { background: #123b7a; color: #fff; }
        .btn-alt { background: #fff; color: #0f172a; border-color: #d7dee8; }
        .metrics { margin-top: 20px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .metric { border: 1px solid #d7dee8; border-radius: 12px; background: #fff; padding: 12px; }
        .metric strong { display: block; font-size: 1.2rem; color: #123b7a; }
        .metric span { font-size: .8rem; color: #475569; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; }
        .panel { border: 1px solid #d7dee8; border-radius: 16px; background: #fff; padding: 18px; box-shadow: 0 20px 44px rgba(15, 23, 42, .08); }
        .panel h3 { margin: 0 0 8px; font-size: 1.5rem; color: #0f172a; }
        .panel p { margin: 0; color: #475569; line-height: 1.68; }
        .panel-list { margin: 14px 0 0; padding: 0; list-style: none; display: grid; gap: 9px; }
        .panel-list li { border: 1px solid #d7dee8; border-radius: 10px; background: #f8fafc; padding: 10px 12px; font-size: .92rem; color: #334155; font-weight: 600; }
        .section-title { margin: 28px 0 0; font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em; }
        .section-sub { margin: 8px 0 0; color: #475569; line-height: 1.72; }
        .grid { margin-top: 16px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        .card { border: 1px solid #d7dee8; border-radius: 14px; background: #fff; padding: 16px; }
        .card h4 { margin: 0 0 8px; font-size: 1rem; color: #0f172a; }
        .card p { margin: 0; color: #475569; line-height: 1.66; }
        .final {
            margin-top: 18px;
            border: 1px solid #bfdbfe;
            border-radius: 16px;
            background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%);
            padding: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .final h3 { margin: 0 0 4px; font-size: 1.2rem; color: #0f172a; }
        .final p { margin: 0; color: #334155; }
        .footer { margin-top: 20px; padding-top: 14px; border-top: 1px solid #d7dee8; color: #475569; font-size: .9rem; display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }

        .editable {
            position: relative;
            border-radius: 6px;
            outline: none;
            transition: background-color .12s ease, box-shadow .12s ease;
        }
        .editable:hover { background: rgba(14, 165, 233, .10); }
        .editable:focus {
            background: rgba(14, 165, 233, .14);
            box-shadow: 0 0 0 2px rgba(14, 165, 233, .35);
        }
        .editable[data-label]:hover::before,
        .editable[data-label]:focus::before {
            content: attr(data-label);
            position: absolute;
            top: -22px;
            left: 0;
            z-index: 2;
            padding: 2px 6px;
            border-radius: 999px;
            background: #0f172a;
            color: #fff;
            font-size: 10px;
            letter-spacing: .04em;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
            pointer-events: none;
        }
        .editable[data-max]:hover::after,
        .editable[data-max]:focus::after {
            content: attr(data-count) ' / ' attr(data-max);
            position: absolute;
            right: 0;
            bottom: -18px;
            z-index: 2;
            padding: 1px 6px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #334155;
            font-size: 10px;
            letter-spacing: .03em;
            font-weight: 700;
            white-space: nowrap;
            pointer-events: none;
        }
        .editable.is-over-limit {
            background: rgba(248, 113, 113, .12) !important;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, .35) !important;
        }

        @media (max-width: 980px) {
            .hero { grid-template-columns: 1fr; }
            .grid { grid-template-columns: 1fr 1fr; }
            .meta-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 700px) {
            .editor-wrap { padding: 0 10px; }
            .editor-toolbar { flex-direction: column; align-items: flex-start; }
            .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .metrics .metric:last-child { grid-column: 1 / -1; }
            .grid { grid-template-columns: 1fr; }
        }
    </style>

    <div class="py-6">
        <div class="editor-wrap">
            @if (session('status') === 'homepage-content-updated')
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ __('Homepage content updated successfully.') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-semibold">{{ __('Save failed. Please correct highlighted content lengths and try again.') }}</p>
                </div>
            @endif

            <div class="editor-toolbar">
                <p id="editor-status" class="editor-status">{{ __('No unsaved changes yet.') }}</p>
                <div class="editor-actions">
                    <button id="discard-changes" type="button" class="inline-flex items-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('Discard') }}</button>
                    <button id="save-content" type="button" class="inline-flex items-center rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50 disabled:cursor-not-allowed" disabled>{{ __('Save & Publish') }}</button>
                </div>
            </div>

            <section class="editor-preview">
                <div class="meta-grid">
                    <article class="meta-card">
                        <p class="meta-card-label">{{ __('Brand Name') }}</p>
                        <div class="editable" data-field="brand_name" contenteditable="true">{{ $v('brand_name') }}</div>
                    </article>
                    <article class="meta-card">
                        <p class="meta-card-label">{{ __('Browser Title') }}</p>
                        <div class="editable" data-field="page_title" contenteditable="true">{{ $v('page_title') }}</div>
                    </article>
                </div>

                <section class="hero">
                    <div>
                        <span class="badge editable" data-field="location_badge" contenteditable="true">{{ $v('location_badge') }}</span>
                        <h1 class="editable" data-field="hero_title" data-multiline="true" contenteditable="true">{{ $v('hero_title') }}</h1>
                        <p class="lead editable" data-field="hero_lead" data-multiline="true" contenteditable="true">{{ $v('hero_lead') }}</p>

                        <div class="cta">
                            <span class="btn btn-main">{{ __('Login') }}</span>
                            <span class="btn btn-alt">{{ __('Register') }}</span>
                        </div>

                        <div class="metrics">
                            <article class="metric">
                                <strong class="editable" data-field="metric_1_value" contenteditable="true">{{ $v('metric_1_value') }}</strong>
                                <span class="editable" data-field="metric_1_label" contenteditable="true">{{ $v('metric_1_label') }}</span>
                            </article>
                            <article class="metric">
                                <strong class="editable" data-field="metric_2_value" contenteditable="true">{{ $v('metric_2_value') }}</strong>
                                <span class="editable" data-field="metric_2_label" contenteditable="true">{{ $v('metric_2_label') }}</span>
                            </article>
                            <article class="metric">
                                <strong class="editable" data-field="metric_3_value" contenteditable="true">{{ $v('metric_3_value') }}</strong>
                                <span class="editable" data-field="metric_3_label" contenteditable="true">{{ $v('metric_3_label') }}</span>
                            </article>
                        </div>
                    </div>

                    <aside class="panel">
                        <h3 class="editable" data-field="panel_title" contenteditable="true">{{ $v('panel_title') }}</h3>
                        <p class="editable" data-field="panel_body" data-multiline="true" contenteditable="true">{{ $v('panel_body') }}</p>
                        <ul class="panel-list">
                            <li class="editable" data-field="panel_item_1" contenteditable="true">{{ $v('panel_item_1') }}</li>
                            <li class="editable" data-field="panel_item_2" contenteditable="true">{{ $v('panel_item_2') }}</li>
                            <li class="editable" data-field="panel_item_3" contenteditable="true">{{ $v('panel_item_3') }}</li>
                            <li class="editable" data-field="panel_item_4" contenteditable="true">{{ $v('panel_item_4') }}</li>
                        </ul>
                    </aside>
                </section>

                <section>
                    <h2 class="section-title editable" data-field="section_title" contenteditable="true">{{ $v('section_title') }}</h2>
                    <p class="section-sub editable" data-field="section_sub" data-multiline="true" contenteditable="true">{{ $v('section_sub') }}</p>

                    <div class="grid">
                        @for ($i = 1; $i <= 6; $i++)
                            <article class="card">
                                <h4 class="editable" data-field="{{ 'card_'.$i.'_title' }}" contenteditable="true">{{ $v('card_'.$i.'_title') }}</h4>
                                <p class="editable" data-field="{{ 'card_'.$i.'_body' }}" data-multiline="true" contenteditable="true">{{ $v('card_'.$i.'_body') }}</p>
                            </article>
                        @endfor
                    </div>
                </section>

                <section class="final">
                    <div>
                        <h3 class="editable" data-field="final_title" contenteditable="true">{{ $v('final_title') }}</h3>
                        <p class="editable" data-field="final_sub" contenteditable="true">{{ $v('final_sub') }}</p>
                    </div>
                    <div class="cta" style="margin-top:0;">
                        <span class="btn btn-main">Get Started</span>
                        <span class="btn btn-alt">Create Account</span>
                    </div>
                </section>

                <footer class="footer">
                    <span class="editable" data-field="footer_left" contenteditable="true">{{ $v('footer_left') }}</span>
                    <span class="editable" data-field="footer_right" contenteditable="true">{{ $v('footer_right') }}</span>
                </footer>
            </section>

            <form id="homepage-inline-form" method="POST" action="{{ route('admin.website.homepage.update') }}" class="hidden">
                @csrf
                @method('PUT')
                @foreach ($fields as $field)
                    <input type="hidden" name="{{ $field }}" id="{{ $field }}-input" value="{{ $v($field) }}">
                @endforeach
            </form>
        </div>
    </div>

    <script>
        (() => {
            const fieldMeta = @json($fieldMeta);
            const fields = Array.from(document.querySelectorAll('.editable[data-field]'));
            const saveButton = document.getElementById('save-content');
            const discardButton = document.getElementById('discard-changes');
            const status = document.getElementById('editor-status');
            const form = document.getElementById('homepage-inline-form');
            const storageKey = 'homepage-inline-draft-v1';
            let draftSavedAt = null;
            let draftTimer = null;
            let isSubmitting = false;

            const readFieldValue = (element) => {
                const isMultiline = element.dataset.multiline === 'true';
                const text = element.innerText.replace(/\u00A0/g, ' ');
                return isMultiline ? text.trim() : text.replace(/\s+/g, ' ').trim();
            };

            const updateCounter = (element) => {
                const field = element.dataset.field;
                const meta = fieldMeta[field] ?? null;
                const value = readFieldValue(element);
                const count = value.length;
                const max = meta?.max ?? 0;
                element.dataset.label = meta?.label ?? field;
                element.dataset.max = String(max);
                element.dataset.count = String(count);
                element.classList.toggle('is-over-limit', count > max);
            };

            const allWithinLimits = () => fields.every((el) => !el.classList.contains('is-over-limit'));

            const baseline = new Map(fields.map((el) => [el.dataset.field, readFieldValue(el)]));

            const hasChanges = () => fields.some((el) => baseline.get(el.dataset.field) !== readFieldValue(el));

            const saveDraft = () => {
                const values = {};
                fields.forEach((element) => {
                    values[element.dataset.field] = readFieldValue(element);
                });
                draftSavedAt = Date.now();
                localStorage.setItem(storageKey, JSON.stringify({
                    savedAt: draftSavedAt,
                    values,
                }));
            };

            const scheduleDraftSave = () => {
                clearTimeout(draftTimer);
                draftTimer = setTimeout(saveDraft, 450);
            };

            const clearDraft = () => {
                localStorage.removeItem(storageKey);
                draftSavedAt = null;
            };

            const updateStatus = () => {
                const changed = hasChanges();
                const withinLimits = allWithinLimits();
                saveButton.disabled = !changed || !withinLimits;
                if (!withinLimits) {
                    status.textContent = 'Some fields exceed max length. Reduce text before publishing.';
                    return;
                }
                if (changed && draftSavedAt) {
                    status.textContent = `Draft saved locally at ${new Date(draftSavedAt).toLocaleTimeString()}. Click Save & Publish to go live.`;
                    return;
                }
                status.textContent = changed
                    ? 'Unsaved changes detected. Click Save & Publish to update the live homepage.'
                    : 'No unsaved changes yet.';
            };

            fields.forEach((element) => {
                updateCounter(element);
                element.addEventListener('input', () => {
                    updateCounter(element);
                    scheduleDraftSave();
                    updateStatus();
                });
                element.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && element.dataset.multiline !== 'true') {
                        event.preventDefault();
                    }
                });
            });

            const restoreDraftIfAny = () => {
                const raw = localStorage.getItem(storageKey);
                if (!raw) {
                    return;
                }
                try {
                    const parsed = JSON.parse(raw);
                    const values = parsed?.values ?? {};
                    const differs = fields.some((element) => {
                        const field = element.dataset.field;
                        return typeof values[field] === 'string' && values[field] !== baseline.get(field);
                    });
                    if (!differs) {
                        clearDraft();
                        return;
                    }
                    const savedAtText = parsed?.savedAt
                        ? new Date(parsed.savedAt).toLocaleString()
                        : 'earlier';
                    const shouldRestore = window.confirm(`Restore unsaved homepage draft from ${savedAtText}?`);
                    if (!shouldRestore) {
                        clearDraft();
                        return;
                    }
                    fields.forEach((element) => {
                        const field = element.dataset.field;
                        if (typeof values[field] === 'string') {
                            element.innerText = values[field];
                            updateCounter(element);
                        }
                    });
                    draftSavedAt = parsed?.savedAt ?? Date.now();
                } catch (error) {
                    clearDraft();
                }
            };

            restoreDraftIfAny();

            discardButton.addEventListener('click', () => {
                fields.forEach((element) => {
                    element.innerText = baseline.get(element.dataset.field) ?? '';
                    updateCounter(element);
                });
                clearDraft();
                updateStatus();
            });

            saveButton.addEventListener('click', () => {
                isSubmitting = true;
                fields.forEach((element) => {
                    const field = element.dataset.field;
                    const input = document.getElementById(field + '-input');
                    if (input) {
                        input.value = readFieldValue(element);
                    }
                });
                clearDraft();
                form.submit();
            });

            window.addEventListener('beforeunload', (event) => {
                if (isSubmitting) {
                    return;
                }
                if (!hasChanges()) {
                    return;
                }
                event.preventDefault();
                event.returnValue = '';
            });

            updateStatus();
        })();
    </script>
</x-app-layout>
