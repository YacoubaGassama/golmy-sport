<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // On ne peut pas retirer son propre accès.
            DeleteAction::make()->label('Retirer')->hidden(fn ($record) => $record->is(auth()->user())),
        ];
    }
}
