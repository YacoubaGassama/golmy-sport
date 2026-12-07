<?php

namespace App\Services\Calendar;

use App\Enums\GamePhase;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Game;
use App\Models\Registration;
use App\Models\Tournament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * CU-A6 : génère le calendrier d'un tournoi et place les matchs sur les créneaux libres.
 *
 * Contraintes respectées au placement :
 *  - RG5 : un terrain n'accueille qu'un match à la fois (tous tournois confondus) ;
 *  - une équipe joue au plus un match par jour (et donc jamais deux sur le même créneau) ;
 *  - les journées se suivent dans l'ordre.
 */
class CalendarGenerator
{
    /** Au-delà, on considère qu'il n'y a pas assez de créneaux. */
    private const MAX_DAYS = 365;

    public function __construct(private readonly Tournament $tournament) {}

    /**
     * Génère (ou régénère) le premier tour : les poules, ou le premier tour du tableau pour un tournoi à élimination directe.
     *
     * @return int nombre de matchs créés
     */
    public function generate(ScheduleSettings $settings): int
    {
        $t = $this->tournament;

        if (! in_array($t->status, [TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true)) {
            throw new BusinessRuleException('Clôturez d\'abord les inscriptions pour générer le calendrier.');
        }
        if ($t->games()->whereIn('status', ['played', 'forfeit'])->exists()) {
            throw new BusinessRuleException('Des résultats sont déjà saisis : le calendrier ne peut plus être régénéré. Déplacez les matchs à la main.');
        }
        if ($t->pitches()->doesntExist()) {
            throw new BusinessRuleException('Choisissez au moins un terrain dans la fiche du tournoi.');
        }
        if ($t->registrations()->count() < 2) {
            throw new BusinessRuleException('Il faut au moins deux équipes inscrites.');
        }

        return DB::transaction(function () use ($t, $settings) {
            $t->games()->delete();
            $t->update(['schedule_settings' => $settings->toArray()]);

            if ($t->format === TournamentFormat::Knockout) {
                $teamIds = $t->registrations()->pluck('team_id')->shuffle()->all();

                return (new KnockoutGenerator($t))->createRound($teamIds, $settings);
            }

            $this->assignMissingGroups();

            $pairings = [];
            $groups = $t->registrations()->get()->groupBy(fn (Registration $r) => $r->group_name ?? '');
            foreach ($groups as $group => $registrations) {
                if ($registrations->count() < 2) {
                    throw new BusinessRuleException("La poule {$group} doit compter au moins deux équipes.");
                }
                foreach (RoundRobin::rounds($registrations->pluck('team_id')->shuffle()->all()) as $i => $games) {
                    foreach ($games as [$home, $away]) {
                        $pairings[] = [
                            'home_team_id' => $home, 'away_team_id' => $away,
                            'phase' => GamePhase::Group, 'group_name' => $group ?: null, 'round' => $i + 1,
                        ];
                    }
                }
            }

            // On programme journée par journée, toutes poules confondues.
            usort($pairings, fn ($a, $b) => [$a['round'], $a['group_name']] <=> [$b['round'], $b['group_name']]);

            return $this->schedule($pairings, $settings);
        });
    }

    /**
     * Place des matchs sur les créneaux libres, dans l'ordre donné. Chaque élément contient les attributs du match ;
     * la clé « round » sert à garder l'ordre des journées.
     *
     * @param  list<array<string, mixed>>  $pairings
     */
    public function schedule(array $pairings, ScheduleSettings $settings): int
    {
        $t = $this->tournament;
        $duration = $t->match_duration * 60; // en secondes
        $pitchIds = $t->pitches()->orderBy('name')->pluck('pitches.id')->all();
        $slots = $this->slots($settings, $pitchIds);

        // Occupation actuelle : terrains (tous tournois) et jours où chaque équipe joue déjà (ce tournoi).
        $pitchBusy = [];
        Game::whereIn('pitch_id', $pitchIds)->where('scheduled_at', '>=', $settings->startDate->copy()->subDay())
            ->get(['pitch_id', 'scheduled_at'])
            ->each(function (Game $g) use (&$pitchBusy) {
                $pitchBusy[$g->pitch_id][] = $g->scheduled_at->getTimestamp();
            });
        $teamDays = [];
        $t->games()->whereNotNull('scheduled_at')->get(['home_team_id', 'away_team_id', 'scheduled_at'])
            ->each(function (Game $g) use (&$teamDays) {
                foreach ([$g->home_team_id, $g->away_team_id] as $team) {
                    $teamDays[$team][$g->scheduled_at->toDateString()] = true;
                }
            });

        $roundStart = 0;      // première case possible pour la journée en cours
        $currentRound = null;
        $roundFirstSlot = null;
        $created = 0;

        foreach ($pairings as $attrs) {
            if ($attrs['round'] !== $currentRound) {
                // Nouvelle journée : elle ne commence pas avant le début de la précédente.
                $roundStart = $roundFirstSlot ?? $roundStart;
                $currentRound = $attrs['round'];
                $roundFirstSlot = null;
            }

            $placed = false;
            for ($i = $roundStart, $count = count($slots); $i < $count; $i++) {
                [$at, $pitchId] = $slots[$i];
                $day = $at->toDateString();
                $teams = array_filter([$attrs['home_team_id'] ?? null, $attrs['away_team_id'] ?? null]);

                if (collect($teams)->contains(fn ($team) => isset($teamDays[$team][$day]))) {
                    continue; // une des équipes joue déjà ce jour-là
                }
                $ts = $at->getTimestamp();
                if (collect($pitchBusy[$pitchId] ?? [])->contains(fn ($busy) => abs($busy - $ts) < $duration)) {
                    continue; // terrain occupé (RG5)
                }

                Game::create($attrs + ['tournament_id' => $t->id, 'pitch_id' => $pitchId, 'scheduled_at' => $at]);
                $pitchBusy[$pitchId][] = $ts;
                foreach ($teams as $team) {
                    $teamDays[$team][$day] = true;
                }
                $roundFirstSlot ??= $i;
                $created++;
                $placed = true;
                break;
            }

            if (! $placed) {
                throw new BusinessRuleException('Pas assez de créneaux libres : ajoutez des jours, des horaires ou des terrains.');
            }
        }

        return $created;
    }

    /**
     * Tous les créneaux possibles, dans l'ordre chronologique puis par terrain.
     *
     * @return list<array{0: Carbon, 1: int}>
     */
    private function slots(ScheduleSettings $settings, array $pitchIds): array
    {
        $slots = [];
        $day = $settings->startDate->copy();
        for ($d = 0; $d < self::MAX_DAYS; $d++, $day->addDay()) {
            if (! in_array($day->dayOfWeekIso, $settings->days, true)) {
                continue;
            }
            foreach ($settings->times as $time) {
                $at = Carbon::parse($day->toDateString().' '.$time);
                foreach ($pitchIds as $pitchId) {
                    $slots[] = [$at, $pitchId];
                }
            }
        }

        return $slots;
    }

    /** Répartit dans les poules les équipes qui n'en ont pas encore, en remplissant d'abord les plus petites. */
    private function assignMissingGroups(): void
    {
        $t = $this->tournament;
        $groupNames = collect(range(1, max(1, (int) $t->groups_count)))->map(fn ($i) => chr(64 + $i));
        $sizes = $groupNames->mapWithKeys(fn ($g) => [$g => $t->registrations()->where('group_name', $g)->count()])->all();

        foreach ($t->registrations()->whereNull('group_name')->get()->shuffle() as $registration) {
            asort($sizes);
            $group = array_key_first($sizes);
            $registration->update(['group_name' => $group]);
            $sizes[$group]++;
        }
    }
}
