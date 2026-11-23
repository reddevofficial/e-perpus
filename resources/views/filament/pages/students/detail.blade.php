<div class="space-y-4">
    <x-filament::section>
        <x-slot name="heading">Identity (attendance database)</x-slot>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Name</dt>
                <dd class="text-sm font-medium">{{ $student->name }}</dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Student number</dt>
                <dd class="text-sm font-medium">{{ $student->student_number ?: '—' }}</dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Class</dt>
                <dd class="text-sm font-medium">{{ $student->class ?: '—' }}</dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Date of birth</dt>
                <dd class="text-sm font-medium">
                    {{ $student->birth_date ? \Illuminate\Support\Carbon::parse($student->birth_date)->format('d M Y') : '—' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Attendance status</dt>
                <dd>
                    <x-filament::badge :color="$isActive ? 'success' : 'gray'">
                        {{ $isActive ? 'Active' : 'Inactive' }}
                    </x-filament::badge>
                </dd>
            </div>

            <div class="sm:col-span-2">
                <dt class="text-sm text-gray-500 dark:text-gray-400">Card UUID</dt>
                <dd class="text-sm font-mono break-all">{{ $student->uuid }}</dd>
            </div>
        </dl>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Borrowing in E-Perpus</x-slot>

        <dl class="grid gap-4 sm:grid-cols-4">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Loans</dt>
                <dd class="text-lg font-semibold">{{ $detail['total'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">On loan</dt>
                <dd class="text-lg font-semibold">{{ $detail['active'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Overdue</dt>
                <dd class="text-lg font-semibold">{{ $detail['overdue'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">Pending requests</dt>
                <dd class="text-lg font-semibold">{{ $detail['pending_requests'] }}</dd>
            </div>
        </dl>

        <div class="mt-4">
            <h4 class="text-sm font-medium">Recent loans</h4>

            @if ($detail['recent']->isEmpty())
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">No loans recorded for this student yet.</p>
            @else
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 dark:text-gray-400">
                                <th class="py-2 pr-4 font-medium">Loan</th>
                                <th class="py-2 pr-4 font-medium">Borrowed</th>
                                <th class="py-2 pr-4 font-medium">Due</th>
                                <th class="py-2 pr-4 font-medium">Returned</th>
                                <th class="py-2 pr-4 font-medium">Copies</th>
                                <th class="py-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($detail['recent'] as $loan)
                                <tr>
                                    <td class="py-2 pr-4 font-mono">{{ $loan->loan_number }}</td>
                                    <td class="py-2 pr-4">{{ $loan->borrowed_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $loan->due_date?->format('Y-m-d') ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $loan->returned_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $loan->items_count }}</td>
                                    <td class="py-2">
                                        <x-filament::badge :color="$loan->status->value === 'active' ? 'warning' : 'gray'">
                                            {{ ucfirst($loan->status->value) }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </x-filament::section>
</div>
