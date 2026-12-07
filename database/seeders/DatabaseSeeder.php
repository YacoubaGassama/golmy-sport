<?php

namespace Database\Seeders;

use App\Enums\PlayerCategory;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Models\Pitch;
use App\Models\Player;
use App\Models\Season;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Données de départ.
 *  - Toujours : le premier administrateur (ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD dans .env).
 *  - En local seulement : des données de démonstration (saison, terrains, équipes, joueurs, un tournoi).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if (! $email || ! $password) {
            throw new RuntimeException('Renseignez ADMIN_EMAIL et ADMIN_PASSWORD dans le fichier .env avant de lancer le seeder.');
        }

        User::updateOrCreate(['email' => $email], [
            'name' => env('ADMIN_NAME', 'Administrateur'),
            'password' => $password,
        ]);

        if (app()->environment('local')) {
            $this->demo();
        }
    }

    private function demo(): void
    {
        if (Team::exists()) {
            return; // déjà fait
        }

        $season = Season::create(['label' => '2026-2027', 'starts_on' => '2026-09-01', 'ends_on' => '2027-08-31']);

        $pitches = collect(['Terrain municipal', 'Terrain de l\'école', 'Terrain du marché'])
            ->map(fn ($name) => Pitch::create(['name' => $name, 'location' => 'Golmy']));

        $neighborhoods = ['Golmy Centre', 'Darou Salam', 'Médina', 'Escale', 'Sinthiou', 'Thiéwal', 'Kaynoura', 'Bantou'];
        $teams = collect($neighborhoods)->map(fn ($n) => Team::create(['name' => 'AS '.$n, 'neighborhood' => $n]));

        // 15 joueurs par quartier.
        $faker = fake('fr_FR');
        $lastNames = ['Diallo', 'Gassama', 'Coulibaly', 'Sylla', 'Camara', 'Sow', 'Diakhaby', 'Touré', 'Keïta', 'Cissé', 'Doucouré', 'Sakho', 'Niakhaté', 'Dramé', 'Konaté'];
        $firstNames = ['Moussa', 'Mamadou', 'Ibrahima', 'Yaya', 'Ousmane', 'Abdoulaye', 'Seydou', 'Boubacar', 'Cheikh', 'Lamine', 'Aliou', 'Samba', 'Demba', 'Bakary', 'Souleymane', 'Modou'];
        foreach ($neighborhoods as $n) {
            for ($i = 0; $i < 15; $i++) {
                Player::create([
                    'last_name' => $faker->randomElement($lastNames),
                    'first_name' => $faker->randomElement($firstNames),
                    'birth_date' => $faker->dateTimeBetween('-35 years', '-18 years')->format('Y-m-d'),
                    'category' => PlayerCategory::Seniors,
                    'phone' => '77'.$faker->numerify('#######'),
                    'neighborhood' => $n,
                    'photo_consent' => $faker->boolean(70),
                ]);
            }
        }

        $tournament = Tournament::create([
            'name' => 'Tournoi des quartiers '.Str::of($season->label)->before('-'),
            'category' => PlayerCategory::Seniors,
            'season_id' => $season->id,
            'starts_on' => '2027-01-10',
            'ends_on' => '2027-02-28',
            'format' => TournamentFormat::GroupsThenKnockout,
            'status' => TournamentStatus::RegistrationOpen,
            'groups_count' => 2,
            'min_players' => 11,
            'max_players' => 18,
        ]);
        $tournament->pitches()->attach($pitches->pluck('id'));

        // Les 4 premières équipes sont inscrites avec leur effectif ; les autres restent à inscrire.
        foreach ($teams->take(4) as $i => $team) {
            $registration = $tournament->registrations()->create([
                'team_id' => $team->id,
                'group_name' => $i % 2 === 0 ? 'A' : 'B',
            ]);
            $players = Player::where('neighborhood', $team->neighborhood)->take(13)->get();
            foreach ($players as $p) {
                $registration->rosterEntries()->create(['player_id' => $p->id]);
            }
            $registration->update(['captain_id' => $players->first()->id]);
        }
    }
}
