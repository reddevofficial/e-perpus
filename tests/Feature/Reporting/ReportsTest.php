<?php

use App\Enums\LoanStatus;
use App\Filament\Resources\BorrowingRequests\Pages\ListBorrowingRequests;
use App\Models\Author;
use App\Models\Book;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\Borrowing\LoanService;
use Livewire\Livewire;

beforeEach(fn () => setUpAttendanceDatabase());

it('searches books by ISBN, title, author and inventory number', function () {
    $author = Author::factory()->create(['name' => 'Rina Kartika']);

    $book = makeBookWithCopies(1, [
        'title' => 'Pemrograman Web Modern',
        'isbn' => '9786021234567',
        'author_id' => $author->getKey(),
    ], ['inventory_number' => 'INV-0042']);

    expect(Book::query()->search('9786021234567')->pluck('id')->all())->toContain($book->getKey());
    expect(Book::query()->search('Pemrograman')->pluck('id')->all())->toContain($book->getKey());
    expect(Book::query()->search('Rina')->pluck('id')->all())->toContain($book->getKey());
    expect(Book::query()->search('INV-0042')->pluck('id')->all())->toContain($book->getKey());
});

it('counts how often each book was borrowed', function () {
    $popular = makeBookWithCopies(1);
    $unpopular = makeBookWithCopies(1);

    app(LoanService::class)->borrow(
        pendingRequestFor(attendanceUuid('active')),
        [$popular->copies->first()->getKey()],
        librarianUser(),
        now(),
        now()->addDays(7),
    );

    $counts = Book::query()->withCount('loanItems as times_borrowed')->orderByDesc('times_borrowed')->pluck('times_borrowed', 'title');

    expect($counts[$popular->title])->toBe(1)
        ->and($counts[$unpopular->title])->toBe(0);
});

it('detects overdue loans and computes days overdue', function () {
    $book = makeBookWithCopies(3);

    $overdue = Loan::factory()->overdue()->create(['due_date' => now()->subDays(3)->toDateString()]);
    LoanItem::create(['loan_id' => $overdue->getKey(), 'book_copy_id' => $book->copies[0]->getKey()]);

    $current = Loan::factory()->create(['due_date' => now()->addDays(3)->toDateString()]);
    LoanItem::create(['loan_id' => $current->getKey(), 'book_copy_id' => $book->copies[1]->getKey()]);

    $returned = Loan::factory()->overdue()->create([
        'due_date' => now()->subDays(3)->toDateString(),
        'status' => LoanStatus::Completed,
        'returned_at' => now()->subDay(),
    ]);
    LoanItem::create([
        'loan_id' => $returned->getKey(),
        'book_copy_id' => $book->copies[2]->getKey(),
        'returned_at' => now()->subDay(),
    ]);

    expect($overdue->isOverdue())->toBeTrue()
        ->and($overdue->daysOverdue())->toBe(3)
        ->and($current->isOverdue())->toBeFalse()
        ->and($returned->isOverdue())->toBeFalse();

    $ids = Loan::query()->overdue()->pluck('id')->all();

    expect($ids)->toContain($overdue->getKey())
        ->and($ids)->not->toContain($current->getKey())
        ->and($ids)->not->toContain($returned->getKey());
});

it('renders the admin dashboard and report pages for an administrator', function () {
    $admin = adminUser();

    $this->actingAs($admin)->get('/petugas')->assertOk();
    $this->actingAs($admin)->get('/petugas/most-borrowed-books')->assertOk();
    $this->actingAs($admin)->get('/petugas/inventory-report')->assertOk();
    $this->actingAs($admin)->get('/petugas/borrowing-report')->assertOk();
    $this->actingAs($admin)->get('/petugas/student-history')->assertOk();
});

it('lets librarians view reports', function () {
    $librarian = librarianUser();

    $this->actingAs($librarian)->get('/petugas/borrowing-report')->assertOk();
    $this->actingAs($librarian)->get('/petugas/most-borrowed-books')->assertOk();
});

it('exports the inventory report as CSV', function () {
    $admin = adminUser();
    makeBookWithCopies(1, ['title' => 'Buku Uji Ekspor'], ['inventory_number' => 'INV-EXPORT-1']);

    $response = $this->actingAs($admin)->get(route('reports.export', 'inventory'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $csv = $response->streamedContent();
    expect($csv)->toContain('Nomor Induk Buku')
        ->and($csv)->toContain('INV-EXPORT-1')
        ->and($csv)->toContain('Buku Uji Ekspor');
});

it('protects report exports with the reports permission', function () {
    $this->get(route('reports.export', 'inventory'))->assertRedirect('/petugas/login');

    $user = User::factory()->create(['is_active' => true]);
    $this->actingAs($user)->get(route('reports.export', 'inventory'))->assertForbidden();
});

it('shows pending requests in the staff table', function () {
    $admin = adminUser();
    $request = pendingRequestFor();

    Livewire::actingAs($admin)
        ->test(ListBorrowingRequests::class)
        ->assertCanSeeTableRecords([$request]);
});
