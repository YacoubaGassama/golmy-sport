<?php

namespace App\Filament\Resources\Tournaments\Pages;

use App\Enums\GamePhase;
use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Filament\Concerns\ShowsBusinessRuleErrors;
use App\Filament\Resources\Tournaments\TournamentResource;
use App\Models\Game;
use App\Models\Tournament;
use App\Services\Calendar\CalendarGenerator;
use App\Services\Calendar\KnockoutGenerator;
use App\Services\Calendar\ScheduleSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Onglet « Matchs » d'un tournoi :
 *  - CU-A6 : générer le calendrier, puis déplacer un match à la main ;
 *  - CU-A7 : saisir les scores et les forfaits ;
 *  - phase finale : tirer le tableau, puis les tours suivants.
 */
class ManageTournamentGames extends ManageRelatedRecords
{
    use ShowsBusinessRuleErrors;

    protected static string $resource = TournamentResource::class;

    protected static string $relationship = 'games';

    protected static ?string $navigationLabel = 'Matchs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public function getBreadcrumb(): string
    {
        return 'Matchs';
    }

    public function getTitle(): string
    {
        return 'Matchs — '.$this->getOwnerRecord()->name;
    }

    private function tournament(): Tournament
    {
        return $this->getOwnerRecord();
    }

    /* ------------------------------------------------------------------ */
    /* Actions de la page : calendrier et phase finale */
    /* ------------------------------------------------------------------ */

    protected function getHeaderActions(): array
    {
        return [
            $this->generateCalendarAction(),
            Action::make('knockout_first')->label('Tirer la phase finale')
                ->icon(Heroicon::OutlinedTrophy)->color('success')
                ->visible(fn () => (new KnockoutGenerator($this->tournament()))->nextStep() === 'first')
                ->requiresConfirmation()
                ->modalDescription(fn () => "Les {$this->tournament()->qualifiers_per_group} premiers de chaque poule sont qualifiés. Les résultats de poule seront ensuite figés.")
                ->action(function () {
                    $count = (new KnockoutGenerator($this->tournament()))->generateFirstRound();
                    Notification::make()->title("Phase finale tirée : {$count} match(s) programmé(s)")->success()->send();
                }),
            Action::make('knockout_next')->label('Générer le tour suivant')
                ->icon(Heroicon::OutlinedForward)->color('success')
                ->visible(fn () => (new KnockoutGenerator($this->tournament()))->nextStep() === 'next')
                ->requiresConfirmation()
                ->modalDescription('Les vainqueurs du tour en cours sont qualifiés. Leurs résultats seront ensuite figés.')
                ->action(function () {
                    $count = (new KnockoutGenerator($this->tournament()))->generateNextRound();
                    Notification::make()->title("Tour suivant : {$count} match(s) programmé(s)")->success()->send();
                }),
        ];
    }

    private function generateCalendarAction(): Action
    {
        return Action::make('generate')
            ->label(fn () => $this->tournament()->games()->exists() ? 'Régénérer le calendrier' : 'Générer le calendrier')
            ->icon(Heroicon::OutlinedSparkles)
            ->visible(fn () => in_array($this->tournament()->status, [TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true)
                && $this->tournament()->games()->whereIn('status', ['played', 'forfeit'])->doesntExist())
            ->modalSubmitActionLabel('Générer')
            ->modalDescription(fn () => $this->tournament()->games()->exists()
                ? 'Le calendrier actuel sera remplacé. Les équipes sans poule y seront réparties automatiquement.'
                : 'Les matchs de poule sont générés et placés sur les créneaux libres. Les équipes sans poule y sont réparties automatiquement.')
            ->fillForm(function () {
                $t = $this->tournament();
                $saved = $t->schedule_settings;

                return [
                    'start_date' => $saved['start_date'] ?? $t->starts_on->toDateString(),
                    'days' => $saved['days'] ?? [6, 7],
                    'times' => $saved['times'] ?? ['16:00', '17:30'],
                ];
            })
            ->schema([
                DatePicker::make('start_date')->label('Premier jour possible')->native(false)->displayFormat('d/m/Y')->required(),
                CheckboxList::make('days')->label('Jours de match')->columns(4)->required()
                    ->options([1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche']),
                TagsInput::make('times')->label('Horaires de coup d\'envoi')->placeholder('ex. 16:00, puis Entrée')
                    ->required()->helperText(fn () => "Chaque créneau dure {$this->tournament()->match_duration} minutes. Terrains : "
                        .$this->tournament()->pitches()->pluck('name')->implode(', ')),
            ])
            ->action(function (array $data) {
                $t = $this->tournament();
                $count = (new CalendarGenerator($t))->generate(ScheduleSettings::fromArray($data));
                $last = $t->games()->max('scheduled_at');

                $notification = Notification::make()->title("Calendrier généré : {$count} match(s)")->success();
                if ($last && $t->ends_on->lt(Carbon::parse($last)->startOfDay())) {
                    $notification->warning()->body('Attention : le dernier match a lieu après la date de fin du tournoi ('.$t->ends_on->format('d/m/Y').').');
                }
                $notification->send();
            });
    }

    /* ------------------------------------------------------------------ */
    /* Tableau des matchs */
    /* ------------------------------------------------------------------ */

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['homeTeam', 'awayTeam', 'pitch', 'tournament']))
            ->defaultSort('scheduled_at')
            ->defaultGroup(Group::make('scheduled_at')->label('Jour')->collapsible()->titlePrefixedWithLabel(false)
                ->getKeyFromRecordUsing(fn (Game $record) => $record->scheduled_at?->toDateString())
                ->getTitleFromRecordUsing(fn (Game $record) => $record->scheduled_at ? ucfirst($record->scheduled_at->translatedFormat('l j F Y')) : 'Sans date')
                ->orderQueryUsing(fn (Builder $query, string $direction) => $query->orderBy('scheduled_at', $direction)))
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('scheduled_at')->label('Heure')->dateTime('H:i')->sortable()
                    ->description(fn (Game $record) => $record->pitch?->name),
                TextColumn::make('phase')->label('Phase')->badge()
                    ->description(fn (Game $record) => $record->phase === GamePhase::Group
                        ? trim(($record->group_name ? 'Poule '.$record->group_name : '').' · J'.$record->round, ' ·')
                        : null),
                TextColumn::make('homeTeam.name')->label('Domicile')->alignEnd()->weight('bold')->placeholder('À déterminer'),
                TextColumn::make('score')->label('Score')->alignCenter()
                    ->state(fn (Game $record) => $this->scoreLabel($record))
                    ->badge()->color(fn (Game $record) => $record->isFinished() ? 'primary' : 'gray'),
                TextColumn::make('awayTeam.name')->label('Extérieur')->weight('bold')->placeholder('À déterminer'),
                TextColumn::make('status')->label('Statut')->badge()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('phase')->label('Phase')->options(GamePhase::class),
                SelectFilter::make('group_name')->label('Poule')
                    ->options(fn () => $this->tournament()->registrations()->whereNotNull('group_name')->distinct()
                        ->orderBy('group_name')->pluck('group_name', 'group_name')->map(fn ($g) => 'Poule '.$g)),
                SelectFilter::make('team')->label('Équipe')
                    ->options(fn () => $this->tournament()->registrations()->with('team')->get()->pluck('team.name', 'team_id')->sort())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn (Builder $query, $team) => $query->where(fn (Builder $query) => $query->where('home_team_id', $team)->orWhere('away_team_id', $team)))),
                SelectFilter::make('status')->label('Statut')->options(GameStatus::class),
                Filter::make('to_play')->label('À jouer seulement')
                    ->query(fn (Builder $query) => $query->where('status', GameStatus::Scheduled)),
            ])
            ->recordActions([
                $this->scoreAction(),
                $this->moveAction(),
                Action::make('reset')->label('Effacer')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                    ->visible(fn (Game $record) => $record->isFinished() && $this->tournament()->status === TournamentStatus::Ongoing)
                    ->requiresConfirmation()->modalHeading('Effacer le résultat ?')
                    ->action(function (Game $record) {
                        $record->resetResult();
                        Notification::make()->title('Résultat effacé')->success()->send();
                    }),
            ])
            ->emptyStateHeading('Aucun match')
            ->emptyStateDescription('Clôturez les inscriptions, puis cliquez sur « Générer le calendrier ».');
    }

    /** « 2 – 1 », « 1 – 1 (tab 4-3) », « 3 – 0 (forfait) » ou « – » si non joué. */
    private function scoreLabel(Game $game): string
    {
        if (! $game->isFinished()) {
            return '–';
        }
        $label = "{$game->home_score} – {$game->away_score}";
        if ($game->status === GameStatus::Forfeit) {
            return $label.' (forfait)';
        }
        if ($game->home_penalties !== null) {
            return $label." (tab {$game->home_penalties}-{$game->away_penalties})";
        }

        return $label;
    }

    /** CU-A7 : saisir ou corriger le score, ou déclarer un forfait (RG8). */
    private function scoreAction(): Action
    {
        return Action::make('score')->label('Score')->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (Game $record) => $this->tournament()->status === TournamentStatus::Ongoing
                && $record->home_team_id && $record->away_team_id)
            ->modalHeading(fn (Game $record) => "{$record->homeTeam->name} – {$record->awayTeam->name}")
            ->modalDescription(fn (Game $record) => $record->scheduled_at?->translatedFormat('l j F Y à H:i').($record->pitch ? ' · '.$record->pitch->name : ''))
            ->modalWidth('lg')
            ->modalSubmitActionLabel('Enregistrer')
            ->fillForm(fn (Game $record) => [
                'forfeit' => $record->status === GameStatus::Forfeit,
                'forfeit_team_id' => $record->forfeit_team_id,
                'home_score' => $record->status === GameStatus::Played ? $record->home_score : null,
                'away_score' => $record->status === GameStatus::Played ? $record->away_score : null,
                'home_penalties' => $record->home_penalties,
                'away_penalties' => $record->away_penalties,
            ])
            ->schema(fn (Game $record) => [
                Toggle::make('forfeit')->label('Forfait')->live(),
                Radio::make('forfeit_team_id')->label('Équipe forfait (défaite 3-0)')
                    ->options([$record->home_team_id => $record->homeTeam->name, $record->away_team_id => $record->awayTeam->name])
                    ->visible(fn (Get $get) => $get('forfeit'))->required(fn (Get $get) => $get('forfeit')),
                Grid::make(2)->hidden(fn (Get $get) => $get('forfeit'))->schema([
                    TextInput::make('home_score')->label($record->homeTeam->name)->integer()->minValue(0)->maxValue(99)
                        ->required(fn (Get $get) => ! $get('forfeit'))->live(debounce: 400),
                    TextInput::make('away_score')->label($record->awayTeam->name)->integer()->minValue(0)->maxValue(99)
                        ->required(fn (Get $get) => ! $get('forfeit'))->live(debounce: 400),
                ]),
                // Tirs au but : phase finale et score nul seulement.
                Grid::make(2)
                    ->visible(fn (Get $get) => $record->phase->isKnockout() && ! $get('forfeit')
                        && filled($get('home_score')) && (string) $get('home_score') === (string) $get('away_score'))
                    ->schema([
                        TextInput::make('home_penalties')->label('Tirs au but — '.$record->homeTeam->name)->integer()->minValue(0)->required(),
                        TextInput::make('away_penalties')->label('Tirs au but — '.$record->awayTeam->name)->integer()->minValue(0)->required()
                            ->different('home_penalties'),
                    ]),
            ])
            ->action(function (Game $record, array $data) {
                if ($data['forfeit']) {
                    $record->recordForfeit((int) $data['forfeit_team_id']);
                } else {
                    $record->recordScore((int) $data['home_score'], (int) $data['away_score'],
                        isset($data['home_penalties']) ? (int) $data['home_penalties'] : null,
                        isset($data['away_penalties']) ? (int) $data['away_penalties'] : null);
                }
                Notification::make()->title('Résultat enregistré — classement mis à jour')->success()->send();
            });
    }

    /** CU-A6 : déplacer un match (date, heure, terrain) ; RG5 vérifiée par le modèle. */
    private function moveAction(): Action
    {
        return Action::make('move')->label('Déplacer')->icon(Heroicon::OutlinedArrowsRightLeft)->color('gray')
            ->visible(fn (Game $record) => ! $record->isFinished() && ! $this->tournament()->isLocked())
            ->modalWidth('lg')
            ->modalSubmitActionLabel('Déplacer')
            ->fillForm(fn (Game $record) => ['scheduled_at' => $record->scheduled_at, 'pitch_id' => $record->pitch_id])
            ->schema([
                DateTimePicker::make('scheduled_at')->label('Date et heure')->native(false)->seconds(false)
                    ->displayFormat('d/m/Y H:i')->minutesStep(5)->required(),
                Select::make('pitch_id')->label('Terrain')->required()
                    ->options(fn () => $this->tournament()->pitches()->orderBy('name')->pluck('name', 'pitches.id')),
            ])
            ->action(function (Game $record, array $data) {
                $record->update($data);
                Notification::make()->title('Match déplacé')->success()->send();
            });
    }
}
