<?php

namespace App\Filament\Resources\Books\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('fields.bibliographic_information'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label(__('fields.title'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('isbn')
                            ->label(__('fields.isbn'))
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->helperText(__('fields.hint_one_isbn_describes_the_title_physical_copies_are_manage')),
                        TextInput::make('publication_year')
                            ->label(__('fields.publication_year'))
                            ->numeric()
                            ->minValue(1000)
                            ->maxValue((int) date('Y') + 1),
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label(__('fields.category_name'))->required()->maxLength(100),
                            ]),
                        Select::make('author_id')
                            ->relationship('author', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label(__('fields.name'))->required()->maxLength(150),
                            ]),
                        Select::make('publisher_id')
                            ->relationship('publisher', 'name')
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
}
