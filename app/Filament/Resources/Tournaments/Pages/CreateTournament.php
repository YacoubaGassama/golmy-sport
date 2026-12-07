<?php

namespace App\Filament\Resources\Tournaments\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Tournaments\TournamentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTournament extends CreateRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = TournamentResource::class;
}
