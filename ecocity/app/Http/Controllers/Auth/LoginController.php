<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->login(
            $request->validated('email'),
            $request->validated('password'),
            $request->boolean('remember'),
            $request,
        );

        return redirect()->intended(route('home'))->with('status', __('auth.logged_in'));
    }

    public function destroy(Request $request, AuthService $auth): RedirectResponse
    {
        $auth->logout($request);

        return redirect()->route('home')->with('status', __('auth.logged_out'));
    }
}
