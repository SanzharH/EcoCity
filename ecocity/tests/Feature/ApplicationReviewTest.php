<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ApplicationReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        $this->admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    private function pending(string $name): VolunteerApplication
    {
        return VolunteerApplication::where('full_name', $name)->where('status', 'pending')->firstOrFail();
    }

    public function test_admin_sees_pending_applications_oldest_first(): void
    {
        $names = VolunteerApplication::where('status', 'pending')->orderBy('created_at')->orderBy('id')->pluck('full_name')->all();

        $this->actingAs($this->admin)->get('/applications')
            ->assertOk()
            ->assertSeeInOrder($names)
            ->assertDontSee('Игорь Сидоренко'); // отклонённая — не в фильтре по умолчанию

        $this->actingAs($this->admin)->get('/applications?status=rejected')->assertSee('Игорь Сидоренко');
    }

    public function test_approval_creates_user_with_temporary_password_sent_by_mail_only(): void
    {
        $application = $this->pending('Ербол Касенов');

        $this->actingAs($this->admin)->post("/applications/{$application->id}/approve")
            ->assertRedirect("/applications/{$application->id}")
            ->assertSessionHas('status');

        $user = User::where('email', $application->email)->firstOrFail();
        $this->assertTrue($user->must_change_password);
        $this->assertSame('approved', $application->fresh()->status->value);
        $this->assertSame($user->id, $application->fresh()->user_id);

        Mail::assertQueued(VolunteerApprovedMail::class, function (VolunteerApprovedMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && strlen($mail->temporaryPassword) === config('ecocity.temporary_password_length')
                && Hash::check($mail->temporaryPassword, $user->password)
                && $mail instanceof ShouldBeEncrypted;
        });

        // Временный пароль нигде не сохранён в открытом виде
        $password = Mail::queued(VolunteerApprovedMail::class)->first()->temporaryPassword;
        $this->assertStringNotContainsString($password, AuditLog::all()->toJson());
        $this->assertStringNotContainsString($password, $application->fresh()->toJson());
    }

    public function test_team_application_creates_join_request_and_notifies_captain(): void
    {
        $application = $this->pending('Светлана Ким');
        $application->forceFill(['team_name' => '  ЛИСТОПАД  '])->save();
        $team = Team::where('name', 'Листопад')->firstOrFail();

        $this->actingAs($this->admin)->post("/applications/{$application->id}/approve")
            ->assertSessionHas('info');

        $user = User::where('email', $application->email)->firstOrFail();
        $this->assertTrue(TeamJoinRequest::where('team_id', $team->id)->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending)->exists());
        $this->assertSame(1, $team->captain->notifications()->where('data->kind', 'join_request.created')->count());
    }

    public function test_missing_team_shows_warning(): void
    {
        $application = $this->pending('Нурлан Абенов');

        $this->actingAs($this->admin)->post("/applications/{$application->id}/approve")
            ->assertSessionHas('warning', __('messages.application_team_not_found', ['team' => $application->team_name]));

        $this->assertSame(0, TeamJoinRequest::whereHas('user', fn ($q) => $q->where('email', $application->email))->count());
    }

    public function test_approval_is_refused_when_email_already_registered(): void
    {
        $application = $this->pending('Ербол Касенов');
        User::factory()->create(['email' => $application->email]);

        $this->actingAs($this->admin)->from("/applications/{$application->id}")
            ->post("/applications/{$application->id}/approve")
            ->assertSessionHas('error', __('messages.application_user_exists', ['id' => $application->id]));

        $this->assertSame('pending', $application->fresh()->status->value);
        Mail::assertNothingQueued();
    }

    public function test_reviewed_application_cannot_be_reviewed_again(): void
    {
        $application = $this->pending('Ербол Касенов');
        $this->actingAs($this->admin)->post("/applications/{$application->id}/approve");

        $this->actingAs(User::where('email', 'admin2@ecocity.wsk')->firstOrFail())
            ->post("/applications/{$application->id}/reject", ['reason' => 'Повторная обработка заявки'])
            ->assertSessionHas('error', __('messages.application_already_reviewed', ['id' => $application->id]));

        $this->assertSame('approved', $application->fresh()->status->value);
    }

    public function test_rejection_requires_reason_and_sends_mail(): void
    {
        $application = $this->pending('Ербол Касенов');

        $this->actingAs($this->admin)->post("/applications/{$application->id}/reject", ['reason' => 'Коротко'])
            ->assertSessionHasErrors('reason');
        $this->assertSame('pending', $application->fresh()->status->value);

        $this->actingAs($this->admin)->post("/applications/{$application->id}/reject", ['reason' => 'Не указан район проживания'])
            ->assertRedirect("/applications/{$application->id}");

        $this->assertSame('Не указан район проживания', $application->fresh()->reject_reason);
        Mail::assertQueued(VolunteerRejectedMail::class, fn ($mail) => $mail->hasTo($application->email) && $mail->reason === 'Не указан район проживания');
    }

    public function test_regular_user_gets_403(): void
    {
        $user = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $application = $this->pending('Ербол Касенов');

        $this->actingAs($user)->get('/applications')->assertForbidden();
        $this->actingAs($user)->get("/applications/{$application->id}")->assertForbidden();
        $this->actingAs($user)->post("/applications/{$application->id}/approve")->assertForbidden();
        $this->actingAs($user)->post("/applications/{$application->id}/reject", ['reason' => 'Попытка обойти интерфейс'])->assertForbidden();

        $this->assertSame('pending', $application->fresh()->status->value);
    }
}
