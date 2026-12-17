<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /** После регистрации — на исходно запрошенный URL (например, приглашение), иначе на /teams. */
    public function store(RegisterRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->register($request->validated(), $request);

        return redirect()->intended(url('/teams'))->with('status', __('auth.registered'));
    }
}
