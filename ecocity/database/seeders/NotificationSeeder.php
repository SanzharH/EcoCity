<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Support\SeedClock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * У user01 — 2 непрочитанных и 1 прочитанное уведомление.
 * Формат data совпадает с уведомлениями приложения: message + url.
 */
class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $user01 = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $green = Team::where('name', 'Зелёный патруль')->firstOrFail();
        $user28 = User::where('email', 'user28@ecocity.wsk')->firstOrFail();
        $event1 = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();

        // Прочитанное
        $this->notify($user01, 'registration_confirmed',
            "Регистрация команды «{$green->name}» на мероприятие «{$event1->title}» подтверждена.",
            "/events/{$event1->id}", SeedClock::days(-4), SeedClock::days(-4)->addHours(3));

        // Непрочитанные
        $this->notify($user01, 'join_request_created',
            "{$user28->name} подал(а) заявку на вступление в команду «{$green->name}».",
            "/teams/{$green->id}", SeedClock::hours(-20));

        $this->notify($user01, 'waitlisted',
            "Команда «{$green->name}» поставлена в лист ожидания мероприятия «Чистые улицы Старого города».",
            '/events', SeedClock::days(-1));
    }

    private function notify(User $user, string $kind, string $message, string $url, CarbonImmutable $at, ?CarbonImmutable $readAt = null): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\SeededNotification',
            'data' => ['kind' => $kind, 'message' => $message, 'url' => $url],
            'read_at' => $readAt,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
