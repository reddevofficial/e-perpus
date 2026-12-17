@php
    $user = auth()->user();
    $uuid = (string) $user?->student_uuid;

    try {
        $dashboard = app(\App\Services\Student\StudentDashboardService::class);
        $notificationCount = $uuid !== '' ? $dashboard->notifications($uuid)->count() : 0;
        $borrowedItems = $uuid !== '' ? $dashboard->borrowedItems($uuid) : collect();
        $loanLimit = app(\App\Services\Borrowing\BorrowingEligibilityService::class)->maxCopies();
    } catch (\Throwable) {
        $notificationCount = 0;
        $borrowedItems = collect();
        $loanLimit = 0;
    }

    // Written by the collapse button; read here so the page never flashes the wrong width.
    $sidebarCollapsed = request()->cookie('siswa_sidebar') === 'collapsed';

    $pageTitle = match (true) {
        request()->routeIs('siswa.books.show') => __('siswa.titles.detail'),
        request()->routeIs('siswa.books') => __('siswa.nav.books'),
        request()->routeIs('siswa.loans') => __('siswa.nav.loans'),
        request()->routeIs('siswa.textbooks') => __('siswa.nav.textbooks'),
        request()->routeIs('siswa.history') => __('siswa.nav.history'),
        request()->routeIs('siswa.visits') => __('siswa.nav.visits'),
        request()->routeIs('siswa.bookmarks') => __('siswa.nav.bookmarks'),
        request()->routeIs('siswa.notifications') => __('siswa.nav.notifications'),
        request()->routeIs('siswa.profile') => __('siswa.app.profile_settings'),
        default => __('siswa.nav.dashboard'),
    };

    $photoUrl = null;

    if ($user && $uuid !== '') {
        try {
            $photoUrl = app(\App\Services\Student\StudentPhotoService::class)->forUser($user);
        } catch (\Throwable) {
            $photoUrl = null;
        }
    }

    $navGroups = [
        [
            'label' => null,
            'items' => [
                ['route' => 'siswa.dashboard', 'surface' => 'bg-brand-200', 'label' => __('siswa.nav.dashboard'), 'icon' => 'M4 5.5A1.5 1.5 0 015.5 4h4A1.5 1.5 0 0111 5.5v4A1.5 1.5 0 019.5 11h-4A1.5 1.5 0 014 9.5v-4zm9 0A1.5 1.5 0 0114.5 4h4A1.5 1.5 0 0120 5.5v4A1.5 1.5 0 0118.5 11h-4A1.5 1.5 0 0113 9.5v-4zM4 14.5A1.5 1.5 0 015.5 13h4A1.5 1.5 0 0111 14.5v4A1.5 1.5 0 019.5 20h-4A1.5 1.5 0 014 18.5v-4zm9 0A1.5 1.5 0 0114.5 13h4a1.5 1.5 0 011.5 1.5v4a1.5 1.5 0 01-1.5 1.5h-4A1.5 1.5 0 0113 18.5v-4z'],
                ['route' => 'siswa.books', 'surface' => 'bg-spine-mint', 'label' => __('siswa.nav.books'), 'icon' => 'M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z'],
                ['route' => 'siswa.notifications', 'surface' => 'bg-spine-lilac', 'label' => __('siswa.nav.notifications'), 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V10a6 6 0 10-12 0v4.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0'],
            ],
        ],
        [
            'label' => __('siswa.app.my_reading'),
            'items' => [
                ['route' => 'siswa.loans', 'surface' => 'bg-spine-mustard', 'label' => __('siswa.nav.loans'), 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                ['route' => 'siswa.textbooks', 'surface' => 'bg-spine-cream', 'label' => __('siswa.nav.textbooks'), 'icon' => 'M3 20h18M5 20V7.5h4V20M9 20V4h5v16M14.5 8.6l3.4-1 3 12.1'],
                ['route' => 'siswa.history', 'surface' => 'bg-spine-sky', 'label' => __('siswa.nav.history'), 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['route' => 'siswa.visits', 'surface' => 'bg-spine-mint', 'label' => __('siswa.nav.visits'), 'icon' => 'M12 21s7-6.1 7-11.5a7 7 0 10-14 0C5 14.9 12 21 12 21zm0-9a2.5 2.5 0 100-5 2.5 2.5 0 000 5z'],
                ['route' => 'siswa.bookmarks', 'surface' => 'bg-blush', 'label' => __('siswa.nav.bookmarks'), 'icon' => 'M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z'],
            ],
        ],
    ];

    // Below lg: four pages in the bottom bar, the rest in its menu sheet. Notifications are in the top bar.
    $navItems = collect($navGroups)->flatMap(fn (array $group): array => $group['items'])->keyBy('route');
    $bottomRoutes = [
        'siswa.dashboard' => __('siswa.nav.dashboard'),
        'siswa.books' => __('siswa.nav.books_short'),
        'siswa.loans' => __('siswa.nav.loans'),
        'siswa.history' => __('siswa.nav.history_short'),
    ];
    $sheetRoutes = ['siswa.textbooks', 'siswa.visits', 'siswa.bookmarks'];

    $inMenu = request()->routeIs('siswa.profile', ...$sheetRoutes);
    $bottomIndex = collect($bottomRoutes)->keys()->search(fn (string $route): bool => request()->routeIs($route, $route.'.*'));
    // Null on a page that is neither in the bar nor in its menu: the marker then steps back.
    $currentTab = $bottomIndex !== false ? $bottomIndex : ($inMenu ? count($bottomRoutes) : null);

    // The filled twins of the outline icons, shown inside the marker.
    $solidIcons = [
        'siswa.dashboard' => $navItems['siswa.dashboard']['icon'],
        'siswa.books' => 'M10 1.75a8.25 8.25 0 105.02 14.8l4.75 4.74a1.1 1.1 0 001.56-1.56l-4.75-4.74A8.25 8.25 0 0010 1.75zM10 5a5 5 0 00-5 5 .9.9 0 001.8 0A3.2 3.2 0 0110 6.8 .9.9 0 0010 5z',
        'siswa.loans' => 'M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.995 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z',
        'siswa.history' => 'M12 2.25a9.75 9.75 0 100 19.5 9.75 9.75 0 000-19.5zM13 7a1 1 0 00-2 0v5c0 .27.1.52.3.7l3 3a1 1 0 001.4-1.4L13 11.58V7z',
    ];

    $bottomItem = 'group/tab relative flex h-17 w-full flex-col items-center rounded-2xl pt-2.5 text-xs font-medium max-[22.5rem]:text-[11px] text-ink/70 transition-colors duration-300 ease-out data-active:font-semibold data-active:text-brand-700 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700';
    $bottomIcon = 'relative block size-6 transition-[translate] duration-450 ease-[cubic-bezier(0.16,1,0.3,1)] group-data-active/tab:-translate-y-3.5 motion-reduce:transition-none';
    $bottomMarker = 'duration-450 ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none';

    $sheetRow = 'flex min-h-16 w-full items-center gap-3.5 rounded-2xl bg-white px-3.5 text-left text-base font-semibold transition-[background-color,scale] duration-150 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700';

    $topbarButton = 'grid size-11 shrink-0 place-items-center rounded-xl text-ink/70 transition-colors hover:bg-line/50 hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700';

    $sidebarRow = 'group/row relative flex min-h-13 w-full items-center gap-3.5 rounded-xl px-2 text-base font-semibold transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700 rail:justify-center rail:px-0';
    $sidebarTile = 'grid size-10 shrink-0 place-items-center rounded-lg text-ink transition-transform duration-200 ease-out motion-safe:group-hover/row:-rotate-6 motion-safe:group-hover/row:scale-105';
    $sidebarLabel = 'min-w-0 flex-1 truncate rail:sr-only';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }} · {{ config('library.name') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <div x-data="{ menu: false, drag: 0, collapsed: @js($sidebarCollapsed), toggleCollapsed() { this.collapsed = ! this.collapsed; document.cookie = 'siswa_sidebar=' + (this.collapsed ? 'collapsed' : 'open') + '; path=/; max-age=31536000; samesite=lax'; }, toasts: [], push(message) { const id = Date.now() + Math.random(); this.toasts.push({ id, message }); setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 2600); } }"
         x-on:notify.window="push($event.detail.message)"
         x-on:keydown.escape.window="menu = false"
         x-on:resize.window="if (window.innerWidth >= 1024) menu = false"
         x-bind:data-collapsed="collapsed"
         @if ($sidebarCollapsed) data-collapsed="true" @endif
         class="min-h-screen">

        {{-- Desktop only: a full panel or, collapsed, a rail of icons (the `rail:` variant in app.css).
             Below lg the bottom bar and its menu sheet take over --}}
        <aside id="siswa-sidebar"
               class="fixed inset-y-0 left-0 z-40 hidden w-80 flex-col overflow-hidden border-r border-line bg-white transition-[width] duration-200 ease-out lg:flex rail:w-22 motion-reduce:transition-none">

            {{-- Collapsed, the button drops below the logo and joins the column of icons --}}
            <div class="flex h-18 shrink-0 items-center gap-2 border-b border-line pr-3 pl-5 rail:h-auto rail:flex-col rail:gap-4 rail:px-0 rail:pt-4 rail:pb-4">
                <a href="{{ route('siswa.dashboard') }}" wire:navigate
                   class="group/logo flex min-w-0 flex-1 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 rail:flex-none">
                    <img src="{{ asset('images/smkn-2-logo-192.png') }}" alt="Logo {{ config('library.school') }}"
                         decoding="async" class="size-12 shrink-0 object-contain rail:size-10 transition-transform duration-200 ease-out motion-safe:group-hover/logo:-rotate-6" width="48" height="48">
                    <span class="min-w-0 rail:sr-only">
                        <span class="block truncate text-lg leading-tight font-semibold tracking-tight">{{ config('library.name') }}</span>
                        <span class="block truncate text-sm text-muted">{{ config('library.school') }}</span>
                    </span>
                </a>

                <button type="button" x-on:click="toggleCollapsed()" aria-controls="siswa-sidebar"
                        aria-expanded="{{ $sidebarCollapsed ? 'false' : 'true' }}" x-bind:aria-expanded="! collapsed"
                        aria-label="{{ __('siswa.app.collapse_menu') }}" title="{{ __('siswa.app.collapse_menu') }}"
                        class="group/toggle grid size-11 shrink-0 place-items-center rounded-xl bg-spine-cream text-ink transition-colors hover:bg-spine-mustard focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700">
                    {{-- A book whose spine is the sidebar: wide while open, thin once collapsed --}}
                    <span class="relative block h-5 w-6 overflow-hidden rounded-sm border-2 border-current" aria-hidden="true">
                        <span class="absolute inset-y-0 left-0 w-2.5 origin-left bg-current transition-transform duration-200 ease-out rail:scale-x-40 motion-safe:group-hover/toggle:scale-x-60 motion-reduce:transition-none"></span>
                    </span>
                </button>
            </div>

            {{-- Right padding is halved: .siswa-nav reserves a 6px scrollbar gutter --}}
            <nav class="siswa-nav flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto py-4 pr-1.5 pl-3 rail:px-3" aria-label="{{ __('siswa.app.menu_aria') }}">
                @foreach ($navGroups as $group)
                    <div @class(['rail:border-t rail:border-line rail:pt-4' => ! $loop->first])>
                        @if ($group['label'])
                            <p id="siswa-nav-group-{{ $loop->index }}" class="px-2 pb-1.5 text-sm text-muted rail:sr-only">{{ $group['label'] }}</p>
                        @endif

                        <ul role="list" class="flex flex-col gap-1" @if ($group['label']) aria-labelledby="siswa-nav-group-{{ $loop->index }}" @endif>
                            @foreach ($group['items'] as $item)
                                @php($active = request()->routeIs($item['route'], $item['route'].'.*'))
                                <li>
                                    <a href="{{ route($item['route']) }}" wire:navigate title="{{ $item['label'] }}"
                                       @class([$sidebarRow, $item['surface'] => $active, 'hover:bg-canvas' => ! $active])
                                       @if ($active) aria-current="{{ request()->routeIs($item['route']) ? 'page' : 'true' }}" @endif>
                                        <span @class([$sidebarTile, 'bg-white' => $active, $item['surface'] => ! $active])>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                            </svg>
                                        </span>
                                        <span class="{{ $sidebarLabel }}">{{ $item['label'] }}</span>

                                        @if ($item['route'] === 'siswa.notifications' && $notificationCount > 0)
                                            <span class="mr-1 grid h-6 min-w-6 shrink-0 place-items-center rounded-full bg-spine-coral px-1.5 text-sm font-semibold text-white tabular-nums rail:absolute rail:top-0 rail:right-0 rail:mr-0 rail:h-5 rail:min-w-5 rail:text-xs">{{ $notificationCount > 9 ? '9+' : $notificationCount }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            {{-- The loan limit as a shelf: one place per book, filled by what the student has at home.
                 Left out on short screens, where the menu needs the room --}}
            @if ($loanLimit > 0)
                <a href="{{ route('siswa.loans') }}" wire:navigate
                   class="group/shelf mx-3 mb-3 block shrink-0 rounded-xl bg-spine-cream px-4 pt-3 pb-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 rail:hidden [@media(max-height:50rem)]:hidden">
                    <span class="flex h-20 items-end gap-1.5 px-1" aria-hidden="true">
                        @for ($place = 0; $place < $loanLimit; $place++)
                            @php($borrowedBook = $borrowedItems->get($place)?->bookCopy?->book)
                            <span @class([
                                'flex max-w-9 min-w-2 flex-1 flex-col justify-between rounded-t-sm py-2',
                                ['h-14', 'h-16', 'h-15'][$place % 3],
                                \App\Support\Student\SpinePalette::for($borrowedBook?->getKey()).' ring-1 ring-ink/15' => $borrowedItems->has($place),
                                'border-2 border-b-0 border-dashed border-ink/35' => ! $borrowedItems->has($place),
                            ])>
                                @if ($borrowedItems->has($place))
                                    <span class="h-1 border-y border-current opacity-50"></span>
                                    <span class="h-1 border-y border-current opacity-50"></span>
                                @endif
                            </span>
                        @endfor

                        {{-- The cat from the dashboard roof --}}
                        <svg viewBox="0 0 46 44" class="ml-auto h-14 shrink-0 origin-bottom transition-transform duration-200 ease-out motion-safe:group-hover/shelf:-rotate-6" aria-hidden="true">
                            <path class="fill-ink" d="M30 44h10l5-5v-9l-4-6-2 2 3 5-1 5-6 3zM10 44h20v-9l-5-11-7-6-9 2-1 14zM5 20V3l6 6h7l6-6v16l-5 6H9z" />
                            <path class="fill-spine-mustard" d="M8.5 13h3v3.5h-3zM17 13h3v3.5h-3z" />
                        </svg>
                    </span>
                    <span class="block h-2 rounded-xs bg-shelf" aria-hidden="true"></span>
                    <span class="mt-2 block truncate text-[15px] font-semibold">{{ __('siswa.app.borrowed_of', ['count' => $borrowedItems->count(), 'limit' => $loanLimit]) }}</span>
                </a>
            @endif

            @php($onProfile = request()->routeIs('siswa.profile'))
            <div class="flex shrink-0 flex-col gap-1 border-t border-line p-3">
                <a href="{{ route('siswa.profile') }}" wire:navigate title="{{ __('siswa.app.profile_settings') }}"
                   @class([$sidebarRow, 'py-1.5', 'bg-spine-navy text-white' => $onProfile, 'hover:bg-canvas' => ! $onProfile])
                   @if ($onProfile) aria-current="page" @endif>
                    <x-siswa.avatar :name="$user?->name ?? 'Siswa'" :photo="$photoUrl"
                                    size="size-10" text="text-sm" rounded="rounded-lg" />
                    <span class="min-w-0 flex-1 rail:sr-only">
                        <span class="block truncate leading-tight">{{ $user?->name ?? 'Siswa' }}</span>
                        <span @class(['block truncate text-sm font-normal', 'text-white/85' => $onProfile, 'text-muted' => ! $onProfile])>{{ __('siswa.app.profile_settings') }}</span>
                    </span>
                </a>

                <form method="POST" action="{{ route('siswa.logout') }}">
                    @csrf
                    <button type="submit" title="{{ __('siswa.app.logout') }}" class="{{ $sidebarRow }} text-left hover:bg-rose-50 hover:text-rose-700">
                        <span class="{{ $sidebarTile }} bg-line/70">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H4m0 0l3.5-3.5M4 12l3.5 3.5M10 4h8a2 2 0 012 2v12a2 2 0 01-2 2h-8" />
                            </svg>
                        </span>
                        <span class="{{ $sidebarLabel }}">{{ __('siswa.app.logout') }}</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Content --}}
        <div class="flex min-h-screen flex-col max-lg:pb-[calc(5.75rem+env(safe-area-inset-bottom))] lg:pl-80 lg:transition-[padding] lg:duration-200 lg:ease-out rail:pl-22 motion-reduce:transition-none">
            <header class="sticky top-0 z-20 h-18 border-b border-line bg-white">
                <div class="mx-auto flex h-full max-w-[96rem] items-center gap-2 px-4 sm:px-6 lg:px-8">
                    {{-- Below lg there is no sidebar to carry the logo; the name fits where the search box is left out --}}
                    <a href="{{ route('siswa.dashboard') }}" wire:navigate aria-label="{{ config('library.name') }}"
                       class="mr-1 flex min-w-0 shrink-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 lg:hidden">
                        <img src="{{ asset('images/smkn-2-logo-192.png') }}" alt="" decoding="async" width="40" height="40" class="size-10 shrink-0 object-contain">
                        @if (request()->routeIs('siswa.books'))
                            <span class="text-lg font-semibold tracking-tight">{{ config('library.name') }}</span>
                        @endif
                    </a>

                    {{-- The catalogue page has its own live search, so a second box there would only compete with it --}}
                    @unless (request()->routeIs('siswa.books'))
                        <form method="GET" action="{{ route('siswa.books') }}" role="search" class="relative min-w-0 flex-1 sm:max-w-md">
                            <label for="header-search" class="sr-only">{{ __('siswa.app.search') }}</label>
                            <input id="header-search" name="q" type="search" enterkeyhint="search"
                                   placeholder="{{ __('siswa.app.search_placeholder') }}"
                                   class="block h-11 w-full rounded-xl border border-muted bg-white pr-3 pl-11 text-base text-ellipsis transition-colors placeholder:text-ink/65 hover:border-brand-700 focus:border-brand-700 focus:ring-3 focus:ring-brand-100 focus:outline-none sm:text-[15px]">
                            <button type="submit" aria-label="{{ __('siswa.app.search') }}"
                                    class="absolute inset-y-0 left-0 grid w-11 place-items-center rounded-xl text-ink/70 transition-colors hover:text-brand-700 focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-brand-700">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </form>
                    @endunless

                    <div class="-mr-1 ml-auto flex shrink-0 items-center sm:gap-1">
                        <a href="{{ route('siswa.notifications') }}" wire:navigate
                           @class([$topbarButton, 'relative', 'bg-spine-lilac text-ink' => request()->routeIs('siswa.notifications')])
                           @if (request()->routeIs('siswa.notifications')) aria-current="page" @endif
                           aria-label="{{ __('siswa.nav.notifications') }}{{ $notificationCount > 0 ? ' ('.$notificationCount.')' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-6" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V10a6 6 0 10-12 0v4.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
                            </svg>
                            @if ($notificationCount > 0)
                                <span class="absolute top-1 left-1/2 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-brand-700 px-1 text-[11px] leading-none font-semibold text-white tabular-nums ring-2 ring-white" aria-hidden="true">{{ $notificationCount > 9 ? '9+' : $notificationCount }}</span>
                            @endif
                        </a>

                        {{-- Photo only: the sidebar already shows the full name. Below lg the profile sits in the menu sheet --}}
                        <a href="{{ route('siswa.profile') }}" wire:navigate class="{{ $topbarButton }} max-lg:hidden"
                           aria-label="{{ __('siswa.app.open_profile') }}">
                            <x-siswa.avatar :name="$user?->name ?? 'Siswa'" :photo="$photoUrl"
                                            size="size-9" text="text-xs" rounded="rounded-full" />
                        </a>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[96rem] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                {{ $slot }}
            </main>

            <footer class="flex justify-center items-center px-4 pb-8 text-xs text-muted sm:px-6 lg:px-8">
                {{ config('library.name') }} · {{ config('library.tagline') }}
            </footer>
        </div>

        {{-- Below lg: the four main pages and a menu with the rest, within reach of the thumb.
             Everything here moves by CSS transitions, so `data-carry` can take them along to the next page --}}
        <div x-on:click="menu = false" aria-hidden="true" data-carry="menu-backdrop"
             x-bind:data-open="menu" x-bind:style="drag ? { opacity: Math.max(0, 1 - drag / 400), transition: 'none' } : {}"
             class="invisible fixed inset-0 z-30 bg-ink/50 opacity-0 transition-[opacity,visibility] duration-300 ease-out data-open:visible data-open:opacity-100 motion-reduce:transition-none lg:hidden"></div>

        {{-- Slides up from behind the bar; the Menu button, the backdrop, Escape, the cross or a pull down sends it back --}}
        <div id="siswa-menu" x-data="bottomSheet" x-trap.noscroll="menu" data-carry="menu-sheet"
             role="dialog" aria-modal="true" aria-labelledby="siswa-menu-title"
             x-bind:data-open="menu" x-bind:style="drag ? { translate: `0 ${drag}px`, transition: 'none' } : {}"
             x-on:touchstart.passive="grab($event)" x-on:touchmove="pull($event)" x-on:touchend="release($event)" x-on:touchcancel="release($event)"
             class="group/sheet invisible fixed inset-x-0 bottom-0 z-30 mx-auto max-h-[88dvh] max-w-xl translate-y-full overflow-y-auto overscroll-contain rounded-t-[1.75rem] bg-canvas px-4 pt-2.5 pb-[calc(6.75rem+env(safe-area-inset-bottom))] transition-[translate,visibility] duration-300 ease-[cubic-bezier(0.4,0,0.4,1)] data-open:visible data-open:translate-y-0 data-open:transition-[translate] data-open:duration-450 data-open:ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none lg:hidden">
            <span class="mx-auto block h-1.5 w-10 rounded-full bg-ink/20" aria-hidden="true"></span>

            <div class="flex items-center justify-between pt-2 pb-3 pl-1">
                <h2 id="siswa-menu-title" class="text-xl font-semibold tracking-tight">{{ __('siswa.nav.menu') }}</h2>
                <button type="button" x-on:click="menu = false" aria-label="{{ __('siswa.app.close_menu') }}"
                        class="grid size-11 place-items-center rounded-full bg-line/70 text-ink transition-[background-color,scale] duration-150 active:scale-95 active:bg-line focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-5" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-col gap-3">
                <a href="{{ route('siswa.profile') }}" wire:navigate style="--i: 0"
                   @class([$sheetRow, 'min-h-20 motion-safe:group-data-open/sheet:animate-sheet-item', 'ring-2 ring-brand-700' => $onProfile])
                   @if ($onProfile) aria-current="page" @endif>
                    <x-siswa.avatar :name="$user?->name ?? 'Siswa'" :photo="$photoUrl"
                                    size="size-13" text="text-base" rounded="rounded-full" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-lg leading-tight">{{ $user?->name ?? 'Siswa' }}</span>
                        <span class="block truncate text-sm font-normal text-muted">{{ __('siswa.app.profile_settings') }}</span>
                    </span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-5 shrink-0 text-muted" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <ul role="list" class="grid grid-cols-2 gap-3">
                    @foreach ($sheetRoutes as $sheetRoute)
                        @php($item = $navItems[$sheetRoute])
                        @php($active = request()->routeIs($item['route']))
                        <li style="--i: {{ $loop->iteration }}" class="last:odd:col-span-2 motion-safe:group-data-open/sheet:animate-sheet-item">
                            <a href="{{ route($item['route']) }}" wire:navigate
                               @class(['flex h-full min-h-32 flex-col justify-between gap-4 rounded-2xl p-4 text-ink transition-[scale] duration-150 active:scale-[0.97] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700', $item['surface'], 'ring-2 ring-brand-700' => $active])
                               @if ($active) aria-current="page" @endif>
                                <span class="grid size-12 place-items-center rounded-xl bg-white">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                    </svg>
                                </span>
                                <span class="text-lg leading-tight font-semibold">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('siswa.logout') }}" style="--i: {{ count($sheetRoutes) + 1 }}" class="motion-safe:group-data-open/sheet:animate-sheet-item">
                    @csrf
                    <button type="submit" class="{{ $sheetRow }} text-rose-700 active:bg-rose-50">
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-rose-50">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H4m0 0l3.5-3.5M4 12l3.5 3.5M10 4h8a2 2 0 012 2v12a2 2 0 01-2 2h-8" />
                            </svg>
                        </span>
                        {{ __('siswa.app.logout') }}
                    </button>
                </form>
            </div>
        </div>

        <nav id="siswa-bottom-nav" aria-label="{{ __('siswa.app.bottom_aria') }}"
             x-data="bottomNav(@js($currentTab))" x-on:livewire:navigate.document="navigate($event.detail)"
             class="fixed inset-x-0 bottom-0 z-40 px-3 max-[22.5rem]:px-2 pb-[env(safe-area-inset-bottom)] lg:hidden">
            {{-- The marker: a white disc in a notch that is cut out of the bar, both sliding to the chosen tab.
                 The bar itself is the wide panel below; its hole sits in the middle, so moving the panel moves the notch.
                 Without a tab the hole rises out of the bar and the disc shrinks away --}}
            <div class="pointer-events-none absolute inset-0 overflow-x-clip px-3 max-[22.5rem]:px-2 drop-shadow-[0_-1px_1px_rgb(15_42_40/0.14)]" aria-hidden="true">
                <div class="mx-auto h-full max-w-lg">
                    <div data-carry="tab-marker" style="--tab: {{ $currentTab ?? 2 }}" x-bind:style="{ '--tab': current ?? 2 }"
                         x-bind:data-idle="current === null" @if ($currentTab === null) data-idle="true" @endif
                         class="group/marker relative h-full w-1/5 translate-x-[calc(var(--tab)*100%)] transition-[translate] {{ $bottomMarker }}">
                        <div class="absolute inset-y-0 left-1/2 w-[300vw] -translate-x-1/2 overflow-hidden">
                            <div data-carry="tab-notch"
                                 class="absolute inset-x-0 -inset-y-16 bg-white mask-[radial-gradient(circle_at_50%_4.5rem,transparent_1.9rem,black_1.95rem)] transition-[translate] group-data-idle/marker:-translate-y-12 {{ $bottomMarker }}"></div>
                        </div>
                        <div data-carry="tab-disc"
                             class="absolute -top-4.5 left-1/2 size-13 -translate-x-1/2 rounded-full bg-white transition-[scale] group-data-idle/marker:scale-0 {{ $bottomMarker }}"></div>
                    </div>
                </div>
            </div>

            <ul role="list" class="relative mx-auto grid max-w-lg grid-cols-5">
                @foreach ($bottomRoutes as $bottomRoute => $bottomLabel)
                    @php($item = $navItems[$bottomRoute])
                    @php($active = $currentTab === $loop->index)
                    <li>
                        <a href="{{ route($item['route']) }}" wire:navigate class="{{ $bottomItem }}" data-carry="tab-{{ $loop->index }}"
                           x-bind:data-active="current === {{ $loop->index }}"
                           @if ($active) data-active="true" aria-current="{{ request()->routeIs($item['route']) ? 'page' : 'true' }}" @endif>
                            <span class="{{ $bottomIcon }}" data-carry="tab-{{ $loop->index }}-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" data-carry="tab-{{ $loop->index }}-outline"
                                     class="absolute inset-0 transition-opacity duration-200 group-data-active/tab:opacity-0">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                                <svg viewBox="0 0 24 24" fill="currentColor" data-carry="tab-{{ $loop->index }}-solid"
                                     class="absolute inset-0 opacity-0 transition-opacity duration-200 group-data-active/tab:opacity-100">
                                    <path fill-rule="evenodd" d="{{ $solidIcons[$bottomRoute] }}" />
                                </svg>
                            </span>
                            <span class="mt-1.5 max-w-full truncate">{{ $bottomLabel }}</span>
                        </a>
                    </li>
                @endforeach

                <li>
                    <button type="button" x-on:click="menu = ! menu" aria-controls="siswa-menu" aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="menu"
                            class="{{ $bottomItem }}" data-carry="tab-{{ count($bottomRoutes) }}"
                            x-bind:data-active="current === {{ count($bottomRoutes) }}" @if ($inMenu) data-active="true" @endif>
                        <span class="{{ $bottomIcon }}" data-carry="tab-{{ count($bottomRoutes) }}-icon" aria-hidden="true">
                            {{-- Three lines that fold into a cross --}}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M4 7h16" class="origin-center [transform-box:fill-box] transition-transform duration-200 ease-out" x-bind:class="menu && 'translate-y-[5px] rotate-45'" />
                                <path d="M4 12h16" class="transition-opacity duration-200" x-bind:class="menu && 'opacity-0'" />
                                <path d="M4 17h16" class="origin-center [transform-box:fill-box] transition-transform duration-200 ease-out" x-bind:class="menu && '-translate-y-[5px] -rotate-45'" />
                            </svg>
                        </span>
                        <span class="mt-1.5">{{ __('siswa.nav.menu') }}</span>
                    </button>
                </li>
            </ul>
        </nav>

        {{-- Toasts --}}
        <div class="pointer-events-none fixed inset-x-4 bottom-6 z-50 max-lg:bottom-[calc(6.25rem+env(safe-area-inset-bottom))] flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end">
            <template x-for="toast in toasts" :key="toast.id">
                <div x-text="toast.message" x-transition.opacity
                     class="pointer-events-auto rounded-xl bg-brand-900 px-4 py-2.5 text-sm font-medium text-white shadow-lg"></div>
            </template>
        </div>
    </div>
</body>
</html>
