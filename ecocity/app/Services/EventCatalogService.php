<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Каталог мероприятий /events (раздел 7.3): фильтры, сортировка и подсчёт мест одним запросом.
 */
class EventCatalogService
{
    /** Подзапрос «занятые места» для сортировки и фильтра по свободным местам. */
    private const OCCUPIED_SQL = '(SELECT COALESCE(SUM(er.team_size), 0) FROM event_registrations er WHERE er.event_id = events.id AND er.status = ?)';

    public function paginate(array $filters, ?User $user): LengthAwarePaginator
    {
        $now = now();
        $confirmed = RegistrationStatus::Confirmed->value;

        $query = Event::query()
            ->select('events.*')
            ->with('direction')
            ->withOccupiedSeats()
            ->unless($user?->isAdmin(), fn (Builder $q) => $q->published())
            ->when($filters['direction'], fn (Builder $q, int $id) => $q->where('direction_id', $id))
            ->when($filters['status'], fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['from'], fn (Builder $q, string $from) => $q->where('starts_at', '>=', $this->dayStart($from)))
            ->when($filters['to'], fn (Builder $q, string $to) => $q->where('starts_at', '<', $this->dayStart($to)->addDay()))
            ->when($filters['q'], function (Builder $q, string $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('title', 'like', $like)->orWhere('address', 'like', $like));
            })
            ->when($filters['free'], fn (Builder $q) => $q->whereRaw('events.max_participants > '.self::OCCUPIED_SQL, [$confirmed]));

        if ($filters['sort'] === 'free') {
            $query->selectRaw('events.max_participants - '.self::OCCUPIED_SQL.' AS free_seats_sort', [$confirmed])
                ->orderByDesc('free_seats_sort');
        }

        // По умолчанию: ближайшие предстоящие сначала, затем прошедшие в обратном порядке
        $query->orderByRaw('CASE WHEN events.starts_at >= ? THEN 0 ELSE 1 END', [$now])
            ->orderByRaw('CASE WHEN events.starts_at >= ? THEN events.starts_at END ASC', [$now])
            ->orderByDesc('events.starts_at')
            ->orderBy('events.id');

        // Капитану на карточке показывается статус регистрации его команды (одним запросом)
        if ($team = $this->captainTeam($user)) {
            $query->with(['registrations' => fn ($q) => $q->where('team_id', $team->id)->latest('id')]);
        }

        return $query->paginate(config('ecocity.per_page.events'))->withQueryString();
    }

    public function captainTeam(?User $user): ?Team
    {
        $team = $user?->currentTeam();

        return $team !== null && $user->isCaptainOf($team) ? $team : null;
    }

    /** Начало календарного дня в Asia/Almaty, переведённое в UTC. */
    private function dayStart(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $date, Dates::zone())->startOfDay()->utc();
    }
}
