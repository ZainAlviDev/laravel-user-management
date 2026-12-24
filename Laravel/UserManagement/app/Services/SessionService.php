<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

final class SessionService
{
    public function login(array $credentials, Session $session): bool
    {
        $credentials['email'] = mb_strtolower(trim($credentials['email']));
        if (! Auth::attempt($credentials)) {
            return false;
        }

        $session->regenerate();

        return true;
    }

    public function logout(Session $session): void
    {
        Auth::logout();
        $session->invalidate();
        $session->regenerateToken();
    }
}
