<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProfileMenuMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $authUser = $request->user();

        $role = 'general';

        if ($authUser) {
            $role = $authUser->role_code
                ?? $authUser->role?->code
                ?? $authUser->role
                ?? 'general';
        } else {
            $role = $request->input('as_role', 'president');
        }

        view()->share(
            'profileMenu',
            config(
                "court_workflow.menus.{$role}",
                config('court_workflow.menus.admin', [])
            )
        );

        view()->share('profileRole', $role);

        return $next($request);
    }
}