<?php

namespace Database\Seeders;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Services\Student\StudentAccountSyncService;
use Illuminate\Database\Seeder;

/**
 * Recreates the student login accounts from the attendance database.
 *
 * `migrate:fresh --seed` wipes the `users` table, so every account that was
 * provisioned from the ICT Project attendance database disappears. This seeder
 * restores them: for every active student in the attendance database it creates
 * the missing account (NIPD as username, date of birth as password) and leaves
 * existing accounts untouched.
 *
 * The attendance database stays read-only — nothing is ever written back to it.
 *
 * Runtime note: each account hashes its own password, so a full run over ~1,600
 * students takes a few minutes. Set `STUDENT_SEED_LIMIT` to seed only the first
 * N students when you just need a smoke check, or `STUDENT_SEED_ON_MIGRATE=false`
 * to skip this seeder entirely and rely on the hourly scheduler instead.
 */
class StudentAccountSeeder extends Seeder
{
    public function run(StudentAccountSyncService $sync): void
    {
        if (! (bool) config('library.students.seed_on_migrate', true)) {
            $this->note('Student account seeding is disabled (STUDENT_SEED_ON_MIGRATE=false).');

            return;
        }

        $limit = max(0, (int) config('library.students.seed_limit', 0));
        $bar = $this->progressBar($limit);

        try {
            $report = $sync->sync(false, $limit, $bar === null ? null : function (array $report) use ($bar): void {
                $bar->setMessage(sprintf(
                    'created %d · existing %d · failed %d',
                    $report['created'],
                    $report['existing'],
                    count($report['failed']),
                ));
                $bar->advance();
            });
        } catch (AttendanceDatabaseUnavailableException) {
            $this->note('The attendance database cannot be reached, so no student accounts were created.');
            $this->note('Once it is reachable run: php artisan library:sync-student-accounts');

            return;
        } finally {
            $bar?->finish();
        }

        $this->note(sprintf(
            'Student accounts: %d created, %d already existed, %d failed (from %d active students).',
            $report['created'],
            $report['existing'],
            count($report['failed']),
            $report['inspected'],
        ));

        foreach (array_slice($report['failed'], 0, 10) as $failure) {
            $this->note(sprintf('  skipped %s (%s): %s', $failure['name'], $failure['uuid'], $failure['reason']));
        }

        if (count($report['failed']) > 10) {
            $this->note('  … '.(count($report['failed']) - 10).' more failures not shown.');
        }
    }

    /**
     * A progress bar only exists when the seeder runs from the console; inside a
     * test or `$this->seed()` call there is no command, so we stay silent.
     */
    private function progressBar(int $limit): ?object
    {
        if (! $this->command?->getOutput()) {
            return null;
        }

        $bar = $this->command->getOutput()->createProgressBar($limit > 0 ? $limit : 0);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% — %message%');
        $bar->setMessage('starting');

        return $bar;
    }

    private function note(string $message): void
    {
        if ($this->command?->getOutput()) {
            $this->command->getOutput()->writeln($message);
        }
    }
}
