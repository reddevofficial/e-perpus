<?php

namespace App\Filament\Widgets;

use App\Services\Reporting\DashboardStatsService;
use Filament\Widgets\ChartWidget;

class BorrowingTrend extends ChartWidget
{
    protected ?string $heading = 'Aktivitas peminjaman (6 bulan terakhir)';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 2;

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $data = app(DashboardStatsService::class)->monthlyLoans(6);

        return [
            'datasets' => [
                [
                    'label' => __('panel.widgets.loans_created'),
                    'data' => $data['values'],
                    'borderColor' => '#0f766e',
                    'backgroundColor' => 'rgba(15, 118, 110, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $data['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
