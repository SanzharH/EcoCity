<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    /**
     * status, cancel_reason, image и version меняются только сервисами
     * (смена статуса, загрузка изображения, оптимистическая блокировка).
     *
     * @var list<string>
     */
    protected $fillable = [
        'direction_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'address',
        'max_participants',
        'registration_starts_at',
        'registration_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'max_participants' => 'integer',
            'version' => 'integer',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', RegistrationStatus::Confirmed);
    }

    public function waitlistedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', RegistrationStatus::Waitlisted)
            ->orderBy('waitlisted_at')
            ->orderBy('id');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(EventStatusChange::class);
    }

    /**
     * Подгружает число занятых мест (людей в подтверждённых регистрациях)
     * одним подзапросом — без N+1 на страницах списков.
     */
    public function scopeWithOccupiedSeats(Builder $query): Builder
    {
        return $query->withSum(
            ['registrations as occupied_seats' => fn (Builder $q) => $q->where('status', RegistrationStatus::Confirmed)],
            'team_size',
        );
    }

    /** Мероприятия, видимые не администратору (все, кроме черновиков). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', '!=', EventStatus::Draft);
    }

    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return (int) $this->confirmedRegistrations()->sum('team_size');
    }

    public function freeSeats(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeats());
    }

    /** Текущее время внутри периода регистрации. */
    public function isRegistrationPeriodActive(): bool
    {
        return now()->between($this->registration_starts_at, $this->registration_ends_at);
    }

    public function isRegistrationOpenNow(): bool
    {
        return $this->status === EventStatus::RegistrationOpen && $this->isRegistrationPeriodActive();
    }

    /**
     * Регистрация «закрыта» для целей изменения состава: статус уже не «Регистрация открыта»
     * или период регистрации истёк (даже если планировщик ещё не перевёл статус).
     */
    public function isRegistrationClosedForChanges(): bool
    {
        return $this->status !== EventStatus::RegistrationOpen || now()->greaterThan($this->registration_ends_at);
    }

    /** Время проведения пересекается с указанным интервалом. */
    public function overlaps(\DateTimeInterface $startsAt, \DateTimeInterface $endsAt): bool
    {
        return $this->starts_at < $endsAt && $this->ends_at > $startsAt;
    }

    /** URL изображения нужного размера или заглушки направления. */
    public function imageUrl(string $size = 'preview'): string
    {
        if ($this->image === null) {
            return $this->direction->placeholderUrl();
        }

        $suffix = $size === 'full' ? '1200' : '400';

        return asset('storage/events/'.$this->image.'-'.$suffix.'.webp');
    }
}
