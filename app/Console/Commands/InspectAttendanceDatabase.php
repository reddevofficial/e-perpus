<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Discover the real attendance database structure before configuring the
 * mapping in config/absensi.php. Never assume table or column names.
 */
class InspectAttendanceDatabase extends Command
{
    protected $signature = 'absensi:inspect
                            {--table= : Only inspect this table}
                            {--limit=200 : Maximum columns per table}';

    protected $description = 'Inspect the external attendance database schema to configure the student identity mapping';

    public function handle(): int
    {
        $connection = config('absensi.connection', 'absensi');
        $database = config("database.connections.{$connection}.database");

        $this->info("Connection: {$connection} ({$database})");

        try {
            $tables = Schema::connection($connection)->getTables();
        } catch (Throwable $e) {
            $this->error('Cannot connect or read schema: '.$e->getMessage());
            $this->line('Check DB_ABSENSI_* environment variables and that the read-only account can read information_schema.');

            return self::FAILURE;
        }

        $filter = $this->option('table');
        $names = collect($tables)
            ->map(fn ($table) => [
                'name' => is_array($table) ? ($table['name'] ?? null) : ($table->name ?? null),
                'schema' => is_array($table) ? ($table['schema'] ?? null) : ($table->schema ?? null),
            ])
            // MySQL lists every non-system schema; keep only this connection's
            // database so equally named tables elsewhere cannot be inspected.
            ->when($database, fn ($collection) => $collection->filter(
                fn (array $table) => $table['schema'] === null || $table['schema'] === $database
            ))
            ->pluck('name')
            ->filter()
            ->unique()
            ->when($filter, fn ($collection) => $collection->filter(fn ($name) => $name === $filter))
            ->values();

        if ($names->isEmpty()) {
            $this->warn('No tables found.');

            return self::FAILURE;
        }

        $this->line('Tables: '.$names->implode(', '));
        $this->newLine();

        foreach ($names as $name) {
            $columns = Schema::connection($connection)->getColumns($name);
            $this->info("Table: {$name}");

            $this->table(
                ['column', 'type', 'nullable', 'default'],
                collect($columns)->take((int) $this->option('limit'))->map(fn ($column) => [
                    is_array($column) ? $column['name'] : $column->name,
                    is_array($column) ? $column['type_name'] : $column->type_name,
                    is_array($column) ? ($column['nullable'] ? 'yes' : 'no') : ($column->nullable ? 'yes' : 'no'),
                    is_array($column) ? ($column['default'] ?? '') : ($column->default ?? ''),
                ])->all(),
            );
        }

        $this->newLine();
        $this->comment('Next: map the student table and columns in config/absensi.php or ABSENSI_* environment variables.');

        return self::SUCCESS;
    }
}
