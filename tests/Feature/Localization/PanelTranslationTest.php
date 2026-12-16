<?php

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Filament\Resources\Loans\Pages\ListLoans;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Services\Borrowing\LoanService;
use Livewire\Livewire;

/**
 * Panel copy lives in lang/id/{fields,panel,enum}.php. The panel is
 * Indonesian-only, so every key must be filled and none may be left unused.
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

it('keeps every translation key filled', function () {
    foreach (['fields.php', 'panel.php', 'enum.php', 'errors.php'] as $file) {
        $translations = translationsFor('id/'.$file);

        expect(array_filter($translations))->toHaveCount(count($translations));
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
        array_keys(translationsFor('id/fields.php')),
        fn (string $key): bool => ! str_contains($sources, "fields.{$key}'"),
    ));

    expect($orphans)->toBe([]);
});

it('renders the loan table labels in Indonesian', function () {
    Livewire::actingAs($this->staff)->test(ListLoans::class)
        ->assertOk()
        ->assertSee(__('fields.loan_2'))
        ->assertSee(__('fields.due'))
        ->assertDontSee('Loan #');
});

it('translates enum labels used in badges and filters', function () {
    expect(BookCopyStatus::Available->getLabel())->toBe('Tersedia')
        ->and(BookCondition::Damaged->getLabel())->toBe('Rusak');
});

it('translates form hints as well as labels', function () {
    $admin = adminUser();

    Livewire::actingAs($admin)->test(CreateUser::class)
        ->assertOk()
        ->assertSee(__('fields.hint_staff_accounts_only_students_sign_in_with_their_nipd_an'))
        ->assertDontSee('Staff accounts only');
});
