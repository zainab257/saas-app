<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Organization
            'organization.view',
            'organization.update',
            'organization.delete',
            'organization.manage-members',
            'organization.manage-billing',

            // Projects
            'project.view',
            'project.create',
            'project.update',
            'project.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Organization Owner — full access
        $ownerRole = Role::firstOrCreate(['name' => 'org-owner', 'guard_name' => 'web']);
        $ownerRole->syncPermissions($permissions);

        // Organization Admin — everything except billing and delete org
        $adminRole = Role::firstOrCreate(['name' => 'org-admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions([
            'organization.view',
            'organization.update',
            'organization.manage-members',
            'project.view',
            'project.create',
            'project.update',
            'project.delete',
        ]);

        // Organization Member — view and basic project ops
        $memberRole = Role::firstOrCreate(['name' => 'org-member', 'guard_name' => 'web']);
        $memberRole->syncPermissions([
            'organization.view',
            'project.view',
            'project.create',
            'project.update',
        ]);

        // Super Admin (SaaS owner) — inherits all
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);
    }
}
