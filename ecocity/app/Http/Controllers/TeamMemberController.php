<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teams\TransferCaptaincyRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Состав команды: выход, исключение, передача капитанства.
 */
class TeamMemberController extends Controller
{
    public function leave(Request $request, TeamMembershipService $teams): RedirectResponse
    {
        $team = $teams->leave($request->user());

        $message = $team->fresh()->isDisbanded() ? 'messages.team_disbanded_after_leave' : 'messages.left_team';

        return redirect()->route('teams.index')->with('status', __($message, ['team' => $team->name]));
    }

    public function destroy(Request $request, Team $team, User $user, TeamMembershipService $teams): RedirectResponse
    {
        Gate::authorize('removeMember', $team);

        $teams->removeMember($team, $user, $request->user());

        return redirect()->route('teams.show', $team)->with('status', __('messages.member_removed', ['name' => $user->name]));
    }

    public function transfer(TransferCaptaincyRequest $request, Team $team, TeamMembershipService $teams): RedirectResponse
    {
        $newCaptain = User::findOrFail($request->validated('user_id'));
        $teams->transferCaptaincy($team, $newCaptain);

        return redirect()->route('teams.show', $team)->with('status', __('messages.captain_transferred', ['name' => $newCaptain->name]));
    }
}
