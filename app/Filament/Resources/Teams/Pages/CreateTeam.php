<?php

namespace App\Filament\Resources\Teams\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Teams\TeamResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeam extends CreateRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = TeamResource::class;
}
