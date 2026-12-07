<?php

namespace App\Filament\Resources\Registrations\RelationManagers;

use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Models\Player;
use App\Models\Registration;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Joueurs de l'effectif. Les règles RG2 (un joueur, une équipe par tournoi) et RG3 (maximum)
 * sont vérifiées par le modèle RosterEntry.
 */
class RosterEntriesRelationManager extends RelationManager
{
    use ShowsBusinessRuleErrors;

    protected static string $relationship = 'rosterEntries';

    protected static ?string $title = 'Effectif';

    protected static ?string $modelLabel = 'joueur';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->rosterEntries()->count();
    }

    public function isReadOnly(): bool
    {
        return $this->getOwnerRecord()->tournament->isLocked();
    }

    public function form(Schema $schema): Schema
    {
        /** @var Registration $registration */
        $registration = $this->getOwnerRecord();

        return $schema->components([
            Select::make('player_id')->label('Joueur')
                ->searchable()
                // Recherche parmi les joueurs actifs qui ne sont pas déjà dans une équipe de ce tournoi (RG2).
                ->getSearchResultsUsing(fn (string $search) => Player::active()
                    ->whereDoesntHave('rosterEntries', fn (Builder $query) => $query->where('tournament_id', $registration->tournament_id))
                    ->where(fn (Builder $query) => $query->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"))
                    ->orderBy('last_name')->limit(30)->get()
                    ->mapWithKeys(fn (Player $p) => [$p->id => $p->full_name.($p->neighborhood ? " ({$p->neighborhood})" : '')]))
                ->getOptionLabelUsing(fn ($value) => Player::find($value)?->full_name)
                ->helperText("Les joueurs déjà inscrits dans une autre équipe de ce tournoi n'apparaissent pas.")
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        /** @var Registration $registration */
        $registration = $this->getOwnerRecord();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('player')->join('players', 'players.id', '=', 'roster_entries.player_id')
                ->select('roster_entries.*')->orderBy('players.last_name'))
            ->columns([
                ImageColumn::make('player.photo_path')->label('')->disk('public')->circular(),
                TextColumn::make('player.full_name')->label('Joueur')
                    ->description(fn ($record) => $record->player_id === $registration->captain_id ? 'Capitaine' : null)
                    ->searchable(['players.last_name', 'players.first_name']),
                TextColumn::make('player.category')->label('Catégorie')->badge(),
                TextColumn::make('player.neighborhood')->label('Quartier'),
            ])
            ->headerActions([
                CreateAction::make()->label('Ajouter un joueur')
                    ->modalHeading("Ajouter un joueur à l'effectif")
                    ->modalSubmitActionLabel('Ajouter')
                    ->createAnotherAction(fn ($action) => $action->label('Ajouter et continuer'))
                    ->successNotificationTitle('Joueur ajouté'),
            ])
            ->recordActions([
                DeleteAction::make()->label('Retirer')
                    ->modalHeading("Retirer ce joueur de l'effectif ?")
                    ->successNotificationTitle('Joueur retiré'),
            ])
            ->emptyStateHeading("L'effectif est vide");
    }
}
