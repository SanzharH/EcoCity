<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Данные главной страницы: карточки предстоящих мероприятий и призыв к действию в баннере.
 */
class HomePageService
{
    public const CARDS = 3;

    /**
     * Ровно три карточки (или меньше): сначала «Регистрация открыта» по возрастанию даты,
     * затем «Регистрация закрыта» с датой проведения в будущем.
     *
     * @return Collection<int, Event>
     */
    public function upcomingEvents(): Collection
    {
        $base = fn () => Event::query()
            ->with('direction')
            ->withOccupiedSeats()
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->orderBy('id');

        $events = $base()->where('status', EventStatus::RegistrationOpen)->limit(self::CARDS)->get();

        if ($events->count() < self::CARDS) {
            $events = $events->concat(
                $base()->where('status', EventStatus::RegistrationClosed)->limit(self::CARDS - $events->count())->get(),
            );
        }

        return $events->values();
    }

    /**
     * Призыв к действию: гостю — «Стать волонтёром»; пользователю без команды — «Найти команду»;
     * участнику команды — ближайшее мероприятие его команды или список мероприятий.
     *
     * @return array{label: string, url: string}
     */
    public function heroAction(?User $user): array
    {
        if ($user === null) {
            return ['label' => 'Стать волонтёром', 'url' => url('/volunteer')];
        }

        if ($user->isAdmin()) {
            return ['label' => 'Перейти к мероприятиям', 'url' => url('/events')];
        }

        $team = $user->currentTeam();

        if ($team === null) {
            return ['label' => 'Найти команду', 'url' => url('/teams')];
        }

        $nearest = Event::query()
            ->whereIn('status', [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed])
            ->where('starts_at', '>', now())
            ->whereHas('registrations', fn ($q) => $q
                ->where('team_id', $team->id)
                ->whereIn('status', RegistrationStatus::active()))
            ->orderBy('starts_at')
            ->first();

        if ($nearest !== null) {
            return ['label' => 'Ближайшее мероприятие: '.$nearest->title, 'url' => url('/events/'.$nearest->id)];
        }

        return ['label' => 'Выбрать мероприятие', 'url' => url('/events')];
    }
}
