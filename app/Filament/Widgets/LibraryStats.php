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
            Stat::make(__('panel.stats.book_titles'), number_format($stats['books']))
                ->description(__('fields.hint_bibliographic_records'))
                ->descriptionIcon('heroicon-m-book-open')
                ->extraAttributes(['class' => 'ep-stat ep-stat--emerald']),
            Stat::make(__('panel.stats.physical_copies'), number_format($stats['copies']))
                ->description(__('panel.stats.available', ['count' => $stats['available']]))
                ->descriptionIcon('heroicon-m-archive-box')
                ->extraAttributes(['class' => 'ep-stat ep-stat--sky']),
            Stat::make(__('panel.stats.borrowed_copies'), number_format($stats['borrowed']))
                ->description(__('panel.stats.maintenance_and_lost', [
                    'maintenance' => $stats['maintenance'],
                    'lost' => $stats['lost'],
                ]))
                ->descriptionIcon('heroicon-m-arrow-right-circle')
                ->extraAttributes(['class' => 'ep-stat ep-stat--amber']),
            Stat::make(__('panel.stats.pending_requests'), number_format($stats['pending_requests']))
                ->description(__('fields.hint_waiting_at_the_counter'))
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->extraAttributes(['class' => 'ep-stat ep-stat--violet'])
                ->url(BorrowingRequestResource::getUrl('index')),
            Stat::make(__('panel.stats.active_loans'), number_format($stats['active_loans']))
                ->description(__('panel.stats.borrowed_today', ['count' => $stats['today_loans']]))
                ->descriptionIcon('heroicon-m-arrow-path')
                ->extraAttributes(['class' => 'ep-stat ep-stat--indigo'])
                ->url(LoanResource::getUrl('index')),
            Stat::make(__('panel.stats.overdue_loans'), number_format($stats['overdue_loans']))
                ->description(__('fields.hint_need_follow_up'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->extraAttributes(['class' => 'ep-stat ep-stat--rose'])
                ->url(LoanResource::getUrl('index')),
        ];
    }
}
