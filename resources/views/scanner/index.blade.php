<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020617">
    <title>Scanner · {{ $library['name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/scanner.js'])
</head>
<body class="h-full bg-slate-950 text-slate-100 antialiased selection:bg-emerald-500/30">
@php
    $paired = $device !== null;
@endphp
<div
    id="scanner-app"
    class="flex min-h-full flex-col"
    data-paired="{{ $paired ? '1' : '0' }}"
    data-scan-url="{{ route('scanner.scan') }}"
    data-reset-seconds="{{ $autoResetSeconds }}"
    data-duplicate-ms="{{ $duplicateWindowMs }}"
>
    <header class="flex items-center justify-between gap-4 border-b border-white/10 px-4 py-3 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
            <div class="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 text-slate-950 shadow-lg shadow-emerald-500/20">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25c1.6-1.2 3.6-1.75 6-1.75v12.25c-2.4 0-4.4.55-6 1.75-1.6-1.2-3.6-1.75-6-1.75V4.5c2.4 0 4.4.55 6 1.75Zm0 0V18.5"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.75 4.5h2.1M17.15 4.5h2.1"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="truncate text-lg font-semibold tracking-tight">{{ $library['name'] }}</p>
                <p class="truncate text-xs text-slate-400">{{ $library['school'] }} · Student card scanner</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if ($paired)
                <span class="hidden items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs text-slate-300 sm:inline-flex">
                    <span class="size-2 rounded-full bg-emerald-400 shadow-[0_0_8px] shadow-emerald-400"></span>
                    {{ $device->name }}
                </span>
                <button
                    type="button"
                    id="fullscreen-button"
                    class="rounded-xl border border-white/10 bg-white/5 p-2.5 text-slate-300 transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400"
                    title="Toggle fullscreen"
                    aria-label="Toggle fullscreen"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9V3.75H9M15 3.75h5.25V9M20.25 15v5.25H15M9 20.25H3.75V15"/>
                    </svg>
                </button>
                <form method="POST" action="{{ route('scanner.unpair') }}" onsubmit="return confirm('Unpair this tablet from the library?')">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-xs font-medium text-slate-300 transition hover:bg-rose-500/10 hover:text-rose-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400"
                    >
                        Unpair
                    </button>
                </form>
            @endif
        </div>
    </header>

    @if (! $paired)
        <main class="flex flex-1 items-center justify-center px-4 py-10">
            <div class="w-full max-w-lg">
                <div class="rounded-3xl border border-white/10 bg-white/[0.04] p-6 shadow-2xl shadow-black/40 sm:p-8">
                    <div class="mb-6 flex items-center gap-3">
                        <div class="grid size-12 place-items-center rounded-2xl bg-amber-400/15 text-amber-300">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2.25m0 3v.01M6.75 9.75V8.25a5.25 5.25 0 0 1 10.5 0v1.5M5.25 9.75h13.5a1.5 1.5 0 0 1 1.5 1.5v7.5a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5v-7.5a1.5 1.5 0 0 1 1.5-1.5Z"/>
                            </svg>
                        </div>
                        <div>
                            <h1 class="text-xl font-semibold">Pair this tablet</h1>
                            <p class="text-sm text-slate-400">Ask library staff for the device code and six digit PIN.</p>
                        </div>
                    </div>

                    @if ($errors->any() || session('status'))
                        <div class="mb-5 rounded-2xl border border-rose-400/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200" role="alert">
                            {{ $errors->first() ?: session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('scanner.pair') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="code" class="mb-1.5 block text-sm font-medium text-slate-300">Device code</label>
                            <input
                                id="code"
                                name="code"
                                type="text"
                                value="{{ old('code') }}"
                                required
                                autocomplete="off"
                                autocapitalize="characters"
                                spellcheck="false"
                                placeholder="TAB-XXXXXX"
                                class="w-full rounded-2xl border border-white/10 bg-slate-900/80 px-4 py-3 text-lg tracking-wider text-white placeholder:text-slate-500 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/30"
                            >
                        </div>
                        <div>
                            <label for="pin" class="mb-1.5 block text-sm font-medium text-slate-300">Pairing PIN</label>
                            <input
                                id="pin"
                                name="pin"
                                type="password"
                                inputmode="numeric"
                                pattern="[0-9]{6}"
                                maxlength="6"
                                required
                                autocomplete="one-time-code"
                                placeholder="••••••"
                                class="w-full rounded-2xl border border-white/10 bg-slate-900/80 px-4 py-3 text-center text-2xl tracking-[0.5em] text-white placeholder:text-slate-600 focus:border-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-400/30"
                            >
                        </div>
                        <button
                            type="submit"
                            class="w-full rounded-2xl bg-emerald-500 px-4 py-3.5 text-base font-semibold text-slate-950 shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300"
                        >
                            Pair scanner
                        </button>
                    </form>

                    <p class="mt-5 text-center text-xs text-slate-500">
                        Only paired devices may submit student scans. Pairing attempts are rate limited.
                    </p>
                </div>
                <p class="mt-6 text-center text-sm text-slate-500">
                    Staff sign in at <span class="font-medium text-slate-300">/admin</span>
                </p>
            </div>
        </main>
    @else
        <main class="grid flex-1 gap-4 p-3 sm:p-4 lg:grid-cols-[minmax(0,1fr)_400px] lg:gap-5 lg:p-5">
            <section class="relative min-h-[46vh] overflow-hidden rounded-3xl border border-white/10 bg-black shadow-2xl shadow-black/50 lg:min-h-0" aria-label="Camera preview">
                <div id="qr-reader" class="absolute inset-0 [&_video]:size-full [&_video]:object-cover"></div>

                <div class="pointer-events-none absolute inset-0 z-10" aria-hidden="true">
                    <div class="absolute inset-0 bg-gradient-to-b from-slate-950/50 via-transparent to-slate-950/60"></div>
                    <div class="absolute left-1/2 top-1/2 size-[min(62vw,340px)] -translate-x-1/2 -translate-y-1/2">
                        <span class="absolute left-0 top-0 size-10 rounded-tl-2xl border-l-4 border-t-4 border-emerald-400/90"></span>
                        <span class="absolute right-0 top-0 size-10 rounded-tr-2xl border-r-4 border-t-4 border-emerald-400/90"></span>
                        <span class="absolute bottom-0 left-0 size-10 rounded-bl-2xl border-b-4 border-l-4 border-emerald-400/90"></span>
                        <span class="absolute bottom-0 right-0 size-10 rounded-br-2xl border-b-4 border-r-4 border-emerald-400/90"></span>
                        <span class="scanner-sweep absolute inset-x-6 top-1/2 h-px bg-gradient-to-r from-transparent via-emerald-300 to-transparent"></span>
                    </div>
                </div>

                <div class="absolute inset-x-0 top-0 z-20 flex items-center justify-between gap-2 p-4">
                    <span id="camera-badge" class="inline-flex items-center gap-2 rounded-full bg-slate-950/70 px-3 py-1.5 text-xs font-medium text-slate-200 backdrop-blur">
                        <span class="size-2 rounded-full bg-slate-500" id="camera-dot"></span>
                        <span id="camera-state">Camera off</span>
                    </span>
                    <span class="rounded-full bg-slate-950/70 px-3 py-1.5 text-xs text-slate-300 backdrop-blur">
                        Rear camera · QR only
                    </span>
                </div>

                <div id="camera-placeholder" class="absolute inset-0 z-0 grid place-items-center p-6 text-center">
                    <div class="max-w-xs">
                        <div class="mx-auto mb-4 grid size-16 place-items-center rounded-3xl border border-white/10 bg-white/5 text-slate-400">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="size-8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.822 1.316Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z"/>
                            </svg>
                        </div>
                        <p class="text-sm font-medium text-slate-200">Camera is not running</p>
                        <p class="mt-1 text-xs text-slate-400">Tap "Start camera" below and allow camera access.</p>
                    </div>
                </div>

                <div id="scan-flash" class="pointer-events-none absolute inset-0 z-30 opacity-0 transition-opacity duration-200"></div>
            </section>

            <aside class="flex min-h-0 flex-col gap-3 sm:gap-4">
                <section id="state-card" class="rounded-3xl border border-white/10 bg-white/[0.04] p-5 transition-colors sm:p-6" aria-live="polite">
                    <div class="flex items-start gap-4">
                        <div id="state-icon" class="grid size-14 shrink-0 place-items-center rounded-2xl bg-emerald-500/15 text-emerald-300 transition-colors">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.5h4.5v4.5h-4.5zM3.75 15h4.5v4.5h-4.5zM15 4.5h5.25V9M15 15h5.25v4.5H15M12 3.75v16.5M3.75 12h16.5"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 id="state-title" class="text-xl font-semibold tracking-tight text-white sm:text-2xl">Ready to scan</h2>
                            <p id="state-message" class="mt-1 text-sm leading-relaxed text-slate-400">
                                Ask the student to hold their ID card QR code inside the frame.
                            </p>
                        </div>
                    </div>

                    <dl id="scan-result" class="mt-5 hidden space-y-3 border-t border-white/10 pt-4">
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Student</dt>
                            <dd id="result-name" class="text-lg font-semibold text-white">—</dd>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Student number</dt>
                                <dd id="result-number" class="text-sm font-medium text-slate-200">—</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Class</dt>
                                <dd id="result-class" class="text-sm font-medium text-slate-200">—</dd>
                            </div>
                        </div>
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Request number</dt>
                            <dd id="result-request" class="font-mono text-sm text-emerald-300">—</dd>
                        </div>
                    </dl>

                    <div class="mt-5 border-t border-white/10 pt-4">
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span id="reset-label">Scanner resets automatically</span>
                            <span id="reset-countdown"></span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/10">
                            <div id="reset-progress" class="h-full w-0 rounded-full bg-emerald-400 transition-[width] duration-1000 ease-linear"></div>
                        </div>
                    </div>
                </section>

                <section class="rounded-3xl border border-white/10 bg-white/[0.03] p-4">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            id="start-camera"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-emerald-500 px-3 py-3 text-sm font-semibold text-slate-950 shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5 21 7.5v9l-5.25-3M4.5 6.75h9A2.25 2.25 0 0 1 15.75 9v6a2.25 2.25 0 0 1-2.25 2.25h-9A2.25 2.25 0 0 1 2.25 15V9A2.25 2.25 0 0 1 4.5 6.75Z"/></svg>
                            Start camera
                        </button>
                        <button
                            type="button"
                            id="stop-camera"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl border border-white/10 bg-white/5 px-3 py-3 text-sm font-semibold text-slate-200 transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-300 disabled:cursor-not-allowed disabled:opacity-40"
                            disabled
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.25h13.5v13.5H5.25z"/></svg>
                            Stop
                        </button>
                    </div>

                    <button
                        type="button"
                        id="manual-toggle"
                        class="mt-2.5 w-full rounded-2xl border border-white/10 px-3 py-2.5 text-xs font-medium text-slate-400 transition hover:bg-white/5 hover:text-slate-200"
                    >
                        Enter UUID manually (staff fallback)
                    </button>

                    <form id="manual-form" class="mt-2.5 hidden gap-2">
                        <label for="manual-uuid" class="sr-only">Student UUID</label>
                        <input
                            id="manual-uuid"
                            type="text"
                            inputmode="text"
                            autocomplete="off"
                            spellcheck="false"
                            placeholder="9f1b7a10-…"
                            class="min-w-0 flex-1 rounded-2xl border border-white/10 bg-slate-900 px-3 py-2.5 font-mono text-xs text-white placeholder:text-slate-600 focus:border-emerald-400 focus:outline-none"
                        >
                        <button type="submit" class="rounded-2xl bg-white/10 px-4 py-2.5 text-xs font-semibold text-white hover:bg-white/15">
                            Submit
                        </button>
                    </form>
                </section>

                <p class="px-2 text-center text-[11px] leading-relaxed text-slate-600">
                    Scans create a pending request only. Staff choose the physical book copy and confirm the loan at the desk.
                </p>
            </aside>
        </main>
    @endif

    <noscript>
        <div class="fixed inset-x-0 bottom-0 bg-rose-600 p-4 text-center text-sm font-medium text-white">
            JavaScript and camera access are required for the QR scanner.
        </div>
    </noscript>
</div>
</body>
</html>
