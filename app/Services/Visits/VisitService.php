<?php

namespace App\Services\Visits;

use App\DTOs\StudentData;
use App\Enums\BorrowingRequestStatus;
use App\Exceptions\DuplicateBorrowingRequestException;
use App\Models\BorrowingRequest;
use App\Models\Visit;
use App\Services\ActivityLogger;
use App\Services\Borrowing\BorrowingRequestService;
use App\Services\Student\StudentLookupService;
use Illuminate\Support\Facades\Auth;

/**
 * Records who came to the library and when.
 *
 * A student has one visit per day that keeps the first arrival time. Borrowing
 * always counts as a visit; a visit does not have to lead to a loan.
 */
class VisitService
{
    public function __construct(
        private readonly StudentLookupService $students,
        private readonly BorrowingRequestService $requests,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * `wasRecentlyCreated` on the result tells a first arrival from a repeat scan.
     */
    public function recordVisit(string $uuid): Visit
    {
        return $this->visitOfToday($this->students->findByUuid($uuid));
    }

    /**
     * The visit is kept even when the request itself is refused: the student is
     * in the library either way.
     *
     * @throws DuplicateBorrowingRequestException
     */
    public function recordBorrowing(string $uuid, ?string $ip = null): BorrowingRequest
    {
        $visit = $this->recordVisit($uuid);

        try {
            $request = $this->requests->createFromScan($uuid, null, $ip);
        } catch (DuplicateBorrowingRequestException $e) {
            $this->linkRequest($visit, $e->existingRequest);

            throw $e;
        }

        $this->linkRequest($visit, $request);

        return $request;
    }

    private function visitOfToday(StudentData $student): Visit
    {
        $now = now();

        $visit = Visit::query()->firstOrCreate(
            ['student_uuid' => $student->uuid, 'visit_date' => $now->toDateString()],
            [
                ...$student->toSnapshot(),
                'visited_at' => $now,
                'recorded_by' => Auth::id(),
            ],
        );

        if ($visit->wasRecentlyCreated) {
            $this->logger->log(
                action: 'visit.recorded',
                description: "Kunjungan {$visit->student_name_snapshot} dicatat.",
                subject: $visit,
                properties: ['student_uuid' => $visit->student_uuid],
            );
        }

        return $visit;
    }

    /** A request that already became a loan today stays the reason of the visit. */
    private function linkRequest(Visit $visit, BorrowingRequest $request): void
    {
        if ($visit->borrowingRequest?->status === BorrowingRequestStatus::Borrowed) {
            return;
        }

        $visit->borrowingRequest()->associate($request)->save();
    }
}
