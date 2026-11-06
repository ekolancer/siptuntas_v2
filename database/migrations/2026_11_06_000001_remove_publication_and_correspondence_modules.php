<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['correspondence_dispositions', 'correspondence_items', 'documents', 'news_articles'];
        $counts = [];
        $permissionIds = DB::table('permissions')->where(function ($query) {
            $query->whereIn('code', $this->contentPermissions())->orWhere('module', 'content');
        })->pluck('id');
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $count = DB::table($table)->count();
                if ($count > 0) {
                    $counts[$table] = $count;
                }
            }
        }

        DB::transaction(function () use ($permissionIds): void {
            if ($permissionIds->isNotEmpty()) {
                $this->assertPermissionRevocationKeepsAccessManagers($permissionIds);
            }

            $contentRoleIds = DB::table('roles')->where('code', 'content_manager')->pluck('id');
            if ($contentRoleIds->isNotEmpty()) {
                DB::table('user_access_assignments')->whereIn('role_id', $contentRoleIds)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                DB::table('roles')->whereIn('id', $contentRoleIds)->update(['is_active' => false, 'updated_at' => now()]);
            }
            $exclusiveRoleIds = DB::table('roles as r')->join('role_permissions as rp', 'rp.role_id', '=', 'r.id')
                ->select('r.id')->groupBy('r.id')->havingRaw('COUNT(*) = COUNT(*) FILTER (WHERE rp.permission_id IN (SELECT id FROM permissions WHERE module = ? OR code LIKE ? OR code LIKE ? OR code LIKE ?))', ['content', 'news.%', 'documents.%', 'correspondence.%'])
                ->pluck('r.id');
            if ($exclusiveRoleIds->isNotEmpty()) {
                DB::table('user_access_assignments')->whereIn('role_id', $exclusiveRoleIds)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                DB::table('roles')->whereIn('id', $exclusiveRoleIds)->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);
            }
            if ($permissionIds->isNotEmpty()) {
                DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
                DB::table('permissions')->whereIn('id', $permissionIds)->delete();
            }
        });

        Schema::dropIfExists('correspondence_dispositions');
        Schema::dropIfExists('correspondence_items');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('news_articles');
    }

    public function down(): void
    {
        throw new RuntimeException('Migration penghapusan modul konten tidak dapat dibalik otomatis. Pulihkan schema dan data dari arsip/backup terverifikasi.');
    }

    /** @param  Collection<int, int>  $permissionIds */
    private function assertPermissionRevocationKeepsAccessManagers($permissionIds): void
    {
        $managerRows = DB::table('users as u')
            ->join('user_access_assignments as a', 'a.user_id', '=', 'u.id')
            ->join('roles as r', 'r.id', '=', 'a.role_id')
            ->join('role_permissions as rp', 'rp.role_id', '=', 'r.id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('u.is_active', true)->where('r.is_active', true)->whereNull('a.revoked_at')
            ->where('a.valid_from', '<=', now())->where('a.scope_type', 'global')
            ->whereIn('p.code', ['roles.manage', 'access_assignments.manage'])
            ->groupBy('u.id', 'r.id')->havingRaw('COUNT(DISTINCT p.code) = 2')->get(['u.id as user_id', 'r.id as role_id']);
        $managers = $managerRows->pluck('role_id')->unique();
        $remaining = DB::table('roles as r')->join('role_permissions as rp', 'rp.role_id', '=', 'r.id')
            ->whereIn('r.id', $managers)->whereNotIn('rp.permission_id', $permissionIds)->distinct()->pluck('r.id');
        if ($managerRows->isNotEmpty() && $managerRows->contains(fn ($manager) => ! $remaining->contains($manager->role_id))) {
            throw new RuntimeException('Penghapusan permission konten diblokir agar tidak menghilangkan seluruh pengelola akses aktif. Tentukan grant inti pengganti secara eksplisit terlebih dahulu.');
        }
    }

    /** @return list<string> */
    private function contentPermissions(): array
    {
        return ['news.view', 'news.manage', 'news.publish', 'documents.view', 'documents.manage', 'documents.publish', 'correspondence.view', 'correspondence.manage', 'correspondence.export'];
    }
};
