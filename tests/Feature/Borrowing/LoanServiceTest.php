<?php

use App\Enums\BookCopyStatus;
use App\Enums\BorrowingRequestStatus;
use App\Enums\LoanStatus;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\CopyUnavailableException;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Services\Borrowing\LoanService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => setUpAttendanceDatabase());

function borrowFor($test, array $copyIds, ?string $uuid = null, array $overrides = [])
{
    $staff = $overrides['staff'] ?? librarianUser();
    $request = pendingRequestFor($uuid ?? attendanceUuid('active'));

    return app(LoanService::class)->borrow(
        $request,
        $copyIds,
        $staff,
        $overrides['borrowedAt'] ?? now(),
        $overrides['dueDate'] ?? now()->addDays(7),
    );
}

it('creates a loan, moves stock and closes the request', function () {
    $staff = librarianUser();
    $book = makeBookWithCopies(2);
    $copy = $book->copies->first();
    $request = pendingRequestFor();

    $loan = app(LoanService::class)->borrow(
        $request,
        [$copy->getKey()],
        $staff,
        now(),
        now()->addDays(7),
    );

    expect($loan->status)->toBe(LoanStatus::Active)
        ->and($loan->items)->toHaveCount(1)
        ->and($loan->staff_id)->toBe($staff->getKey())
        ->and($loan->student_name_snapshot)->toBe('Ayu Lestari');

    expect($copy->refresh()->status)->toBe(BookCopyStatus::Borrowed)
        ->and($request->refresh()->status)->toBe(BorrowingRequestStatus::Borrowed)
        ->and($request->pending_key)->toBeNull();

    $this->assertDatabaseHas('activity_logs', ['action' => 'loan.created']);
});

it('refuses a copy that is already on loan', function () {
    $book = makeBookWithCopies(1);
    $copy = $book->copies->first();
    $copy->forceFill(['status' => BookCopyStatus::Borrowed])->save();

    $request = pendingRequestFor();

    expect(fn () => app(LoanService::class)->borrow($request, [$copy->getKey()], librarianUser(), now(), now()->addDays(7)))
        ->toThrow(CopyUnavailableException::class);

    $this->assertDatabaseCount('loans', 0);
    expect($request->refresh()->status)->toBe(BorrowingRequestStatus::Pending);
});

it('rolls back completely when one of several copies is unavailable', function () {
    $book = makeBookWithCopies(1);
    $second = makeBookWithCopies(1);
    $available = $book->copies->first();
    $taken = $second->copies->first();
    $taken->forceFill(['status' => BookCopyStatus::Borrowed])->save();

    $request = pendingRequestFor();

    expect(fn () => app(LoanService::class)->borrow(
        $request,
        [$available->getKey(), $taken->getKey()],
        librarianUser(),
        now(),
        now()->addDays(7),
    ))->toThrow(CopyUnavailableException::class);

    expect($available->refresh()->status)->toBe(BookCopyStatus::Available)
        ->and($request->refresh()->status)->toBe(BorrowingRequestStatus::Pending);
    $this->assertDatabaseCount('loans', 0);
    $this->assertDatabaseCount('loan_items', 0);
});

it('refuses a request that is no longer pending', function () {
    $book = makeBookWithCopies(1);
    $request = pendingRequestFor();
    $request->markBorrowed(librarianUser());

    expect(fn () => app(LoanService::class)->borrow(
        $request->refresh(),
        [$book->copies->first()->getKey()],
        librarianUser(),
        now(),
        now()->addDays(7),
    ))->toThrow(BorrowingNotAllowedException::class);
});

it('refuses a due date before the borrowing date', function () {
    $book = makeBookWithCopies(1);

    expect(fn () => app(LoanService::class)->borrow(
        pendingRequestFor(),
        [$book->copies->first()->getKey()],
        librarianUser(),
        now(),
        now()->subDay(),
    ))->toThrow(BorrowingNotAllowedException::class);
});

it('cannot lend more copies than the configured limit', function () {
    activeLoanForStudent(attendanceUuid('active'), 3);

    $book = makeBookWithCopies(1);

    expect(fn () => app(LoanService::class)->borrow(
        pendingRequestFor(),
        [$book->copies->first()->getKey()],
        librarianUser(),
        now(),
        now()->addDays(7),
    ))->toThrow(BorrowingNotAllowedException::class);

    expect($book->copies->first()->refresh()->status)->toBe(BookCopyStatus::Available);
});

it('blocks a student with overdue copies at processing time', function () {
    activeLoanForStudent(attendanceUuid('active'), 1, [
        'borrowed_at' => now()->subDays(20),
        'due_date' => now()->subDays(10)->toDateString(),
    ]);

    $book = makeBookWithCopies(1);

    expect(fn () => app(LoanService::class)->borrow(
        pendingRequestFor(),
        [$book->copies->first()->getKey()],
        librarianUser(),
        now(),
        now()->addDays(7),
    ))->toThrow(BorrowingNotAllowedException::class);

    $this->assertDatabaseCount('loans', 1);
});

it('blocks two copies of the same title unless configured otherwise', function () {
    $book = makeBookWithCopies(2);

    expect(fn () => app(LoanService::class)->borrow(
        pendingRequestFor(),
        $book->copies->pluck('id')->all(),
        librarianUser(),
        now(),
        now()->addDays(7),
    ))->toThrow(BorrowingNotAllowedException::class);
});

it('prevents the database from holding two open items for the same copy', function () {
    $book = makeBookWithCopies(1);
    $copy = $book->copies->first();

    $staff = librarianUser();
    $first = pendingRequestFor(attendanceUuid('active'));
    $second = pendingRequestFor(attendanceUuid('second'));

    $loanOne = app(LoanService::class)->borrow($first, [$copy->getKey()], $staff, now(), now()->addDays(7));

    // Simulate a rogue second loan that bypasses the service check.
    $loanTwo = Loan::factory()->create([
        'student_uuid' => attendanceUuid('second'),
    ]);

    expect(fn () => LoanItem::create([
        'loan_id' => $loanTwo->getKey(),
        'book_copy_id' => $copy->getKey(),
    ]))->toThrow(QueryException::class);

    expect($loanOne->fresh()->items)->toHaveCount(1);
});

it('stores immutable student snapshots on the loan', function () {
    $book = makeBookWithCopies(1);
    $request = pendingRequestFor();

    $loan = app(LoanService::class)->borrow($request, [$book->copies->first()->getKey()], librarianUser(), now(), now()->addDays(7));

    DB::connection('absensi')->table('students')
        ->where('uuid', attendanceUuid('active'))
        ->update(['name' => 'Renamed Student', 'nisn' => '9999999999']);

    expect($loan->refresh()->student_name_snapshot)->toBe('Ayu Lestari')
        ->and($loan->student_number_snapshot)->toBe('0051234561');
});
