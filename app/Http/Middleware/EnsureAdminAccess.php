<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->is_admin || $user->hasRole('admin')),
            Response::HTTP_FORBIDDEN
        );

        return $next($request);
    }
}
