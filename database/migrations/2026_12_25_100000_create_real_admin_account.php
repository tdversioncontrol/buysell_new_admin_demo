<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/*
 * Creates the separate full-access admin account on already-installed systems.
 *
 * Unlike the demo admin (installer.admin_area.user, demoadmin@buysell.com),
 * this super admin keeps write permissions even while DEMO_MODE=true.
 * Runs idempotently: re-running only re-syncs the role.
 */
return new class extends Migration
{
    public function up(): void
    {
        $realAdminEmail = config('installer.real_admin.email');
        $realAdminPassword = config('installer.real_admin.password');
        $demoAdminEmail = config('installer.admin_area.user.email');

        if (! $realAdminEmail || ! $realAdminPassword
            || strtolower((string) $realAdminEmail) === strtolower((string) $demoAdminEmail)) {
            return;
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);

        $admin = User::withTrashed()->where('email', $realAdminEmail)->first();
        if (! $admin) {
            $admin = User::createWithReferralCode([
                'name'     => 'Administrator',
                'email'    => $realAdminEmail,
                'password' => Hash::make($realAdminPassword),
            ]);
        }

        $admin->assignRole($role);
    }

    public function down(): void
    {
        // Intentionally left empty: never delete an admin account on rollback.
    }
};
