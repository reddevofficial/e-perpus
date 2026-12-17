<?php

namespace App\Models;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\Concerns\HasTrash;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookCopy extends Model
{
    use HasFactory, HasTrash;

    protected $fillable = [
        'book_id',
        'inventory_number',
        'condition',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'condition' => BookCondition::class,
            'status' => BookCopyStatus::class,
        ];
    }

    /**
     * Deleted for good, a copy lets go of its loan records. They stay, with the
     * title and number it had last.
     */
    protected static function booted(): void
    {
        static::forceDeleting(function (BookCopy $copy): void {
            $copy->loanItems()->update([
                'book_copy_id' => null,
                'book_title_snapshot' => $copy->book?->title,
                'inventory_number_snapshot' => $copy->inventory_number,
            ]);
        });
    }

    public function book(): BelongsTo
    {
        // Loan records keep their title when the book is in the trash.
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function openLoanItems(): HasMany
    {
        return $this->loanItems()->whereNull('returned_at');
    }

    /**
     * True while the physical copy sits in a loan that has not been returned.
     * Status alone is not trusted for this: staff may edit it by mistake.
     */
    public function hasOpenLoan(): bool
    {
        return $this->openLoanItems()->exists();
    }

    public function hasLoanHistory(): bool
    {
        return $this->loanItems()->exists();
    }

    public function trashBlocker(): ?string
    {
        $loan = $this->openLoanItems()->with('loan')->first()?->loan;

        return $loan
            ? __('panel.trash.copy_borrowed', ['student' => $loan->student_name_snapshot, 'loan' => $loan->loan_number])
            : null;
    }

    public function purgeBlocker(): ?string
    {
        return $this->trashBlocker();
    }

    public function restoreBlocker(): ?string
    {
        return $this->book?->trashed() ? __('panel.trash.copy_of_trashed_book', ['title' => $this->book->title]) : null;
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', BookCopyStatus::Available);
    }

    public function isAvailable(): bool
    {
        return $this->status === BookCopyStatus::Available;
    }

    /**
     * A copy may only be handed out when its status is available AND no open
     * loan item points at it. Used by LoanService before creating a new loan.
     */
    public function isLendable(): bool
    {
        return $this->isAvailable() && ! $this->hasOpenLoan();
    }

    public function label(): string
    {
        return "{$this->inventory_number} — {$this->book?->title}";
    }
}
