<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventStatusChange;
use App\Models\User;
use App\Support\Dates;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    private function user(int $n): User
    {
        return User::where('email', sprintf('user%02d@ecocity.wsk', $n))->firstOrFail();
    }

    private function event(string $title): Event
    {
        return Event::where('title', $title)->firstOrFail();
    }

    /** Корректные данные формы; даты — в формате datetime-local по Астане. */
    private function formData(array $overrides = []): array
    {
        $start = now()->addDays(20)->setTimezone(Dates::zone())->setTime(10, 0);

        return array_merge([
            'title' => 'Уборка Ботанического сада',
            'direction_id' => Direction::query()->value('id'),
            'description' => str_repeat('Собираем мусор и приводим в порядок аллеи сада. ', 3),
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'ends_at' => $start->copy()->addHours(4)->format('Y-m-d\TH:i'),
            'address' => 'г. Астана, Ботанический сад',
            'max_participants' => 30,
            'registration_starts_at' => now()->setTimezone(Dates::zone())->format('Y-m-d\TH:i'),
            'registration_ends_at' => $start->copy()->subDay()->format('Y-m-d\TH:i'),
        ], $overrides);
    }

    private function editData(Event $event, array $overrides = []): array
    {
        return array_merge([
            'title' => $event->title,
            'direction_id' => $event->direction_id,
            'description' => $event->description,
            'starts_at' => Dates::toInput($event->starts_at),
            'ends_at' => Dates::toInput($event->ends_at),
            'address' => $event->address,
            'max_participants' => $event->max_participants,
            'registration_starts_at' => Dates::toInput($event->registration_starts_at),
            'registration_ends_at' => Dates::toInput($event->registration_ends_at),
            'version' => $event->version,
        ], $overrides);
    }

    public function test_drafts_are_hidden_from_everyone_but_admin(): void
    {
        $draft = $this->event('Озеленение школьного двора');

        $this->get('/events')->assertOk()->assertDontSee($draft->title)->assertSee('Субботник в Центральном парке');
        $this->get("/events/{$draft->id}")->assertNotFound();
        $this->actingAs($this->user(1))->get("/events/{$draft->id}")->assertNotFound();

        $this->actingAs($this->admin())->get('/events')->assertSee($draft->title)->assertSee('Создать мероприятие');
        $this->actingAs($this->admin())->get("/events/{$draft->id}")->assertOk();
    }

    public function test_catalog_filters_and_seat_counts(): void
    {
        $this->get('/events?status=cancelled')->assertSee('Эко-марафон')->assertDontSee('Субботник в Центральном парке');
        $this->get('/events?q='.urlencode('Есиль'))->assertSee('Очистка берега реки Есиль')->assertDontSee('Эко-марафон');

        // №3: лимит 10, подтверждена команда из 8 человек
        $this->get('/events?q='.urlencode('Старого города'))->assertSee('Занято 8, свободно 2');

        // №2: лимит 15, «Эко-десант» — 8 человек; свободные места есть. №5 (завершено) — тоже
        $response = $this->get('/events?free=1');
        $response->assertSee('Очистка берега реки Есиль');
    }

    public function test_captain_sees_team_registration_status_on_card(): void
    {
        $this->actingAs($this->user(1))->get('/events?q='.urlencode('Старого города'))
            ->assertSee('Ваша команда')->assertSee('В листе ожидания');
    }

    public function test_registration_not_started_text(): void
    {
        $event = $this->event('Уборка лесопарка');

        $this->get("/events/{$event->id}")
            ->assertSee('Регистрация начнётся '.Dates::format($event->registration_starts_at));
    }

    public function test_only_admin_can_manage_events(): void
    {
        $event = $this->event('Субботник в Центральном парке');

        $this->get('/events/new')->assertRedirect('/login');
        $this->actingAs($this->user(1))->get('/events/new')->assertForbidden();
        $this->actingAs($this->user(1))->post('/events', $this->formData())->assertForbidden();
        $this->actingAs($this->user(1))->get("/events/{$event->id}/edit")->assertForbidden();
        $this->actingAs($this->user(1))->post("/events/{$event->id}/status", ['status' => 'cancelled', 'comment' => 'Просто так отменяю'])->assertForbidden();
    }

    private function requireGd(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Для обработки изображений нужно расширение GD.');
        }
    }

    public function test_admin_creates_event_with_image_in_two_webp_sizes(): void
    {
        $this->requireGd();
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post('/events', $this->formData(['image' => UploadedFile::fake()->image('Мой файл.png', 1600, 1200)]))
            ->assertRedirect();

        $event = Event::where('title', 'Уборка Ботанического сада')->firstOrFail();
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertNotNull($event->image);

        $files = Storage::disk('public')->files('events');
        $this->assertCount(2, $files, 'Сохраняются только две версии, исходник — нет');

        foreach (['400' => [400, 225], '1200' => [1200, 675]] as $suffix => [$w, $h]) {
            $path = "events/{$event->image}-{$suffix}.webp";
            Storage::disk('public')->assertExists($path);
            $info = getimagesizefromstring(Storage::disk('public')->get($path));
            $this->assertSame([$w, $h, 'image/webp'], [$info[0], $info[1], $info['mime']]);
        }
        $this->assertStringNotContainsString('Мой файл', implode(',', $files));
    }

    public function test_image_validation_by_content_and_size(): void
    {
        $this->requireGd();
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post('/events', $this->formData(['image' => UploadedFile::fake()->image('small.jpg', 640, 480)]))
            ->assertSessionHasErrors('image');

        $fake = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "not an image";');
        $this->actingAs($this->admin())
            ->post('/events', $this->formData(['image' => $fake]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Event::where('title', 'Уборка Ботанического сада')->count());
    }

    public function test_event_validation_rules(): void
    {
        $start = now()->addDays(20)->setTimezone(Dates::zone())->setTime(8, 0);

        $this->actingAs($this->admin())->post('/events', $this->formData([
            'title' => 'Ой',
            'description' => 'Коротко',
            'ends_at' => $start->copy()->addHours(13)->format('Y-m-d\TH:i'),
            'starts_at' => $start->format('Y-m-d\TH:i'),
            'max_participants' => 1,
            'registration_ends_at' => $start->copy()->addDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors(['title', 'description', 'ends_at', 'max_participants', 'registration_ends_at']);
    }

    public function test_invalid_transition_is_blocked_on_server(): void
    {
        $draft = $this->event('Озеленение школьного двора');

        $this->actingAs($this->admin())->from("/events/{$draft->id}")
            ->post("/events/{$draft->id}/status", ['status' => 'completed'])
            ->assertSessionHas('error', __('messages.status_transition_invalid', ['from' => 'Черновик', 'to' => 'Завершено']));

        $this->assertSame(EventStatus::Draft, $draft->fresh()->status);
    }

    public function test_open_event_with_registrations_cannot_return_to_draft(): void
    {
        $event = $this->event('Субботник в Центральном парке');

        $this->actingAs($this->admin())->post("/events/{$event->id}/status", ['status' => 'draft'])
            ->assertSessionHas('error');
        $this->assertSame(EventStatus::RegistrationOpen, $event->fresh()->status);
    }

    public function test_event_can_be_completed_only_after_it_ends(): void
    {
        $event = $this->event('Высадка деревьев в сквере Победы');

        $this->actingAs($this->admin())->post("/events/{$event->id}/status", ['status' => 'completed'])
            ->assertSessionHas('error');

        $this->travelTo($event->ends_at->addMinute());
        $this->actingAs($this->admin())->post("/events/{$event->id}/status", ['status' => 'completed'])
            ->assertSessionHas('status');
        $this->assertSame(EventStatus::Completed, $event->fresh()->status);
    }

    public function test_cancellation_requires_reason_and_cancels_registrations(): void
    {
        $event = $this->event('Субботник в Центральном парке');

        $this->actingAs($this->admin())->post("/events/{$event->id}/status", ['status' => 'cancelled', 'comment' => 'нет'])
            ->assertSessionHasErrors('comment');

        $this->actingAs($this->admin())
            ->post("/events/{$event->id}/status", ['status' => 'cancelled', 'comment' => 'Штормовое предупреждение'])
            ->assertSessionHas('status');

        $event->refresh();
        $this->assertSame(EventStatus::Cancelled, $event->status);
        $this->assertSame('Штормовое предупреждение', $event->cancel_reason);
        $this->assertSame(0, $event->registrations()->whereIn('status', RegistrationStatus::active())->count());
        $this->assertSame(2, $event->registrations()->where('status', RegistrationStatus::EventCancelled)->count());

        $this->assertTrue($this->user(3)->notifications()->where('data->kind', 'event.cancelled')->exists());
        $this->get("/events/{$event->id}")->assertSee('Штормовое предупреждение');

        $change = EventStatusChange::where('event_id', $event->id)->latest('id')->first();
        $this->assertSame($this->admin()->id, $change->changed_by);
    }

    public function test_close_registrations_command_is_idempotent_and_expires_waitlist(): void
    {
        $event = $this->event('Чистые улицы Старого города');
        $this->travelTo($event->registration_ends_at->addMinute());

        $this->artisan('events:close-registrations')->expectsOutputToContain('Обработано мероприятий: 3')->assertSuccessful();
        $this->artisan('events:close-registrations')->expectsOutputToContain('Обработано мероприятий: 0')->assertSuccessful();

        $this->assertSame(EventStatus::RegistrationClosed, $event->fresh()->status);
        $waitlisted = EventRegistration::where('event_id', $event->id)->where('team_id', $this->user(1)->currentTeam()->id)->first();
        $this->assertSame(RegistrationStatus::WaitlistExpired, $waitlisted->status);
        $this->assertTrue($this->user(1)->notifications()->where('data->kind', 'registration.waitlist_expired')->exists());

        $change = EventStatusChange::where('event_id', $event->id)->latest('id')->first();
        $this->assertNull($change->changed_by, 'Автоматический переход помечается как «Система»');

        $this->actingAs($this->admin())->get("/events/{$event->id}")->assertSee('Система');
    }

    public function test_optimistic_lock_keeps_input_and_shows_message(): void
    {
        $event = $this->event('Субботник в Центральном парке');
        $stale = $this->editData($event, ['title' => 'Мой новый заголовок']);

        // Другой администратор успел сохранить изменения
        $this->actingAs($this->admin())->put("/events/{$event->id}", $this->editData($event, ['address' => 'Новый адрес']))->assertRedirect();

        $this->actingAs($this->admin())->from("/events/{$event->id}/edit")
            ->put("/events/{$event->id}", $stale)
            ->assertRedirect("/events/{$event->id}/edit")
            ->assertSessionHas('error', __('messages.optimistic_lock'))
            ->assertSessionHasInput('title', 'Мой новый заголовок');

        $this->assertSame('Субботник в Центральном парке', $event->fresh()->title);
    }

    public function test_limit_cannot_go_below_occupied_seats(): void
    {
        $event = $this->event('Субботник в Центральном парке'); // занято 12

        $this->actingAs($this->admin())->put("/events/{$event->id}", $this->editData($event, ['max_participants' => 11]))
            ->assertSessionHasErrors('max_participants');
        $this->assertSame(20, $event->fresh()->max_participants);
    }

    public function test_closed_event_dates_and_limit_are_locked(): void
    {
        $event = $this->event('Высадка деревьев в сквере Победы');

        $this->actingAs($this->admin())->put("/events/{$event->id}", $this->editData($event, ['max_participants' => 40]))
            ->assertSessionHasErrors('max_participants');

        $this->actingAs($this->admin())->put("/events/{$event->id}", $this->editData($event, ['title' => 'Высадка деревьев в сквере Победы — 2026']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Высадка деревьев в сквере Победы — 2026', $event->fresh()->title);
    }

    public function test_raising_limit_processes_waitlist(): void
    {
        $event = $this->event('Чистые улицы Старого города'); // лимит 10, занято 8, в очереди 5

        $this->actingAs($this->admin())->put("/events/{$event->id}", $this->editData($event, ['max_participants' => 13]))
            ->assertSessionHasNoErrors();

        $registration = EventRegistration::where('event_id', $event->id)->where('team_id', $this->user(1)->currentTeam()->id)->first();
        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertSame(5, $registration->members()->count());
        $this->assertTrue($this->user(2)->notifications()->where('data->kind', 'registration.waitlist_confirmed')->exists());
    }

    public function test_schedule_change_notifies_confirmed_members(): void
    {
        $event = $this->event('Очистка берега реки Есиль');

        $this->actingAs($this->admin())->put("/events/{$event->id}", $this->editData($event, ['address' => 'г. Астана, набережная, у моста Мангилик Ел']));

        $this->assertTrue($this->user(13)->notifications()->where('data->kind', 'event.changed')->exists());
        $this->assertFalse($this->user(1)->notifications()->where('data->kind', 'event.changed')->exists());
    }

    public function test_only_draft_can_be_deleted(): void
    {
        $open = $this->event('Субботник в Центральном парке');
        $draft = $this->event('Озеленение школьного двора');

        $this->actingAs($this->admin())->delete("/events/{$open->id}")->assertSessionHas('error', __('messages.event_delete_not_draft'));
        $this->actingAs($this->admin())->delete("/events/{$draft->id}")->assertRedirect('/events');

        $this->assertNotNull($open->fresh());
        $this->assertNull($draft->fresh());
    }
}
