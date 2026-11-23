<x-filament-panels::page>
    <div class="mb-4">
        <x-filament::section>
            <x-slot name="heading">Where this data comes from</x-slot>

            <x-slot name="description">
                Students are listed directly from the ICT Project attendance database and are not copied
                into E-Perpus. Nothing on this screen can create, edit or delete a student.
            </x-slot>
        </x-filament::section>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
