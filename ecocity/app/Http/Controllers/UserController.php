<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\UserFilterRequest;
use App\Models\User;
use App\Services\UserDirectoryService;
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
}
