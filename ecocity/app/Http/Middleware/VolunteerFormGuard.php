<?php

namespace App\Http\Middleware;

use App\Services\VolunteerApplicationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Защита формы заявки волонтёра до валидации:
 *  - заполненное поле-ловушка (honeypot) — делаем вид, что заявка принята, ничего не сохраняя;
 *  - превышен лимит volunteer_form_rate_limit заявок в час с одного IP — 429.
 */
class VolunteerFormGuard
{
    public const HONEYPOT = 'website';

    public function __construct(private readonly VolunteerApplicationService $applications) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (filled($request->input(self::HONEYPOT))) {
            return $this->applications->fakeAccepted($request);
        }

        if ($this->applications->tooManySubmissions($request->ip())) {
            abort(429);
        }

        return $next($request);
    }
}
