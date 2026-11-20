<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ReadOnlyImpersonation
{
    private const READ_ROUTES = [
        'dashboard', 'reports.index', 'reports.show', 'findings.show', 'notifications.index',
        'admin.index', 'operations.index', 'operations.audit', 'operations.logs',
        'platform.settings', 'profile.edit', 'user-password.edit', 'security.edit',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $state = $request->session()->get('impersonation');
        if (! is_array($state)) {
            return $next($request);
        }

        $actor = User::query()->where('id', $state['actor_id'] ?? null)->first();
        $target = User::query()->where('id', $state['target_id'] ?? null)->first();
        $access = app(AccessService::class);
        $assignment = $actor && $target ? $access->impersonationAssignment($actor, $target) : null;
        $valid = $actor && $target && $actor->is_active && $assignment
            && (int) ($state['target_assignment_id'] ?? 0) === (int) $assignment->id;
        $valid = $valid && app(AccessService::class)->permissionAllowed($actor, 'impersonation.start');

        if (! $valid || now()->greaterThanOrEqualTo(Carbon::parse($state['expires_at'] ?? '2000-01-01'))) {
            $request->session()->forget('impersonation');
            if ($actor && $target) {
                app(AuditService::class)->recordImpersonationEnd($actor, $target, $state);
            }
            abort_unless($valid, 403, 'Akses target impersonasi telah dicabut.');

            return redirect('/dasbor')->with('warning', 'Sesi lihat sebagai pengguna telah berakhir.');
        }

        $request->attributes->set('impersonation.actor', $actor);
        $request->attributes->set('impersonation.target', $target);
        $request->attributes->set('impersonation.assignment', $assignment);
        $route = $request->route()?->getName();
        $isEnding = $route === 'impersonation.end' && $request->isMethod('delete');
        $isRead = $request->isMethod('get') && in_array($route, self::READ_ROUTES, true);
        if (! $isEnding && ! $isRead) {
            abort(403, 'Sesi impersonasi hanya dapat digunakan untuk melihat data.');
        }

        return $next($request);
    }
}
