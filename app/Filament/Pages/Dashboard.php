<?php

namespace App\Filament\Pages;

use App\Services\Reporting\DashboardStatsService;
use App\Services\Student\StudentDashboardService;
use Filament\Pages\Dashboard as FilamentDashboard;
use Illuminate\Contracts\View\View;

/**
 * The staff dashboard opens like the student one: a greeting and what needs
 * attention now. The figures themselves are in the widgets below it.
 */
class Dashboard extends FilamentDashboard
{
    public function getHeader(): ?View
    {
        $stats = app(DashboardStatsService::class)->summary();

        return view('filament.pages.dashboard-header', [
            'greeting' => app(StudentDashboardService::class)->greeting(),
            'name' => filament()->getUserName(filament()->auth()->user()),
            'status' => match (true) {
                $stats['overdue_loans'] > 0 && $stats['pending_requests'] > 0 => __('panel.dashboard.status_both', [
                    'pending' => $stats['pending_requests'],
                    'overdue' => $stats['overdue_loans'],
                ]),
                $stats['overdue_loans'] > 0 => __('panel.dashboard.status_overdue', ['overdue' => $stats['overdue_loans']]),
                $stats['pending_requests'] > 0 => __('panel.dashboard.status_pending', ['pending' => $stats['pending_requests']]),
                default => __('panel.dashboard.status_clear'),
            },
        ]);
    }
}
