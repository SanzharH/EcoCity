<?php

namespace App\Http\Requests\Reports;

use App\Models\Event;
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
        return [
            'from' => $this->validated('from') ?? now()->subYear()->format('Y-m-d'),
            'to' => $this->validated('to') ?? now()->addMonths(3)->format('Y-m-d'),
        ];
    }
}
