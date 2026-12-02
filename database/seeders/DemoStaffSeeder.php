<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('app.demo_mode')) {
            return;
        }

        DB::transaction(function () {
            $email = config('installer.demo_staff.email');
            // Never reset an existing staff account or reactivate a deleted one.
            if (User::withTrashed()->where('email', $email)->exists()) {
                return;
            }

            $role = Role::firstOrCreate(['name' => 'Demo Staff', 'guard_name' => 'web'], ['custom_role' => 1]);
            $role->givePermissionTo(Permission::where('guard_name', 'web')->whereIn('name', [
                'category-list', 'advertisement-list', 'customer-list', 'notification-list',
            ])->get());

            $user = User::createWithReferralCode([
                'name' => 'Demo Staff',
                'email' => $email,
                'password' => Hash::make(config('installer.demo_staff.password')),
            ]);
            $user->assignRole($role);
        });
    }
}
