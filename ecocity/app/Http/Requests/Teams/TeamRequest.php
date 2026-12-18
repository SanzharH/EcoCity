<?php

namespace App\Http\Requests\Teams;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Создание и редактирование команды. Уникальность названия — без учёта регистра и
 * повторяющихся пробелов среди нерасформированных команд; дополнительно её обеспечивает
 * уникальный индекс по генерируемому столбцу name_key в БД.
 */
class TeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team instanceof Team
            ? $this->user()->can('update', $team)
            : $this->user()->can('create', Team::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => preg_replace('/\s+/u', ' ', trim($this->input('name')))]);
        }
        if (is_string($this->input('description'))) {
            $this->merge(['description' => trim($this->input('description'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('name')) {
                    return;
                }

                $team = $this->route('team');
                $taken = Team::query()
                    ->whereNull('disbanded_at')
                    ->where('name_key', Team::normalizeName($this->input('name')))
                    ->when($team instanceof Team, fn ($q) => $q->whereKeyNot($team->id))
                    ->exists();

                if ($taken) {
                    $validator->errors()->add('name', 'Команда с таким названием уже существует.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Название команды', 'description' => 'Описание'];
    }
}
