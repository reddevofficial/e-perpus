<?php

use App\Enums\BookCopyStatus;
use App\Exceptions\StudentInactiveException;
use App\Filament\Resources\Authors\Pages\ListAuthors;
use App\Filament\Resources\BookCopies\Pages\ListBookCopies;
use App\Filament\Resources\Books\Pages\EditBook;
use App\Filament\Resources\Books\Pages\ListBooks;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Loans\Pages\ViewLoan;
use App\Filament\Resources\Publishers\Pages\ListPublishers;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\User;
use App\Services\Return\ReturnService;
use App\Services\Student\StudentAccountService;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

beforeEach(fn () => $this->actingAs(adminUser()));

it('moves a record to the trash, restores it and deletes it for good', function (string $page, string $model) {
    $record = $model::factory()->create();
    $on = fn (string $action): TestAction => TestAction::make($action)->table($record);

    Livewire::test($page)->callAction($on(DeleteAction::class))->assertCanNotSeeTableRecords([$record]);
    $this->assertSoftDeleted($record);

    $trash = Livewire::test($page)
        ->callAction(TestAction::make('trash')->table())
        ->assertCanSeeTableRecords([$record])
        ->callAction($on(RestoreAction::class));
    $this->assertNotSoftDeleted($record);

    $record->refresh()->delete();

    $trash->callAction($on(ForceDeleteAction::class), ['confirmation' => 'hapus'])
        ->assertHasFormErrors(['confirmation']);
    $this->assertSoftDeleted($record);

    $trash->callAction($on(ForceDeleteAction::class), ['confirmation' => 'HAPUS'])->assertHasNoFormErrors();
    $this->assertModelMissing($record);
})->with([
    'category' => [ListCategories::class, Category::class],
    'author' => [ListAuthors::class, Author::class],
    'publisher' => [ListPublishers::class, Publisher::class],
    'book' => [ListBooks::class, Book::class],
    'copy' => [ListBookCopies::class, BookCopy::class],
    'user' => [ListUsers::class, User::class],
]);

it('keeps a copy that is out on loan until it is returned', function () {
    $loan = activeLoanForStudent(attendanceUuid());
    $item = $loan->items->sole();
    $copy = $item->bookCopy;

    expect($copy->delete())->toBeFalse()
        ->and($copy->trashBlocker())->toContain($loan->student_name_snapshot);

    app(ReturnService::class)->process($loan, [['loan_item_id' => $item->getKey()]], auth()->user(), today());

    expect($copy->refresh()->delete())->toBeTrue();
});

it('keeps the loan history when a copy and its book are deleted for good', function () {
    $loan = activeLoanForStudent(attendanceUuid());
    $item = $loan->items->sole();
    $copy = $item->bookCopy;
    $title = $copy->book->title;

    app(ReturnService::class)->process($loan, [['loan_item_id' => $item->getKey()]], auth()->user(), today());

    $copy->refresh()->delete();
    $copy->forceDelete();
    $copy->book->delete();
    $copy->book->forceDelete();

    $this->assertModelMissing($copy);
    $this->assertModelMissing($copy->book);

    expect($item->refresh()->title)->toBe($title)
        ->and($item->inventory_number)->toBe($copy->inventory_number)
        ->and($item->returned_at)->not->toBeNull();

    Livewire::test(ViewLoan::class, ['record' => $loan->getKey()])->assertSee([$title, $copy->inventory_number]);
});

it('keeps a book until all of its copies are gone', function () {
    $book = makeBookWithCopies(2);

    expect($book->delete())->toBeFalse();

    $book->copies->each->delete();
    expect($book->delete())->toBeTrue()
        ->and($book->forceDelete())->toBeFalse();

    BookCopy::onlyTrashed()->get()->each->forceDelete();
    expect($book->forceDelete())->toBeTrue();
});

it('explains in a dialog why a book with copies cannot be deleted', function () {
    $book = makeBookWithCopies(2);

    Livewire::test(ListBooks::class)
        ->mountAction(TestAction::make(DeleteAction::class)->table($book))
        ->assertMountedActionModalSee(['masih punya 2 eksemplar', 'Lihat eksemplar', 'Mengerti'])
        ->callMountedAction();

    $this->assertNotSoftDeleted($book);
});

it('skips blocked records in a selection', function () {
    $free = Book::factory()->create();
    $blocked = makeBookWithCopies();

    Livewire::test(ListBooks::class)
        ->selectTableRecords([$free->getKey(), $blocked->getKey()])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    $this->assertSoftDeleted($free);
    $this->assertNotSoftDeleted($blocked);
});

it('restores a copy only after its book', function () {
    $copy = makeBookWithCopies()->copies->sole();
    $copy->delete();
    $copy->book->delete();

    expect($copy->refresh()->restore())->toBeFalse();

    $copy->book->restore();
    expect($copy->refresh()->restore())->toBeTrue()
        ->and($copy->status)->toBe(BookCopyStatus::Available);
});

it('keeps a trashed author on the book when the book is saved', function () {
    $book = Book::factory()->create();
    $book->author->delete();

    Livewire::test(EditBook::class, ['record' => $book->getKey()])
        ->fillForm(['title' => 'Judul baru'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($book->refresh()->title)->toBe('Judul baru')
        ->and($book->author_id)->not->toBeNull();
});

it('refuses to delete your own account, or a staff member with loan records for good', function () {
    $staff = librarianUser();
    activeLoanForStudent(attendanceUuid(), 1, ['staff_id' => $staff->getKey()]);

    expect(auth()->user()->delete())->toBeFalse()
        ->and($staff->delete())->toBeTrue()
        ->and($staff->forceDelete())->toBeFalse()
        ->and($staff->roles()->count())->toBe(1);
});

it('does not bring a trashed student account back on sign-in', function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();

    studentPortalUser()->delete();

    expect(fn () => app(StudentAccountService::class)->provisionByUuid(IctAttendanceSchema::ACTIVE_UUID))
        ->toThrow(StudentInactiveException::class);
});

it('does not let a librarian delete or open the trash', function () {
    $this->actingAs(librarianUser());
    $category = Category::factory()->create();

    Livewire::test(ListCategories::class)
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($category))
        ->assertActionHidden(TestAction::make('trash')->table());
});
