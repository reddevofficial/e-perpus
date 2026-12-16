<?php

use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use App\Services\Reporting\OverdueSummaryService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    setUpAttendanceDatabase();
    Storage::fake('local');
});

/**
 * Creates an active loan holding one borrowed copy.
 *
 * @return array{0: Loan, 1: LoanItem}
 */
function loanWithOpenCopy(array $loanAttributes = [], array $copyAttributes = []): array
{
    $loan = Loan::factory()->create([
        'student_name_snapshot' => 'Ayu Lestari',
        'student_class_snapshot' => 'XI PPLG A',
        'borrowed_at' => now()->subDays(10),
        'due_date' => now()->subDays(3)->toDateString(),
        ...$loanAttributes,
    ]);

    $book = makeBookWithCopies(1, ['title' => 'Buku Terlambat'], [
        'inventory_number' => 'INV-LATE-1',
        'status' => BookCopyStatus::Borrowed,
        ...$copyAttributes,
    ]);

    $item = LoanItem::create([
        'loan_id' => $loan->getKey(),
        'book_copy_id' => $book->copies->first()->getKey(),
    ]);

    return [$loan, $item];
}

it('includes a loan that is past its due date', function () {
    [$loan, $item] = loanWithOpenCopy(['due_date' => now()->subDays(3)->toDateString()]);

    $summary = app(OverdueSummaryService::class)->summary();

    expect($summary['total_loans'])->toBe(1)
        ->and($summary['total_copies'])->toBe(1)
        ->and($summary['total_students'])->toBe(1)
        ->and($summary['rows'])->toHaveCount(1)
        ->and($summary['rows'][0])->toMatchArray([
            'loan_number' => $loan->loan_number,
            'student_name' => 'Ayu Lestari',
            'student_class' => 'XI PPLG A',
            'inventory_number' => 'INV-LATE-1',
            'book_title' => 'Buku Terlambat',
            'due_date' => now()->subDays(3)->toDateString(),
            'days_overdue' => 3,
        ]);
});

it('excludes a loan that is not yet due', function () {
    loanWithOpenCopy(['due_date' => now()->addDays(2)->toDateString()]);

    $summary = app(OverdueSummaryService::class)->summary();

    expect($summary['total_loans'])->toBe(0)
        ->and($summary['rows'])->toBe([]);
});

it('excludes a loan that is due exactly today', function () {
    loanWithOpenCopy(['due_date' => now()->toDateString()]);

    $summary = app(OverdueSummaryService::class)->summary();

    expect($summary['total_loans'])->toBe(0)
        ->and(app(OverdueSummaryService::class)->query()->count())->toBe(0);
});

it('excludes loans that are fully returned or completed', function () {
    [$loan, $item] = loanWithOpenCopy();

    $item->forceFill(['returned_at' => now()->subDay()])->save();
    $loan->forceFill(['status' => LoanStatus::Completed, 'returned_at' => now()->subDay()])->save();

    $completedWithOpenItem = Loan::factory()->create([
        'status' => LoanStatus::Completed,
        'due_date' => now()->subDays(5)->toDateString(),
        'returned_at' => now()->subDays(4),
    ]);
    LoanItem::create([
        'loan_id' => $completedWithOpenItem->getKey(),
        'book_copy_id' => makeBookWithCopies(1)->copies->first()->getKey(),
    ]);

    $summary = app(OverdueSummaryService::class)->summary();

    expect($summary['total_loans'])->toBe(0)
        ->and($summary['total_copies'])->toBe(0);
});

it('counts only the unreturned copies of a partially returned loan', function () {
    $loan = Loan::factory()->create([
        'due_date' => now()->subDays(2)->toDateString(),
        'borrowed_at' => now()->subDays(9),
    ]);

    $book = makeBookWithCopies(2, ['title' => 'Dua Salinan'], [
        'status' => BookCopyStatus::Borrowed,
    ]);

    $returned = LoanItem::create([
        'loan_id' => $loan->getKey(),
        'book_copy_id' => $book->copies[0]->getKey(),
        'returned_at' => now()->subDay(),
    ]);

    $open = LoanItem::create([
        'loan_id' => $loan->getKey(),
        'book_copy_id' => $book->copies[1]->getKey(),
    ]);

    $summary = app(OverdueSummaryService::class)->summary();

    expect($summary['total_loans'])->toBe(1)
        ->and($summary['total_copies'])->toBe(1)
        ->and($summary['rows'][0]['book_copy_id'])->toBe($open->book_copy_id)
        ->and($summary['rows'][0]['days_overdue'])->toBe(2)
        ->and($summary['rows'][0]['book_copy_id'])->not->toBe($returned->book_copy_id);

    // Loan status is untouched: overdue is derived, never stored.
    expect($loan->refresh()->status)->toBe(LoanStatus::Active);
});

it('uses the application timezone for the due-date boundary', function () {
    config(['app.timezone' => 'Asia/Jakarta']);

    [$loan] = loanWithOpenCopy(['due_date' => '2026-03-01']);

    // 23:30 on the due date in Jakarta: still on time.
    $this->travelTo(Carbon::parse('2026-03-01 23:30:00', 'Asia/Jakarta'));

    expect(app(OverdueSummaryService::class)->summary()['total_copies'])->toBe(0);

    // 00:30 the next local day: one day late.
    $this->travelTo(Carbon::parse('2026-03-02 00:30:00', 'Asia/Jakarta'));

    $summary = app(OverdueSummaryService::class)->summary();

    expect($summary['timezone'])->toBe('Asia/Jakarta')
        ->and($summary['as_of'])->toBe('2026-03-02')
        ->and($summary['rows'][0]['days_overdue'])->toBe(1)
        ->and($summary['rows'][0]['loan_id'])->toBe($loan->getKey());

    $this->travelBack();
});

it('writes a daily snapshot and an audit entry without touching loan status', function () {
    [$loan] = loanWithOpenCopy(['due_date' => now()->subDays(4)->toDateString()]);

    $this->artisan('library:overdue-summary')
        ->expectsOutputToContain('1 loan(s), 1 copy(ies), 1 student(s)')
        ->assertSuccessful();

    $path = 'overdue-summaries/'.now()->toDateString().'.json';

    Storage::disk('local')->assertExists($path);
    Storage::disk('local')->assertExists('overdue-summaries/latest.json');

    $payload = json_decode(Storage::disk('local')->get($path), true);

    expect($payload['total_loans'])->toBe(1)
        ->and($payload['rows'][0]['days_overdue'])->toBe(4)
        ->and($payload['rows'][0]['inventory_number'])->toBe('INV-LATE-1');

    $this->assertDatabaseHas('activity_logs', ['action' => 'overdue.summary_generated']);
    expect($loan->refresh()->status)->toBe(LoanStatus::Active);
});

it('can skip the snapshot when nothing is overdue', function () {
    loanWithOpenCopy(['due_date' => now()->addDays(4)->toDateString()]);

    $this->artisan('library:overdue-summary', ['--only-when-overdue' => true])
        ->expectsOutputToContain('no snapshot written')
        ->assertSuccessful();

    Storage::disk('local')->assertMissing('overdue-summaries/'.now()->toDateString().'.json');
});

it('renders the overdue report and dashboard widget for staff', function () {
    loanWithOpenCopy();

    $this->actingAs(librarianUser())
        ->get('/petugas/overdue-report')
        ->assertOk()
        ->assertSee('Rekap Keterlambatan Harian')
        ->assertSee('INV-LATE-1');

    $this->actingAs(adminUser())
        ->get('/petugas')
        ->assertOk();
});

it('denies the overdue report to users without the reports permission', function () {
    $user = User::factory()->create(['is_active' => true]);

    $this->actingAs($user)->get('/petugas/overdue-report')->assertForbidden();
});

it('exports the overdue summary as CSV', function () {
    loanWithOpenCopy();

    $response = $this->actingAs(adminUser())->get(route('reports.export', 'overdue'));

    $response->assertOk();

    $csv = $response->streamedContent();

    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($csv)->toContain('Hari terlambat')
        ->and($csv)->toContain('INV-LATE-1')
        ->and($csv)->toContain('Buku Terlambat')
        ->and($csv)->toContain('Ayu Lestari');
});
