<?php

namespace App\Filament\Resources\Books\RelationManagers;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CopiesRelationManager extends RelationManager
{
    protected static string $relationship = 'copies';

    protected static ?string $title = 'Physical copies';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('inventory_number')
                    ->label('Nomor Induk Buku')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->helperText('Unik untuk setiap eksemplar fisik, contoh INV-00123.'),
                TextInput::make('barcode')
                    ->maxLength(64)
                    ->unique(ignoreRecord: true),
                Select::make('condition')
                    ->options(BookCondition::class)
                    ->default(BookCondition::Good->value)
                    ->required(),
                Select::make('status')
                    ->options(BookCopyStatus::class)
                    ->default(BookCopyStatus::Available->value)
                    ->required(),
                Textarea::make('notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('inventory_number')
            ->columns([
                TextColumn::make('inventory_number')
                    ->label('Nomor Induk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('barcode')
                    ->toggleable(),
                TextColumn::make('condition')
                    ->badge(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('loan_items_count')
                    ->counts('loanItems')
                    ->label(__('fields.times_lent')),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn ($record) => $record->loanItems()->count() === 0),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }
}
