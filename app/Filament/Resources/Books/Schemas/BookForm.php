<?php

namespace App\Filament\Resources\Books\Schemas;

use App\Models\Book;
use App\Services\Borrowing\TextbookService;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class BookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('fields.bibliographic_information'))
                    ->columns(2)
                    ->schema([
                        IsbnInput::make()->columnSpanFull(),
                        Hidden::make('isbn_autofill')->dehydrated(false),
                        TextInput::make('title')
                            ->label(__('fields.title'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('publication_year')
                            ->label(__('fields.publication_year'))
                            ->numeric()
                            ->minValue(1000)
                            ->maxValue((int) date('Y') + 1),
                        Select::make('category_id')
                            ->relationship('category', 'name', fn (Builder $query, ?Book $record): Builder => self::choices($query, $record?->category_id))
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label(__('fields.category_name'))->required()->maxLength(100),
                            ]),
                        Select::make('author_id')
                            ->relationship('author', 'name', fn (Builder $query, ?Book $record): Builder => self::choices($query, $record?->author_id))
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label(__('fields.name'))->required()->maxLength(150),
                            ]),
                        Select::make('publisher_id')
                            ->relationship('publisher', 'name', fn (Builder $query, ?Book $record): Builder => self::choices($query, $record?->publisher_id))
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label(__('fields.name'))->required()->maxLength(150),
                                TextInput::make('city')->label(__('fields.city'))->maxLength(100),
                            ]),
                        TextInput::make('language')
                            ->label(__('fields.book_language'))
                            ->required()
                            ->default('id')
                            ->maxLength(10),
                        TextInput::make('page_count')
                            ->label(__('fields.pages'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10000),
                    ]),
                Section::make(__('fields.textbook'))
                    ->description(__('fields.hint_textbook'))
                    ->schema([
                        Toggle::make('is_textbook')
                            ->label(__('fields.is_textbook'))
                            ->live(),
                        Select::make('textbook_classes')
                            ->label(__('fields.textbook_classes'))
                            ->helperText(__('fields.hint_textbook_classes'))
                            ->placeholder(__('fields.textbook_every_class'))
                            ->multiple()
                            ->searchable()
                            ->options(fn (?array $state): array => app(TextbookService::class)->classChoices($state ?? []))
                            ->visible(fn (Get $get): bool => (bool) $get('is_textbook')),
                    ]),
                Section::make(__('fields.description_and_cover'))
                    ->columns(2)
                    ->schema([
                        Textarea::make('description')
                            ->label(__('fields.description'))
                            ->rows(5)
                            ->columnSpan(1),
                        FileUpload::make('cover_image')
                            ->label(__('fields.cover'))
                            ->image()
                            ->imageEditor()
                            ->directory('book-covers')
                            ->disk('public')
                            ->maxSize(4096)
                            ->columnSpan(1),
                    ]),
            ]);
    }

    /** Nothing from the trash, except what the book already has: saving must not clear it. */
    private static function choices(Builder $query, ?int $current): Builder
    {
        return $query->withTrashed()->where(fn (Builder $query) => $query
            ->whereNull('deleted_at')
            ->orWhere($query->getModel()->getQualifiedKeyName(), $current));
    }
}
