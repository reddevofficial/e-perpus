<?php

use App\Filament\Resources\BookCopies\Pages\EditBookCopy;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Books\Pages\CreateBook;
use App\Filament\Resources\Books\Pages\EditBook;
use App\Filament\Resources\Books\Pages\ListBooks;
use App\Filament\Resources\Books\RelationManagers\CopiesRelationManager;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\Borrowing\LoanService;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Livewire\GlobalSearch;
use Livewire\Livewire;

it('finds an account by its NIPD in the table and in the global search', function () {
    $this->actingAs(adminUser());

    $student = User::factory()->create(['name' => 'Ayu Lestari', 'nipd' => '12345.678']);
    $other = User::factory()->create(['name' => 'Budi Santoso', 'nipd' => '99999.111']);

    Livewire::test(ListUsers::class)
        ->searchTable('12345')
        ->assertCanSeeTableRecords([$student])
        ->assertCanNotSeeTableRecords([$other]);

    Livewire::test(GlobalSearch::class)
        ->set('search', '12345')
        ->assertSee('Ayu Lestari')
        ->assertDontSee('Budi Santoso');
});

it('finds a book by its title, author or ISBN', function (string $term) {
    $this->actingAs(adminUser());

    $author = Author::factory()->create(['name' => 'Andrea Hirata']);
    $book = Book::factory()->for($author)->create(['title' => 'Laskar Pelangi', 'isbn' => '9789793062792']);
    $other = Book::factory()->create(['title' => 'Fisika Dasar', 'isbn' => '9786020000000']);

    Livewire::test(ListBooks::class)
        ->searchTable($term)
        ->assertCanSeeTableRecords([$book])
        ->assertCanNotSeeTableRecords([$other]);

    Livewire::test(GlobalSearch::class)
        ->set('search', $term)
        ->assertSee('Laskar Pelangi')
        ->assertDontSee('Fisika Dasar');
})->with(['Laskar', 'Hirata', '9789793062792']);

it('keeps accounts out of the global search of a librarian', function () {
    User::factory()->create(['name' => 'Ayu Lestari', 'nipd' => '12345.678']);

    Livewire::actingAs(librarianUser())->test(GlobalSearch::class)
        ->set('search', '12345')
        ->assertDontSee('Ayu Lestari');
});

it('offers the create button in the table toolbar to those who may use it', function () {
    $create = TestAction::make(CreateAction::class)->table();

    Livewire::actingAs(adminUser())->test(ListCategories::class)
        ->assertActionVisible($create)
        ->assertSee('Tambah Kategori');

    Livewire::actingAs(librarianUser())->test(ListCategories::class)
        ->assertActionHidden($create)
        ->assertDontSee('Tambah Kategori');
});

it('adds a copy from the book page', function () {
    $this->actingAs(adminUser());

    $book = Book::factory()->create();

    Livewire::test(CopiesRelationManager::class, ['ownerRecord' => $book, 'pageClass' => EditBook::class])
        ->callAction(TestAction::make(CreateAction::class)->table(), ['inventory_number' => 'INV-00123'])
        ->assertHasNoActionErrors();

    expect($book->copies()->sole()->inventory_number)->toBe('INV-00123');
});

it('tells an empty list apart from a search without a match', function () {
    $this->actingAs(adminUser());

    Livewire::test(ListBooks::class)
        ->assertSee('Belum ada buku')
        ->searchTable('tidak ada')
        ->assertSee(__('panel.empty.no_match_heading'));
});

it('deletes a record from the save row of its edit page', function () {
    $this->actingAs(adminUser());

    $category = Category::factory()->create();

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->assertSee('Hapus Kategori')
        ->callAction(TestAction::make(DeleteAction::class)->schemaComponent('form-actions', schema: 'content'));

    $this->assertSoftDeleted($category);
});

it('explains why a copy that is out on loan cannot be deleted', function () {
    $this->actingAs(adminUser());

    $copy = makeBookWithCopies(1)->copies->first();
    app(LoanService::class)->borrow(pendingRequestFor(), [$copy->getKey()], librarianUser(), now(), now()->addDays(7));

    Livewire::test(EditBookCopy::class, ['record' => $copy->getKey()])
        ->mountAction(TestAction::make(DeleteAction::class)->schemaComponent('form-actions', schema: 'content'))
        ->callMountedAction();

    $this->assertNotSoftDeleted($copy);
});

it('shows covers from the public disk by a path that works on any computer', function () {
    $this->actingAs(adminUser());

    Book::factory()->create(['cover_image' => 'book-covers/laskar.jpg']);
    Book::factory()->create(['cover_image' => null]);

    Livewire::test(ListBooks::class)
        ->assertSeeHtml('src="/storage/book-covers/laskar.jpg"')
        ->assertSeeHtml('src="data:image/svg+xml;base64,');
});

it('returns to the table after saving a book', function () {
    $this->actingAs(adminUser());

    $book = Book::factory()->create();

    Livewire::test(EditBook::class, ['record' => $book->getKey()])
        ->fillForm(['title' => 'Judul baru'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertRedirect(BookResource::getUrl('index'));

    Livewire::test(CreateBook::class)
        ->fillForm([
            'title' => 'Laskar Pelangi',
            'category_id' => $book->category_id,
            'author_id' => $book->author_id,
            'publisher_id' => $book->publisher_id,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect(BookResource::getUrl('index'));
});

it('returns to the table after saving any other record', function () {
    $this->actingAs(adminUser());

    $category = Category::factory()->create();

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertRedirect(CategoryResource::getUrl('index'));
});
