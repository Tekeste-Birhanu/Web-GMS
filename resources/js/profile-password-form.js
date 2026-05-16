const ERROR_DISMISS_MS = 6000;
const SUCCESS_DISMISS_MS = 5000;

document.addEventListener('alpine:init', () => {
    Alpine.data('profilePasswordForm', (config = {}) => ({
        showPasswords: false,
        submitting: false,
        errors: {},
        successMessage: null,
        successGoogleNote: null,
        errorDismissTimer: null,
        successDismissTimer: null,
        fieldIds: config.fieldIds ?? {},

        init() {
            if (config.initialErrors && Object.keys(config.initialErrors).length > 0) {
                this.errors = config.initialErrors;
                this.scheduleErrorDismiss();
            }
        },

        clearTimers() {
            if (this.errorDismissTimer) {
                clearTimeout(this.errorDismissTimer);
                this.errorDismissTimer = null;
            }

            if (this.successDismissTimer) {
                clearTimeout(this.successDismissTimer);
                this.successDismissTimer = null;
            }
        },

        scheduleErrorDismiss() {
            this.clearTimers();
            this.errorDismissTimer = setTimeout(() => {
                this.errors = {};
            }, ERROR_DISMISS_MS);
        },

        scheduleSuccessDismiss() {
            if (this.successDismissTimer) {
                clearTimeout(this.successDismissTimer);
            }

            this.successDismissTimer = setTimeout(() => {
                this.successMessage = null;
                this.successGoogleNote = null;
            }, SUCCESS_DISMISS_MS);
        },

        clearPasswordFields() {
            Object.values(this.fieldIds)
                .filter(Boolean)
                .forEach((id) => {
                    const field = document.getElementById(id);

                    if (!field) {
                        return;
                    }

                    field.value = '';
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                    field.dispatchEvent(new Event('change', { bubbles: true }));
                });
        },

        fieldError(name) {
            const messages = this.errors[name];

            if (Array.isArray(messages)) {
                return messages;
            }

            return messages ? [messages] : [];
        },

        hasFieldError(name) {
            return this.fieldError(name).length > 0;
        },

        async submit() {
            const form = this.$refs.form;

            if (!form || this.submitting) {
                return;
            }

            this.submitting = true;
            this.errors = {};
            this.successMessage = null;
            this.successGoogleNote = null;
            this.clearTimers();

            const formData = new FormData(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN':
                            document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: formData,
                });

                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    this.errors = data.errors ?? {};
                    this.clearPasswordFields();
                    this.scheduleErrorDismiss();

                    return;
                }

                if (!response.ok) {
                    this.errors = {
                        password: [data.message ?? 'Something went wrong. Please try again.'],
                    };
                    this.clearPasswordFields();
                    this.scheduleErrorDismiss();

                    return;
                }

                this.clearPasswordFields();
                this.successMessage = data.message ?? 'Saved.';
                this.successGoogleNote = data.google_note ?? null;
                this.scheduleSuccessDismiss();
            } catch {
                this.errors = {
                    password: ['Network error. Please try again.'],
                };
                this.scheduleErrorDismiss();
            } finally {
                this.submitting = false;
            }
        },
    }));
});
