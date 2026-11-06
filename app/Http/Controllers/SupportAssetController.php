<?php

namespace App\Http\Controllers;

use App\Services\AccessService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupportAssetController extends Controller
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    public function download(Request $request, int $asset): StreamedResponse
    {
        $file = DB::table('file_assets')->where('id', $asset)->first();
        abort_unless($file !== null, 404);

        $allowed = false;
        if ($request->user() !== null && ($this->access->permissionAllowed($request->user(), 'employees.view') || $this->access->permissionAllowed($request->user(), 'trainings.view'))) {
            $assignment = $this->access->assignment($request->user());
            abort_unless($assignment !== null, 404);
            $units = DB::table('organizational_units')->where('is_active', true);
            if ($assignment->scope_type !== 'global') {
                $units->where(function ($query) use ($assignment) {
                    $query->where('id', $assignment->scope_unit_id);
                    if ($assignment->scope_type === 'audited_eselon1') {
                        $query->orWhere('parent_id', $assignment->scope_unit_id);
                    }
                });
            }
            $employeeIds = DB::table('employees')->where('is_active', true)->whereIn('organizational_unit_id', $units->select('id'));
            if ($this->access->permissionAllowed($request->user(), 'employees.view')) {
                $allowed = (clone $employeeIds)->where('photo_asset_id', $asset)->exists();
            }
            if (! $allowed && $this->access->permissionAllowed($request->user(), 'trainings.view')) {
                $allowed = DB::table('employee_trainings')->where('certificate_asset_id', $asset)->whereIn('employee_id', $employeeIds->select('id'))->exists();
            }
        }

        abort_unless($allowed, 404);
        abort_unless($file->storage_disk === 'local' && Storage::disk('local')->exists($file->storage_key), 404);
        $this->audit->record('support_asset.downloaded', 'file_assets', $asset);

        return Storage::disk('local')->download($file->storage_key, $file->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
