<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccountSecurity
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = app(SettingsService::class);
        config(['app.name' => $settings->get('site.name', 'SIP-TUNTAS')]);
        if ($settings->get('smtp.host')) {
            $settings->applySmtp();
        }
        $request->session()->put('login.remember', false);
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        $lastActivity = $request->session()->get('auth.last_activity_at');
        if ($lastActivity !== null && now()->getTimestamp() - (int) $lastActivity >= (int) config('session.lifetime') * 60) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $message = 'Sesi login berakhir karena tidak aktif. Silakan masuk kembali. Perubahan yang belum dikirim tidak disimpan.';
            $request->session()->flash('status', $message);

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->route('login')->with('status', $message);
        }
        if ($lastActivity === null || ! $request->routeIs('notifications.index')) {
            $request->session()->put('auth.last_activity_at', now()->timestamp);
        }
        $version = $request->session()->get('auth_version');
        if (! $user->is_active || ($version !== null && (int) $version !== (int) $user->auth_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Sesi berakhir atau akun dinonaktifkan. Silakan masuk kembali atau hubungi administrator.';
            $request->session()->flash('status', $message);

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect('/login')->with('status', $message);
        }
        $request->session()->put('auth_version', (int) $user->auth_version);
        $required = (bool) app(SettingsService::class)->get('security.totp_required', false);
        if ($required && $request->isMethod('delete') && $request->is('user/two-factor-authentication')) {
            abort(403, 'TOTP diwajibkan oleh kebijakan keamanan.');
        }
        if ($request->session()->get('totp_required_at_login', $required) && ! $user->two_factor_confirmed_at) {
            $allowed = $request->is('settings/security', 'user/two-factor-*', 'user/confirmed-two-factor-authentication', 'user/confirm-password', 'user/confirmed-password-status', 'logout');
            if (! $allowed) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Aktifkan TOTP sebelum mengakses aplikasi.'], 403)
                    : redirect('/settings/security')->with('error', 'Aktifkan dan konfirmasikan TOTP untuk melanjutkan.');
            }
        }

        if ((int) $request->session()->pull('login_welcome_user_id') === (int) $user->id) {
            $request->session()->flash('success', 'Selamat datang kembali.');
        }
        if (! $request->routeIs('dashboard') && $request->session()->get('sla_reminder_pending', false)) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
