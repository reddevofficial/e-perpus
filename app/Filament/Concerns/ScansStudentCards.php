<?php

namespace App\Filament\Concerns;

use App\Enums\VisitPurpose;
use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\DuplicateBorrowingRequestException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Visit;
use App\Services\Student\StudentLookupService;
use App\Services\Visits\VisitService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
use Throwable;

/**
 * Student card intake of the visitor and borrowing request lists.
 *
 * The page listens for `scan-card`, which the desk barcode/QR scanner triggers
 * (see resources/views/filament/partials/scan-capture.blade.php), and asks the
 * staff member whether the student only visits or also borrows. Nothing is
 * written before that choice, so a card scanned by mistake can be cancelled.
 */
trait ScansStudentCards
{
    #[On('scan-card')]
    public function scan(string $uuid): void
    {
        $uuid = strtolower(trim($uuid));

        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid)) {
            $this->rejectScan('warning', 'Bukan kartu siswa', 'Kode yang dipindai tidak berisi UUID siswa.');

            return;
        }

        $perMinute = max(1, (int) config('library.scanner.scans_per_minute', 20));
        $throttleKey = 'scan-card:'.(Auth::id() ?? 'guest');

        if (RateLimiter::tooManyAttempts($throttleKey, $perMinute)) {
            $this->rejectScan('warning', 'Terlalu banyak pindaian', 'Tunggu sebentar, lalu pindai kartu berikutnya.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $student = app(StudentLookupService::class)->findByUuid($uuid);
        } catch (Throwable $e) {
            $this->rejectCard($e, $uuid);

            return;
        }

        // A card scanned while the dialog is open replaces the student in it.
        $this->replaceMountedAction('chooseCardPurpose', [
            'uuid' => $student->uuid,
            'name' => $student->name,
            'class' => $student->className,
        ]);
    }

    public function chooseCardPurposeAction(): Action
    {
        return Action::make('chooseCardPurpose')
            ->modalIcon('heroicon-o-identification')
            ->modalHeading(fn (array $arguments): string => (string) ($arguments['name'] ?? ''))
            ->modalDescription(fn (array $arguments): string => collect([
                $arguments['class'] ?? null,
                __('fields.hint_choose_card_purpose'),
            ])->filter()->implode(' · '))
            ->modalWidth(Width::Large)
            // Neither a stray click nor a stray Enter may decide for the staff member.
            ->closeModalByClickingAway(false)
            ->modalAutofocus(false)
            ->modalFooterActions(fn (Action $action): array => [
                $action->makeModalSubmitAction('visitOnly', ['purpose' => VisitPurpose::Visit->value])
                    ->label(__('fields.visit_only'))
                    ->icon(VisitPurpose::Visit->getIcon())
                    ->color('gray')
                    ->visible($this->mayChoose(VisitPurpose::Visit)),
                $action->makeModalSubmitAction('borrowBook', ['purpose' => VisitPurpose::Borrow->value])
                    ->label(__('fields.borrow_book'))
                    ->icon(VisitPurpose::Borrow->getIcon())
                    ->color('primary')
                    ->visible($this->mayChoose(VisitPurpose::Borrow)),
                $action->getModalCancelAction()
                    ->label(__('fields.cancel'))
                    ->color('danger')
                    ->outlined(),
            ])
            ->action(function (array $arguments): void {
                $purpose = VisitPurpose::tryFrom((string) ($arguments['purpose'] ?? ''));
                $uuid = (string) ($arguments['uuid'] ?? '');

                if ($purpose === null || ! $this->mayChoose($purpose)) {
                    return;
                }

                try {
                    match ($purpose) {
                        VisitPurpose::Visit => $this->recordVisit($uuid),
                        VisitPurpose::Borrow => $this->recordBorrowing($uuid),
                    };
                } catch (Throwable $e) {
                    $this->rejectCard($e, $uuid);
                }
            });
    }

    private function mayChoose(VisitPurpose $purpose): bool
    {
        return match ($purpose) {
            VisitPurpose::Visit => Auth::user()?->can('create', Visit::class) ?? false,
            VisitPurpose::Borrow => Auth::user()?->can('borrowing_requests.process') ?? false,
        };
    }

    private function recordVisit(string $uuid): void
    {
        $visit = app(VisitService::class)->recordVisit($uuid);
        $isFirstArrival = $visit->wasRecentlyCreated;

        Notification::make()
            ->status($isFirstArrival ? 'success' : 'info')
            ->title($isFirstArrival ? 'Pengunjung dicatat' : 'Sudah tercatat hari ini')
            ->body($visit->student_name_snapshot.' · datang pukul '.$visit->visited_at->format('H:i'))
            ->send();

        $this->redirect(VisitResource::getUrl('index'));
    }

    private function recordBorrowing(string $uuid): void
    {
        try {
            $request = app(VisitService::class)->recordBorrowing($uuid, request()->ip());
        } catch (DuplicateBorrowingRequestException $e) {
            Notification::make()
                ->warning()
                ->title('Sudah ada permintaan')
                ->body($e->existingRequest->student_name_snapshot.' sudah punya permintaan '.$e->existingRequest->request_number.' yang menunggu.')
                ->send();

            $this->redirect(BorrowingRequestResource::getUrl('index'));

            return;
        }

        Log::info('Scan created borrowing request', [
            'uuid' => $uuid,
            'request' => $request->request_number,
            'staff' => Auth::id(),
        ]);

        Notification::make()
            ->success()
            ->title('Permintaan peminjaman dibuat')
            ->body($request->student_name_snapshot.' · '.$request->student_class_snapshot.' · '.$request->request_number)
            ->send();

        $this->redirect(BorrowingRequestResource::getUrl('index'));
    }

    private function rejectCard(Throwable $e, string $uuid): void
    {
        [$title, $body] = match (true) {
            $e instanceof StudentNotFoundException => ['Kartu tidak dikenali', 'Kartu ini bukan siswa terdaftar di database absensi.'],
            $e instanceof StudentInactiveException => ['Siswa tidak aktif', 'Kartu siswa yang tidak aktif tidak dapat dipakai.'],
            $e instanceof BorrowingNotAllowedException => ['Peminjaman belum bisa dibuat', $e->getMessage().' Kunjungannya tetap dicatat.'],
            $e instanceof AttendanceDatabaseUnavailableException => ['Verifikasi tidak tersedia', 'Database absensi tidak dapat dihubungi. Jangan meminjamkan secara manual.'],
            default => ['Pindaian gagal', 'Pindaian tidak dapat diproses. Coba lagi.'],
        };

        if ($title === 'Pindaian gagal') {
            report($e);
        }

        $this->rejectScan('danger', $title, $body, $uuid);
    }

    private function rejectScan(string $level, string $title, string $body, ?string $uuid = null): void
    {
        Log::warning('Pindaian ditolak', [
            'reason' => $title,
            'uuid' => $uuid,
            'staff' => Auth::id(),
        ]);

        Notification::make()
            ->{$level}()
            ->title($title)
            ->body($body)
            ->send();
    }
}
