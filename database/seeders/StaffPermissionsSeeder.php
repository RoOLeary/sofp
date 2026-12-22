<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class StaffPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $permissions = [
            'access-admin',
            'manage-users',
            'manage-roles',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate('super-admin', 'web');

        $superAdmin->givePermissionTo($permissions);

        $admin = Role::findOrCreate('admin', 'web');

        $admin->givePermissionTo('access-admin');

        foreach ([
            'event-manager',
            'box-office',
            'check-in',
        ] as $role) {
            Role::findOrCreate($role, 'web');
        }

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
}