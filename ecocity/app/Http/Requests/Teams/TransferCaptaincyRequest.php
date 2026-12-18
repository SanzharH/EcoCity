<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Передача капитанства: участник своей команды + подтверждение текущим паролем. */
class TransferCaptaincyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    public function rules(): array
    {
        $team = $this->route('team');

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('team_members', 'user_id')->where('team_id', $team->id)->whereNull('left_at'),
                Rule::notIn([$team->captain_id]),
            ],
            'password' => ['required', 'string', 'current_password'],
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => 'Новый капитан', 'password' => 'Текущий пароль'];
    }
}
