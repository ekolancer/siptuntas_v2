<?php

namespace Tests\Feature;

use App\Models\User;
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

    public function test_users_without_a_business_assignment_are_sent_to_profile()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect('/settings/profile');
    }

    public function test_sysadmins_have_a_dashboard_without_business_data(): void
    {
        $user = $this->assignedUser('sysadmin');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->missing('summary')
                ->missing('sources')
                ->missing('recentFindings'));

        $this->get('/operations')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Operations/Index'));
        $this->get('/reports')->assertForbidden();
    }

    public function test_business_admins_keep_their_scoped_dashboard(): void
    {
        $user = $this->assignedUser('admin');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('summary.findings', 0)
                ->where('summary.reports', 0)
                ->has('sources', 0)
                ->has('recentFindings', 0));
    }

    public function test_revoked_assignments_do_not_get_an_admin_dashboard(): void
    {
        $user = $this->assignedUser('sysadmin');
        DB::table('user_access_assignments')->where('user_id', $user->id)
            ->update(['revoked_at' => now()]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect('/settings/profile');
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
