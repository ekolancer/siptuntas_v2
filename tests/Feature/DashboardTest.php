<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_users_without_an_assignment_see_dashboard_with_access_pending()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('accessPending', true)
            ->missing('analytics')
            ->missing('summary')
            ->missing('sources')
            ->missing('recentFindings'));
    }

    public function test_sysadmins_have_a_dashboard_without_business_data(): void
    {
        $user = $this->assignedUser('sysadmin');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->missing('analytics')
                ->missing('summary')
                ->missing('sources')
                ->missing('recentFindings'));

        $this->get('/operasional')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Operations/Index'));
        $this->get('/laporan')->assertForbidden();
    }

    public function test_business_admins_keep_their_scoped_dashboard(): void
    {
        $user = $this->assignedUser('admin');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('analytics.totals.findings', 0)
                ->where('analytics.totals.recommendations', 0)
                ->has('analytics.rows', 0)
                ->has('filterOptions.units', 0));
    }

    public function test_revoked_assignments_do_not_get_an_admin_dashboard(): void
    {
        $user = $this->assignedUser('sysadmin');
        DB::table('user_access_assignments')->where('user_id', $user->id)
            ->update(['revoked_at' => now()]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')->where('accessPending', true)->missing('summary'));
        $this->get('/laporan')->assertForbidden();
    }

    public function test_new_account_with_optional_totp_can_login_and_reach_dashboard_without_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $this->assertFalse(app(SettingsService::class)->get('security.totp_required', false));
        $this->assertNull($user->two_factor_confirmed_at);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dasbor');
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')->where('accessPending', true)->missing('summary'));
        $this->get('/laporan')->assertForbidden();
    }

    public function test_mandatory_totp_still_requires_security_setup_after_login(): void
    {
        $this->seed(DatabaseSeeder::class);
        app(SettingsService::class)->put('security.totp_required', true, null);
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dasbor');
        $this->get('/dasbor')->assertRedirect('/settings/security');
    }

    private function assignedUser(string $roleCode): User
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        DB::table('user_access_assignments')->insert([
            'user_id' => $user->id,
            'role_id' => DB::table('roles')->where('code', $roleCode)->value('id'),
            'scope_type' => 'global',
            'scope_unit_id' => null,
            'valid_from' => now(),
            'reason' => 'Dashboard regression fixture',
        ]);

        return $user;
    }
}
