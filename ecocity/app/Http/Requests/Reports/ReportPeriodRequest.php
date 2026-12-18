<?php

namespace App\Http\Requests\Reports;

use App\Models\Event;
use App\Support\Dates;
use Illuminate\Foundation\Http\FormRequest;

/** Период отчёта (по дате проведения). По умолчанию — последние 12 месяцев и ближайшие 3. */
class ReportPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewReports', Event::class);
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array{from: string, to: string} */
    public function period(): array
    {
        // «Сегодня» считается по Asia/Almaty, а не по UTC сервера (иначе с 00:00 до 05:00 сдвиг на сутки)
        $today = now(Dates::zone());

        return [
            'from' => $this->validated('from') ?? $today->copy()->subYear()->format('Y-m-d'),
            'to' => $this->validated('to') ?? $today->copy()->addMonths(3)->format('Y-m-d'),
        ];
    }
}
