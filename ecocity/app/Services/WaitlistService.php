<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Facades\DB;

/**
 * Лист ожидания (раздел 8.3). Вызывается внутри транзакции, в которой запись мероприятия
 * уже заблокирована (SELECT … FOR UPDATE), при любом освобождении мест.
 */
class WaitlistService
{
    public function __construct(private readonly RegistrationRules $rules) {}

    /**
     * Просматривает очередь по времени постановки (FIFO). Команда, весь состав которой помещается
     * в свободные места и для которой выполняются остальные правила, подтверждается; команда,
     * которая не помещается, сохраняет позицию, обработка продолжается со следующей.
     *
     * @return list<EventRegistration> подтверждённые регистрации
     */
    public function process(Event $event): array
    {
        $this->assertInTransaction();

        if ($event->status !== EventStatus::RegistrationOpen || $event->isRegistrationClosedForChanges()) {
            return [];
        }

        $free = $event->max_participants - $this->rules->occupiedSeats($event);
        if ($free <= 0) {
            return [];
        }

        $queue = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted)
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->with('team')
            ->get();

        $confirmed = [];

        foreach ($queue as $registration) {
            $team = $registration->team;
            $size = $team->activeMemberships()->count();

            if ($size > $free
                || $team->isDisbanded()
                || $size < (int) config('ecocity.min_team_size')
                || $this->rules->overlappingRegistration($team, $event, $registration->id) !== null) {
                continue;
            }

            $this->confirm($registration, $team, $size);
            $free -= $size;
            $confirmed[] = $registration;

            if ($free <= 0) {
                break;
            }
        }

        return $confirmed;
    }

    /** Подтверждает регистрацию и фиксирует текущий состав команды в таблице участников регистрации. */
    public function confirm(EventRegistration $registration, Team $team, int $size, bool $fromWaitlist = true): void
    {
        $registration->status = RegistrationStatus::Confirmed;
        $registration->team_size = $size;
        $registration->confirmed_at = now();
        $registration->save();

        $this->rules->syncMembers($registration, $team);

        $event = $registration->event;
        [$kind, $message] = $fromWaitlist
            ? ['registration.waitlist_confirmed', 'Команда «'.$team->name.'» переведена из листа ожидания: регистрация на мероприятие «'.$event->title.'» подтверждена.']
            : ['registration.confirmed', 'Регистрация команды «'.$team->name.'» на мероприятие «'.$event->title.'» подтверждена.'];

        // Уведомление получают все участники команды (раздел 9.1)
        foreach ($team->activeMemberships()->with('user')->get() as $membership) {
            $membership->user->notify(new PlatformNotification($kind, $message, url('/events/'.$event->id)));
        }
    }

    private function assertInTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Лист ожидания обрабатывается только внутри транзакции с блокировкой мероприятия.');
        }
    }
}
