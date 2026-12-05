<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ConfigureAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $lifetime = config('session.lifetime');
        config(['session.lifetime' => (int) app(SettingsService::class)->get('security.session_idle_minutes', $lifetime)]);
        $guard = Auth::guard('web');
        $request->cookies->remove($guard->getRecallerName());
        if ($request->isMethod('post') && $request->is('login', 'two-factor-challenge')) {
            $request->merge(['remember' => false]);
        }

        try {
            $response = $next($request);
            $response->headers->clearCookie($guard->getRecallerName(), config('session.path'), config('session.domain'));

            return $response;
        } finally {
            config(['session.lifetime' => $lifetime]);
        }
    }
}
