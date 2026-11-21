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
            ->heading('Pending borrowing requests')
            ->description('Created by student card scans at the tablet.')
            ->query(
                BorrowingRequest::query()
                    ->pending()
                    ->latest('requested_at')
                    ->limit(6)
            )
            ->columns([
                TextColumn::make('student_name_snapshot')
                    ->label('Student')
                    ->description(fn (BorrowingRequest $record) => collect([
                        $record->student_number_snapshot,
                        $record->student_class_snapshot,
                    ])->filter()->implode(' · ')),
                TextColumn::make('requested_at')
                    ->label('Scanned')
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
            ->emptyStateHeading('No pending requests')
            ->emptyStateDescription('Scans from the library tablet will appear here.');
    }
}
