<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;

class DemoCustomerSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('app.demo_mode')) {
            throw new RuntimeException('Enable DEMO_MODE=true and clear the configuration cache before creating a demo customer.');
        }

        $mobile = (string) config('app.demo_user_mobile');
        if ($mobile !== '8432100000') {
            throw new RuntimeException('Set DEMO_USER_MOBILE=8432100000 and clear the configuration cache before running this seeder.');
        }

        DB::transaction(function () use ($mobile) {
            $existing = User::withTrashed()->where('mobile', $mobile)->first();

            // Do not overwrite a customer's password, roles or deactivation status.
            if ($existing) {
                if ($existing->trashed()
                    || $existing->getRawOriginal('country_code') !== '91'
                    || $existing->type !== 'phone'
                    || ! $existing->hasRole('User')
                    || $existing->roles()->where('name', '!=', 'User')->exists()
                    || ! Hash::check('123456', (string) $existing->getRawOriginal('password'))) {
                    throw new RuntimeException('An account already uses 8432100000 with different settings. No changes were made; review that account before proceeding.');
                }

                $this->command?->info('The demo customer +91 8432100000 already exists with the requested settings. No changes were made.');

                return;
            }

            $role = Role::where('name', 'User')->where('guard_name', 'web')->first();
            if (! $role) {
                throw new RuntimeException('The User role is missing. Complete the backend installation before creating a demo customer.');
            }

            $user = User::createWithReferralCode([
                'name' => 'Demo User',
                'mobile' => $mobile,
                'country_code' => '91',
                'region_code' => 'in',
                'type' => 'phone',
                'password' => Hash::make('123456'),
            ]);
            $user->assignRole($role);

            $this->command?->info('Created demo customer +91 8432100000 with the User role.');
        });
    }
}
