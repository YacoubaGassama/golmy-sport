<?php

namespace App\Services\Calendar;

use App\Enums\GamePhase;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Game;
use App\Models\Tournament;
use App\Services\Standings\StandingRow;
use App\Services\Standings\StandingsCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Phase finale (élimination directe) : premier tour à partir des qualifiés des poules, puis tours suivants.
 *
 * Le tableau compte 2, 4, 8 ou 16 équipes. Les vainqueurs des matchs 1 et 2 se rencontrent au tour suivant,
 * puis ceux des matchs 3 et 4, etc. Après les demi-finales : finale et match pour la 3e place.
 */
class KnockoutGenerator
{
    public function __construct(private readonly Tournament $tournament) {}

    /** Prochaine étape possible : « first » (tirer le tableau), « next » (tour suivant) ou null. */
    public function nextStep(): ?string
    {
        $t = $this->tournament;
        if ($t->status !== TournamentStatus::Ongoing || $t->format === TournamentFormat::Groups) {
            return null;
        }

        $knockout = $t->games()->where('phase', '!=', GamePhase::Group)->get();
        if ($knockout->isEmpty()) {
            if ($t->format !== TournamentFormat::GroupsThenKnockout) {
                return null;
            }
            $groupGames = $t->games()->where('phase', GamePhase::Group)->get();

            return $groupGames->isNotEmpty() && $groupGames->every->isFinished() ? 'first' : null;
        }

        $last = $this->lastPhaseGames($knockout);

        return $last->first()->phase->order() < GamePhase::Final->order() && $last->every->isFinished() ? 'next' : null;
    }

    /** Tire le premier tour du tableau à partir des classements de poule. */
    public function generateFirstRound(): int
    {
        if ($this->nextStep() !== 'first') {
            throw new BusinessRuleException('La phase finale ne peut être tirée qu\'une fois tous les matchs de poule terminés.');
        }

        $t = $this->tournament;
        $groups = (new StandingsCalculator($t))->groups();
        $perGroup = $t->qualifiers_per_group;

        // Qualifiés classés : tous les 1ers (du meilleur au moins bon), puis tous les 2es, etc.
        $seeds = collect(range(1, $perGroup))->flatMap(fn (int $rank) => $groups
            ->map(fn (Collection $rows, string $group) => ['row' => $rows->get($rank - 1), 'group' => $group])
            ->filter(fn ($q) => $q['row'] !== null)
            ->sort(fn ($a, $b) => $this->strength($b['row']) <=> $this->strength($a['row']))
            ->values())->values();

        $count = $seeds->count();
        if (GamePhase::forTeamCount($count) === null) {
            throw new BusinessRuleException("La phase finale doit réunir 2, 4, 8 ou 16 équipes ; il y en a {$count} ({$groups->count()} poules × {$perGroup} qualifiés). Modifiez le nombre de qualifiés par poule.");
        }

        // Meilleur contre moins bon (1 contre N, 2 contre N-1…), en évitant deux équipes de la même poule.
        $pairs = [];
        $top = $seeds->take($count / 2)->values();
        $bottom = $seeds->slice($count / 2)->reverse()->values();
        for ($i = 0; $i < $top->count(); $i++) {
            if ($top[$i]['group'] === $bottom[$i]['group']) {
                for ($j = $i + 1; $j < $bottom->count(); $j++) {
                    if ($top[$i]['group'] !== $bottom[$j]['group'] && $top[$j]['group'] !== $bottom[$i]['group']) {
                        [$bottom[$i], $bottom[$j]] = [$bottom[$j], $bottom[$i]];
                        break;
                    }
                }
            }
            $pairs[] = [$top[$i]['row']->team->id, $bottom[$i]['row']->team->id];
        }

        // Ordre du tableau : on écarte les têtes de série pour qu'elles ne se croisent qu'en finale.
        $teamIds = collect($this->bracketOrder(count($pairs)))->flatMap(fn (int $i) => $pairs[$i])->all();

        return DB::transaction(fn () => $this->createRound($teamIds, $this->settingsAfterLastGame()));
    }

    /** Tour suivant à partir des vainqueurs (et des perdants des demi-finales pour la 3e place). */
    public function generateNextRound(): int
    {
        if ($this->nextStep() !== 'next') {
            throw new BusinessRuleException('Le tour suivant ne peut être tiré qu\'une fois tous les matchs du tour en cours terminés.');
        }

        $t = $this->tournament;
        $last = $this->lastPhaseGames($t->games()->where('phase', '!=', GamePhase::Group)->get());
        $winners = $last->map->winnerTeamId()->all();

        return DB::transaction(function () use ($last, $winners) {
            $settings = $this->settingsAfterLastGame();

            if ($last->first()->phase === GamePhase::SemiFinal) {
                $losers = $last->map->loserTeamId()->all();

                return (new CalendarGenerator($this->tournament))->schedule([
                    ['home_team_id' => $losers[0], 'away_team_id' => $losers[1], 'phase' => GamePhase::ThirdPlace, 'round' => 1, 'bracket_position' => 1],
                    ['home_team_id' => $winners[0], 'away_team_id' => $winners[1], 'phase' => GamePhase::Final, 'round' => 2, 'bracket_position' => 1],
                ], $settings);
            }

            return $this->createRound($winners, $settings);
        });
    }

    /**
     * Crée un tour du tableau : les équipes sont prises deux par deux, dans l'ordre donné.
     *
     * @param  list<int>  $teamIds
     */
    public function createRound(array $teamIds, ScheduleSettings $settings): int
    {
        $phase = GamePhase::forTeamCount(count($teamIds));
        if ($phase === null) {
            throw new BusinessRuleException('Un tournoi à élimination directe doit réunir 2, 4, 8 ou 16 équipes ; il y en a '.count($teamIds).'.');
        }

        $pairings = collect($teamIds)->chunk(2)->values()->map(fn (Collection $pair, int $i) => [
            'home_team_id' => $pair->first(), 'away_team_id' => $pair->last(),
            'phase' => $phase, 'round' => 1, 'bracket_position' => $i + 1,
        ])->all();

        return (new CalendarGenerator($this->tournament))->schedule($pairings, $settings);
    }

    /** Matchs de la phase la plus avancée, dans l'ordre du tableau (petite finale exclue). */
    private function lastPhaseGames(Collection $knockout): Collection
    {
        $max = $knockout->max(fn (Game $g) => $g->phase->order());

        return $knockout->filter(fn (Game $g) => $g->phase->order() === $max && $g->phase !== GamePhase::ThirdPlace)
            ->sortBy('bracket_position')->values();
    }

    /** Les matchs du nouveau tour se jouent au plus tôt le lendemain du dernier match programmé. */
    private function settingsAfterLastGame(): ScheduleSettings
    {
        $t = $this->tournament;
        if (! $t->schedule_settings) {
            throw new BusinessRuleException('Générez d\'abord le calendrier des poules.');
        }
        $settings = ScheduleSettings::fromArray($t->schedule_settings);
        $last = $t->games()->max('scheduled_at');
        $from = $last ? Carbon::parse($last)->addDay() : $settings->startDate;

        return $settings->startingFrom($from->max(today()));
    }

    /** Force d'un qualifié pour le classer parmi ceux de même rang : points, différence de buts, buts marqués. */
    private function strength(StandingRow $row): array
    {
        return [$row->points, $row->goalDifference(), $row->goalsFor];
    }

    /**
     * Ordre des matchs dans le tableau pour que les têtes de série 1 et 2 ne puissent se rencontrer qu'en finale.
     * Ex. 4 matchs (quarts) : [0, 3, 1, 2] → le vainqueur de 1-8 rencontre celui de 4-5, celui de 2-7 rencontre celui de 3-6.
     *
     * @return list<int>
     */
    private function bracketOrder(int $games): array
    {
        $order = [0];
        while (count($order) < $games) {
            $size = count($order) * 2;
            $order = collect($order)->flatMap(fn (int $i) => [$i, $size - 1 - $i])->all();
        }

        return $order;
    }
}
