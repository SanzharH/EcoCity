<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\StatsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function volunteerData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Асель Нурланова',
            'email' => 'Asel@Example.kz ',
            'phone' => '8 (705) 111-22-33',
            'participation_format' => 'individual',
            'team_name' => 'Не должна сохраниться',
            'direction_id' => DB::table('directions')->value('id'),
            'preferred_times' => ['weekday_evening', 'weekend'],
            'comment' => "Строка 1\nСтрока 2",
            'consent' => '1',
        ], $overrides);
    }

    public function test_home_shows_three_nearest_open_events_first(): void
    {
        $expected = Event::query()
            ->where('status', EventStatus::RegistrationOpen)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->limit(3)
            ->pluck('title');

        $response = $this->get('/')->assertOk();

        $this->assertCount(3, $expected);
        $response->assertSeeInOrder($expected->all());
        $this->assertSame(3, substr_count($response->getContent(), 'class="card"'));
        $response->assertSee('Стать волонтёром');
    }

    public function test_home_falls_back_to_closed_events_and_placeholder(): void
    {
        Event::query()->where('status', EventStatus::RegistrationOpen)->update(['status' => EventStatus::Cancelled, 'cancel_reason' => 'Тест']);

        // Остаётся только «Регистрация закрыта» с датой в будущем (если есть)
        $closed = Event::query()->where('status', EventStatus::RegistrationClosed)->where('starts_at', '>', now())->count();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(min(3, $closed), substr_count($html, 'class="card"'));

        Event::query()->where('status', EventStatus::RegistrationClosed)->update(['status' => EventStatus::Cancelled, 'cancel_reason' => 'Тест']);
        app(StatsService::class)->flush();
        $this->get('/')->assertSee('Ближайших мероприятий пока нет');
    }

    public function test_hero_action_depends_on_user(): void
    {
        $this->actingAs(User::where('email', 'user29@ecocity.wsk')->firstOrFail())
            ->get('/')->assertSee('Найти команду');

        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->firstOrFail())
            ->get('/')->assertSee('Ближайшее мероприятие:');
    }

    public function test_stats_are_computed_from_database_and_cached(): void
    {
        $stats = app(StatsService::class)->get();

        $this->assertSame(User::where('role', 'user')->where('is_blocked', false)->count(), $stats['volunteers']);
        $this->assertSame(Event::where('status', EventStatus::Completed)->count(), $stats['completed_events']);

        User::factory()->create();
        $this->assertSame($stats, app(StatsService::class)->get(), 'значение берётся из кэша');

        app(StatsService::class)->flush();
        $this->assertSame($stats['volunteers'] + 1, app(StatsService::class)->get()['volunteers']);
    }

    public function test_about_lists_directions_with_published_event_counts(): void
    {
        $direction = DB::table('directions')->orderBy('sort_order')->first();
        $published = Event::where('direction_id', $direction->id)->where('status', '!=', 'draft')->count();

        $this->get('/about')
            ->assertOk()
            ->assertSee($direction->name)
            ->assertSee('/events?direction='.$direction->id, false)
            ->assertSee($published.' мероприят', false);
    }

    public function test_volunteer_application_is_saved_normalized(): void
    {
        $this->post('/volunteer', $this->volunteerData())->assertRedirect('/volunteer/thanks');

        $application = VolunteerApplication::latest('id')->firstOrFail();
        $this->assertSame('asel@example.kz', $application->email);
        $this->assertSame('+77051112233', $application->phone);
        $this->assertNull($application->team_name, 'при индивидуальном формате название команды не сохраняется');
        $this->assertFalse($application->prefers_weekday_morning);
        $this->assertTrue($application->prefers_weekend);
        $this->assertSame('pending', $application->status->value);

        $this->get('/volunteer/thanks')->assertSee('Заявка №'.$application->id);
    }

    public function test_volunteer_form_keeps_old_input_on_error(): void
    {
        $this->from('/volunteer')
            ->post('/volunteer', $this->volunteerData(['participation_format' => 'team', 'team_name' => '', 'preferred_times' => []]))
            ->assertRedirect('/volunteer')
            ->assertSessionHasErrors(['team_name', 'preferred_times']);

        $this->get('/volunteer')
            ->assertSee('value="Асель Нурланова"', false)
            ->assertSee('value="team" required checked', false);
    }

    public function test_volunteer_rejects_existing_user_and_pending_application(): void
    {
        $this->post('/volunteer', $this->volunteerData(['email' => 'USER01@ecocity.wsk']))
            ->assertSessionHasErrors(['email' => __('messages.volunteer_user_exists')]);

        $pending = VolunteerApplication::where('status', 'pending')->firstOrFail();
        $this->post('/volunteer', $this->volunteerData(['email' => $pending->email]))
            ->assertSessionHasErrors(['email' => __('messages.volunteer_pending_exists')]);
    }

    public function test_honeypot_pretends_success_without_saving(): void
    {
        $before = VolunteerApplication::count();

        $this->post('/volunteer', $this->volunteerData(['website' => 'http://spam.example']))
            ->assertRedirect('/volunteer/thanks');

        $this->assertSame($before, VolunteerApplication::count());
    }

    public function test_volunteer_form_is_rate_limited_per_ip(): void
    {
        Config::set('ecocity.volunteer_form_rate_limit', 2);

        $this->post('/volunteer', $this->volunteerData(['email' => 'a1@example.kz']))->assertRedirect('/volunteer/thanks');
        $this->post('/volunteer', $this->volunteerData(['email' => 'a2@example.kz']))->assertRedirect('/volunteer/thanks');
        $this->post('/volunteer', $this->volunteerData(['email' => 'a3@example.kz']))->assertStatus(429);
    }

    public function test_authenticated_user_sees_message_instead_of_form(): void
    {
        $this->actingAs(User::where('email', 'user01@ecocity.wsk')->firstOrFail())
            ->get('/volunteer')
            ->assertOk()
            ->assertSee('Вы уже участник сообщества')
            ->assertDontSee('name="full_name"', false);
    }

    public function test_sitemap_contains_published_events_only(): void
    {
        $draft = Event::where('status', EventStatus::Draft)->firstOrFail();
        $published = Event::where('status', '!=', EventStatus::Draft)->get();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $response->getContent();

        $this->assertStringStartsWith('<?xml', $xml);
        foreach ($published as $event) {
            $this->assertStringContainsString('<loc>'.url('/events/'.$event->id).'</loc>', $xml);
        }
        $this->assertStringNotContainsString('<loc>'.url('/events/'.$draft->id).'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/about').'</loc>', $xml);
    }

    public function test_robots_disallows_private_sections(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /profile')
            ->assertSee('Disallow: /users')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));
    }

    public function test_public_pages_have_open_graph_and_canonical(): void
    {
        foreach (['/', '/about', '/volunteer'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('<link rel="canonical" href="'.url($path === '/' ? '' : $path).'">', false)
                ->assertSee('property="og:image"', false);
        }
    }
}
