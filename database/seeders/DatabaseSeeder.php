<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(BnpbOrganizationSeeder::class);

        $raw = file_get_contents(config_path('sip-tuntas/permissions.json'));
        if ($raw === false) {
            throw new \RuntimeException('Permission catalog is unavailable.');
        }
        $catalog = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($catalog) {
            $retiredModules = ['news', 'documents', 'correspondence', 'content', 'trainings'];
            $retiredPermissionIds = DB::table('permissions')->where(function ($query) use ($retiredModules) {
                $query->whereIn('module', $retiredModules);
                foreach ($retiredModules as $module) {
                    $query->orWhere('code', 'like', $module.'.%');
                }
            })->pluck('id');
            DB::table('role_permissions')->whereIn('permission_id', $retiredPermissionIds)->delete();
            DB::table('permissions')->whereIn('id', $retiredPermissionIds)->delete();

            foreach ($catalog['permissions'] as $module => $actions) {
                foreach ($actions as $action) {
                    DB::table('permissions')->updateOrInsert(['code' => "$module.$action"], ['module' => explode('.', $module)[0], 'description' => "$action $module", 'resource_kind' => explode('.', $module)[0], 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            foreach ($catalog['roles'] as $code => [$name, $grants]) {
                if (DB::table('roles')->where('code', $code)->exists()) {
                    continue;
                }
                $id = DB::table('roles')->insertGetId(['code' => $code, 'name' => $name, 'is_active' => true, 'lock_version' => 0, 'created_at' => now(), 'updated_at' => now()]);
                foreach (DB::table('permissions')->whereIn('code', $grants)->pluck('id') as $permission) {
                    DB::table('role_permissions')->insert(['role_id' => $id, 'permission_id' => $permission, 'created_at' => now()]);
                }
            }
            DB::table('site_settings')->insertOrIgnore(['key' => 'security.totp_required', 'value' => json_encode(false), 'is_secret' => false, 'schema_version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('security_policy_versions')->insertOrIgnore(['version' => 1, 'totp_required' => false, 'effective_at' => now(), 'reason' => 'Kebijakan awal: TOTP opsional.', 'created_at' => now()]);
        });
    }
}
