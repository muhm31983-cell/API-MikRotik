<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name'        => 'Super Admin',
                'slug'        => 'super-admin',
                'description' => 'Akses penuh ke seluruh konfigurasi, user management, dan audit log.',
            ],
            [
                'name'        => 'Admin',
                'slug'        => 'admin',
                'description' => 'Akses monitoring dan konfigurasi perangkat MikroTik.',
            ],
            [
                'name'        => 'Operator',
                'slug'        => 'operator',
                'description' => 'Akses monitoring, acknowledge alert, dan troubleshooting terbatas.',
            ],
            [
                'name'        => 'Viewer',
                'slug'        => 'viewer',
                'description' => 'Hanya melihat tampilan monitoring dan statistik tanpa izin perubahan.',
            ],
        ];

        foreach ($roles as $r) {
            Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        // Create Permissions
        $permissions = [
            ['name' => 'View Dashboard', 'slug' => 'view-dashboard', 'module' => 'Dashboard'],
            ['name' => 'Manage Devices', 'slug' => 'manage-devices', 'module' => 'Devices'],
            ['name' => 'Apply Configuration', 'slug' => 'apply-config', 'module' => 'Configuration'],
            ['name' => 'Manage Backups', 'slug' => 'manage-backups', 'module' => 'Configuration'],
            ['name' => 'Acknowledge Alerts', 'slug' => 'ack-alerts', 'module' => 'Alerts'],
            ['name' => 'Manage Incidents', 'slug' => 'manage-incidents', 'module' => 'Incidents'],
            ['name' => 'Run Auto Discovery', 'slug' => 'run-discovery', 'module' => 'Discovery'],
            ['name' => 'Use AI Assistant', 'slug' => 'use-ai-assistant', 'module' => 'AI'],
            ['name' => 'Manage Users', 'slug' => 'manage-users', 'module' => 'Users'],
        ];

        foreach ($permissions as $p) {
            Permission::updateOrCreate(['slug' => $p['slug']], $p);
        }

        // Attach permissions to roles
        $allPermissions = Permission::all();
        $superAdmin = Role::where('slug', 'super-admin')->first();
        $admin = Role::where('slug', 'admin')->first();
        $operator = Role::where('slug', 'operator')->first();
        $viewer = Role::where('slug', 'viewer')->first();

        if ($superAdmin) {
            $superAdmin->permissions()->sync($allPermissions->pluck('id'));
        }

        if ($admin) {
            $adminPerms = Permission::whereIn('slug', [
                'view-dashboard', 'manage-devices', 'apply-config', 'manage-backups',
                'ack-alerts', 'manage-incidents', 'run-discovery', 'use-ai-assistant'
            ])->pluck('id');
            $admin->permissions()->sync($adminPerms);
        }

        if ($operator) {
            $operatorPerms = Permission::whereIn('slug', [
                'view-dashboard', 'manage-devices', 'ack-alerts', 'manage-incidents', 'use-ai-assistant'
            ])->pluck('id');
            $operator->permissions()->sync($operatorPerms);
        }

        if ($viewer) {
            $viewerPerms = Permission::whereIn('slug', [
                'view-dashboard'
            ])->pluck('id');
            $viewer->permissions()->sync($viewerPerms);
        }
    }
}
