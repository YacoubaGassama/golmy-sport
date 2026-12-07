<?php

namespace App\Filament\Resources\Players\Schemas;

use App\Enums\PlayerCategory;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlayerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identité')
                    ->columns(2)
                    ->schema([
                        TextInput::make('last_name')->label('Nom')->required()->maxLength(80),
                        TextInput::make('first_name')->label('Prénom')->required()->maxLength(80),
                        DatePicker::make('birth_date')->label('Date de naissance')
                            ->native(false)->displayFormat('d/m/Y')
                            ->maxDate(today())->minDate(today()->subYears(70)),
                        Select::make('category')->label('Catégorie')
                            ->options(PlayerCategory::class)->default(PlayerCategory::Seniors)->required(),
                        TextInput::make('phone')->label('Téléphone')->tel()->maxLength(30)
                            ->helperText('Visible seulement par les administrateurs (RG10).'),
                        TextInput::make('neighborhood')->label('Quartier')->maxLength(80),
                    ]),

                Section::make('Photo')
                    ->columns(2)
                    ->schema([
                        // §13 : 2 Mo maximum, recadrée automatiquement en carré de 400 px.
                        FileUpload::make('photo_path')->label('Photo')
                            ->image()->disk('public')->directory('players')->visibility('public')
                            ->maxSize(2048)
                            ->imageAspectRatio('1:1')->automaticallyCropImagesToAspectRatio()
                            ->automaticallyResizeImagesToWidth('400')->automaticallyResizeImagesToHeight('400'),
                        Toggle::make('photo_consent')->label('Consentement à la publication de la photo')
                            ->helperText("Accord du joueur, ou de ses parents s'il est mineur. Sans accord, la photo n'est jamais montrée au public."),
                    ]),

                // RG1 : cette case n'apparaît que si un doublon possible a été détecté à l'enregistrement.
                Checkbox::make('confirm_not_duplicate')
                    ->label("J'ai vérifié : ce n'est pas le même joueur, je veux enregistrer cette fiche.")
                    ->dehydrated(false)
                    ->visible(fn ($livewire) => filled($livewire->duplicates ?? null))
                    ->columnSpanFull(),
            ]);
    }
}
