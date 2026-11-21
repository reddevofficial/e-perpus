<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use App\Filament\Resources\Loans\LoanResource;
use App\Services\Reporting\DashboardStatsService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LibraryStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $stats = app(DashboardStatsService::class)->summary();

        return [
            Stat::make('Book titles', number_format($stats['books']))
                ->description('Bibliographic records')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('primary'),
            Stat::make('Physical copies', number_format($stats['copies']))
                ->description("{$stats['available']} available")
                ->descriptionIcon('heroicon-m-archive-box')
                ->color('info'),
            Stat::make('Borrowed copies', number_format($stats['borrowed']))
                ->description("{$stats['maintenance']} in maintenance · {$stats['lost']} lost")
                ->descriptionIcon('heroicon-m-arrow-right-circle')
                ->color('warning'),
            Stat::make('Pending requests', number_format($stats['pending_requests']))
                ->description('Waiting at the counter')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color($stats['pending_requests'] > 0 ? 'warning' : 'success')
                ->url(BorrowingRequestResource::getUrl('index')),
            Stat::make('Active loans', number_format($stats['active_loans']))
                ->description("{$stats['today_loans']} borrowed today")
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('success')
                ->url(LoanResource::getUrl('index')),
            Stat::make('Overdue loans', number_format($stats['overdue_loans']))
                ->description('Need follow-up')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($stats['overdue_loans'] > 0 ? 'danger' : 'success')
                ->url(LoanResource::getUrl('index')),
        ];
    }
}
