<?php

namespace App\Filament\Resources\BorrowingRequests\Actions;

use App\Models\BorrowingRequest;
use App\Services\ActivityLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Manual release of a pending request.
 *
 * The scheduler expires stale requests automatically, but staff may need to
 * release a slot immediately (student scanned by mistake or already left the
 * desk). Cancelling never touches loans or inventory.
 */
class CancelBorrowingRequestAction
{
    public static function make(): Action
    {
        return Action::make('cancel')
            ->label(__('fields.cancel'))
            ->icon('heroicon-o-no-symbol')
            ->color('gray')
            ->visible(fn (BorrowingRequest $record) => $record->isPending()
                && Auth::user()?->can('reject', $record))
            ->requiresConfirmation()
            ->modalHeading(__('fields.cancel_borrowing_request'))
            ->modalDescription(__('fields.hint_the_request_is_closed_and_the_student_may_scan_again_im'))
            ->modalSubmitActionLabel('Batalkan permintaan')
            ->schema([
                Textarea::make('reason')
                    ->label(__('fields.reason'))
                    ->maxLength(500)
                    ->rows(2)
                    ->default('Siswa tidak datang ke meja sirkulasi.'),
            ])
            ->action(function (array $data, BorrowingRequest $record) {
                $record->markCancelled(Auth::user(), $data['reason'] ?? null);

                app(ActivityLogger::class)->log(
                    action: 'borrowing_request.cancelled',
                    description: "Permintaan {$record->request_number} dibatalkan oleh ".Auth::user()->name.'.',
                    subject: $record,
                    properties: ['reason' => $data['reason'] ?? null],
                );

                Notification::make()
                    ->success()
                    ->title('Permintaan dibatalkan')
                    ->body('Siswa dapat memindai kartunya lagi.')
                    ->send();
            });
    }
}
