<?php

namespace App\Models;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookCopy extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'inventory_number',
        'barcode',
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

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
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
