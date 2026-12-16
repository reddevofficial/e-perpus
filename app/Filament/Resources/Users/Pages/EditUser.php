<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\DeletesFromFormFooter;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use DeletesFromFormFooter;

    protected static string $resource = UserResource::class;
}
