<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Mail\EventCancelledMail;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationsAuditReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    public function test_user_sees_and_marks_own_notifications(): void
    {
        $user = $this->user(1);
        $user->notify(new PlatformNotification('test', 'Проверочное уведомление'));
        $notification = $user->notifications()->first();

        $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('Проверочное уведомление');

        // Чужое уведомление — 404
        $this->actingAs($this->user(2))->post("/notifications/{$notification->id}/read")->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($user)->post("/notifications/{$notification->id}/read")->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);

        $user->notify(new PlatformNotification('test', 'Ещё одно'));
        $this->actingAs($user)->post('/notifications/read-all');
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    /** Тест 18: отмена мероприятия меняет статус всех регистраций и ставит письма в очередь. */
    public function test_event_cancellation_queues_emails(): void
    {
        Queue::fake();
        $event = Event::where('title', 'Субботник в Центральном парке')->firstOrFail(); // 5 + 7 участников

        $this->actingAs($this->admin())
            ->post("/events/{$event->id}/status", ['status' => 'cancelled', 'comment' => 'Штормовое предупреждение'])
            ->assertSessionHas('status');

        $this->assertSame(0, $event->registrations()->whereIn('status', RegistrationStatus::active())->count());
        Queue::assertPushed(SendQueuedMailable::class, 12);
        Queue::assertPushed(SendQueuedMailable::class, fn ($job) => $job->mailable instanceof EventCancelledMail
            && $job->mailable->hasTo($this->user(1)->email));
    }

    public function test_cancellation_mail_renders(): void
    {
        $html = (new EventCancelledMail('Айгерим', 'Субботник', '25.12.2026 10:00', 'Шторм', url('/events/1')))->render();

        $this->assertStringContainsString('Шторм', $html);
    }

    /** Тест 3 (часть): обычный пользователь получает 403 на /users, /audit, /reports. */
    public function test_admin_pages_are_forbidden_for_users(): void
    {
        $id = Event::query()->value('id');

        foreach (['/users', '/audit', '/reports', "/reports/events/{$id}", "/reports/events/{$id}.csv"] as $url) {
            $this->actingAs($this->user(1))->get($url)->assertForbidden();
        }
    }

    public function test_audit_log_lists_and_filters_entries(): void
    {
        $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'wrong-password']);

        $this->actingAs($this->admin())->get('/audit')->assertOk()->assertSee('auth.login_failed');
        $this->actingAs($this->admin())->get('/audit?action=auth.login_failed')->assertSee('auth.login_failed')->assertDontSee('event.status_changed');

        $entry = AuditLog::where('action', 'auth.login_failed')->latest('id')->first();
        $this->assertStringNotContainsString('wrong-password', json_encode($entry->new_values));
    }

    public function test_reports_and_event_csv(): void
    {
        $this->actingAs($this->admin())->get('/reports')->assertOk()
            ->assertSee('Уборка парков и скверов')->assertSee('Топ-10 волонтёров');

        $event = Event::where('title', 'Весенняя уборка набережной')->firstOrFail();
        $this->actingAs($this->admin())->get("/reports/events/{$event->id}")->assertOk()->assertSee('Зелёный патруль');

        $response = $this->actingAs($this->admin())->get("/reports/events/{$event->id}.csv");
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Команда;Участник;Email;Присутствие', $csv);
        $this->assertStringContainsString('Зелёный патруль', $csv);
    }

    public function test_report_default_period_uses_almaty_date(): void
    {
        // 18.12 20:00 UTC — в Алматы уже 19.12
        $this->travelTo(CarbonImmutable::parse('2026-12-18 20:00:00', 'UTC'));

        $this->actingAs($this->admin())->get('/reports')->assertOk()
            ->assertViewHas('period', fn ($period) => $period['from'] === '2025-12-19' && $period['to'] === '2027-03-19');
    }
}
