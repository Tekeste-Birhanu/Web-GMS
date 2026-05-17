<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if ($phone !== null && $phone !== '') {
            $normalized = preg_replace('/[\s\-\(\)\.]/', '', trim((string) $phone));

            if (str_starts_with($normalized, '0')) {
                $normalized = '+251'.substr($normalized, 1);
            } elseif (str_starts_with($normalized, '251')) {
                $normalized = '+'.$normalized;
            }

            $this->merge(['phone' => $normalized]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $supportedLocales = config('app.supported_locales', ['en', 'am']);

        $rules = [
            'phone' => [
                'nullable',
                'regex:/^\+251[79]\d{8}$/',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'profile_photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/jpg,image/png,image/webp', 'max:5120'],
            'remove_profile_photo' => ['nullable', 'boolean'],
            'email_locale' => ['required', 'string', Rule::in($supportedLocales)],
        ];

        if ($this->user()->isCustomer() || $this->user()->isAdmin()) {
            $rules['name'] = ['required', 'string', 'max:255'];
            $rules['city'] = ['required', 'string', 'max:120'];
            $rules['kebele'] = ['required', 'string', 'max:120'];
        } else {
            $rules['name'] = ['prohibited'];
            $rules['city'] = ['prohibited'];
            $rules['kebele'] = ['prohibited'];
        }

        if ($this->emailIsChanging() && $this->user()->password_set_at !== null) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        return $rules;
    }

    public function emailIsChanging(): bool
    {
        $submitted = strtolower((string) $this->input('email', ''));
        $current = strtolower((string) $this->user()->email);

        return $submitted !== '' && $submitted !== $current;
    }
}
