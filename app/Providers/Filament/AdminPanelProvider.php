<?php

namespace App\Providers\Filament;

use App\Filament\Actions\Trash;
use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\BorrowingTrend;
use App\Filament\Widgets\LibraryStats;
use App\Filament\Widgets\OverdueBooks;
use App\Filament\Widgets\PendingRequests;
use App\Filament\Widgets\RecentLoans;
use Filament\Actions\CreateAction;
use Filament\Enums\ThemeMode;
use Filament\Enums\UserMenuPosition;
use Filament\Forms\Components\TextInput;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\View\PanelsIconAlias;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('petugas')
            ->login(Login::class)
            ->brandName('E-Perpus')
            ->brandLogo(fn () => view('filament.partials.brand'))
            ->brandLogoHeight('3rem')
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            // The student area is light only, so the panel starts light as well; dark stays a choice.
            ->defaultThemeMode(ThemeMode::Light)
            ->favicon(asset('images/favicon.png'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Instrument Sans')
            ->colors([
                'primary' => Color::Teal,
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'info' => Color::Sky,
                // Ink, muted and line of the student area (resources/css/tokens.css).
                'gray' => [
                    50 => '#f7fafa',
                    100 => '#ecf4f2',
                    200 => '#ddedea',
                    300 => '#bdd3ce',
                    400 => '#7c9a94',
                    500 => '#557570',
                    600 => '#46625d',
                    700 => '#2c4643',
                    800 => '#1a2624',
                    900 => '#101817',
                    950 => '#0f2a28',
                ],
            ])
            ->icons([
                PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => $this->sidebarToggleIcon(open: true),
                PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => $this->sidebarToggleIcon(open: false),
            ])
            ->navigationGroups([
                NavigationGroup::make(__('panel.groups.master_data')),
                NavigationGroup::make(__('panel.groups.circulation')),
                NavigationGroup::make(__('panel.groups.reports')),
                NavigationGroup::make(__('panel.groups.system')),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('20rem')
            ->collapsedSidebarWidth('5.5rem')
            ->maxContentWidth(Width::ScreenTwoExtraLarge)
            ->userMenu(position: UserMenuPosition::Sidebar)
            // Saving a record leads back to its table.
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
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

    public function boot(): void
    {
        // Every "Tambah …" button looks the same and sits in its table's toolbar.
        CreateAction::configureUsing(fn (CreateAction $action): CreateAction => $action
            ->icon(Heroicon::Plus)
            ->extraAttributes(['class' => 'ep-create']));

        Trash::configure();

        // The trash keeps names and numbers taken, which the form alone cannot show.
        TextInput::configureUsing(fn (TextInput $input): TextInput => $input
            ->validationMessages(['unique' => __('panel.trash.unique')]));

        // An empty list and a search without a match need different advice.
        Table::configureUsing(fn (Table $table): Table => $table
            ->emptyStateHeading(fn (Table $table): string => __(match (true) {
                $table->hasSearch() => 'panel.empty.no_match_heading',
                Trash::isOpen($table->getLivewire()) => 'panel.empty.trash_heading',
                $table->getFilterIndicators() !== [] => 'panel.empty.filtered_heading',
                default => 'panel.empty.heading',
            }, ['label' => Str::lower($table->getPluralModelLabel())]))
            ->emptyStateDescription(fn (Table $table): string => __(match (true) {
                $table->hasSearch() => 'panel.empty.no_match_description',
                Trash::isOpen($table->getLivewire()) => 'panel.empty.trash_description',
                $table->getFilterIndicators() !== [] => 'panel.empty.no_match_description',
                default => 'panel.empty.description',
            })));
    }

    /** A book whose spine is the sidebar, as in the student area: wide while open, thin once collapsed. */
    private function sidebarToggleIcon(bool $open): HtmlString
    {
        $spine = $open ? 9 : 4;

        return new HtmlString(
            '<svg viewBox="0 0 24 20" aria-hidden="true"><rect x="1" y="1" width="22" height="18" rx="3" fill="none" stroke="currentColor" stroke-width="2"/>'
            ."<path d=\"M2 2h{$spine}v16H2z\" fill=\"currentColor\"/></svg>",
        );
    }
}
