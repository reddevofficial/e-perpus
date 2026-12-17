<?php

namespace App\Models;

use App\Enums\BorrowingRequestStatus;
use App\Enums\VisitPurpose;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's presence in the library on one day.
 */
class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_uuid',
        'student_name_snapshot',
        'student_number_snapshot',
        'student_class_snapshot',
        'visit_date',
        'visited_at',
        'borrowing_request_id',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'visited_at' => 'datetime',
        ];
    }

    public function borrowingRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowingRequest::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }

    /**
     * Derived from the linked request, so a cancelled, rejected or expired
     * request turns the visit back into a plain one by itself.
     *
     * @return Attribute<VisitPurpose, never>
     */
    protected function purpose(): Attribute
    {
        return Attribute::get(fn (): VisitPurpose => in_array(
            $this->borrowingRequest?->status,
            self::borrowingStatuses(),
            true,
        ) ? VisitPurpose::Borrow : VisitPurpose::Visit);
    }

    public function scopeForPurpose(Builder $query, VisitPurpose $purpose): Builder
    {
        $borrowing = fn (Builder $request) => $request->whereIn('status', self::borrowingStatuses());

        return $purpose === VisitPurpose::Borrow
            ? $query->whereHas('borrowingRequest', $borrowing)
            : $query->whereDoesntHave('borrowingRequest', $borrowing);
    }

    /** @return array<int, BorrowingRequestStatus> */
    private static function borrowingStatuses(): array
    {
        return [BorrowingRequestStatus::Pending, BorrowingRequestStatus::Borrowed];
    }
}
