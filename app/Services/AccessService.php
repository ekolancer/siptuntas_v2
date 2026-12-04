<?php

namespace App\Services;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
            ->where('r.is_active', true)->select('a.*', 'r.code as role_code')->get();
        if ($rows->count() !== 1) {
            return null;
        }
        $assignment = $rows->first();
        if ($assignment->scope_type === 'verifier_team') {
            $this->lockVerifierTeamScope($user->id);

            return $this->validScope($assignment, null, $assignment->role_code) ? $assignment : null;
        }
        $unit = $assignment->scope_type === 'global' ? null
            : DB::table('organizational_units')->where('id', $assignment->scope_unit_id)->where('is_active', true)->first();

        return $this->validScope($assignment, $unit, $assignment->role_code) ? $assignment : null;
    }

    private function validScope(\stdClass $assignment, ?\stdClass $unit, ?string $roleCode = null, ?bool $hasActiveTeamCoverage = null): bool
    {
        $roleCode ??= DB::table('roles')->where('id', $assignment->role_id)->value('code');
        if (($roleCode === 'auditor') !== ($assignment->scope_type === 'verifier_team')) {
            return false;
        }
        if ($assignment->scope_type === 'verifier_team') {
            return $assignment->scope_unit_id === null && ($hasActiveTeamCoverage ?? DB::table('verifier_team_members as m')->join('verifier_teams as t', 't.id', '=', 'm.verifier_team_id')
                ->join('verifier_team_units as tu', 'tu.verifier_team_id', '=', 't.id')->join('organizational_units as ou', 'ou.id', '=', 'tu.organizational_unit_id')
                ->where('m.user_id', $assignment->user_id)->where('t.is_active', true)->where('ou.is_active', true)->exists());
        }
        if ($assignment->scope_type === 'global') {
            return $assignment->scope_unit_id === null;
        }
        if ($unit === null) {
            return false;
        }

        return match ($assignment->scope_type) {
            'audited_eselon1' => $unit->organization_level === 'eselon1',
            'audited_eselon2' => $unit->organization_level === 'eselon2',
            'handling_inspectorate' => false,
            default => false,
        };
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  list<int>  $findingIds
     * @return array<int, list<int>>
     */
    public function visibleFindingIdsForUsers(Collection $users, array $findingIds, string $permission, ?string $scopeType = null): array
    {
        $userIds = $users->filter(fn (User $user) => $user->is_active)->pluck('id')->all();
        if ($userIds === [] || $findingIds === []) {
            return [];
        }
        $assignments = DB::table('user_access_assignments as a')->join('roles as r', 'r.id', '=', 'a.role_id')
            ->whereIn('a.user_id', $userIds)->whereNull('a.revoked_at')->where('a.valid_from', '<=', now())
            ->where('r.is_active', true)->get(['a.*', 'r.code as role_code']);
        $units = DB::table('organizational_units')->whereIn('id', $assignments->pluck('scope_unit_id')->filter()->unique())
            ->where('is_active', true)->get()->keyBy('id');
        $permissions = DB::table('permissions as p')->join('role_permissions as rp', 'p.id', '=', 'rp.permission_id')
            ->whereIn('rp.role_id', $assignments->pluck('role_id')->unique())
            ->whereIn('p.code', [$permission, 'findings.view'])->get(['rp.role_id', 'p.code'])->groupBy('role_id');
        $findings = DB::table('findings as f')->join('audit_reports as ar', 'ar.id', '=', 'f.audit_report_id')->leftJoin('organizational_units as ou', 'ou.id', '=', 'f.audited_unit_id')
            ->whereIn('f.id', $findingIds)->get(['f.id', 'f.audited_unit_id', 'f.handling_unit_id', 'ar.audited_unit_id as report_unit_id', 'ou.parent_id', 'ou.organization_level']);
        $teamUserIds = $assignments->filter(fn ($assignment) => $assignment->scope_type === 'verifier_team' && $assignment->role_code === 'auditor')
            ->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        $teamCoverage = $teamUserIds === [] ? [] : $this->teamCoverageByUsers(array_values($teamUserIds));
        $visible = [];
        foreach ($assignments->groupBy('user_id') as $userId => $rows) {
            if ($rows->count() !== 1) {
                continue;
            }
            $assignment = $rows->first();
            $coveredUnits = $teamCoverage[(int) $userId] ?? [];
            if (! $this->validScope($assignment, $assignment->scope_type === 'verifier_team' ? null : $units->get($assignment->scope_unit_id), $assignment->role_code, $coveredUnits !== [])
                || ($scopeType !== null && $assignment->scope_type !== $scopeType)) {
                continue;
            }
            $codes = $permissions->get($assignment->role_id, collect())->pluck('code')->all();
            if (! in_array($permission, $codes, true) || ! in_array('findings.view', $codes, true)) {
                continue;
            }
            foreach ($findings as $finding) {
                $allowed = match ($assignment->scope_type) {
                    'global' => true,
                    'handling_inspectorate' => false,
                    'verifier_team' => in_array((int) $finding->report_unit_id, $coveredUnits, true),
                    'audited_eselon2' => (int) $finding->audited_unit_id === (int) $assignment->scope_unit_id,
                    'audited_eselon1' => (int) $finding->audited_unit_id === (int) $assignment->scope_unit_id
                        || ((int) $finding->parent_id === (int) $assignment->scope_unit_id && $finding->organization_level === 'eselon2'),
                    default => false,
                };
                if ($allowed) {
                    $visible[(int) $userId][] = (int) $finding->id;
                }
            }
        }

        return $visible;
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
            'handling_inspectorate' => $query->whereRaw('1 = 0'),
            'verifier_team' => $query->whereIn('findings.audit_report_id', DB::table('audit_reports')->select('audit_reports.id')->whereIn('audit_reports.audited_unit_id', $this->teamUnitIds($user->id))),
            'audited_eselon2' => $query->where('findings.audited_unit_id', $assignment->scope_unit_id),
            'audited_eselon1' => $query->whereIn('findings.audited_unit_id', DB::table('organizational_units')
                ->select('organizational_units.id')->where('organizational_units.id', $assignment->scope_unit_id)->orWhere(function ($q) use ($assignment) {
                    $q->where('organizational_units.parent_id', $assignment->scope_unit_id)->where('organizational_units.organization_level', 'eselon2');
                })),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** @return Builder<AuditReport> */
    public function reports(User $user): Builder
    {
        $assignment = $this->assignment($user);
        $query = AuditReport::query();
        if (! $assignment || ! $this->permissionAllowed($user, 'reports.view')) {
            return $query->whereRaw('1 = 0');
        }
        if ($assignment->scope_type === 'global') {
            return $query;
        }
        if ($assignment->scope_type === 'verifier_team') {
            return $query->whereIn('audited_unit_id', $this->teamUnitIds($user->id));
        }
        if ($assignment->scope_type === 'handling_inspectorate') {
            return $query->whereRaw('1 = 0');
        }

        $unitIds = DB::table('organizational_units')->where('id', $assignment->scope_unit_id)
            ->when($assignment->scope_type === 'audited_eselon1', fn ($units) => $units->orWhere(function ($children) use ($assignment) {
                $children->where('parent_id', $assignment->scope_unit_id)->where('organization_level', 'eselon2');
            }))->where('is_active', true)->pluck('id');

        return $query->whereIn('audited_unit_id', $unitIds);
    }

    public function coversReport(User $user, int $reportId): bool
    {
        $assignment = $this->assignment($user);
        if (! $assignment) {
            return false;
        }

        return $this->reports($user)->whereKey($reportId)->exists();
    }

    /** @return list<int> */
    private function teamUnitIds(int $userId): array
    {
        return $this->teamCoverageByUsers([$userId])[$userId] ?? [];
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, list<int>>
     */
    private function teamCoverageByUsers(array $userIds): array
    {
        $assigned = DB::table('verifier_team_members as m')->join('verifier_teams as t', 't.id', '=', 'm.verifier_team_id')
            ->join('verifier_team_units as tu', 'tu.verifier_team_id', '=', 't.id')
            ->join('organizational_units as ou', 'ou.id', '=', 'tu.organizational_unit_id')
            ->whereIn('m.user_id', $userIds)->where('t.is_active', true)->where('ou.is_active', true)
            ->get(['m.user_id', 'ou.id', 'ou.organization_level']);
        $coverage = [];
        $parentIds = $assigned->where('organization_level', 'eselon1')->pluck('id')->unique()->values();
        $children = $parentIds->isEmpty() ? collect() : DB::table('organizational_units')->whereIn('parent_id', $parentIds)
            ->where('organization_level', 'eselon2')->where('is_active', true)->get(['id', 'parent_id']);
        foreach ($assigned as $unit) {
            $coverage[(int) $unit->user_id][] = (int) $unit->id;
        }
        foreach ($children as $unit) {
            foreach ($assigned->where('id', $unit->parent_id) as $parent) {
                $coverage[(int) $parent->user_id][] = (int) $unit->id;
            }
        }

        return array_map(fn ($ids) => array_values(array_unique($ids)), $coverage);
    }

    private function lockVerifierTeamScope(int $userId): void
    {
        if (DB::transactionLevel() === 0) {
            return;
        }
        $teamIds = DB::table('verifier_team_members')->where('user_id', $userId)->orderBy('verifier_team_id')->pluck('verifier_team_id');
        if ($teamIds->isEmpty()) {
            return;
        }
        $unitIds = DB::table('verifier_team_units')->whereIn('verifier_team_id', $teamIds)->pluck('organizational_unit_id');
        $parentIds = DB::table('organizational_units')->whereIn('id', $unitIds)->where('organization_level', 'eselon2')->pluck('parent_id');
        DB::table('organizational_units')->whereIn('id', $unitIds->merge($parentIds)->filter()->unique())->orderBy('id')->lockForUpdate()->get(['id']);
        DB::table('verifier_teams')->whereIn('id', $teamIds)->orderBy('id')->lockForUpdate()->get(['id']);
        DB::table('verifier_team_members')->where('user_id', $userId)->orderBy('verifier_team_id')->lockForUpdate()->get(['verifier_team_id']);
        DB::table('verifier_team_units')->whereIn('verifier_team_id', $teamIds)->orderBy('verifier_team_id')->orderBy('organizational_unit_id')->lockForUpdate()->get(['verifier_team_id']);
    }

    /** @return array<string, mixed> */
    public function reviewAuthoritySnapshot(User $user, Finding $finding): array
    {
        $assignment = $this->assignment($user);
        abort_unless($assignment && $this->findings($user)->whereKey($finding->id)->exists(), 403);
        $reportUnit = DB::table('audit_reports as r')->join('organizational_units as ou', 'ou.id', '=', 'r.audited_unit_id')
            ->where('r.id', $finding->audit_report_id)->first(['ou.id', 'ou.code', 'ou.name']);
        $reportUnitHierarchy = $reportUnit ? DB::table('organizational_units')->where('id', $reportUnit->id)->first(['id', 'parent_id', 'organization_level']) : null;
        $teams = [];
        if ($assignment->scope_type === 'verifier_team') {
            $memberships = DB::table('verifier_team_members as m')->join('verifier_teams as t', 't.id', '=', 'm.verifier_team_id')
                ->join('verifier_team_units as tu', 'tu.verifier_team_id', '=', 't.id')->join('organizational_units as ou', 'ou.id', '=', 'tu.organizational_unit_id')
                ->where('m.user_id', $user->id)->where('t.is_active', true)->where('ou.is_active', true)
                ->orderBy('t.id')->orderBy('ou.id')->get(['t.id as team_id', 't.code as team_code', 't.name as team_name', 'ou.id as unit_id', 'ou.code as unit_code', 'ou.name as unit_name', 'ou.organization_level', 'ou.parent_id']);
            $teams = $memberships->filter(fn ($row) => $reportUnitHierarchy && ((int) $row->unit_id === (int) $reportUnitHierarchy->id
                || ($row->organization_level === 'eselon1' && $reportUnitHierarchy->organization_level === 'eselon2'
                    && (int) $reportUnitHierarchy->parent_id === (int) $row->unit_id)))
                ->map(fn ($row) => ['id' => (int) $row->team_id, 'code' => $row->team_code, 'name' => $row->team_name,
                    'assigned_unit' => ['id' => (int) $row->unit_id, 'code' => $row->unit_code, 'name' => $row->unit_name]])->values()->all();
        }

        return [
            'reviewer' => ['id' => $user->id, 'name' => $user->name, 'username' => $user->username],
            'scope_type' => $assignment->scope_type,
            'report_unit' => $reportUnit ? ['id' => (int) $reportUnit->id, 'code' => $reportUnit->code, 'name' => $reportUnit->name] : null,
            'teams' => $teams,
            'captured_at' => now()->toIso8601String(),
        ];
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
