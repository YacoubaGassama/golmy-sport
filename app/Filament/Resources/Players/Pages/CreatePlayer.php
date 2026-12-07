<?php

namespace App\Filament\Resources\Players\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Players\Concerns\WarnsAboutDuplicates;
use App\Filament\Resources\Players\PlayerResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlayer extends CreateRecord
{
    use ShowsBusinessRuleErrors, WarnsAboutDuplicates;

    protected static string $resource = PlayerResource::class;

    protected function beforeCreate(): void
    {
        $this->checkDuplicates();
    }
}
