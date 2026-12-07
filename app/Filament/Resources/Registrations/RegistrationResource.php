<?php

namespace App\Filament\Resources\Registrations;

use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\RelationManagers\RosterEntriesRelationManager;
use App\Models\Registration;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Effectif d'une équipe pour un tournoi (CU-A3) : joueurs et capitaine.
 * On y arrive depuis l'onglet « Équipes inscrites » d'un tournoi ; pas d'entrée dans le menu.
 */
class RegistrationResource extends Resource
{
    protected static ?string $model = Registration::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'inscription';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->disabled(fn (?Registration $record) => $record?->tournament->isLocked() ?? false)
            ->components([
                Section::make()->schema([
                    // Le capitaine est choisi parmi l'effectif.
                    Select::make('captain_id')->label('Capitaine')
                        ->options(fn (?Registration $record) => $record
                            ? $record->rosterEntries()->with('player')->get()
                                ->mapWithKeys(fn ($e) => [$e->player_id => $e->player->full_name])->sort()
                            : [])
                        ->searchable()
                        ->helperText("Ajoutez d'abord les joueurs à l'effectif ci-dessous."),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RosterEntriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditRegistration::route('/{record}/edit'),
        ];
    }
}
