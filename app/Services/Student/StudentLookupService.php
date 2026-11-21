<?php

namespace App\Services\Student;

use App\DTOs\StudentData;
use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reads student identity from the school attendance database.
 *
 * Security notes:
 *  - The connection uses a dedicated read-only account.
 *  - The UUID received from the scanner is always validated and rebound as a
 *    query parameter; no browser supplied identity fields are trusted.
 *  - Failures are closed: if the external database cannot be reached the
 *    student is never accepted.
 *  - Table and column names come from config/absensi.php, never hard-coded.
 */
class StudentLookupService
{
    public function __construct(
        private readonly string $connection = 'absensi',
    ) {}

    public static function make(): self
    {
        return new self(config('absensi.connection', 'absensi'));
    }

    /**
     * @throws StudentNotFoundException
     * @throws StudentInactiveException
     * @throws AttendanceDatabaseUnavailableException
     */
    public function findByUuid(string $uuid): StudentData
    {
        $uuid = strtolower(trim($uuid));

        if (! $this->isValidUuid($uuid)) {
            throw StudentNotFoundException::forUuid(Str::limit($uuid, 40, ''));
        }

        $student = $this->lookup($uuid);

        if ($student === null) {
            throw StudentNotFoundException::forUuid($uuid);
        }

        if (! $student->isActive) {
            throw StudentInactiveException::forName($student->name);
        }

        return $student;
    }

    public function findOrNull(string $uuid): ?StudentData
    {
        $uuid = strtolower(trim($uuid));

        if (! $this->isValidUuid($uuid)) {
            return null;
        }

        return $this->lookup($uuid);
    }

    /**
     * Lightweight health check used by the scanner UI and dashboard.
     */
    public function isAvailable(): bool
    {
        try {
            DB::connection($this->connection)->select('SELECT 1');

            return true;
        } catch (Throwable $e) {
            Log::warning('Attendance database health check failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function connectionName(): string
    {
        return $this->connection;
    }

    private function lookup(string $uuid): ?StudentData
    {
        $cacheTtl = (int) config('absensi.cache_ttl', 0);
        $cacheKey = "absensi:student:{$uuid}";

        if ($cacheTtl > 0) {
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                return StudentData::fromArray($cached);
            }
        }

        try {
            $row = $this->query()->where($this->column('uuid'), $uuid)->first();
        } catch (Throwable $e) {
            Log::error('Attendance database lookup failed', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
            ]);

            throw AttendanceDatabaseUnavailableException::unavailable($e->getMessage());
        }

        if ($row === null) {
            return null;
        }

        $student = $this->normalise((array) $row);

        if ($cacheTtl > 0) {
            Cache::put($cacheKey, $student->toArray(), now()->addSeconds($cacheTtl));
        }

        return $student;
    }

    /**
     * Build the configurable, alias-normalised read query.
     */
    private function query(): Builder
    {
        $columns = config('absensi.columns', []);
        $table = config('absensi.table');

        if (blank($table) || blank($columns['uuid'] ?? null)) {
            throw new \RuntimeException('Attendance database mapping is incomplete. Configure config/absensi.php.');
        }

        $query = DB::connection($this->connection)->table($table);

        $selects = [
            "{$table}.{$columns['uuid']} as uuid",
            "{$table}.{$columns['name']} as name",
        ];

        $selects[] = ($columns['student_number'] ?? null)
            ? "{$table}.{$columns['student_number']} as student_number"
            : DB::raw('NULL as student_number');

        $join = config('absensi.class_join', []);

        if (! empty($join['table'])) {
            $query->leftJoin(
                $join['table'],
                "{$table}.{$join['foreign_key']}",
                '=',
                "{$join['table']}.{$join['owner_key']}",
            );

            $selects[] = "{$join['table']}.{$join['name_column']} as class";
        } else {
            $selects[] = ($columns['class'] ?? null)
                ? "{$table}.{$columns['class']} as class"
                : DB::raw('NULL as class');
        }

        $selects[] = ($columns['is_active'] ?? null)
            ? "{$table}.{$columns['is_active']} as is_active"
            : DB::raw('1 as is_active');

        foreach (config('absensi.additional_conditions', []) as $condition) {
            [$column, $operator, $value] = array_pad($condition, 3, null);
            $qualified = str_contains((string) $column, '.') ? $column : "{$table}.{$column}";
            $query->where($qualified, $operator ?? '=', $value);
        }

        return $query->select($selects);
    }

    private function normalise(array $row): StudentData
    {
        $activeValue = config('absensi.active_value');
        $isActive = true;

        if ($activeValue !== null && $activeValue !== '') {
            $isActive = (string) $row['is_active'] === (string) $activeValue;
        } elseif ($row['is_active'] !== null) {
            $isActive = filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
        }

        return new StudentData(
            uuid: (string) $row['uuid'],
            name: trim((string) $row['name']),
            studentNumber: filled($row['student_number'] ?? null) ? (string) $row['student_number'] : null,
            className: filled($row['class'] ?? null) ? (string) $row['class'] : null,
            isActive: $isActive,
        );
    }

    private function column(string $key): string
    {
        $column = config("absensi.columns.{$key}");

        if (blank($column)) {
            throw new \RuntimeException("Attendance column mapping is missing: {$key}");
        }

        return $column;
    }

    private function isValidUuid(string $uuid): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $uuid,
        );
    }
}
