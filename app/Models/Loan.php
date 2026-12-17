<?php

namespace App\Models;

use App\Enums\LoanKind;
use App\Enums\LoanStatus;
use App\Support\ReferenceNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use HasFactory;

    /** @var array<string, string> */
    protected $attributes = [
        'kind' => LoanKind::General->value,
    ];

    protected $fillable = [
        'loan_number',
        'kind',
        'borrowing_request_id',
        'student_uuid',
        'student_name_snapshot',
        'student_number_snapshot',
        'student_class_snapshot',
        'staff_id',
        'borrowed_at',
        'due_date',
        'returned_at',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_date' => 'date',
            'returned_at' => 'datetime',
            'status' => LoanStatus::class,
            'kind' => LoanKind::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Loan $loan) {
            $loan->loan_number ??= ReferenceNumber::loan();
            $loan->borrowed_at ??= now();
        });
    }

    public function borrowingRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowingRequest::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function openItems(): HasMany
    {
        return $this->items()->whereNull('returned_at');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(BookReturn::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', LoanStatus::Active);
    }

    /** Ordinary loans, the ones the limit per student is about. */
    public function scopeGeneral(Builder $query): Builder
    {
        return $query->where('kind', LoanKind::General);
    }

    /** Buku paket loans. */
    public function scopeTextbooks(Builder $query): Builder
    {
        return $query->where('kind', LoanKind::Textbook);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', LoanStatus::Completed);
    }

    /**
     * An active loan is overdue when its due date is before today and at
     * least one physical copy is still out. Stored as a query scope rather
     * than a materialised status so the value can never become stale.
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()
            ->whereDate('due_date', '<', today())
            ->whereHas('items', fn (Builder $q) => $q->whereNull('returned_at'));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('loan_number', 'like', "%{$term}%")
                ->orWhere('student_name_snapshot', 'like', "%{$term}%")
                ->orWhere('student_number_snapshot', 'like', "%{$term}%");
        });
    }

    public function isOverdue(): bool
    {
        return $this->status === LoanStatus::Active
            && $this->due_date->isBefore(today())
            && $this->openItems()->exists();
    }

    public function daysOverdue(): int
    {
        return $this->isOverdue() ? (int) $this->due_date->diffInDays(today()) : 0;
    }

    public function hasOpenItems(): bool
    {
        return $this->openItems()->exists();
    }
}
