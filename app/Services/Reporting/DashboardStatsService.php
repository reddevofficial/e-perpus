<?php

namespace App\Services\Reporting;

use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowingRequest;
use App\Models\Loan;
use Illuminate\Support\Facades\DB;

class DashboardStatsService
{
    /** @return array<string, int> */
    public function summary(): array
    {
        return [
            'books' => Book::query()->count(),
            'copies' => BookCopy::query()->count(),
            'available' => BookCopy::query()->where('status', BookCopyStatus::Available)->count(),
            'borrowed' => BookCopy::query()->where('status', BookCopyStatus::Borrowed)->count(),
            'maintenance' => BookCopy::query()->where('status', BookCopyStatus::Maintenance)->count(),
            'lost' => BookCopy::query()->where('status', BookCopyStatus::Lost)->count(),
            'pending_requests' => BorrowingRequest::query()->pending()->count(),
            'active_loans' => Loan::query()->active()->count(),
            'overdue_loans' => Loan::query()->overdue()->count(),
            'today_loans' => Loan::query()->whereDate('borrowed_at', today())->count(),
        ];
    }

    /**
     * Loan counts for the last N months, used by the dashboard chart.
     *
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    public function monthlyLoans(int $months = 6): array
    {
        $start = now()->subMonths($months - 1)->startOfMonth();

        $periodExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', borrowed_at)",
            'pgsql' => "to_char(borrowed_at, 'YYYY-MM')",
            default => "DATE_FORMAT(borrowed_at, '%Y-%m')",
        };

        $counts = Loan::query()
            ->where('borrowed_at', '>=', $start)
            ->selectRaw("{$periodExpression} as period, COUNT(*) as total")
            ->groupBy('period')
            ->pluck('total', 'period');

        $labels = [];
        $values = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $labels[] = $month->format('M Y');
            $values[] = (int) ($counts[$month->format('Y-m')] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
