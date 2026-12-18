<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\BlockUserRequest;
use App\Http\Requests\Users\UserFilterRequest;
use App\Models\User;
use App\Services\TeamMembershipService;
use App\Services\UserDirectoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Пользователи — только администратор.
 */
class UserController extends Controller
{
    public function index(UserFilterRequest $request, UserDirectoryService $directory): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->filters();

        return view('users.index', [
            'users' => $directory->query($filters)
                ->paginate(config('ecocity.per_page.users'))
                ->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function export(UserFilterRequest $request, UserDirectoryService $directory): StreamedResponse
    {
        Gate::authorize('export', User::class);

        return $directory->export($request->filters());
    }

    /** Блокировка: исключение из команды по правилам членства (TeamMembershipService). */
    public function block(BlockUserRequest $request, User $user, TeamMembershipService $teams): RedirectResponse
    {
        $teams->block($user, $request->user(), $request->validated('reason'));

        return back()->with('status', __('messages.user_blocked_done', ['name' => $user->name]));
    }

    public function unblock(Request $request, User $user, TeamMembershipService $teams): RedirectResponse
    {
        Gate::authorize('block', $user);

        $teams->unblock($user, $request->user());

        return back()->with('status', __('messages.user_unblocked_done', ['name' => $user->name]));
    }
}
