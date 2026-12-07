<?php

namespace App\Filament\Resources\Seasons\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Seasons\SeasonResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSeason extends CreateRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = SeasonResource::class;
}
