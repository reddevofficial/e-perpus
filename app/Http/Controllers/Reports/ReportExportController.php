<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV exports for the report screens.
 *
 * Kept outside Filament so the response is a regular authenticated download.
 * Permissions are checked against the same "reports.view" permission used by
 * the report pages.
 */
class ReportExportController extends Controller
{
    public function __invoke(Request $request, string $report): StreamedResponse
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        return match ($report) {
            'inventory' => $this->inventory(),
            'borrowing' => $this->borrowing(),
            'most-borrowed' => $this->mostBorrowed(),
            'student-history' => $this->borrowing('student-borrowing-history'),
            default => abort(404),
        };
    }

    private function inventory(): StreamedResponse
    {
        return $this->download('book-inventory-'.now()->format('Ymd-His').'.csv', [
            'Inventory number', 'Title', 'ISBN', 'Condition', 'Status', 'Times lent',
        ], function () {
            foreach (BookCopy::query()->with('book')->withCount('loanItems')->orderBy('inventory_number')->cursor() as $copy) {
                yield [
                    $copy->inventory_number,
                    $copy->book?->title,
                    $copy->book?->isbn,
                    $copy->condition?->value,
                    $copy->status?->value,
                    $copy->loan_items_count,
                ];
            }
        });
    }

    private function borrowing(string $prefix = 'borrowing-report'): StreamedResponse
    {
        return $this->download($prefix.'-'.now()->format('Ymd-His').'.csv', [
            'Loan number', 'Student', 'Student number', 'Class', 'Borrowed at', 'Due date',
            'Returned at', 'Status', 'Copies',
        ], function () {
            foreach (Loan::query()->withCount('items')->orderByDesc('borrowed_at')->cursor() as $loan) {
                yield [
                    $loan->loan_number,
                    $loan->student_name_snapshot,
                    $loan->student_number_snapshot,
                    $loan->student_class_snapshot,
                    $loan->borrowed_at?->toDateTimeString(),
                    $loan->due_date?->toDateString(),
                    $loan->returned_at?->toDateTimeString(),
                    $loan->status?->value,
                    $loan->items_count,
                ];
            }
        });
    }

    private function mostBorrowed(): StreamedResponse
    {
        return $this->download('most-borrowed-books-'.now()->format('Ymd-His').'.csv', [
            'Title', 'ISBN', 'Category', 'Times borrowed', 'Physical copies',
        ], function () {
            foreach (Book::query()
                ->with('category')
                ->withCount('loanItems as times_borrowed')
                ->withCount('copies')
                ->orderByDesc('times_borrowed')
                ->orderBy('title')
                ->cursor() as $book) {
                yield [
                    $book->title,
                    $book->isbn,
                    $book->category?->name,
                    $book->times_borrowed,
                    $book->copies_count,
                ];
            }
        });
    }

    private function download(string $filename, array $headers, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM so Excel opens accented titles correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            foreach ($rows() as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
