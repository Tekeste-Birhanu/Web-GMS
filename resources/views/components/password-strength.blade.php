@props(['input' => 'password', 'compact' => false])

<div
    class="{{ $compact ? 'mt-2' : 'mt-3' }}"
    x-data="{
        password: '',
        inputId: @js($input),
        checks: [
            { key: 'length', label: @js(__('Use at least 8 characters.')), test: value => value.length >= 8 },
            { key: 'upper', label: @js(__('Add an uppercase letter.')), test: value => /[A-Z]/.test(value) },
            { key: 'lower', label: @js(__('Add a lowercase letter.')), test: value => /[a-z]/.test(value) },
            { key: 'number', label: @js(__('Add a number.')), test: value => /\d/.test(value) },
            { key: 'symbol', label: @js(__('Add a symbol like @, #, or !.')), test: value => /[^A-Za-z0-9]/.test(value) },
        ],
        init() {
            const field = document.getElementById(this.inputId);

            if (!field) {
                return;
            }

            this.password = field.value || '';
            field.addEventListener('input', () => this.password = field.value || '');
            field.addEventListener('change', () => this.password = field.value || '');
        },
        get passedCount() {
            return this.checks.filter(check => check.test(this.password)).length;
        },
        get suggestions() {
            return this.checks.filter(check => !check.test(this.password)).slice(0, 3);
        },
        get strengthLabel() {
            if (!this.password.length) return @js(__('Password strength'));
            if (this.passedCount <= 2) return @js(__('Weak password'));
            if (this.passedCount <= 4) return @js(__('Good password'));
            return @js(__('Strong password'));
        },
        get strengthPercent() {
            if (!this.password.length) return 0;
            return Math.max(15, (this.passedCount / this.checks.length) * 100);
        }
    }"
>
    <div class="flex items-center justify-between gap-3">
        <p
            class="text-xs font-semibold"
            x-text="strengthLabel"
            x-bind:class="{
                'text-slate-500': !password.length,
                'text-red-600': password.length && passedCount <= 2,
                'text-amber-600': password.length && passedCount > 2 && passedCount <= 4,
                'text-teal-700': password.length && passedCount === checks.length
            }"
        ></p>
        <p class="text-xs text-slate-500" x-show="password.length" x-text="passedCount + '/5'"></p>
    </div>

    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
        <div
            class="h-full rounded-full transition-all duration-200"
            x-bind:style="'width: ' + strengthPercent + '%'"
            x-bind:class="{
                'bg-slate-200': !password.length,
                'bg-red-500': password.length && passedCount <= 2,
                'bg-amber-500': password.length && passedCount > 2 && passedCount <= 4,
                'bg-teal-600': password.length && passedCount === checks.length
            }"
        ></div>
    </div>

    <p class="mt-2 text-xs text-slate-500" x-show="!password.length">
        {{ __('Use a mix of letters, numbers, and symbols for a safer password.') }}
    </p>

    <ul class="{{ $compact ? 'mt-2 space-y-1' : 'mt-3 grid grid-cols-1 gap-1.5 sm:grid-cols-2' }}" x-show="password.length && suggestions.length">
        <template x-for="suggestion in suggestions" x-bind:key="suggestion.key">
            <li class="flex items-start gap-2 text-xs text-slate-600">
                <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                <span x-text="suggestion.label"></span>
            </li>
        </template>
    </ul>

    <p class="mt-2 text-xs font-medium text-teal-700" x-show="password.length && passedCount === checks.length">
        {{ __('Nice. This password meets all strength suggestions.') }}
    </p>
</div>
