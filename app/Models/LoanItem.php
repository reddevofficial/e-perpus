<?php

namespace App\Models;

use App\Enums\BookCondition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'book_copy_id',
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

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function bookReturn(): BelongsTo
    {
        return $this->belongsTo(BookReturn::class);
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    /**
     * Copies still out, matched by the code printed on the copy: the nomor induk
     * buku (`inventory_number`) or its barcode. Used by the desk scanner on the
     * Loans page to open the return dialog for the loan holding that copy.
     */
    public function scopeOpenForCode(Builder $query, string $code): Builder
    {
        $code = trim($code);

        if ($code === '') {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereNull('returned_at')
            ->whereHas('bookCopy', function (Builder $copy) use ($code): void {
                $copy->where('inventory_number', $code)
                    ->orWhere('barcode', $code);
            });
    }
}
