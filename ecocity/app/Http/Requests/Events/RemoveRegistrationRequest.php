<?php

namespace App\Http\Requests\Events;

use Illuminate\Foundation\Http\FormRequest;

/** Исключение команды из мероприятия: причина обязательна. */
class RemoveRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('remove', $this->route('registration'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:1000']];
    }

    public function attributes(): array
    {
        return ['reason' => 'Причина исключения'];
    }
}
