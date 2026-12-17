<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusChange;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Support\SeedClock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class EventSeeder extends Seeder
{
    private User $admin;

    /** @var Collection<string, Team> */
    private Collection $teams;

    /** @var Collection<string, Direction> */
    private Collection $directions;

    public function run(): void
    {
        $this->admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $this->teams = Team::all()->keyBy('name');
        $this->directions = Direction::all()->keyBy('slug');

        // №1 — Субботник в Центральном парке
        $e1 = $this->createEvent([
            'title' => 'Субботник в Центральном парке',
            'direction' => DirectionSeeder::PARKS,
            'description' => "Приглашаем команды на большой весенний субботник в Центральном парке.\n\nУберём аллеи и газоны после зимы, соберём мусор у прудов, покрасим скамейки и подготовим клумбы к посадке цветов. Инвентарь, перчатки и мешки выдаём на месте, после уборки — горячий чай и общее фото.",
            'address' => 'г. Астана, Центральный парк, главный вход со стороны ул. Кенесары',
            'max_participants' => 20,
            'starts_at' => SeedClock::at(7, '10:00'),
            'ends_at' => SeedClock::at(7, '14:00'),
            'registration_starts_at' => SeedClock::at(-5, '00:00'),
            'registration_ends_at' => SeedClock::at(5, '23:59'),
        ], [EventStatus::RegistrationOpen], -6);
        $this->confirm($e1, 'Зелёный патруль', range(1, 5), SeedClock::days(-4));
        $this->confirm($e1, 'Чистый берег', range(6, 12), SeedClock::days(-3));

        // №2 — Очистка берега реки Есиль
        $e2 = $this->createEvent([
            'title' => 'Очистка берега реки Есиль',
            'direction' => DirectionSeeder::WATER,
            'description' => "Очищаем левый берег реки Есиль от пластика, стекла и бытового мусора.\n\nРаботаем вдоль прогулочной зоны и у воды, отдельно собираем пластик на переработку. Обязательна закрытая обувь, перчатки и мешки предоставит EcoCity.",
            'address' => 'г. Астана, набережная реки Есиль, у моста Атырау',
            'max_participants' => 15,
            'starts_at' => SeedClock::at(7, '13:00'),
            'ends_at' => SeedClock::at(7, '17:00'),
            'registration_starts_at' => SeedClock::at(-5, '00:00'),
            'registration_ends_at' => SeedClock::at(6, '23:59'),
        ], [EventStatus::RegistrationOpen], -6);
        $this->confirm($e2, 'Эко-десант', range(13, 20), SeedClock::days(-4));

        // №3 — Чистые улицы Старого города
        $e3 = $this->createEvent([
            'title' => 'Чистые улицы Старого города',
            'direction' => DirectionSeeder::STREETS,
            'description' => "Наводим порядок на улицах Старого города вместе с жителями района.\n\nУбираем тротуары, дворы и детские площадки, собираем крупный мусор и оформляем отчёт о проблемных местах для акимата. Сбор у здания старого вокзала.",
            'address' => 'г. Астана, ул. Бейбитшилик, 2, у здания старого вокзала',
            'max_participants' => 10,
            'starts_at' => SeedClock::at(12, '09:00'),
            'ends_at' => SeedClock::at(12, '12:00'),
            'registration_starts_at' => SeedClock::at(-3, '00:00'),
            'registration_ends_at' => SeedClock::at(10, '23:59'),
        ], [EventStatus::RegistrationOpen], -4);
        $this->confirm($e3, 'Эко-десант', range(13, 20), SeedClock::days(-2));
        $this->waitlist($e3, 'Зелёный патруль', 5, SeedClock::days(-1));

        // №4 — Высадка деревьев в сквере Победы (регистрация закрыта)
        $e4 = $this->createEvent([
            'title' => 'Высадка деревьев в сквере Победы',
            'direction' => DirectionSeeder::GREENING,
            'description' => "Высаживаем 60 молодых клёнов и лип в сквере Победы.\n\nКаждая команда получит свой участок, саженцы, лопаты и инструкцию от городского дендролога. После посадки каждое дерево получит табличку с названием команды.",
            'address' => 'г. Астана, сквер Победы, пр. Республики',
            'max_participants' => 30,
            'starts_at' => SeedClock::at(2, '10:00'),
            'ends_at' => SeedClock::at(2, '15:00'),
            'registration_starts_at' => SeedClock::at(-10, '00:00'),
            'registration_ends_at' => SeedClock::at(-1, '23:59'),
        ], [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], -12);
        $this->confirm($e4, 'Листопад', range(21, 23), SeedClock::days(-8));
        $this->confirm($e4, 'Городские садовники', range(24, 25), SeedClock::days(-7));

        // №5 — Весенняя уборка набережной (завершено, есть отметки присутствия)
        $e5 = $this->createEvent([
            'title' => 'Весенняя уборка набережной',
            'direction' => DirectionSeeder::WATER,
            'description' => "Большая весенняя уборка городской набережной после схода снега.\n\nСобрали мусор вдоль всей прогулочной зоны и у воды, вывезли 40 мешков отходов. Спасибо всем командам за участие!",
            'address' => 'г. Астана, набережная Есиля, район парка «Жеруйык»',
            'max_participants' => 25,
            'starts_at' => SeedClock::at(-20, '10:00'),
            'ends_at' => SeedClock::at(-20, '13:00'),
            'registration_starts_at' => SeedClock::at(-35, '00:00'),
            'registration_ends_at' => SeedClock::at(-22, '23:59'),
        ], [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed, EventStatus::Completed], -36);
        // Снимок «Зелёного патруля» — user01–user04 (user05 вступил позже, в D−10)
        $green5 = $this->confirm($e5, 'Зелёный патруль', range(1, 4), SeedClock::days(-30));
        $desant5 = $this->confirm($e5, 'Эко-десант', range(13, 20), SeedClock::days(-29));
        $this->markAttendance($green5, [], SeedClock::at(-19, '12:00'));
        $this->markAttendance($desant5, [19, 20], SeedClock::at(-19, '12:00'));

        // №6 — Эко-марафон (отменено)
        $cancelReason = 'Неблагоприятный прогноз погоды: штормовое предупреждение';
        $e6 = $this->createEvent([
            'title' => 'Эко-марафон',
            'direction' => DirectionSeeder::STREETS,
            'description' => "Командный эко-марафон: за четыре часа команды убирают закреплённые за ними кварталы.\n\nПобедители определяются по количеству собранного и рассортированного мусора. Мероприятие отменено из-за штормового предупреждения.",
            'address' => 'г. Астана, площадь Независимости',
            'max_participants' => 50,
            'starts_at' => SeedClock::at(15, '08:00'),
            'ends_at' => SeedClock::at(15, '12:00'),
            'registration_starts_at' => SeedClock::at(-10, '00:00'),
            'registration_ends_at' => SeedClock::at(10, '23:59'),
        ], [EventStatus::RegistrationOpen, EventStatus::Cancelled], -11, $cancelReason);
        $cancelled = $this->confirm($e6, 'Чистый берег', range(6, 12), SeedClock::days(-9));
        $cancelled->status = RegistrationStatus::EventCancelled;
        $cancelled->ended_at = SeedClock::days(-1);
        $cancelled->end_reason = $cancelReason;
        $cancelled->ended_by = $this->admin->id;
        $cancelled->save();

        // №7 — черновик
        $this->createEvent([
            'title' => 'Озеленение школьного двора',
            'direction' => DirectionSeeder::GREENING,
            'description' => "Вместе с учениками школы № 45 озеленяем школьный двор.\n\nПлан: высадка кустарников вдоль забора, разбивка двух клумб и установка скворечников. Черновик — детали уточняются с администрацией школы.",
            'address' => 'г. Астана, ул. Сыганак, 14, школа-лицей № 45',
            'max_participants' => 20,
            'starts_at' => SeedClock::at(30, '10:00'),
            'ends_at' => SeedClock::at(30, '13:00'),
            'registration_starts_at' => SeedClock::at(5, '00:00'),
            'registration_ends_at' => SeedClock::at(25, '23:59'),
        ], [], -2);

        // №8 — регистрация открыта, но период ещё не начался
        $this->createEvent([
            'title' => 'Уборка лесопарка',
            'direction' => DirectionSeeder::PARKS,
            'description' => "Убираем тропы и поляны городского лесопарка, освобождаем от мусора опушки и места для пикников.\n\nМаршрут — 5 км по лесным тропам, работаем группами по командам. Возьмите удобную обувь и воду.",
            'address' => 'г. Астана, лесопарк «Ботанический», вход с ул. Орынбор',
            'max_participants' => 40,
            'starts_at' => SeedClock::at(25, '10:00'),
            'ends_at' => SeedClock::at(25, '14:00'),
            'registration_starts_at' => SeedClock::at(2, '00:00'),
            'registration_ends_at' => SeedClock::at(20, '23:59'),
        ], [EventStatus::RegistrationOpen], -1);
    }

    /**
     * Создаёт мероприятие в статусе «Черновик» и проводит его по цепочке статусов,
     * записывая каждый переход в историю от имени admin@ecocity.wsk.
     *
     * @param  list<EventStatus>  $chain
     */
    private function createEvent(array $data, array $chain, int $createdDaysAgo, ?string $cancelReason = null): Event
    {
        $event = new Event([
            'direction_id' => $this->directions[$data['direction']]->id,
        ] + collect($data)->except('direction')->all());
        $event->status = EventStatus::Draft;
        $event->created_by = $this->admin->id;
        $createdAt = SeedClock::days($createdDaysAgo);
        $event->created_at = $createdAt;
        $event->updated_at = $createdAt;
        $event->save();

        $this->recordChange($event, null, EventStatus::Draft, $createdAt);

        $from = EventStatus::Draft;
        $at = $createdAt;
        foreach ($chain as $to) {
            // Переходы во времени упорядочены: открытие — сразу после создания,
            // закрытие — в момент окончания регистрации, завершение — после окончания мероприятия
            $at = match ($to) {
                EventStatus::RegistrationOpen => $createdAt->addHour(),
                EventStatus::RegistrationClosed => CarbonImmutable::instance($event->registration_ends_at)->addMinute(),
                EventStatus::Completed => CarbonImmutable::instance($event->ends_at)->addHours(2),
                EventStatus::Cancelled => SeedClock::days(-1),
                default => $at,
            };
            $comment = $to === EventStatus::Cancelled ? $cancelReason : null;
            $this->recordChange($event, $from, $to, $at, $comment);
            $from = $to;
        }

        // Причина отмены задаётся вместе со статусом — этого требует CHECK events_cancel_reason_required
        $event->status = $from;
        $event->cancel_reason = $cancelReason;
        $event->save();

        return $event;
    }

    private function recordChange(Event $event, ?EventStatus $from, EventStatus $to, CarbonImmutable $at, ?string $comment = null): void
    {
        $change = new EventStatusChange([
            'event_id' => $event->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $this->admin->id,
            'comment' => $comment,
        ]);
        $change->created_at = $at;
        $change->save();
    }

    /**
     * Подтверждённая регистрация со снимком состава.
     *
     * @param  list<int>  $userNumbers  номера пользователей userNN, входящих в снимок
     */
    private function confirm(Event $event, string $teamName, array $userNumbers, CarbonImmutable $at): EventRegistration
    {
        $registration = $this->newRegistration($event, $teamName, RegistrationStatus::Confirmed, count($userNumbers), $at);
        $registration->confirmed_at = $at;
        $registration->save();

        $userIds = User::whereIn('email', array_map(fn (int $n) => sprintf('user%02d@ecocity.wsk', $n), $userNumbers))->pluck('id');
        foreach ($userIds as $userId) {
            RegistrationMember::create(['registration_id' => $registration->id, 'user_id' => $userId]);
        }

        return $registration;
    }

    private function waitlist(Event $event, string $teamName, int $teamSize, CarbonImmutable $at): EventRegistration
    {
        $registration = $this->newRegistration($event, $teamName, RegistrationStatus::Waitlisted, $teamSize, $at);
        $registration->waitlisted_at = $at;
        $registration->save();

        return $registration;
    }

    private function newRegistration(Event $event, string $teamName, RegistrationStatus $status, int $size, CarbonImmutable $at): EventRegistration
    {
        $registration = new EventRegistration([
            'event_id' => $event->id,
            'team_id' => $this->teams[$teamName]->id,
        ]);
        $registration->status = $status;
        $registration->team_size = $size;
        $registration->created_at = $at;
        $registration->updated_at = $at;

        return $registration;
    }

    /**
     * Отметки присутствия: все из снимка присутствовали, кроме перечисленных.
     *
     * @param  list<int>  $absentUserNumbers
     */
    private function markAttendance(EventRegistration $registration, array $absentUserNumbers, CarbonImmutable $at): void
    {
        $absentEmails = array_map(fn (int $n) => sprintf('user%02d@ecocity.wsk', $n), $absentUserNumbers);

        foreach ($registration->members()->with('user')->get() as $member) {
            $member->attended = ! in_array($member->user->email, $absentEmails, true);
            $member->attendance_marked_at = $at;
            $member->save();
        }
    }
}
