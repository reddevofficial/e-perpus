<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Development/demo data only. DatabaseSeeder never calls this in production.
 * Credentials come from DEMO_ADMIN_EMAIL / DEMO_ADMIN_PASSWORD so that no
 * usable password is committed to the repository.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $adminPassword = env('DEMO_ADMIN_PASSWORD');

        if (blank($adminPassword)) {
            $this->command?->warn('DEMO_ADMIN_PASSWORD is not set; skipping demo users.');

            return;
        }

        $admin = User::firstOrCreate(
            ['email' => env('DEMO_ADMIN_EMAIL', 'admin@e-perpus.com')],
            [
                'name' => 'Admin Perpustakaan',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ],
        );
        $admin->syncRoles([Roles::Administrator]);

        $librarian = User::firstOrCreate(
            ['email' => env('DEMO_LIBRARIAN_EMAIL', 'petugas@e-perpus.com')],
            [
                'name' => 'Petugas Perpustakaan',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ],
        );
        $librarian->syncRoles([Roles::Librarian]);

    }
}
