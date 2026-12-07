<?php

namespace Tests\Feature;

use App\Enums\GamePhase;
use App\Enums\GameStatus;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Game;
use App\Models\Tournament;
use App\Services\Calendar\CalendarGenerator;
use App\Services\Calendar\KnockoutGenerator;
use App\Services\Standings\StandingsCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTournaments;
use Tests\TestCase;

/**
 * CU-A7 (scores, forfaits), RG6–RG8 (points, départage, forfait), phase finale et CU-A8 (clôture).
 */
class ResultsAndStandingsTest extends TestCase
{
    use BuildsTournaments, RefreshDatabase;

    private int $minute = 0;

    /** Crée un match de poule déjà programmé, à un créneau unique. */
    private function game(Tournament $t, string $home, string $away, string $group = 'A', array $attrs = []): Game
    {
        return Game::create($attrs + [
            'tournament_id' => $t->id, 'home_team_id' => $this->team($home)->id, 'away_team_id' => $this->team($away)->id,
            'phase' => GamePhase::Group, 'group_name' => $group, 'round' => 1,
            'scheduled_at' => now()->subDays(10)->addHours($this->minute += 2),
        ]);
    }

    private function play(Tournament $t, string $home, string $away, int $h, int $a, string $group = 'A'): Game
    {
        $g = $this->game($t, $home, $away, $group);
        $g->recordScore($h, $a);

        return $g;
    }

    private function table(Tournament $t, string $group = 'A'): array
    {
        return (new StandingsCalculator($t))->groups()[$group]
            ->map(fn ($r) => [$r->team->name, $r->played, $r->won, $r->drawn, $r->lost, $r->goalsFor, $r->goalsAgainst, $r->points])
            ->all();
    }

    public function test_standings_points_and_goals(): void
    {
        $t = $this->makeTournament(['A' => ['Lions', 'Aigles', 'Requins']], status: TournamentStatus::Ongoing);
        $this->play($t, 'Lions', 'Aigles', 2, 0);
        $this->play($t, 'Aigles', 'Requins', 1, 1);
        $this->play($t, 'Requins', 'Lions', 0, 3);

        $this->assertSame([
            ['Lions', 2, 2, 0, 0, 5, 0, 6],
            // À égalité de points, Aigles (-2) passe devant Requins (-3) à la différence de buts.
            ['Aigles', 2, 0, 1, 1, 1, 3, 1],
            ['Requins', 2, 0, 1, 1, 1, 4, 1],
        ], $this->table($t));
    }

    public function test_rg6_points_scale_is_configurable(): void
    {
        $t = $this->makeTournament(['A' => ['Lions', 'Aigles']], ['points_win' => 2, 'points_draw' => 1, 'points_loss' => 0], status: TournamentStatus::Ongoing);
        $this->play($t, 'Lions', 'Aigles', 1, 0);

        $this->assertSame(2, $this->table($t)[0][7]);
    }

    public function test_rg7_head_to_head_breaks_full_tie(): void
    {
        // Zèbres et Aigles : 4 points, 2 buts pour, 2 contre. Zèbres a gagné leur confrontation directe,
        // donc passe devant malgré l'ordre alphabétique.
        $t = $this->makeTournament(['A' => ['Zèbres', 'Aigles', 'Cobras', 'Dauphins']], status: TournamentStatus::Ongoing);
        $this->play($t, 'Zèbres', 'Aigles', 1, 0);
        $this->play($t, 'Cobras', 'Zèbres', 1, 0);
        $this->play($t, 'Zèbres', 'Dauphins', 1, 1);
        $this->play($t, 'Aigles', 'Cobras', 1, 0);
        $this->play($t, 'Aigles', 'Dauphins', 1, 1);
        $this->play($t, 'Cobras', 'Dauphins', 0, 0);

        $this->assertSame(['Zèbres', 'Aigles', 'Cobras', 'Dauphins'], array_column($this->table($t), 0));
    }

    public function test_rg7_goal_difference_before_head_to_head(): void
    {
        // Est bat Ouest, mais Ouest a une meilleure différence de buts : Ouest devant.
        $t = $this->makeTournament(['C' => ['Ouest', 'Est', 'Nord']], status: TournamentStatus::Ongoing);
        $this->play($t, 'Ouest', 'Est', 0, 1, 'C');
        $this->play($t, 'Ouest', 'Nord', 3, 0, 'C');
        $this->play($t, 'Est', 'Nord', 0, 2, 'C');

        $this->assertSame(['Ouest', 'Nord', 'Est'], array_column($this->table($t, 'C'), 0));
    }

    public function test_rg7_perfect_circle_falls_back_to_alphabetical_order(): void
    {
        // Chacun bat un autre 2-1 : égalité parfaite, y compris en confrontation directe.
        $t = $this->makeTournament(['B' => ['Rouges', 'Bleus', 'Verts']], status: TournamentStatus::Ongoing);
        $this->play($t, 'Bleus', 'Rouges', 2, 1, 'B');
        $this->play($t, 'Rouges', 'Verts', 2, 1, 'B');
        $this->play($t, 'Verts', 'Bleus', 2, 1, 'B');

        $this->assertSame(['Bleus', 'Rouges', 'Verts'], array_column($this->table($t, 'B'), 0));
    }

    public function test_rg8_forfeit_counts_as_3_0_defeat(): void
    {
        $t = $this->makeTournament(['A' => ['Lions', 'Aigles']], status: TournamentStatus::Ongoing);
        $g = $this->game($t, 'Lions', 'Aigles');
        $g->recordForfeit($this->team('Lions')->id);

        $g->refresh();
        $this->assertSame(GameStatus::Forfeit, $g->status);
        $this->assertSame([0, 3], [$g->home_score, $g->away_score]);
        $this->assertSame($this->team('Aigles')->id, $g->winnerTeamId());
        $this->assertSame(['Aigles', 1, 1, 0, 0, 3, 0, 3], $this->table($t)[0]);
    }

    public function test_scores_only_while_tournament_ongoing(): void
    {
        $t = $this->makeTournament(['A' => ['Lions', 'Aigles']]);
        $g = $this->game($t, 'Lions', 'Aigles');

        $this->expectExceptionMessage('En cours');
        $g->recordScore(1, 0);
    }

    public function test_knockout_draw_requires_penalties(): void
    {
        $t = $this->makeTournament(4, ['format' => TournamentFormat::Knockout, 'groups_count' => null], status: TournamentStatus::Ongoing);
        $g = $this->game($t, 'Équipe 1', 'Équipe 2', '', ['phase' => GamePhase::SemiFinal, 'group_name' => null]);

        try {
            $g->recordScore(1, 1);
            $this->fail('Nul accepté en phase finale.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('tirs au but', $e->getMessage());
        }

        $g->recordScore(1, 1, 5, 4);
        $this->assertSame($this->team('Équipe 1')->id, $g->fresh()->winnerTeamId());
    }

    public function test_full_tournament_from_groups_to_final_and_closing(): void
    {
        $t = $this->makeTournament(['A' => ['A1', 'A2', 'A3', 'A4'], 'B' => ['B1', 'B2', 'B3', 'B4']], status: TournamentStatus::Ongoing);
        // Calendrier des poules, puis résultats : l'équipe au plus petit numéro gagne toujours (A1 > A2 > A3 > A4).
        (new CalendarGenerator($t))->generate($this->settings(now()->subMonths(3)->toDateString()));
        $knockout = new KnockoutGenerator($t);
        $this->assertNull($knockout->nextStep());

        foreach ($t->games()->with(['homeTeam', 'awayTeam'])->get() as $g) {
            $homeWins = $g->homeTeam->name < $g->awayTeam->name;
            $g->recordScore($homeWins ? 2 : 0, $homeWins ? 0 : 2);
        }

        // Phase finale : demi-finales croisées 1A–2B et 1B–2A.
        $this->assertSame('first', $knockout->nextStep());
        $this->assertSame(2, $knockout->generateFirstRound());
        $semis = $t->games()->where('phase', GamePhase::SemiFinal)->orderBy('bracket_position')->with(['homeTeam', 'awayTeam'])->get();
        $pairs = $semis->map(fn ($g) => collect([$g->homeTeam->name, $g->awayTeam->name])->sort()->implode('-'))->sort()->values()->all();
        $this->assertSame(['A1-B2', 'A2-B1'], $pairs);

        // Les résultats de poule sont figés.
        try {
            $t->games()->where('phase', GamePhase::Group)->first()->recordScore(0, 0);
            $this->fail('Résultat de poule modifié après le tirage.');
        } catch (BusinessRuleException) {
        }

        // A1 et B1 gagnent leur demi-finale (B1 aux tirs au but).
        foreach ($semis as $g) {
            $a1Home = in_array($g->homeTeam->name, ['A1', 'B1'], true);
            $g->homeTeam->name === 'B1' || $g->awayTeam->name === 'B1'
                ? $g->recordScore(1, 1, $a1Home ? 4 : 2, $a1Home ? 2 : 4)
                : $g->recordScore($a1Home ? 3 : 0, $a1Home ? 0 : 3);
        }

        $this->assertSame('next', $knockout->nextStep());
        $this->assertSame(2, $knockout->generateNextRound()); // finale + 3e place
        $final = $t->games()->where('phase', GamePhase::Final)->with(['homeTeam', 'awayTeam'])->first();
        $third = $t->games()->where('phase', GamePhase::ThirdPlace)->with(['homeTeam', 'awayTeam'])->first();
        $this->assertEqualsCanonicalizing(['A1', 'B1'], [$final->homeTeam->name, $final->awayTeam->name]);
        $this->assertEqualsCanonicalizing(['A2', 'B2'], [$third->homeTeam->name, $third->awayTeam->name]);
        $this->assertTrue($final->scheduled_at->gt($semis->max('scheduled_at')));

        // Clôture impossible tant que des matchs restent à jouer.
        try {
            $t->transitionTo(TournamentStatus::Closed);
            $this->fail('Clôture acceptée avec des matchs non joués.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('restant', $e->getMessage());
        }

        $final->recordScore($final->homeTeam->name === 'B1' ? 2 : 1, $final->homeTeam->name === 'B1' ? 1 : 2);
        $third->recordForfeit($third->home_team_id);
        $this->assertNull($knockout->nextStep());

        $t->transitionTo(TournamentStatus::Closed);
        $this->assertSame('B1', $t->fresh()->winner->name);
    }

    public function test_championship_winner_is_group_leader(): void
    {
        $t = $this->makeTournament(['A' => ['Lions', 'Aigles']], ['format' => TournamentFormat::Groups], status: TournamentStatus::Ongoing);
        $this->play($t, 'Lions', 'Aigles', 0, 2);

        $t->transitionTo(TournamentStatus::Closed);
        $this->assertSame('Aigles', $t->fresh()->winner->name);
    }

    public function test_first_round_requires_power_of_two_qualifiers(): void
    {
        $t = $this->makeTournament(['A' => ['A1', 'A2', 'A3'], 'B' => ['B1', 'B2', 'B3'], 'C' => ['C1', 'C2', 'C3']], status: TournamentStatus::Ongoing);
        (new CalendarGenerator($t))->generate($this->settings(now()->subMonths(3)->toDateString()));
        $t->games()->get()->each->recordScore(1, 0);

        $this->expectExceptionMessage('2, 4, 8 ou 16');
        (new KnockoutGenerator($t))->generateFirstRound(); // 3 poules × 2 = 6
    }
}
