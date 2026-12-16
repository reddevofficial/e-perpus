<div>
    <x-siswa.page-header surface="bg-spine-cream" :title="__('siswa.profile.title')" :subtitle="__('siswa.profile.subtitle')">
        {{ __('siswa.profile.last_login') }}
        {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, H:i') : '—' }}
    </x-siswa.page-header>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-x-12 gap-y-6 rounded-2xl bg-spine-navy p-5 text-white sm:p-8">
        <div class="flex min-w-0 items-center gap-5">
            <x-siswa.avatar :name="$student?->name ?? $user->name" :photo="$photoUrl"
                            size="size-24 sm:size-28" text="text-3xl" rounded="rounded-2xl" />
            <div class="min-w-0">
                <h2 class="text-2xl leading-tight font-semibold tracking-tight break-words sm:text-3xl">{{ $student?->name ?? $user->name }}</h2>
                <p class="mt-1 text-lg text-white/85">{{ $student?->className ?? __('siswa.profile.class_unknown') }}</p>
            </div>
        </div>

        <x-siswa.stats inverse :items="[
            ['label' => __('siswa.profile.stat_on_loan'), 'value' => $loansActive],
            ['label' => __('siswa.profile.stat_total'), 'value' => $loansTotal],
            ['label' => __('siswa.profile.stat_overdue'), 'value' => $loansOverdue, 'alert' => $loansOverdue > 0],
        ]" />
    </div>

    @if (! $student)
        <p role="status" class="mt-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-[15px] text-amber-900">
            {{ __('siswa.profile.attendance_unavailable') }}
        </p>
    @endif

    <div class="mt-10 grid items-start gap-x-12 gap-y-10 xl:grid-cols-[minmax(0,1fr)_22rem]">
        @foreach ([
            ['title' => __('siswa.profile.student_data'), 'note' => null, 'rows' => [
                __('siswa.profile.full_name') => $student?->name ?? $user->name,
                __('siswa.profile.nisn') => $student?->studentNumber,
                __('siswa.profile.class') => $student?->className,
                __('siswa.profile.birth_date') => $student?->birthDate ? \Illuminate\Support\Carbon::parse($student->birthDate)->translatedFormat('d F Y') : null,
                __('siswa.profile.membership') => $student && ! $student->isActive ? __('siswa.profile.inactive') : __('siswa.profile.active'),
            ]],
            ['title' => __('siswa.profile.account'), 'note' => __('siswa.profile.password_help'), 'rows' => [
                __('siswa.profile.nipd_username') => $user->nipd ?: $student?->nipd,
                __('siswa.profile.password') => __('siswa.profile.password_value'),
            ]],
        ] as $section)
            <section>
                <h2 class="text-xl font-semibold tracking-tight">{{ $section['title'] }}</h2>

                <dl class="mt-3 divide-y divide-line border-y border-line">
                    @foreach ($section['rows'] as $label => $value)
                        <div class="grid grid-cols-[9rem_minmax(0,1fr)] gap-4 py-2.5">
                            <dt class="text-muted">{{ $label }}</dt>
                            <dd class="font-medium break-words tabular-nums">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($section['note'])
                    <p class="mt-3 text-sm text-muted">{{ $section['note'] }}</p>
                @endif
            </section>
        @endforeach
    </div>
</div>
