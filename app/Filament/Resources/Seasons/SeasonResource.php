<?php

namespace App\Filament\Resources\Seasons;

use App\Filament\Resources\Seasons\Pages\CreateSeason;
use App\Filament\Resources\Seasons\Pages\EditSeason;
use App\Filament\Resources\Seasons\Pages\ListSeasons;
use App\Models\Season;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Saisons sportives : une licence est valable une saison (RG12).
 */
class SeasonResource extends Resource
{
    protected static ?string $model = Season::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Joueurs';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'saison';

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                TextInput::make('label')->label('Libellé')->placeholder('2026-2027')
                    ->required()->maxLength(20)->unique(ignoreRecord: true),
                DatePicker::make('starts_on')->label('Début')->native(false)->displayFormat('d/m/Y')->required(),
                DatePicker::make('ends_on')->label('Fin')->native(false)->displayFormat('d/m/Y')->required()
                    ->after('starts_on'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('label')->label('Saison')->searchable(),
                TextColumn::make('starts_on')->label('Début')->date('d/m/Y')->sortable(),
                TextColumn::make('ends_on')->label('Fin')->date('d/m/Y')->sortable(),
                IconColumn::make('is_current')->label('En cours')->boolean()
                    ->state(fn (Season $record) => today()->between($record->starts_on, $record->ends_on)),
                TextColumn::make('licenses_count')->label('Licences')->counts('licenses'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeasons::route('/'),
            'create' => CreateSeason::route('/create'),
            'edit' => EditSeason::route('/{record}/edit'),
        ];
    }
}
