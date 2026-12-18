<?php

namespace App\Http\Requests\Teams;

use Illuminate\Foundation\Http\FormRequest;

/** Поиск, фильтры и сортировка списка команд (GET-параметры). */
class TeamFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:50'],
            'free' => ['nullable', 'boolean'],
            'disbanded' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:name,members'],
            'dir' => ['nullable', 'in:asc,desc'],
        ];
    }

    /** @return array{q: string|null, free: bool, disbanded: bool, sort: string, dir: string} */
    public function filters(): array
    {
        $data = $this->validated();
        $sort = $data['sort'] ?? 'name';

        return [
            'q' => filled($data['q'] ?? null) ? trim($data['q']) : null,
            'free' => (bool) ($data['free'] ?? false),
            // Расформированные команды может включить только администратор
            'disbanded' => (bool) ($data['disbanded'] ?? false) && $this->user()->isAdmin(),
            'sort' => $sort,
            'dir' => $data['dir'] ?? ($sort === 'name' ? 'asc' : 'desc'),
        ];
    }
}
