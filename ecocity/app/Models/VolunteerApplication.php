<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    /**
     * status, reject_reason, reviewed_*, user_id и ip_address не заполняются из запроса.
     *
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'participation_format',
        'team_name',
        'direction_id',
        'prefers_weekday_morning',
        'prefers_weekday_evening',
        'prefers_weekend',
        'comment',
        'consented_at',
    ];

    protected function casts(): array
    {
        return [
            'participation_format' => ParticipationFormat::class,
            'status' => VolunteerApplicationStatus::class,
            'prefers_weekday_morning' => 'boolean',
            'prefers_weekday_evening' => 'boolean',
            'prefers_weekend' => 'boolean',
            'consented_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => Phone::normalize($value) ?? $value);
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Список выбранных вариантов удобного времени. */
    public function preferredTimes(): array
    {
        return array_keys(array_filter([
            'Будние дни утром' => $this->prefers_weekday_morning,
            'Будние дни вечером' => $this->prefers_weekday_evening,
            'Выходные дни' => $this->prefers_weekend,
        ]));
    }
}
