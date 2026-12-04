<?php

namespace App\Http\Middleware;

use App\Services\AccessService;
use App\Services\SettingsService;
use App\Support\DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $impersonation = $request->attributes->get('impersonation.target') ? [
            'actor' => ['id' => $request->attributes->get('impersonation.actor')->id, 'name' => $request->attributes->get('impersonation.actor')->name],
            'target' => ['id' => $request->attributes->get('impersonation.target')->id, 'name' => $request->attributes->get('impersonation.target')->name],
            'assignment' => $request->attributes->get('impersonation.assignment'),
            'unit' => $request->attributes->get('impersonation.assignment')->scope_unit_id
                ? DB::table('organizational_units')->where('id', $request->attributes->get('impersonation.assignment')->scope_unit_id)->value('name')
                : 'Seluruh unit',
            'expires_at' => $request->session()->get('impersonation.expires_at'),
        ] : null;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'siteDescription' => app(SettingsService::class)->get('site.description') ?: 'Sistem Informasi Pemantauan Tindak Lanjut Hasil Pengawasan Terintegrasi dan Tuntas',
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'security' => fn () => ['totp_required' => $request->user() ? (bool) app(SettingsService::class)->get('security.totp_required', false) : false],
            'auth' => [
                'user' => DateTime::payload($request->user()),
                'permissions' => $request->user() ? app(AccessService::class)->permissions($request->user()) : [],
                'assignment' => $request->user() ? DateTime::payload(app(AccessService::class)->assignment($request->user())) : null,
            ],
            'impersonation' => DateTime::payload($impersonation),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
