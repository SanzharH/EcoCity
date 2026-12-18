<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest;

/** Подача заявки на вступление в команду. */
class JoinRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('apply', $this->route('team'));
    }

    public function rules(): array
    {
        return ['message' => ['nullable', 'string', 'max:500']];
    }

    public function attributes(): array
    {
        return ['message' => 'Сообщение капитану'];
    }
}
