<x-filament-panels::page>
    <div class="mb-4">
        <x-filament::section>
            <x-slot name="heading">Asal data ini</x-slot>

            <x-slot name="description">
                Data siswa ditampilkan langsung dari database absensi ICT Project dan tidak disalin
                ke E-Perpus. Tidak ada yang bisa membuat, mengubah, atau menghapus siswa di halaman ini.
            </x-slot>
        </x-filament::section>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
