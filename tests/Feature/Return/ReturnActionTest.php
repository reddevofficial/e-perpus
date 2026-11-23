<?php

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Filament\Resources\Loans\Pages\ViewLoan;
use App\Models\BookReturn;
use App\Services\Borrowing\LoanService;
use Livewire\Livewire;

/**
 * Regression: recording a return from the Loan view page used to fail with
 * "Object of class App\Enums\BookCondition could not be converted to string"
 * because the repeater state carried the enum instance into the service.
 */
beforeEach(function () {
    setUpAttendanceDatabase();

    $staff = librarianUser();
    $copyId = makeBookWithCopies(1)->copies->first()->getKey();

    $this->loan = app(LoanService::class)->borrow(
        pendingRequestFor(),
        [$copyId],
        $staff,
        now(),
        now()->addDays(7),
    );

    $this->item = $this->loan->items->first();
    $this->copy = $this->item->bookCopy;
});

it('records a return from the loan page when the condition is an enum instance', function () {
    $this->actingAs(adminUser());

    Livewire::test(ViewLoan::class, ['record' => $this->loan->getRouteKey()])
        ->callAction('return', [
            'items' => [
                [
                    'loan_item_id' => $this->item->getKey(),
                    'inventory_number' => $this->copy->inventory_number,
                    'condition' => BookCondition::Damaged,
                ],
            ],
            'returned_at' => today()->toDateString(),
        ])
        ->assertHasNoActionErrors();

    expect(BookReturn::count())->toBe(1)
        ->and($this->loan->refresh()->status)->toBe(LoanStatus::Completed)
        ->and($this->item->refresh()->return_condition)->toBe(BookCondition::Damaged)
        ->and($this->copy->refresh()->status)->toBe(BookCopyStatus::Maintenance);
});

it('records a return from the loan page with a plain string condition', function () {
    $this->actingAs(adminUser());

    Livewire::test(ViewLoan::class, ['record' => $this->loan->getRouteKey()])
        ->callAction('return', [
            'items' => [
                [
                    'loan_item_id' => $this->item->getKey(),
                    'inventory_number' => $this->copy->inventory_number,
                    'condition' => BookCondition::Fair->value,
                ],
            ],
            'returned_at' => today()->toDateString(),
        ])
        ->assertHasNoActionErrors();

    expect($this->loan->refresh()->status)->toBe(LoanStatus::Completed)
        ->and($this->item->refresh()->return_condition)->toBe(BookCondition::Fair)
        ->and($this->copy->refresh()->status)->toBe(BookCopyStatus::Available);
});
