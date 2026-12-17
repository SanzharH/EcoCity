<?php

namespace App\Services;

use App\Models\VolunteerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Приём предварительных заявок волонтёров с публичной формы.
 */
class VolunteerApplicationService
{
    /** Ключ сессии с номером последней отправленной заявки (для страницы «Спасибо»). */
    public const SESSION_KEY = 'volunteer_application_id';

    private const DECAY_SECONDS = 3600;

    public function __construct(private readonly AuditLogger $audit) {}

    public function tooManySubmissions(?string $ip): bool
    {
        return RateLimiter::tooManyAttempts($this->key($ip), (int) config('ecocity.volunteer_form_rate_limit'));
    }

    public function submit(array $data, Request $request): VolunteerApplication
    {
        $application = new VolunteerApplication($data);
        $application->ip_address = $request->ip();
        $application->save();

        // В лимит засчитываются только принятые заявки
        RateLimiter::hit($this->key($request->ip()), self::DECAY_SECONDS);

        $this->audit->log('volunteer_application.submitted', $application, new: [
            'email' => $application->email,
            'participation_format' => $application->participation_format,
        ]);

        $request->session()->put(self::SESSION_KEY, $application->id);

        return $application;
    }

    /** Ответ боту, заполнившему поле-ловушку: выглядит как успех, но ничего не сохранено. */
    public function fakeAccepted(Request $request): RedirectResponse
    {
        $nextId = (int) VolunteerApplication::max('id') + random_int(1, 3);
        $request->session()->put(self::SESSION_KEY, $nextId);

        return redirect()->route('volunteer.thanks');
    }

    private function key(?string $ip): string
    {
        return 'volunteer-form|'.$ip;
    }
}
