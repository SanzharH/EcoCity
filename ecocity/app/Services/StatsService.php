<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Показатели блока «EcoCity в цифрах» (главная и «О компании»).
 * Кэшируются на stats_cache_minutes минут; кэш сбрасывается при смене статуса
 * мероприятия и при сохранении отметок присутствия (вызов flush()).
 */
class StatsService
{
    public const CACHE_KEY = 'ecocity.stats';

    /** @return array{volunteers: int, teams: int, completed_events: int, attended: int} */
    public function get(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes((int) config('ecocity.stats_cache_minutes')),
            fn () => $this->calculate(),
        );
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array{volunteers: int, teams: int, completed_events: int, attended: int} */
    private function calculate(): array
    {
        return [
            // Зарегистрированные незаблокированные пользователи без администраторов
            'volunteers' => User::query()
                ->where('role', UserRole::User)
                ->where('is_blocked', false)
                ->count(),

            // Активные (не расформированные) команды
            'teams' => Team::query()->whereNull('disbanded_at')->count(),

            'completed_events' => Event::query()->where('status', EventStatus::Completed)->count(),

            // Волонтёры, отмеченные как присутствовавшие на завершённых мероприятиях
            'attended' => RegistrationMember::query()
                ->where('attended', true)
                ->whereHas('registration', fn ($q) => $q
                    ->where('status', RegistrationStatus::Confirmed)
                    ->whereHas('event', fn ($e) => $e->where('status', EventStatus::Completed)))
                ->count(),
        ];
    }
}
