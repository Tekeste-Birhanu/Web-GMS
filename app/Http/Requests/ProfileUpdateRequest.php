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

        if ($phone === null || $phone === '') {
            return;
        }

        $normalized = preg_replace('/[\s\-\(\)\.]/', '', trim((string) $phone));

        if (str_starts_with($normalized, '0')) {
            $normalized = '+251'.substr($normalized, 1);
        } elseif (str_starts_with($normalized, '251')) {
            $normalized = '+'.$normalized;
        }

        $this->merge(['phone' => $normalized]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'nullable',
                'regex:/^\+251\d{9}$/',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'address' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }
}
