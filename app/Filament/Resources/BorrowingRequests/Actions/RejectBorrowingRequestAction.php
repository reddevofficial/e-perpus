<?php

namespace App\Filament\Resources\BorrowingRequests\Actions;

use App\Models\BorrowingRequest;
use App\Services\ActivityLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class RejectBorrowingRequestAction
{
    public static function make(): Action
    {
        return Action::make('reject')
            ->label(__('fields.reject'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (BorrowingRequest $record) => $record->isPending()
                && Auth::user()?->can('reject', $record))
            ->modalHeading(__('fields.reject_borrowing_request'))
            ->modalDescription(__('fields.hint_the_student_will_keep_their_library_privileges_only_thi'))
            ->schema([
                Textarea::make('reason')
                    ->label(__('fields.reason'))
                    ->required()
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data, BorrowingRequest $record) {
                $record->markRejected(Auth::user(), $data['reason']);

                app(ActivityLogger::class)->log(
                    action: 'borrowing_request.rejected',
                    description: "Permintaan {$record->request_number} ditolak oleh ".Auth::user()->name.'.',
                    subject: $record,
                    properties: ['reason' => $data['reason']],
                );

                Notification::make()
                    ->success()
                    ->title('Permintaan ditolak')
                    ->send();
            });
    }
}
