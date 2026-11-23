<?php

namespace App\Console\Commands;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Services\Student\StudentAccountSyncService;
use Illuminate\Console\Command;

/**
 * Provisions login accounts for every active student missing one.
 *
 * Meant for the scheduler: students added to the attendance database get their
 * E-Perpus account without anyone running a command per student.
 */
class SyncStudentAccounts extends Command
{
    protected $signature = 'library:sync-student-accounts
                            {--dry-run : Report what would be created without writing}
                            {--limit=0 : Inspect at most this many students (0 = all)}';

    protected $description = 'Create missing student accounts for every active student in the attendance database';

    public function handle(StudentAccountSyncService $sync): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));

        try {
            $report = $sync->sync($dryRun, $limit);
        } catch (AttendanceDatabaseUnavailableException) {
            $this->error('The attendance database cannot be reached. Check the attendance connection.');

            return self::FAILURE;
        }

        $this->info($dryRun ? 'Dry run — nothing was written.' : 'Student accounts synchronised.');
        $this->table(['Inspected', 'Created', 'Already had an account', 'Failed'], [[
            $report['inspected'],
            $report['created'],
            $report['existing'],
            count($report['failed']),
        ]]);

        foreach (array_slice($report['failed'], 0, 20) as $failure) {
            $this->warn("Skipped {$failure['name']} ({$failure['uuid']}): {$failure['reason']}");
        }

        if (count($report['failed']) > 20) {
            $this->warn('… '.(count($report['failed']) - 20).' more failures not shown.');
        }

        return self::SUCCESS;
    }
}
