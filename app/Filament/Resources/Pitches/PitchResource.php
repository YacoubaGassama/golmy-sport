<?php

namespace App\Filament\Resources\Pitches;

use App\Filament\Resources\Pitches\Pages\CreatePitch;
use App\Filament\Resources\Pitches\Pages\EditPitch;
use App\Filament\Resources\Pitches\Pages\ListPitches;
use App\Models\Pitch;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Terrains utilisés pour programmer les matchs (RG5).
 */
class PitchResource extends Resource
{
    protected static ?string $model = Pitch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Compétitions';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'terrain';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->label('Nom')->required()->maxLength(80)->unique(ignoreRecord: true),
                TextInput::make('location')->label('Lieu')->maxLength(150),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Terrain')->searchable()->sortable(),
                TextColumn::make('location')->label('Lieu')->searchable(),
                TextColumn::make('games_count')->label('Matchs')->counts('games'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPitches::route('/'),
            'create' => CreatePitch::route('/create'),
            'edit' => EditPitch::route('/{record}/edit'),
        ];
    }
}
