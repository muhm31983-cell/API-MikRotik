<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Run Role Seeder first
        $this->call([
            RoleSeeder::class,
        ]);

        $superAdminRole = Role::where('slug', 'super-admin')->first();

        // 2. Admin User Seeder with Super Admin role
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Super Administrator NOC',
                'email'    => 'admin@example.com',
                'password' => Hash::make('password'),
                'role_id'  => $superAdminRole ? $superAdminRole->id : null,
                'status'   => true,
            ]
        );

        // 3. Bahali user (Super Admin)
        User::updateOrCreate(
            ['email' => 'bahali@noc.com'],
            [
                'name'     => 'Bahali',
                'email'    => 'bahali@noc.com',
                'password' => Hash::make('password'),
                'role_id'  => $superAdminRole ? $superAdminRole->id : null,
                'status'   => true,
            ]
        );

        // 3. Seeders for NOC & Attendance
        $this->call([
            AlertRuleSeeder::class,
            DeviceSeeder::class,
            SettingSeeder::class,
            PegawaiSeeder::class,
        ]);
    }
}
