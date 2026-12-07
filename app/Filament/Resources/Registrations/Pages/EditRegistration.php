<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Filament\Resources\Tournaments\TournamentResource;
use Filament\Resources\Pages\EditRecord;

class EditRegistration extends EditRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = RegistrationResource::class;

    public function getTitle(): string
    {
        return $this->record->team->name;
    }

    public function getSubheading(): ?string
    {
        $t = $this->record->tournament;

        return "Effectif pour « {$t->name} » — {$t->min_players} à {$t->max_players} joueurs";
    }

    /** Fil d'Ariane : Tournois › nom du tournoi › équipe. */
    public function getBreadcrumbs(): array
    {
        $t = $this->record->tournament;

        return [
            TournamentResource::getUrl() => 'Tournois',
            TournamentResource::getUrl('edit', ['record' => $t]) => $t->name,
            $this->record->team->name,
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return null; // rester sur la page après enregistrement du capitaine
    }
}
