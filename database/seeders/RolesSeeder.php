<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roleAdmin = Role::create(['name' => 'admin']);
        $roleSubscriber = Role::create(['name' => 'subscriber']);

        $rolesIndex = Permission::create(['name' => 'roles.index']);
        $rolesEdit = Permission::create(['name' => 'roles.edit']);
        $rolesCreate = Permission::create(['name' => 'roles.create']);
        $rolesDelete = Permission::create(['name' => 'roles.delete']);

        $usersIndex = Permission::create(['name' => 'users.index']);
        $usersEdit = Permission::create(['name' => 'users.edit']);
        $usersCreate = Permission::create(['name' => 'users.create']);
        $usersDelete = Permission::create(['name' => 'users.delete']);

        $permissionsIndex = Permission::create(['name' => 'permissions.index']);
        $permissionsEdit = Permission::create(['name' => 'permissions.edit']);
        $permissionsCreate = Permission::create(['name' => 'permissions.create']);
        $permissionsDelete = Permission::create(['name' => 'permissions.delete']);

        $permissionsAdmin = [$rolesIndex, $rolesEdit, $rolesCreate, $rolesDelete, $usersIndex, $usersEdit, $usersCreate, $usersDelete, $permissionsIndex, $permissionsEdit, $permissionsCreate, $permissionsDelete];

        $roleAdmin->syncPermissions($permissionsAdmin);
    }
}
