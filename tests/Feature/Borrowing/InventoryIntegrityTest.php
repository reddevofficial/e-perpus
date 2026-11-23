<?php

use App\Enums\BookCopyStatus;
use App\Exceptions\CopyUnavailableException;
use App\Filament\Resources\BookCopies\BookCopyResource;
use App\Models\BookCopy;
use App\Models\LoanItem;
use App\Services\Borrowing\LoanService;
use App\Services\Return\ReturnService;

beforeEach(function () {
    setUpAttendanceDatabase();
    $this->staff = librarianUser();
});

it('refuses a copy whose status was reset to available while still on loan', function () {
    $loan = activeLoanForStudent(attendanceUuid('second'), 1, [
        'staff_id' => $this->staff->getKey(),
    ]);
    $openItem = $loan->openItems()->first();

    // Staff mistake: the copy is still out but marked available.
    $openItem->bookCopy->forceFill(['status' => BookCopyStatus::Available])->save();

    expect($openItem->bookCopy->fresh()->hasOpenLoan())->toBeTrue()
        ->and($openItem->bookCopy->fresh()->isLendable())->toBeFalse();

    app(LoanService::class)->borrow(
        request: pendingRequestFor(attendanceUuid('active')),
        copyIds: [$openItem->book_copy_id],
        staff: $this->staff,
        borrowedAt: now(),
        dueDate: now()->addDays(7),
    );
})->throws(CopyUnavailableException::class);

it('keeps the request pending and the copy available when a guarded loan fails', function () {
    $loan = activeLoanForStudent(attendanceUuid('second'));
    $openItem = $loan->openItems()->first();
    $openItem->bookCopy->forceFill(['status' => BookCopyStatus::Available])->save();

    $request = pendingRequestFor(attendanceUuid('active'));

    try {
        app(LoanService::class)->borrow(
            request: $request,
            copyIds: [$openItem->book_copy_id],
            staff: $this->staff,
            borrowedAt: now(),
            dueDate: now()->addDays(7),
        );

        $this->fail('A copy with an open loan item must not be lent again.');
    } catch (CopyUnavailableException) {
        // expected
    }

    expect($request->refresh()->isPending())->toBeTrue()
        ->and(LoanItem::query()->whereNull('returned_at')->count())->toBe(1);
});

it('reports loan history so borrowed copies cannot be deleted', function () {
    $loan = activeLoanForStudent(attendanceUuid('second'));
    $copy = $loan->openItems()->first()->bookCopy;

    expect($copy->hasLoanHistory())->toBeTrue()
        ->and($copy->hasOpenLoan())->toBeTrue();

    $fresh = makeBookWithCopies(1);

    expect($fresh->copies->first()->hasLoanHistory())->toBeFalse()
        ->and($fresh->copies->first()->hasOpenLoan())->toBeFalse();
});

it('marks a returned copy as lendable again', function () {
    $loan = activeLoanForStudent(attendanceUuid('second'));
    $item = $loan->openItems()->first();

    app(ReturnService::class)->process(
        loan: $loan,
        items: [['loan_item_id' => $item->getKey()]],
        staff: $this->staff,
        returnedAt: now(),
    );

    /** @var BookCopy $copy */
    $copy = $item->bookCopy->fresh();

    expect($copy->hasOpenLoan())->toBeFalse()
        ->and($copy->isLendable())->toBeTrue();
});

it('renders the copy list and edit pages for a copy on loan', function () {
    $loan = activeLoanForStudent(attendanceUuid('second'));
    $copy = $loan->openItems()->first()->bookCopy;

    $this->actingAs(adminUser())
        ->get(BookCopyResource::getUrl('index'))
        ->assertOk();

    $this->actingAs(adminUser())
        ->get(BookCopyResource::getUrl('edit', ['record' => $copy]))
        ->assertOk()
        ->assertSee($copy->inventory_number);
});
