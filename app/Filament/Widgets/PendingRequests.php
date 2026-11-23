<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BorrowingRequests\Actions\ProcessBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\Actions\RejectBorrowingRequestAction;
use App\Filament\Resources\BorrowingRequests\BorrowingRequestResource;
use App\Models\BorrowingRequest;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingRequests extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 2;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('panel.widgets.pending_requests'))
            ->description(__('fields.hint_created_by_student_card_scans_at_the_tablet'))
            ->query(
                BorrowingRequest::query()
                    ->pending()
                    ->latest('requested_at')
                    ->limit(6)
            )
            ->columns([
                TextColumn::make('student_name_snapshot')
                    ->label(__('fields.student'))
                    ->description(fn (BorrowingRequest $record) => collect([
                        $record->student_number_snapshot,
                        $record->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('requested_at')
                    ->label(__('fields.scanned'))
                    ->since(),
                TextColumn::make('status')->badge(),
            ])
            ->paginated(false)
            ->recordActions([
                ViewAction::make()
                    ->url(fn (BorrowingRequest $record) => BorrowingRequestResource::getUrl('view', ['record' => $record])),
                ProcessBorrowingRequestAction::make(),
                RejectBorrowingRequestAction::make(),
            ])
            ->emptyStateHeading(__('fields.hint_no_pending_requests'))
            ->emptyStateDescription(__('fields.hint_scans_from_the_library_tablet_will_appear_here'));
    }
}
