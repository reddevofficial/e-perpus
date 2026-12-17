<?php

namespace App\Models;

use App\Enums\BookCondition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'book_copy_id',
        'book_id',
        'book_title_snapshot',
        'inventory_number_snapshot',
        'book_return_id',
        'returned_at',
        'return_condition',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'return_condition' => BookCondition::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LoanItem $item): void {
            $copy = $item->bookCopy;

            $item->book_id ??= $copy?->book_id;
            $item->book_title_snapshot ??= $copy?->book?->title;
            $item->inventory_number_snapshot ??= $copy?->inventory_number;
        });
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /** The title that was lent; null once it is deleted for good. */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    /** Null once the copy is deleted for good; the snapshots still name it. */
    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class)->withTrashed();
    }

    public function bookReturn(): BelongsTo
    {
        return $this->belongsTo(BookReturn::class);
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->book?->title ?? $this->book_title_snapshot);
    }

    protected function inventoryNumber(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->bookCopy?->inventory_number ?? $this->inventory_number_snapshot);
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    /**
     * Copies still out, matched by the nomor induk buku (`inventory_number`)
     * printed on the copy. Used by the desk scanner on the Loans page to open
     * the return dialog for the loan holding that copy.
     */
    public function scopeOpenForCode(Builder $query, string $code): Builder
    {
        $code = trim($code);

        if ($code === '') {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereNull('returned_at')
            ->whereHas('bookCopy', fn (Builder $copy) => $copy->where('inventory_number', $code));
    }
}
