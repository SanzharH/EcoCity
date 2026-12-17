<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\RegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use RegistrationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactFields();
    }

    /** Уникальность email и телефона проверяется без учёта собственной записи. */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => $this->fullNameRules(),
            'email' => $this->emailRules($userId),
            'phone' => $this->phoneRules($userId),
        ];
    }
}
