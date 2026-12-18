<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest;

/** Одобрение или отклонение заявки капитаном (комментарий необязателен). */
class ReviewJoinRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('joinRequest'));
    }

    public function rules(): array
    {
        return ['comment' => ['nullable', 'string', 'max:500']];
    }

    public function attributes(): array
    {
        return ['comment' => 'Комментарий'];
    }
}
