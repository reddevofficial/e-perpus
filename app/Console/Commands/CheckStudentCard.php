<?php

namespace App\Console\Commands;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Models\BorrowingRequest;
use App\Models\Loan;
use App\Services\Borrowing\BorrowingEligibilityService;
use App\Services\Borrowing\BorrowingRequestService;
use App\Services\Reporting\OverdueSummaryService;
use App\Services\Student\StudentLookupService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/**
 * Explains what would happen if a card was scanned right now.
 *
 * Read-only: it never creates, changes or deletes a borrowing request, loan or
 * student record. Use it to answer "why did scanning this card not create a
 * borrowing request?".
 */
class CheckStudentCard extends Command
{
    protected $signature = 'library:check-card
                            {uuid : UUID printed in the student QR code}
                            {--json : Output machine readable JSON}';

    protected $description = 'Diagnose a student card scan without writing any data';

    public function handle(
        StudentLookupService $students,
        BorrowingEligibilityService $eligibility,
        BorrowingRequestService $requests,
    ): int {
        $raw = (string) $this->argument('uuid');
        $uuid = strtolower(trim($raw));

        $report = [
            'input' => $raw,
            'uuid' => $uuid,
            'uuid_format_valid' => (bool) preg_match(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                $uuid,
            ),
            'attendance_database' => 'unknown',
            'student_found' => false,
            'student_active' => false,
            'student' => null,
            'pending_request' => null,
            'active_copies' => 0,
            'overdue_copies' => 0,
            'max_copies' => $eligibility->maxCopies(),
            'blocking_reason' => null,
            'would_create_request' => false,
        ];

        $report['attendance_database'] = $students->isAvailable() ? 'reachable' : 'unreachable';

        if (! $report['uuid_format_valid']) {
            $report['blocking_reason'] = 'The QR payload is not a UUID (the tablet rejects it before contacting the server).';

            return $this->render($report);
        }

        try {
            $student = $students->findByUuid($uuid);
        } catch (StudentNotFoundException $e) {
            $report['blocking_reason'] = 'No such student in the attendance database (or the record is soft deleted).';

            return $this->render($report);
        } catch (StudentInactiveException $e) {
            $report['student_found'] = true;
            $report['blocking_reason'] = 'The student exists but is not active in the attendance database.';

            return $this->render($report);
        } catch (AttendanceDatabaseUnavailableException $e) {
            $report['blocking_reason'] = 'The attendance database cannot be reached, so no card can be verified.';

            return $this->render($report);
        }

        $report['student_found'] = true;
        $report['student_active'] = $student->isActive;
        $report['student'] = [
            'name' => $student->name,
            'student_number' => $student->studentNumber,
            'class' => $student->className,
        ];

        try {
            // Mirrors what a real scan does first: abandon stale pending requests.
            $expired = $requests->expireStaleForStudent($uuid);

            if ($expired > 0) {
                $report['expired_stale_requests'] = $expired;
            }

            $pending = BorrowingRequest::query()
                ->where('student_uuid', $uuid)
                ->where('status', 'pending')
                ->latest('requested_at')
                ->first();

            if ($pending) {
                $report['pending_request'] = [
                    'number' => $pending->request_number,
                    'requested_at' => $pending->requested_at?->toIso8601String(),
                ];
                $report['blocking_reason'] = 'A pending borrowing request already exists; the tablet answers 409 "duplicate".';
            }

            $report['active_copies'] = $eligibility->activeCopiesCount($uuid);
            $report['overdue_copies'] = app(OverdueSummaryService::class)->queryForStudent($uuid)->count();
            $report['total_loans'] = Loan::query()->where('student_uuid', $uuid)->count();

            if ($report['blocking_reason'] === null) {
                $eligibility->assertStudentMayRequest($uuid, $student->className);
                $report['would_create_request'] = true;
            }
        } catch (BorrowingNotAllowedException $e) {
            $report['blocking_reason'] = $e->getMessage();
        } catch (Throwable $e) {
            report($e);
            $report['blocking_reason'] = 'Unexpected error: '.$e->getMessage();
        }

        return $this->render($report);
    }

    private function render(array $report): int
    {
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $report['would_create_request'] ? self::SUCCESS : self::FAILURE;
        }

        $this->newLine();
        $this->line('Card: '.$report['uuid']);
        $this->line('UUID format: '.($report['uuid_format_valid'] ? 'valid' : 'INVALID'));
        $this->line('Attendance DB: '.$report['attendance_database']);

        if ($report['student']) {
            $this->line('Student: '.$report['student']['name']
                .' | NISN '.($report['student']['student_number'] ?? '—')
                .' | '.($report['student']['class'] ?? '—'));
        }

        $this->line('On loan: '.$report['active_copies'].' / '.$report['max_copies'].' allowed');
        $this->line('Overdue copies: '.$report['overdue_copies']);

        if ($report['pending_request']) {
            $this->line('Pending request: '.$report['pending_request']['number']
                .' ('.Str::before((string) $report['pending_request']['requested_at'], '+').')');
        }

        $this->newLine();

        if ($report['would_create_request']) {
            $this->info('READY — scanning this card now creates a borrowing request.');

            return self::SUCCESS;
        }

        $this->warn('WOULD NOT CREATE A REQUEST — '.$report['blocking_reason']);

        return self::FAILURE;
    }
}
