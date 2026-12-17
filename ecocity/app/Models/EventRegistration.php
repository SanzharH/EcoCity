<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventRegistration extends Model
{
    /**
     * status, team_size и даты меняются только EventRegistrationService.
     *
     * @var list<string>
     */
    protected $fillable = [
        'event_id',
        'team_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'team_size' => 'integer',
            'waitlisted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Снимок состава (для подтверждённых регистраций). */
    public function members(): HasMany
    {
        return $this->hasMany(RegistrationMember::class, 'registration_id');
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', RegistrationStatus::active());
    }
}
