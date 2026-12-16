<?php

namespace App\Filament\Resources\Loans\Pages;

use App\Enums\LoanKind;
use App\Filament\Resources\Loans\LoanResource;
use App\Models\LoanItem;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
use Throwable;

/**
 * Loan list.
 *
 * It also listens for `scan-book`: the desk scanner reads the nomor induk buku
 * printed on a copy and the page opens the *Record return* dialog
 * for the loan that still holds it — no searching through the table by hand.
 */
class ListLoans extends ListRecords
{
    protected static string $resource = LoanResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('fields.all_loans')),
            LoanKind::General->value => Tab::make(LoanKind::General->getLabel())
                ->modifyQueryUsing(fn (Builder $query) => $query->general()),
            LoanKind::Textbook->value => Tab::make(LoanKind::Textbook->getLabel())
                ->modifyQueryUsing(fn (Builder $query) => $query->textbooks()),
        ];
    }

    #[On('scan-book')]
    public function scanBook(string $code): void
    {
        $code = trim($code);

        if ($code === '' || mb_strlen($code) > 64) {
            $this->rejectScan('warning', 'Kode tidak dikenali', 'Nomor induk buku yang dipindai tidak valid.', $code);

            return;
        }

        $perMinute = max(1, (int) config('library.scanner.scans_per_minute', 20));
        $throttleKey = 'scan-book:'.(Auth::id() ?? 'guest');

        if (RateLimiter::tooManyAttempts($throttleKey, $perMinute)) {
            $this->rejectScan('warning', 'Terlalu banyak pindaian', 'Tunggu sebentar, lalu pindai buku berikutnya.', $code);

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $item = LoanItem::query()
                ->openForCode($code)
                ->with(['loan', 'bookCopy.book'])
                ->first();
        } catch (Throwable $e) {
            report($e);
            $this->rejectScan('danger', 'Pindaian gagal', 'Pindaian tidak dapat diproses. Coba lagi.', $code);

            return;
        }

        if (! $item || ! $item->loan) {
            // Either the copy is not on loan, or the code is wrong. Both are the
            // same answer for the desk: no open loan for this copy.
            $this->rejectScan(
                'danger',
                'Tidak ada pinjaman aktif',
                'Nomor induk buku '.$code.' tidak sedang dipinjam. Periksa nomor induk atau status peminjaman.',
                $code,
            );

            return;
        }

        $loan = $item->loan;
        $title = $item->bookCopy?->book?->title;

        Log::info('Scan opened return dialog', [
            'code' => $code,
            'loan' => $loan->loan_number,
            'copy_item' => $item->getKey(),
            'staff' => Auth::id(),
        ]);

        // The scanned loan must be in the list for its action to open.
        if ($this->activeTab !== 'all' && $this->activeTab !== $loan->kind->value) {
            $this->activeTab = $loan->kind->value;
            $this->updatedActiveTab();
        }

        // Opens the "Record return" action of the loan view of this row.
        $this->mountTableAction('return', (string) $loan->getKey());

        Notification::make()
            ->success()
            ->title('Formulir pengembalian dibuka')
            ->body(collect([$title, $loan->student_name_snapshot, $loan->loan_number])->filter()->implode(' · '))
            ->send();
    }

    private function rejectScan(string $level, string $title, string $body, string $code): void
    {
        Log::warning('Pindaian buku ditolak', [
            'reason' => $title,
            'code' => $code,
            'staff' => Auth::id(),
        ]);

        Notification::make()
            ->{$level}()
            ->title($title)
            ->body($body)
            ->send();
    }
}
