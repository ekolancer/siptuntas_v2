<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ConfirmSensitiveAction
{
    public function handle(Request $request, Closure $next): Response
    {
        $recent = now()->getTimestamp() - (int) $request->session()->get('auth.password_confirmed_at', 0) <= (int) config('auth.password_timeout', 10800);
        $password = $request->input('current_password');
        if (is_string($password) && $password !== '') {
            if (! Hash::check($password, $request->user()->getAuthPassword())) {
                throw ValidationException::withMessages(['current_password' => 'Password Anda tidak sesuai. Perubahan belum disimpan.']);
            }
            $request->session()->put('auth.password_confirmed_at', now()->getTimestamp());
        } elseif (! $recent) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Konfirmasi password diperlukan.', 'errors' => ['current_password' => ['Masukkan password Anda untuk menyimpan perubahan.']]], 423);
            }
            throw ValidationException::withMessages(['current_password' => 'Masukkan password Anda untuk menyimpan perubahan.']);
        }

        return $next($request);
    }
}
