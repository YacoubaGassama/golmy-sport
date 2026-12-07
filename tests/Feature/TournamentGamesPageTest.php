<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Filament\Resources\Tournaments\Pages\ManageTournamentGames;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsTournaments;
use Tests\TestCase;

/**
 * Onglets « Matchs » et « Classement » de l'administration.
 */
class TournamentGamesPageTest extends TestCase
{
    use BuildsTournaments, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_pages_load(): void
    {
        $t = $this->makeTournament(['A' => ['A1', 'A2'], 'B' => ['B1', 'B2']]);

        $this->get("/admin/tournaments/{$t->id}/matchs")->assertOk()->assertSee('Générer le calendrier');
        $this->get("/admin/tournaments/{$t->id}/classement")->assertOk()->assertSee('Poule A')->assertSee('A1');
    }

    public function test_generate_calendar_then_enter_score_and_forfeit(): void
    {
        $t = $this->makeTournament(['A' => ['A1', 'A2', 'A3']], status: TournamentStatus::Ongoing);

        Livewire::test(ManageTournamentGames::class, ['record' => $t->id])
            ->callAction('generate', ['start_date' => now()->subWeek()->toDateString(), 'days' => [1, 2, 3, 4, 5, 6, 7], 'times' => ['16:00']])
            ->assertNotified('Calendrier généré : 3 match(s)');

        [$g1, $g2] = $t->games()->orderBy('scheduled_at')->take(2)->get()->all();

        Livewire::test(ManageTournamentGames::class, ['record' => $t->id])
            ->callAction(TestAction::make('score')->table($g1), ['forfeit' => false, 'home_score' => 2, 'away_score' => 1])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('score')->table($g2), ['forfeit' => true, 'forfeit_team_id' => $g2->away_team_id]);

        $this->assertSame([2, 1, GameStatus::Played], [$g1->fresh()->home_score, $g1->fresh()->away_score, $g1->fresh()->status]);
        $this->assertSame(GameStatus::Forfeit, $g2->fresh()->status);

        // Le calendrier ne peut plus être régénéré.
        Livewire::test(ManageTournamentGames::class, ['record' => $t->id])->assertActionHidden('generate');
    }
}
