<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\InviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Ссылки-приглашения: создание и отзыв капитаном, страница приглашения и вступление.
 */
class InviteController extends Controller
{
    public function store(Request $request, Team $team, InviteService $invites): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $result = $invites->create($team, $request->user());

        // Полная ссылка показывается капитану только один раз (flash)
        return redirect()->route('teams.show', $team)
            ->with('status', __('messages.invite_created'))
            ->with('invite_url', $result['url']);
    }

    public function revoke(TeamInvite $invite, InviteService $invites): RedirectResponse
    {
        Gate::authorize('revoke', $invite);

        $invites->revoke($invite);

        return redirect()->route('teams.show', $invite->team_id)->with('status', __('messages.invite_revoked'));
    }

    public function show(Request $request, string $token, InviteService $invites): View
    {
        $invite = $invites->findUsable($token);
        $team = $invite->team->loadCount('activeMemberships');

        if ($request->user() === null) {
            // После входа или регистрации пользователь вернётся на страницу приглашения
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return view('invites.show', ['invite' => $invite, 'team' => $team, 'token' => $token]);
    }

    public function accept(Request $request, string $token, InviteService $invites): RedirectResponse
    {
        Gate::authorize('accept', TeamInvite::class);

        $team = $invites->accept($token, $request->user());

        return redirect()->route('teams.show', $team)->with('status', __('messages.joined_team', ['team' => $team->name]));
    }
}
