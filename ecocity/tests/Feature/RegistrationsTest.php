<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Services\RegistrationRules;
use App\Services\StatsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationsTest extends TestCase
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

    private function event(string $title): Event
    {
        return Event::where('title', $title)->firstOrFail();
    }

    private function team(string $name): Team
    {
        return Team::where('name', $name)->whereNull('disbanded_at')->firstOrFail();
    }

    private function registration(Event $event, string $team): ?EventRegistration
    {
        return EventRegistration::where('event_id', $event->id)->where('team_id', $this->team($team)->id)->latest('id')->first();
    }

    public function test_captain_registers_team_and_members_are_notified(): void
    {
        $event = $this->event('Уборка лесопарка');
        $this->travelTo($event->registration_starts_at->addHour());

        $this->actingAs($this->user(21))->post("/events/{$event->id}/register")
            ->assertRedirect("/events/{$event->id}")
            ->assertSessionHas('status');

        $registration = $this->registration($event, 'Листопад');
        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertSame(3, $registration->members()->count());
        $this->assertSame(3, app(RegistrationRules::class)->occupiedSeats($event));
        $this->assertTrue($this->user(22)->notifications()->where('data->kind', 'registration.confirmed')->exists());
    }

    /**
     * Защита от превышения лимита при параллельной регистрации: блокировка мероприятия
     * (FOR UPDATE) + READ COMMITTED, чтобы после ожидания блокировки места считались
     * по свежим данным. Сам параллельный сценарий проверен скриптом (см. decisions.md).
     */
    public function test_connection_uses_read_committed_isolation(): void
    {
        $level = DB::selectOne('SELECT @@transaction_isolation AS level')->level;

        $this->assertSame('READ-COMMITTED', $level);
    }

    public function test_only_captain_can_register(): void
    {
        $event = $this->event('Чистые улицы Старого города');

        $this->actingAs($this->user(7))->from("/events/{$event->id}")->post("/events/{$event->id}/register")
            ->assertSessionHas('error', __('messages.only_captain_registers'));
        $this->actingAs($this->admin())->post("/events/{$event->id}/register")->assertForbidden();
    }

    /** Тест 7: при недостатке мест регистрация не подтверждается; места считаются по людям. */
    public function test_not_enough_seats_is_refused_and_seats_are_counted_by_people(): void
    {
        $event = $this->event('Чистые улицы Старого города'); // лимит 10, подтверждена команда из 8 человек

        $this->assertSame(8, app(RegistrationRules::class)->occupiedSeats($event));

        $this->actingAs($this->user(6))->from("/events/{$event->id}")->post("/events/{$event->id}/register")
            ->assertSessionHas('error', __('messages.not_enough_seats', ['required' => 7, 'available' => 2]));

        $this->assertNull($this->registration($event, 'Чистый берег'));
        $this->assertSame(8, app(RegistrationRules::class)->occupiedSeats($event));
    }

    /** Тест 8: пересечение по времени. */
    public function test_overlapping_events_are_refused(): void
    {
        $event = $this->event('Очистка берега реки Есиль'); // пересекается с №1, где уже «Зелёный патруль»

        $this->actingAs($this->user(1))->from("/events/{$event->id}")->post("/events/{$event->id}/register")
            ->assertSessionHas('error', __('messages.time_overlap', ['team' => 'Зелёный патруль', 'event' => 'Субботник в Центральном парке']));

        $this->assertNull($this->registration($event, 'Зелёный патруль'));
    }

    /** Тест 9: команда меньше min_team_size. */
    public function test_too_small_team_is_refused(): void
    {
        $event = $this->event('Чистые улицы Старого города');

        $this->actingAs($this->user(26))->from("/events/{$event->id}")->post("/events/{$event->id}/register")
            ->assertSessionHas('error', __('messages.team_too_small', ['min' => config('ecocity.min_team_size')]));
    }

    /** Тест 10: после окончания периода регистрации — отказ, даже если статус ещё «Регистрация открыта». */
    public function test_registration_after_period_is_refused_without_scheduler(): void
    {
        $event = $this->event('Субботник в Центральном парке');
        $this->travelTo($event->registration_ends_at->addMinute());

        $this->assertSame(EventStatus::RegistrationOpen, $event->fresh()->status);

        $this->actingAs($this->user(24))->from("/events/{$event->id}")->post("/events/{$event->id}/register")
            ->assertSessionHas('error', __('messages.registration_closed', ['event' => $event->title]));

        $this->assertNull($this->registration($event, 'Городские садовники'));
    }

    public function test_registration_before_period_is_refused(): void
    {
        $event = $this->event('Уборка лесопарка');

        $this->actingAs($this->user(21))->from("/events/{$event->id}")->post("/events/{$event->id}/register")
            ->assertSessionHas('error');
        $this->assertNull($this->registration($event, 'Листопад'));
    }

    public function test_team_cannot_register_twice(): void
    {
        $event = $this->event('Субботник в Центральном парке');

        $this->actingAs($this->user(1))->from("/events/{$event->id}")->post("/events/{$event->id}/register")
            ->assertSessionHas('error', __('messages.already_registered', ['team' => 'Зелёный патруль']));
    }

    /** Тест 11: отмена регистрации подтверждает подходящие команды из очереди, неподходящая сохраняет позицию. */
    public function test_cancellation_confirms_fitting_waitlisted_teams_and_keeps_others_in_place(): void
    {
        $event = $this->event('Чистые улицы Старого города'); // лимит 10: «Эко-десант» 8, в очереди «Зелёный патруль» 5

        $this->actingAs($this->user(6))->post("/events/{$event->id}/waitlist")->assertSessionHas('status');  // «Чистый берег», 7
        $this->travel(1)->seconds();
        $this->actingAs($this->user(21))->post("/events/{$event->id}/waitlist")->assertSessionHas('status'); // «Листопад», 3

        $this->assertSame(RegistrationStatus::Waitlisted, $this->registration($event, 'Листопад')->status);

        // «Эко-десант» отменяет регистрацию: освобождается 10 мест
        $desant = $this->registration($event, 'Эко-десант');
        $this->actingAs($this->user(13))->post("/registrations/{$desant->id}/cancel")->assertSessionHas('status');

        $this->assertSame(RegistrationStatus::CancelledByTeam, $desant->fresh()->status);
        $this->assertSame(RegistrationStatus::Confirmed, $this->registration($event, 'Зелёный патруль')->status); // 5
        $this->assertSame(RegistrationStatus::Waitlisted, $this->registration($event, 'Чистый берег')->status);   // 7 не помещается
        $this->assertSame(RegistrationStatus::Confirmed, $this->registration($event, 'Листопад')->status);        // 3

        $this->assertSame(8, app(RegistrationRules::class)->occupiedSeats($event));

        // «Чистый берег» остался первым в очереди
        $this->actingAs($this->user(6))->get("/events/{$event->id}")->assertSee('позиция в очереди: 1');
    }

    /** Тест 12: одобрение заявки сверх лимита мероприятия блокируется, транзакция откатывается. */
    public function test_join_approval_over_event_limit_rolls_back(): void
    {
        $event = $this->event('Чистые улицы Старого города');
        $event->forceFill(['max_participants' => 8])->save(); // мест больше нет

        $desant = $this->team('Эко-десант');
        $request = TeamJoinRequest::where('team_id', $desant->id)->where('user_id', $this->user(28)->id)->firstOrFail();

        $this->actingAs($this->user(13))->from("/teams/{$desant->id}")
            ->post("/join-requests/{$request->id}/approve")
            ->assertSessionHas('error', __('messages.roster_seats_exceeded', ['event' => $event->title, 'available' => 0, 'required' => 1]));

        $this->assertSame(JoinRequestStatus::Pending, $request->fresh()->status);
        $this->assertSame(8, $desant->activeMemberships()->count());
        $this->assertNull($this->user(28)->currentTeam());
        $this->assertSame(8, $this->registration($event, 'Эко-десант')->members()->count());
        // Заявка того же пользователя в другую команду не аннулирована
        $this->assertSame(JoinRequestStatus::Pending, TeamJoinRequest::where('user_id', $this->user(28)->id)->where('team_id', $this->team('Зелёный патруль')->id)->first()->status);
    }

    public function test_captain_cannot_cancel_after_registration_closed(): void
    {
        $event = $this->event('Высадка деревьев в сквере Победы');
        $registration = $this->registration($event, 'Листопад');

        $this->actingAs($this->user(21))->from("/events/{$event->id}")->post("/registrations/{$registration->id}/cancel")
            ->assertSessionHas('error', __('messages.registration_cancel_closed', ['event' => $event->title]));
        $this->assertSame(RegistrationStatus::Confirmed, $registration->fresh()->status);

        // Чужой капитан не может отменить регистрацию другой команды
        $this->actingAs($this->user(1))->post("/registrations/{$registration->id}/cancel")->assertForbidden();
    }

    public function test_admin_removes_team_with_reason(): void
    {
        $event = $this->event('Высадка деревьев в сквере Победы');
        $registration = $this->registration($event, 'Листопад');

        $this->actingAs($this->admin())->post("/registrations/{$registration->id}/remove", ['reason' => 'коротко'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->admin())->post("/registrations/{$registration->id}/remove", ['reason' => 'Нарушение техники безопасности'])
            ->assertSessionHas('status');

        $registration->refresh();
        $this->assertSame(RegistrationStatus::RemovedByAdmin, $registration->status);
        $this->assertSame('Нарушение техники безопасности', $registration->end_reason);
        $this->assertTrue($this->user(22)->notifications()->where('data->kind', 'registration.removed')->exists());

        $this->actingAs($this->user(21))->post("/registrations/{$registration->id}/remove", ['reason' => 'Хочу исключить сам'])->assertForbidden();
    }

    /** Тест 5: каждый недопустимый переход статуса отклоняется. */
    #[DataProvider('invalidTransitions')]
    public function test_invalid_transitions_are_refused(EventStatus $from, EventStatus $to): void
    {
        $event = $this->event('Озеленение школьного двора');
        $event->forceFill([
            'status' => $from,
            'cancel_reason' => $from === EventStatus::Cancelled ? 'Отменено для проверки' : null,
        ])->save();

        $this->actingAs($this->admin())->from("/events/{$event->id}")
            ->post("/events/{$event->id}/status", ['status' => $to->value, 'comment' => 'Комментарий к переходу'])
            ->assertSessionHas('error', __('messages.status_transition_invalid', ['from' => $from->label(), 'to' => $to->label()]));

        $this->assertSame($from, $event->fresh()->status);
    }

    public static function invalidTransitions(): array
    {
        $cases = [];
        foreach (EventStatus::cases() as $from) {
            foreach (EventStatus::cases() as $to) {
                if ($from !== $to && ! $from->canTransitionTo($to)) {
                    $cases[$from->value.' → '.$to->value] = [$from, $to];
                }
            }
        }

        return $cases;
    }

    public function test_attendance_is_saved_in_one_request_and_flushes_stats(): void
    {
        $event = $this->event('Весенняя уборка набережной');
        $this->travelTo($event->ends_at->addDay());

        Cache::put(StatsService::CACHE_KEY, ['stale' => true]);

        $members = RegistrationMember::query()->whereHas('registration', fn ($q) => $q->where('event_id', $event->id))->pluck('id');
        $attended = $members->take(3)->all();

        $this->actingAs($this->admin())->post("/events/{$event->id}/attendance", ['attended' => $attended])
            ->assertSessionHas('status', __('messages.attendance_saved'));

        $this->assertSame(3, RegistrationMember::whereIn('id', $members)->where('attended', true)->count());
        $this->assertSame($members->count() - 3, RegistrationMember::whereIn('id', $members)->where('attended', false)->count());
        $this->assertFalse(Cache::has(StatsService::CACHE_KEY));
    }

    public function test_admin_panels_render(): void
    {
        $completed = $this->event('Весенняя уборка набережной');
        $this->actingAs($this->admin())->get("/events/{$completed->id}")
            ->assertOk()->assertSee('Отметка присутствия')->assertSee('доступен только просмотр')->assertDontSee('Сохранить отметки');

        $this->travelTo($completed->ends_at->addDay());
        $this->actingAs($this->admin())->get("/events/{$completed->id}")->assertSee('Сохранить отметки');

        $closed = $this->event('Высадка деревьев в сквере Победы');
        $this->actingAs($this->admin())->get("/events/{$closed->id}")->assertOk()->assertSee('Исключить команду из мероприятия');
    }

    public function test_attendance_is_read_only_after_seven_days(): void
    {
        $event = $this->event('Весенняя уборка набережной'); // прошло больше 7 дней
        $member = RegistrationMember::query()->whereHas('registration', fn ($q) => $q->where('event_id', $event->id))->firstOrFail();
        $before = $member->attended;

        $this->actingAs($this->admin())->from("/events/{$event->id}")->post("/events/{$event->id}/attendance", ['attended' => []])
            ->assertSessionHas('error', __('messages.attendance_locked', ['days' => 7]));

        $this->assertSame($before, $member->fresh()->attended);
        $this->actingAs($this->user(1))->post("/events/{$event->id}/attendance", ['attended' => []])->assertForbidden();
    }
}
