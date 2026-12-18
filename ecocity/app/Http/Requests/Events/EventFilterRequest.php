<?php

namespace App\Http\Requests\Events;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Фильтры, поиск и сортировка каталога мероприятий (GET-параметры). */
class EventFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'direction' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(EventStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
            'free' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:date,free'],
        ];
    }

    public function attributes(): array
    {
        return ['from' => 'Период с', 'to' => 'Период по', 'q' => 'Поиск'];
    }

    /**
     * @return array{direction: int|null, status: EventStatus|null, from: string|null, to: string|null, q: string|null, free: bool, sort: string}
     */
    public function filters(): array
    {
        $data = $this->validated();

        return [
            'direction' => isset($data['direction']) ? (int) $data['direction'] : null,
            'status' => isset($data['status']) ? EventStatus::from($data['status']) : null,
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'q' => filled($data['q'] ?? null) ? trim($data['q']) : null,
            'free' => (bool) ($data['free'] ?? false),
            'sort' => $data['sort'] ?? 'date',
        ];
    }
}
