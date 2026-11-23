<?php

use App\Enums\BookCondition;
use App\Enums\LoanStatus;
use App\Filament\Resources\Loans\Pages\ListLoans;
use App\Models\BookReturn;
use App\Models\LoanItem;
use App\Services\Borrowing\LoanService;
use App\Services\Return\ReturnService;
use Livewire\Livewire;

/**
 * Desk scanner on the Loans page: reading the nomor induk buku (or its barcode)
 * must open the "Record return" dialog for the loan still holding that copy.
 */
beforeEach(function () {
    setUpAttendanceDatabase();

    $this->staff = librarianUser();
    $this->book = makeBookWithCopies(2, ['title' => 'Fisika Dasar', 'isbn' => '9786020000123']);
    $this->copies = $this->book->copies->values();

    $this->loan = app(LoanService::class)->borrow(
        pendingRequestFor(),
        [$this->copies[0]->getKey()],
        $this->staff,
        now(),
        now()->addDays(7),
    );

    $this->item = $this->loan->items->first();
});

it('opens the return dialog when the nomor induk buku is scanned', function () {
    $this->actingAs(adminUser());

    Livewire::test(ListLoans::class)
        ->dispatch('scan-book', $this->copies[0]->inventory_number)
        ->assertSet('mountedActions.0.name', 'return')
        ->assertSet('mountedActions.0.context.recordKey', (string) $this->loan->getKey())
        ->assertNotified('Formulir pengembalian dibuka');
});

it('finds the loan through the copy barcode as well', function () {
    $this->copies[0]->forceFill(['barcode' => 'BC-FIS-0001'])->save();
    $this->actingAs(adminUser());

    Livewire::test(ListLoans::class)
        ->dispatch('scan-book', 'BC-FIS-0001')
        ->assertSet('mountedActions.0.name', 'return')
        ->assertSet('mountedActions.0.context.recordKey', (string) $this->loan->getKey());
});

it('then records the return from the opened dialog', function () {
    $this->actingAs(adminUser());

    Livewire::test(ListLoans::class)
        ->dispatch('scan-book', $this->copies[0]->inventory_number)
        ->setActionData([
            'items' => [
                [
                    'loan_item_id' => $this->item->getKey(),
                    'inventory_number' => $this->copies[0]->inventory_number,
                    'condition' => BookCondition::Good->value,
                ],
            ],
            'returned_at' => today()->toDateString(),
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(BookReturn::count())->toBe(1)
        ->and($this->loan->refresh()->status)->toBe(LoanStatus::Completed);
});

it('warns when the scanned copy is not on loan', function () {
    $this->actingAs(adminUser());

    Livewire::test(ListLoans::class)
        ->dispatch('scan-book', $this->copies[1]->inventory_number)
        ->assertSet('mountedActions', [])
        ->assertNotified('Tidak ada pinjaman aktif');
});

it('warns when the code is unknown', function () {
    $this->actingAs(adminUser());

    Livewire::test(ListLoans::class)
        ->dispatch('scan-book', 'INV-TIDAK-ADA')
        ->assertSet('mountedActions', [])
        ->assertNotified('Tidak ada pinjaman aktif');

    expect(BookReturn::count())->toBe(0);
});

it('ignores the scan once the copy has been returned', function () {
    app(ReturnService::class)->process(
        $this->loan,
        [['loan_item_id' => $this->item->getKey(), 'condition' => BookCondition::Good->value]],
        $this->staff,
        now(),
    );

    $this->actingAs(adminUser());

    Livewire::test(ListLoans::class)
        ->dispatch('scan-book', $this->copies[0]->inventory_number)
        ->assertSet('mountedActions', [])
        ->assertNotified('Tidak ada pinjaman aktif');

    expect(LoanItem::query()->openForCode($this->copies[0]->inventory_number)->exists())->toBeFalse();
});

it('throttles rapid scans', function () {
    config(['library.scanner.scans_per_minute' => 1]);
    $this->actingAs(adminUser());

    $component = Livewire::test(ListLoans::class)
        ->dispatch('scan-book', $this->copies[0]->inventory_number)
        ->assertSet('mountedActions.0.name', 'return');

    $component->refresh()->dispatch('scan-book', $this->copies[0]->inventory_number)
        ->assertNotified('Terlalu banyak pindaian');
});
