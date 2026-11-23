@php
    use Illuminate\Support\Facades\Lang;

    $code = (string) ($status ?? 404);
    $icon = $icon ?? 'alert';

    $titleKey = 'errors.title.'.$code;
    $messageKey = 'errors.message.'.$code;

    $title = Lang::has($titleKey) ? __($titleKey) : __('errors.title.default');
    $message = Lang::has($messageKey) ? __($messageKey) : __('errors.message.default');

    $retryable = in_array((int) $code, [500, 503], true);
    $signedIn = auth()->check();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">

    <title>{{ $code }} · {{ $title }} · {{ config('library.name') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-xl flex-col justify-center gap-8 px-6 py-12">
        <header class="flex items-center gap-3">
            <span class="grid size-11 place-items-center rounded-2xl border border-line bg-white p-1.5 shadow-[0_10px_24px_-22px_rgba(15,42,40,0.65)]">
                <img src="{{ asset('images/smkn-2-logo.png') }}" alt="{{ config('library.name') }}"
                     decoding="async"
                     class="size-full object-contain">
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold tracking-tight">{{ config('library.name') }}</span>
                <span class="block truncate text-xs text-muted">SMKN 2 Banjarmasin</span>
            </span>
        </header>

        <section class="rounded-3xl border border-line bg-white p-7 shadow-[0_24px_48px_-40px_rgba(15,42,40,0.55)] sm:p-9">
            <div class="flex items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-700">
                    @switch($icon)
                        @case('lock')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <rect x="4.5" y="10.5" width="15" height="9.5" rx="2.5" />
                                <path stroke-linecap="round" d="M8 10.5V8a4 4 0 018 0v2.5" />
                            </svg>
                            @break
                        @case('shield')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <path stroke-linejoin="round" d="M12 3.5l7 2.5v5.5c0 4.2-2.9 7.6-7 9-4.1-1.4-7-4.8-7-9V6l7-2.5z" />
                                <path stroke-linecap="round" d="M9.5 12l1.8 1.8 3.4-3.6" />
                            </svg>
                            @break
                        @case('clock')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <circle cx="12" cy="12" r="8.5" />
                                <path stroke-linecap="round" d="M12 7.5V12l3 1.8" />
                            </svg>
                            @break
                        @case('search')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <circle cx="11" cy="11" r="6.5" />
                                <path stroke-linecap="round" d="M16 16l4.5 4.5" />
                            </svg>
                            @break
                        @case('server')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <rect x="4" y="4.5" width="16" height="6" rx="2" />
                                <rect x="4" y="13.5" width="16" height="6" rx="2" />
                                <path stroke-linecap="round" d="M8 7.5h.01M8 16.5h.01" />
                            </svg>
                            @break
                        @case('wrench')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 6.5a3.5 3.5 0 104.6 4.6L21 9.7 14.3 3l-1.4 1.4a3.5 3.5 0 001.6 2.1z" />
                                <path stroke-linecap="round" d="M12.5 9.5l-8 8a2.1 2.1 0 003 3l8-8" />
                            </svg>
                            @break
                        @default
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-6" aria-hidden="true">
                                <circle cx="12" cy="12" r="8.5" />
                                <path stroke-linecap="round" d="M12 7.8v5M12 16.2h.01" />
                            </svg>
                    @endswitch
                </span>

                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $code }}</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $message }}</p>
                </div>
            </div>

            <div class="mt-7 flex flex-wrap items-center gap-2.5">
                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-2 rounded-full bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-900">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 11l8-6.5 8 6.5M6.5 9.8V19h11V9.8" />
                    </svg>
                    {{ __('errors.action.home') }}
                </a>

                @if ($retryable)
                    <a href="{{ url()->current() }}"
                       class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 12a7 7 0 11-2.6-5.4M19 4.5V9h-4.5" />
                        </svg>
                        {{ __('errors.action.retry') }}
                    </a>
                @endif

                <a href="{{ $signedIn ? route('siswa.dashboard') : route('siswa.login') }}"
                   class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:border-brand-200 hover:bg-brand-50 hover:text-brand-700">
                    {{ $signedIn ? __('errors.action.dashboard') : __('errors.action.sign_in') }}
                </a>
            </div>
        </section>

        <p class="text-center text-xs text-muted">
            {{ __('errors.action.hint', ['code' => $code]) }}
        </p>
    </main>
</body>
</html>
