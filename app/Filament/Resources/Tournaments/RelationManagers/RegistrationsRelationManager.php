<?php

namespace App\Filament\Resources\Tournaments\RelationManagers;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Models\Tournament;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * CU-A5 : inscrire les équipes au tournoi et les répartir en poules.
 */
class RegistrationsRelationManager extends RelationManager
{
    use ShowsBusinessRuleErrors;

    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Équipes inscrites';

    protected static ?string $modelLabel = 'inscription';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->registrations()->count();
    }

    public function isReadOnly(): bool
    {
        return $this->getOwnerRecord()->isLocked();
    }

    public function form(Schema $schema): Schema
    {
        /** @var Tournament $tournament */
        $tournament = $this->getOwnerRecord();

        return $schema->components([
            Select::make('team_id')->label('Équipe')
                ->relationship('team', 'name',
                    // On ne propose que les équipes pas encore inscrites.
                    fn (Builder $query, ?Registration $record) => $query->whereNotIn('id',
                        $tournament->registrations()->when($record, fn ($query) => $query->whereKeyNot($record->id))->pluck('team_id')))
                ->searchable()->preload()->required()
                ->disabledOn('edit')
                ->createOptionForm([
                    TextInput::make('name')->label('Nom')->required()->unique('teams', 'name'),
                    TextInput::make('neighborhood')->label('Quartier'),
                ]),
            Select::make('group_name')->label('Poule')
                ->options(collect(range(1, max(1, (int) $tournament->groups_count)))
                    ->mapWithKeys(fn ($i) => [chr(64 + $i) => 'Poule '.chr(64 + $i)]))
                ->visible($tournament->groups_count > 0),
        ]);
    }

    public function table(Table $table): Table
    {
        /** @var Tournament $tournament */
        $tournament = $this->getOwnerRecord();

        return $table
            ->recordTitleAttribute('team.name')
            ->defaultSort('group_name')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['team', 'captain'])->withCount('rosterEntries'))
            ->columns([
                TextColumn::make('team.name')->label('Équipe')->searchable()->sortable(),
                TextColumn::make('group_name')->label('Poule')->sortable()
                    ->formatStateUsing(fn (?string $state) => $state ? 'Poule '.$state : null)
                    ->placeholder('—'),
                TextColumn::make('captain.full_name')->label('Capitaine')->placeholder('—'),
                // RG3 : effectif en rouge tant qu'il n'est pas dans les limites du tournoi.
                TextColumn::make('roster_entries_count')->label('Effectif')->badge()
                    ->formatStateUsing(fn (int $state) => "{$state} / {$tournament->min_players}–{$tournament->max_players}")
                    ->color(fn (int $state) => $state >= $tournament->min_players && $state <= $tournament->max_players ? 'success' : 'danger'),
            ])
            ->headerActions([
                // RG4 : bouton disponible seulement quand les inscriptions sont ouvertes.
                CreateAction::make()->label('Inscrire une équipe')
                    ->modalHeading('Inscrire une équipe')
                    ->modalSubmitActionLabel('Inscrire')
                    ->createAnotherAction(fn ($action) => $action->label('Inscrire et continuer'))
                    ->successNotificationTitle('Équipe inscrite')
                    ->visible(fn () => $tournament->acceptsRegistrations()),
            ])
            ->recordActions([
                Action::make('roster')->label('Effectif')->icon(Heroicon::OutlinedUsers)
                    ->url(fn (Registration $record) => RegistrationResource::getUrl('edit', ['record' => $record])),
                EditAction::make()->label('Poule')->visible($tournament->groups_count > 0),
                DeleteAction::make()->label('Désinscrire')
                    ->modalHeading('Désinscrire cette équipe ?')
                    ->modalDescription('Son effectif pour ce tournoi sera supprimé.')
                    ->successNotificationTitle('Équipe désinscrite'),
            ])
            ->emptyStateHeading('Aucune équipe inscrite')
            ->emptyStateDescription($tournament->acceptsRegistrations()
                ? 'Inscrivez les équipes avec le bouton « Inscrire une équipe ».'
                : 'Ouvrez les inscriptions pour pouvoir inscrire des équipes.');
    }
}
