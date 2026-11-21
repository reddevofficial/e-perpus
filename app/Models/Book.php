<?php

namespace App\Models;

use App\Enums\BookCopyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'isbn',
        'title',
        'category_id',
        'author_id',
        'publisher_id',
        'publication_year',
        'description',
        'cover_image',
        'language',
        'page_count',
    ];

    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
            'page_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    /** Every physical copy loan item, used by borrowing reports. */
    public function loanItems(): HasManyThrough
    {
        return $this->hasManyThrough(LoanItem::class, BookCopy::class);
    }

    public function availableCopies(): HasMany
    {
        return $this->copies()->where('status', BookCopyStatus::Available->value);
    }

    /** Search by ISBN, title, author or inventory number. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%")
                ->orWhereHas('author', fn (Builder $q) => $q->where('name', 'like', "%{$term}%"))
                ->orWhereHas('copies', fn (Builder $q) => $q->where('inventory_number', 'like', "%{$term}%"));
        });
    }
}
