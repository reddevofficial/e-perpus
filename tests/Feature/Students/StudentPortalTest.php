<?php

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use App\Models\User;
use App\Services\Student\StudentAccountService;
use App\Support\Roles;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\IctAttendanceSchema;

/**
 * Student self-service area (/siswa). Livewire multi-file components
 * (resources/views/livewire/siswa) rendered as full pages, separate from the
 * Filament staff panel.
 */
beforeEach(function () {
    IctAttendanceSchema::create();
    IctAttendanceSchema::configure();
});

function portalStudent(string $uuid = IctAttendanceSchema::ACTIVE_UUID): User
{
    return app(StudentAccountService::class)->provisionByUuid($uuid);
}

function portalLogin(): Testable
{
    return Livewire::test('siswa.login');
}

it('redirects guests to the student login page', function () {
    $this->get('/siswa/pinjaman')->assertRedirect(route('siswa.login'));
    $this->get('/siswa/buku')->assertRedirect(route('siswa.login'));
    $this->get('/siswa')->assertRedirect(route('siswa.login'));
});

it('sends visitors from the site root to the student login', function () {
    $this->get('/')->assertRedirect(route('siswa.login'));
});

it('sends a signed-in student from the site root to the dashboard', function () {
    $this->actingAs(portalStudent())->get('/')->assertRedirect(route('siswa.dashboard'));
});

it('shows the student login page as a livewire component', function () {
    $this->get(route('siswa.login'))
        ->assertOk()
        ->assertSee('Masuk area siswa')
        ->assertSee('Perpustakaan digital sekolah')
        ->assertSee('Ingat saya')
        ->assertSee('images/smkn-2-logo-192.png', false)
        ->assertSee('favicon.ico', false)
        ->assertSee('wire:submit="login"', false);
});

it('shows real catalogue figures on the login brand panel', function () {
    makeBookWithCopies(2, ['title' => 'Buku Panel']);

    $this->get(route('siswa.login'))
        ->assertOk()
        ->assertSee('Judul buku')
        ->assertSee('Eksemplar tersedia');
});

it('hides the login figures while the catalogue is empty', function () {
    $this->get(route('siswa.login'))
        ->assertOk()
        ->assertDontSee('Eksemplar tersedia');
});

it('logs a student in with their NIPD and date of birth password', function () {
    portalStudent();

    portalLogin()
        ->set('nipd', '0051234501')
        ->set('password', '20100315')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('siswa.dashboard'));

    expect(auth()->user()?->student_uuid)->toBe(IctAttendanceSchema::ACTIVE_UUID)
        ->and(auth()->user()->last_login_at)->not->toBeNull();
});

it('validates the login form', function () {
    portalLogin()
        ->set('nipd', '')
        ->set('password', '')
        ->call('login')
        ->assertHasErrors(['nipd', 'password']);
});

it('blocks a student login for a minute after five wrong passwords', function () {
    portalStudent();

    foreach (range(1, 5) as $attempt) {
        portalLogin()->set('nipd', '0051234501')->set('password', '00000000')->call('login')
            ->assertSee(__('siswa.login.failed'));
    }

    // Even the right password has to wait now; another NIPD is not affected.
    portalLogin()->set('nipd', '0051234501')->set('password', '20100315')->call('login')
        ->assertHasErrors('nipd')
        ->assertSee('Terlalu banyak percobaan');
    portalLogin()->set('nipd', '0059999999')->set('password', '00000000')->call('login')
        ->assertSee(__('siswa.login.failed'));
    expect(auth()->check())->toBeFalse();

    $this->travel(61)->seconds();

    portalLogin()->set('nipd', '0051234501')->set('password', '20100315')->call('login')
        ->assertRedirect(route('siswa.dashboard'));
});

it('starts counting again after a successful login', function () {
    portalStudent();

    foreach (range(1, 2) as $round) {
        foreach (range(1, 4) as $attempt) {
            portalLogin()->set('nipd', '0051234501')->set('password', '00000000')->call('login');
        }

        portalLogin()->set('nipd', '0051234501')->set('password', '20100315')->call('login')
            ->assertRedirect(route('siswa.dashboard'));
        auth()->logout();
    }
});

it('sends an already signed-in student straight to the dashboard', function () {
    $this->actingAs(portalStudent())
        ->get(route('siswa.login'))
        ->assertRedirect(route('siswa.dashboard'));
});

it('renders the student pages as livewire components', function () {
    $this->actingAs(portalStudent());

    foreach (['siswa.loans', 'siswa.history', 'siswa.profile', 'siswa.books'] as $name) {
        $this->get(route($name))
            ->assertOk()
            ->assertSee('wire:snapshot', false);
    }
});

it('rejects a wrong password at the student login', function () {
    portalStudent();

    portalLogin()
        ->set('nipd', '0051234501')
        ->set('password', '00000000')
        ->call('login')
        ->assertHasErrors('nipd');

    expect(auth()->check())->toBeFalse();
});

it('rejects an unknown NIPD without revealing whether it exists', function () {
    portalStudent();

    portalLogin()
        ->set('nipd', '9999999999')
        ->set('password', '20100315')
        ->call('login')
        ->assertHasErrors('nipd');

    expect(auth()->check())->toBeFalse();
});

it('does not accept the old login email any more', function () {
    portalStudent();

    portalLogin()
        ->set('nipd', 'someone@student.e-perpus.local')
        ->set('password', '20100315')
        ->call('login')
        ->assertHasErrors('nipd');

    expect(auth()->check())->toBeFalse();
});

it('keeps staff accounts out of the student login', function () {
    librarianUser(['email' => 'petugas@example.test']);

    portalLogin()
        ->set('nipd', 'petugas@example.test')
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors('nipd');

    expect(auth()->check())->toBeFalse();
});

it('keeps staff accounts out of the student area', function () {
    $this->actingAs(librarianUser())
        ->get(route('siswa.loans'))
        ->assertForbidden();
});

it('shows only the signed-in student active loans', function () {
    $mine = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID);
    $other = activeLoanForStudent(IctAttendanceSchema::DELETED_UUID);

    $myTitle = $mine->items->first()->bookCopy->book->title;
    $otherTitle = $other->items->first()->bookCopy->book->title;

    $this->actingAs(portalStudent())
        ->get(route('siswa.loans'))
        ->assertOk()
        ->assertSee($mine->loan_number)
        ->assertSee($myTitle)
        ->assertDontSee($otherTitle)
        ->assertSee('1 / '.(int) config('library.borrowing.max_books_per_student', 3).' buku dipinjam');
});

it('marks an overdue loan as late', function () {
    $loan = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID, loanAttributes: [
        'borrowed_at' => now()->subDays(20),
        'due_date' => now()->subDays(10)->toDateString(),
    ]);

    $this->actingAs(portalStudent())
        ->get(route('siswa.loans'))
        ->assertOk()
        ->assertSee('Terlambat 10 hari')
        ->assertSee($loan->loan_number);
});

it('lists completed loans in the history page', function () {
    $loan = activeLoanForStudent(IctAttendanceSchema::ACTIVE_UUID);
    $loan->items()->first()->update([
        'returned_at' => now(),
        'return_condition' => BookCondition::Good->value,
    ]);
    $loan->update(['status' => 'completed', 'returned_at' => now()]);

    $this->actingAs(portalStudent())
        ->get(route('siswa.history'))
        ->assertOk()
        ->assertSee($loan->loan_number)
        ->assertSee(BookCondition::Good->getLabel())
        ->assertSee('1 total pinjaman');
});

it('shows the student identity on the profile page', function () {
    $student = portalStudent();

    $this->actingAs($student)
        ->get(route('siswa.profile'))
        ->assertOk()
        ->assertSee('Ayu Lestari')
        ->assertSee('0051234561')
        ->assertSee('XI TKI 1')
        ->assertSee('Profil &amp; pengaturan', false)
        ->assertSee('Data kesiswaan')
        // The printed/screen student card was removed from this page.
        ->assertDontSee('Kartu pelajar')
        ->assertDontSee('Cetak kartu')
        ->assertDontSee('window.print()', false);
});

it('lists books with covers and links each one to its detail page', function () {
    $withCover = makeBookWithCopies(2, ['title' => 'Laskar Pelangi', 'cover_image' => 'book-covers/laskar.jpg']);
    $withoutCover = makeBookWithCopies(1, ['title' => 'Bumi Manusia', 'cover_image' => null]);

    $this->actingAs(portalStudent())
        ->get(route('siswa.books'))
        ->assertOk()
        ->assertSee('Laskar Pelangi')
        ->assertSee('/storage/book-covers/laskar.jpg')
        ->assertSee('Bumi Manusia')
        ->assertSee(route('siswa.books.show', $withCover), false)
        ->assertSee(route('siswa.books.show', $withoutCover), false)
        ->assertSee('2 tersedia');
});

it('filters the book list by search term', function () {
    makeBookWithCopies(1, ['title' => 'Filosofi Teras']);
    makeBookWithCopies(1, ['title' => 'Laskar Pelangi']);

    $this->actingAs(portalStudent());

    // Live search (no page reload) and the same term arriving through the URL.
    Livewire::test('siswa.books')
        ->assertSee('Laskar Pelangi')
        ->set('search', 'Teras')
        ->assertSee('Filosofi Teras')
        ->assertDontSee('Laskar Pelangi')
        ->call('clearSearch')
        ->assertSee('Laskar Pelangi');

    $this->get(route('siswa.books', ['q' => 'Teras']))
        ->assertOk()
        ->assertSee('Filosofi Teras')
        ->assertDontSee('Laskar Pelangi');
});

it('shows the book detail page with availability and description', function () {
    $book = makeBookWithCopies(3, [
        'title' => 'Filosofi Teras',
        'description' => 'Panduan hidup tenang ala Stoa.',
        'page_count' => 320,
    ]);

    BookCopy::factory()->create([
        'book_id' => $book->getKey(),
        'status' => BookCopyStatus::Borrowed,
        'condition' => BookCondition::Good,
    ]);

    $this->actingAs(portalStudent())
        ->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('Filosofi Teras')
        ->assertSee('Tersedia 3 dari 4 eksemplar')
        ->assertSee('Panduan hidup tenang ala Stoa.')
        ->assertSee('320 halaman');
});

it('tells the student when a book is fully borrowed', function () {
    $book = makeBookWithCopies(1, ['title' => 'Sejarah Indonesia'], ['status' => BookCopyStatus::Borrowed]);

    $this->actingAs(portalStudent())
        ->get(route('siswa.books.show', $book))
        ->assertOk()
        ->assertSee('Semua eksemplar sedang dipinjam');
});

it('returns 404 for a book that does not exist', function () {
    $this->actingAs(portalStudent())
        ->get('/siswa/buku/999999')
        ->assertNotFound();
});

it('logs a student out', function () {
    $this->actingAs(portalStudent())
        ->post(route('siswa.logout'))
        ->assertRedirect(route('siswa.login'));

    expect(auth()->check())->toBeFalse();
});

it('denies access when the account is not linked to a student', function () {
    $user = User::factory()->create(['is_active' => true, 'student_uuid' => null]);
    $user->syncRoles([Roles::Student]);

    $this->actingAs($user)
        ->get(route('siswa.loans'))
        ->assertForbidden();
});

it('denies access when the student account is inactive', function () {
    $student = portalStudent();
    $student->update(['is_active' => false]);

    $this->actingAs($student->refresh())
        ->get(route('siswa.loans'))
        ->assertForbidden();
});
