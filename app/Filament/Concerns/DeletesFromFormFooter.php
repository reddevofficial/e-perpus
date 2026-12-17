<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;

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
            RestoreAction::make()->extraAttributes(['class' => 'ep-restore']),
            DeleteAction::make()
                ->label(__('panel.actions.delete', ['label' => static::getResource()::getModelLabel()]))
                ->extraAttributes(['class' => 'ep-delete']),
            ForceDeleteAction::make()->extraAttributes(['class' => 'ep-delete']),
        ];
    }
}
