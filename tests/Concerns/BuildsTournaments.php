<?php

namespace Tests\Concerns;

use App\Enums\PlayerCategory;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Models\Pitch;
use App\Models\Team;
use App\Models\Tournament;
use App\Services\Calendar\ScheduleSettings;
use Illuminate\Support\Carbon;

/**
 * Fabrique des tournois prêts à l'emploi pour les tests.
 */
trait BuildsTournaments
{
    /**
     * @param  array<string, list<string>>|int  $teams  nombre d'équipes, ou poule → noms d'équipes
     */
    protected function makeTournament(array|int $teams, array $attrs = [], int $pitches = 2, TournamentStatus $status = TournamentStatus::RegistrationClosed): Tournament
    {
        $t = Tournament::create($attrs + [
            'name' => 'Tournoi test', 'category' => PlayerCategory::Seniors,
            'starts_on' => '2027-01-02', 'ends_on' => '2027-03-31',
            'format' => TournamentFormat::GroupsThenKnockout, 'groups_count' => is_array($teams) ? count($teams) : 1,
            'status' => TournamentStatus::RegistrationOpen,
            'min_players' => 1, 'max_players' => 20, 'match_duration' => 60, 'qualifiers_per_group' => 2,
        ]);

        static $pitchCounter = 0;
        for ($i = 0; $i < $pitches; $i++) {
            $t->pitches()->attach(Pitch::create(['name' => 'Terrain '.(++$pitchCounter)])->id);
        }

        $groups = is_array($teams) ? $teams : ['' => array_map(fn ($i) => "Équipe {$i}", range(1, $teams))];
        foreach ($groups as $group => $names) {
            foreach ($names as $name) {
                $t->registrations()->create([
                    'team_id' => Team::firstOrCreate(['name' => $name])->id,
                    'group_name' => $group === '' ? null : $group,
                ]);
            }
        }

        $t->update(['status' => $status]);

        return $t->fresh();
    }

    protected function settings(string $start = '2027-01-02', array $days = [6, 7], array $times = ['16:00', '17:30']): ScheduleSettings
    {
        return new ScheduleSettings(Carbon::parse($start), $days, $times);
    }

    protected function team(string $name): Team
    {
        return Team::where('name', $name)->firstOrFail();
    }
}
