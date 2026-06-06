<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        $isAdmin =
            $user->role_code === 'admin'
            || $user->role?->code === 'admin'
            || (method_exists($user, 'isAdmin') && $user->isAdmin());

        if (!$isAdmin) {
            abort(403, 'Accès réservé aux administrateurs.');
        }

        return $next($request);
    }
}