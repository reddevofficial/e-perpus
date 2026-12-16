<x-siswa.login-shell
    :title="__('siswa.login.title')"
    :form-lead="__('siswa.login.form_lead')"
    :welcome-lead="__('siswa.login.welcome_lead')"
    :headline="__('siswa.login.headline')"
    :lead="__('siswa.login.lead')"
    :help="__('siswa.login.forgot')"
    :switch-href="route('filament.admin.auth.login')"
    :switch-label="__('siswa.login.staff_link')"
    :titles="$titles"
    :copies="$copies">
    <form wire:submit="login" class="flex flex-col gap-5 lg:mt-7">
        <div>
            <label for="nipd" class="block text-sm font-medium">{{ __('siswa.login.nipd') }}</label>
            {{-- Focus on desktop only: on a phone it would open the keyboard over the form --}}
            <div x-data class="relative mt-2">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="pointer-events-none absolute inset-y-0 left-4 my-auto size-5 text-muted lg:hidden" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 5.5h17v13h-17zM8.5 12a2 2 0 100-4 2 2 0 000 4zM5.5 16c.4-1.5 1.6-2.2 3-2.2s2.6.7 3 2.2M14.5 9.5h3.5M14.5 13h3.5" />
                </svg>
                <input id="nipd" type="text" inputmode="numeric" wire:model="nipd" required autocomplete="username"
                       x-init="matchMedia('(width >= 64rem)').matches && $el.focus()"
                       aria-describedby="nipd-note"
                       @if ($errors->has('nipd')) aria-invalid="true" @endif
                       @class([
                           'block h-14 w-full rounded-xl border bg-white pr-4 pl-12 text-base lg:h-12 lg:pl-4 transition-colors focus:outline-none focus:ring-3',
                           'border-rose-600 focus:ring-rose-100' => $errors->has('nipd'),
                           'border-muted hover:border-brand-700 focus:border-brand-700 focus:ring-brand-100' => ! $errors->has('nipd'),
                       ])>
            </div>
            @error('nipd')
                <p id="nipd-note" role="alert" class="mt-2 text-sm text-rose-700">{{ $message }}</p>
            @else
                <p id="nipd-note" class="mt-2 text-sm text-ink/70">{{ __('siswa.login.nipd_hint') }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium">{{ __('siswa.login.password') }}</label>
            <div x-data="{ show: false }" class="relative mt-2">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="pointer-events-none absolute inset-y-0 left-4 my-auto size-5 text-muted lg:hidden" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 10.5V7.5a5 5 0 0110 0v3M5 10.5h14v10H5zM12 14.5v2" />
                </svg>
                <input id="password" type="password" x-bind:type="show ? 'text' : 'password'" wire:model="password" required autocomplete="current-password"
                       aria-describedby="password-note"
                       @if ($errors->has('password')) aria-invalid="true" @endif
                       @class([
                           'block h-14 w-full rounded-xl border bg-white pr-13 pl-12 text-base lg:h-12 lg:pl-4 transition-colors focus:outline-none focus:ring-3',
                           'border-rose-600 focus:ring-rose-100' => $errors->has('password'),
                           'border-muted hover:border-brand-700 focus:border-brand-700 focus:ring-brand-100' => ! $errors->has('password'),
                       ])>
                <button type="button" x-on:click="show = ! show"
                        class="absolute inset-y-0 right-0.5 my-auto grid size-11 place-items-center rounded-lg text-ink/70 transition-colors hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-brand-700"
                        aria-label="{{ __('siswa.login.show_password') }}"
                        x-bind:aria-label="show ? '{{ __('siswa.login.hide_password') }}' : '{{ __('siswa.login.show_password') }}'">
                    <svg x-show="! show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" />
                        <circle cx="12" cy="12" r="2.75" />
                    </svg>
                    <svg x-show="show" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 6.1A9.7 9.7 0 0112 6c6 0 9.5 6 9.5 6a16 16 0 01-3.3 3.9M6.4 8.1A16 16 0 002.5 12S6 18 12 18c1.3 0 2.5-.3 3.6-.7" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p id="password-note" role="alert" class="mt-2 text-sm text-rose-700">{{ $message }}</p>
            @else
                <p id="password-note" class="mt-2 text-sm text-ink/70">{{ __('siswa.login.password_hint') }}</p>
            @enderror
        </div>

        <label class="-my-2 flex min-h-11 items-center gap-2.5 self-start text-sm select-none">
            <input type="checkbox" wire:model="remember" class="size-4.5 accent-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
            {{ __('siswa.login.remember') }}
        </label>

        <button type="submit"
                class="flex h-14 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 text-lg font-semibold lg:h-12 lg:text-base text-white transition hover:bg-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:transition-none"
                wire:loading.attr="disabled" wire:target="login">
            <svg wire:loading wire:target="login" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
            </svg>
            <span wire:loading.remove wire:target="login">{{ __('siswa.login.submit') }}</span>
            <span wire:loading wire:target="login">{{ __('siswa.login.checking') }}</span>
        </button>
    </form>
</x-siswa.login-shell>
