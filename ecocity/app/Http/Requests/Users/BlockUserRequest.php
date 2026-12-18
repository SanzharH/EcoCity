<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Блокировка пользователя: причина обязательна и сохраняется. */
class BlockUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('block', $this->route('user'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:255']];
    }

    public function attributes(): array
    {
        return ['reason' => 'Причина блокировки'];
    }
}
