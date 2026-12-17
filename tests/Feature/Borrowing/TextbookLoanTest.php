<?php

use App\Enums\LoanKind;
use App\Exceptions\BorrowingNotAllowedException;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Filament\Resources\Loans\Pages\ListLoans;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Services\Borrowing\BorrowingEligibilityService;
use App\Services\Borrowing\BorrowingRequestService;
use App\Services\Borrowing\LoanService;
use App\Services\Borrowing\TextbookService;
use App\Services\Return\ReturnService;
use App\Services\Student\StudentAccountService;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    $this->uuid = IctAttendanceSchema::ACTIVE_UUID;
    $this->class = 'XI PPLG A';
});

function textbookCopy(?array $classes = null, array $attributes = []): BookCopy
{
    $book = Book::factory()->textbook($classes)->create(['category_id' => null, ...$attributes]);

    return BookCopy::factory()->for($book)->create();
}

/**
 * @param  list<BookCopy>  $copies
 */
function lendTextbooks(string $uuid, string $class, array $copies): Loan
{
    return app(LoanService::class)->borrow(
        request: pendingRequestFor($uuid, ['student_class_snapshot' => $class]),
        copyIds: array_map(fn (BookCopy $copy): int => $copy->getKey(), $copies),
        staff: librarianUser(),
        borrowedAt: today(),
        dueDate: app(TextbookService::class)->defaultDueDate(),
        kind: LoanKind::Textbook,
    );
}

it('matches textbook classes on whole words', function (?array $classes, ?string $className, bool $expected) {
    $book = Book::factory()->textbook($classes)->make();

    expect($book->isTextbookForClass($className))->toBe($expected);
})->with([
    'every class' => [null, 'X TKI', true],
    'every class, class unknown' => [null, null, true],
    'grade' => [['XI'], 'XI PPLG A', true],
    'grade is not a prefix of another grade' => [['XI'], 'XII PPLG A', false],
    'programme' => [['XI PPLG'], 'XI PPLG B', true],
    'other programme' => [['XI PPLG'], 'XI DKV A', false],
    'class unknown' => [['XI'], null, false],
]);

it('lends more textbooks than the general limit and leaves that limit untouched', function () {
    activeLoanForStudent($this->uuid, 3);

    $loan = lendTextbooks($this->uuid, $this->class, array_map(fn () => textbookCopy(['XI']), range(1, 5)));

    expect($loan->kind)->toBe(LoanKind::Textbook)
        ->and($loan->items)->toHaveCount(5)
        ->and(app(BorrowingEligibilityService::class)->activeCopiesCount($this->uuid))->toBe(3);
});

it('still limits general loans while textbooks are out', function () {
    lendTextbooks($this->uuid, $this->class, [textbookCopy(), textbookCopy()]);

    $eligibility = app(BorrowingEligibilityService::class);
    $eligibility->assertStudentMayBorrow($this->uuid, 3);

    expect(fn () => $eligibility->assertStudentMayBorrow($this->uuid, 4))
        ->toThrow(BorrowingNotAllowedException::class);
});

it('does not block general loans on an overdue textbook', function () {
    lendTextbooks($this->uuid, $this->class, [textbookCopy()])->update(['due_date' => today()->subDay()]);

    expect(app(BorrowingEligibilityService::class)->hasOverdueCopies($this->uuid))->toBeFalse();
});

it('refuses a textbook of another class', function () {
    lendTextbooks($this->uuid, $this->class, [textbookCopy(['XII'])]);
})->throws(BorrowingNotAllowedException::class, 'bukan buku paket');

it('refuses a title the student still holds', function () {
    $copy = textbookCopy();
    lendTextbooks($this->uuid, $this->class, [$copy]);

    lendTextbooks($this->uuid, $this->class, [BookCopy::factory()->for($copy->book)->create()]);
})->throws(BorrowingNotAllowedException::class, 'masih memegang');

it('refuses two copies of one title at once', function () {
    $copy = textbookCopy();

    lendTextbooks($this->uuid, $this->class, [$copy, BookCopy::factory()->for($copy->book)->create()]);
})->throws(BorrowingNotAllowedException::class, 'satu eksemplar');

it('refuses a textbook inside a general loan', function () {
    app(LoanService::class)->borrow(
        pendingRequestFor($this->uuid),
        [textbookCopy()->getKey()],
        librarianUser(),
        today(),
        today()->addWeek(),
    );
})->throws(BorrowingNotAllowedException::class, 'adalah buku paket');

it('accepts a card scan at the general limit only while a textbook is waiting', function () {
    activeLoanForStudent($this->uuid, 3);
    $requests = app(BorrowingRequestService::class);

    expect(fn () => $requests->createFromScan($this->uuid))->toThrow(BorrowingNotAllowedException::class);

    textbookCopy();

    expect($requests->createFromScan($this->uuid)->isPending())->toBeTrue();
});

it('lends until the end of the school year', function (string $today, string $expected) {
    $this->travelTo($today);

    expect(app(TextbookService::class)->defaultDueDate()->toDateString())->toBe($expected);
})->with([
    'first semester' => ['2026-08-01', '2027-06-30'],
    'second semester' => ['2027-02-01', '2027-06-30'],
    'last day' => ['2027-06-30', '2028-06-30'],
]);

it('follows a textbook from missing to held to returned', function () {
    $copy = textbookCopy();
    $service = app(TextbookService::class);
    $status = fn () => $service->shelf($this->uuid, $this->class)->sole()['status'];

    expect($status())->toBe('missing');

    $loan = lendTextbooks($this->uuid, $this->class, [$copy]);
    expect($status())->toBe('held');

    app(ReturnService::class)->process($loan, [['loan_item_id' => $loan->items->sole()->getKey()]], librarianUser(), today());
    expect($status())->toBe('returned');
});

it('keeps an unreturned textbook listed after the student moves up or the title is deleted', function () {
    $copy = textbookCopy(['XI']);
    lendTextbooks($this->uuid, $this->class, [$copy]);
    // Refused today, but such rows can exist from before that rule.
    $copy->book->forceFill(['deleted_at' => now()])->saveQuietly();

    $row = app(TextbookService::class)->shelf($this->uuid, 'XII PPLG A')->sole();

    expect($row['status'])->toBe('held')
        ->and($row['book']->getKey())->toBe($copy->book_id);
});

it('lends textbooks through the request action', function () {
    $copy = textbookCopy(['XI']);
    $request = pendingRequestFor($this->uuid, ['student_class_snapshot' => $this->class]);
    $this->actingAs(librarianUser());

    Livewire::test(ListBorrowingRequests::class)
        ->callAction(TestAction::make('process')->table($request), [
            'kind' => LoanKind::Textbook->value,
            'textbook_copy_ids' => [$copy->getKey()],
            'borrowed_at' => today()->toDateString(),
            'due_date' => app(TextbookService::class)->defaultDueDate()->toDateString(),
        ])
        ->assertHasNoActionErrors();

    expect(Loan::sole()->kind)->toBe(LoanKind::Textbook);
});

it('separates the loans table by kind', function () {
    $general = activeLoanForStudent($this->uuid);
    $textbook = lendTextbooks($this->uuid, $this->class, [textbookCopy()]);
    $this->actingAs(librarianUser());

    Livewire::test(ListLoans::class)
        ->assertCanSeeTableRecords([$general, $textbook])
        ->set('activeTab', LoanKind::Textbook->value)
        ->assertCanSeeTableRecords([$textbook])
        ->assertCanNotSeeTableRecords([$general]);
});

it('shows a student only their own textbooks, apart from the general loans', function () {
    $held = textbookCopy(null, ['title' => 'Matematika Wajib']);
    textbookCopy(null, ['title' => 'Sejarah Wajib']);
    textbookCopy(['X'], ['title' => 'Buku Kelas Sepuluh']);
    lendTextbooks($this->uuid, $this->class, [$held]);

    $this->actingAs(app(StudentAccountService::class)->provisionByUuid($this->uuid));

    $this->get(route('siswa.textbooks'))
        ->assertOk()
        ->assertSee('1 dari 2 buku paket Anda pegang')
        ->assertSeeInOrder(['Matematika Wajib', 'Belum diambil', 'Sejarah Wajib'])
        ->assertDontSee('Buku Kelas Sepuluh')
        ->assertSee('0 dari 3 buku dipinjam');

    $this->get(route('siswa.loans'))->assertOk()->assertDontSee('Matematika Wajib');
});
