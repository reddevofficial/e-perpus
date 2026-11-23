<?php

namespace App\Filament\Resources\BorrowingRequests\Pages;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\DuplicateBorrowingRequestException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Filament\Resources\BorrowingRequests\Actions\CreateBorrowingRequestFromCardAction;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use App\Services\Borrowing\BorrowingRequestService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
use Throwable;

/**
 * Pending borrowing request list.
 *
 * The page also listens for `scan-card`, which the desk barcode/QR scanner
 * triggers (see resources/views/filament/partials/scan-capture.blade.php). A
 * scan therefore becomes a pending request in this table without any extra
 * screen, form or text box.
 */
class ListBorrowingRequests extends ListRecords
{
    protected static string $resource = BorrowingRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateBorrowingRequestFromCardAction::make(),
        ];
    }

    #[On('scan-card')]
    public function scan(string $uuid): void
    {
        $uuid = strtolower(trim($uuid));

        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid)) {
            $this->rejectScan('warning', 'Not a student card', 'The scanned code does not contain a student UUID.');

            return;
        }

        $perMinute = max(1, (int) config('library.scanner.scans_per_minute', 20));
        $throttleKey = 'scan-card:'.(Auth::id() ?? 'guest');

        if (RateLimiter::tooManyAttempts($throttleKey, $perMinute)) {
            $this->rejectScan('warning', 'Too many scans', 'Wait a minute, then scan the next card.');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $request = app(BorrowingRequestService::class)->createFromScan($uuid, null, request()->ip());
        } catch (DuplicateBorrowingRequestException $e) {
            Notification::make()
                ->warning()
                ->title('Already requested')
                ->body($e->existingRequest->student_name_snapshot.' already has request '.$e->existingRequest->request_number.' waiting.')
                ->send();

            return;
        } catch (StudentNotFoundException) {
            $this->rejectScan('danger', 'Card not recognized', 'This card is not a registered student in the attendance database.', $uuid);

            return;
        } catch (StudentInactiveException) {
            $this->rejectScan('danger', 'Student is not active', 'Inactive students cannot borrow books.', $uuid);

            return;
        } catch (BorrowingNotAllowedException $e) {
            $this->rejectScan('danger', 'Borrowing not allowed', $e->getMessage(), $uuid);

            return;
        } catch (AttendanceDatabaseUnavailableException) {
            $this->rejectScan('danger', 'Verification unavailable', 'The attendance database cannot be reached. Do not lend manually.', $uuid);

            return;
        } catch (Throwable $e) {
            report($e);
            $this->rejectScan('danger', 'Scan failed', 'The scan could not be processed. Try again.', $uuid);

            return;
        }

        Log::info('Scan created borrowing request', [
            'uuid' => $uuid,
            'request' => $request->request_number,
            'staff' => Auth::id(),
        ]);

        Notification::make()
            ->success()
            ->title('Borrowing request created')
            ->body($request->student_name_snapshot.' · '.$request->student_class_snapshot.' · '.$request->request_number)
            ->send();
    }

    private function rejectScan(string $level, string $title, string $body, ?string $uuid = null): void
    {
        Log::warning('Scan rejected', [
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
