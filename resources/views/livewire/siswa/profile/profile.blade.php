<div>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('siswa.profile.title') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('siswa.profile.subtitle') }}</p>
        </div>
        <p class="text-xs text-muted">
            {{ __('siswa.profile.last_login') }}
            <span class="font-medium text-ink">
                {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, H:i') : '—' }}
            </span>
        </p>
    </div>

    {{-- Identity hero --}}
    <section class="mt-6 overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
        <div class="flex flex-col gap-4 bg-gradient-to-br from-brand-50 via-white to-white px-5 py-6 sm:flex-row sm:items-center">
            <x-siswa.avatar :name="$student?->name ?? $user->name" :photo="$photoUrl"
                            size="size-20 sm:size-24" text="text-2xl" rounded="rounded-3xl"
                            class="shadow-sm" />

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-brand-100 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-brand-700">
                        <span class="size-1.5 rounded-full bg-brand-500"></span>
                        {{ $student && ! $student->isActive ? __('siswa.profile.inactive') : __('siswa.profile.role_student') }}
                    </span>
                    <span class="inline-flex items-center rounded-full border border-line px-2.5 py-1 text-[11px] font-medium text-muted">
                        {{ $student?->className ?? __('siswa.profile.class_unknown') }}
                    </span>
                </div>

                <h2 class="mt-2 truncate text-xl font-semibold tracking-tight">{{ $student?->name ?? $user->name }}</h2>

                <p x-data="{ copied: false }" class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted">
                    <span>NIPD <span class="font-mono font-medium text-ink">{{ $user->nipd ?: '—' }}</span></span>
                    @if ($user->nipd)
                        <button type="button"
                                x-on:click="navigator.clipboard.writeText(@js($user->nipd)); copied = true; setTimeout(() => copied = false, 1500)"
                                class="rounded-full border border-line px-2 py-0.5 text-[11px] font-medium text-brand-700 transition hover:border-brand-500 hover:bg-brand-50"
                                x-text="copied ? '{{ __('siswa.common.copied') }}' : '{{ __('siswa.common.copy') }}'">{{ __('siswa.common.copy') }}</button>
                    @endif
                </p>
            </div>
        </div>

        <dl class="grid grid-cols-2 divide-line border-t border-line sm:grid-cols-3 sm:divide-x">
            <div class="px-5 py-4">
                <dt class="text-[11px] font-medium tracking-wide text-muted uppercase">{{ __('siswa.profile.stat_on_loan') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $loansActive }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-[11px] font-medium tracking-wide text-muted uppercase">{{ __('siswa.profile.stat_total') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $loansTotal }}</dd>
            </div>
            <div class="col-span-2 px-5 py-4 sm:col-span-1">
                <dt class="text-[11px] font-medium tracking-wide text-muted uppercase">{{ __('siswa.profile.stat_overdue') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums {{ $loansOverdue > 0 ? 'text-rose-600' : '' }}">
                    {{ $loansOverdue }}
                </dd>
            </div>
        </dl>
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold tracking-wide text-muted uppercase">{{ __('siswa.profile.student_data') }}</h2>

            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                <div class="min-w-0">
                    <dt class="text-xs text-muted">{{ __('siswa.profile.full_name') }}</dt>
                    <dd class="mt-0.5 truncate text-sm font-medium">{{ $student?->name ?? $user->name }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-muted">{{ __('siswa.profile.nisn') }}</dt>
                    <dd class="mt-0.5 font-mono text-sm font-medium">{{ $student?->studentNumber ?? '—' }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-muted">{{ __('siswa.profile.nipd_username') }}</dt>
                    <dd class="mt-0.5 font-mono text-sm font-medium">{{ $user->nipd ?: ($student?->nipd ?? '—') }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-muted">{{ __('siswa.profile.class') }}</dt>
                    <dd class="mt-0.5 text-sm font-medium">{{ $student?->className ?? '—' }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-muted">{{ __('siswa.profile.birth_date') }}</dt>
                    <dd class="mt-0.5 text-sm font-medium">
                        {{ $student?->birthDate ? \Illuminate\Support\Carbon::parse($student->birthDate)->translatedFormat('d F Y') : '—' }}
                    </dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-muted">{{ __('siswa.profile.membership') }}</dt>
                    <dd class="mt-0.5 text-sm font-medium">
                        {{ $student && ! $student->isActive ? __('siswa.profile.inactive') : __('siswa.profile.active') }}
                    </dd>
                </div>
            </dl>

            @if (! $student)
                <p class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700">
                    {{ __('siswa.profile.attendance_unavailable') }}
                </p>
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold tracking-wide text-muted uppercase">{{ __('siswa.profile.account') }}</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">{{ __('siswa.profile.username') }}</dt>
                    <dd class="font-mono font-medium">{{ $user->nipd ?: '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-muted">{{ __('siswa.profile.password') }}</dt>
                    <dd class="font-medium">{{ __('siswa.profile.password_value') }}</dd>
                </div>
            </dl>

            <p class="mt-4 rounded-xl bg-brand-50 px-3 py-2 text-xs text-brand-900">
                {{ __('siswa.profile.password_help') }}
            </p>

            {{-- Interface language --}}
            <div class="mt-5 border-t border-line pt-4">
                <p class="text-sm font-semibold">{{ __('panel.language') }}</p>
                <p class="mt-1 text-xs text-muted">{{ __('panel.language_hint') }}</p>

                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach (\App\Support\Locale::supported() as $code => $label)
                        @php($active = app()->getLocale() === $code)
                        <a href="{{ route('locale.update', $code) }}"
                           @if ($active) aria-current="true" @endif
                           class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition
                                  {{ $active
                                        ? 'border-brand-700 bg-brand-700 text-white'
                                        : 'border-line bg-white text-brand-700 hover:border-brand-500' }}">
                            @if ($active)
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="size-3.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            @endif
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</div>
