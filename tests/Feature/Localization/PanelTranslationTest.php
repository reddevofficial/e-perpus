<?php

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Filament\Resources\Loans\Pages\ListLoans;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Services\Borrowing\LoanService;
use Livewire\Livewire;

/**
 * Panel copy lives in lang/{en,id}/fields.php and lang/{en,id}/panel.php, so the
 * two languages must stay in step and no key may be left behind unused.
 */
function translationsFor(string $file): array
{
    return require lang_path($file);
}

beforeEach(function () {
    setUpAttendanceDatabase();

    $staff = librarianUser();
    $book = makeBookWithCopies(1);
    $loan = app(LoanService::class)->borrow(
        pendingRequestFor(),
        [$book->copies->first()->getKey()],
        $staff,
        now(),
        now()->addDays(7),
    );

    $this->staff = $staff;
    $this->loan = $loan;
});

it('keeps both languages key-for-key in sync', function () {
    foreach (['fields.php', 'panel.php', 'enum.php'] as $file) {
        $en = translationsFor('en/'.$file);
        $id = translationsFor('id/'.$file);

        expect(array_keys($en))->toBe(array_keys($id))
            ->and(array_filter($en))->toHaveCount(count($en))
            ->and(array_filter($id))->toHaveCount(count($id));
    }
});

it('uses every field key somewhere in the panel', function () {
    $sources = '';

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Filament'))) as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $sources .= file_get_contents($file->getPathname());
        }
    }

    $orphans = array_values(array_filter(
        array_keys(translationsFor('en/fields.php')),
        fn (string $key): bool => ! str_contains($sources, "fields.{$key}'"),
    ));

    expect($orphans)->toBe([]);
});

it('renders the loan table labels in Indonesian', function () {
    app()->setLocale('id');

    Livewire::actingAs($this->staff)->test(ListLoans::class)
        ->assertOk()
        ->assertSee(__('fields.loan_2'))
        ->assertSee(__('fields.due'))
        ->assertDontSee('Loan #');
});

it('renders the same labels in English', function () {
    app()->setLocale('en');

    Livewire::actingAs($this->staff)->test(ListLoans::class)
        ->assertOk()
        ->assertSee('Loan #')
        ->assertSee('Due')
        ->assertDontSee('No. peminjaman');
});

it('translates enum labels used in badges and filters', function () {
    expect(BookCopyStatus::Available->getLabel())->toBe('Tersedia');

    app()->setLocale('en');
    expect(BookCopyStatus::Available->getLabel())->toBe('Available')
        ->and(BookCondition::Damaged->getLabel())->toBe('Damaged');
});

it('translates form hints as well as labels', function () {
    $admin = adminUser();

    app()->setLocale('id');
    Livewire::actingAs($admin)->test(CreateUser::class)
        ->assertOk()
        ->assertSee(__('fields.hint_staff_accounts_only_students_sign_in_with_their_nipd_an'));

    app()->setLocale('en');
    Livewire::actingAs($admin)->test(CreateUser::class)
        ->assertOk()
        ->assertSee('Staff accounts only — students sign in with their NIPD and have no email.');
});
