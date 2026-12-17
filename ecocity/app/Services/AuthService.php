<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Регистрация, вход, выход и смена пароля — вручную через фасады Auth, Hash, RateLimiter.
 */
class AuthService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Создаёт пользователя и сразу выполняет вход. */
    public function register(array $data, Request $request): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $this->audit->log('auth.register', $user, new: ['email' => $user->email]);

        return $user;
    }

    /**
     * Вход по email и паролю. После login_max_attempts неудачных попыток для пары
     * «email + IP» вход блокируется на login_lockout_seconds секунд.
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password, bool $remember, Request $request): User
    {
        $key = $this->throttleKey($email, $request);
        $maxAttempts = (int) config('ecocity.login_max_attempts');

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                'email' => __('messages.login_throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $user = User::where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, (int) config('ecocity.login_lockout_seconds'));
            $this->audit->log('auth.login_failed', $user ?? ['User', null], new: ['email' => $email], actor: $user ?? false);

            throw ValidationException::withMessages(['email' => __('messages.login_failed')]);
        }

        if ($user->is_blocked) {
            $this->audit->log('auth.login_blocked', $user, actor: $user);

            throw ValidationException::withMessages(['email' => __('messages.user_blocked')]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $this->audit->log('auth.login', $user, actor: $user);

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user !== null) {
            $this->audit->log('auth.logout', $user, actor: $user);
        }
    }

    /**
     * Смена пароля: снимает флаг временного пароля и завершает все другие сессии
     * пользователя (сессии в БД и cookie «Запомнить меня» на других устройствах).
     */
    public function changePassword(User $user, string $newPassword, Request $request): void
    {
        DB::transaction(function () use ($user, $newPassword, $request) {
            $user->password = $newPassword;
            $user->must_change_password = false;
            // Новый remember_token делает недействительными cookie «Запомнить меня» на других устройствах
            $user->setRememberToken(Str::random(60));
            $user->save();

            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();

            $this->audit->log('auth.password_changed', $user);
        });

        // Текущая сессия остаётся активной: обновляем хеш пароля в ней
        Auth::login($user, $request->hasCookie(Auth::guard('web')->getRecallerName()));
        $request->session()->regenerate();
    }

    private function throttleKey(string $email, Request $request): string
    {
        return 'login|'.Str::transliterate(mb_strtolower($email)).'|'.$request->ip();
    }
}
