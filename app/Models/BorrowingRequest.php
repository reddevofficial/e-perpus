<?php

namespace App\Models;

use App\Enums\BorrowingRequestStatus;
use App\Support\ReferenceNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BorrowingRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_number',
        'student_uuid',
        'student_name_snapshot',
        'student_number_snapshot',
        'student_class_snapshot',
        'status',
        'pending_key',
        'requested_at',
        'processed_by',
        'processed_at',
        'rejection_reason',
        'scanner_device_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => BorrowingRequestStatus::class,
            'requested_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BorrowingRequest $request) {
            $request->request_number ??= ReferenceNumber::request();
            $request->requested_at ??= now();
            $request->pending_key = $request->status === BorrowingRequestStatus::Pending
                ? $request->student_uuid
                : null;
        });

        static::saving(function (BorrowingRequest $request) {
            $request->pending_key = $request->status === BorrowingRequestStatus::Pending
                ? $request->student_uuid
                : null;
        });
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed();
    }

    public function scannerDevice(): BelongsTo
    {
        return $this->belongsTo(ScannerDevice::class);
    }

    public function loan(): HasOne
    {
        return $this->hasOne(Loan::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', BorrowingRequestStatus::Pending);
    }

    /**
     * Pending requests older than the configured lifetime. They occupy the
     * unique pending_key slot, so they must be released before the student can
     * scan again.
     */
    public function scopeStale(Builder $query, int $ttlMinutes): Builder
    {
        if ($ttlMinutes <= 0) {
            return $query->whereRaw('1 = 0');
        }

        return $query->pending()->where('requested_at', '<', now()->subMinutes($ttlMinutes));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('student_name_snapshot', 'like', "%{$term}%")
                ->orWhere('student_number_snapshot', 'like', "%{$term}%")
                ->orWhere('request_number', 'like', "%{$term}%");
        });
    }

    public function isPending(): bool
    {
        return $this->status === BorrowingRequestStatus::Pending;
    }

    public function isStale(int $ttlMinutes): bool
    {
        return $this->isPending()
            && $ttlMinutes > 0
            && $this->requested_at !== null
            && $this->requested_at->lt(now()->subMinutes($ttlMinutes));
    }

    public function markBorrowed(User $staff): void
    {
        $this->forceFill([
            'status' => BorrowingRequestStatus::Borrowed,
            'processed_by' => $staff->getKey(),
            'processed_at' => now(),
            'pending_key' => null,
        ])->save();
    }

    public function markRejected(User $staff, string $reason): void
    {
        $this->forceFill([
            'status' => BorrowingRequestStatus::Rejected,
            'processed_by' => $staff->getKey(),
            'processed_at' => now(),
            'rejection_reason' => $reason,
            'pending_key' => null,
        ])->save();
    }

    public function markCancelled(?User $staff = null, ?string $reason = null): void
    {
        $this->forceFill([
            'status' => BorrowingRequestStatus::Cancelled,
            'processed_by' => $staff?->getKey(),
            'processed_at' => now(),
            'rejection_reason' => $reason,
            'pending_key' => null,
        ])->save();
    }
}
