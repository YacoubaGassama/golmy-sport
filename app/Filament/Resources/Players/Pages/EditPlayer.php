<?php

namespace App\Filament\Resources\Players\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Players\Concerns\WarnsAboutDuplicates;
use App\Filament\Resources\Players\PlayerResource;
use App\Filament\Resources\Players\Tables\PlayersTable;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlayer extends EditRecord
{
    use ShowsBusinessRuleErrors, WarnsAboutDuplicates;

    protected static string $resource = PlayerResource::class;

    protected function beforeSave(): void
    {
        $this->checkDuplicates($this->record->id);
    }

    protected function getHeaderActions(): array
    {
        return [
            PlayersTable::archiveAction(),
            PlayersTable::restoreAction(),
            // Suppression seulement pour une fiche créée par erreur, sans aucun historique.
            DeleteAction::make()->visible(fn ($record) => PlayersTable::canBeDeleted($record)),
        ];
    }
}
