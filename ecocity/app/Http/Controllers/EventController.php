<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Events\EventFilterRequest;
use App\Http\Requests\Events\EventRequest;
use App\Http\Requests\Events\EventStatusRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Services\EventCatalogService;
use App\Services\EventRegistrationService;
use App\Services\EventService;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(EventFilterRequest $request, EventCatalogService $catalog): View
    {
        Gate::authorize('viewAny', Event::class);

        $filters = $request->filters();
        $user = $request->user();

        return view('events.index', [
            'events' => $catalog->paginate($filters, $user),
            'filters' => $filters,
            'directions' => Direction::query()->orderBy('sort_order')->orderBy('name')->get(),
            'statuses' => $user?->isAdmin() ? EventStatus::cases() : array_values(array_filter(EventStatus::cases(), fn ($s) => $s->isPublic())),
            'captainTeam' => $catalog->captainTeam($user),
        ]);
    }

    public function show(Request $request, Event $event, EventCatalogService $catalog, EventStatusService $statuses, EventRegistrationService $registrations): View
    {
        // Черновик для всех, кроме администратора, «не существует»
        abort_unless(Gate::allows('view', $event), 404);

        $user = $request->user();
        $isAdmin = $user?->isAdmin() === true;

        $event->load('direction')->loadSum(
            ['registrations as occupied_seats' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed)],
            'team_size',
        );

        $confirmed = $event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->with('team')
            ->orderBy('confirmed_at')
            ->get();

        $waitlist = $event->waitlistedRegistrations()->get(['id', 'team_id']);

        // Регистрация команды текущего пользователя (капитана или участника)
        $team = $user?->currentTeam();
        $teamRegistration = $team
            ? $event->registrations()->where('team_id', $team->id)->latest('id')->with('members')->first()
            : null;

        return view('events.show', [
            'event' => $event,
            'user' => $user,
            'isAdmin' => $isAdmin,
            'confirmed' => $confirmed,
            'waitlistLength' => $waitlist->count(),
            'team' => $team,
            'isCaptain' => $catalog->captainTeam($user) !== null,
            'teamSize' => $team?->activeMemberships()->count() ?? 0,
            'attendanceEditable' => $isAdmin && $registrations->attendanceEditable($event),
            'teamRegistration' => $teamRegistration,
            'waitlistPosition' => $teamRegistration?->status === RegistrationStatus::Waitlisted
                ? $waitlist->search(fn ($r) => $r->id === $teamRegistration->id) + 1
                : null,
            'transitions' => $isAdmin ? $statuses->availableTransitions($event) : [],
            'allRegistrations' => $isAdmin
                ? $event->registrations()->with(['team', 'members.user'])->orderBy('created_at')->get()
                : collect(),
            'history' => $isAdmin
                ? $event->statusChanges()->with('changer')->orderByDesc('created_at')->orderByDesc('id')->get()
                : collect(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.form', ['event' => null, 'directions' => $this->directions()]);
    }

    public function store(EventRequest $request, EventService $events): RedirectResponse
    {
        $event = $events->create($request->eventData(), $request->file('image'), $request->user());

        return redirect()->route('events.show', $event)->with('status', __('messages.event_created', ['event' => $event->title]));
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.form', ['event' => $event, 'directions' => $this->directions()]);
    }

    public function update(EventRequest $request, Event $event, EventService $events): RedirectResponse
    {
        $events->update(
            $event,
            $request->eventData(),
            (int) $request->validated('version'),
            $request->file('image'),
            $request->boolean('remove_image'),
        );

        return redirect()->route('events.show', $event)->with('status', __('messages.event_updated'));
    }

    public function destroy(Event $event, EventService $events): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $events->delete($event);

        return redirect()->route('events.index')->with('status', __('messages.event_deleted', ['event' => $event->title]));
    }

    public function status(EventStatusRequest $request, Event $event, EventStatusService $statuses): RedirectResponse
    {
        $to = EventStatus::from($request->validated('status'));
        $statuses->transition($event, $to, $request->user(), $request->validated('comment'));

        return redirect()->route('events.show', $event)->with('status', __('messages.event_status_changed', ['status' => $to->label()]));
    }

    private function directions()
    {
        return Direction::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id');
    }
}
