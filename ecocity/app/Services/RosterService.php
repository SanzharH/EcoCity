<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use Closure;
use Illuminate\Support\Collection;

/**
 * Изменение состава команды с учётом её действующих регистраций (раздел 8.4).
 *
 * Сначала блокируются мероприятия команды и проверяются все правила, затем выполняется
 * само изменение состава ($mutation), затем обновляются регистрации и обрабатываются листы
 * ожидания. Вызывается внутри транзакции: при любом отказе не меняется ничего.
 */
class RosterService
{
    public function __construct(
        private readonly RegistrationRules $rules,
        private readonly WaitlistService $waitlist,
    ) {}

    /**
     * @param  int  $delta  изменение численности: +1 при вступлении, −1 при выходе/исключении
     * @param  Closure(): void  $mutation  изменение членства (создание/закрытие записи team_members)
     */
    public function change(Team $team, int $delta, Closure $mutation): void
    {
        $registrations = $this->lockActiveRegistrations($team);
        $currentSize = $team->activeMemberships()->count();
        $newSize = $currentSize + $delta;
        $minSize = (int) config('ecocity.min_team_size');

        // 1. Проверки — до каких-либо изменений
        foreach ($registrations as $registration) {
            $event = $registration->event;

            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)
                || $registration->status !== RegistrationStatus::Confirmed) {
                continue;
            }

            if ($event->isRegistrationClosedForChanges()) {
                throw new BusinessRuleException(__('messages.roster_registration_closed', ['event' => $event->title]));
            }

            if ($delta < 0 && $newSize < $minSize) {
                throw new BusinessRuleException(__('messages.team_too_small', ['min' => $minSize]));
            }

            if ($delta > 0) {
                $available = $this->rules->freeSeats($event);
                $required = $newSize - $registration->team_size;

                if ($required > $available) {
                    throw new BusinessRuleException(__('messages.roster_seats_exceeded', [
                        'event' => $event->title,
                        'available' => $available,
                        'required' => $required,
                    ]));
                }
            }
        }

        // 2. Само изменение состава
        $mutation();

        // 3. Обновление регистраций и листов ожидания
        foreach ($registrations as $registration) {
            $event = $registration->event;

            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }

            if ($registration->status === RegistrationStatus::Waitlisted) {
                // В листе ожидания — обновляется учитываемый размер команды
                $registration->team_size = $newSize;
                $registration->save();

                continue;
            }

            $registration->team_size = $newSize;
            $registration->save();
            $this->rules->syncMembers($registration, $team);

            if ($delta < 0) {
                $this->waitlist->process($event);
            }
        }
    }

    /**
     * Блокирует мероприятия с действующими регистрациями команды (в порядке id,
     * чтобы избежать взаимоблокировок) и возвращает эти регистрации.
     *
     * @return Collection<int, EventRegistration>
     */
    public function lockActiveRegistrations(Team $team): Collection
    {
        $eventIds = EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::active())
            ->pluck('event_id');

        $events = Event::query()->whereIn('id', $eventIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        return EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::active())
            ->orderBy('event_id')
            ->lockForUpdate()
            ->get()
            ->each(fn (EventRegistration $r) => $r->setRelation('event', $events[$r->event_id]));
    }
}
