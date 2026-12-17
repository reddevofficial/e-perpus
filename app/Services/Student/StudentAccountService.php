<?php

namespace App\Services\Student;

use App\DTOs\StudentData;
use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Exceptions\StudentWithoutBirthDateException;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;

/**
 * Provisions and maintains E-Perpus login accounts for students.
 *
 * The student logs in with the NIPD read from the attendance database, and the
 * password is derived from the date of birth. Nothing here copies the rest of
 * the attendance record: only the UUID, NIPD, name and student number are kept
 * so the account can be recognised, and the attendance database stays
 * read-only.
 */
class StudentAccountService
{
    public function __construct(
        private readonly StudentLookupService $students,
    ) {}

    /**
     * @throws StudentNotFoundException
     * @throws StudentInactiveException
     * @throws AttendanceDatabaseUnavailableException
     * @throws StudentWithoutBirthDateException
     */
    public function provisionByUuid(string $uuid, ?string $password = null): User
    {
        return $this->provision($this->students->findByUuid($uuid), $password);
    }

    /**
     * Create or update the student account. Re-running is safe: the existing
     * account is reused (matched by attendance UUID) and its password is reset
     * to the current date of birth unless an explicit password is supplied.
     *
     * @throws StudentWithoutBirthDateException
     * @throws StudentInactiveException when the account is in the trash
     */
    public function provision(StudentData $student, ?string $password = null): User
    {
        $password ??= $student->defaultPassword();

        if (blank($password)) {
            throw StudentWithoutBirthDateException::forStudent($student->name);
        }

        return DB::transaction(function () use ($student, $password): User {
            /** @var User $user */
            $user = User::withTrashed()->firstOrNew(['student_uuid' => $student->uuid]);

            // Staff removed this account; signing in must not bring it back.
            if ($user->trashed()) {
                throw StudentInactiveException::accountInTrash($student->name);
            }

            $user->name = $student->name;
            $user->email = null;
            $user->nipd = $student->nipd ?: null;
            $user->is_active = true;
            $user->password = $password;
            $user->save();

            $user->syncRoles([Roles::Student]);

            return $user;
        });
    }
}
