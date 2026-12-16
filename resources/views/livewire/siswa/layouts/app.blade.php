@php
    $user = auth()->user();
    $uuid = (string) $user?->student_uuid;

    try {
        $dashboard = app(\App\Services\Student\StudentDashboardService::class);
        $notificationCount = $uuid !== '' ? $dashboard->notifications($uuid)->count() : 0;
    } catch (\Throwable) {
        $notificationCount = 0;
    }

    $firstName = $user?->name ? \Illuminate\Support\Str::before($user->name, ' ') : 'Siswa';

    $pageTitle = match (true) {
        request()->routeIs('siswa.books.show') => __('siswa.titles.detail'),
        request()->routeIs('siswa.books') => __('siswa.nav.books'),
        request()->routeIs('siswa.loans') => __('siswa.nav.loans'),
        request()->routeIs('siswa.history') => __('siswa.nav.history'),
        request()->routeIs('siswa.bookmarks') => __('siswa.nav.bookmarks'),
        request()->routeIs('siswa.progress') => __('siswa.nav.progress'),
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

    $nav = [
        ['route' => 'siswa.dashboard', 'label' => __('siswa.nav.dashboard'), 'icon' => 'M4 5.5A1.5 1.5 0 015.5 4h4A1.5 1.5 0 0111 5.5v4A1.5 1.5 0 019.5 11h-4A1.5 1.5 0 014 9.5v-4zm9 0A1.5 1.5 0 0114.5 4h4A1.5 1.5 0 0120 5.5v4A1.5 1.5 0 0118.5 11h-4A1.5 1.5 0 0113 9.5v-4zM4 14.5A1.5 1.5 0 015.5 13h4A1.5 1.5 0 0111 14.5v4A1.5 1.5 0 019.5 20h-4A1.5 1.5 0 014 18.5v-4zm9 0A1.5 1.5 0 0114.5 13h4a1.5 1.5 0 011.5 1.5v4a1.5 1.5 0 01-1.5 1.5h-4A1.5 1.5 0 0113 18.5v-4z'],
        ['route' => 'siswa.books', 'label' => __('siswa.nav.books'), 'icon' => 'M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z'],
        ['route' => 'siswa.loans', 'label' => __('siswa.nav.loans'), 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        ['route' => 'siswa.history', 'label' => __('siswa.nav.history'), 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['route' => 'siswa.bookmarks', 'label' => __('siswa.nav.bookmarks'), 'icon' => 'M6 4.75A1.75 1.75 0 017.75 3h8.5A1.75 1.75 0 0118 4.75V21l-6-3.6L6 21V4.75z'],
        ['route' => 'siswa.progress', 'label' => __('siswa.nav.progress'), 'icon' => 'M5 20V9m7 11V4m7 16v-7'],
        ['route' => 'siswa.notifications', 'label' => __('siswa.nav.notifications'), 'icon' => 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V10a6 6 0 10-12 0v4.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }} · {{ config('library.name') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <div x-data="{ sidebar: false, toasts: [], push(message) { const id = Date.now() + Math.random(); this.toasts.push({ id, message }); setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 2600); } }"
         x-on:notify.window="push($event.detail.message)"
         class="min-h-screen">

        {{-- Mobile overlay --}}
        <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-ink/30 backdrop-blur-sm lg:hidden" x-on:click="sidebar = false"></div>

        {{-- Sidebar --}}
        <aside x-cloak
               x-bind:class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-line/80 bg-gradient-to-b from-white via-white to-brand-50/70 transition-transform duration-200 lg:translate-x-0">

            <a href="{{ route('siswa.dashboard') }}" wire:navigate class="relative flex items-center gap-3 px-5 pt-6">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white ">
                    <img src="{{ asset('images/smkn-2-logo-192.png') }}" alt="Logo {{ config('library.school') }}"
                         decoding="async" class="size-10 object-contain" width="42" height="42">
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-[15px] font-semibold tracking-tight text-ink">{{ config('library.name') }}</span>
                    <span class="block truncate text-xs text-muted">{{ config('library.school') }}</span>
                </span>
            </a>

            <nav class="siswa-nav relative mt-7 flex-1 space-y-1.5 overflow-y-auto px-4 pb-4" aria-label="{{ __('siswa.app.menu_aria') }}">
                <p class="mb-2.5 flex items-center gap-2 px-2 text-[11px] font-semibold tracking-[0.16em] text-muted uppercase">
                    {{ __('siswa.app.menu') }}
                    <span class="h-px flex-1 bg-gradient-to-r from-line to-transparent"></span>
                </p>

                @foreach ($nav as $item)
                    @php($active = request()->routeIs($item['route']))
                    <a href="{{ route($item['route']) }}" wire:navigate
                       @class([
                           'group flex items-center gap-3 rounded-2xl px-3 py-3 text-[15px] font-medium transition duration-200',
                           'bg-gradient-to-r from-brand-700 to-brand-500 text-white shadow-[0_16px_28px_-20px_rgba(15,118,110,0.95)]' => $active,
                           'text-ink/75 hover:translate-x-0.5 hover:bg-white hover:text-brand-700 hover:shadow-[0_12px_24px_-22px_rgba(15,118,110,0.8)]' => ! $active,
                       ])
                       @if ($active) aria-current="page" @endif>
                        <span @class([
                            'grid size-9 shrink-0 place-items-center rounded-xl transition',
                            'bg-white/15 text-white' => $active,
                            'bg-brand-50 text-brand-700 group-hover:bg-brand-100' => ! $active,
                        ])>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-[19px]" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                        </span>

                        <span class="flex-1 truncate">{{ $item['label'] }}</span>

                        @if ($item['route'] === 'siswa.notifications' && $notificationCount > 0)
                            <span @class([
                                'grid min-w-5 place-items-center rounded-full px-1.5 py-0.5 text-[11px] font-semibold',
                                'bg-white/25 text-white' => $active,
                                'bg-brand-100 text-brand-700' => ! $active,
                            ])>{{ $notificationCount }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="relative space-y-1.5 border-t border-line/80 px-4 pt-4 pb-5">
                <a href="{{ route('siswa.profile') }}" wire:navigate
                   @class([
                       'group flex items-center gap-3 rounded-2xl p-2.5 ring-1 transition',
                       'bg-gradient-to-r from-brand-700 to-brand-500 text-white shadow-[0_16px_28px_-20px_rgba(15,118,110,0.95)] ring-transparent' => request()->routeIs('siswa.profile'),
                       'bg-white ring-line/80 hover:ring-brand-200 hover:shadow-[0_12px_24px_-22px_rgba(15,118,110,0.8)]' => ! request()->routeIs('siswa.profile'),
                   ])>
                    <x-siswa.avatar :name="$user?->name ?? 'Siswa'" :photo="$photoUrl"
                                    size="size-10" text="text-xs" rounded="rounded-xl"
                                    class="shrink-0" />

                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold">{{ $user?->name ?? 'Siswa' }}</span>
                        <span @class([
                            'block truncate text-xs',
                            'text-brand-50/90' => request()->routeIs('siswa.profile'),
                            'text-muted' => ! request()->routeIs('siswa.profile'),
                        ])>{{ __('siswa.app.profile_settings') }}</span>
                    </span>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" @class([
                        'size-4 shrink-0',
                        'text-white/80' => request()->routeIs('siswa.profile'),
                        'text-muted' => ! request()->routeIs('siswa.profile'),
                    ]) aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>

                <form method="POST" action="{{ route('siswa.logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-[15px] font-medium text-muted transition hover:bg-rose-50 hover:text-rose-600">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-canvas">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-[19px]" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H4m0 0l3.5-3.5M4 12l3.5 3.5M10 4h8a2 2 0 012 2v12a2 2 0 01-2 2h-8" />
                            </svg>
                        </span>
                        {{ __('siswa.app.logout') }}
                    </button>
                </form>
            </div>
        </aside>

        {{-- Content --}}
        <div class="flex min-h-screen flex-col lg:pl-72">
            <header class="sticky top-0 z-20 border-b border-line/70 bg-canvas/85 backdrop-blur">
                <div class="mx-auto flex justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
                    <button type="button" x-on:click="sidebar = true" class="grid size-10 shrink-0 place-items-center rounded-xl border border-line bg-white text-muted lg:hidden">
                        <span class="sr-only">{{ __('siswa.app.open_menu') }}</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>

                    <form method="GET" action="{{ route('siswa.books') }}" class="flex-1 sm:max-w-sm">
                        <label for="header-search" class="sr-only">{{ __('siswa.app.search') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 my-auto grid place-items-center text-muted">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="size-4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input id="header-search" name="q" type="search" value="{{ request('q') }}"
                                   placeholder="{{ __('siswa.app.search_placeholder') }}"
                                   class="w-full rounded-full border border-line bg-white py-2.5 pr-4 pl-9 text-sm shadow-sm placeholder:text-muted/80 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none">
                        </div>
                    </form>
                    <section class="ml-3 flex items-center gap-2">
                        <!-- button notifications -->
                        <a href="{{ route('siswa.notifications') }}" wire:navigate class="relative grid size-10 shrink-0 place-items-center rounded-full border border-line bg-white text-muted transition hover:text-brand-700" aria-label="{{ __('siswa.nav.notifications') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V10a6 6 0 10-12 0v4.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
                            </svg>
                            @if ($notificationCount > 0)
                                <span class="absolute top-1.5 right-1.5 grid size-4 place-items-center rounded-full bg-brand-700 text-[9px] font-bold text-white">{{ $notificationCount > 9 ? '9+' : $notificationCount }}</span>
                            @endif
                        </a>
                        <!-- button profile -->
                        <a href="{{ route('siswa.profile') }}" wire:navigate class="flex shrink-0 items-center gap-2 rounded-full border border-line bg-white py-1 pr-3 pl-1 transition hover:border-brand-200"
                           aria-label="{{ __('siswa.app.open_profile') }}">
                            <x-siswa.avatar :name="$user?->name ?? 'Siswa'" :photo="$photoUrl"
                                            size="size-8" text="text-[11px]" rounded="rounded-full"
                                            class="border-brand-200/60" />
                            <span class="hidden max-w-[9rem] truncate text-sm font-medium sm:block">{{ $firstName }}</span>
                        </a>
                    </section>
                </div>
            </header>

            <main class="mx-auto w-full flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                {{ $slot }}
            </main>

            <footer class="flex justify-center items-center px-4 pb-8 text-xs text-muted sm:px-6 lg:px-8">
                {{ config('library.name') }} · {{ config('library.tagline') }}
            </footer>
        </div>

        {{-- Toasts --}}
        <div class="pointer-events-none fixed inset-x-4 bottom-6 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end">
            <template x-for="toast in toasts" :key="toast.id">
                <div x-text="toast.message" x-transition.opacity
                     class="pointer-events-auto rounded-xl bg-brand-900 px-4 py-2.5 text-sm font-medium text-white shadow-lg"></div>
            </template>
        </div>
    </div>
</body>
</html>
