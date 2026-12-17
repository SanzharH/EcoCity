<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\RegistrationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    use RegistrationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [...$this->passwordRules(), 'different:current_password'],
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'Новый пароль'];
    }
}
