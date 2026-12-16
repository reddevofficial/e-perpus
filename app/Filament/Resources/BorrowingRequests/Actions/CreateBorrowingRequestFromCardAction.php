<?php

namespace App\Filament\Resources\BorrowingRequests\Actions;

use App\Exceptions\AttendanceDatabaseUnavailableException;
use App\Exceptions\BorrowingNotAllowedException;
use App\Exceptions\DuplicateBorrowingRequestException;
use App\Exceptions\StudentInactiveException;
use App\Exceptions\StudentNotFoundException;
use App\Services\Borrowing\BorrowingRequestService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Desk fallback for the tablet scanner.
 *
 * Staff can paste the UUID printed on the card and get exactly the same
 * pending borrowing request the scanner would have created (same service, same
 * validation, same duplicate protection). Useful when the tablet camera, the
 * pairing session or the network cannot reach the server.
 */
class CreateBorrowingRequestFromCardAction
{
    public static function make(): Action
    {
        return Action::make('createFromCard')
            ->label(__('fields.new_request_from_card'))
            ->icon('heroicon-o-qr-code')
            ->extraAttributes(['class' => 'ep-create'])
            ->visible(fn () => Auth::user()?->can('borrowing_requests.process') ?? false)
            ->modalHeading(__('fields.create_a_borrowing_request_from_a_student_card'))
            ->modalDescription(__('fields.hint_paste_the_uuid_printed_in_the_student_qr_code_this_is_t'))
            ->modalSubmitActionLabel('Buat permintaan')
            ->schema([
                TextInput::make('uuid')
                    ->label(__('fields.student_card_uuid'))
                    ->required()
                    ->maxLength(36)
                    ->regex('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i')
                    ->validationMessages([
                        'regex' => 'Kode QR tidak berisi UUID siswa yang valid.',
                    ])
                    ->placeholder('9f1b7a10-1111-4a1b-8c1a-000000000101')
                    ->helperText(__('fields.hint_printed_on_the_student_card_the_student_must_exist_and')),
            ])
            ->action(function (array $data) {
                try {
                    $request = app(BorrowingRequestService::class)->createFromScan(
                        strtolower(trim((string) $data['uuid'])),
                        null,
                        request()->ip(),
                    );

                    Notification::make()
                        ->success()
                        ->title('Permintaan peminjaman '.$request->request_number.' dibuat')
                        ->body('Sekarang proses permintaan untuk mencatat buku yang dipinjamkan.')
                        ->send();
                } catch (DuplicateBorrowingRequestException $e) {
                    Notification::make()
                        ->warning()
                        ->title('Siswa ini sudah punya permintaan yang menunggu')
                        ->body($e->existingRequest->request_number.' sedang menunggu diproses.')
                        ->send();
                } catch (StudentNotFoundException) {
                    Notification::make()
                        ->danger()
                        ->title('Kartu siswa tidak dikenali')
                        ->body('Tidak ada siswa yang cocok di database absensi.')
                        ->send();
                } catch (StudentInactiveException) {
                    Notification::make()
                        ->danger()
                        ->title('Siswa tidak aktif')
                        ->body('Siswa yang tidak aktif tidak dapat meminjam buku.')
                        ->send();
                } catch (BorrowingNotAllowedException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Peminjaman tidak diizinkan')
                        ->body($e->getMessage())
                        ->send();
                } catch (AttendanceDatabaseUnavailableException) {
                    Notification::make()
                        ->danger()
                        ->title('Database absensi tidak tersedia')
                        ->body('Kartu tidak dapat diverifikasi saat ini.')
                        ->send();
                }
            });
    }
}
