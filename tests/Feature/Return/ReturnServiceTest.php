<?php

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Exceptions\InvalidReturnException;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Services\Borrowing\LoanService;
use App\Services\Return\ReturnService;

beforeEach(fn () => setUpAttendanceDatabase());

/**
 * @return array{0: Loan, 1: array<int, BookCopy>}
 */
function activeLoanWithCopies(int $count = 2): array
{
    $staff = librarianUser();
    $request = pendingRequestFor();

    $copyIds = [];
    for ($i = 0; $i < $count; $i++) {
        $copyIds[] = makeBookWithCopies(1)->copies->first()->getKey();
    }

    $loan = app(LoanService::class)->borrow($request, $copyIds, $staff, now(), now()->addDays(7));

    return [$loan, $loan->items->map(fn ($item) => $item->bookCopy->refresh())->all()];
}

it('completes a loan when every copy is returned', function () {
    [$loan, $copies] = activeLoanWithCopies(2);
    $staff = librarianUser();

    $return = app(ReturnService::class)->process(
        $loan,
        collect($loan->items)->map(fn ($item) => ['loan_item_id' => $item->getKey(), 'condition' => 'good'])->all(),
        $staff,
        now(),
    );

    expect($loan->refresh()->status)->toBe(LoanStatus::Completed)
        ->and($loan->returned_at)->not->toBeNull()
        ->and($return->items)->toHaveCount(2);

    foreach ($copies as $copy) {
        expect($copy->refresh()->status)->toBe(BookCopyStatus::Available);
    }

    $this->assertDatabaseHas('activity_logs', ['action' => 'loan.completed']);
});

it('supports a partial return and keeps the loan active', function () {
    [$loan, $copies] = activeLoanWithCopies(2);
    $firstItem = $loan->items->first();

    app(ReturnService::class)->process(
        $loan,
        [['loan_item_id' => $firstItem->getKey(), 'condition' => 'good']],
        librarianUser(),
        now(),
    );

    expect($loan->refresh()->status)->toBe(LoanStatus::Active)
        ->and($loan->returned_at)->toBeNull()
        ->and($firstItem->refresh()->returned_at)->not->toBeNull()
        ->and($copies[0]->refresh()->status)->toBe(BookCopyStatus::Available)
        ->and($copies[1]->refresh()->status)->toBe(BookCopyStatus::Borrowed);

    $this->assertDatabaseHas('activity_logs', ['action' => 'loan.partially_returned']);
});

it('moves a damaged copy to maintenance instead of available', function () {
    [$loan, $copies] = activeLoanWithCopies(1);

    app(ReturnService::class)->process(
        $loan,
        [['loan_item_id' => $loan->items->first()->getKey(), 'condition' => BookCondition::Damaged->value]],
        librarianUser(),
        now(),
    );

    expect($copies[0]->refresh()->status)->toBe(BookCopyStatus::Maintenance);
});

it('rejects an empty return', function () {
    [$loan] = activeLoanWithCopies(1);

    expect(fn () => app(ReturnService::class)->process($loan, [], librarianUser(), now()))
        ->toThrow(InvalidReturnException::class);
});

it('rejects returning the same item twice', function () {
    [$loan] = activeLoanWithCopies(1);
    $item = $loan->items->first();
    $staff = librarianUser();

    app(ReturnService::class)->process($loan, [['loan_item_id' => $item->getKey(), 'condition' => 'good']], $staff, now());

    expect(fn () => app(ReturnService::class)->process(
        $loan->refresh(),
        [['loan_item_id' => $item->getKey(), 'condition' => 'good']],
        $staff,
        now(),
    ))->toThrow(InvalidReturnException::class);
});

it('rejects an item that does not belong to the loan', function () {
    [$loan] = activeLoanWithCopies(1);
    [$otherLoan] = activeLoanWithCopies(1);

    $foreignItem = $otherLoan->items->first();

    expect(fn () => app(ReturnService::class)->process(
        $loan,
        [['loan_item_id' => $foreignItem->getKey(), 'condition' => 'good']],
        librarianUser(),
        now(),
    ))->toThrow(InvalidReturnException::class);
});

it('rejects returning against a completed loan', function () {
    [$loan] = activeLoanWithCopies(1);
    $item = $loan->items->first();
    $staff = librarianUser();

    app(ReturnService::class)->process($loan, [['loan_item_id' => $item->getKey(), 'condition' => 'good']], $staff, now());

    expect(fn () => app(ReturnService::class)->process($loan->refresh(), [['loan_item_id' => $item->getKey()]], $staff, now()))
        ->toThrow(InvalidReturnException::class);
});

it('keeps inventory consistent through a borrow and return cycle', function () {
    [$loan, $copies] = activeLoanWithCopies(1);
    $copy = $copies[0];

    expect($copy->status)->toBe(BookCopyStatus::Borrowed);

    app(ReturnService::class)->process(
        $loan,
        [['loan_item_id' => $loan->items->first()->getKey(), 'condition' => 'good']],
        librarianUser(),
        now(),
    );

    expect($copy->refresh()->status)->toBe(BookCopyStatus::Available);

    // The same copy can be lent again after it is returned.
    $nextRequest = pendingRequestFor(attendanceUuid('second'));
    $nextLoan = app(LoanService::class)->borrow($nextRequest, [$copy->getKey()], librarianUser(), now(), now()->addDays(7));

    expect($nextLoan->items)->toHaveCount(1)
        ->and($copy->refresh()->status)->toBe(BookCopyStatus::Borrowed);
});

it('accepts a BookCondition enum instance for the return condition', function () {
    [$loan] = activeLoanWithCopies(1);
    $item = $loan->items->first();

    $return = app(ReturnService::class)->process(
        $loan,
        [['loan_item_id' => $item->getKey(), 'condition' => BookCondition::Damaged]],
        librarianUser(),
        now(),
    );

    expect($return->items->first()->return_condition)->toBe(BookCondition::Damaged)
        ->and($loan->items->first()->bookCopy->refresh()->status)->toBe(BookCopyStatus::Maintenance);
});

it('falls back to Good for a missing or unknown condition', function () {
    [$loan] = activeLoanWithCopies(2);
    $items = $loan->items->values();

    $return = app(ReturnService::class)->process(
        $loan,
        [
            ['loan_item_id' => $items[0]->getKey(), 'condition' => 'not-a-condition'],
            ['loan_item_id' => $items[1]->getKey()],
        ],
        librarianUser(),
        now(),
    );

    expect($return->items->pluck('return_condition')->unique()->all())->toBe([BookCondition::Good]);
});
