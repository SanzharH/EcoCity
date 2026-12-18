<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Services\RegistrationRules;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeamsTest extends TestCase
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

    private function team(string $name): Team
    {
        return Team::where('name', $name)->whereNull('disbanded_at')->firstOrFail();
    }

    private function event(string $title): Event
    {
        return Event::where('title', $title)->firstOrFail();
    }

    private function pendingRequest(int $user, string $team): TeamJoinRequest
    {
        return TeamJoinRequest::where('user_id', $this->user($user)->id)
            ->where('team_id', $this->team($team)->id)
            ->where('status', JoinRequestStatus::Pending)
            ->firstOrFail();
    }

    /** Сценарий 5: капитан user01 одобряет заявку user28. */
    public function test_scenario_5_approval_updates_registrations_and_annuls_other_requests(): void
    {
        $green = $this->team('Зелёный патруль');
        $request = $this->pendingRequest(28, 'Зелёный патруль');
        $otherRequest = $this->pendingRequest(28, 'Эко-десант');
        $event1 = $this->event('Субботник в Центральном парке');
        $event3 = $this->event('Чистые улицы Старого города');

        $this->actingAs($this->user(1))
            ->post("/join-requests/{$request->id}/approve")
            ->assertRedirect("/teams/{$green->id}")
            ->assertSessionHas('status');

        $this->assertSame(6, $green->activeMemberships()->count());
        $this->assertSame(13, app(RegistrationRules::class)->occupiedSeats($event1));

        $waitlisted = EventRegistration::where('event_id', $event3->id)->where('team_id', $green->id)->firstOrFail();
        $this->assertSame(RegistrationStatus::Waitlisted, $waitlisted->status);
        $this->assertSame(6, $waitlisted->team_size);

        $this->assertSame(JoinRequestStatus::Annulled, $otherRequest->fresh()->status);

        // Снимок состава подтверждённой регистрации №1 пополнился новым участником
        $registration1 = EventRegistration::where('event_id', $event1->id)->where('team_id', $green->id)->firstOrFail();
        $this->assertTrue($registration1->members()->where('user_id', $this->user(28)->id)->exists());
    }

    /** Сценарий 6: «Листопад» зарегистрирован на №4 с закрытой регистрацией — ничего не меняется. */
    public function test_scenario_6_approval_blocked_by_closed_registration(): void
    {
        $leaf = $this->team('Листопад');
        $request = $this->pendingRequest(27, 'Листопад');

        $this->actingAs($this->user(21))
            ->from("/teams/{$leaf->id}")
            ->post("/join-requests/{$request->id}/approve")
            ->assertRedirect("/teams/{$leaf->id}")
            ->assertSessionHas('error', __('messages.roster_registration_closed', ['event' => 'Высадка деревьев в сквере Победы']));

        $this->assertSame(3, $leaf->activeMemberships()->count());
        $this->assertSame(JoinRequestStatus::Pending, $request->fresh()->status);
    }

    /** Сценарий 7: user22 не может покинуть «Листопад» по той же причине. */
    public function test_scenario_7_leave_blocked_by_closed_registration(): void
    {
        $this->actingAs($this->user(22))
            ->from('/teams')
            ->post('/teams/leave')
            ->assertSessionHas('error', __('messages.roster_registration_closed', ['event' => 'Высадка деревьев в сквере Победы']));

        $this->assertSame('Листопад', $this->user(22)->currentTeam()?->name);
    }

    /** Сценарий 15: гость открывает приглашение, регистрируется, возвращается и вступает. */
    public function test_scenario_15_guest_registers_via_invite_and_joins(): void
    {
        $url = '/invite/'.TeamSeeder::ACTIVE_INVITE_TOKEN;

        $this->get($url)->assertOk()->assertSee('Чистый берег')->assertSee('Зарегистрироваться');

        $this->post('/register', [
            'name' => 'Марат Жумабаев',
            'email' => 'marat@example.kz',
            'phone' => '+7 (777) 000-11-22',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(url($url));

        $this->get($url)->assertSee('Вступить в команду');
        $this->post($url)->assertRedirect('/teams/'.$this->team('Чистый берег')->id);

        $this->assertSame('Чистый берег', User::where('email', 'marat@example.kz')->first()->currentTeam()->name);
        $this->assertSame(1, TeamInvite::where('token_hash', TeamInvite::hashToken(TeamSeeder::ACTIVE_INVITE_TOKEN))->value('uses'));
    }

    /** Сценарий 16: просроченное приглашение — 404 с сообщением из Приложения Б. */
    public function test_scenario_16_expired_invite_returns_404(): void
    {
        $this->get('/invite/'.TeamSeeder::EXPIRED_INVITE_TOKEN)
            ->assertNotFound()
            ->assertSee(__('messages.invite_invalid'));

        $this->get('/invite/'.str_repeat('x', 48))->assertNotFound()->assertSee(__('messages.invite_invalid'));
    }

    public function test_invite_usage_limit_is_not_exceeded(): void
    {
        $invite = TeamInvite::where('token_hash', TeamInvite::hashToken(TeamSeeder::ACTIVE_INVITE_TOKEN))->firstOrFail();
        $invite->forceFill(['max_uses' => 1])->save();

        $this->actingAs($this->user(29))->post('/invite/'.TeamSeeder::ACTIVE_INVITE_TOKEN)->assertRedirect();
        $this->actingAs($this->user(28))->post('/invite/'.TeamSeeder::ACTIVE_INVITE_TOKEN)->assertNotFound();

        $this->assertSame(1, $invite->fresh()->uses);
        $this->assertNull($this->user(28)->currentTeam());
    }

    public function test_invite_token_is_stored_only_as_hash_and_shown_once(): void
    {
        $shore = $this->team('Чистый берег');
        $response = $this->actingAs($this->user(6))->post("/teams/{$shore->id}/invites");

        $url = session('invite_url');
        $token = basename($url);
        $this->assertGreaterThanOrEqual(40, strlen($token));
        $this->assertTrue(TeamInvite::where('token_hash', hash('sha256', $token))->exists());
        $this->assertFalse(DB::table('team_invites')->where('token_hash', $token)->exists());

        // Ссылка показывается на первой странице после создания и больше нигде
        $response->assertRedirect();
        $this->actingAs($this->user(6))->get("/teams/{$shore->id}")->assertSee($token);
        $this->actingAs($this->user(6))->get("/teams/{$shore->id}")->assertDontSee($token);
    }

    public function test_team_name_is_unique_ignoring_case_and_spaces(): void
    {
        $this->actingAs($this->user(29))
            ->post('/teams', ['name' => '  ЗЕЛЁНЫЙ   патруль ', 'description' => ''])
            ->assertSessionHasErrors('name');

        // Название расформированной команды можно использовать снова
        $this->actingAs($this->user(29))
            ->post('/teams', ['name' => 'старая  гвардия', 'description' => 'Возрождаем традиции'])
            ->assertRedirect();

        $team = $this->user(29)->currentTeam();
        $this->assertSame('старая гвардия', $team->name);
        $this->assertSame($this->user(29)->id, $team->captain_id);
    }

    public function test_user_in_team_cannot_create_or_join_another(): void
    {
        $this->actingAs($this->user(2))
            ->post('/teams', ['name' => 'Новая команда'])
            ->assertSessionHas('error', __('messages.already_in_team', ['team' => 'Зелёный патруль']));

        $this->actingAs($this->user(2))
            ->post('/teams/'.$this->team('Чистый берег')->id.'/requests')
            ->assertSessionHas('error', __('messages.already_in_team', ['team' => 'Зелёный патруль']));
    }

    public function test_reapply_cooldown_after_rejection(): void
    {
        $shore = $this->team('Чистый берег');

        $response = $this->actingAs($this->user(29))->post("/teams/{$shore->id}/requests");
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Повторно подать заявку в команду «Чистый берег» можно после', session('error'));

        $this->travel(25)->hours();
        $this->actingAs($this->user(29))->post("/teams/{$shore->id}/requests")->assertSessionHas('status');
    }

    public function test_captain_cannot_leave_while_team_has_members(): void
    {
        $this->actingAs($this->user(1))->post('/teams/leave')
            ->assertSessionHas('error', __('messages.captain_cannot_leave'));
    }

    public function test_single_captain_leaving_disbands_team(): void
    {
        $solo = $this->team('Одиночка');

        $this->actingAs($this->user(26))->post('/teams/leave')->assertRedirect('/teams');

        $this->assertNotNull($solo->fresh()->disbanded_at);
        $this->assertNull($this->user(26)->currentTeam());
    }

    public function test_captaincy_transfer_requires_password(): void
    {
        $green = $this->team('Зелёный патруль');

        $this->actingAs($this->user(1))->post("/teams/{$green->id}/captain", ['user_id' => $this->user(2)->id, 'password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->actingAs($this->user(1))->post("/teams/{$green->id}/captain", ['user_id' => $this->user(2)->id, 'password' => 'userpass1'])
            ->assertRedirect("/teams/{$green->id}");

        $this->assertSame($this->user(2)->id, $green->fresh()->captain_id);
    }

    public function test_only_captain_can_manage_team(): void
    {
        $green = $this->team('Зелёный патруль');
        $request = $this->pendingRequest(28, 'Зелёный патруль');

        $this->actingAs($this->user(2))->post("/join-requests/{$request->id}/approve")->assertForbidden();
        $this->actingAs($this->user(6))->delete("/teams/{$green->id}/members/{$this->user(3)->id}")->assertForbidden();
        $this->actingAs($this->user(2))->get("/teams/{$green->id}/edit")->assertForbidden();
        $this->actingAs($this->user(13))->post("/join-requests/{$request->id}/withdraw")->assertForbidden();
    }

    public function test_removing_member_below_minimum_is_blocked_by_confirmed_registration(): void
    {
        config(['ecocity.min_team_size' => 5]);
        $green = $this->team('Зелёный патруль');

        $this->actingAs($this->user(1))
            ->delete("/teams/{$green->id}/members/{$this->user(5)->id}")
            ->assertSessionHas('error', __('messages.team_too_small', ['min' => 5]));

        $this->assertSame(5, $green->activeMemberships()->count());
    }

    public function test_admin_sees_membership_history_and_can_include_disbanded_teams(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        $this->actingAs($admin)->get('/teams')->assertDontSee('Старая гвардия');
        $this->actingAs($admin)->get('/teams?disbanded=1')->assertSee('Старая гвардия');
        $this->actingAs($this->user(1))->get('/teams?disbanded=1')->assertDontSee('Старая гвардия');

        $this->actingAs($admin)->get('/teams/'.$this->team('Зелёный патруль')->id)->assertSee('История членства');
    }

    public function test_blocking_captain_with_members_is_refused(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        $this->actingAs($admin)->from('/users')->post("/users/{$this->user(13)->id}/block", ['reason' => 'Нарушение правил'])
            ->assertSessionHas('error', __('messages.block_captain', ['team' => 'Эко-десант']));
        $this->assertFalse($this->user(13)->is_blocked);
    }

    public function test_blocking_member_removes_from_team_and_logs_out(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $member = $this->user(15);

        $this->actingAs($admin)->from('/users')->post("/users/{$member->id}/block", ['reason' => 'Нарушение правил'])
            ->assertSessionHas('status');

        $member->refresh();
        $this->assertTrue($member->is_blocked);
        $this->assertSame('Нарушение правил', $member->blocked_reason);
        $this->assertNull($member->currentTeam());
        $this->assertSame('blocked', $member->memberships()->latest('id')->first()->leave_reason->value);

        $this->actingAs($admin)->post("/users/{$admin->id}/block", ['reason' => 'Себя нельзя'])->assertForbidden();
    }
}
