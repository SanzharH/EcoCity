<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Имя и фамилия: 2–100 символов, только буквы, пробел и дефис, минимум два слова.
 */
class FullName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = is_string($value) ? trim($value) : '';
        $length = mb_strlen($value);

        $valid = $length >= 2 && $length <= 100
            && preg_match('/^[\p{L}\- ]+$/u', $value) === 1
            && count(preg_split('/\s+/u', $value, -1, PREG_SPLIT_NO_EMPTY)) >= 2;

        if (! $valid) {
            $fail('validation.full_name')->translate();
        }
    }
}
