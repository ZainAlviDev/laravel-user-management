<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SessionController extends Controller
{
    public function __construct(private readonly SessionService $sessions) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if ($this->sessions->login($request->validated(), $request->session())) {
            return redirect()->intended(route('home'));
        }

        return to_route('login')->withErrors(['email' => 'Email or password is incorrect.'])
            ->withInput($request->only('email'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->sessions->logout($request->session());

        return to_route('login');
    }
}
