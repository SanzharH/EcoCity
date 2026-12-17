<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пользователь, созданный из заявки волонтёра, обязан сменить временный пароль:
 * до смены пароля любые страницы, кроме смены пароля и выхода, перенаправляют на /profile/password.
 */
class EnsurePasswordChanged
{
    private const ALLOWED_ROUTES = ['profile.password.edit', 'profile.password.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->must_change_password && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            return redirect()->route('profile.password.edit')
                ->with('warning', __('auth.must_change_password'));
        }

        return $next($request);
    }
}
