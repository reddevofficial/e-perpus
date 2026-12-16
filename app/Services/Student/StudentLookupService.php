<?php

namespace App\Services\Student;

use App\DTOs\StudentData;
use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Models\Attendance\AttendanceStudent;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\LazyCollection;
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
    private readonly string $connection;

    public function __construct(?string $connection = null)
    {
        $this->connection = $connection ?? (string) config('absensi.connection', 'absensi');
    }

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
     * Look a student up by NIPD (the student login username). Returns the
     * student even when inactive so callers can decide what to do; the account
     * provisioner rejects inactive students itself.
     *
     * @throws AttendanceDatabaseUnavailableException
     */
    public function findByNipd(string $nipd): ?StudentData
    {
        $nipd = trim($nipd);

        if ($nipd === '' || mb_strlen($nipd) > 30) {
            return null;
        }

        $table = $this->safeIdentifier((string) config('absensi.table'), 'absensi.table');
        $column = (string) (config('absensi.columns.nipd') ?? '');

        if ($column === '' || ! $this->hasColumn($table, $column)) {
            return null;
        }

        try {
            $row = $this->buildLookupQuery()
                ->where($this->safeColumn($column, 'nipd'), $nipd)
                ->first();
        } catch (Throwable $e) {
            Log::error('Attendance database lookup by NIPD failed', [
                'nipd' => $nipd,
                'error' => $e->getMessage(),
            ]);

            throw AttendanceDatabaseUnavailableException::unavailable($e->getMessage());
        }

        return $row === null ? null : $this->normalise((array) $row);
    }

    /**
     * Every active, non-deleted student as a lazy stream, used to keep the
     * student accounts in step with the attendance database.
     *
     * @return LazyCollection<int, StudentData>
     *
     * @throws AttendanceDatabaseUnavailableException
     */
    public function activeStudents(): LazyCollection
    {
        $table = $this->safeIdentifier((string) config('absensi.table'), 'absensi.table');
        $orderColumn = $this->safeColumn((string) config('absensi.primary_key', 'id'), 'primary_key');

        // Neither building the query nor the cursor touches the connection, so
        // failures are converted inside the generator.
        return LazyCollection::make(function () use ($table, $orderColumn) {
            try {
                $query = $this->buildLookupQuery()->orderBy("{$table}.{$orderColumn}");

                foreach ($query->cursor() as $row) {
                    $student = $this->normalise((array) $row);

                    if ($student->isActive) {
                        yield $student;
                    }
                }
            } catch (Throwable $e) {
                Log::error('Attendance database bulk read failed', ['error' => $e->getMessage()]);

                throw AttendanceDatabaseUnavailableException::unavailable($e->getMessage());
            }
        });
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

    /**
     * Read-only directory of students. The query builder is driven entirely by
     * config/absensi.php, is never written to, and only ever SELECTs.
     *
     * Selected aliases: uuid, name, student_number, class, is_active.
     */
    public function query(): EloquentBuilder
    {
        $query = AttendanceStudent::query();
        $this->applyDirectorySelect($query->getQuery());

        return $query;
    }

    /**
     * Apply the configured joins and alias projection to any read query.
     *
     * Shared by the scanner lookup (plain query builder) and the read-only
     * directory (Eloquent builder) so both always see identical data.
     */
    public function applyDirectorySelect(Builder $query, bool $project = true): Builder
    {
        $columns = config('absensi.columns', []);
        $table = $this->safeIdentifier((string) config('absensi.table'), 'absensi.table');

        if (blank($columns['uuid'] ?? null) || blank($columns['name'] ?? null)) {
            throw new \RuntimeException('Attendance database mapping is incomplete. Configure config/absensi.php.');
        }

        $query->from($table);

        $selects = [
            "{$table}.".$this->safeColumn($columns['uuid'], 'uuid').' as uuid',
            "{$table}.".$this->safeColumn($columns['name'], 'name').' as name',
        ];

        $selects[] = ($columns['student_number'] ?? null)
            ? "{$table}.".$this->safeColumn($columns['student_number'], 'student_number').' as student_number'
            : DB::raw('NULL as student_number');

        $nipdColumn = (string) (config('absensi.columns.nipd') ?: 'nipd');

        $selects[] = $this->hasColumn($table, $nipdColumn)
            ? "{$table}.".$this->safeColumn($nipdColumn, 'nipd').' as nipd'
            : DB::raw('NULL as nipd');

        $selects[] = $this->hasColumn($table, (string) config('absensi.columns.birth_date'))
            ? "{$table}.".$this->safeColumn((string) config('absensi.columns.birth_date'), 'birth_date').' as birth_date'
            : DB::raw('NULL as birth_date');

        // Relative photo path (`murid.image_path`), used by the profile page when
        // the attendance website's public URL is configured.
        $photoColumn = (string) (config('absensi.columns.photo') ?? '');
        $selects[] = ($photoColumn !== '' && $this->hasColumn($table, $photoColumn))
            ? "{$table}.".$this->safeColumn($photoColumn, 'photo').' as photo_path'
            : DB::raw('NULL as photo_path');

        $classJoin = config('absensi.class_join', []);
        $joins = $classJoin['joins'] ?? [];

        if (is_array($joins) && $joins !== []) {
            // Composed class name (e.g. tingkat + jurusan + indeks via several
            // joined tables).
            foreach ($joins as $index => $definition) {
                $joinTable = $this->safeIdentifier($definition['table'] ?? '', "absensi.class_join.joins.{$index}.table");
                $first = $this->safeQualifiedColumn($definition['first'] ?? '', $table, "absensi.class_join.joins.{$index}.first");
                $second = $this->safeQualifiedColumn($definition['second'] ?? '', $joinTable, "absensi.class_join.joins.{$index}.second");
                $operator = in_array($definition['operator'] ?? '=', ['=', '<>', '!=', '>', '<', '>=', '<='], true)
                    ? ($definition['operator'] ?? '=')
                    : '=';

                $query->leftJoin($joinTable, $first, $operator, $second);
            }

            $expression = $classJoin['name_expression'] ?? null;

            $selects[] = filled($expression)
                ? DB::raw($this->safeExpression($expression, 'absensi.class_join.name_expression').' as class')
                : DB::raw('NULL as class');
        } elseif (! empty($classJoin['table'])) {
            // Legacy single-join class table.
            $joinTable = $this->safeIdentifier($classJoin['table'], 'absensi.class_join.table');
            $foreignKey = $this->safeColumn($classJoin['foreign_key'], 'absensi.class_join.foreign_key');
            $ownerKey = $this->safeColumn($classJoin['owner_key'], 'absensi.class_join.owner_key');
            $nameColumn = $this->safeColumn($classJoin['name_column'], 'absensi.class_join.name_column');

            $query->leftJoin($joinTable, "{$table}.{$foreignKey}", '=', "{$joinTable}.{$ownerKey}");

            $selects[] = "{$joinTable}.{$nameColumn} as class";
        } else {
            $selects[] = ($columns['class'] ?? null)
                ? "{$table}.".$this->safeColumn($columns['class'], 'class').' as class'
                : DB::raw('NULL as class');
        }

        $selects[] = ($columns['is_active'] ?? null)
            ? "{$table}.".$this->safeColumn($columns['is_active'], 'is_active').' as is_active'
            : DB::raw('1 as is_active');

        // Soft-deleted students are never accepted. Only applied when the
        // configured soft-delete column actually exists on the table.
        if ($this->hasSoftDeleteColumn($table)) {
            $query->whereNull("{$table}.".$this->safeColumn((string) config('absensi.soft_delete_column', 'deleted_at'), 'soft_delete_column'));
        }

        foreach (config('absensi.additional_conditions', []) as $condition) {
            [$column, $operator, $value] = array_pad($condition, 3, null);
            $qualified = str_contains((string) $column, '.') ? $column : "{$table}.{$column}";
            $query->where($qualified, $operator ?? '=', $value);
        }

        return $project ? $query->select($selects) : $query;
    }

    /**
     * Single directory row (raw aliases) for read-only display screens.
     */
    public function findRow(string $uuid): ?object
    {
        $uuid = strtolower(trim($uuid));

        if (! $this->isValidUuid($uuid)) {
            return null;
        }

        try {
            return $this->buildLookupQuery()->where($this->column('uuid'), $uuid)->first();
        } catch (Throwable $e) {
            Log::error('Attendance database lookup failed', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Case-insensitive search across name, student number and UUID.
     */
    public function applySearch(EloquentBuilder|Builder $query, string $term): EloquentBuilder|Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        $table = $this->safeIdentifier((string) config('absensi.table'), 'absensi.table');
        $columns = config('absensi.columns', []);
        $like = '%'.$term.'%';

        return $query->where(function (EloquentBuilder|Builder $query) use ($columns, $table, $like): void {
            foreach (['uuid', 'name', 'student_number'] as $key) {
                if (blank($columns[$key] ?? null)) {
                    continue;
                }

                $query->orWhere("{$table}.".$this->safeColumn($columns[$key], $key), 'like', $like);
            }

            if (filled($columns['nipd'] ?? null) && $this->hasColumn($table, $columns['nipd'])) {
                $query->orWhere("{$table}.".$this->safeColumn($columns['nipd'], 'nipd'), 'like', $like);
            }
        });
    }

    /**
     * Filter by the composed class name (e.g. "XI TKI 1").
     */
    public function applyClassFilter(EloquentBuilder|Builder $query, string $className): EloquentBuilder|Builder
    {
        $className = trim($className);
        $classJoin = config('absensi.class_join', []);
        $expression = $classJoin['name_expression'] ?? null;

        if ($className === '') {
            return $query;
        }

        if (is_array($classJoin['joins'] ?? null) && ($classJoin['joins'] ?? []) !== [] && filled($expression)) {
            return $query->whereRaw('('.$this->safeExpression($expression, 'absensi.class_join.name_expression').') = ?', [$className]);
        }

        return $query->where('class', $className);
    }

    /**
     * Filter by active state using the configured marker value.
     */
    public function applyActiveFilter(EloquentBuilder|Builder $query, bool $active): EloquentBuilder|Builder
    {
        if (! $this->hasActiveColumn()) {
            return $query;
        }

        $table = $this->safeIdentifier((string) config('absensi.table'), 'absensi.table');
        $qualified = "{$table}.".$this->safeColumn($this->column('is_active'), 'is_active');
        $activeValue = config('absensi.active_value');

        if ($activeValue !== null && $activeValue !== '') {
            return $active
                ? $query->where($qualified, '=', $activeValue)
                : $query->where($qualified, '<>', $activeValue);
        }

        return $query->where($qualified, $active ? '=' : '<>', true);
    }

    /**
     * @return array<string, string> class name => class name
     */
    public function classOptions(): array
    {
        $expression = $this->classExpression();

        if ($expression === null) {
            return [];
        }

        try {
            return $this->applyDirectorySelect(DB::connection($this->connection)->query(), project: false)
                ->selectRaw($expression.' as class')
                ->distinct()
                ->orderBy('class')
                ->get()
                ->pluck('class')
                ->filter(fn ($name) => filled($name))
                ->unique()
                ->sort()
                ->mapWithKeys(fn ($name) => [$name => $name])
                ->all();
        } catch (Throwable $e) {
            Log::warning('Attendance class options unavailable', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Raw SQL for the class name, resolved through the validated mapping.
     */
    private function classExpression(): ?string
    {
        $classJoin = config('absensi.class_join', []);
        $joins = $classJoin['joins'] ?? [];
        $table = $this->safeIdentifier((string) config('absensi.table'), 'absensi.table');

        if (is_array($joins) && $joins !== [] && filled($classJoin['name_expression'] ?? null)) {
            return $this->safeExpression($classJoin['name_expression'], 'absensi.class_join.name_expression');
        }

        if (! empty($classJoin['table'])) {
            return $this->safeIdentifier($classJoin['table'], 'absensi.class_join.table')
                .'.'.$this->safeColumn($classJoin['name_column'], 'absensi.class_join.name_column');
        }

        $classColumn = config('absensi.columns.class');

        return filled($classColumn) ? "{$table}.".$this->safeColumn($classColumn, 'class') : null;
    }

    public function hasActiveColumn(): bool
    {
        return filled(config('absensi.columns.is_active'));
    }

    /**
     * @param  array<string, mixed>|object  $row
     */
    public function isRowActive(array|object $row): bool
    {
        $raw = is_array($row) ? ($row['is_active'] ?? null) : ($row->is_active ?? null);
        $activeValue = config('absensi.active_value');

        if ($activeValue !== null && $activeValue !== '') {
            return (string) $raw === (string) $activeValue;
        }

        if ($raw === null) {
            return true;
        }

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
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
            $row = $this->buildLookupQuery()->where($this->column('uuid'), $uuid)->first();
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
    private function buildLookupQuery(): Builder
    {
        return $this->applyDirectorySelect(DB::connection($this->connection)->query());
    }

    private function normalise(array $row): StudentData
    {
        return new StudentData(
            uuid: (string) $row['uuid'],
            name: trim((string) $row['name']),
            studentNumber: filled($row['student_number'] ?? null) ? (string) $row['student_number'] : null,
            nipd: filled($row['nipd'] ?? null) ? trim((string) $row['nipd']) : null,
            className: filled($row['class'] ?? null) ? (string) $row['class'] : null,
            isActive: $this->isRowActive($row),
            birthDate: $this->normaliseDate($row['birth_date'] ?? null),
            photoPath: filled($row['photo_path'] ?? null) ? trim((string) $row['photo_path']) : null,
        );
    }

    /**
     * Attendance dates may arrive as DATE strings, timestamps or nulls. They
     * are normalised to Y-m-d so the rest of the app never sees a raw column.
     */
    private function normaliseDate(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (Throwable) {
            return null;
        }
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

    /**
     * Validate a bare table/column identifier (no dots) before interpolation.
     */
    private function safeIdentifier(string $value, string $configKey): string
    {
        $value = trim($value);

        if ($value === '' || ! preg_match('/^[A-Za-z0-9_]+$/', $value)) {
            throw new \RuntimeException("Invalid identifier in {$configKey}: '{$value}'.");
        }

        return $value;
    }

    /**
     * Validate a column identifier (optionally qualified as `table.column`).
     */
    private function safeColumn(string $value, string $configKey): string
    {
        $value = trim($value);

        if ($value === '' || ! preg_match('/^[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+)?$/', $value)) {
            throw new \RuntimeException("Invalid column in {$configKey}: '{$value}'.");
        }

        return $value;
    }

    /**
     * Validate a `table.column` join operand. A bare column is qualified with
     * the given default table.
     */
    private function safeQualifiedColumn(string $value, string $defaultTable, string $configKey): string
    {
        $value = trim($value);

        if ($value === '') {
            throw new \RuntimeException("Missing column in {$configKey}.");
        }

        if (! preg_match('/^[A-Za-z0-9_]+(?:\.[A-Za-z0-9_]+)?$/', $value)) {
            throw new \RuntimeException("Invalid column in {$configKey}: '{$value}'.");
        }

        return str_contains($value, '.') ? $value : "{$defaultTable}.{$value}";
    }

    /**
     * Raw SQL fragments (e.g. the class-name expression) are validated against
     * a strict token whitelist so a misconfigured value can never inject SQL.
     */
    private function safeExpression(string $value, string $configKey): string
    {
        $value = trim($value);

        if ($value === '' || ! preg_match('/^[A-Za-z0-9_.(),\'"\s]+$/', $value)) {
            throw new \RuntimeException("Invalid expression in {$configKey}. Allowed: identifiers, dots, quotes, commas, parentheses and spaces.");
        }

        return $value;
    }

    /**
     * Optional configured column, checked against the real table so a legacy
     * or partial schema degrades to NULL instead of breaking every query.
     */
    private function hasColumn(string $table, ?string $column): bool
    {
        $column = trim((string) $column);

        if ($column === '') {
            return false;
        }

        static $known = [];
        $key = $this->connection.'|'.$table.'|'.$column;

        if (! array_key_exists($key, $known)) {
            try {
                $known[$key] = Schema::connection($this->connection)->hasColumn($table, $column);
            } catch (Throwable) {
                $known[$key] = false;
            }
        }

        return $known[$key];
    }

    private function hasSoftDeleteColumn(string $table): bool
    {
        return $this->hasColumn($table, config('absensi.soft_delete_column'));
    }
}
