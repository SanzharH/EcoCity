<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\RegistrationMember;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Данные для страницы профиля: «Мои мероприятия».
 */
class ProfileService
{
    /**
     * Предстоящие мероприятия, где пользователь лично входит в состав
     * подтверждённой регистрации своей команды.
     *
     * @return Collection<int, RegistrationMember>
     */
    public function upcomingEvents(User $user): Collection
    {
        return $this->participations($user)
            ->filter(fn (RegistrationMember $m) => in_array($m->registration->event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)
                && $m->registration->event->ends_at->isFuture())
            ->sortBy(fn (RegistrationMember $m) => $m->registration->event->starts_at)
            ->values();
    }

    /**
     * История участия: завершённые мероприятия из снимка состава с отметкой присутствия.
     * Пользователь, не попавший в снимок (вступил после закрытия регистрации), здесь не появляется.
     *
     * @return Collection<int, RegistrationMember>
     */
    public function history(User $user): Collection
    {
        return $this->participations($user)
            ->filter(fn (RegistrationMember $m) => $m->registration->event->status === EventStatus::Completed)
            ->sortByDesc(fn (RegistrationMember $m) => $m->registration->event->starts_at)
            ->values();
    }

    /** @return Collection<int, RegistrationMember> */
    private function participations(User $user): Collection
    {
        return RegistrationMember::query()
            ->where('user_id', $user->id)
            ->whereHas('registration', fn ($q) => $q->where('status', RegistrationStatus::Confirmed))
            ->with(['registration.event.direction', 'registration.team'])
            ->get();
    }
}
