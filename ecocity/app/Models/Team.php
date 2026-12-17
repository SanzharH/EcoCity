<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    /**
     * captain_id и disbanded_at меняются только сервисом членства.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'disbanded_at' => 'datetime',
        ];
    }

    /** Приведение названия к ключу уникальности (так же, как генерируемый столбец name_key). */
    public static function normalizeName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    /** Вся история членства. */
    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    /** Текущие участники (членство не закрыто). */
    public function activeMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class)->whereNull('left_at');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(TeamInvite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('disbanded_at');
    }
}
