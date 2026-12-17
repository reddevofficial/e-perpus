<?php

namespace App\Services\Student;

use App\DTOs\StudentData;
use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Models\User;
use Throwable;

/**
 * Keeps E-Perpus student accounts in step with the attendance database.
 *
 * The attendance database is read-only (no triggers, no writes), so "automatic"
 * provisioning has two halves:
 *  - this service, run by the scheduler (`library:sync-student-accounts`),
 *    creates an account for every active student that does not have one yet;
 *  - the student login page provisions on demand the first time a student
 *    signs in, so a brand-new student never waits for the next sync run.
 */
class StudentAccountSyncService
{
    public function __construct(
        private readonly StudentLookupService $students,
        private readonly StudentAccountService $accounts,
    ) {}

    /**
     * @param  bool  $dryRun  only report what would be created
     * @param  int  $limit  stop after this many inspected students (0 = all)
     * @param  (callable(array{inspected:int,created:int,existing:int,failed:array}, StudentData):void)|null  $onInspected
     *                                                                                                                      called after every inspected student so a
     *                                                                                                                      seeder or console command can draw progress
     * @return array{inspected:int,created:int,existing:int,failed:list<array{uuid:string,name:string,reason:string}>}
     *
     * @throws AttendanceDatabaseUnavailableException
     */
    public function sync(bool $dryRun = false, int $limit = 0, ?callable $onInspected = null): array
    {
        $report = ['inspected' => 0, 'created' => 0, 'existing' => 0, 'failed' => []];

        /** @var array<string, true> $known */
        $known = User::withTrashed()
            ->whereNotNull('student_uuid')
            ->pluck('student_uuid')
            ->mapWithKeys(fn (string $uuid, int|string $key): array => [strtolower($uuid) => true])
            ->all();

        foreach ($this->students->activeStudents() as $student) {
            if ($limit > 0 && $report['inspected'] >= $limit) {
                break;
            }

            $report['inspected']++;

            if (isset($known[strtolower($student->uuid)])) {
                $report['existing']++;
                $onInspected?->__invoke($report, $student);

                continue;
            }

            if ($dryRun) {
                $report['created']++;
                $onInspected?->__invoke($report, $student);

                continue;
            }

            try {
                $this->accounts->provision($student);
            } catch (Throwable $e) {
                $report['failed'][] = [
                    'uuid' => $student->uuid,
                    'name' => $student->name,
                    'reason' => $e->getMessage(),
                ];
                $onInspected?->__invoke($report, $student);

                continue;
            }

            $known[strtolower($student->uuid)] = true;
            $report['created']++;
            $onInspected?->__invoke($report, $student);
        }

        return $report;
    }
}
