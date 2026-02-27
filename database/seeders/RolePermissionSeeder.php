<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create permissions
        $permissions = [
            // User management
            ['name' => 'users.view', 'description' => 'View users', 'category' => 'users'],
            ['name' => 'users.create', 'description' => 'Create users', 'category' => 'users'],
            ['name' => 'users.edit', 'description' => 'Edit users', 'category' => 'users'],
            ['name' => 'users.delete', 'description' => 'Delete users', 'category' => 'users'],
            
            // Leak management
            ['name' => 'leaks.view', 'description' => 'View leaks', 'category' => 'leaks'],
            ['name' => 'leaks.create', 'description' => 'Create leaks', 'category' => 'leaks'],
            ['name' => 'leaks.edit', 'description' => 'Edit leaks', 'category' => 'leaks'],
            ['name' => 'leaks.delete', 'description' => 'Delete leaks', 'category' => 'leaks'],
            ['name' => 'leaks.export', 'description' => 'Export leaks', 'category' => 'leaks'],
            
            // Target management
            ['name' => 'targets.view', 'description' => 'View targets', 'category' => 'targets'],
            ['name' => 'targets.create', 'description' => 'Create targets', 'category' => 'targets'],
            ['name' => 'targets.edit', 'description' => 'Edit targets', 'category' => 'targets'],
            ['name' => 'targets.delete', 'description' => 'Delete targets', 'category' => 'targets'],
            
            // Reports
            ['name' => 'reports.view', 'description' => 'View reports', 'category' => 'reports'],
            ['name' => 'reports.create', 'description' => 'Create reports', 'category' => 'reports'],
            ['name' => 'reports.download', 'description' => 'Download reports', 'category' => 'reports'],
            
            // Webhooks
            ['name' => 'webhooks.view', 'description' => 'View webhooks', 'category' => 'webhooks'],
            ['name' => 'webhooks.create', 'description' => 'Create webhooks', 'category' => 'webhooks'],
            ['name' => 'webhooks.edit', 'description' => 'Edit webhooks', 'category' => 'webhooks'],
            ['name' => 'webhooks.delete', 'description' => 'Delete webhooks', 'category' => 'webhooks'],
            
            // Audit logs
            ['name' => 'audit_logs.view', 'description' => 'View audit logs', 'category' => 'audit'],
            ['name' => 'audit_logs.export', 'description' => 'Export audit logs', 'category' => 'audit'],
            
            // Settings
            ['name' => 'settings.view', 'description' => 'View team settings', 'category' => 'settings'],
            ['name' => 'settings.edit', 'description' => 'Edit team settings', 'category' => 'settings'],
            ['name' => 'roles.manage', 'description' => 'Manage roles and permissions', 'category' => 'settings'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }

        // Create roles
        $roles = [
            'Super Admin',
            'Admin',
            'Manager',
            'Team Lead',
            'User',
            'Viewer',
        ];

        $createdRoles = [];
        foreach ($roles as $role) {
            $createdRoles[$role] = Role::updateOrCreate(
                ['name' => $role],
                ['description' => "The $role role for team management"]
            );
        }

        // Assign permissions to roles
        // Super Admin - all permissions
        $superAdminPermissions = Permission::all();
        $createdRoles['Super Admin']->permissions()->syncWithoutDetaching(
            $superAdminPermissions->pluck('id')->toArray()
        );

        // Admin - all except roles.manage
        $adminPermissions = Permission::whereNot('name', 'roles.manage')->get();
        $createdRoles['Admin']->permissions()->syncWithoutDetaching(
            $adminPermissions->pluck('id')->toArray()
        );

        // Manager - view and create with some restrictions
        $managerPermissions = Permission::where('category', 'in', [
            'leaks', 'targets', 'reports', 'users', 'audit'
        ])->get();
        $createdRoles['Manager']->permissions()->syncWithoutDetaching(
            $managerPermissions->pluck('id')->toArray()
        );

        // Team Lead - view leaks and create reports
        $teamLeadPerms = Permission::whereIn('name', [
            'leaks.view',
            'targets.view',
            'reports.view',
            'reports.create',
            'users.view',
        ])->get();
        $createdRoles['Team Lead']->permissions()->syncWithoutDetaching(
            $teamLeadPerms->pluck('id')->toArray()
        );

        // User - basic view and report download
        $userPerms = Permission::whereIn('name', [
            'leaks.view',
            'targets.view',
            'reports.view',
            'reports.download',
        ])->get();
        $createdRoles['User']->permissions()->syncWithoutDetaching(
            $userPerms->pluck('id')->toArray()
        );

        // Viewer - read-only access
        $viewerPerms = Permission::where('name', 'like', '%.view')->get();
        $createdRoles['Viewer']->permissions()->syncWithoutDetaching(
            $viewerPerms->pluck('id')->toArray()
        );
    }
}
