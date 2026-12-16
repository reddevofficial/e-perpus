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

    protected static ?string $title = 'Eksemplar Fisik';

    public static function getModelLabel(): string
    {
        return __('panel.labels.book_copy.singular');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('inventory_number')
                    ->label(__('fields.inventory_number'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->helperText('Unik untuk setiap eksemplar fisik, contoh INV-00123.'),
                Select::make('condition')
                    ->label(__('fields.condition'))
                    ->options(BookCondition::class)
                    ->default(BookCondition::Good->value)
                    ->required(),
                Select::make('status')
                    ->label(__('fields.status'))
                    ->options(BookCopyStatus::class)
                    ->default(BookCopyStatus::Available->value)
                    ->required(),
                Textarea::make('notes')
                    ->label(__('fields.notes'))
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
                    ->label(__('fields.inventory_number'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('condition')
                    ->label(__('fields.condition'))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('fields.status'))
                    ->badge(),
                TextColumn::make('notes')
                    ->label(__('fields.notes'))
                    ->limit(60)
                    ->placeholder('—'),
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
