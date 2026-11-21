<?php

namespace Database\Seeders;

use App\Enums\BookCopyStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\ScannerDevice;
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
            ['email' => env('DEMO_ADMIN_EMAIL', 'admin@e-perpus.test')],
            [
                'name' => 'Library Administrator',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ],
        );
        $admin->syncRoles([Roles::Administrator]);

        $librarian = User::firstOrCreate(
            ['email' => env('DEMO_LIBRARIAN_EMAIL', 'librarian@e-perpus.test')],
            [
                'name' => 'Library Staff',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ],
        );
        $librarian->syncRoles([Roles::Librarian]);

        $device = ScannerDevice::firstOrCreate(
            ['code' => 'TAB-DEMO1'],
            [
                'name' => 'Front Desk Tablet',
                'pairing_code_hash' => Hash::make(env('DEMO_SCANNER_PAIRING_CODE', '000000')),
                'location' => 'Circulation Desk',
                'is_active' => true,
                'created_by' => $admin->id,
            ],
        );

        if (Book::exists()) {
            return;
        }

        $categories = Category::factory(5)->create();
        $authors = Author::factory(6)->create();
        $publishers = Publisher::factory(3)->create();

        Book::factory(12)
            ->recycle($categories)
            ->recycle($authors)
            ->recycle($publishers)
            ->create()
            ->each(function (Book $book) {
                BookCopy::factory()
                    ->count(fake()->numberBetween(2, 4))
                    ->create(['book_id' => $book->id, 'status' => BookCopyStatus::Available]);
            });

        $this->command?->info("Demo scanner device: {$device->code}");
    }
}
