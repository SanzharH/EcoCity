<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Teams\TeamFilterRequest;
use App\Http\Requests\Teams\TeamRequest;
use App\Models\Team;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(TeamFilterRequest $request): View
    {
        Gate::authorize('viewAny', Team::class);

        $filters = $request->filters();
        $max = (int) config('ecocity.max_team_size');

        $teams = Team::query()
            ->with('captain')
            ->withCount([
                'activeMemberships as members_count',
                'registrations as confirmed_events_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed),
            ])
            ->unless($filters['disbanded'], fn ($q) => $q->whereNull('disbanded_at'))
            ->when($filters['q'], fn ($q, $search) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['free'], fn ($q) => $q->has('activeMemberships', '<', $max))
            ->orderBy($filters['sort'] === 'members' ? 'members_count' : 'name', $filters['dir'])
            ->orderBy('id')
            ->paginate(config('ecocity.per_page.teams'))
            ->withQueryString();

        return view('teams.index', [
            'teams' => $teams,
            'filters' => $filters,
            'maxTeamSize' => $max,
            'myTeam' => $request->user()->currentTeam(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Team::class);

        if ($team = $request->user()->currentTeam()) {
            return redirect()->route('teams.show', $team)
                ->with('error', __('messages.already_in_team', ['team' => $team->name]));
        }

        return view('teams.form', ['team' => null]);
    }

    public function store(TeamRequest $request, TeamMembershipService $teams): RedirectResponse
    {
        $team = $teams->createTeam($request->user(), $request->validated());

        return redirect()->route('teams.show', $team)->with('status', __('messages.team_created', ['team' => $team->name]));
    }

    public function show(Request $request, Team $team): View
    {
        Gate::authorize('view', $team);

        $user = $request->user();
        $isCaptain = $user->isCaptainOf($team);
        $isAdmin = $user->isAdmin();

        $team->load(['captain', 'activeMemberships' => fn ($q) => $q->with('user')->orderBy('joined_at')]);

        $registrations = $team->registrations()
            ->with('event')
            ->unless($isAdmin, fn ($q) => $q->whereIn('status', RegistrationStatus::active()))
            ->with($isAdmin ? ['members.user'] : [])
            ->latest('id')
            ->get();

        return view('teams.show', [
            'team' => $team,
            'user' => $user,
            'isCaptain' => $isCaptain,
            'isAdmin' => $isAdmin,
            'isMember' => $team->activeMemberships->contains('user_id', $user->id),
            'myTeam' => $user->currentTeam(),
            'myRequest' => $team->joinRequests()->where('user_id', $user->id)->latest('id')->first(),
            'registrations' => $registrations,
            'pendingRequests' => $isCaptain
                ? $team->joinRequests()->where('status', JoinRequestStatus::Pending)->with('user')->oldest()->get()
                : collect(),
            'invites' => $isCaptain ? $team->invites()->latest()->get() : collect(),
            'history' => $isAdmin
                ? $team->memberships()->with('user')->orderBy('joined_at')->get()
                : collect(),
            'maxTeamSize' => (int) config('ecocity.max_team_size'),
        ]);
    }

    public function edit(Team $team): View
    {
        Gate::authorize('update', $team);

        return view('teams.form', ['team' => $team]);
    }

    public function update(TeamRequest $request, Team $team, TeamMembershipService $teams): RedirectResponse
    {
        $teams->updateTeam($team, $request->validated());

        return redirect()->route('teams.show', $team)->with('status', __('messages.team_updated'));
    }
}
