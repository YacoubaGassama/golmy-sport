<?php

namespace App\Services\Standings;

use App\Enums\GamePhase;
use App\Models\Game;
use App\Models\Registration;
use App\Models\Tournament;
use Illuminate\Support\Collection;

/**
 * Classements des poules, recalculés à partir des matchs terminés (rien n'est stocké : toujours à jour).
 *
 * RG6 : points selon le barème du tournoi (3 / 1 / 0 par défaut).
 * RG7 : départage par points, puis différence de buts, puis buts marqués, puis confrontation directe
 *       (points, puis différence de buts entre les équipes à égalité), puis ordre alphabétique.
 */
class StandingsCalculator
{
    public function __construct(private readonly Tournament $tournament) {}

    /**
     * @return Collection<string, Collection<int, StandingRow>> poule (« » si pas de poule) → lignes classées
     */
    public function groups(): Collection
    {
        $t = $this->tournament;

        $games = $t->games()->where('phase', GamePhase::Group)->whereIn('status', ['played', 'forfeit'])->get();

        return $t->registrations()->with('team')->get()
            ->groupBy(fn (Registration $r) => $r->group_name ?? '')
            ->sortKeys()
            ->map(function (Collection $registrations, string $group) use ($games) {
                $rows = $registrations->mapWithKeys(fn (Registration $r) => [$r->team_id => new StandingRow($r->team)]);
                $groupGames = $games->filter(fn (Game $g) => ($g->group_name ?? '') === $group);

                return $this->rank($rows, $groupGames);
            });
    }

    /** Équipes qualifiées d'une poule pour la phase finale (les N premières). */
    public function qualified(string $group, int $count): Collection
    {
        return ($this->groups()->get($group) ?? collect())->take($count);
    }

    /**
     * @param  Collection<int, StandingRow>  $rows  indexées par équipe
     * @param  Collection<int, Game>  $games
     * @return Collection<int, StandingRow>
     */
    private function rank(Collection $rows, Collection $games): Collection
    {
        $this->accumulate($rows, $games);

        // Tri principal : points, différence de buts, buts marqués.
        $key = fn (StandingRow $r) => [$r->points, $r->goalDifference(), $r->goalsFor];
        $sorted = $rows->values()->sort(fn ($a, $b) => $key($b) <=> $key($a))->values();

        // Confrontation directe entre les équipes encore à égalité.
        $ranked = $sorted->groupBy(fn (StandingRow $r) => implode(':', $key($r)), preserveKeys: false)
            ->flatMap(fn (Collection $tied) => $tied->count() > 1 ? $this->headToHead($tied, $games) : $tied)
            ->values();

        $ranked->each(fn (StandingRow $r, int $i) => $r->rank = $i + 1);

        return $ranked;
    }

    private function accumulate(Collection $rows, Collection $games): void
    {
        $t = $this->tournament;

        foreach ($games as $game) {
            $home = $rows->get($game->home_team_id);
            $away = $rows->get($game->away_team_id);
            if (! $home || ! $away) {
                continue; // équipe désinscrite entre-temps
            }

            foreach ([[$home, $game->home_score, $game->away_score], [$away, $game->away_score, $game->home_score]] as [$row, $for, $against]) {
                $row->played++;
                $row->goalsFor += $for;
                $row->goalsAgainst += $against;
                if ($for > $against) {
                    $row->won++;
                    $row->points += $t->points_win;
                } elseif ($for === $against) {
                    $row->drawn++;
                    $row->points += $t->points_draw;
                } else {
                    $row->lost++;
                    $row->points += $t->points_loss;
                }
            }
        }
    }

    /**
     * Mini-classement limité aux matchs entre les équipes à égalité.
     *
     * @param  Collection<int, StandingRow>  $tied
     */
    private function headToHead(Collection $tied, Collection $games): Collection
    {
        $ids = $tied->map(fn (StandingRow $r) => $r->team->id)->all();
        $mini = $tied->mapWithKeys(fn (StandingRow $r) => [$r->team->id => new StandingRow($r->team)]);
        $this->accumulate($mini, $games->filter(fn (Game $g) => in_array($g->home_team_id, $ids, true) && in_array($g->away_team_id, $ids, true)));

        return $tied->sort(function (StandingRow $a, StandingRow $b) use ($mini) {
            $ma = $mini[$a->team->id];
            $mb = $mini[$b->team->id];

            return [$mb->points, $mb->goalDifference()] <=> [$ma->points, $ma->goalDifference()]
                ?: strcmp($a->team->name, $b->team->name);
        })->values();
    }
}
