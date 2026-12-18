<?php

namespace App\Http\Requests\Events;

use Illuminate\Foundation\Http\FormRequest;

/** Отметка присутствия: id участников снимка, отмеченных как присутствовавшие. */
class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('markAttendance', $this->route('event'));
    }

    public function rules(): array
    {
        return [
            'attended' => ['nullable', 'array'],
            'attended.*' => ['integer'],
        ];
    }

    /** @return list<int> */
    public function attendedIds(): array
    {
        return array_map('intval', $this->validated('attended') ?? []);
    }
}
