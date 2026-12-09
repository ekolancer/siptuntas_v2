<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class VerifyLoginTurnstile
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethod('post') || ! $request->routeIs('login.store') || ! config('services.turnstile.enabled')) {
            return $next($request);
        }

        $token = $request->input('cf-turnstile-response');
        $valid = false;
        if (is_string($token) && strlen($token) <= 2048 && $token !== '' && config('services.turnstile.secret_key')) {
            try {
                $response = Http::asForm()->connectTimeout(3)->timeout(8)->post(
                    'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                    ['secret' => config('services.turnstile.secret_key'), 'response' => $token, 'remoteip' => $request->ip()],
                );
                $valid = $response->successful() && $response->json('success') === true
                    && $response->json('action') === 'login'
                    && (! config('services.turnstile.hostname') || $response->json('hostname') === config('services.turnstile.hostname'));
            } catch (ConnectionException) {
                $valid = false;
            }
        }
        if (! $valid) {
            throw ValidationException::withMessages(['cf-turnstile-response' => 'Verifikasi keamanan gagal atau kedaluwarsa. Silakan coba lagi.']);
        }

        return $next($request);
    }
}
