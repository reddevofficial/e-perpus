<?php

namespace App\Models\Attendance;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Read-only view of a student row in the ICT Project attendance database.
 *
 * This model exists so read screens (Filament tables) can use a normal
 * Eloquent query. It is intentionally write-proof: saving or deleting throws.
 * The table and key columns follow config/absensi.php, and the alias projection
 * (uuid / name / student_number / class / is_active) comes from
 * StudentLookupService so every screen uses the same mapping.
 */
class AttendanceStudent extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public function getConnectionName(): ?string
    {
        return config('absensi.connection') ?: parent::getConnectionName();
    }

    public function getTable(): string
    {
        return (string) (config('absensi.table') ?: parent::getTable());
    }

    public function getKeyName(): string
    {
        return (string) (config('absensi.columns.uuid') ?: parent::getKeyName());
    }

    public function save(array $options = []): bool
    {
        throw new LogicException('Attendance student records are read-only.');
    }

    public function delete(): ?bool
    {
        throw new LogicException('Attendance student records are read-only.');
    }
}
