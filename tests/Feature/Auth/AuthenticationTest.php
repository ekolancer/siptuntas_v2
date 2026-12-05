<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_login_uses_configured_application_branding(): void
    {
        $settings = app(SettingsService::class);
        $settings->put('site.name', 'Portal Pengawasan', null);
        $settings->put('site.description', 'Deskripsi dari pengaturan', null);

        $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('name', 'Portal Pengawasan')
            ->where('siteDescription', 'Deskripsi dari pengaturan'));
    }

    public function test_login_uses_description_fallback_when_setting_is_missing_or_empty(): void
    {
        $fallback = 'Sistem Informasi Pemantauan Tindak Lanjut Hasil Pengawasan Terintegrasi dan Tuntas';
        foreach ([null, ''] as $value) {
            app(SettingsService::class)->put('site.description', $value, null);
            $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
                ->where('siteDescription', $fallback));
        }
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->withTwoFactor()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_failed_login_message_is_readable_without_disclosing_account_existence(): void
    {
        app()->setLocale('id');
        $user = User::factory()->create();
        foreach ([$user->email, 'nonexistent-message@example.test'] as $identifier) {
            $this->postJson(route('login.store'), ['email' => $identifier, 'password' => 'wrong-password'])
                ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Email, username, atau password tidak sesuai. Periksa kembali lalu coba lagi.');
        }
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_configured_login_limit_returns_retry_notice_and_expires(): void
    {
        $settings = app(SettingsService::class);
        $settings->put('security.login_max_attempts', 2, null);
        $settings->put('security.login_window_minutes', 2, null);
        $credentials = ['email' => 'limit-fixture@example.test', 'password' => 'wrong-password'];

        $this->postJson(route('login.store'), $credentials)->assertUnprocessable();
        $this->postJson(route('login.store'), $credentials)->assertUnprocessable();
        $this->postJson(route('login.store'), $credentials)
            ->assertTooManyRequests()->assertHeader('Retry-After')
            ->assertJsonPath('message', fn ($message) => str_contains($message, 'Batas percobaan login tercapai'));
        $this->post(route('login.store'), $credentials, ['X-Inertia' => 'true'])
            ->assertRedirect(route('login'))->assertSessionHas('login_limit_message');

        $this->travel(121)->seconds();
        $this->postJson(route('login.store'), $credentials)->assertUnprocessable();
    }

    public function test_remember_me_is_ignored_and_existing_recaller_cannot_restore_login(): void
    {
        $user = User::factory()->create();
        $guard = auth()->guard('web');
        $cookieName = $guard->getRecallerName();
        $rememberToken = $user->remember_token;
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => true])
            ->assertRedirect()->assertCookieExpired($cookieName);
        $this->assertAuthenticatedAs($user);
        $this->assertSame($rememberToken, $user->fresh()->remember_token);

        $this->withSession(['sla_reminder_pending' => false])->post(route('logout'))->assertRedirect(route('home'));
        $user->forceFill(['remember_token' => 'dummy-recaller-token'])->save();
        $guard->forgetUser();
        $this->withCookie($cookieName, $user->id.'|dummy-recaller-token|'.$user->password)
            ->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_configured_idle_timeout_rejects_a_stale_session_before_mutation(): void
    {
        app(SettingsService::class)->put('security.session_idle_minutes', 5, null);
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.last_activity_at' => now()->subMinutes(5)->timestamp])
            ->putJson(route('user-password.update'), [
                'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
            ])->assertUnauthorized()->assertJsonPath('message', fn ($message) => str_contains($message, 'tidak aktif'));
        $this->assertGuest();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->get(route('login'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('status', 'Sesi login berakhir karena tidak aktif. Silakan masuk kembali. Perubahan yang belum dikirim tidak disimpan.'));
    }

    public function test_active_session_refreshes_idle_time_and_guest_receives_login_notice(): void
    {
        app(SettingsService::class)->put('security.session_idle_minutes', 5, null);
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.last_activity_at' => now()->subMinutes(4)->timestamp])
            ->get(route('profile.edit'))->assertOk()->assertSessionHas('auth.last_activity_at', now()->timestamp);
        $this->post(route('logout'));
        auth()->forgetGuards();
        $this->get(route('profile.edit'))->assertRedirect(route('login'))->assertSessionHas('status');
    }

    public function test_notification_polling_does_not_extend_idle_session(): void
    {
        app(SettingsService::class)->put('security.session_idle_minutes', 5, null);
        $user = User::factory()->create();
        $lastActivity = now()->timestamp;
        $this->actingAs($user)->withSession(['auth.last_activity_at' => $lastActivity]);

        $this->travel(4)->minutes();
        $this->getJson(route('notifications.index'))->assertOk()
            ->assertSessionHas('auth.last_activity_at', $lastActivity);
        $this->travel(1)->minutes();
        $this->getJson(route('notifications.index'))->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_inertia_idle_expiry_redirects_with_notice_without_processing_action(): void
    {
        app(SettingsService::class)->put('security.session_idle_minutes', 5, null);
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.last_activity_at' => now()->subMinutes(5)->timestamp])
            ->put(route('user-password.update'), [
                'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
            ], ['X-Inertia' => 'true'])->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_login_limit_normalizes_whitespace_and_preserves_json_and_html_contracts(): void
    {
        app(SettingsService::class)->put('security.login_max_attempts', 1, null);
        $credentials = ['email' => 'normalize-limit@example.test', 'password' => 'wrong-password'];
        $this->postJson(route('login.store'), $credentials)->assertUnprocessable();
        $credentials['email'] = ' normalize-limit@example.test ';
        $this->postJson(route('login.store'), $credentials)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->post(route('login.store'), $credentials)->assertTooManyRequests()
            ->assertHeader('Retry-After')->assertSee('Batas percobaan login tercapai');
    }

    public function test_idle_policy_restores_config_and_clears_pending_two_factor_remember_flag(): void
    {
        $lifetime = config('session.lifetime');
        app(SettingsService::class)->put('security.session_idle_minutes', 5, null);
        $this->withSession(['login.remember' => true])->get(route('login'))->assertOk()
            ->assertSessionHas('login.remember', false);
        $this->assertSame($lifetime, config('session.lifetime'));
    }

    public function test_malformed_login_identifier_is_validated_and_still_rate_limited(): void
    {
        app(SettingsService::class)->put('security.login_max_attempts', 1, null);
        $credentials = ['email' => ['unexpected-array'], 'password' => 'wrong-password'];
        $this->postJson(route('login.store'), $credentials)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson(route('login.store'), $credentials)->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_expired_csrf_redirects_without_reporting_mutation_success(): void
    {
        Route::post('/test-expired-csrf', function () {
            throw new TokenMismatchException;
        })->middleware('web');
        $user = User::factory()->create();
        $this->actingAs($user)->from(route('profile.edit'))
            ->post('/test-expired-csrf', [], ['X-Inertia' => 'true'])
            ->assertRedirect(route('profile.edit'))->assertSessionHas('warning')
            ->assertSessionHasErrors('session');
        $this->assertAuthenticatedAs($user);
        $this->postJson('/test-expired-csrf')->assertStatus(419);

        auth()->guard('web')->forgetUser();
        $this->flushSession();
        $this->post('/test-expired-csrf', [], ['X-Inertia' => 'true'])
            ->assertRedirect(route('login'))->assertSessionHas('status');
    }

    public function test_shortening_idle_policy_expires_existing_session_without_mutation(): void
    {
        $settings = app(SettingsService::class);
        $settings->put('security.session_idle_minutes', 30, null);
        $user = User::factory()->create();
        $lastActivity = now()->subMinutes(10)->timestamp;
        $this->actingAs($user)->withSession(['auth.last_activity_at' => $lastActivity]);
        $settings->put('security.session_idle_minutes', 5, null);

        $this->putJson(route('user-password.update'), [
            'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertUnauthorized();
        $this->assertGuest();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_revoked_session_returns_json_unauthorized_to_notification_poll(): void
    {
        $user = User::factory()->create(['auth_version' => 2]);
        $this->actingAs($user)->withSession(['auth_version' => 1])
            ->getJson(route('notifications.index'))->assertUnauthorized()
            ->assertJsonPath('message', fn ($message) => str_contains($message, 'Sesi berakhir'));
        $this->assertGuest();
    }

    public function test_database_session_uses_idle_policy_before_loading_stored_session(): void
    {
        app(SettingsService::class)->put('security.session_idle_minutes', 5, null);
        config(['session.driver' => 'database', 'session.lifetime' => 120]);
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        auth()->forgetGuards();
        $user = User::factory()->create();
        $sessionId = Str::random(40);
        $loginKey = auth()->guard('web')->getName();
        DB::table('sessions')->insert([
            'id' => $sessionId, 'user_id' => $user->id,
            'payload' => base64_encode(serialize([
                '_token' => Str::random(40), $loginKey => $user->id,
                'auth.last_activity_at' => now()->subMinutes(6)->timestamp,
            ])),
            'last_activity' => now()->subMinutes(6)->timestamp,
        ]);
        // Recreate the guard so the request middleware initializes the session driver.
        auth()->forgetGuards();
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');

        $this->withCookie(config('session.cookie'), $sessionId)
            ->get(route('profile.edit'))->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sesi login tidak tersedia atau sudah berakhir. Silakan masuk kembali.');
        $this->assertGuest();
        $this->assertSame(120, config('session.lifetime'));
    }

    public function test_users_are_rate_limited()
    {
        $user = User::factory()->create();

        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }
}
