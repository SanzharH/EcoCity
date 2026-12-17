<?php

namespace App\Http\Requests\Applications;

use App\Enums\VolunteerApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Фильтры списка заявок (GET-параметры). */
class ApplicationFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // права проверяются в контроллере через политику
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in([...VolunteerApplicationStatus::values(), 'all'])],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** По умолчанию — заявки на рассмотрении. */
    public function status(): ?VolunteerApplicationStatus
    {
        $status = $this->validated('status') ?? VolunteerApplicationStatus::Pending->value;

        return $status === 'all' ? null : VolunteerApplicationStatus::from($status);
    }

    public function search(): ?string
    {
        $q = trim((string) $this->validated('q'));

        return $q === '' ? null : $q;
    }
}
