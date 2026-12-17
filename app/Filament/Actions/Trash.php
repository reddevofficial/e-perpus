<?php

namespace App\Filament\Actions;

use App\Filament\Resources\BookCopies\BookCopyResource;
use App\Models\Book;
use App\Models\BookCopy;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Deleting in the staff panel, the same for every table: to the trash first,
 * back with one button, and gone for good only after typing the word HAPUS.
 *
 * Whether a record may go at all is up to its model (App\Models\Concerns\HasTrash).
 * A refused delete opens the same dialog, with the reason instead of the button.
 */
class Trash
{
    public const ConfirmationWord = 'HAPUS';

    /** Applies to the delete buttons of tables, relation managers and edit pages alike. */
    public static function configure(): void
    {
        DeleteAction::configureUsing(fn (DeleteAction $action): DeleteAction => self::explain(
            $action
                ->icon(Heroicon::OutlinedTrash)
                ->successNotificationTitle(__('panel.trash.moved')),
            'trashBlocker',
            'panel.trash.delete_heading',
            'panel.trash.delete_description',
        ));

        RestoreAction::configureUsing(fn (RestoreAction $action): RestoreAction => self::explain(
            $action
                ->label(__('panel.trash.restore'))
                ->icon(Heroicon::ArrowUturnLeft),
            'restoreBlocker',
            'panel.trash.restore_heading',
            'panel.trash.restore_description',
        ));

        ForceDeleteAction::configureUsing(fn (ForceDeleteAction $action): ForceDeleteAction => self::explain(
            $action
                ->label(__('panel.trash.purge'))
                ->icon(Heroicon::OutlinedTrash)
                ->schema(fn (Model $record): array => $record->purgeBlocker() === null ? [self::confirmationInput()] : [])
                ->successNotificationTitle(__('panel.trash.purged')),
            'purgeBlocker',
            'panel.trash.purge_heading',
            'panel.trash.purge_description',
        ));

        DeleteBulkAction::configureUsing(fn (DeleteBulkAction $action): DeleteBulkAction => $action
            ->label(__('panel.trash.delete_selected'))
            ->modalDescription(__('panel.trash.delete_selected_description'))
            ->authorizeIndividualRecords('delete')
            ->successNotificationTitle(__('panel.trash.moved'))
            ->using(fn (DeleteBulkAction $action, iterable $records) => self::processEach($action, $records, 'trashBlocker', 'delete')));

        RestoreBulkAction::configureUsing(fn (RestoreBulkAction $action): RestoreBulkAction => $action
            ->label(__('panel.trash.restore_selected'))
            ->authorizeIndividualRecords('restore')
            ->using(fn (RestoreBulkAction $action, iterable $records) => self::processEach($action, $records, 'restoreBlocker', 'restore')));

        ForceDeleteBulkAction::configureUsing(fn (ForceDeleteBulkAction $action): ForceDeleteBulkAction => $action
            ->label(__('panel.trash.purge_selected'))
            ->modalDescription(__('panel.trash.purge_description'))
            ->schema([self::confirmationInput()])
            ->authorizeIndividualRecords('forceDelete')
            ->successNotificationTitle(__('panel.trash.purged'))
            ->using(fn (ForceDeleteBulkAction $action, iterable $records) => self::processEach($action, $records, 'purgeBlocker', 'forceDelete')));
    }

    /**
     * @return array<Action>
     */
    public static function recordActions(): array
    {
        return [
            EditAction::make()->hidden(fn (Model $record): bool => $record->trashed()),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    /** The toolbar button between the table and its trash, then the actions for a selection. */
    public static function toolbarActions(): array
    {
        return [
            self::toggleAction(),
            BulkActionGroup::make([
                DeleteBulkAction::make(),
                RestoreBulkAction::make(),
                ForceDeleteBulkAction::make(),
            ]),
        ];
    }

    public static function filter(): TrashedFilter
    {
        return TrashedFilter::make()
            ->label(__('panel.trash.trash'))
            ->placeholder(__('panel.trash.without'))
            ->trueLabel(__('panel.trash.with'))
            ->falseLabel(__('panel.trash.only'));
    }

    public static function deletedAtColumn(): TextColumn
    {
        return TextColumn::make('deleted_at')
            ->label(__('panel.trash.deleted_at'))
            ->dateTime()
            ->sortable()
            ->placeholder('—')
            ->visible(fn (HasTable $livewire): bool => filled($livewire->tableFilters['trashed']['value'] ?? null));
    }

    private static function toggleAction(): Action
    {
        return Action::make('trash')
            ->label(fn (HasTable $livewire): string => __(self::isOpen($livewire) ? 'panel.trash.back' : 'panel.trash.trash'))
            ->icon(fn (HasTable $livewire): Heroicon => self::isOpen($livewire) ? Heroicon::ArrowLeft : Heroicon::OutlinedTrash)
            ->color('gray')
            ->outlined()
            ->badge(fn (HasTable $livewire, Table $table): ?int => self::isOpen($livewire) ? null : (self::count($table) ?: null))
            ->visible(fn (Table $table): bool => Auth::user()?->can('deleteAny', $table->getModel()) ?? false)
            ->action(function (HasTable $livewire): void {
                $value = self::isOpen($livewire) ? null : '0';

                // The filter panel shows the same choice, so both ways in stay in step.
                $livewire->tableFilters['trashed']['value'] = $value;
                $livewire->tableDeferredFilters['trashed']['value'] = $value;
                $livewire->applyTableFilters();
                $livewire->deselectAllTableRecords();
            });
    }

    /** True while the table shows nothing but its trash. */
    public static function isOpen(HasTable $livewire): bool
    {
        $value = $livewire->tableFilters['trashed']['value'] ?? null;

        return filled($value) && ! $value;
    }

    private static function count(Table $table): int
    {
        $query = $table->getRelationship() ? $table->getRelationship()->getQuery()->clone() : $table->getModel()::query();

        return $query->onlyTrashed()->count();
    }

    /**
     * Turns the confirmation into an explanation when the model refuses.
     *
     * @template TAction of Action
     *
     * @param  TAction  $action
     * @return TAction
     */
    private static function explain(Action $action, string $blocker, string $heading, string $description): Action
    {
        return $action
            ->modalHeading(fn (Action $action, Model $record): string => __(
                $record->{$blocker}() === null ? $heading : 'panel.trash.blocked_heading',
                ['label' => $action->getRecordTitle()],
            ))
            ->modalDescription(fn (Model $record): string => $record->{$blocker}() ?? __($record instanceof BookCopy && $blocker === 'purgeBlocker'
                ? 'panel.trash.purge_copy_description'
                : $description))
            ->modalSubmitAction(fn (Action $action, Model $record): Action|false => $record->{$blocker}() === null ? $action : false)
            ->modalCancelActionLabel(fn (Model $record): string => __($record->{$blocker}() === null ? 'panel.trash.cancel' : 'panel.trash.understood'))
            ->extraModalFooterActions(fn (Model $record): array => $record instanceof Book && $record->{$blocker}() !== null
                ? [self::showCopiesAction($record, inTrash: $record->trashed())]
                : [])
            // Reached only when the record changed while the dialog was open.
            ->failureNotificationTitle(fn (Model $record): string => $record->{$blocker}() ?? __('panel.trash.failed'));
    }

    private static function showCopiesAction(Book $book, bool $inTrash): Action
    {
        return Action::make('showCopies')
            ->label(__($inTrash ? 'panel.trash.show_trashed_copies' : 'panel.trash.show_copies'))
            ->icon(Heroicon::OutlinedArchiveBox)
            ->url(BookCopyResource::getUrl('index', ['filters' => array_filter([
                'book' => ['value' => $book->getKey()],
                'trashed' => $inTrash ? ['value' => '0'] : null,
            ])]));
    }

    private static function confirmationInput(): TextInput
    {
        return TextInput::make('confirmation')
            ->label(__('panel.trash.type_to_confirm', ['word' => self::ConfirmationWord]))
            ->required()
            ->in([self::ConfirmationWord])
            ->validationMessages([
                'required' => __('panel.trash.confirmation_wrong', ['word' => self::ConfirmationWord]),
                'in' => __('panel.trash.confirmation_wrong', ['word' => self::ConfirmationWord]),
            ])
            ->autocomplete(false)
            ->autofocus();
    }

    /**
     * Works through a selection and says per reason what was left alone.
     *
     * @param  iterable<Model>  $records
     */
    private static function processEach(DeleteBulkAction|RestoreBulkAction|ForceDeleteBulkAction $action, iterable $records, string $blocker, string $method): void
    {
        foreach ($records as $record) {
            $reason = $record->{$blocker}();

            if ($reason === null && $record->{$method}()) {
                continue;
            }

            $title = Str::limit((string) ($record->title ?? $record->inventory_number ?? $record->name), 40);

            $action->reportBulkProcessingFailure(
                (string) $record->getKey(),
                $title.': '.($reason ?? __('panel.trash.failed')),
            );
        }
    }
}
