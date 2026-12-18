<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teams\JoinRequestRequest;
use App\Http\Requests\Teams\ReviewJoinRequestRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Заявки на вступление в команду.
 */
class JoinRequestController extends Controller
{
    public function store(JoinRequestRequest $request, Team $team, TeamMembershipService $teams): RedirectResponse
    {
        $teams->submitRequest($request->user(), $team, $request->validated('message'));

        return redirect()->route('teams.show', $team)->with('status', __('messages.request_submitted', ['team' => $team->name]));
    }

    public function withdraw(TeamJoinRequest $joinRequest, TeamMembershipService $teams): RedirectResponse
    {
        Gate::authorize('withdraw', $joinRequest);

        $teams->withdrawRequest($joinRequest);

        return redirect()->route('teams.show', $joinRequest->team_id)->with('status', __('messages.request_withdrawn'));
    }

    public function approve(ReviewJoinRequestRequest $request, TeamJoinRequest $joinRequest, TeamMembershipService $teams): RedirectResponse
    {
        $teams->approveRequest($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)
            ->with('status', __('messages.request_approved', ['name' => $joinRequest->user->name]));
    }

    public function reject(ReviewJoinRequestRequest $request, TeamJoinRequest $joinRequest, TeamMembershipService $teams): RedirectResponse
    {
        $teams->rejectRequest($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $joinRequest->team_id)->with('status', __('messages.request_rejected'));
    }
}
