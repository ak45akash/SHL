<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaptureSessionId
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            $request->attributes->set('pre_auth_session', $request->session()->getId());
        }

        return $next($request);
    }
}
