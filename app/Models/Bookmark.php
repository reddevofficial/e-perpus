<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A book a student saved for later. Students are identified by their
 * attendance UUID, never by a local students table.
 */
class Bookmark extends Model
{
    protected $fillable = [
        'student_uuid',
        'book_id',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function scopeForStudent(Builder $query, string $uuid): Builder
    {
        return $query->where('student_uuid', $uuid);
    }
}
