<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * CU-A9 : gérer les administrateurs (membres de la commission qui se connectent).
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $modelLabel = 'administrateur';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->label('Nom complet')->required()->maxLength(120),
                TextInput::make('email')->label('E-mail (identifiant)')->email()->required()
                    ->maxLength(150)->unique(ignoreRecord: true),
                TextInput::make('phone')->label('Téléphone')->tel()->maxLength(30),
                // Obligatoire à la création ; à la modification, laisser vide pour garder l'actuel.
                TextInput::make('password')->label('Mot de passe')->password()->revealable()
                    ->rule(Password::min(10)->letters()->numbers())
                    ->required(fn ($livewire) => $livewire instanceof CreateRecord)
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn ($livewire) => $livewire instanceof CreateRecord
                        ? '10 caractères minimum, avec des lettres et des chiffres.'
                        : 'Laisser vide pour ne pas le changer.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('phone')->label('Téléphone'),
                TextColumn::make('created_at')->label('Depuis le')->date('d/m/Y')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // On ne peut pas retirer son propre accès.
                DeleteAction::make()->label('Retirer')->hidden(fn (User $record) => $record->is(auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
