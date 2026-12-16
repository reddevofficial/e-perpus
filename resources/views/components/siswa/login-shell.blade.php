@props([
    'title',
    'formLead',
    'welcomeLead',
    'headline',
    'lead',
    'help',
    'switchHref',
    'switchLabel',
    'titles' => 0,
    'copies' => 0,
])

{{-- The sign-in page of both doors, students and staff. The form itself is the slot. --}}
<div class="flex min-h-dvh flex-col max-lg:bg-brand-900 lg:grid lg:grid-cols-2">
    {{-- Phones: laid out like an app, a welcome on the brand colour with the form as a sheet over its books --}}
    <header class="pt-[calc(1.75rem+env(safe-area-inset-top))] text-center text-white lg:hidden">
        <div class="px-5">
            <div class="flex items-center justify-center gap-2.5">
                <img src="{{ asset('images/smkn-2-logo-192.png') }}" alt="Logo {{ config('library.school') }}"
                     decoding="async" class="size-10 shrink-0 object-contain" width="40" height="40">
                <p class="text-xl font-semibold tracking-tight">{{ config('library.name') }}</p>
            </div>
            <h1 class="mt-4 text-4xl leading-tight font-semibold tracking-tight text-balance">{{ __('siswa.login.welcome') }}</h1>
            <p class="mx-auto mt-1.5 max-w-xs text-balance text-brand-100">{{ $welcomeLead }}</p>
        </div>

        <div class="mx-auto mt-4 flex h-28 max-w-lg flex-col">
            <x-siswa.hero-books class="grow" />
        </div>
    </header>

    {{-- Desktop: the brand panel takes half the screen --}}
    <aside class="flex flex-col gap-10 bg-brand-900 px-12 pt-10 text-white max-lg:hidden xl:px-16 xl:pt-12">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/smkn-2-logo-192.png') }}" alt="Logo {{ config('library.school') }}"
                 decoding="async"
                 class="size-12 shrink-0 object-contain" width="48" height="48">
            <div class="min-w-0">
                <p class="truncate font-semibold tracking-tight">{{ config('library.name') }}</p>
                <p class="truncate text-sm text-brand-100">{{ config('library.school') }}</p>
            </div>
        </div>

        <div class="my-auto max-w-xl">
            <h2 class="text-4xl leading-[1.1] font-semibold tracking-tight text-balance xl:text-5xl xl:leading-[1.08]">
                {{ $headline }}
            </h2>
            <p class="mt-4 max-w-md leading-relaxed text-brand-100">
                {{ $lead }}
            </p>

            @if ($titles > 0)
                <dl class="mt-6 flex gap-10">
                    <div class="flex flex-col-reverse">
                        <dt class="text-sm text-brand-100">{{ __('siswa.login.stat_titles') }}</dt>
                        <dd class="text-2xl font-semibold tabular-nums">{{ number_format($titles, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex flex-col-reverse">
                        <dt class="text-sm text-brand-100">{{ __('siswa.login.stat_copies') }}</dt>
                        <dd class="text-2xl font-semibold tabular-nums">{{ number_format($copies, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            @endif
        </div>

        {{-- Decorative shelf: runs past both panel edges, scaled by height and cropped at the sides --}}
        <div class="-mx-12 h-[max(42dvh,15vw,16rem)] shrink-0 xl:-mx-16">
            <picture>
                {{-- Phones never show the shelf, so they should not download it either --}}
                <source media="(width < 64rem)" srcset="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">
                <img src="{{ asset('images/login-bookshelf-1200.webp') }}"
                     srcset="{{ asset('images/login-bookshelf-1200.webp') }} 1200w, {{ asset('images/login-bookshelf-2400.webp') }} 2400w"
                     sizes="140vh"
                     width="2400" height="720" alt="" fetchpriority="high" decoding="async"
                     class="size-full object-cover object-bottom">
            </picture>
        </div>
    </aside>

    {{-- Form panel --}}
    <main class="flex flex-1 flex-col px-5 max-lg:relative max-lg:-mt-8 max-lg:rounded-t-[2rem] max-lg:bg-white sm:px-8 lg:px-12">
        <div class="mx-auto w-full max-w-sm pt-8 pb-5 lg:my-auto lg:py-12">
            <h1 class="text-3xl font-semibold tracking-tight max-lg:hidden">{{ $title }}</h1>
            <p class="mt-2 text-ink/75 max-lg:hidden">{{ $formLead }}</p>

            {{ $slot }}

            <p class="mt-6 text-sm leading-relaxed text-ink/75 max-lg:text-center max-lg:text-balance">{{ $help }}</p>
        </div>

        <footer class="mx-auto flex w-full max-w-sm flex-wrap items-center justify-between gap-x-4 border-t border-line py-3 text-sm text-ink/70 max-lg:mt-auto max-lg:justify-center max-lg:pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            <span>&copy; {{ now()->year }} {{ config('library.school') }}</span>
            <a href="{{ $switchHref }}"
               class="inline-flex min-h-11 items-center font-medium text-brand-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">{{ $switchLabel }}</a>
        </footer>
    </main>
</div>
