<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Смена статуса мероприятия. Допустимость перехода проверяет EventStatusService
 * (в том числе при запросе в обход интерфейса).
 */
class EventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('event'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('comment'))) {
            $this->merge(['comment' => trim($this->input('comment'))]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EventStatus::class)],
            'comment' => [
                Rule::requiredIf($this->input('status') === EventStatus::Cancelled->value),
                'nullable', 'string', 'max:1000',
                Rule::when($this->input('status') === EventStatus::Cancelled->value, ['min:10']),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'Новый статус', 'comment' => 'Комментарий'];
    }

    public function messages(): array
    {
        return [
            'comment.required' => 'Укажите причину отмены (не менее 10 символов).',
            'comment.min' => 'Причина отмены должна содержать не менее 10 символов.',
        ];
    }
}
