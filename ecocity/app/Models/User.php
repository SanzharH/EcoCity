<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\Phone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Поля role, is_blocked, must_change_password из запроса не заполняются никогда —
     * они меняются только явными присваиваниями в сервисах.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    /** Email всегда хранится без пробелов по краям и в нижнем регистре. */
    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    /** Телефон хранится в нормализованном виде +77011234567. */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => Phone::normalize($value) ?? $value);
    }

    /** Телефон в формате +7 (701) 123-45-67. */
    protected function phoneFormatted(): Attribute
    {
        return Attribute::get(fn () => Phone::format($this->phone));
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Вся история членства в командах. */
    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Текущее (незакрытое) членство — не более одного, гарантировано индексом БД. */
    public function activeMembership(): HasOne
    {
        return $this->hasOne(TeamMember::class)->whereNull('left_at');
    }

    /** Команда, где пользователь сейчас капитан. */
    public function captainedTeam(): HasOne
    {
        return $this->hasOne(Team::class, 'captain_id')->whereNull('disbanded_at');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    /** Участие в снимках составов подтверждённых регистраций. */
    public function registrationMemberships(): HasMany
    {
        return $this->hasMany(RegistrationMember::class);
    }

    /** Заявка волонтёра, из которой создан пользователь. */
    public function volunteerApplication(): HasOne
    {
        return $this->hasOne(VolunteerApplication::class);
    }

    /** Текущая команда или null. */
    public function currentTeam(): ?Team
    {
        return $this->activeMembership?->team;
    }

    public function isCaptainOf(Team $team): bool
    {
        return $team->captain_id === $this->id && $team->disbanded_at === null;
    }
}
