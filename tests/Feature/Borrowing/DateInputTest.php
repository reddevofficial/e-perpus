<?php

use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Exceptions\BorrowingNotAllowedException;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Models\Loan;
use App\Services\Borrowing\LoanService;
use App\Services\Return\ReturnService;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/**
 * Filament DatePickers submit plain "Y-m-d" strings, not Carbon instances.
 * Both services must accept that shape (regression: Argument #4 $borrowedAt
 * must be of type CarbonInterface, string given).
 */
beforeEach(function () {
    setUpAttendanceDatabase();
    $this->request = pendingRequestFor(attendanceUuid('active'));
    $this->book = makeBookWithCopies(1);
    $this->copy = $this->book->copies()->first();
});

it('creates a loan when the dates arrive as strings', function () {
    $loan = app(LoanService::class)->borrow(
        request: $this->request,
        copyIds: [$this->copy->getKey()],
        staff: librarianUser(),
        borrowedAt: '2026-11-20',
        dueDate: '2026-11-27',
    );

    expect($loan->status)->toBe(LoanStatus::Active)
        ->and($loan->borrowed_at->toDateString())->toBe('2026-11-20')
        ->and($loan->due_date->toDateString())->toBe('2026-11-27')
        ->and($this->copy->fresh()->status)->toBe(BookCopyStatus::Borrowed);
});

it('creates a loan when the dates arrive as Carbon instances', function () {
    $loan = app(LoanService::class)->borrow(
        request: $this->request,
        copyIds: [$this->copy->getKey()],
        staff: librarianUser(),
        borrowedAt: today()->subDay(),
        dueDate: today()->addWeek(),
    );

    expect($loan->status)->toBe(LoanStatus::Active);
});

it('processes a return when the return date arrives as a string', function () {
    $loan = app(LoanService::class)->borrow(
        request: $this->request,
        copyIds: [$this->copy->getKey()],
        staff: librarianUser(),
        borrowedAt: '2026-11-19',
        dueDate: '2026-11-26',
    );

    /** @var Loan $loan */
    $loan = $loan->fresh('items');

    app(ReturnService::class)->process(
        loan: $loan,
        items: [[
            'loan_item_id' => $loan->items->first()->getKey(),
            'condition' => 'good',
        ]],
        staff: librarianUser(),
        returnedAt: '2026-11-22',
    );

    expect($loan->fresh()->status)->toBe(LoanStatus::Completed)
        ->and($this->copy->fresh()->status)->toBe(BookCopyStatus::Available);
});

it('rejects a due date string that is before the borrowing date', function () {
    app(LoanService::class)->borrow(
        request: $this->request,
        copyIds: [$this->copy->getKey()],
        staff: librarianUser(),
        borrowedAt: '2026-11-20',
        dueDate: '2026-11-19',
    );
})->throws(BorrowingNotAllowedException::class);

it('processes the request through the Filament action with picker strings', function () {
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->callAction(
            TestAction::make('process')->table($this->request),
            [
                'book_id' => $this->book->getKey(),
                'copy_ids' => [$this->copy->getKey()],
                'borrowed_at' => '2026-11-20',
                'due_date' => '2026-11-27',
                'notes' => 'Diproses dari meja sirkulasi.',
            ],
        )
        ->assertHasNoActionErrors();

    $loan = Loan::sole();

    expect($loan->borrowed_at->toDateString())->toBe('2026-11-20')
        ->and($loan->due_date->toDateString())->toBe('2026-11-27')
        ->and($this->request->fresh()->status->value)->toBe('borrowed');
});
