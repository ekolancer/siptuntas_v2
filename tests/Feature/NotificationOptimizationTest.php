<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\Recommendation;
use App\Models\User;
use App\Services\AccessService;
use App\Services\BusinessNotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotificationOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private Finding $finding;

    private Recommendation $recommendation;

    private int $parent;

    private int $unit;

    private int $inspectorate;

    private int $other;

    private int $role;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parent = $this->unit('PARENT', 'eselon1');
        $this->unit = $this->unit('AUDITED', 'eselon2', $this->parent);
        $this->inspectorate = $this->unit('HANDLING', 'eselon2', null, 'inspectorate');
        $this->other = $this->unit('OTHER', 'eselon2');
        $this->role = $this->role('notify', ['evidence.submit', 'findings.view', 'dashboards.view']);
        $report = AuditReport::create(['source' => 'APIP', 'report_date' => '2026-11-01', 'title' => 'Audit', 'normalized_title' => 'audit']);
        $this->finding = Finding::create(['audit_report_id' => $report->id, 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate, 'title' => 'Scoped finding']);
        $this->recommendation = $this->finding->recommendations()->create(['sequence' => 1, 'kind' => 'administrative', 'content' => 'Follow up']);
    }

    public static function notificationModes(): array
    {
        return ['returned' => ['returned', 'audited_eselon2'], 'finding' => ['finding', 'audited_eselon2'], 'management' => ['management', 'audited_eselon1']];
    }

    #[DataProvider('notificationModes')]
    public function test_notification_read_queries_grow_by_chunk_instead_of_by_user(string $kind, string $scope): void
    {
        $counts = [];
        foreach ([10, 100, 1000] as $size) {
            for ($i = User::count(); $i < $size; $i++) {
                $this->recipient($scope, $scope === 'audited_eselon1' ? $this->parent : $this->unit);
            }
            $actor = User::query()->firstOrFail();
            DB::flushQueryLog();
            DB::enableQueryLog();
            try {
                $notifications = app(BusinessNotificationService::class);
                match ($kind) {
                    'finding' => $notifications->finding('created', $this->finding, $actor, 'initial'),
                    'management' => $notifications->slaManagement($this->finding, $this->recommendation, 61),
                    default => $notifications->picReturned($this->finding, $this->recommendation, 'Revise', 3),
                };
                $counts[] = count(array_filter(DB::getQueryLog(), fn ($query) => str_starts_with(strtolower(ltrim($query['query'])), 'select')));
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
            $this->assertDatabaseCount('notifications', $kind === 'finding' ? $size - 1 : $size);
        }
        if (getenv('OPTIMIZATION_BENCHMARK')) {
            fwrite(STDERR, 'Notification '.$kind.' SELECT counts (10/100/1000 recipients): '.json_encode($counts).PHP_EOL);
        }
        $this->assertLessThanOrEqual(6, $counts[0], json_encode($counts));
        $this->assertLessThanOrEqual($counts[0] + 1, $counts[1], json_encode($counts));
        $this->assertLessThanOrEqual(55, $counts[2], json_encode($counts));
    }

    public function test_notification_endpoints_return_json_and_keep_unrelated_records_private(): void
    {
        $actor = $this->recipient('global');
        $other = User::factory()->create(['is_active' => true]);
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            ['id' => $id, 'type' => 'test', 'notifiable_type' => User::class, 'notifiable_id' => $actor->id, 'data' => json_encode(['title' => 'Safe']), 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::uuid(), 'type' => 'test', 'notifiable_type' => User::class, 'notifiable_id' => $other->id, 'data' => json_encode(['title' => 'Private']), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($actor)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $id)
            ->assertJsonMissing(['title' => 'Private']);

        $this->patchJson(route('notifications.read', $id))->assertOk()->assertJsonPath('unread', 0);
        $this->patchJson(route('notifications.read_all'))->assertOk()->assertJsonPath('unread', 0);
    }

    public function test_notification_mutation_does_not_change_another_users_notification(): void
    {
        $actor = $this->recipient('global');
        $other = User::factory()->create(['is_active' => true]);
        $id = (string) Str::uuid();
        DB::table('notifications')->insert(['id' => $id, 'type' => 'test', 'notifiable_type' => User::class, 'notifiable_id' => $other->id, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($actor)->patchJson(route('notifications.read', $id))->assertNotFound();
        $this->assertDatabaseHas('notifications', ['id' => $id, 'read_at' => null]);
    }

    public function test_sla_command_read_queries_grow_by_user_chunk(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        try {
            $this->recommendation->update(['created_at' => '2026-10-21 09:00:00']);
            $counts = [];
            foreach ([10, 100, 1000] as $size) {
                for ($i = User::count(); $i < $size; $i++) {
                    $this->recipient('audited_eselon2', $this->unit);
                }
                DB::flushQueryLog();
                DB::enableQueryLog();
                try {
                    $this->assertSame(0, Artisan::call('sip-tuntas:sla-notifications'));
                    $counts[] = count(array_filter(DB::getQueryLog(), fn ($query) => str_starts_with(strtolower(ltrim($query['query'])), 'select')));
                } finally {
                    DB::disableQueryLog();
                    DB::flushQueryLog();
                }
                $this->assertDatabaseCount('notifications', $size);
            }
            if (getenv('OPTIMIZATION_BENCHMARK')) {
                fwrite(STDERR, 'SLA command SELECT counts (10/100/1000 recipients): '.json_encode($counts).PHP_EOL);
            }
            $this->assertLessThanOrEqual(20, $counts[0], json_encode($counts));
            $this->assertLessThanOrEqual($counts[0] + 1, $counts[1], json_encode($counts));
            $this->assertLessThanOrEqual(75, $counts[2], json_encode($counts));
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_sla_command_groups_only_visible_recommendations_for_each_user(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        try {
            $this->recommendation->update(['created_at' => '2026-10-21 09:00:00']);
            $other = Finding::create(['audit_report_id' => $this->finding->audit_report_id, 'audited_unit_id' => $this->other, 'handling_unit_id' => $this->inspectorate, 'title' => 'Outside finding']);
            $otherRec = $other->recommendations()->create(['sequence' => 1, 'kind' => 'nonfinancial', 'content' => 'Outside follow up', 'created_at' => '2026-10-21 09:00:00']);
            $global = $this->recipient('global');
            $pic = $this->recipient('audited_eselon2', $this->unit);
            $outside = $this->recipient('audited_eselon2', $this->other);
            $this->recipient('global', null, $this->role('no-submit-sla', ['findings.view']));
            Artisan::call('sip-tuntas:sla-notifications');
            Artisan::call('sip-tuntas:sla-notifications');
            $this->assertDatabaseCount('notifications', 3);
            $payload = fn (User $user) => json_decode(DB::table('notifications')->where('notifiable_id', $user->id)->value('data'), true);
            $first = 'S-'.str_pad((string) $this->recommendation->id, 3, '0', STR_PAD_LEFT);
            $second = 'S-'.str_pad((string) $otherRec->id, 3, '0', STR_PAD_LEFT);
            $this->assertStringContainsString($first, $payload($global)['message']);
            $this->assertStringContainsString($second, $payload($global)['message']);
            $this->assertStringContainsString($first, $payload($pic)['message']);
            $this->assertStringNotContainsString($second, $payload($pic)['message']);
            $this->assertSame(route('findings.show', $this->finding, false), $payload($pic)['url']);
            $this->assertStringContainsString($second, $payload($outside)['message']);
            $this->assertStringNotContainsString($first, $payload($outside)['message']);
            $this->assertSame(route('findings.show', $other, false), $payload($outside)['url']);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_overdue_command_sends_management_event_only_to_eselon_one_and_deduplicates(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        try {
            $this->recommendation->update(['created_at' => now()->subDays(60)->format('Y-m-d H:i:s')]);
            $manager = $this->recipient('audited_eselon1', $this->parent);
            $pic = $this->recipient('audited_eselon2', $this->unit);
            $global = $this->recipient('global');
            Artisan::call('sip-tuntas:sla-notifications');
            Artisan::call('sip-tuntas:sla-notifications');
            $rows = DB::table('notifications')->get();
            $this->assertCount(4, $rows);
            $management = $rows->filter(fn ($row) => str_contains(json_decode($row->data, true)['event_key'], ':management-overdue'));
            $this->assertSame([$manager->id], $management->pluck('notifiable_id')->all());
            $this->assertCount(1, $rows->where('notifiable_id', $pic->id));
            $this->assertCount(1, $rows->where('notifiable_id', $global->id));
            $this->assertStringContainsString('61 hari', json_decode($management->first()->data, true)['message']);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_bulk_visibility_matches_scoped_queries_for_multiple_findings_and_reloads_changes(): void
    {
        $global = $this->recipient('global');
        $parent = $this->recipient('audited_eselon1', $this->parent);
        $pic = $this->recipient('audited_eselon2', $this->unit);
        $outside = $this->recipient('audited_eselon2', $this->other);
        $direct = Finding::create(['audit_report_id' => $this->finding->audit_report_id, 'audited_unit_id' => $this->parent, 'handling_unit_id' => $this->inspectorate, 'title' => 'Direct parent finding']);
        $other = Finding::create(['audit_report_id' => $this->finding->audit_report_id, 'audited_unit_id' => $this->other, 'handling_unit_id' => $this->inspectorate, 'title' => 'Outside finding']);
        $ids = [$this->finding->id, $direct->id, $other->id];
        $users = collect([$global, $parent, $pic, $outside]);
        $access = app(AccessService::class);
        $expected = [$global->id => $ids, $parent->id => [$this->finding->id, $direct->id], $pic->id => [$this->finding->id], $outside->id => [$other->id]];
        $this->assertEquals($expected, $access->visibleFindingIdsForUsers($users, $ids, 'evidence.submit'));
        foreach ($users as $user) {
            $this->assertSame($expected[$user->id], $access->findings($user)->whereIn('id', $ids)->orderBy('id')->pluck('id')->all());
        }
        $this->assertSame([$parent->id => [$this->finding->id, $direct->id]], $access->visibleFindingIdsForUsers($users, $ids, 'dashboards.view', 'audited_eselon1'));
        DB::table('findings')->where('id', $this->finding->id)->update(['audited_unit_id' => $this->other]);
        $updated = $access->visibleFindingIdsForUsers($users, $ids, 'evidence.submit');
        $this->assertArrayNotHasKey($pic->id, $updated);
        $this->assertSame([$direct->id], $updated[$parent->id]);
        $this->assertSame([$this->finding->id, $other->id], $updated[$outside->id]);
        DB::table('role_permissions')->where('role_id', $this->role)->delete();
        $this->assertSame([], $access->visibleFindingIdsForUsers($users, $ids, 'evidence.submit'));
    }

    public function test_bulk_access_is_not_cached_across_permission_and_scope_changes(): void
    {
        $user = $this->recipient('audited_eselon2', $this->unit);
        $users = collect([$user]);
        $access = app(AccessService::class);
        $ids = [$this->finding->id];
        $this->assertSame([$user->id => $ids], $access->visibleFindingIdsForUsers($users, $ids, 'evidence.submit'));
        $permission = DB::table('permissions')->where('code', 'evidence.submit')->value('id');
        DB::table('role_permissions')->where('role_id', $this->role)->where('permission_id', $permission)->delete();
        $this->assertSame([], $access->visibleFindingIdsForUsers($users, $ids, 'evidence.submit'));
        DB::table('role_permissions')->insert(['role_id' => $this->role, 'permission_id' => $permission]);
        DB::table('findings')->where('id', $this->finding->id)->update(['audited_unit_id' => $this->other]);
        $this->assertSame([], $access->visibleFindingIdsForUsers($users, $ids, 'evidence.submit'));
        $this->assertSame($this->unit, (int) $this->finding->audited_unit_id);
        DB::table('user_access_assignments')->where('user_id', $user->id)->update(['scope_unit_id' => $this->other]);
        $this->assertSame([$user->id => $ids], $access->visibleFindingIdsForUsers($users, $ids, 'evidence.submit'));
        $this->assertSame([], $access->visibleFindingIdsForUsers(collect(), $ids, 'evidence.submit'));
        $this->assertSame([], $access->visibleFindingIdsForUsers($users, [], 'evidence.submit'));
    }

    public function test_all_notification_paths_preserve_recipient_access_and_deduplication(): void
    {
        $global = $this->recipient('global');
        $parent = $this->recipient('audited_eselon1', $this->parent);
        $pic = $this->recipient('audited_eselon2', $this->unit);
        $handler = $this->recipient('handling_inspectorate', $this->inspectorate);
        $actor = $this->recipient('global');
        $wrong = $this->recipient('audited_eselon2', $this->other);
        $this->recipient('global', $this->unit);
        $this->recipient('audited_eselon1', $this->unit);
        $this->recipient('audited_eselon2', $this->parent);
        $this->recipient('handling_inspectorate', $this->unit);
        $this->recipient('unknown', $this->unit);
        $inactive = $this->recipient('global');
        $inactive->update(['is_active' => false]);
        $revoked = $this->recipient('global');
        DB::table('user_access_assignments')->where('user_id', $revoked->id)->update(['revoked_at' => now()]);
        $future = $this->recipient('global');
        DB::table('user_access_assignments')->where('user_id', $future->id)->update(['valid_from' => now()->addDay()]);
        $duplicate = $this->recipient('global');
        $this->assign($duplicate, 'audited_eselon2', $this->other);
        $inactiveRole = $this->role('inactive', ['evidence.submit', 'findings.view'], false);
        $this->recipient('global', null, $inactiveRole);
        $this->recipient('global', null, $this->role('no-read', ['evidence.submit']));
        $this->recipient('global', null, $this->role('no-write', ['findings.view']));
        $inactiveUnit = $this->unit('INACTIVE', 'eselon2');
        DB::table('organizational_units')->where('id', $inactiveUnit)->update(['is_active' => false]);
        $this->recipient('audited_eselon2', $inactiveUnit);
        $this->assign($global, 'global', null, $inactiveRole);
        $expected = collect([$global, $parent, $pic, $actor])->pluck('id')->sort()->values()->all();
        $access = app(AccessService::class);
        $reference = User::all()->filter(fn ($user) => $access->permissionAllowed($user, 'evidence.submit') && $access->findings($user)->whereKey($this->finding->id)->exists())->pluck('id')->sort()->values()->all();
        $this->assertSame($expected, $reference);
        $notifications = app(BusinessNotificationService::class);
        for ($i = 0; $i < 2; $i++) {
            $notifications->picReturned($this->finding, $this->recommendation, 'Revise', 3);
            $notifications->slaManagement($this->finding, $this->recommendation, 31);
            $notifications->finding('created', $this->finding, $actor, 'initial');
        }
        $rows = DB::table('notifications')->get()->map(fn ($row) => ['user' => (int) $row->notifiable_id, 'data' => json_decode($row->data, true)]);
        $returned = $rows->filter(fn ($row) => str_contains($row['data']['event_key'], ':returned:'))->pluck('user')->sort()->values()->all();
        $this->assertSame($expected, $returned);
        $this->assertSame([$parent->id], $rows->filter(fn ($row) => str_contains($row['data']['event_key'], ':sla:'))->pluck('user')->all());
        $this->assertSame(array_values(array_diff($expected, [$actor->id])), $rows->filter(fn ($row) => str_starts_with($row['data']['event_key'], 'finding:'))->pluck('user')->sort()->values()->all());
        $this->assertStringContainsString('Revise', $rows->first()['data']['message']);
        DB::table('user_access_assignments')->where('user_id', $wrong->id)->update(['scope_unit_id' => $this->unit]);
        $this->finding->update(['lock_version' => 1]);
        $notifications->picReturned($this->finding, $this->recommendation, 'New event', 2);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $wrong->id]);
    }

    private function unit(string $code, string $level, ?int $parent = null, string $classification = 'general'): int
    {
        return DB::table('organizational_units')->insertGetId(['code' => $code, 'name' => $code, 'organization_level' => $level, 'classification' => $classification, 'parent_id' => $parent, 'is_active' => true]);
    }

    /** @param list<string> $permissions */
    private function role(string $code, array $permissions, bool $active = true): int
    {
        $role = DB::table('roles')->insertGetId(['code' => $code, 'name' => $code, 'is_active' => $active]);
        foreach ($permissions as $permission) {
            DB::table('permissions')->insertOrIgnore(['code' => $permission, 'module' => 'finding', 'description' => $permission, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', $permission)->value('id')]);
        }

        return $role;
    }

    private function recipient(string $scope, ?int $unit = null, ?int $role = null): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->assign($user, $scope, $unit, $role);

        return $user;
    }

    private function assign(User $user, string $scope, ?int $unit = null, ?int $role = null): void
    {
        DB::table('user_access_assignments')->insert(['user_id' => $user->id, 'role_id' => $role ?? $this->role, 'scope_type' => $scope, 'scope_unit_id' => $unit, 'valid_from' => now()->subMinute(), 'reason' => 'Notification fixture']);
    }
}
