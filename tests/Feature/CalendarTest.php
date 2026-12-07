<?php

namespace Tests\Feature;

use App\Enums\GamePhase;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Game;
use App\Models\Pitch;
use App\Services\Calendar\CalendarGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTournaments;
use Tests\TestCase;

/**
 * CU-A6 : génération du calendrier et RG5.
 */
class CalendarTest extends TestCase
{
    use BuildsTournaments, RefreshDatabase;

    public function test_generates_all_group_games_without_conflicts(): void
    {
        $t = $this->makeTournament(['A' => ['A1', 'A2', 'A3', 'A4'], 'B' => ['B1', 'B2', 'B3', 'B4']]);

        $count = (new CalendarGenerator($t))->generate($this->settings());

        $this->assertSame(12, $count); // 2 poules × 6 matchs
        $games = $t->games()->get();

        // Chaque match se joue dans sa poule, sur un samedi ou un dimanche, à un horaire prévu.
        foreach ($games as $g) {
            $this->assertSame(GamePhase::Group, $g->phase);
            $this->assertContains($g->scheduled_at->dayOfWeekIso, [6, 7]);
            $this->assertContains($g->scheduled_at->format('H:i'), ['16:00', '17:30']);
        }

        // RG5 : pas deux matchs sur le même terrain au même créneau.
        $this->assertSame($games->count(), $games->unique(fn ($g) => $g->pitch_id.'@'.$g->scheduled_at)->count());

        // Une équipe joue au plus une fois par jour.
        $perTeamDay = $games->flatMap(fn ($g) => [
            $g->home_team_id.'@'.$g->scheduled_at->toDateString(),
            $g->away_team_id.'@'.$g->scheduled_at->toDateString(),
        ]);
        $this->assertSame($perTeamDay->count(), $perTeamDay->unique()->count());

        $this->assertSame(['days' => [6, 7], 'start_date' => '2027-01-02', 'times' => ['16:00', '17:30']], collect($t->fresh()->schedule_settings)->sortKeys()->all());
    }

    public function test_teams_without_group_are_distributed(): void
    {
        $t = $this->makeTournament(6, ['groups_count' => 2]);

        (new CalendarGenerator($t))->generate($this->settings());

        $this->assertSame([3, 3], $t->registrations()->get()->countBy('group_name')->sort()->values()->all());
        $this->assertSame(6, $t->games()->count()); // 2 poules de 3 → 3 matchs chacune
    }

    public function test_pitch_shared_with_another_tournament_is_respected(): void
    {
        $first = $this->makeTournament(['A' => ['A1', 'A2']], pitches: 1);
        (new CalendarGenerator($first))->generate($this->settings());
        $taken = $first->games()->first();

        // Second tournoi sur le même terrain : il ne peut pas prendre le même créneau.
        $second = $this->makeTournament(['A' => ['X1', 'X2']], ['name' => 'Autre'], pitches: 0);
        $second->pitches()->attach($taken->pitch_id);
        (new CalendarGenerator($second))->generate($this->settings());

        $this->assertNotEquals($taken->scheduled_at, $second->games()->first()->scheduled_at);
    }

    public function test_requires_closed_registrations_pitches_and_enough_slots(): void
    {
        $open = $this->makeTournament(4, status: TournamentStatus::RegistrationOpen);
        try {
            (new CalendarGenerator($open))->generate($this->settings());
            $this->fail('Calendrier généré avec des inscriptions ouvertes.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('inscriptions', $e->getMessage());
        }

        $noPitch = $this->makeTournament(4, ['name' => 'Sans terrain'], pitches: 0);
        $this->expectExceptionMessage('terrain');
        (new CalendarGenerator($noPitch))->generate($this->settings());
    }

    public function test_cannot_regenerate_once_results_exist(): void
    {
        $t = $this->makeTournament(['A' => ['A1', 'A2', 'A3']], status: TournamentStatus::Ongoing);
        (new CalendarGenerator($t))->generate($this->settings());
        $t->games()->first()->recordScore(1, 0);

        $this->expectExceptionMessage('résultats sont déjà saisis');
        (new CalendarGenerator($t))->generate($this->settings());
    }

    public function test_moving_a_game_checks_rg5(): void
    {
        $t = $this->makeTournament(['A' => ['A1', 'A2', 'A3', 'A4']], pitches: 2);
        (new CalendarGenerator($t))->generate($this->settings(times: ['16:00']));
        [$g1, $g2] = $t->games()->orderBy('scheduled_at')->orderBy('pitch_id')->take(2)->get()->all();

        // Même terrain, créneau qui chevauche (30 min plus tard, match de 60 min) : refusé.
        try {
            $g2->update(['pitch_id' => $g1->pitch_id, 'scheduled_at' => $g1->scheduled_at->copy()->addMinutes(30)]);
            $this->fail('Chevauchement de terrain accepté.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('déjà occupé', $e->getMessage());
        }

        // Une équipe déjà occupée à cette heure, sur un autre terrain : refusé aussi.
        $later = $t->games()->where('id', '!=', $g1->id)
            ->where(fn ($q) => $q->whereIn('home_team_id', [$g1->home_team_id, $g1->away_team_id])->orWhereIn('away_team_id', [$g1->home_team_id, $g1->away_team_id]))
            ->first();
        // Terrain libre, pour que seul le conflit d'équipe soit en cause.
        $otherPitch = Pitch::create(['name' => 'Terrain libre']);
        $t->pitches()->attach($otherPitch->id);
        try {
            $later->update(['pitch_id' => $otherPitch->id, 'scheduled_at' => $g1->scheduled_at]);
            $this->fail('Équipe programmée deux fois au même créneau.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('équipes joue déjà', $e->getMessage());
        }

        // Créneau libre : accepté.
        $g2->update(['scheduled_at' => $g1->scheduled_at->copy()->addDays(30)]);
        $this->assertTrue($g2->fresh()->scheduled_at->eq($g1->scheduled_at->copy()->addDays(30)));
    }

    public function test_knockout_only_tournament_starts_with_bracket(): void
    {
        $t = $this->makeTournament(8, ['format' => TournamentFormat::Knockout, 'groups_count' => null]);

        $this->assertSame(4, (new CalendarGenerator($t))->generate($this->settings()));
        $this->assertSame([GamePhase::QuarterFinal], $t->games()->get()->pluck('phase')->unique()->values()->all());
        $this->assertEquals([1, 2, 3, 4], $t->games()->orderBy('bracket_position')->pluck('bracket_position')->all());
    }

    public function test_knockout_only_requires_power_of_two(): void
    {
        $t = $this->makeTournament(6, ['format' => TournamentFormat::Knockout, 'groups_count' => null]);

        $this->expectExceptionMessage('2, 4, 8 ou 16');
        (new CalendarGenerator($t))->generate($this->settings());
        $this->assertSame(0, Game::count());
    }
}
