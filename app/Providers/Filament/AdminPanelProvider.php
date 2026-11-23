<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\BorrowingTrend;
use App\Filament\Widgets\LibraryStats;
use App\Filament\Widgets\OverdueBooks;
use App\Filament\Widgets\PendingRequests;
use App\Filament\Widgets\RecentLoans;
use App\Http\Middleware\SetLocale;
use App\Support\Locale;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('petugas')
            ->login()
            ->brandName('E-Perpus')
            ->brandLogo(asset('images/smkn-2-logo-192.png'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/favicon.png'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Instrument Sans')
            ->colors([
                'primary' => Color::Teal,
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'info' => Color::Sky,
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make(__('panel.groups.master_data'))->icon('heroicon-o-book-open'),
                NavigationGroup::make(__('panel.groups.circulation'))->icon('heroicon-o-arrow-path'),
                NavigationGroup::make(__('panel.groups.reports'))->icon('heroicon-o-chart-bar'),
                NavigationGroup::make(__('panel.groups.system'))->icon('heroicon-o-cog-6-tooth'),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->userMenuItems($this->localeMenuItems())
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament.partials.scan-capture'),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn () => Vite::fonts(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.partials.dashboard-card-styles'),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn () => view('filament.partials.locale-switcher'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                LibraryStats::class,
                BorrowingTrend::class,
                PendingRequests::class,
                RecentLoans::class,
                OverdueBooks::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * Language entries for the user menu.
     *
     * The labels are closures on purpose: the panel is built before the locale
     * middleware runs, so a hard-coded label would always show the previous
     * language.
     *
     * @return array<string, Action>
     */
    protected function localeMenuItems(): array
    {
        $items = [];

        foreach (array_keys(Locale::supported()) as $code) {
            $items['locale_'.$code] = Action::make('locale_'.$code)
                ->label(fn (): string => Locale::label($code))
                ->icon('heroicon-m-language')
                ->url(fn (): string => route('locale.update', $code))
                ->badge(fn (): ?string => app()->getLocale() === $code ? __('panel.active') : null);
        }

        return $items;
    }
}
