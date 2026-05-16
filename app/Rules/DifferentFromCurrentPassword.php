<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;

class DifferentFromCurrentPassword implements ValidationRule
{
    public function __construct(
        private readonly ?Authenticatable $user,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->user === null) {
            return;
        }

        $hashedPassword = $this->user->getAuthPassword();

        if ($hashedPassword === '' || ! is_string($hashedPassword)) {
            return;
        }

        if (Hash::check((string) $value, $hashedPassword)) {
            $fail(__('The new password must be different from your current password.'));
        }
    }
}
