<?php

namespace App\Filament\Concerns;

use App\Models\BookCopy;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Puts deleting in the save row of an edit page, at the far end from "Simpan",
 * instead of in the page heading. Restoring and deleting for good show up only
 * for records that are already in the trash.
 */
trait DeletesFromFormFooter
{
    /**
     * @return array<Action | ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            RestoreAction::make()
                ->icon(Heroicon::ArrowUturnLeft)
                ->extraAttributes(['class' => 'ep-restore']),
            $this->deleteAction(DeleteAction::make())
                ->label(__('panel.actions.delete', ['label' => static::getResource()::getModelLabel()]))
                // A copy that was ever lent stays, as in the table of copies.
                ->visible(fn (Model $record): bool => ! ($record instanceof BookCopy && $record->hasLoanHistory())),
            $this->deleteAction(ForceDeleteAction::make()),
        ];
    }

    private function deleteAction(Action $action): Action
    {
        return $action
            ->icon(Heroicon::OutlinedTrash)
            ->extraAttributes(['class' => 'ep-delete']);
    }
}
