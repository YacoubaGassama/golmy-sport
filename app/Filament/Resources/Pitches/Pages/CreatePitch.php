<?php

namespace App\Filament\Resources\Pitches\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Pitches\PitchResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePitch extends CreateRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = PitchResource::class;
}
