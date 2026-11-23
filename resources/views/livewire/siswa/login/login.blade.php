<div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
    {{-- Brand panel (desktop) --}}
    <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-900 via-brand-700 to-brand-500 px-10 py-12 lg:flex lg:flex-col xl:px-14">
        <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-28 -left-16 size-72 rounded-full bg-brand-200/20 blur-3xl"></div>

        <div class="relative flex items-center gap-3">
            <img src="{{ asset('images/smkn-2-logo-192.png') }}" alt="Logo {{ config('library.school') }}"
                 decoding="async"
                 class="size-12 shrink-0 object-contain drop-shadow" width="48" height="48">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold tracking-tight text-white">{{ config('library.name') }}</p>
                <p class="truncate text-xs text-white/70">{{ config('library.school') }}</p>
            </div>
        </div>

        <div class="relative mt-auto max-w-md">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold tracking-wide text-white/90 uppercase ring-1 ring-white/20">
                {{ __('siswa.app.area') }}
            </span>

            <h2 class="mt-4 text-3xl leading-tight font-semibold tracking-tight text-white xl:text-4xl">
                {{ __('siswa.login.headline') }}
            </h2>
            <p class="mt-3 text-sm leading-relaxed text-white/75">
                {{ __('siswa.login.lead') }}
            </p>

            <ul class="mt-7 space-y-3.5 text-sm text-white/85">
                @foreach ([
                    [__('siswa.login.benefit_1_title'), __('siswa.login.benefit_1_text')],
                    [__('siswa.login.benefit_2_title'), __('siswa.login.benefit_2_text')],
                    [__('siswa.login.benefit_3_title'), __('siswa.login.benefit_3_text')],
                    [__('siswa.login.benefit_4_title'), __('siswa.login.benefit_4_text')],
                ] as [$title, $description])
                    <li class="flex gap-3">
                        <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-white/15 ring-1 ring-white/25">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="size-3.5 text-white" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span>
                            <span class="block font-medium text-white">{{ $title }}</span>
                            <span class="block text-white/65">{{ $description }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="relative mt-auto pt-10">
            @if ($titles > 0)
                <dl class="flex gap-8 border-t border-white/15 pt-6">
                    <div>
                        <dt class="text-[11px] tracking-wide text-white/60 uppercase">{{ __('siswa.login.stat_titles') }}</dt>
                        <dd class="mt-0.5 text-2xl font-semibold text-white">{{ number_format($titles, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] tracking-wide text-white/60 uppercase">{{ __('siswa.login.stat_copies') }}</dt>
                        <dd class="mt-0.5 text-2xl font-semibold text-white">{{ number_format($copies, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            @endif

            <p class="mt-5 text-[11px] text-white/50">
                &copy; {{ now()->year }} {{ config('library.school') }} · {{ config('library.tagline') }}
            </p>
        </div>
    </aside>

    {{-- Form panel --}}
    <main class="flex flex-col justify-center px-4 py-10 sm:px-8 lg:px-12">
        <div class="mx-auto w-full max-w-sm">
            {{-- Compact brand header (mobile) --}}
            <div class="mb-7 flex items-center gap-3 lg:hidden">
                <img src="{{ asset('images/smkn-2-logo-192.png') }}" alt="Logo {{ config('library.school') }}"
                     decoding="async"
                     class="size-11 shrink-0 object-contain" width="44" height="44">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold tracking-tight">{{ config('library.name') }}</p>
                    <p class="truncate text-xs text-muted">{{ config('library.school') }}</p>
                </div>
            </div>

            <h1 class="text-2xl font-semibold tracking-tight">{{ __('siswa.login.title') }}</h1>
            <p class="mt-1.5 text-sm text-muted">
                {{ __('siswa.login.form_lead') }}
            </p>

            <form wire:submit="login" class="mt-6 rounded-2xl border border-line bg-white p-5 shadow-[0_18px_40px_-30px_rgba(19,78,74,0.55)] sm:p-6">
                @if ($errors->any())
                    <div role="alert" class="mb-4 flex gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-800">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="mt-0.5 size-4 shrink-0" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M10.3 3.9L2.8 17a2 2 0 001.7 3h15a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                        </svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <label for="nipd" class="block text-sm font-medium text-ink">{{ __('siswa.login.nipd') }}</label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-3 my-auto grid place-items-center text-muted">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 9.5a3 3 0 11-6 0 3 3 0 016 0zM5 20a7 7 0 0114 0M3.5 5.5h17A1.5 1.5 0 0122 7v9.5a1.5 1.5 0 01-1.5 1.5h-17A1.5 1.5 0 012 16.5V7a1.5 1.5 0 011.5-1.5z" />
                        </svg>
                    </span>
                    <input id="nipd" type="text" inputmode="numeric" wire:model="nipd" required autofocus autocomplete="username"
                           placeholder="{{ __('siswa.login.nipd_placeholder') }}"
                           @class([
                               'block w-full rounded-xl border py-2.5 pr-3 pl-9 text-sm transition focus:outline-none focus:ring-2',
                               'border-rose-300 focus:border-rose-500 focus:ring-rose-100' => $errors->has('nipd'),
                               'border-line focus:border-brand-500 focus:ring-brand-100' => ! $errors->has('nipd'),
                           ])>
                </div>
                <p class="mt-1 text-[11px] text-muted">{{ __('siswa.login.nipd_hint') }}</p>

                <div class="mt-4 flex items-baseline justify-between gap-2">
                    <label for="password" class="block text-sm font-medium text-ink">{{ __('siswa.login.password') }}</label>
                    <span class="text-[11px] text-muted">{{ __('siswa.login.password_hint') }} <span class="font-mono">ddmmyyyy</span></span>
                </div>
                <div x-data="{ show: false }" class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-3 my-auto grid place-items-center text-muted">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V8a4.5 4.5 0 10-9 0v2.5M6 10.5h12a1.5 1.5 0 011.5 1.5v7A1.5 1.5 0 0118 20.5H6A1.5 1.5 0 014.5 19v-7A1.5 1.5 0 016 10.5z" />
                        </svg>
                    </span>
                    <input id="password" x-bind:type="show ? 'text' : 'password'" wire:model="password" required autocomplete="current-password"
                           placeholder="17012009"
                           @class([
                               'block w-full rounded-xl border py-2.5 pr-16 pl-9 text-sm transition focus:outline-none focus:ring-2',
                               'border-rose-300 focus:border-rose-500 focus:ring-rose-100' => $errors->has('password'),
                               'border-line focus:border-brand-500 focus:ring-brand-100' => ! $errors->has('password'),
                           ])>
                    <button type="button" x-on:click="show = ! show"
                            class="absolute inset-y-0 right-1.5 my-auto grid size-8 place-items-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink"
                            x-bind:aria-label="show ? '{{ __('siswa.login.hide_password') }}' : '{{ __('siswa.login.show_password') }}'">
                        <svg x-show="! show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
                            <circle cx="12" cy="12" r="2.75" />
                        </svg>
                        <svg x-show="show" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 6.1A9.7 9.7 0 0112 6c6 0 9.5 6 9.5 6a16 16 0 01-3.3 3.9M6.4 8.1A16 16 0 002.5 12S6 18 12 18c1.3 0 2.5-.3 3.6-.7" />
                        </svg>
                    </button>
                </div>

                <label class="mt-4 flex select-none items-center gap-2 text-sm text-muted">
                    <input type="checkbox" wire:model="remember" class="size-4 rounded border-line text-brand-700 focus:ring-brand-100">
                    {{ __('siswa.login.remember') }}
                </label>

                <button type="submit"
                        class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-900 focus:outline-none focus:ring-2 focus:ring-brand-200 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="login">
                    <svg wire:loading wire:target="login" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                    </svg>
                    <span wire:loading.remove wire:target="login">{{ __('siswa.login.submit') }}</span>
                    <span wire:loading wire:target="login">{{ __('siswa.login.checking') }}</span>
                </button>
            </form>

            <p class="mt-5 text-center text-xs leading-relaxed text-muted">
                {{ __('siswa.login.forgot') }}
                <span class="mt-1 block">
                    {{ __('siswa.login.staff_note') }}
                    <a href="{{ route('filament.admin.auth.login') }}" class="font-medium text-brand-700 underline-offset-2 hover:underline">{{ __('siswa.login.staff_link') }}</a>.
                </span>
            </p>

            <p class="mt-6 text-center text-[11px] text-muted/80 lg:hidden">
                &copy; {{ now()->year }} {{ config('library.school') }}
            </p>
        </div>
    </main>
</div>
