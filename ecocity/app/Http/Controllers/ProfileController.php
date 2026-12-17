<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\AuditLogger;
use App\Services\AuthService;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, ProfileService $profile): View
    {
        $user = $request->user()->load(['activeMembership.team', 'volunteerApplication.direction']);

        return view('profile.show', [
            'user' => $user,
            'team' => $user->activeMembership?->team,
            'upcoming' => $profile->upcomingEvents($user),
            'history' => $profile->history($user),
        ]);
    }

    public function update(UpdateProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->save();

        [$old, $new] = AuditLogger::diff($user);
        if ($new !== []) {
            $audit->log('profile.updated', $user, $old, $new);
        }

        return redirect()->route('profile.show')->with('status', __('auth.profile_updated'));
    }

    public function editPassword(): View
    {
        return view('profile.password');
    }

    public function updatePassword(UpdatePasswordRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->changePassword($request->user(), $request->validated('password'), $request);

        return redirect()->route('profile.show')->with('status', __('auth.password_updated'));
    }
}
