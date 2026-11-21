<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Creates a small simulated attendance schema for local development or the
 * automated test environment only. It is never used against the real school
 * attendance database and refuses to run in production.
 */
class CreateAttendanceDemoData extends Command
{
    protected $signature = 'absensi:demo {--fresh : Drop and recreate the demo tables}';

    protected $description = 'Create simulated attendance tables for local development and tests (never in production)';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refusing to create demo attendance data in production.');

            return self::FAILURE;
        }

        if (config('absensi.connection') === config('database.default')) {
            $this->error('The attendance connection must be separate from the application database.');

            return self::FAILURE;
        }

        $connection = DB::connection(config('absensi.connection', 'absensi'));

        try {
            $connection->select('SELECT 1');
        } catch (Throwable $e) {
            $this->error('Cannot reach the attendance connection: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            Schema::connection(config('absensi.connection'))->dropIfExists('students');
            Schema::connection(config('absensi.connection'))->dropIfExists('classes');
        }

        $schema = Schema::connection(config('absensi.connection'));

        if (! $schema->hasTable('classes')) {
            $schema->create('classes', function ($table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('students')) {
            $schema->create('students', function ($table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('nisn')->unique();
                $table->string('name');
                $table->unsignedBigInteger('class_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $classes = [
            'X PPLG A' => 'd4f6f4c8-1000-4a1b-8c1a-000000000001',
            'XI PPLG A' => 'd4f6f4c8-1000-4a1b-8c1a-000000000002',
            'XII PPLG A' => 'd4f6f4c8-1000-4a1b-8c1a-000000000003',
        ];

        foreach ($classes as $name => $uuid) {
            $connection->table('classes')->updateOrInsert(
                ['name' => $name],
                ['name' => $name, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        $students = [
            ['uuid' => '9f1b7a10-1111-4a1b-8c1a-000000000101', 'nisn' => '0051234561', 'name' => 'Ayu Lestari', 'class' => 'XI PPLG A'],
            ['uuid' => '9f1b7a10-1111-4a1b-8c1a-000000000102', 'nisn' => '0051234562', 'name' => 'Bagas Pratama', 'class' => 'XI PPLG A'],
            ['uuid' => '9f1b7a10-1111-4a1b-8c1a-000000000103', 'nisn' => '0051234563', 'name' => 'Citra Maharani', 'class' => 'X PPLG A'],
            ['uuid' => '9f1b7a10-1111-4a1b-8c1a-000000000104', 'nisn' => '0051234564', 'name' => 'Dimas Saputra', 'class' => 'XII PPLG A'],
            ['uuid' => '9f1b7a10-1111-4a1b-8c1a-000000000105', 'nisn' => '0051234565', 'name' => 'Eka Wijaya', 'class' => 'X PPLG A'],
            ['uuid' => '9f1b7a10-1111-4a1b-8c1a-000000000106', 'nisn' => '0051234566', 'name' => 'Fajar Nugroho', 'class' => 'XII PPLG A', 'active' => false],
        ];

        $classIds = $connection->table('classes')->pluck('id', 'name');

        foreach ($students as $student) {
            $connection->table('students')->updateOrInsert(
                ['uuid' => $student['uuid']],
                [
                    'nisn' => $student['nisn'],
                    'name' => $student['name'],
                    'class_id' => $classIds[$student['class']] ?? null,
                    'is_active' => $student['active'] ?? true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }

        $this->info('Simulated attendance database is ready ('.count($students).' students).');
        $this->line('Sample UUID: 9f1b7a10-1111-4a1b-8c1a-000000000101 (Ayu Lestari)');

        return self::SUCCESS;
    }
}
