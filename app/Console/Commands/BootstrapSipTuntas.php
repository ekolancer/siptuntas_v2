<?php

namespace App\Console\Commands;

use App\Services\AuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BootstrapSipTuntas extends Command
{
    protected $signature = 'sip-tuntas:bootstrap {--name=} {--email=} {--username=}';

    protected $description = 'Buat pengelola akses pertama dari profil pegawai, tanpa password bawaan.';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama pegawai pengelola');
        $email = $this->option('email') ?: $this->ask('Email pengelola');
        $username = $this->option('username') ?: $this->ask('Username');
        $password = getenv('SIP_TUNTAS_BOOTSTRAP_PASSWORD') ?: $this->secret('Password minimal 12 karakter');
        $data = validator(compact('name', 'email', 'username', 'password'), ['name' => 'required|string|max:255', 'email' => 'required|email|unique:users,email',
            'username' => 'required|alpha_dash|max:100|unique:users,username', 'password' => 'required|string|min:12'])->validate();
        DB::transaction(function () use ($data) {
            $role = DB::table('roles')->where('code', 'sysadmin')->lockForUpdate()->first();
            if (! $role) {
                throw new \RuntimeException('Jalankan php artisan db:seed terlebih dahulu.');
            }
            if (DB::table('user_access_assignments as a')->join('role_permissions as rp', 'rp.role_id', '=', 'a.role_id')
                ->join('permissions as p', 'p.id', '=', 'rp.permission_id')->join('users as u', 'u.id', '=', 'a.user_id')
                ->whereNull('a.revoked_at')->where('u.is_active', true)->where('p.code', 'access_assignments.manage')->exists()) {
                throw new \RuntimeException('Pengelola akses sudah ada. Buat akun tambahan melalui aplikasi.');
            }
            $unit = DB::table('organizational_units')->where('code', 'SYSTEM-SETUP')->value('id');
            if (! $unit) {
                $unit = DB::table('organizational_units')->insertGetId(['code' => 'SYSTEM-SETUP', 'name' => 'Administrasi Sistem (konfigurasi awal)',
                    'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            $employee = DB::table('employees')->insertGetId(['organizational_unit_id' => $unit, 'name' => $data['name'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            $user = DB::table('users')->insertGetId(['employee_id' => $employee, 'name' => $data['name'], 'email' => $data['email'], 'email_verified_at' => now(),
                'username' => $data['username'], 'password' => Hash::make($data['password']), 'is_active' => true, 'auth_version' => 0, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_access_assignments')->insert(['user_id' => $user, 'role_id' => $role->id, 'scope_type' => 'global', 'scope_unit_id' => null,
                'valid_from' => now(), 'reason' => 'Bootstrap pengelola akses pertama', 'created_at' => now(), 'updated_at' => now()]);
            app(AuditService::class)->record('users.bootstrapped', 'user', $user, ['employee_id' => $employee], 'Bootstrap CLI');
        });
        $this->info('Akun pengelola dibuat. Verifikasi profil pegawai dan unit organisasi sebelum penggunaan produksi.');

        return self::SUCCESS;
    }
}
