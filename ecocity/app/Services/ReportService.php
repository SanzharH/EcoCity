<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Отчёты (модуль G). Сводные показатели считаются агрегирующими SQL-запросами (GROUP BY).
 */
class ReportService
{
    /**
     * Сводный отчёт по направлениям за период (по дате проведения).
     *
     * @return Collection<int, object>
     */
    public function summary(string $from, string $to): Collection
    {
        [$start, $end] = $this->range($from, $to);
        $confirmed = RegistrationStatus::Confirmed->value;

        // Мероприятия по статусам
        $statuses = DB::table('events')
            ->selectRaw('direction_id, status, COUNT(*) AS total')
            ->whereBetween('starts_at', [$start, $end])
            ->groupBy('direction_id', 'status')
            ->get()
            ->groupBy('direction_id');

        // Уникальные команды и участники подтверждённых регистраций
        $people = DB::table('events')
            ->join('event_registrations as er', 'er.event_id', '=', 'events.id')
            ->leftJoin('registration_members as rm', 'rm.registration_id', '=', 'er.id')
            ->where('er.status', $confirmed)
            ->whereBetween('events.starts_at', [$start, $end])
            ->selectRaw('events.direction_id, COUNT(DISTINCT er.team_id) AS teams, COUNT(DISTINCT rm.user_id) AS participants')
            ->groupBy('events.direction_id')
            ->get()
            ->keyBy('direction_id');

        // Средняя заполняемость: занятые места / лимит по каждому мероприятию (без черновиков и отменённых)
        $occupied = DB::table('event_registrations')
            ->selectRaw('event_id, SUM(team_size) AS seats')
            ->where('status', $confirmed)
            ->groupBy('event_id');
        $fill = DB::table('events')
            ->leftJoinSub($occupied, 'o', 'o.event_id', '=', 'events.id')
            ->whereBetween('starts_at', [$start, $end])
            ->whereNotIn('status', [EventStatus::Draft->value, EventStatus::Cancelled->value])
            ->selectRaw('direction_id, AVG(COALESCE(o.seats, 0) * 100.0 / max_participants) AS fill')
            ->groupBy('direction_id')
            ->get()
            ->keyBy('direction_id');

        // Процент присутствия на завершённых мероприятиях
        $attendance = DB::table('events')
            ->join('event_registrations as er', 'er.event_id', '=', 'events.id')
            ->join('registration_members as rm', 'rm.registration_id', '=', 'er.id')
            ->where('events.status', EventStatus::Completed->value)
            ->where('er.status', $confirmed)
            ->whereBetween('events.starts_at', [$start, $end])
            ->selectRaw('events.direction_id, SUM(rm.attended = 1) * 100.0 / COUNT(*) AS rate')
            ->groupBy('events.direction_id')
            ->get()
            ->keyBy('direction_id');

        return DB::table('directions')->orderBy('sort_order')->get(['id', 'name'])->map(fn ($d) => (object) [
            'name' => $d->name,
            'statuses' => collect($statuses->get($d->id, []))->pluck('total', 'status')->map(fn ($v) => (int) $v),
            'teams' => (int) ($people[$d->id]->teams ?? 0),
            'participants' => (int) ($people[$d->id]->participants ?? 0),
            'fill' => isset($fill[$d->id]) ? round((float) $fill[$d->id]->fill, 1) : null,
            'attendance' => isset($attendance[$d->id]) ? round((float) $attendance[$d->id]->rate, 1) : null,
        ]);
    }

    /** Топ-10 волонтёров по числу посещённых мероприятий за период. */
    public function topVolunteers(string $from, string $to): Collection
    {
        [$start, $end] = $this->range($from, $to);

        return DB::table('registration_members as rm')
            ->join('event_registrations as er', 'er.id', '=', 'rm.registration_id')
            ->join('events', 'events.id', '=', 'er.event_id')
            ->join('users', 'users.id', '=', 'rm.user_id')
            ->where('rm.attended', true)
            ->where('er.status', RegistrationStatus::Confirmed->value)
            ->where('events.status', EventStatus::Completed->value)
            ->whereBetween('events.starts_at', [$start, $end])
            ->selectRaw('users.id, users.name, COUNT(DISTINCT events.id) AS events_count')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('events_count')
            ->orderBy('users.name')
            ->limit(10)
            ->get();
    }

    /** Данные отчёта по мероприятию: подтверждённые команды со снимком состава и отметками. */
    public function eventReport(Event $event): array
    {
        $registrations = $event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->with(['team', 'members.user'])
            ->orderBy('confirmed_at')
            ->get();

        $members = $registrations->flatMap->members;

        return [
            'registrations' => $registrations,
            'totals' => [
                'teams' => $registrations->count(),
                'participants' => $members->count(),
                'attended' => $members->where('attended', true)->count(),
                'fill' => $event->max_participants > 0 ? round($members->count() * 100 / $event->max_participants, 1) : 0,
            ],
        ];
    }

    /** CSV отчёта по мероприятию: UTF-8 с BOM, «;», защита от CSV-инъекций (как в разделе 5.5). */
    public function eventCsv(Event $event): StreamedResponse
    {
        $report = $this->eventReport($event);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Команда', 'Участник', 'Email', 'Присутствие'], ';', '"', '');

            foreach ($report['registrations'] as $registration) {
                foreach ($registration->members as $member) {
                    fputcsv($out, [
                        $this->safeCell($registration->team->name),
                        $this->safeCell($member->user->name),
                        $this->safeCell($member->user->email),
                        match ($member->attended) {
                            true => 'Присутствовал',
                            false => 'Отсутствовал',
                            null => 'Не отмечено',
                        },
                    ], ';', '"', '');
                }
            }

            fclose($out);
        }, 'event-'.$event->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} границы периода в UTC */
    private function range(string $from, string $to): array
    {
        $zone = Dates::zone();

        return [
            CarbonImmutable::createFromFormat('Y-m-d', $from, $zone)->startOfDay()->utc(),
            CarbonImmutable::createFromFormat('Y-m-d', $to, $zone)->endOfDay()->utc(),
        ];
    }

    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
