@props(['passwordInput' => 'password', 'confirmInput' => 'password_confirmation'])

<div
    class="mt-2"
    x-data="{
        password: '',
        confirm: '',
        passwordInputId: @js($passwordInput),
        confirmInputId: @js($confirmInput),
        bindField(id, target) {
            const field = document.getElementById(id);

            if (!field) {
                return;
            }

            this[target] = field.value || '';
            field.addEventListener('input', () => this[target] = field.value || '');
            field.addEventListener('change', () => this[target] = field.value || '');
        },
        init() {
            this.bindField(this.passwordInputId, 'password');
            this.bindField(this.confirmInputId, 'confirm');
        },
        get matches() {
            return this.password.length > 0 && this.confirm.length > 0 && this.password === this.confirm;
        },
        get mismatch() {
            return this.confirm.length > 0 && this.password !== this.confirm;
        }
    }"
    x-cloak
>
    <p class="text-xs font-medium text-teal-700" x-show="matches" aria-live="polite">
        {{ __('Passwords match.') }}
    </p>
    <p class="text-xs font-medium text-red-600" x-show="mismatch" aria-live="polite">
        {{ __('Passwords do not match.') }}
    </p>
</div>
