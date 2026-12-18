<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Support\Dates;
use Illuminate\Support\Facades\DB;

/**
 * Регистрация команд на мероприятия (раздел 8). Проверка мест и подтверждение выполняются
 * в транзакции с блокировкой записи мероприятия (SELECT … FOR UPDATE): параллельные
 * регистрации на одно мероприятие выстраиваются в очередь, и лимит не превышается.
 */
class EventRegistrationService
{
    public function __construct(
        private readonly RegistrationRules $rules,
        private readonly WaitlistService $waitlist,
        private readonly AuditLogger $audit,
        private readonly StatsService $stats,
    ) {}

    /**
     * Регистрация команды капитаном. Подтверждается сразу, если весь состав помещается
     * в свободные места; иначе — отказ с предложением встать в лист ожидания.
     */
    public function register(Event $event, User $captain): EventRegistration
    {
        return DB::transaction(function () use ($event, $captain) {
            [$event, $team, $size] = $this->lockAndCheck($event, $captain);

            $free = $event->max_participants - $this->rules->occupiedSeats($event);
            if ($size > $free) {
                throw new BusinessRuleException(__('messages.not_enough_seats', [
                    'required' => $size,
                    'available' => max(0, $free),
                ]));
            }

            $registration = $this->newRegistration($event, $team, $size);
            $this->waitlist->confirm($registration, $team, $size, fromWaitlist: false);

            $this->audit->log('registration.confirmed', $registration, new: ['event_id' => $event->id, 'team_id' => $team->id, 'team_size' => $size]);

            return $registration;
        });
    }

    /** Постановка в лист ожидания (отдельное действие капитана, когда мест не хватает). */
    public function joinWaitlist(Event $event, User $captain): EventRegistration
    {
        return DB::transaction(function () use ($event, $captain) {
            [$event, $team, $size] = $this->lockAndCheck($event, $captain);

            $registration = $this->newRegistration($event, $team, $size);
            $registration->status = RegistrationStatus::Waitlisted;
            $registration->waitlisted_at = now();
            $registration->save();

            $this->audit->log('registration.waitlisted', $registration, new: ['event_id' => $event->id, 'team_id' => $team->id, 'team_size' => $size]);

            // Если места всё же есть (освободились, пока капитан думал) — очередь обработается сразу
            $this->waitlist->process($event);

            return $registration->refresh();
        });
    }

    /** Отмена регистрации или выход из листа ожидания капитаном — пока регистрация открыта. */
    public function cancel(EventRegistration $registration, User $captain): EventRegistration
    {
        return DB::transaction(function () use ($registration, $captain) {
            [$event, $registration] = $this->lockRegistration($registration);

            if ($event->isRegistrationClosedForChanges()) {
                throw new BusinessRuleException(__('messages.registration_cancel_closed', ['event' => $event->title]));
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $this->end($registration, RegistrationStatus::CancelledByTeam, $captain, null);

            $this->audit->log('registration.cancelled', $registration, ['status' => $wasConfirmed ? 'confirmed' : 'waitlisted'], ['status' => RegistrationStatus::CancelledByTeam->value]);

            if ($wasConfirmed) {
                $this->waitlist->process($event);
            }

            return $registration;
        });
    }

    /** Исключение команды из мероприятия администратором с обязательной причиной. */
    public function remove(EventRegistration $registration, User $admin, string $reason): EventRegistration
    {
        return DB::transaction(function () use ($registration, $admin, $reason) {
            [$event, $registration] = $this->lockRegistration($registration);

            if ($event->status->isFinal()) {
                throw new BusinessRuleException(__('messages.registration_remove_final'));
            }

            $previous = $registration->status;
            $wasConfirmed = $previous === RegistrationStatus::Confirmed;
            $this->end($registration, RegistrationStatus::RemovedByAdmin, $admin, $reason);

            $this->audit->log('registration.removed', $registration, ['status' => $previous->value], ['status' => RegistrationStatus::RemovedByAdmin->value, 'reason' => $reason]);

            $message = 'Команда «'.$registration->team->name.'» исключена администратором из мероприятия «'.$event->title.'». Причина: '.$reason;
            foreach ($registration->team->activeMemberships()->with('user')->get() as $membership) {
                $membership->user->notify(new PlatformNotification('registration.removed', $message, url('/events/'.$event->id)));
            }

            if ($wasConfirmed) {
                // Обрабатывается только при открытой регистрации (проверка внутри)
                $this->waitlist->process($event);
            }

            return $registration;
        });
    }

    /**
     * Отметка присутствия (раздел 8.6): одним запросом для всего снимка состава.
     *
     * @param  list<int>  $attendedMemberIds  id строк registration_members с отметкой «присутствовал»
     */
    public function saveAttendance(Event $event, array $attendedMemberIds): int
    {
        $count = DB::transaction(function () use ($event, $attendedMemberIds) {
            /** @var Event $event */
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($event->status !== EventStatus::Completed) {
                throw new BusinessRuleException(__('messages.attendance_not_completed'));
            }
            if (! $this->attendanceEditable($event)) {
                throw new BusinessRuleException(__('messages.attendance_locked', ['days' => config('ecocity.attendance_edit_days')]));
            }

            $members = RegistrationMember::query()
                ->whereHas('registration', fn ($q) => $q
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Confirmed))
                ->get();

            $attended = array_flip(array_map('intval', $attendedMemberIds));
            foreach ($members as $member) {
                $member->attended = isset($attended[$member->id]);
                $member->attendance_marked_at = now();
                $member->save();
            }

            $this->audit->log('attendance.saved', $event, new: ['attended' => count(array_intersect_key($attended, $members->keyBy('id')->all())), 'total' => $members->count()]);

            return $members->count();
        });

        $this->stats->flush();

        return $count;
    }

    public function attendanceEditable(Event $event): bool
    {
        return $event->status === EventStatus::Completed
            && now()->lessThanOrEqualTo($event->ends_at->copy()->addDays((int) config('ecocity.attendance_edit_days')));
    }

    /** Позиция регистрации в листе ожидания (1 — первая) или null. */
    public function waitlistPosition(EventRegistration $registration): ?int
    {
        if ($registration->status !== RegistrationStatus::Waitlisted) {
            return null;
        }

        return EventRegistration::query()
            ->where('event_id', $registration->event_id)
            ->where('status', RegistrationStatus::Waitlisted)
            ->where(fn ($q) => $q
                ->where('waitlisted_at', '<', $registration->waitlisted_at)
                ->orWhere(fn ($w) => $w->where('waitlisted_at', $registration->waitlisted_at)->where('id', '<', $registration->id)))
            ->count() + 1;
    }

    /**
     * Общие проверки раздела 8.1 под блокировками мероприятия и команды.
     *
     * @return array{0: Event, 1: Team, 2: int}
     */
    private function lockAndCheck(Event $event, User $captain): array
    {
        $team = $captain->currentTeam();
        if ($team === null || ! $captain->isCaptainOf($team)) {
            throw new BusinessRuleException(__('messages.only_captain_registers'));
        }

        // Порядок блокировок как при изменении состава (команда → мероприятие) — без взаимоблокировок.
        // Пока идёт регистрация, состав команды не меняется, а места мероприятия никто не занимает.
        /** @var Team $team */
        $team = Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
        /** @var Event $event */
        $event = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

        // Время проверяется при каждой операции — даже если планировщик не закрыл регистрацию
        if ($event->status === EventStatus::RegistrationOpen && now()->lessThan($event->registration_starts_at)) {
            throw new BusinessRuleException(__('messages.registration_not_started', [
                'event' => $event->title,
                'datetime' => Dates::format($event->registration_starts_at),
            ]));
        }
        if (! $event->isRegistrationOpenNow()) {
            throw new BusinessRuleException(__('messages.registration_closed', ['event' => $event->title]));
        }

        $alreadyRegistered = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::active())
            ->exists();
        if ($alreadyRegistered) {
            throw new BusinessRuleException(__('messages.already_registered', ['team' => $team->name]));
        }

        $size = $team->activeMemberships()->count();
        $min = (int) config('ecocity.min_team_size');
        if ($size < $min) {
            throw new BusinessRuleException(__('messages.team_too_small', ['min' => $min]));
        }

        if ($overlap = $this->rules->overlappingRegistration($team, $event)) {
            throw new BusinessRuleException(__('messages.time_overlap', ['team' => $team->name, 'event' => $overlap->event->title]));
        }

        return [$event, $team, $size];
    }

    private function newRegistration(Event $event, Team $team, int $size): EventRegistration
    {
        $registration = new EventRegistration(['event_id' => $event->id, 'team_id' => $team->id]);
        $registration->setRelation('event', $event);
        $registration->setRelation('team', $team);
        $registration->team_size = $size;

        return $registration;
    }

    /** @return array{0: Event, 1: EventRegistration} мероприятие и регистрация под блокировкой */
    private function lockRegistration(EventRegistration $registration): array
    {
        /** @var Event $event */
        $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
        /** @var EventRegistration $registration */
        $registration = EventRegistration::query()->whereKey($registration->id)->lockForUpdate()->with('team')->firstOrFail();

        if (! in_array($registration->status, RegistrationStatus::active(), true)) {
            throw new BusinessRuleException(__('messages.registration_not_active'));
        }

        $registration->setRelation('event', $event);

        return [$event, $registration];
    }

    private function end(EventRegistration $registration, RegistrationStatus $status, User $actor, ?string $reason): void
    {
        $registration->status = $status;
        $registration->ended_at = now();
        $registration->ended_by = $actor->id;
        $registration->end_reason = $reason;
        $registration->save();
    }
}
