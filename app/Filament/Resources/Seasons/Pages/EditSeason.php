<?php

namespace App\Filament\Resources\Seasons\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Seasons\SeasonResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSeason extends EditRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = SeasonResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
