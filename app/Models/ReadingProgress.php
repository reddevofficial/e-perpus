<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How far a student has read a book (0–100). Written from the book detail page
 * in the student area and read by the “Continue reading” dashboard section.
 */
class ReadingProgress extends Model
{
    protected $fillable = [
        'student_uuid',
        'book_id',
        'progress',
        'last_read_at',
    ];

    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'last_read_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function scopeForStudent(Builder $query, string $uuid): Builder
    {
        return $query->where('student_uuid', $uuid);
    }

    public function scopeUnfinished(Builder $query): Builder
    {
        return $query->whereBetween('progress', [1, 99]);
    }
}
