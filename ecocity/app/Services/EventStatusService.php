<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusChange;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Support\Dates;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Жизненный цикл мероприятия (раздел 7.5). Все переходы проверяются здесь,
 * в транзакции с блокировкой записи мероприятия.
 */
class EventStatusService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly StatsService $stats,
    ) {}

    /**
     * Переход в новый статус. $actor = null — переход выполняет система (планировщик).
     */
    public function transition(Event $event, EventStatus $to, ?User $actor, ?string $comment = null): Event
    {
        $event = DB::transaction(function () use ($event, $to, $actor, $comment) {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            $this->assertAllowed($locked, $to, $comment);

            $locked->status = $to;
            if ($to === EventStatus::Cancelled) {
                $locked->cancel_reason = $comment;
            }
            $locked->version++;
            $locked->save();

            match ($to) {
                EventStatus::RegistrationClosed => $this->expireWaitlist($locked),
                EventStatus::Cancelled => $this->cancelRegistrations($locked, $actor, $comment),
                default => null,
            };

            EventStatusChange::create([
                'event_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $actor?->id,
                'comment' => $comment,
            ]);

            $this->audit->log(
                'event.status_changed',
                $locked,
                ['status' => $from->value],
                ['status' => $to->value, 'comment' => $comment],
                $actor ?? false,
            );

            return $locked;
        });

        // Число завершённых мероприятий и посещений входит в «EcoCity в цифрах»
        $this->stats->flush();

        return $event;
    }

    /**
     * Автоматическое закрытие регистрации по окончании периода (команда events:close-registrations).
     * Идемпотентна: повторный запуск не находит уже закрытых мероприятий.
     */
    public function closeExpiredRegistrations(): int
    {
        $ids = Event::query()
            ->where('status', EventStatus::RegistrationOpen)
            ->where('registration_ends_at', '<=', now())
            ->pluck('id');

        $closed = 0;
        foreach ($ids as $id) {
            $event = Event::find($id);
            // Между выборкой и блокировкой статус мог измениться (администратор или параллельный запуск)
            if ($event === null || $event->status !== EventStatus::RegistrationOpen) {
                continue;
            }

            try {
                $this->transition($event, EventStatus::RegistrationClosed, null, 'Автоматически: истёк период регистрации');
                $closed++;
            } catch (BusinessRuleException) {
                // Статус уже сменён параллельно — пропускаем
            }
        }

        return $closed;
    }

    /** Статусы, доступные администратору из текущего (с учётом дат) — для формы смены статуса. */
    public function availableTransitions(Event $event): array
    {
        return array_values(array_filter(
            $event->status->allowedTransitions(),
            fn (EventStatus $to) => $this->violation($event, $to) === null,
        ));
    }

    private function assertAllowed(Event $event, EventStatus $to, ?string $comment): void
    {
        if (! $event->status->canTransitionTo($to)) {
            throw new BusinessRuleException(__('messages.status_transition_invalid', [
                'from' => $event->status->label(),
                'to' => $to->label(),
            ]));
        }

        if ($to === EventStatus::Cancelled && mb_strlen(trim((string) $comment)) < 10) {
            throw new BusinessRuleException(__('messages.cancel_reason_required'));
        }

        if ($violation = $this->violation($event, $to)) {
            throw new BusinessRuleException(__('messages.status_transition_invalid', [
                'from' => $event->status->label(),
                'to' => $to->label(),
            ]).' '.$violation);
        }
    }

    /** Нарушенное условие перехода из таблицы раздела 7.5 или null. */
    private function violation(Event $event, EventStatus $to): ?string
    {
        $from = $event->status;

        // Черновик → Регистрация открыта: окончание регистрации в будущем
        if ($from === EventStatus::Draft && $to === EventStatus::RegistrationOpen) {
            return $event->registration_ends_at->isFuture() ? null : __('messages.transition_registration_ended');
        }

        // Регистрация открыта → Черновик: ни одной регистрации, включая лист ожидания и отменённые
        if ($from === EventStatus::RegistrationOpen && $to === EventStatus::Draft) {
            return $event->registrations()->exists() ? __('messages.transition_has_registrations') : null;
        }

        // Регистрация закрыта → открыта: мероприятие не началось и окончание регистрации продлено
        if ($from === EventStatus::RegistrationClosed && $to === EventStatus::RegistrationOpen) {
            if (! $event->starts_at->isFuture()) {
                return __('messages.transition_event_started');
            }

            return $event->registration_ends_at->isFuture() ? null : __('messages.transition_registration_ended');
        }

        // Регистрация закрыта → Завершено: только после окончания мероприятия
        if ($from === EventStatus::RegistrationClosed && $to === EventStatus::Completed) {
            return $event->ends_at->isPast()
                ? null
                : __('messages.transition_event_not_finished', ['datetime' => Dates::format($event->ends_at)]);
        }

        return null;
    }

    /** Закрытие регистрации: лист ожидания истекает, капитаны получают уведомление (раздел 8.3). */
    private function expireWaitlist(Event $event): void
    {
        $waitlisted = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Waitlisted)
            ->with('team.captain')
            ->lockForUpdate()
            ->get();

        foreach ($waitlisted as $registration) {
            $registration->status = RegistrationStatus::WaitlistExpired;
            $registration->ended_at = now();
            $registration->save();

            $registration->team->captain?->notify(new PlatformNotification(
                'registration.waitlist_expired',
                'Регистрация на мероприятие «'.$event->title.'» закрыта. Команда «'.$registration->team->name.'» не дождалась места в листе ожидания.',
                url('/events/'.$event->id),
            ));
        }
    }

    /** Отмена мероприятия: все действующие регистрации прекращаются, участники получают уведомление. */
    private function cancelRegistrations(Event $event, ?User $actor, ?string $reason): void
    {
        $active = EventRegistration::query()
            ->where('event_id', $event->id)
            ->whereIn('status', RegistrationStatus::active())
            ->with('team.activeMemberships.user')
            ->lockForUpdate()
            ->get();

        $message = 'Мероприятие «'.$event->title.'» отменено. Причина: '.$reason;

        foreach ($active as $registration) {
            $registration->status = RegistrationStatus::EventCancelled;
            $registration->ended_at = now();
            $registration->ended_by = $actor?->id;
            $registration->end_reason = $reason;
            $registration->save();

            foreach ($registration->team->activeMemberships as $membership) {
                $member = $membership->user;
                $member->notify(new PlatformNotification('event.cancelled', $message, url('/events/'.$event->id)));
                Mail::to($member->email)->queue(new EventCancelledMail(
                    $member->name, $event->title, Dates::format($event->starts_at), (string) $reason, url('/events/'.$event->id),
                ));
            }
        }
    }
}
