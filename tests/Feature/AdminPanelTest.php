<?php

namespace Tests\Feature;

use App\Enums\PlayerCategory;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Filament\Resources\Players\Pages\CreatePlayer;
use App\Filament\Resources\Players\Pages\ListPlayers;
use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\RelationManagers\RosterEntriesRelationManager;
use App\Filament\Resources\Tournaments\Pages\EditTournament;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Espace d'administration : accès, écrans principaux et messages des règles de gestion.
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_admin_screens_load(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/admin', '/admin/players', '/admin/players/create', '/admin/teams', '/admin/tournaments',
            '/admin/tournaments/create', '/admin/pitches', '/admin/seasons', '/admin/users'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_create_player_warns_about_duplicate_then_accepts_confirmation(): void
    {
        $this->actingAs(User::factory()->create());
        Player::create(['last_name' => 'Gassama', 'first_name' => 'Yacouba', 'category' => PlayerCategory::Seniors, 'phone' => '771112233']);

        $form = ['last_name' => 'GASSAMA', 'first_name' => 'Yacouba', 'category' => PlayerCategory::Seniors->value, 'phone' => '77 111 22 33'];

        // 1er essai : bloqué, la case de confirmation apparaît.
        Livewire::test(CreatePlayer::class)->fillForm($form)->call('create')
            ->assertNotified('Doublon possible')
            ->assertSet('duplicates', ['GASSAMA Yacouba']);
        $this->assertSame(1, Player::count());

        // 2e essai avec la case cochée : la fiche est créée.
        Livewire::test(CreatePlayer::class)->set('duplicates', ['GASSAMA Yacouba'])
            ->fillForm($form + ['confirm_not_duplicate' => true])->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame(2, Player::count());
    }

    public function test_players_list_hides_archived_by_default(): void
    {
        $this->actingAs(User::factory()->create());
        $active = Player::create(['last_name' => 'Actif', 'first_name' => 'A', 'category' => PlayerCategory::Seniors]);
        $archived = Player::create(['last_name' => 'Archive', 'first_name' => 'B', 'category' => PlayerCategory::Seniors, 'archived_at' => now()]);

        Livewire::test(ListPlayers::class)->assertCanSeeTableRecords([$active])->assertCanNotSeeTableRecords([$archived]);
    }

    public function test_rule_violation_is_shown_as_notification_not_error_page(): void
    {
        $this->actingAs(User::factory()->create());
        $t = Tournament::create(['name' => 'T', 'category' => PlayerCategory::Seniors, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
            'format' => TournamentFormat::Knockout, 'status' => TournamentStatus::RegistrationOpen, 'min_players' => 1, 'max_players' => 5]);
        $p = Player::create(['last_name' => 'Sow', 'first_name' => 'Ali', 'category' => PlayerCategory::Seniors]);
        $a = $t->registrations()->create(['team_id' => Team::create(['name' => 'A'])->id]);
        $b = $t->registrations()->create(['team_id' => Team::create(['name' => 'B'])->id]);
        $a->rosterEntries()->create(['player_id' => $p->id]);

        // RG2 via l'écran : le joueur déjà dans l'équipe A est refusé dans l'équipe B, avec un message.
        Livewire::test(RosterEntriesRelationManager::class, ['ownerRecord' => $b, 'pageClass' => EditRegistration::class])
            ->callAction(TestAction::make('create')->table(), ['player_id' => $p->id])
            ->assertNotified('Action impossible');
        $this->assertSame(0, $b->rosterEntries()->count());
    }

    public function test_tournament_status_buttons(): void
    {
        $this->actingAs(User::factory()->create());
        $t = Tournament::create(['name' => 'T', 'category' => PlayerCategory::Seniors, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
            'format' => TournamentFormat::Knockout, 'min_players' => 1, 'max_players' => 5]);

        Livewire::test(EditTournament::class, ['record' => $t->id])
            ->assertActionVisible('status_registration_open')
            ->assertActionHidden('status_ongoing')
            ->callAction('status_registration_open');

        $this->assertSame(TournamentStatus::RegistrationOpen, $t->fresh()->status);
    }
}
