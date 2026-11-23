<?php

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingRequestStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingRequest;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\Student\StudentAccountService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IctAttendanceSchema;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Test helpers
|--------------------------------------------------------------------------
*/

function attendanceUuid(string $key = 'active'): string
{
    return match ($key) {
        'active' => '11111111-1111-4111-8111-111111111111',
        'second' => '33333333-3333-4333-8333-333333333333',
        'inactive' => '22222222-2222-4222-8222-222222222222',
        'unknown' => '99999999-9999-4999-8999-999999999999',
    };
}

/**
 * Build a small, disposable attendance schema in the dedicated test database.
 * The real school attendance database is never touched by tests.
 */
function setUpAttendanceDatabase(): void
{
    $schema = Schema::connection(config('absensi.connection'));

    $schema->dropIfExists('students');
    $schema->dropIfExists('classes');

    $schema->create('classes', function ($table) {
        $table->id();
        $table->string('name');
    });

    $schema->create('students', function ($table) {
        $table->id();
        $table->uuid('uuid')->unique();
        $table->string('nisn')->unique();
        $table->string('name');
        $table->unsignedBigInteger('class_id')->nullable();
        $table->boolean('is_active')->default(true);
    });

    $classId = $schema->getConnection()->table('classes')->insertGetId(['name' => 'XI PPLG A']);

    $schema->getConnection()->table('students')->insert([
        [
            'uuid' => attendanceUuid('active'),
            'nisn' => '0051234561',
            'name' => 'Ayu Lestari',
            'class_id' => $classId,
            'is_active' => true,
        ],
        [
            'uuid' => attendanceUuid('second'),
            'nisn' => '0051234563',
            'name' => 'Citra Maharani',
            'class_id' => $classId,
            'is_active' => true,
        ],
        [
            'uuid' => attendanceUuid('inactive'),
            'nisn' => '0051234566',
            'name' => 'Fajar Nugroho',
            'class_id' => $classId,
            'is_active' => false,
        ],
    ]);
}

function adminUser(array $attributes = []): User
{
    $user = User::factory()->create([
        'is_active' => true,
        ...$attributes,
    ]);
    $user->syncRoles([Roles::Administrator]);

    return $user;
}

function librarianUser(array $attributes = []): User
{
    $user = User::factory()->create([
        'is_active' => true,
        ...$attributes,
    ]);
    $user->syncRoles([Roles::Librarian]);

    return $user;
}

function studentPortalUser(string $uuid = IctAttendanceSchema::ACTIVE_UUID): User
{
    return app(StudentAccountService::class)->provisionByUuid($uuid);
}

function makeBookWithCopies(int $copies = 1, array $bookAttributes = [], array $copyAttributes = []): Book
{
    $book = Book::factory()->create($bookAttributes);

    BookCopy::factory()
        ->count($copies)
        ->create([
            'book_id' => $book->getKey(),
            'status' => BookCopyStatus::Available,
            ...$copyAttributes,
        ]);

    return $book->refresh();
}

function pendingRequestFor(?string $uuid = null, array $attributes = []): BorrowingRequest
{
    $uuid ??= attendanceUuid('active');

    return BorrowingRequest::create([
        'student_uuid' => $uuid,
        'student_name_snapshot' => 'Ayu Lestari',
        'student_number_snapshot' => '0051234561',
        'student_class_snapshot' => 'XI PPLG A',
        'status' => BorrowingRequestStatus::Pending,
        'requested_at' => now(),
        ...$attributes,
    ]);
}

/**
 * Creates an active loan holding one copy. Used to exercise limits and
 * overdue blocking without going through the scanner.
 */
function activeLoanForStudent(string $uuid, int $copies = 1, array $loanAttributes = []): Loan
{
    $loan = Loan::factory()->create([
        'student_uuid' => $uuid,
        'staff_id' => adminUser()->getKey(),
        'borrowed_at' => now()->subDays(2),
        'due_date' => now()->addDays(5)->toDateString(),
        ...$loanAttributes,
    ]);

    $book = makeBookWithCopies($copies, [], ['status' => BookCopyStatus::Borrowed]);

    foreach ($book->copies as $copy) {
        LoanItem::create([
            'loan_id' => $loan->getKey(),
            'book_copy_id' => $copy->getKey(),
        ]);
    }

    return $loan->refresh();
}
