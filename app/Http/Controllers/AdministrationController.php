<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\UnusedAssetCleanup;
use App\Support\DateTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdministrationController extends Controller
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    /**
     * @return array{string, string, string, list<string>}
     */
    private function definition(string $resource): array
    {
        return match ($resource) {
            'organizations' => ['organizational_units', 'Unit organisasi', 'organizational_units', ['code', 'name', 'parent_id', 'organization_level', 'classification', 'is_active']],
            'users' => ['users', 'Akun pengguna', 'users', ['name', 'username', 'email', 'is_active']],
            'roles' => ['roles', 'Role dan permission', 'roles', ['code', 'name', 'description', 'is_active']],
            default => abort(404),
        };
    }

    private function permission(string $resource, string $action): string
    {
        $base = $this->definition($resource)[2];
        if (in_array($resource, ['organizations', 'users', 'roles'], true) && $action !== 'view') {
            return $base.'.manage';
        }

        return $base.'.'.$action;
    }

    private function assignment(Request $request): ?\stdClass
    {
        return DB::table('user_access_assignments')->where('user_id', $request->user()->id)->whereNull('revoked_at')->where('valid_from', '<=', now())->first();
    }

    /**
     * @return list<int>|null
     */
    private function unitIds(Request $request): ?array
    {
        $a = $this->assignment($request);
        abort_unless($a !== null, 403);
        if ($a->scope_type === 'global') {
            return null;
        }
        if ($a->scope_type === 'handling_inspectorate' || $a->scope_type === 'audited_eselon2') {
            return [(int) $a->scope_unit_id];
        }

        return array_values(array_merge([(int) $a->scope_unit_id], DB::table('organizational_units')->where('parent_id', $a->scope_unit_id)->pluck('id')->map(fn ($id) => (int) $id)->all()));
    }

    private function query(Request $request, string $resource): Builder
    {
        [$table] = $this->definition($resource);
        $q = DB::table($table);
        if ($resource === 'users') {
            return $q->select('id', 'name', 'username', 'email', 'is_active', 'created_at', 'updated_at');
        }
        $units = $this->unitIds($request);
        if ($units !== null) {
            if ($resource === 'organizations') {
                $q->whereIn('organizational_units.id', $units);
            } else {
                abort(403);
            }
        }

        return $q;
    }

    public function index(Request $request, string $resource): Response
    {
        if ($resource === 'tim-verif') {
            return $this->verifierTeams($request);
        }
        [$table,$title,, $columns] = $this->definition($resource);
        $this->access->authorize($request->user(), $this->permission($resource, 'view'));
        if (in_array($resource, ['organizations', 'users', 'roles'], true)) {
            abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        }
        $q = $this->query($request, $resource);
        if ($resource === 'organizations') {
            $q->leftJoin('organizational_units as parent_unit', 'parent_unit.id', '=', 'organizational_units.parent_id')
                ->select('organizational_units.*', 'parent_unit.name as parent_name');
        }
        if (in_array($resource, ['organizations', 'users', 'roles'], true) && in_array($request->input('status'), ['active', 'inactive'], true)) {
            $statusTable = $resource === 'organizations' ? 'organizational_units' : $resource;
            $q->where($statusTable.'.is_active', $request->input('status') === 'active');
        }
        if ($resource === 'organizations') {
            $filters = $request->validate([
                'parent_id' => ['nullable', 'integer', 'exists:organizational_units,id'],
                'organization_level' => ['nullable', Rule::in(['eselon1', 'eselon2'])],
            ]);
            if (! empty($filters['parent_id'])) {
                $q->where('organizational_units.parent_id', $filters['parent_id']);
            }
            if (! empty($filters['organization_level'])) {
                $q->where('organizational_units.organization_level', $filters['organization_level']);
            }
        }
        if ($resource === 'users' && ($request->filled('role_id') || $request->filled('scope_unit_id'))) {
            $q->whereExists(function (Builder $sub) use ($request) {
                $sub->selectRaw('1')->from('user_access_assignments as account_filter')
                    ->whereColumn('account_filter.user_id', 'users.id')
                    ->whereNull('account_filter.revoked_at')
                    ->where('account_filter.valid_from', '<=', now());
                if ($request->filled('role_id')) {
                    $sub->where('account_filter.role_id', $request->input('role_id'));
                }
                if ($request->filled('scope_unit_id')) {
                    $sub->where('account_filter.scope_unit_id', $request->input('scope_unit_id'));
                }
            });
        }
        if ($resource === 'roles' && $request->filled('permission_module')) {
            $q->whereExists(function (Builder $sub) use ($request) {
                $sub->selectRaw('1')->from('role_permissions as filtered_role_permissions')
                    ->join('permissions as filtered_permissions', 'filtered_permissions.id', '=', 'filtered_role_permissions.permission_id')
                    ->whereColumn('filtered_role_permissions.role_id', 'roles.id')
                    ->where('filtered_permissions.module', $request->input('permission_module'));
            });
        }
        if ($request->filled('search')) {
            $search = '%'.mb_substr((string) $request->input('search'), 0, 100).'%';
            $q->where(function (Builder $sub) use ($columns, $search, $resource) {
                foreach (array_intersect($columns, ['name', 'code', 'employee_number', 'username', 'email', 'organizer', 'description', 'position']) as $col) {
                    $qualifiedTable = match ($resource) {
                        'organizations' => 'organizational_units',
                        default => null,
                    };
                    $sub->orWhere($qualifiedTable ? $qualifiedTable.'.'.$col : $col, 'ilike', $search);
                }
                if ($resource === 'organizations') {
                    $sub->orWhere('parent_unit.name', 'ilike', $search);
                }
            });
        }
        if ($resource === 'organizations') {
            $q->orderByRaw('COALESCE(organizational_units.parent_id, organizational_units.id) ASC')
                ->orderByRaw('CASE WHEN organizational_units.parent_id IS NULL THEN 0 ELSE 1 END ASC')
                ->orderBy('organizational_units.name');
        } else {
            $q->orderByDesc(match ($resource) {
                default => 'id',
            });
        }
        if ($resource === 'organizations') {
            $matching = $q->get()->keyBy('id');
            $all = $this->query($request, 'organizations')->orderBy('organizational_units.name')->get()->keyBy('id');
            $included = $matching->keys()->flip();
            foreach ($matching as $unit) {
                $ancestor = $unit;
                $visited = [];
                while ($ancestor->parent_id && ! isset($visited[$ancestor->id])) {
                    $visited[$ancestor->id] = true;
                    $ancestor = $all->get($ancestor->parent_id);
                    if (! $ancestor) {
                        break;
                    }
                    $included->put($ancestor->id, true);
                }
            }
            $ordered = collect();
            $visited = [];
            $walk = function ($parentId, int $depth) use (&$walk, &$visited, $all, $included, $matching, $ordered): void {
                foreach ($all->where('parent_id', $parentId) as $unit) {
                    if (isset($visited[$unit->id])) {
                        continue;
                    }
                    $visited[$unit->id] = true;
                    if ($included->has($unit->id)) {
                        $unit->parent_name = $all->get($unit->parent_id)?->name;
                        $unit->tree_depth = $depth;
                        $unit->is_context = ! $matching->has($unit->id);
                        $ordered->push($unit);
                    }
                    $walk($unit->id, $depth + 1);
                }
            };
            $walk(null, 0);
            foreach ($all as $unit) {
                if ($included->has($unit->id) && ! isset($visited[$unit->id])) {
                    $unit->tree_depth = 0;
                    $unit->is_context = ! $matching->has($unit->id);
                    $unit->parent_name = $all->get($unit->parent_id)?->name;
                    $ordered->push($unit);
                }
            }
            $branches = collect();
            foreach ($ordered as $unit) {
                if ($unit->tree_depth === 0 || $branches->isEmpty()) {
                    $branches->push(collect());
                }
                $branches->last()->push($unit);
            }
            $pages = collect();
            $pageRows = collect();
            foreach ($branches as $branch) {
                if ($pageRows->isNotEmpty() && $pageRows->count() + $branch->count() > 20) {
                    $pages->push($pageRows);
                    $pageRows = collect();
                }
                $pageRows = $pageRows->concat($branch);
            }
            if ($pageRows->isNotEmpty()) {
                $pages->push($pageRows);
            }
            $page = min(max(1, (int) $request->input('page', 1)), max(1, $pages->count()));
            $records = new LengthAwarePaginator($pages->get($page - 1, collect()), max(1, $pages->count()) * 20, 20, $page, ['path' => $request->url(), 'query' => $request->query()]);
            $records = $records->toArray();
            $records['total'] = $ordered->count();
            $offset = $pages->take($page - 1)->sum(fn ($rows) => $rows->count());
            $records['from'] = $ordered->isEmpty() ? null : $offset + 1;
            $records['to'] = $ordered->isEmpty() ? null : $offset + count($records['data']);
        } else {
            $records = $q->paginate(20)->withQueryString();
        }
        $units = in_array($resource, ['organizations', 'users'], true) ? $this->query($request, 'organizations')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'organization_level']) : collect();
        if ($resource === 'organizations') {
            $hierarchy = DB::table('organizational_units')->get(['id', 'parent_id'])->keyBy('id');
            $units->each(function ($unit) use ($hierarchy) {
                $ancestor = $hierarchy->get($unit->id);
                $visited = [];
                $depth = 0;
                while ($ancestor?->parent_id !== null) {
                    if (! $ancestor || isset($visited[$ancestor->id])) {
                        $depth = -1;
                        break;
                    }
                    $visited[$ancestor->id] = true;
                    $ancestor = $hierarchy->get($ancestor->parent_id);
                    $depth++;
                }
                $unit->tree_depth = $depth;
            });
        }
        $options = ['units' => $units, 'roles' => [], 'permissions' => []];
        if (in_array($resource, ['organizations', 'users', 'roles'], true)) {
            $options['roles'] = DB::table('roles')->orderBy('name')->get(['id', 'code', 'name']);
            $options['permissions'] = DB::table('permissions')->orderBy('module')->orderBy('code')->get();
            if ($resource === 'roles') {
                foreach ($records as $row) {
                    $row->permission_ids = DB::table('role_permissions')->where('role_id', $row->id)->pluck('permission_id')->all();
                }
            }
            if ($resource === 'users') {
                $actor = $request->user();
                $canImpersonate = ! $request->attributes->has('impersonation.target')
                    && $this->access->permissionAllowed($actor, 'impersonation.start');
                foreach ($records as $row) {
                    $row->can_impersonate = $canImpersonate
                        && $this->access->impersonationAssignment($actor, (new User)->newFromBuilder((array) $row)) !== null;
                    $row->assignment = DB::table('user_access_assignments as account_assignment')
                        ->leftJoin('roles as assignment_role', 'assignment_role.id', '=', 'account_assignment.role_id')
                        ->leftJoin('organizational_units as assignment_unit', 'assignment_unit.id', '=', 'account_assignment.scope_unit_id')
                        ->where('account_assignment.user_id', $row->id)
                        ->whereNull('account_assignment.revoked_at')
                        ->first(['account_assignment.*', 'assignment_role.name as role_name', 'assignment_unit.name as scope_unit_name']);
                    if ($row->assignment) {
                        $row->assignment->has_active_scope = $this->access->assignment((new User)->newFromBuilder((array) $row)) !== null;
                    }
                }
            }
        }
        $fields = $this->fields($resource, $options);
        if ($resource === 'organizations') {
            $options['organizationParents'] = DB::table('organizational_units')
                ->where('organization_level', 'eselon1')
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        return Inertia::render('Admin/Index', DateTime::payload(compact('resource', 'title', 'records', 'fields', 'options') + [
            'baseUrl' => '/administrasi/'.$resource, 'filters' => [
                'search' => $request->input('search', ''),
                'role_id' => $request->input('role_id', ''),
                'scope_unit_id' => $request->input('scope_unit_id', ''),
                'status' => $request->input('status', ''),
                'parent_id' => $request->input('parent_id', ''),
                'organization_level' => $request->input('organization_level', ''),
                'permission_module' => $request->input('permission_module', ''),
            ],
            'permissions' => collect(['create', 'update', 'archive'])->mapWithKeys(fn ($a) => [$a => $this->access->permissionAllowed($request->user(), $this->permission($resource, $a))])->all() + [
                'delete' => $this->access->permissionAllowed($request->user(), $this->definition($resource)[2].'.delete'),
                'assignAccess' => $this->access->permissionAllowed($request->user(), 'access_assignments.manage'),
                'rolePermissions' => $this->access->permissionAllowed($request->user(), 'roles.manage'),
                'resetPassword' => $this->access->permissionAllowed($request->user(), 'users.reset_password'),
                'resetTotp' => $this->access->permissionAllowed($request->user(), 'users.reset_totp'),
            ],
        ]));
    }

    private function verifierTeams(Request $request): Response
    {
        $this->access->authorize($request->user(), 'verifier_teams.view');
        abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        $teams = DB::table('verifier_teams')->orderBy('name')->paginate(30)->withQueryString();
        foreach ($teams as $team) {
            $team->members = DB::table('verifier_team_members as m')->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('m.verifier_team_id', $team->id)->orderBy('u.name')->get(['u.id', 'u.name', 'u.username']);
            $team->units = DB::table('verifier_team_units as tu')->join('organizational_units as ou', 'ou.id', '=', 'tu.organizational_unit_id')
                ->where('tu.verifier_team_id', $team->id)->orderBy('ou.name')->get(['ou.id', 'ou.code', 'ou.name', 'ou.organization_level']);
        }
        $users = DB::table('users as u')->join('user_access_assignments as a', 'a.user_id', '=', 'u.id')
            ->join('roles as r', 'r.id', '=', 'a.role_id')->where('u.is_active', true)->where('r.code', 'auditor')->where('r.is_active', true)
            ->where('a.scope_type', 'verifier_team')->whereNull('a.revoked_at')->where('a.valid_from', '<=', now())->orderBy('u.name')->get(['u.id', 'u.name', 'u.username']);
        $unitReservations = DB::table('verifier_team_units as tu')->join('verifier_teams as t', 't.id', '=', 'tu.verifier_team_id')
            ->join('organizational_units as ou', 'ou.id', '=', 'tu.organizational_unit_id')->orderBy('t.name')->orderBy('ou.name')
            ->get(['t.id as team_id', 't.name as team_name', 't.code as team_code', 't.is_active as team_is_active', 'ou.id', 'ou.parent_id', 'ou.code', 'ou.name', 'ou.organization_level']);
        $units = DB::table('organizational_units')->where('is_active', true)->whereIn('organization_level', ['eselon1', 'eselon2'])->orderBy('name')
            ->get(['id', 'parent_id', 'code', 'name', 'organization_level']);

        return Inertia::render('Admin/VerifierTeams', DateTime::payload([
            'teams' => $teams, 'users' => $users, 'units' => $units, 'unitReservations' => $unitReservations,
            'permissions' => ['create' => $this->access->permissionAllowed($request->user(), 'verifier_teams.manage'),
                'update' => $this->access->permissionAllowed($request->user(), 'verifier_teams.manage'),
                'delete' => $this->access->permissionAllowed($request->user(), 'verifier_teams.delete')],
        ]));
    }

    public function saveVerifierTeam(Request $request, ?int $id = null): RedirectResponse
    {
        $this->access->authorize($request->user(), 'verifier_teams.manage');
        abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:100', Rule::unique('verifier_teams', 'code')->ignore($id)],
            'name' => 'required|string|max:255', 'is_active' => 'required|boolean',
            'members' => 'present|array', 'members.*' => 'required|integer|distinct|exists:users,id',
            'units' => 'present|array', 'units.*' => 'required|integer|distinct|exists:organizational_units,id',
            'reason' => 'nullable|string|max:2000',
        ]);
        $unitIds = array_map('intval', $data['units']);
        if ($unitIds === []) {
            throw ValidationException::withMessages(['units' => 'Pilih minimal satu unit kerja untuk tim.']);
        }
        DB::transaction(function () use ($id, $data, $unitIds) {
            DB::table('organizational_units')->orderBy('id')->select('id')->lockForUpdate()->get();
            if ($id !== null) {
                DB::table('verifier_teams')->where('id', $id)->lockForUpdate()->firstOrFail();
            }
            $members = array_map('intval', $data['members']);
            if ($members !== []) {
                $valid = DB::table('users as u')->join('user_access_assignments as a', 'a.user_id', '=', 'u.id')
                    ->join('roles as r', 'r.id', '=', 'a.role_id')->whereIn('u.id', $members)->where('u.is_active', true)
                    ->where('r.code', 'auditor')->where('r.is_active', true)->where('a.scope_type', 'verifier_team')
                    ->whereNull('a.scope_unit_id')->whereNull('a.revoked_at')->where('a.valid_from', '<=', now())->count();
                if ($valid !== count(array_unique($members))) {
                    throw ValidationException::withMessages(['members' => 'Anggota harus akun aktif dengan role Verifikator.']);
                }
            }
            $selected = DB::table('organizational_units')->whereIn('id', $unitIds)->where('is_active', true)->get();
            if ($selected->count() !== count(array_unique($unitIds))) {
                throw ValidationException::withMessages(['units' => 'Pilih unit kerja aktif.']);
            }
            $selectedById = $selected->keyBy('id');
            foreach ($selected as $unit) {
                if ($unit->organization_level === 'eselon2') {
                    if (isset($selectedById[$unit->parent_id])) {
                        throw ValidationException::withMessages(['units' => 'Pilih Eselon I saja atau unit Eselon II secara eksplisit; keduanya tidak perlu dipilih sekaligus.']);
                    }
                }
            }
            foreach ($selected as $unit) {
                if (! in_array($unit->organization_level, ['eselon1', 'eselon2'], true)) {
                    throw ValidationException::withMessages(['units' => 'Penugasan hanya menerima Eselon I atau II.']);
                }
                if ($unit->organization_level === 'eselon2') {
                    if ($unit->parent_id === null || ! DB::table('organizational_units')->where('id', $unit->parent_id)->where('organization_level', 'eselon1')->exists()) {
                        throw ValidationException::withMessages(['units' => 'Unit Eselon II harus berada di bawah Eselon I.']);
                    }
                }
                $overlap = DB::table('verifier_team_units as tu')->join('organizational_units as assigned', 'assigned.id', '=', 'tu.organizational_unit_id')
                    ->where('tu.verifier_team_id', '!=', $id ?? 0)->where(function ($query) use ($unit) {
                        $query->where('tu.organizational_unit_id', $unit->id);
                        if ($unit->organization_level === 'eselon1') {
                            $query->orWhere('assigned.parent_id', $unit->id);
                        } else {
                            $query->orWhere('tu.organizational_unit_id', $unit->parent_id);
                        }
                    })->exists();
                if ($overlap) {
                    throw ValidationException::withMessages(['units' => 'Unit atau induk/turunannya sudah ditugaskan ke tim lain.']);
                }
            }
            if ($id) {
                DB::table('verifier_teams')->where('id', $id)->lockForUpdate()->firstOrFail();
                DB::table('verifier_teams')->where('id', $id)->update(['code' => $data['code'], 'name' => $data['name'], 'is_active' => $data['is_active'], 'updated_at' => now()]);
            } else {
                $id = DB::table('verifier_teams')->insertGetId(['code' => $data['code'], 'name' => $data['name'], 'is_active' => $data['is_active'], 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('verifier_team_members')->where('verifier_team_id', $id)->delete();
            DB::table('verifier_team_units')->where('verifier_team_id', $id)->delete();
            foreach ($members as $member) {
                DB::table('verifier_team_members')->insert(['verifier_team_id' => $id, 'user_id' => $member, 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach ($unitIds as $unitId) {
                DB::table('verifier_team_units')->insert(['verifier_team_id' => $id, 'organizational_unit_id' => $unitId, 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->audit->record('verifier_teams.saved', 'verifier_teams', $id, ['members' => $members, 'units' => $unitIds, 'is_active' => $data['is_active']], $data['reason'] ?? 'Perubahan tim verifikator.');
        });

        return back()->with('success', 'Tim verifikator disimpan.');
    }

    public function updateVerifierTeam(Request $request, int $id): RedirectResponse
    {
        return $this->saveVerifierTeam($request, $id);
    }

    public function destroyVerifierTeam(Request $request, int $id): RedirectResponse
    {
        $this->access->authorize($request->user(), 'verifier_teams.delete');
        abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        $data = $request->validate(['confirmation' => 'required|in:HAPUS', 'reason' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($id, $data) {
            $team = DB::table('verifier_teams')->where('id', $id)->lockForUpdate()->first();
            abort_unless($team, 404);
            $members = DB::table('verifier_team_members')->where('verifier_team_id', $id)->pluck('user_id')->map(fn ($userId) => (int) $userId)->all();
            $units = DB::table('verifier_team_units')->where('verifier_team_id', $id)->pluck('organizational_unit_id')->map(fn ($unitId) => (int) $unitId)->all();
            $this->audit->record('verifier_teams.deleted', 'verifier_teams', $id, ['code' => $team->code, 'members' => $members, 'units' => $units], $data['reason'] ?? 'Penghapusan permanen tim verifikator.');
            DB::table('verifier_teams')->where('id', $id)->delete();
        });

        return redirect()->route('admin.index', ['resource' => 'tim-verif'])->with('success', 'Tim dihapus. Keanggotaan dan cakupan akses tim ini dicabut; laporan serta riwayat pemeriksaan tetap tersimpan.');
    }

    /**
     * @param  array{units: Collection<int, \stdClass>, roles: mixed, permissions: mixed}  $options
     * @return array<array-key, mixed>
     */
    private function fields(string $resource, array $options): array
    {
        $field = fn ($name, $label, $type = 'text', $required = false, $opts = []) => compact('name', 'label', 'type', 'required') + ['options' => $opts];
        $units = collect($options['units'])->map(fn ($r) => ['value' => $r->id, 'label' => $r->name, 'tree_depth' => $r->tree_depth ?? null])->all();
        $active = $field('is_active', 'Aktif', 'checkbox');

        return match ($resource) {
            'organizations' => [$field('code', 'Kode', 'text', true), $field('name', 'Nama unit', 'text', true), $field('organization_level', 'Tingkat organisasi', 'select', true, [['value' => 'eselon1', 'label' => 'Eselon I'], ['value' => 'eselon2', 'label' => 'Eselon II']]), $field('classification', 'Klasifikasi', 'select', true, [['value' => 'general', 'label' => 'Unit umum'], ['value' => 'inspectorate', 'label' => 'Inspektorat']]), $field('parent_id', 'Unit induk', 'select', false, $units), $active],
            'users' => [$field('name', 'Nama', 'text', true), $field('username', 'Username', 'text', true), $field('email', 'Email', 'email', true), $field('password', 'Password awal / baru (kosongkan saat tidak diganti)', 'password'), $field('password_confirmation', 'Konfirmasi password', 'password'), $active],
            'roles' => [$field('code', 'Kode role', 'text', true), $field('name', 'Nama role', 'text', true), $field('description', 'Deskripsi', 'textarea'), $active],
            default => abort(404),
        };
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        return $this->save($request, $resource, null);
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        return $this->save($request, $resource, $id);
    }

    private function save(Request $request, string $resource, ?int $id): RedirectResponse
    {
        [$table,,, $columns] = $this->definition($resource);
        $this->access->authorize($request->user(), $this->permission($resource, $id ? 'update' : 'create'));
        if (in_array($resource, ['organizations', 'users', 'roles'], true)) {
            abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        }
        $rules = match ($resource) {
            'organizations' => ['code' => ['required', 'string', 'max:100', Rule::unique($table, 'code')->ignore($id)], 'name' => 'required|string|max:255', 'parent_id' => 'nullable|integer|exists:organizational_units,id', 'organization_level' => 'required|in:eselon1,eselon2', 'classification' => 'required|in:general,inspectorate', 'is_active' => 'required|boolean'],
            'users' => ['name' => 'required|string|max:255', 'username' => ['required', 'alpha_dash', 'max:100', Rule::unique('users', 'username')->ignore($id)], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)], 'is_active' => 'required|boolean', 'password' => [$id ? 'nullable' : 'required', 'string', 'min:12', 'confirmed']],
            'roles' => ['code' => ['required', 'alpha_dash', 'max:100', Rule::unique($table, 'code')->ignore($id)], 'name' => 'required|string|max:255', 'description' => 'nullable|string|max:2000', 'is_active' => 'required|boolean'],
            default => abort(404),
        };
        $data = $request->validate($rules + ['reason' => ['nullable', 'string', 'max:2000']]);
        $data['reason'] ??= 'Pembaruan data administrasi.';
        $storedPath = null;
        try {
            DB::transaction(function () use ($request, $resource, $id, $table, $columns, $data, &$storedPath) {
                if ($resource === 'organizations') {
                    DB::table('organizational_units')->orderBy('id')->select('id')->lockForUpdate()->get();
                }
                $old = $id ? $this->query($request, $resource)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($old !== null, 404);
                }
                $units = $this->unitIds($request);
                $unit = $data['organizational_unit_id'] ?? null;
                if ($units !== null && $unit) {
                    abort_unless(in_array((int) $unit, $units, true), 403);
                }
                if ($resource === 'organizations') {
                    $this->validateOrganization($id, $data);
                }
                if ($resource === 'roles' && $id && ! ($data['is_active'])) {
                    $this->protectManagers('role', $id);
                }
                if ($resource === 'users' && $id && ! ($data['is_active'])) {
                    $this->protectManagers('user', $id);
                }
                $write = array_intersect_key($data, array_flip($columns));
                if ($resource === 'users' && ! empty($data['password'])) {
                    $write['password'] = Hash::make($data['password']);
                }
                $write['updated_at'] = now();
                if ($id) {
                    DB::table($table)->where('id', $id)->update($write);
                    if ($resource === 'users') {
                        DB::table('users')->where('id', $id)->increment('auth_version');
                    }
                } else {
                    $write['created_at'] = now();
                    $id = DB::table($table)->insertGetId($write);
                }
                $auditChanges = array_diff_key($write, array_flip(['password', 'created_at', 'updated_at']));
                if ($old) {
                    $before = [];
                    $after = [];
                    foreach ($auditChanges as $key => $value) {
                        $previous = $old->{$key} ?? null;
                        $same = $previous === $value;
                        if (! $same && $previous !== null && $value !== null) {
                            $same = $key === 'is_active'
                                ? (bool) $previous === (bool) $value
                                : (string) $previous === (string) $value;
                        }
                        if (! $same) {
                            $before[$key] = $previous;
                            $after[$key] = $value;
                        }
                    }
                    $auditChanges = ['before' => $before, 'after' => $after];
                }
                $this->audit->record($resource.($old ? '.updated' : '.created'), $table, $id, $auditChanges, $data['reason'] ?? null);
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }throw $e;
        }

        return back()->with('success', 'Data berhasil disimpan.');
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function validateOrganization(?int $id, array $data): void
    {
        $parentId = (int) ($data['parent_id'] ?? 0);
        $existing = $id ? DB::table('organizational_units')->where('id', $id)->first() : null;
        abort_if($existing && $existing->code === 'BNPB' && $parentId, 422, 'Akar organisasi tidak dapat dipindahkan ke bawah unit lain.');
        abort_if($existing && $parentId && DB::table('organizational_units')->where('parent_id', $id)->where('organization_level', 'eselon1')->exists(), 422, 'Pindahkan anak Eselon I terlebih dahulu sebelum memindahkan unit ini.');
        abort_if($id && $parentId === $id, 422, 'Unit tidak boleh menjadi induk dirinya sendiri.');
        $parent = $parentId ? DB::table('organizational_units')->where('id', $parentId)->first() : null;
        if ($parentId) {
            abort_unless($parent && $parent->is_active, 422, 'Pilih unit induk yang aktif.');
            abort_unless($parent->organization_level === 'eselon1', 422, 'Unit induk harus merupakan Eselon I atau akar organisasi.');
            if ($data['organization_level'] === 'eselon1') {
                abort_if($parent->parent_id !== null, 422, 'Eselon I hanya dapat berada langsung di bawah akar organisasi.');
            }
            $visited = [];
            $ancestor = $parent;
            while ($ancestor) {
                abort_if(($id && (int) $ancestor->id === $id) || isset($visited[$ancestor->id]), 422, 'Pemindahan ini membentuk hubungan induk yang melingkar.');
                $visited[$ancestor->id] = true;
                $ancestor = $ancestor->parent_id ? DB::table('organizational_units')->where('id', $ancestor->parent_id)->first() : null;
            }
        } else {
            abort_unless($data['organization_level'] === 'eselon1', 422, 'Eselon II harus mempunyai unit induk aktif.');
            abort_if((! $existing || $existing->parent_id !== null) && DB::table('organizational_units')->whereNull('parent_id')->when($id, fn ($query) => $query->where('id', '!=', $id))->exists(), 422, 'Akar organisasi sudah tersedia. Pilih unit induk.');
        }
        if ($id && DB::table('organizational_units')->where('parent_id', $id)->exists()) {
            abort_unless($data['organization_level'] === 'eselon1', 422, 'Unit masih mempunyai anak; tingkatnya harus tetap Eselon I.');
        }
        if ($id && $parentId !== (int) ($existing->parent_id ?? 0)) {
            $unitAssignment = DB::table('verifier_team_units as tu')->join('organizational_units as assigned', 'assigned.id', '=', 'tu.organizational_unit_id')
                ->where(function ($query) use ($id, $parentId) {
                    $query->where('tu.organizational_unit_id', $id);
                    if ($parentId) {
                        $query->orWhere('tu.organizational_unit_id', $parentId);
                    }
                    $query->orWhere('assigned.parent_id', $id);
                })->exists();
            abort_unless(! $unitAssignment, 422, 'Perubahan induk berkonflik dengan penugasan Tim Verifikator. Pindahkan penugasan tim terlebih dahulu.');
        }
        if ($id && ! $data['is_active']) {
            $this->assertOrganizationCanDeactivate($id);
        }
    }

    private function assertOrganizationCanDeactivate(int $id): void
    {
        $unit = DB::table('organizational_units')->where('id', $id)->first();
        $blockers = [
            'Akar organisasi tidak dapat dinonaktifkan.' => $unit && ($unit->code === 'BNPB' || ($unit->parent_id === null && ! DB::table('organizational_units')->whereNull('parent_id')->where('id', '!=', $id)->where('is_active', true)->exists())),
            'Nonaktifkan atau pindahkan unit anak terlebih dahulu.' => DB::table('organizational_units')->where('parent_id', $id)->where('is_active', true)->exists(),
            'Alihkan atau cabut penugasan akses unit ini terlebih dahulu.' => DB::table('user_access_assignments')->where('scope_unit_id', $id)->whereNull('revoked_at')->exists(),
        ];
        $blockers['Unit masih ditugaskan kepada Tim Verifikator.'] = DB::table('verifier_team_units')->where('organizational_unit_id', $id)->exists();
        foreach ($blockers as $message => $blocked) {
            if ($blocked) {
                throw ValidationException::withMessages(['reason' => $message]);
            }
        }
    }

    private function protectManagers(string $kind, int $id, string $field = 'is_active'): void
    {
        $managerRoleIds = DB::table('role_permissions as rp')->join('permissions as p', 'p.id', '=', 'rp.permission_id')->whereIn('p.code', ['roles.manage', 'access_assignments.manage'])->groupBy('rp.role_id')->havingRaw('COUNT(DISTINCT p.code) = 2')->pluck('rp.role_id');
        $managers = DB::table('users as u')->join('user_access_assignments as a', 'a.user_id', '=', 'u.id')->join('roles as r', 'r.id', '=', 'a.role_id')->where('u.is_active', true)->where('r.is_active', true)->whereNull('a.revoked_at')->where('a.valid_from', '<=', now())->where('a.scope_type', 'global')->whereIn('a.role_id', $managerRoleIds)->select('u.id', 'a.role_id')->lockForUpdate()->get();
        $others = $managers->filter(fn ($m) => $kind === 'role' ? (int) $m->role_id !== $id : (int) $m->id !== $id);
        if ($managers->contains(fn ($m) => $kind === 'role' ? (int) $m->role_id === $id : (int) $m->id === $id)) {
            if ($others->isEmpty()) {
                throw ValidationException::withMessages([$field => 'Pengelola akses aktif terakhir harus dipertahankan.']);
            }
        }
    }

    public function destroy(Request $request, string $resource, int $id): RedirectResponse
    {
        [$table, , $module] = $this->definition($resource);
        $data = $request->validate(['reason' => 'nullable|string|max:2000', 'confirmation' => 'required|in:HAPUS']);
        $data['reason'] ??= 'Penghapusan permanen data administrasi.';
        try {
            DB::transaction(function () use ($request, $resource, $id, $table, $module, $data) {
                $this->access->authorize($request->user(), $module.'.delete');
                $this->access->authorize($request->user(), $module.'.view');
                if (in_array($resource, ['organizations', 'users', 'roles'], true)) {
                    abort_unless($this->assignment($request)?->scope_type === 'global', 403);
                }
                $record = $this->query($request, $resource)->where($table.'.id', $id)->lockForUpdate()->first();
                abort_unless($record !== null, 404);
                if ($resource === 'organizations') {
                    abort_if($record->code === 'BNPB' || ($record->parent_id === null && ! DB::table('organizational_units')->whereNull('parent_id')->where('id', '!=', $id)->where('is_active', true)->exists()), 422, 'Akar organisasi tidak dapat dihapus.');
                    abort_if(DB::table('organizational_units')->where('parent_id', $id)->exists(), 422, 'Pindahkan unit anak sebelum menghapus unit ini.');
                }
                if ($resource === 'users' && $request->user()->id === $id) {
                    throw ValidationException::withMessages(['reason' => 'Anda tidak dapat menghapus akun sendiri.']);
                }
                if (in_array($resource, ['users', 'roles'], true)) {
                    $this->protectManagers($resource === 'users' ? 'user' : 'role', $id, 'reason');
                }
                foreach (Schema::getTables() as $definition) {
                    $related = $definition['name'];
                    if (in_array($related, ['audit_logs', 'sessions', 'passkeys', 'role_permissions'], true)) {
                        continue;
                    }
                    foreach (Schema::getForeignKeys($related) as $foreign) {
                        if ($foreign['foreign_table'] === $table && count($foreign['columns']) === 1 && DB::table($related)->where($foreign['columns'][0], $id)->exists()) {
                            throw ValidationException::withMessages(['reason' => 'Data masih digunakan oleh relasi atau riwayat transaksi. Pindahkan relasinya atau gunakan Arsipkan/nonaktifkan.']);
                        }
                    }
                }
                $assets = [];
                $this->audit->record($module.'.deleted', $table, $id, ['name' => $record->name ?? null], $data['reason']);
                if ($resource === 'roles') {
                    DB::table('role_permissions')->where('role_id', $id)->delete();
                }
                if ($resource === 'users') {
                    DB::table('sessions')->where('user_id', $id)->delete();
                    DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $id)->delete();
                }
                DB::table($table)->where('id', $id)->delete();
                app(UnusedAssetCleanup::class)->schedule($assets);
            });

        } catch (QueryException $error) {
            if (! in_array((string) $error->getCode(), ['23503', '23000', '40001', '40P01'], true)) {
                throw $error;
            }
            throw ValidationException::withMessages(['reason' => 'Penghapusan dibatalkan karena data masih dipakai atau berubah dalam transaksi lain. Muat ulang dan periksa relasi data.']);
        }

        return back()->with('success', 'Data berhasil dihapus permanen.');
    }

    public function archive(Request $request, string $resource, int $id): RedirectResponse
    {
        [$table] = $this->definition($resource);
        $this->access->authorize($request->user(), $this->permission($resource, 'archive'));
        if (in_array($resource, ['organizations', 'users', 'roles'], true)) {
            abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        }
        $request->validate(['reason' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($request, $resource, $table, $id) {
            abort_unless($this->query($request, $resource)->where('id', $id)->lockForUpdate()->first() !== null, 404);
            if (in_array($resource, ['users', 'roles'], true)) {
                $this->protectManagers($resource === 'users' ? 'user' : 'role', $id);
            }
            if ($resource === 'organizations') {
                $this->assertOrganizationCanDeactivate($id);
            }
            DB::table($table)->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);
            $this->audit->record($resource.'.archived', $table, $id, [], $request->filled('reason') ? $request->string('reason')->toString() : 'Pengarsipan data administrasi.');
        });

        return back()->with('success', 'Data dinonaktifkan.');
    }

    public function rolePermissions(Request $request, int $id): RedirectResponse
    {
        $this->access->authorize($request->user(), 'roles.manage');
        abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        $v = $request->validate(['permissions' => 'present|array', 'permissions.*' => 'integer|distinct|exists:permissions,id', 'reason' => 'nullable|string|max:2000']);
        $v['reason'] ??= 'Perubahan kewenangan atau keamanan akun.';
        DB::transaction(function () use ($v, $id) {
            abort_unless(DB::table('roles')->where('id', $id)->lockForUpdate()->first() !== null, 404);
            $codes = DB::table('permissions')->whereIn('id', $v['permissions'])->pluck('code')->all();
            if (! in_array('roles.manage', $codes, true) || ! in_array('access_assignments.manage', $codes, true)) {
                $this->protectManagers('role', $id, 'permissions');
            }
            DB::table('role_permissions')->where('role_id', $id)->delete();
            foreach ($v['permissions'] as $p) {
                DB::table('role_permissions')->insert(['role_id' => $id, 'permission_id' => $p, 'created_by' => auth()->id(), 'created_at' => now()]);
            }
            DB::table('roles')->where('id', $id)->increment('lock_version');
            $this->audit->record('roles.permissions_changed', 'roles', $id, ['permissions' => $codes], $v['reason']);
        });

        return back()->with('success', 'Permission diperbarui.');
    }

    public function assignAccess(Request $request, int $user): RedirectResponse
    {
        $this->access->authorize($request->user(), 'access_assignments.manage');
        abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        $v = $request->validate(['role_id' => 'required|integer|exists:roles,id', 'scope_type' => 'required|in:global,audited_eselon1,audited_eselon2,verifier_team', 'scope_unit_id' => 'nullable|integer|exists:organizational_units,id', 'reason' => 'nullable|string|max:2000']);
        $v['reason'] ??= 'Perubahan kewenangan atau keamanan akun.';
        DB::transaction(function () use ($v, $user) {
            abort_unless(DB::table('users')->where('id', $user)->lockForUpdate()->first() !== null, 404);
            $this->protectManagers('user', $user, 'role_id');
            abort_unless(DB::table('roles')->where('id', $v['role_id'])->where('is_active', true)->exists(), 422);
            $role = DB::table('roles')->where('id', $v['role_id'])->first();
            $unit = empty($v['scope_unit_id']) ? null : DB::table('organizational_units')->where('id', $v['scope_unit_id'])->where('is_active', true)->first();
            if ($role->code === 'auditor') {
                abort_unless($v['scope_type'] === 'verifier_team' && empty($v['scope_unit_id']), 422, 'Verifikator wajib menggunakan scope Tim Verifikator.');
            } elseif ($v['scope_type'] === 'verifier_team') {
                abort(422, 'Scope Tim Verifikator hanya berlaku untuk role Verifikator.');
            }
            if (in_array($v['scope_type'], ['global', 'verifier_team'], true)) {
                abort_if($unit || ! empty($v['scope_unit_id']), 422, 'Scope global tidak mempunyai unit.');
            } else {
                abort_unless($unit && $unit->organization_level === ($v['scope_type'] === 'audited_eselon1' ? 'eselon1' : 'eselon2'), 422, 'Unit tidak sesuai jenis scope.');
            }
            DB::table('user_access_assignments')->where('user_id', $user)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
            $id = DB::table('user_access_assignments')->insertGetId(['user_id' => $user, 'role_id' => $v['role_id'], 'scope_type' => $v['scope_type'], 'scope_unit_id' => $v['scope_unit_id'] ?? null, 'valid_from' => now(), 'assigned_by' => auth()->id(), 'reason' => $v['reason'], 'created_at' => now(), 'updated_at' => now()]);
            DB::table('users')->where('id', $user)->increment('auth_version');
            $this->audit->record('access_assignments.assigned', 'user_access_assignments', $id, ['user_id' => $user, 'role_id' => $v['role_id'], 'scope_type' => $v['scope_type'], 'scope_unit_id' => $v['scope_unit_id'] ?? null], $v['reason']);
        });

        return back()->with('success', 'Penugasan akses diperbarui.');
    }

    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $this->access->authorize($request->user(), 'users.reset_password');
        abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        $v = $request->validate(['password' => 'required|string|min:12|confirmed', 'reason' => 'nullable|string|max:2000']);
        $v['reason'] ??= 'Perubahan kewenangan atau keamanan akun.';
        DB::transaction(function () use ($v, $id) {
            abort_unless(DB::table('users')->where('id', $id)->lockForUpdate()->first() !== null, 404);
            DB::table('users')->where('id', $id)->update(['password' => Hash::make($v['password']), 'remember_token' => null, 'auth_version' => DB::raw('auth_version + 1'), 'updated_at' => now()]);
            DB::table('sessions')->where('user_id', $id)->delete();
            $this->audit->record('users.password_reset', 'users', $id, ['password_changed' => true], $v['reason']);
        });

        return back()->with('success', 'Password diperbarui dan sesi lama dicabut.');
    }

    public function resetTotp(Request $request, int $id): RedirectResponse
    {
        $this->access->authorize($request->user(), 'users.reset_totp');
        abort_unless($this->assignment($request)?->scope_type === 'global', 403);
        $v = $request->validate(['reason' => 'nullable|string|max:2000']);
        $v['reason'] ??= 'Perubahan kewenangan atau keamanan akun.';
        DB::transaction(function () use ($v, $id) {
            abort_unless(DB::table('users')->where('id', $id)->lockForUpdate()->first() !== null, 404);
            DB::table('users')->where('id', $id)->update(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'remember_token' => null, 'auth_version' => DB::raw('auth_version + 1'), 'updated_at' => now()]);
            DB::table('sessions')->where('user_id', $id)->delete();
            $this->audit->record('users.totp_reset', 'users', $id, ['factor_reset' => true], $v['reason']);
        });

        return back()->with('success', 'TOTP direset. Pengguna wajib mendaftar ulang jika kebijakan mewajibkan TOTP.');
    }
}
