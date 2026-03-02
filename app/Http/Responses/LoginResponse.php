<?php

namespace App\Http\Responses;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        $user = Auth::user();

        $redirectTo = $user?->role === UserRole::Admin
            ? '/admin/dashboard'
            : '/dashboard';

        return redirect()->intended($redirectTo);
    }
}
