<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->guest(route('login'));
        }

        if ($user->role === $role) {
            return $next($request);
        }

        if ($user->isManager()) {
            return redirect()->route('estimates.manager');
        }

        if ($user->isAdmin()) {
            return redirect()->route('estimates.index');
        }

        abort(403);
    }
}
