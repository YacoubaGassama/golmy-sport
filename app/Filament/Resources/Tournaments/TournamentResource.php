<?php

namespace App\Filament\Resources\Tournaments;

use App\Enums\PlayerCategory;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Filament\Resources\Tournaments\Pages\CreateTournament;
use App\Filament\Resources\Tournaments\Pages\EditTournament;
use App\Filament\Resources\Tournaments\Pages\ListTournaments;
use App\Filament\Resources\Tournaments\Pages\ManageTournamentGames;
use App\Filament\Resources\Tournaments\Pages\TournamentStandings;
use App\Filament\Resources\Tournaments\RelationManagers\RegistrationsRelationManager;
use App\Models\Season;
use App\Models\Tournament;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * CU-A4 : créer un tournoi ; CU-A5 : gérer les inscriptions (onglet « Équipes inscrites »).
 */
class TournamentResource extends Resource
{
    protected static ?string $model = Tournament::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Compétitions';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'tournoi';

    protected static ?string $recordTitleAttribute = 'name';

    /** Onglets d'un tournoi : fiche (et équipes inscrites), matchs, classement. */
    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            EditTournament::class,
            ManageTournamentGames::class,
            TournamentStandings::class,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            // RG9 : un tournoi clôturé n'est plus modifiable.
            ->disabled(fn (?Tournament $record) => $record?->isLocked() ?? false)
            ->components([
                Section::make('Tournoi')->columns(2)->schema([
                    TextInput::make('name')->label('Nom')->required()->maxLength(120)->columnSpanFull(),
                    Select::make('category')->label('Catégorie')->options(PlayerCategory::class)
                        ->default(PlayerCategory::Seniors)->required(),
                    Select::make('season_id')->label('Saison')->relationship('season', 'label')
                        ->default(fn () => Season::current()?->id)
                        ->helperText('Sert à vérifier les licences des joueurs (RG11).'),
                    DatePicker::make('starts_on')->label('Début')->native(false)->displayFormat('d/m/Y')->required(),
                    DatePicker::make('ends_on')->label('Fin')->native(false)->displayFormat('d/m/Y')->required()
                        ->afterOrEqual('starts_on'),
                    Select::make('format')->label('Format')->options(TournamentFormat::class)
                        ->default(TournamentFormat::GroupsThenKnockout)->required()->live(),
                    TextInput::make('groups_count')->label('Nombre de poules')->integer()->minValue(1)->maxValue(8)
                        ->visible(fn (Get $get) => $get('format') !== TournamentFormat::Knockout
                            && $get('format') !== TournamentFormat::Knockout->value),
                    Select::make('pitches')->label('Terrains')->relationship('pitches', 'name')
                        ->multiple()->preload()->columnSpanFull(),
                ]),

                Section::make('Effectifs, points et matchs')->columns(4)->schema([
                    // RG3 : effectif autorisé par équipe.
                    TextInput::make('min_players')->label('Joueurs min.')->integer()->minValue(1)->maxValue(40)
                        ->default(11)->required(),
                    TextInput::make('max_players')->label('Joueurs max.')->integer()->minValue(1)->maxValue(40)
                        ->default(18)->required()->gte('min_players'),
                    // RG6 : barème paramétrable.
                    TextInput::make('points_win')->label('Points victoire')->integer()->minValue(0)->default(3)->required(),
                    TextInput::make('points_draw')->label('Points nul')->integer()->minValue(0)->default(1)->required(),
                    TextInput::make('points_loss')->label('Points défaite')->integer()->minValue(0)->default(0)->required(),
                    TextInput::make('match_duration')->label('Durée d\'un match (min)')->integer()->minValue(20)->maxValue(180)
                        ->default(60)->required()->helperText('Créneau réservé, pause comprise (RG5).'),
                    TextInput::make('qualifiers_per_group')->label('Qualifiés par poule')->integer()->minValue(1)->maxValue(8)
                        ->default(2)->required()
                        ->visible(fn (Get $get) => in_array($get('format'), [TournamentFormat::GroupsThenKnockout, TournamentFormat::GroupsThenKnockout->value], true))
                        ->helperText('Le tableau final doit réunir 2, 4, 8 ou 16 équipes.'),
                ]),

                Section::make('Règlement')->collapsed()->schema([
                    Textarea::make('rules')->label('')->rows(6)->placeholder('Règlement du tournoi (facultatif)'),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('name')->label('Tournoi')->searchable()->sortable()
                    ->description(fn (Tournament $record) => $record->category?->getLabel()),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('format')->label('Format')->toggleable(),
                TextColumn::make('starts_on')->label('Dates')->sortable()
                    ->formatStateUsing(fn (Tournament $record) => $record->starts_on->format('d/m/Y').' → '.$record->ends_on->format('d/m/Y')),
                TextColumn::make('registrations_count')->label('Équipes')->counts('registrations'),
                TextColumn::make('winner.name')->label('Vainqueur')->icon('heroicon-o-trophy')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(TournamentStatus::class),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            RegistrationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTournaments::route('/'),
            'create' => CreateTournament::route('/create'),
            'edit' => EditTournament::route('/{record}/edit'),
            'games' => ManageTournamentGames::route('/{record}/matchs'),
            'standings' => TournamentStandings::route('/{record}/classement'),
        ];
    }
}
