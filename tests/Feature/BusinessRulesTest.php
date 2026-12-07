<?php

namespace Tests\Feature;

use App\Enums\PlayerCategory;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Player;
use App\Models\Registration;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Règles de gestion du cahier des charges (§12) appliquées par les modèles et la base.
 */
class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private function tournament(array $attrs = []): Tournament
    {
        return Tournament::create($attrs + [
            'name' => 'Tournoi test', 'category' => PlayerCategory::Seniors,
            'starts_on' => '2027-01-10', 'ends_on' => '2027-02-10',
            'format' => TournamentFormat::GroupsThenKnockout, 'status' => TournamentStatus::RegistrationOpen,
            'min_players' => 2, 'max_players' => 3,
        ]);
    }

    private function player(string $last = 'Diallo', string $first = 'Moussa', array $attrs = []): Player
    {
        return Player::create($attrs + ['last_name' => $last, 'first_name' => $first, 'category' => PlayerCategory::Seniors]);
    }

    private function register(Tournament $t, string $team): Registration
    {
        return $t->registrations()->create(['team_id' => Team::create(['name' => $team])->id]);
    }

    public function test_rg1_detects_possible_duplicates(): void
    {
        $this->player('Diallo', 'Moussa', ['birth_date' => '2000-05-01', 'phone' => '77 123 45 67']);

        // Même nom (casse différente) et même téléphone écrit autrement : doublon possible.
        $this->assertCount(1, Player::possibleDuplicates('DIALLO', 'moussa', null, '771234567'));
        // Même nom, même date : doublon possible.
        $this->assertCount(1, Player::possibleDuplicates('Diallo', 'Moussa', '2000-05-01', null));
        // Même nom mais date et téléphone différents : homonyme, pas de doublon.
        $this->assertCount(0, Player::possibleDuplicates('Diallo', 'Moussa', '1999-01-01', '780000000'));
        // Autre nom : rien.
        $this->assertCount(0, Player::possibleDuplicates('Sow', 'Moussa', '2000-05-01', null));
    }

    public function test_rg2_player_in_only_one_team_per_tournament(): void
    {
        $t = $this->tournament();
        $p = $this->player();
        $this->register($t, 'A')->rosterEntries()->create(['player_id' => $p->id]);

        $this->expectException(BusinessRuleException::class);
        $this->register($t, 'B')->rosterEntries()->create(['player_id' => $p->id]);
    }

    public function test_rg2_is_also_guaranteed_by_the_database(): void
    {
        $t = $this->tournament();
        $p = $this->player();
        $a = $this->register($t, 'A');
        $b = $this->register($t, 'B');
        $a->rosterEntries()->create(['player_id' => $p->id]);

        $this->expectException(UniqueConstraintViolationException::class);
        // Insertion directe, sans passer par les règles du modèle.
        \DB::table('roster_entries')->insert(['registration_id' => $b->id, 'tournament_id' => $t->id, 'player_id' => $p->id]);
    }

    public function test_rg2_same_player_can_play_another_tournament(): void
    {
        $p = $this->player();
        $this->register($this->tournament(), 'A')->rosterEntries()->create(['player_id' => $p->id]);
        $this->register($this->tournament(['name' => 'Autre']), 'B')->rosterEntries()->create(['player_id' => $p->id]);

        $this->assertSame(2, $p->rosterEntries()->count());
    }

    public function test_rg3_roster_cannot_exceed_maximum(): void
    {
        $r = $this->register($this->tournament(), 'A'); // max 3
        foreach (range(1, 3) as $i) {
            $r->rosterEntries()->create(['player_id' => $this->player('Joueur', "N{$i}")->id]);
        }

        $this->expectExceptionMessage("L'effectif est complet");
        $r->rosterEntries()->create(['player_id' => $this->player('Joueur', 'N4')->id]);
    }

    public function test_rg3_tournament_cannot_start_with_incomplete_roster(): void
    {
        $t = $this->tournament(); // min 2
        $a = $this->register($t, 'A');
        $b = $this->register($t, 'B');
        foreach (range(1, 2) as $i) {
            $a->rosterEntries()->create(['player_id' => $this->player('A', "N{$i}")->id]);
        }
        $b->rosterEntries()->create(['player_id' => $this->player('B', 'N1')->id]);
        $t->transitionTo(TournamentStatus::RegistrationClosed);

        try {
            $t->transitionTo(TournamentStatus::Ongoing);
            $this->fail('Le tournoi a démarré avec un effectif incomplet.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('B', $e->getMessage());
        }

        $b->rosterEntries()->create(['player_id' => $this->player('B', 'N2')->id]);
        $t->transitionTo(TournamentStatus::Ongoing);
        $this->assertSame(TournamentStatus::Ongoing, $t->fresh()->status);
    }

    public function test_rg4_registration_only_when_open(): void
    {
        $t = $this->tournament(['status' => TournamentStatus::Draft]);

        $this->expectExceptionMessage('ne sont pas ouvertes');
        $this->register($t, 'A');
    }

    public function test_rg9_closed_tournament_is_locked(): void
    {
        $t = $this->tournament(['status' => TournamentStatus::Ongoing]);
        $t->transitionTo(TournamentStatus::Closed);

        $this->expectException(BusinessRuleException::class);
        $t->update(['name' => 'Nouveau nom']);
    }

    public function test_status_transitions_follow_the_lifecycle(): void
    {
        $t = $this->tournament(['status' => TournamentStatus::Draft]);

        $this->assertFalse($t->canTransitionTo(TournamentStatus::Ongoing));
        $this->expectException(BusinessRuleException::class);
        $t->transitionTo(TournamentStatus::Closed);
    }

    public function test_captain_must_be_in_roster(): void
    {
        $r = $this->register($this->tournament(), 'A');
        $inRoster = $this->player('Dans', 'Effectif');
        $r->rosterEntries()->create(['player_id' => $inRoster->id]);

        $r->update(['captain_id' => $inRoster->id]);
        $this->assertSame($inRoster->id, $r->fresh()->captain_id);

        // Retirer le capitaine de l'effectif lui retire le brassard.
        $r->rosterEntries()->first()->delete();
        $this->assertNull($r->fresh()->captain_id);

        $this->expectException(BusinessRuleException::class);
        $r->update(['captain_id' => $this->player('Hors', 'Effectif')->id]);
    }

    public function test_rg10_phone_and_birth_date_hidden_from_serialization(): void
    {
        $json = $this->player('Sow', 'Ali', ['phone' => '770000000', 'birth_date' => '2001-01-01'])->toArray();

        $this->assertArrayNotHasKey('phone', $json);
        $this->assertArrayNotHasKey('birth_date', $json);
    }
}
