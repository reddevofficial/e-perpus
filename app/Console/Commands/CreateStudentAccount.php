<?php

namespace App\Console\Commands;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Exceptions\StudentWithoutBirthDateException;
use App\Services\Student\StudentAccountService;
use App\Services\Student\StudentLookupService;
use Illuminate\Console\Command;

/**
 * Creates (or refreshes) the E-Perpus login account of one student.
 *
 * The password comes from the student's date of birth in the attendance
 * database, so staff never invent or store one manually. The attendance
 * database is only read; the account lives in E-Perpus' own users table.
 */
class CreateStudentAccount extends Command
{
    protected $signature = 'library:student-account
                            {uuid : UUID printed in the student QR code}
                            {--password= : Override the date-of-birth password}';

    protected $description = 'Create or refresh a student login account (password = date of birth)';

    public function handle(StudentLookupService $students, StudentAccountService $accounts): int
    {
        $uuid = strtolower(trim((string) $this->argument('uuid')));

        try {
            $student = $students->findByUuid($uuid);
            $user = $accounts->provision($student, $this->option('password'));
        } catch (StudentNotFoundException) {
            $this->error('No student matches that card UUID.');

            return self::FAILURE;
        } catch (StudentInactiveException) {
            $this->error('That student is inactive in the attendance database.');

            return self::FAILURE;
        } catch (StudentWithoutBirthDateException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (AttendanceDatabaseUnavailableException) {
            $this->error('The attendance database cannot be reached. Check the attendance connection.');

            return self::FAILURE;
        }

        $format = (string) config('library.students.password_format', 'dmY');

        $this->info('Student account ready.');
        $this->table(['Field', 'Value'], [
            ['Student', $student->name],
            ['Class', $student->className ?? '—'],
            ['NIPD (username)', $student->nipd ?? '—'],
            ['NISN', $student->studentNumber ?? '—'],
            ['Role', 'student'],
            ['Password source', $this->option('password') ? 'explicit override' : "date of birth ({$format})"],
            ['Account state', $user->wasRecentlyCreated ? 'created' : 'updated'],
        ]);

        $this->line('The password itself is not printed. Students sign in with their NIPD and their date of birth (ddmmyyyy).');

        return self::SUCCESS;
    }
}
