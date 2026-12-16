<?php

namespace App\Console\Commands;

use App\Services\ActivityLogger;
use App\Services\Reporting\OverdueSummaryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Produces the daily overdue summary.
 *
 * Writes an inspectable JSON snapshot to storage (one file per day plus a
 * `latest.json` pointer) and records an audit entry. No email, WhatsApp or
 * other external notification is sent: nothing leaves the server unless an
 * administrator explicitly configures and approves a channel.
 *
 * The command never mutates loans. Overdue is a derived state; only a real
 * return closes a loan.
 */
class GenerateOverdueSummary extends Command
{
    protected $signature = 'library:overdue-summary
                            {--json : Print the summary as JSON instead of a table}
                            {--only-when-overdue : Do not write a snapshot when nothing is overdue}';

    protected $description = 'Generate the daily overdue summary (books past due and not returned)';

    private const DIRECTORY = 'overdue-summaries';

    public function handle(OverdueSummaryService $overdue, ActivityLogger $logger): int
    {
        $summary = $overdue->summary();

        if ($this->option('json')) {
            $this->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $this->info(sprintf(
            'Overdue summary for %s (%s): %d loan(s), %d copy(ies), %d student(s).',
            $summary['as_of'],
            $summary['timezone'],
            $summary['total_loans'],
            $summary['total_copies'],
            $summary['total_students'],
        ));

        if ($this->option('only-when-overdue') && $summary['total_copies'] === 0) {
            $this->line('Nothing is overdue; no snapshot written.');

            return self::SUCCESS;
        }

        if (! $this->option('json') && $summary['rows'] !== []) {
            $this->table(
                ['Loan #', 'Student', 'Class', 'Nomor Induk Buku', 'Title', 'Borrowed', 'Due', 'Days late'],
                array_map(fn (array $row) => [
                    $row['loan_number'],
                    $row['student_name'],
                    $row['student_class'],
                    $row['inventory_number'],
                    $row['book_title'],
                    $row['borrowed_at'],
                    $row['due_date'],
                    $row['days_overdue'],
                ], $summary['rows']),
            );
        }

        $payload = json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $path = self::DIRECTORY.'/'.$summary['as_of'].'.json';

        Storage::disk('local')->put($path, $payload);
        Storage::disk('local')->put(self::DIRECTORY.'/latest.json', $payload);

        $logger->log(
            action: 'overdue.summary_generated',
            description: sprintf(
                'Rekap keterlambatan per %s: %d peminjaman, %d eksemplar, %d siswa.',
                $summary['as_of'],
                $summary['total_loans'],
                $summary['total_copies'],
                $summary['total_students'],
            ),
            properties: [
                'as_of' => $summary['as_of'],
                'timezone' => $summary['timezone'],
                'total_loans' => $summary['total_loans'],
                'total_copies' => $summary['total_copies'],
                'total_students' => $summary['total_students'],
                'snapshot' => $path,
            ],
        );

        $this->line("Snapshot written to storage/app/private/{$path}.");

        return self::SUCCESS;
    }
}
