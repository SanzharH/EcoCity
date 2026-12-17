<?php

namespace App\Http\Requests\Concerns;

use App\Rules\FullName;
use App\Rules\KzPhone;
use App\Support\Phone;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Общие правила для форм регистрации (/register) и заявки волонтёра (/volunteer),
 * чтобы правила имени, email и телефона не дублировались.
 */
trait RegistrationRules
{
    /** Нормализация до валидации: email — нижний регистр без пробелов, телефон — +7XXXXXXXXXX. */
    protected function normalizeContactFields(string $nameField = 'name'): void
    {
        $data = [];

        if (is_string($this->input($nameField))) {
            $data[$nameField] = preg_replace('/\s+/u', ' ', trim($this->input($nameField)));
        }
        if (is_string($this->input('email'))) {
            $data['email'] = mb_strtolower(trim($this->input('email')));
        }
        if (is_string($this->input('phone'))) {
            $data['phone'] = Phone::normalize($this->input('phone')) ?? trim($this->input('phone'));
        }

        $this->merge($data);
    }

    protected function fullNameRules(): array
    {
        return ['required', 'string', new FullName];
    }

    /** @param  int|null  $ignoreUserId  собственная запись при редактировании профиля */
    protected function emailRules(?int $ignoreUserId = null, bool $unique = true): array
    {
        $rules = ['required', 'string', 'email', 'max:191'];

        if ($unique) {
            $rules[] = Rule::unique('users', 'email')->ignore($ignoreUserId);
        }

        return $rules;
    }

    protected function phoneRules(?int $ignoreUserId = null, bool $unique = true): array
    {
        $rules = ['required', 'string', new KzPhone];

        if ($unique) {
            $rules[] = Rule::unique('users', 'phone')->ignore($ignoreUserId);
        }

        return $rules;
    }

    /** Не менее 8 символов, минимум одна буква и одна цифра. */
    protected function passwordRules(): array
    {
        return ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()];
    }
}
