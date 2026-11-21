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

        $this->assertNoPendingRequest($student);
        $this->eligibility->assertStudentMayBorrow($student->uuid, 1);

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
            description: "Pending borrowing request {$request->request_number} created for {$request->student_name_snapshot}.",
            subject: $request,
            properties: [
                'student_uuid' => $request->student_uuid,
                'scanner_device' => $device?->code,
                'ip' => $ip,
            ],
        );

        return $request->refresh();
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
