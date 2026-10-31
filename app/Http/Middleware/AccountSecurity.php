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
        $color = $settings->get('theme.primary_color', '#7627e8');
        $request->attributes->set('site_primary_color', is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#7627e8');
        $safeColor = $request->attributes->get('site_primary_color');
        $channels = array_map(fn ($offset) => hexdec(substr($safeColor, $offset, 2)) / 255, [1, 3, 5]);
        $linear = array_map(fn ($channel) => $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4, $channels);
        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        $request->attributes->set('site_primary_foreground', ($luminance + 0.05) / 0.05 >= 1.05 / ($luminance + 0.05) ? '#000000' : '#ffffff');
        if ($settings->get('smtp.host')) {
            $settings->applySmtp();
        }
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        $version = $request->session()->get('auth_version');
        if (! $user->is_active || ($version !== null && (int) $version !== (int) $user->auth_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->with('error', 'Sesi berakhir atau akun dinonaktifkan.');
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

        return $next($request);
    }
}
