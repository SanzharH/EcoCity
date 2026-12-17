<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Айгерим Садыкова',
            'email' => 'aigerim@example.kz',
            'phone' => '+7 (701) 123-45-67',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }

    /** Тест 1: регистрация с существующим email в другом регистре отклоняется. */
    public function test_registration_with_existing_email_in_other_case_is_rejected(): void
    {
        User::factory()->create(['email' => 'aigerim@example.kz']);

        $response = $this->from('/register')->post('/register', $this->registrationData([
            'email' => '  AIGERIM@Example.KZ ',
            'phone' => '87019998877',
        ]));

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email' => __('messages.email_taken')]);
        $this->assertSame(1, User::count());
        $this->assertGuest();
    }

    /** Тест 2: телефон в разных форматах сохраняется в нормализованном виде. */
    #[DataProvider('phoneFormats')]
    public function test_phone_in_any_format_is_stored_normalized(string $input): void
    {
        $this->post('/register', $this->registrationData(['phone' => $input]))
            ->assertRedirect('/teams');

        $this->assertDatabaseHas('users', ['email' => 'aigerim@example.kz', 'phone' => '+77011234567']);
        $this->assertAuthenticated();
    }

    public static function phoneFormats(): array
    {
        return [
            'с пробелами и скобками' => ['+7 (701) 123-45-67'],
            'через восьмёрку' => ['87011234567'],
            'с семёркой и пробелами' => ['7 701 123 45 67'],
            'компактный' => ['+77011234567'],
        ];
    }

    public function test_duplicate_phone_in_other_format_is_rejected(): void
    {
        User::factory()->create(['phone' => '+77011234567']);

        $this->post('/register', $this->registrationData(['phone' => '8 701 123 45 67']))
            ->assertSessionHasErrors('phone');
    }

    public function test_password_requires_letter_and_digit(): void
    {
        $this->post('/register', $this->registrationData(['password' => 'onlyletters', 'password_confirmation' => 'onlyletters']))
            ->assertSessionHasErrors('password');
    }

    public function test_registration_returns_to_intended_url(): void
    {
        $this->get('/profile')->assertRedirect('/login');

        $this->post('/register', $this->registrationData())->assertRedirect('/profile');
    }

    public function test_blocked_user_cannot_log_in(): void
    {
        User::factory()->blocked()->create(['email' => 'blocked@example.kz', 'password' => 'userpass1']);

        $this->post('/login', ['email' => 'blocked@example.kz', 'password' => 'userpass1'])
            ->assertSessionHasErrors(['email' => __('messages.user_blocked')]);

        $this->assertGuest();
    }

    public function test_user_blocked_during_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk();

        $user->is_blocked = true;
        $user->save();

        $this->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_max_attempts(): void
    {
        Config::set('ecocity.login_max_attempts', 2);
        User::factory()->create(['email' => 'user@example.kz', 'password' => 'userpass1']);

        $this->post('/login', ['email' => 'user@example.kz', 'password' => 'wrong1'])
            ->assertSessionHasErrors(['email' => __('messages.login_failed')]);
        $this->post('/login', ['email' => 'user@example.kz', 'password' => 'wrong2']);

        $response = $this->post('/login', ['email' => 'user@example.kz', 'password' => 'userpass1']);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Слишком много попыток входа', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_logout_only_by_post(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/logout')->assertStatus(405);
        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_user_with_temporary_password_is_forced_to_change_it(): void
    {
        $user = User::factory()->create(['password' => 'temp12345']);
        $user->must_change_password = true;
        $user->save();

        $this->actingAs($user)->get('/profile')->assertRedirect('/profile/password');
        $this->actingAs($user)->get('/profile/password')->assertOk();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'temp12345',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/profile');

        $this->assertFalse($user->fresh()->must_change_password);
        $this->actingAs($user->fresh())->get('/profile')->assertOk();
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }
}
