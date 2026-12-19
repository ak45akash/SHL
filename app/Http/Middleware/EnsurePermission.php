<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive() || ! $user->hasPermission($permission)) {
            abort($request->expectsJson() ? 403 : 403, 'You do not have access to this area.');
        }

        return $next($request);
    }
}
