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
        checkPassed(check) {
            return check.test(this.password);
        },
        get passedCount() {
            return this.checks.filter(check => check.test(this.password)).length;
        },
        get isComplete() {
            return this.password.length > 0 && this.passedCount === this.checks.length;
        }
    }"
>
    <p class="text-xs text-gray-500" x-show="!password.length">
        {{ __('Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.') }}
    </p>

    <ul class="{{ $compact ? 'mt-2 space-y-1' : 'mt-3 space-y-1' }}" x-show="password.length" x-cloak>
        <template x-for="check in checks" x-bind:key="check.key">
            <li class="flex items-start gap-2 text-xs">
                <span
                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full text-[10px] font-bold"
                    x-bind:class="checkPassed(check) ? 'bg-teal-100 text-teal-700' : 'bg-amber-100 text-amber-700'"
                    aria-hidden="true"
                    x-text="checkPassed(check) ? '✓' : '·'"
                ></span>
                <span
                    x-text="check.label"
                    x-bind:class="checkPassed(check) ? 'text-gray-600' : 'text-gray-500'"
                ></span>
            </li>
        </template>
    </ul>

    <p class="mt-2 text-xs font-medium text-teal-700" x-show="isComplete" x-cloak aria-live="polite">
        {{ __('Nice. This password meets all requirements.') }}
    </p>
</div>
