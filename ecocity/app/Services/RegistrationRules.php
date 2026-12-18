<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;

/**
 * Общие правила регистраций: подсчёт мест, пересечения по времени, состав (снимок).
 */
class RegistrationRules
{
    /** Занятые места = люди в подтверждённых регистрациях (раздел 8.2). */
    public function occupiedSeats(Event $event): int
    {
        return (int) EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed)
            ->sum('team_size');
    }

    public function freeSeats(Event $event): int
    {
        return max(0, $event->max_participants - $this->occupiedSeats($event));
    }

    /**
     * Действующая регистрация команды на другое мероприятие с пересекающимся временем.
     * Мероприятия в статусах «Завершено» и «Отменено» не учитываются.
     */
    public function overlappingRegistration(Team $team, Event $event, ?int $exceptRegistrationId = null): ?EventRegistration
    {
        return EventRegistration::query()
            ->where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::active())
            ->where('event_id', '!=', $event->id)
            ->when($exceptRegistrationId, fn ($q) => $q->where('id', '!=', $exceptRegistrationId))
            ->whereHas('event', fn ($q) => $q
                ->whereNotIn('status', [EventStatus::Completed, EventStatus::Cancelled])
                ->where('starts_at', '<', $event->ends_at)
                ->where('ends_at', '>', $event->starts_at))
            ->with('event')
            ->first();
    }

    /** Приводит состав регистрации к текущему составу команды. */
    public function syncMembers(EventRegistration $registration, Team $team): void
    {
        $userIds = $team->activeMemberships()->pluck('user_id')->all();

        RegistrationMember::query()
            ->where('registration_id', $registration->id)
            ->whereNotIn('user_id', $userIds)
            ->delete();

        $existing = RegistrationMember::query()->where('registration_id', $registration->id)->pluck('user_id')->all();

        foreach (array_diff($userIds, $existing) as $userId) {
            RegistrationMember::create(['registration_id' => $registration->id, 'user_id' => $userId]);
        }
    }
}
