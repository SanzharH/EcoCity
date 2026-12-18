<?php

namespace App\Http\Requests\Events;

use App\Models\Event;
use App\Support\Dates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Создание и редактирование мероприятия (раздел 7.1). Даты вводятся в Asia/Almaty
 * (поле datetime-local) и переводятся в UTC в eventData().
 */
class EventRequest extends FormRequest
{
    public const DATE_FORMAT = 'Y-m-d\TH:i';

    public const MAX_DURATION_HOURS = 12;

    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event
            ? $this->user()->can('update', $event)
            : $this->user()->can('create', Event::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['title', 'address', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        $date = 'date_format:'.self::DATE_FORMAT;

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', Rule::exists('directions', 'id')],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', $date],
            'ends_at' => ['required', $date, 'after:starts_at'],
            'address' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', 'min:'.(int) config('ecocity.min_team_size'), 'max:1000'],
            'registration_starts_at' => ['required', $date],
            'registration_ends_at' => ['required', $date, 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            // mimes проверяет тип по содержимому файла (finfo), а не по расширению
            'image' => ['nullable', 'file', 'mimes:jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048', 'dimensions:min_width=800,min_height=450'],
            'remove_image' => ['nullable', 'boolean'],
            'version' => [Rule::requiredIf($this->route('event') instanceof Event), 'integer'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                    return;
                }

                $start = Dates::fromInput($this->input('starts_at'));
                $end = Dates::fromInput($this->input('ends_at'));

                if ($start->diffInMinutes($end) > self::MAX_DURATION_HOURS * 60) {
                    $validator->errors()->add('ends_at', 'Продолжительность мероприятия не может превышать '.self::MAX_DURATION_HOURS.' часов.');
                }
            },
        ];
    }

    /** Данные для модели: даты переведены в UTC. */
    public function eventData(): array
    {
        $data = $this->safe()->only(['title', 'direction_id', 'description', 'address', 'max_participants']);

        foreach (['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'] as $field) {
            $data[$field] = Dates::fromInput($this->validated($field));
        }

        return $data;
    }

    public function attributes(): array
    {
        return [
            'title' => 'Название',
            'direction_id' => 'Направление деятельности',
            'description' => 'Описание',
            'starts_at' => 'Дата и время начала',
            'ends_at' => 'Дата и время окончания',
            'address' => 'Адрес места проведения',
            'max_participants' => 'Максимальное количество участников',
            'registration_starts_at' => 'Начало регистрации',
            'registration_ends_at' => 'Окончание регистрации',
            'image' => 'Изображение',
        ];
    }

    public function messages(): array
    {
        return [
            '*.date_format' => 'Укажите дату и время в поле «:attribute».',
            'ends_at.after' => 'Окончание мероприятия должно быть позже начала.',
            'registration_ends_at.after_or_equal' => 'Окончание регистрации не может быть раньше её начала.',
            'registration_ends_at.before_or_equal' => 'Регистрация должна закончиться не позже начала мероприятия.',
            'image.mimes' => 'Изображение должно быть в формате JPEG, PNG или WebP.',
            'image.mimetypes' => 'Изображение должно быть в формате JPEG, PNG или WebP.',
            'image.dimensions' => 'Изображение должно быть не меньше 800×450 пикселей.',
        ];
    }
}
