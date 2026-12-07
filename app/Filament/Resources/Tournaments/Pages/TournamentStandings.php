<?php

namespace App\Filament\Resources\Tournaments\Pages;

use App\Enums\GamePhase;
use App\Enums\TournamentFormat;
use App\Filament\Resources\Tournaments\TournamentResource;
use App\Models\Game;
use App\Services\Standings\StandingsCalculator;
use BackedEnum;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Onglet « Classement » : tableaux de poule (RG6, RG7) et tableau final.
 * Recalculé à chaque affichage à partir des résultats.
 */
class TournamentStandings extends Page
{
    use InteractsWithRecord;

    protected static string $resource = TournamentResource::class;

    protected string $view = 'filament.tournaments.standings';

    protected static ?string $navigationLabel = 'Classement';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return 'Classement — '.$this->record->name;
    }

    public function getBreadcrumb(): string
    {
        return 'Classement';
    }

    protected function getViewData(): array
    {
        $t = $this->record;

        // Phase finale, tour par tour (la petite finale juste avant la finale).
        $knockout = $t->games()->where('phase', '!=', GamePhase::Group)->with(['homeTeam', 'awayTeam'])->get()
            ->sortBy(fn (Game $g) => sprintf('%d-%d-%02d', $g->phase->order(), $g->phase === GamePhase::Final, $g->bracket_position))
            ->groupBy(fn (Game $g) => $g->phase->getLabel());

        return [
            'tournament' => $t->loadMissing('winner'),
            'groups' => $t->format === TournamentFormat::Knockout ? collect() : (new StandingsCalculator($t))->groups(),
            'qualifiers' => $t->format === TournamentFormat::GroupsThenKnockout ? $t->qualifiers_per_group : 0,
            'knockout' => $knockout,
        ];
    }

    /** Score affiché dans le tableau final (ou date du match s'il n'est pas joué). */
    public static function scoreLine(Game $game): string
    {
        if (! $game->isFinished()) {
            return $game->scheduled_at?->format('d/m H:i') ?? '–';
        }

        return "{$game->home_score} – {$game->away_score}".($game->home_penalties !== null ? " (tab {$game->home_penalties}-{$game->away_penalties})" : '');
    }
}
