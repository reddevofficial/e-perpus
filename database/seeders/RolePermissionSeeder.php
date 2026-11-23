<?php

namespace Database\Seeders;

use App\Support\Roles;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Roles::Permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $administrator = Role::findOrCreate(Roles::Administrator, 'web');
        $administrator->syncPermissions(Roles::Permissions);

        $librarian = Role::findOrCreate(Roles::Librarian, 'web');
        $librarian->syncPermissions(Roles::LibrarianPermissions);

        // Students hold no permissions: their only access is their own profile.
        Role::findOrCreate(Roles::Student, 'web')->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
