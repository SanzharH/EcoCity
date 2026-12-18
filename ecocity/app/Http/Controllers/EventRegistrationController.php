<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Http\Requests\Events\AttendanceRequest;
use App\Http\Requests\Events\RemoveRegistrationRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Регистрации команд на мероприятия: регистрация и лист ожидания (капитан),
 * отмена (капитан), исключение и отметка присутствия (администратор).
 */
class EventRegistrationController extends Controller
{
    public function store(Request $request, Event $event, EventRegistrationService $registrations): RedirectResponse
    {
        Gate::authorize('register', $event);

        $registration = $registrations->register($event, $request->user());

        return redirect()->route('events.show', $event)->with('status', __('messages.registration_confirmed', [
            'team' => $registration->team->name,
            'event' => $event->title,
        ]));
    }

    public function waitlist(Request $request, Event $event, EventRegistrationService $registrations): RedirectResponse
    {
        Gate::authorize('register', $event);

        $registration = $registrations->joinWaitlist($event, $request->user());

        $message = $registration->status === RegistrationStatus::Confirmed
            ? __('messages.registration_confirmed', ['team' => $registration->team->name, 'event' => $event->title])
            : __('messages.registration_waitlisted', [
                'team' => $registration->team->name,
                'position' => $registrations->waitlistPosition($registration),
            ]);

        return redirect()->route('events.show', $event)->with('status', $message);
    }

    public function cancel(Request $request, EventRegistration $registration, EventRegistrationService $registrations): RedirectResponse
    {
        Gate::authorize('cancel', $registration);

        $wasWaitlisted = $registration->status === RegistrationStatus::Waitlisted;
        $registrations->cancel($registration, $request->user());

        $key = $wasWaitlisted ? 'messages.registration_left_waitlist' : 'messages.registration_cancelled';

        return redirect()->route('events.show', $registration->event_id)->with('status', __($key, ['team' => $registration->team->name]));
    }

    public function remove(RemoveRegistrationRequest $request, EventRegistration $registration, EventRegistrationService $registrations): RedirectResponse
    {
        $registrations->remove($registration, $request->user(), $request->validated('reason'));

        return redirect()->route('events.show', $registration->event_id)->with('status', __('messages.registration_removed', ['team' => $registration->team->name]));
    }

    public function attendance(AttendanceRequest $request, Event $event, EventRegistrationService $registrations): RedirectResponse
    {
        $registrations->saveAttendance($event, $request->attendedIds());

        return redirect()->route('events.show', $event)->with('status', __('messages.attendance_saved'));
    }
}
