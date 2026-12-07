<?php

namespace App\Filament\Resources\Players\Tables;

use App\Enums\PlayerCategory;
use App\Models\Player;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlayersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('last_name')
            ->columns([
                ImageColumn::make('photo_path')->label('')->disk('public')->circular(),
                TextColumn::make('full_name')->label('Joueur')
                    ->searchable(['last_name', 'first_name'])
                    ->sortable(['last_name', 'first_name'])
                    ->description(fn (Player $record) => $record->archived_at ? 'Archivé' : null),
                TextColumn::make('category')->label('Catégorie')->badge()->sortable(),
                TextColumn::make('birth_date')->label('Naissance')->date('d/m/Y')->sortable()->toggleable(),
                TextColumn::make('phone')->label('Téléphone')->searchable()->toggleable(),
                TextColumn::make('neighborhood')->label('Quartier')->searchable()->toggleable(),
                TextColumn::make('roster_entries_count')->label('Tournois')->counts('rosterEntries')->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')->label('Catégorie')->options(PlayerCategory::class),
                // Par défaut, on ne montre que les joueurs actifs.
                TernaryFilter::make('archived')->label('Fiches')
                    ->placeholder('Toutes')->trueLabel('Archivées')->falseLabel('Actives')
                    ->default(false)
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('archived_at'),
                        false: fn (Builder $query) => $query->whereNull('archived_at'),
                        blank: fn (Builder $query) => $query,
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                self::archiveAction(),
                self::restoreAction(),
            ]);
    }

    /** CU-A2 : archiver plutôt que supprimer, pour garder l'historique. */
    public static function archiveAction(): Action
    {
        return Action::make('archive')->label('Archiver')
            ->icon(Heroicon::OutlinedArchiveBox)->color('gray')
            ->visible(fn (Player $record) => $record->archived_at === null)
            ->requiresConfirmation()
            ->modalDescription("Le joueur n'apparaîtra plus dans les listes de saisie. Son historique est conservé.")
            ->action(function (Player $record) {
                $record->update(['archived_at' => now()]);
                Notification::make()->title('Joueur archivé')->success()->send();
            });
    }

    public static function restoreAction(): Action
    {
        return Action::make('unarchive')->label('Réactiver')
            ->icon(Heroicon::OutlinedArrowUturnLeft)->color('success')
            ->visible(fn (Player $record) => $record->archived_at !== null)
            ->action(function (Player $record) {
                $record->update(['archived_at' => null]);
                Notification::make()->title('Joueur réactivé')->success()->send();
            });
    }

    /** Une fiche ne se supprime que si elle n'a servi nulle part. */
    public static function canBeDeleted(Player $player): bool
    {
        return ! $player->rosterEntries()->exists() && ! $player->licenses()->exists();
    }
}
