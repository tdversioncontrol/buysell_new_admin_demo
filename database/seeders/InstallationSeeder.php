<?php

namespace Database\Seeders;

use App\Models\Language;
use App\Models\Setting;
use App\Models\User;
use App\Services\DefaultSettingService;
use App\Support\DbCompat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class InstallationSeeder extends Seeder
{
    public function run()
    {
        Role::updateOrCreate(['name' => 'User']);
        Role::updateOrCreate(['name' => 'Super Admin']);

        $user = User::updateOrCreate(['id' => 1], [
            'id'       => 1,
            'name'     => 'admin',
            'email'    => config('installer.admin_area.user.email'),
            'password' => Hash::make(config('installer.admin_area.user.password')),
        ]);
        $user->syncRoles('Super Admin');

        // Separate full-access admin account: keeps write permissions even when
        // DEMO_MODE=true, while the demo admin above stays read-only.
        // Credentials come from REAL_ADMIN_EMAIL / REAL_ADMIN_PASSWORD in .env.
        $realAdminEmail = config('installer.real_admin.email');
        $realAdminPassword = config('installer.real_admin.password');
        $demoAdminEmail = config('installer.admin_area.user.email');
        if ($realAdminEmail && $realAdminPassword && strtolower($realAdminEmail) !== strtolower((string) $demoAdminEmail)) {
            $realAdmin = User::updateOrCreateWithReferralCode(
                ['email' => $realAdminEmail],
                [
                    'name'     => 'Administrator',
                    'email'    => $realAdminEmail,
                    'password' => Hash::make($realAdminPassword),
                ]
            );
            $realAdmin->syncRoles('Super Admin');
        }
        Language::updateOrInsert(
            ['id' => 1],
            [
                'name'            => 'English',
                'name_in_english' => 'English',
                'code'            => 'en',
                'panel_file'      => 'en.json',
                'app_file'        => 'en_app.json',
                'web_file'        => 'en_web.json',
                'image'           => 'language/en.svg'
            ]
        );
        $settings = DefaultSettingService::get();
        foreach ($settings as &$setting) {
            if ($setting['name'] === 'web_setup') {
                $setting['value'] = '0';
            }
        }
        Setting::upsert($settings, ['name'], ['value', 'type']);

        // users/languages were inserted with explicit id 1
        DbCompat::pgsqlSyncSequence('users');
        DbCompat::pgsqlSyncSequence('languages');
    }
}
