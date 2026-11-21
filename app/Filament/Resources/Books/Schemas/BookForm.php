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
                Section::make('Bibliographic information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('isbn')
                            ->label('ISBN')
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->helperText('One ISBN describes the title; physical copies are managed separately.'),
                        TextInput::make('publication_year')
                            ->numeric()
                            ->minValue(1000)
                            ->maxValue((int) date('Y') + 1),
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->required()->maxLength(100),
                            ]),
                        Select::make('author_id')
                            ->relationship('author', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->required()->maxLength(150),
                            ]),
                        Select::make('publisher_id')
                            ->relationship('publisher', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->required()->maxLength(150),
                                TextInput::make('city')->maxLength(100),
                            ]),
                        TextInput::make('language')
                            ->required()
                            ->default('id')
                            ->maxLength(10),
                        TextInput::make('page_count')
                            ->label('Pages')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10000),
                    ]),
                Section::make('Description and cover')
                    ->columns(2)
                    ->schema([
                        Textarea::make('description')
                            ->rows(5)
                            ->columnSpan(1),
                        FileUpload::make('cover_image')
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
