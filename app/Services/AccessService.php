<?php

namespace App\Services;

use App\Models\Finding;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AccessService
{
    public function impersonationAssignment(User $actor, User $target): ?\stdClass
    {
        if ($actor->is($target)) {
            return null;
        }

        $assignment = $this->assignment($target);
        if (! $assignment || DB::table('roles')->where('id', $assignment->role_id)->whereIn('code', ['sysadmin', 'service'])->exists()) {
            return null;
        }

        return $assignment;
    }

    public function assignment(User $user): ?\stdClass
    {
        if (! $user->is_active) {
            return null;
        }
        $rows = DB::table('user_access_assignments as a')->join('roles as r', 'r.id', '=', 'a.role_id')
            ->where('a.user_id', $user->id)->whereNull('a.revoked_at')->where('a.valid_from', '<=', now())
            ->where('r.is_active', true)->select('a.*')->get();
        if ($rows->count() !== 1) {
            return null;
        }
        $assignment = $rows->first();
        if ($assignment->scope_type === 'global') {
            return $assignment->scope_unit_id === null ? $assignment : null;
        }
        $unit = DB::table('organizational_units')->where('id', $assignment->scope_unit_id)->where('is_active', true)->first();
        if (! $unit) {
            return null;
        }

        return match ($assignment->scope_type) {
            'audited_eselon1' => $unit->organization_level === 'eselon1' ? $assignment : null,
            'audited_eselon2' => $unit->organization_level === 'eselon2' ? $assignment : null,
            'handling_inspectorate' => $unit->organization_level === 'eselon2' && $unit->classification === 'inspectorate' ? $assignment : null,
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public function permissions(User $user): array
    {
        $assignment = $this->assignment($user);
        if (! $assignment) {
            return [];
        }

        $codes = DB::table('permissions as p')->join('role_permissions as rp', 'p.id', '=', 'rp.permission_id')
            ->where('rp.role_id', $assignment->role_id)->pluck('p.code')->map(fn ($code): string => (string) $code)->all();

        return array_values($codes);
    }

    public function permissionAllowed(User $user, string $code): bool
    {
        return in_array($code, $this->permissions($user), true);
    }

    /**
     * @return Builder<Finding>
     */
    public function findings(User $user): Builder
    {
        $query = Finding::query();
        $assignment = $this->assignment($user);
        if (! $assignment || ! $this->permissionAllowed($user, 'findings.view')) {
            return $query->whereRaw('1 = 0');
        }

        return match ($assignment->scope_type) {
            'global' => $query,
            'handling_inspectorate' => $query->where('handling_unit_id', $assignment->scope_unit_id),
            'audited_eselon2' => $query->where('audited_unit_id', $assignment->scope_unit_id),
            'audited_eselon1' => $query->whereIn('audited_unit_id', DB::table('organizational_units')
                ->select('id')->where('id', $assignment->scope_unit_id)->orWhere(function ($q) use ($assignment) {
                    $q->where('parent_id', $assignment->scope_unit_id)->where('organization_level', 'eselon2');
                })),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function coversReport(User $user, int $reportId): bool
    {
        $assignment = $this->assignment($user);
        if (! $assignment) {
            return false;
        }
        if ($assignment->scope_type === 'global') {
            return true;
        }
        $total = Finding::where('audit_report_id', $reportId)->count();

        return $total > 0 && $this->findings($user)->where('audit_report_id', $reportId)->count() === $total;
    }

    public function authorize(User $user, string $code, ?Finding $finding = null): void
    {
        if (DB::transactionLevel() > 0) {
            $current = DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            abort_unless($current && $current->is_active, 403);
            $assignment = DB::table('user_access_assignments')->where('user_id', $user->id)->whereNull('revoked_at')->lockForUpdate()->first();
            if ($assignment) {
                DB::table('roles')->where('id', $assignment->role_id)->lockForUpdate()->first();
            }
        }
        abort_unless($this->permissionAllowed($user, $code), 403, 'Anda tidak memiliki izin untuk tindakan ini.');
        $prerequisites = match ($code) {
            'findings.finalize' => ['findings.view', 'evidence.view', 'reviews.view', 'finalizations.view'],
            'evidence.review' => ['findings.view', 'evidence.view', 'reviews.view'],
            'evidence.submit', 'evidence.download' => ['findings.view', 'evidence.view'],
            'reports.statement_upload', 'reports.statement_view', 'reports.close', 'reports.reopen' => ['reports.view', 'findings.view'],
            default => [],
        };
        foreach ($prerequisites as $read) {
            abort_unless($this->permissionAllowed($user, $read), 403, 'Permission baca prasyarat belum diberikan.');
        }
        if ($finding !== null) {
            abort_unless($this->findings($user)->whereKey($finding->id)->exists(), 404, 'Data tidak ditemukan.');
        }
    }
}
