<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EffectiveImpersonatedUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $target = $request->attributes->get('impersonation.target');
        if ($target) {
            $request->setUserResolver(fn () => $target);
        }

        return $next($request);
    }
}
