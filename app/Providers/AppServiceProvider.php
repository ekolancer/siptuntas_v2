<?php

namespace App\Providers;

use App\Services\AuditService;
use App\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Queue::looping(function () {
            Cache::put('sip-tuntas.heartbeat.worker', now()->toIso8601String(), now()->addMinutes(10));
            Log::withoutContext();
        });
        Event::listen(Login::class, function ($event) {
            if (request()->hasSession()) {
                request()->session()->put('totp_required_at_login', (bool) app(SettingsService::class)->get('security.totp_required', false));
                request()->session()->put('auth_version', (int) $event->user->auth_version);
                request()->session()->put('auth.last_activity_at', now()->timestamp);
                request()->session()->put('sla_reminder_pending', true);
            }
            app(AuditService::class)->record('auth.login', 'user', $event->user->id);
        });
        Event::listen(Failed::class, function (Failed $event) {
            try {
                $identifier = $event->credentials['email'] ?? $event->credentials['username'] ?? null;
                $changes = is_string($identifier) && trim($identifier) !== ''
                    ? ['login_identifier' => mb_substr(trim($identifier), 0, 255)]
                    : [];
                if ($identifier) {
                    $account = DB::table('users')->where(function ($query) use ($identifier) {
                        $query->where('email', $identifier)->orWhere('username', $identifier);
                    })->first(['id']);
                    if ($account) {
                        $assignmentId = DB::table('user_access_assignments')
                            ->where('user_id', $account->id)
                            ->whereNull('revoked_at')
                            ->where('valid_from', '<=', now())
                            ->latest('id')
                            ->value('id');
                        request()->attributes->set('audit_context', ['assignment_id' => $assignmentId]);
                    }
                }
                app(AuditService::class)->record('auth.login_failed', 'user', null, $changes, null, 'failed');
            } catch (\Throwable $e) {
                Log::channel('stderr')->warning('Login audit unavailable', ['exception_type' => $e::class]);
            }
        });
        Event::listen(Logout::class, function ($event) {
            if ($event->user) {
                app(AuditService::class)->record('auth.logout', 'user', $event->user->id);
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
