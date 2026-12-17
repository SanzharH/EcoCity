<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

/** Поиск, фильтры и сортировка списка пользователей (GET-параметры). */
class UserFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // права проверяются в контроллере через политику
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'team' => ['nullable', 'in:with,without'],
            'state' => ['nullable', 'in:active,blocked'],
            'sort' => ['nullable', 'in:name,created_at'],
            'dir' => ['nullable', 'in:asc,desc'],
        ];
    }

    /** @return array{q: string|null, team: string|null, state: string|null, sort: string, dir: string} */
    public function filters(): array
    {
        $data = $this->validated();
        $sort = $data['sort'] ?? 'created_at';

        return [
            'q' => filled($data['q'] ?? null) ? trim($data['q']) : null,
            'team' => $data['team'] ?? null,
            'state' => $data['state'] ?? null,
            'sort' => $sort,
            // По умолчанию: имя — по алфавиту, дата — новые сначала
            'dir' => $data['dir'] ?? ($sort === 'name' ? 'asc' : 'desc'),
        ];
    }
}
