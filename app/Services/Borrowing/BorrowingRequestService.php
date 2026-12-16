<?php

namespace App\Services\Borrowing;

use App\DTOs\StudentData;
use App\Enums\BorrowingRequestStatus;
use App\Exceptions\DuplicateBorrowingRequestException;
use App\Models\BorrowingRequest;
use App\Models\ScannerDevice;
use App\Services\ActivityLogger;
use App\Services\Settings\SettingsService;
use App\Services\Student\StudentLookupService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns a verified student QR scan into a pending borrowing request.
 *
 * A scan never creates a loan, never reserves a copy and never touches stock.
 * Staff must process the request in the admin panel.
 */
class BorrowingRequestService
{
    public function __construct(
        private readonly StudentLookupService $students,
        private readonly BorrowingEligibilityService $eligibility,
        private readonly SettingsService $settings,
        private readonly ActivityLogger $logger,
    ) {}

    public function createFromScan(string $uuid, ?ScannerDevice $device = null, ?string $ip = null): BorrowingRequest
    {
        // Throws StudentNotFound / StudentInactive / AttendanceDatabaseUnavailable.
        $student = $this->students->findByUuid($uuid);

        // A scan that was never processed would otherwise hold the unique
        // pending slot forever and block the student. Release it first.
        $this->expireStaleForStudent($student->uuid);

        $this->assertNoPendingRequest($student);
        $this->eligibility->assertStudentMayRequest($student->uuid, $student->className);

        try {
            $request = DB::transaction(function () use ($student, $device) {
                return BorrowingRequest::create([
                    ...$student->toSnapshot(),
                    'status' => BorrowingRequestStatus::Pending,
                    'requested_at' => now(),
                    'scanner_device_id' => $device?->getKey(),
                ]);
            });
        } catch (QueryException $e) {
            // The unique pending_key index is the final guard against two
            // simultaneous scans racing past the application check.
            $existing = BorrowingRequest::query()
                ->where('student_uuid', $student->uuid)
                ->where('status', BorrowingRequestStatus::Pending)
                ->first();

            if ($existing) {
                throw new DuplicateBorrowingRequestException($existing);
            }

            throw $e;
        }

        $this->logger->log(
            action: 'borrowing_request.created',
            description: "Permintaan peminjaman {$request->request_number} dibuat untuk {$request->student_name_snapshot}.",
            subject: $request,
            properties: [
                'student_uuid' => $request->student_uuid,
                'scanner_device' => $device?->code,
                'ip' => $ip,
            ],
        );

        return $request->refresh();
    }

    /**
     * Cancels every pending request older than the configured lifetime.
     *
     * @return int number of requests cancelled
     */
    public function expireStale(?int $ttlMinutes = null): int
    {
        $ttl = $ttlMinutes ?? $this->ttlMinutes();

        if ($ttl <= 0) {
            return 0;
        }

        $stale = BorrowingRequest::query()->stale($ttl)->get();

        if ($stale->isEmpty()) {
            return 0;
        }

        $cancelled = DB::transaction(function () use ($stale, $ttl) {
            /** @var Collection<int, BorrowingRequest> $locked */
            $locked = BorrowingRequest::query()
                ->whereIn('id', $stale->modelKeys())
                ->where('status', BorrowingRequestStatus::Pending)
                ->lockForUpdate()
                ->get();

            $reason = "Dibatalkan otomatis: tidak diproses dalam {$ttl} menit.";

            foreach ($locked as $request) {
                $request->markCancelled(null, $reason);

                $this->logger->log(
                    action: 'borrowing_request.expired',
                    description: "Permintaan {$request->request_number} untuk {$request->student_name_snapshot} kedaluwarsa tanpa diproses.",
                    subject: $request,
                    properties: [
                        'student_uuid' => $request->student_uuid,
                        'requested_at' => $request->requested_at?->toDateTimeString(),
                        'ttl_minutes' => $ttl,
                    ],
                );
            }

            return $locked->count();
        }, attempts: 3);

        return $cancelled;
    }

    /**
     * Releases a single student's stale request so a fresh scan can succeed
     * without waiting for the scheduler.
     */
    public function expireStaleForStudent(string $uuid): int
    {
        $ttl = $this->ttlMinutes();

        if ($ttl <= 0) {
            return 0;
        }

        $stale = BorrowingRequest::query()
            ->stale($ttl)
            ->where('student_uuid', $uuid)
            ->first();

        if (! $stale) {
            return 0;
        }

        return DB::transaction(function () use ($stale, $ttl) {
            /** @var BorrowingRequest|null $locked */
            $locked = BorrowingRequest::query()
                ->whereKey($stale->getKey())
                ->where('status', BorrowingRequestStatus::Pending)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return 0;
            }

            $locked->markCancelled(
                null,
                "Dibatalkan otomatis: tidak diproses dalam {$ttl} menit.",
            );

            $this->logger->log(
                action: 'borrowing_request.expired',
                description: "Permintaan {$locked->request_number} untuk {$locked->student_name_snapshot} kedaluwarsa dan dilepas saat pemindaian baru.",
                subject: $locked,
                properties: ['student_uuid' => $locked->student_uuid, 'ttl_minutes' => $ttl],
            );

            return 1;
        }, attempts: 3);
    }

    public function ttlMinutes(): int
    {
        return max(0, $this->settings->getInt('borrowing.pending_request_ttl_minutes', 30));
    }

    private function assertNoPendingRequest(StudentData $student): void
    {
        $pending = BorrowingRequest::query()
            ->pending()
            ->where('student_uuid', $student->uuid)
            ->first();

        if ($pending) {
            throw new DuplicateBorrowingRequestException($pending);
        }

        $maxPending = max(1, $this->settings->getInt('borrowing.max_pending_requests', 1));

        if ($maxPending > 1) {
            $count = BorrowingRequest::query()
                ->pending()
                ->where('student_uuid', $student->uuid)
                ->count();

            if ($count >= $maxPending) {
                throw new DuplicateBorrowingRequestException($pending ?? new BorrowingRequest);
            }
        }
    }
}
