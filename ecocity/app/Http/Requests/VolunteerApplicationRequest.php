<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Concerns\RegistrationRules;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Предварительная заявка волонтёра (/volunteer). Правила имени, email и телефона
 * общие с регистрацией (трейт RegistrationRules).
 */
class VolunteerApplicationRequest extends FormRequest
{
    use RegistrationRules;

    /** Варианты удобного времени: значение поля => столбец таблицы. */
    public const TIMES = [
        'weekday_morning' => 'prefers_weekday_morning',
        'weekday_evening' => 'prefers_weekday_evening',
        'weekend' => 'prefers_weekend',
    ];

    public function authorize(): bool
    {
        // Форма доступна только гостям (маршрут под middleware guest)
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactFields('full_name');

        // При индивидуальном формате название команды игнорируется
        if ($this->input('participation_format') !== ParticipationFormat::Team->value) {
            $this->merge(['team_name' => null]);
        } elseif (is_string($this->input('team_name'))) {
            $this->merge(['team_name' => preg_replace('/\s+/u', ' ', trim($this->input('team_name')))]);
        }
    }

    public function rules(): array
    {
        return [
            'full_name' => $this->fullNameRules(),
            'email' => $this->emailRules(unique: false),
            'phone' => $this->phoneRules(unique: false),
            'participation_format' => ['required', Rule::enum(ParticipationFormat::class)],
            'team_name' => ['nullable', 'required_if:participation_format,'.ParticipationFormat::Team->value, 'string', 'min:2', 'max:50'],
            'direction_id' => ['required', 'integer', Rule::exists('directions', 'id')],
            'preferred_times' => ['required', 'array', 'min:1'],
            'preferred_times.*' => ['string', Rule::in(array_keys(self::TIMES))],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    /** Email существующего пользователя или с заявкой на рассмотрении — заявка не создаётся. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('email')) {
                    return;
                }

                $email = $this->input('email');

                if (User::where('email', $email)->exists()) {
                    $validator->errors()->add('email', __('messages.volunteer_user_exists'));
                } elseif (VolunteerApplication::where('email', $email)->where('status', VolunteerApplicationStatus::Pending)->exists()) {
                    $validator->errors()->add('email', __('messages.volunteer_pending_exists'));
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'team_name.required_if' => 'Укажите название команды для участия в составе команды.',
            'preferred_times.required' => 'Выберите хотя бы один вариант удобного времени.',
            'preferred_times.min' => 'Выберите хотя бы один вариант удобного времени.',
            'consent.accepted' => 'Необходимо согласие на обработку персональных данных.',
        ];
    }

    public function attributes(): array
    {
        return ['direction_id' => 'Предпочтительное направление'];
    }

    /** Данные для сохранения заявки. */
    public function applicationData(): array
    {
        $data = $this->safe()->only(['full_name', 'email', 'phone', 'participation_format', 'team_name', 'direction_id', 'comment']);
        $selected = $this->validated('preferred_times');

        foreach (self::TIMES as $value => $column) {
            $data[$column] = in_array($value, $selected, true);
        }

        $data['consented_at'] = now();

        return $data;
    }
}
