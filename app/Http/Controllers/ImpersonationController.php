<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImpersonationController extends Controller
{
    public function index(Request $request, AccessService $access): RedirectResponse
    {
        $access->authorize($request->user(), 'impersonation.start');

        return redirect('/administrasi/users');
    }

    public function start(Request $request, AccessService $access, AuditService $audit): RedirectResponse
    {
        $access->authorize($request->user(), 'impersonation.start');
        $data = $request->validate([
            'target_id' => ['required', 'integer', 'exists:users,id'],
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Kata sandi tidak sesuai.']);
        }

        $target = User::query()->where('id', $data['target_id'])->firstOrFail();
        $assignment = $access->impersonationAssignment($request->user(), $target);
        if (! $assignment) {
            throw ValidationException::withMessages(['target_id' => 'Akun ini tidak dapat dipilih untuk impersonasi.']);
        }

        $request->session()->put('impersonation', [
            'actor_id' => $request->user()->id,
            'target_id' => $target->id,
            'target_assignment_id' => $assignment->id,
            'session_key' => (string) Str::uuid(),
            'started_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(15)->toIso8601String(),
        ]);
        $request->session()->regenerate();
        $audit->recordImpersonationSession($request->user(), $target, $request->session()->get('impersonation'));

        return redirect('/dasbor')->with('info', 'Mode lihat sebagai '.$target->name.' aktif selama maksimal 15 menit.');
    }

    public function end(Request $request, AuditService $audit): RedirectResponse
    {
        $state = $request->session()->get('impersonation');
        if (is_array($state)) {
            $actor = User::query()->where('id', $state['actor_id'] ?? null)->first();
            $target = User::query()->where('id', $state['target_id'] ?? null)->first();
            if ($actor && $target) {
                $audit->recordImpersonationEnd($actor, $target, $state);
            }
        }
        $request->session()->forget('impersonation');
        $request->session()->regenerate();

        return redirect('/dasbor')->with('success', 'Mode lihat sebagai pengguna telah berakhir.');
    }
}
