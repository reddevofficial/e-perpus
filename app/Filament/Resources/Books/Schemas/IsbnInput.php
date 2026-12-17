<?php

namespace App\Filament\Resources\Books\Schemas;

use App\DTOs\BookMetadata;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Services\Catalogue\BookMetadataService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Throwable;

/**
 * The ISBN field of the book form. Leaving it, or scanning a barcode into it,
 * looks the book up and fills the rest of the form.
 *
 * What the librarian typed always wins: only empty fields are filled, plus the
 * ones an earlier lookup filled and nobody touched since. Those are remembered in
 * the hidden `isbn_autofill` field, so correcting a mistyped ISBN also replaces
 * the data of the wrong book.
 */
class IsbnInput
{
    public static function make(): TextInput
    {
        return TextInput::make('isbn')
            ->label(__('fields.isbn'))
            ->maxLength(20)
            ->unique(ignoreRecord: true)
            ->helperText(__('fields.hint_isbn_fills_the_form'))
            ->hint(new HtmlString('<span wire:loading wire:target="data.isbn" role="status">'.e(__('fields.isbn_searching')).'</span>'))
            // A barcode scanner ends with Enter, which would submit the half-empty form.
            ->extraInputAttributes(['x-on:keydown.enter.prevent' => '$el.blur()'])
            ->live(onBlur: true)
            ->afterStateUpdated(fn (?string $state, Get $get, Set $set, ?Book $record) => self::fill($state, $get, $set, $record))
            ->suffixAction(
                Action::make('fetchBookMetadata')
                    ->label(__('fields.isbn_fetch'))
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->action(fn (TextInput $component, Get $get, Set $set, ?Book $record) => self::fill($component->getState(), $get, $set, $record)),
            );
    }

    private static function fill(?string $state, Get $get, Set $set, ?Book $record): void
    {
        if (blank($state)) {
            return;
        }

        $service = app(BookMetadataService::class);
        $isbn = $service->normalizeIsbn($state);

        if ($isbn === null) {
            self::notify('warning', __('fields.isbn_invalid'), __('fields.isbn_invalid_body'));

            return;
        }

        $existing = Book::withTrashed()
            ->whereIn('isbn', array_unique([$isbn, trim($state)]))
            ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
            ->first();

        if ($existing) {
            self::notify('warning', __('fields.isbn_exists'), $existing->trashed() ? __('panel.trash.in_trash', ['title' => $existing->title]) : $existing->title);

            return;
        }

        try {
            $metadata = $service->find($isbn);
        } catch (Throwable $e) {
            report($e);
            // What an earlier ISBN filled in does not belong to this one.
            self::apply($isbn, new BookMetadata, $get, $set, $record);
            self::notify('danger', __('fields.isbn_unavailable'), __('fields.isbn_unavailable_body'));

            return;
        }

        self::apply($isbn, $metadata ?? new BookMetadata, $get, $set, $record);

        $metadata === null
            ? self::notify('warning', __('fields.isbn_not_found'), __('fields.isbn_not_found_body'), [
                Action::make('openPerpusnas')
                    ->label(__('fields.isbn_open_perpusnas'))
                    ->url('https://isbn.perpusnas.go.id/landing_page/home', shouldOpenInNewTab: true),
            ])
            : self::notify('success', __('fields.isbn_found', ['title' => $metadata->title]), __('fields.isbn_found_body'));
    }

    private static function apply(string $isbn, BookMetadata $metadata, Get $get, Set $set, ?Book $record): void
    {
        $previous = json_decode((string) $get('isbn_autofill'), true) ?: [];
        $filled = [];

        // Looked up lazily: no author, publisher or cover is stored for a field that stays as it is.
        $values = [
            'title' => fn () => $metadata->title,
            'publication_year' => fn () => $metadata->publicationYear,
            'page_count' => fn () => $metadata->pageCount,
            'language' => fn () => $metadata->language,
            'description' => fn () => $metadata->description,
            'author_id' => fn () => $metadata->author ? self::idByName(Author::class, $metadata->author) : null,
            'publisher_id' => fn () => $metadata->publisher ? self::idByName(Publisher::class, $metadata->publisher) : null,
            'cover_image' => fn () => app(BookMetadataService::class)->storeCover($isbn, $metadata->coverUrl),
        ];

        foreach ($values as $field => $resolve) {
            $current = $get($field);
            $current = is_array($current) ? (array_values($current)[0] ?? null) : $current;
            $wasFilled = isset($previous[$field]) && is_scalar($current) && (string) $current === (string) $previous[$field];
            $isDefault = $field === 'language' && $record === null && $current === 'id';

            if (filled($current) && ! $wasFilled && ! $isDefault) {
                continue;
            }

            $value = $resolve();

            if ($value !== null) {
                $filled[$field] = $value;
            } elseif (! $wasFilled) {
                continue;
            }

            $set($field, match (true) {
                $field === 'cover_image' => $value === null ? [] : [(string) Str::uuid() => $value],
                $field === 'language' => $value ?? 'id',
                default => $value,
            });
        }

        $set('isbn_autofill', json_encode($filled));
    }

    /**
     * The stored row with this name, ignoring case, dots and dashes: catalogues
     * write both "Tere Liye" and "Tere-Liye". Created when there is none.
     *
     * @param  class-string<Author|Publisher>  $model
     */
    private static function idByName(string $model, string $name): int
    {
        $plain = trim(str_replace(['.', '-'], ['', ' '], mb_strtolower($name)));
        $existing = $model::withTrashed()
            ->whereRaw("TRIM(REPLACE(REPLACE(LOWER(name), '.', ''), '-', ' ')) = ?", [$plain])
            ->first();

        // The name is needed again, so it comes out of the trash.
        if ($existing?->trashed()) {
            $existing->restore();
        }

        return ($existing ?? $model::firstOrCreate(['name' => $name]))->getKey();
    }

    /**
     * @param  list<Action>  $actions
     */
    private static function notify(string $status, string $title, string $body, array $actions = []): void
    {
        // One id, so a second lookup replaces the first message instead of stacking.
        Notification::make('isbn-lookup')->status($status)->title($title)->body(e($body))->actions($actions)->send();
    }
}
