<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle($request, Closure $next, $roles)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $allowedRoles = array_map('trim', explode(',', $roles));
        if (!in_array(Auth::user()->role, $allowedRoles, true)) {
            abort(403);
        }

        return $next($request);
    }
}