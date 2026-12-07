<?php

namespace App\Filament\Resources\Tournaments\Pages;

use App\Enums\TournamentStatus;
use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Tournaments\TournamentResource;
use App\Models\Tournament;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTournament extends EditRecord
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = TournamentResource::class;

    protected static ?string $navigationLabel = 'Tournoi et équipes';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    public function getSubheading(): ?string
    {
        return 'Statut : '.$this->record->status->getLabel();
    }

    protected function getHeaderActions(): array
    {
        return [
            // Un bouton par changement de statut autorisé (CU-A5, CU-A8).
            ...collect(TournamentStatus::cases())
                ->map(fn (TournamentStatus $to) => $this->statusAction($to))
                ->all(),
            ActionGroup::make([
                // Supprimer n'a de sens que pour un tournoi créé par erreur.
                DeleteAction::make()->visible(fn (Tournament $record) => $record->status === TournamentStatus::Draft),
            ]),
        ];
    }

    private function statusAction(TournamentStatus $to): Action
    {
        [$label, $color, $warning] = match ($to) {
            TournamentStatus::Draft => ['Repasser en brouillon', 'gray', null],
            TournamentStatus::RegistrationOpen => ['Ouvrir les inscriptions', 'success', null],
            TournamentStatus::RegistrationClosed => ['Clôturer les inscriptions', 'warning', null],
            TournamentStatus::Ongoing => ['Démarrer le tournoi', 'info', null],
            TournamentStatus::Closed => ['Clôturer le tournoi', 'danger',
                "Le tournoi passera dans l'historique et ne sera plus modifiable."],
        };

        return Action::make('status_'.$to->value)
            ->label($label)->color($color)
            ->visible(fn () => $this->record->canTransitionTo($to))
            ->requiresConfirmation()
            ->modalDescription($warning)
            ->action(function () use ($to) {
                $this->record->transitionTo($to);
                $this->refreshFormData(['status']);
                Notification::make()->title('Statut : '.$to->getLabel())->success()->send();
            });
    }
}
