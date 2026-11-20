<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_page_is_displayed()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);
        /* @chisel-passkeys */
        Features::passkeys([
            'confirmPassword' => true,
        ]);
        /* @end-chisel-passkeys */

        $user = User::factory()->create();

        $this->actingAs($user)
            /* @chisel-password-confirmation */
            ->withSession(['auth.password_confirmed_at' => time()])
            /* @end-chisel-password-confirmation */
            ->get(route('security.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Security')
                /* @chisel-passkeys */
                ->where('canManagePasskeys', false)
                ->where('passkeys', [])
                /* @end-chisel-passkeys */
                ->where('canManageTwoFactor', true)
                ->where('twoFactorEnabled', false),
            );
    }

    /* @chisel-password-confirmation */
    public function test_security_page_requires_password_confirmation_when_enabled()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        $user = User::factory()->create();

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('security.edit'));

        $response->assertRedirect(route('password.confirm'));
    }
    /* @end-chisel-password-confirmation */

    public function test_security_page_renders_without_two_factor_when_feature_is_disabled()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        config(['fortify.features' => []]);

        $user = User::factory()->create();

        $this->actingAs($user)
            /* @chisel-password-confirmation */
            ->withSession(['auth.password_confirmed_at' => time()])
            /* @end-chisel-password-confirmation */
            ->get(route('security.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Security')
                /* @chisel-passkeys */
                ->where('canManagePasskeys', false)
                ->where('passkeys', [])
                /* @end-chisel-passkeys */
                ->where('canManageTwoFactor', false)
                ->missing('twoFactorEnabled')
                ->missing('requiresConfirmation'),
            );
    }

    public function test_all_totp_actions_are_protected_and_continue_after_confirmation(): void
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => 0]);

        $protected = [
            ['POST', 'two-factor.enable'],
            ['POST', 'two-factor.confirm'],
            ['DELETE', 'two-factor.disable'],
            ['GET', 'two-factor.qr-code'],
            ['GET', 'two-factor.secret-key'],
            ['GET', 'two-factor.recovery-codes'],
            ['POST', 'two-factor.regenerate-recovery-codes'],
        ];
        foreach ($protected as [$method, $route]) {
            $this->json($method, route($route))->assertStatus(423);
        }
        $this->assertNull($user->refresh()->two_factor_secret);

        $this->getJson(route('password.confirmation'))->assertJsonPath('confirmed', false);
        $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertSuccessful();
        $this->getJson(route('password.confirmation'))->assertJsonPath('confirmed', true);
        $this->get(route('security.edit'))->assertOk();

        $this->postJson(route('two-factor.enable'))->assertSuccessful();
        $this->getJson(route('two-factor.qr-code'))->assertOk()->assertJsonStructure(['svg', 'url']);
        $this->getJson(route('two-factor.secret-key'))->assertOk()->assertJsonStructure(['secretKey']);
        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret));
        $this->postJson(route('two-factor.confirm'), ['code' => $code])->assertSuccessful();
        $this->assertTrue($user->refresh()->hasEnabledTwoFactorAuthentication());

        $original = $this->getJson(route('two-factor.recovery-codes'))->assertOk()->json();
        $this->postJson(route('two-factor.regenerate-recovery-codes'))->assertSuccessful();
        $this->assertNotSame($original, $this->getJson(route('two-factor.recovery-codes'))->assertOk()->json());

        $this->deleteJson(route('two-factor.disable'))->assertSuccessful();
        $this->assertNull($user->refresh()->two_factor_secret);
    }

    public function test_password_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('security.edit'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('security.edit'));

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
        $this->assertDatabaseHas('audit_logs', ['actor_user_id' => $user->id, 'resource_id' => $user->id, 'action' => 'users.password_changed']);
        $changes = DB::table('audit_logs')->where('action', 'users.password_changed')->value('sanitized_changes');
        $this->assertStringNotContainsString('new-password', $changes);
        $this->assertStringNotContainsString('password_confirmation', $changes);
        $this->getJson(route('password.confirmation'))->assertJsonPath('confirmed', true);
        $this->get(route('security.edit'))->assertOk();
    }

    public function test_password_change_is_rolled_back_when_its_audit_cannot_be_written(): void
    {
        $user = User::factory()->create();
        $audit = new class extends AuditService
        {
            public function record(string $action, string $resourceType, int|string|null $resourceId, array $changes = [], ?string $reason = null, string $result = 'succeeded'): void
            {
                throw new \RuntimeException('Audit fixture unavailable');
            }
        };
        $this->app->instance(AuditService::class, $audit);
        config(['app.debug' => false]);
        $this->actingAs($user)->put(route('user-password.update'), [
            'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertServerError();
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_correct_password_must_be_provided_to_update_password()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('security.edit'))
            ->put(route('user-password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect(route('security.edit'));
    }
}
