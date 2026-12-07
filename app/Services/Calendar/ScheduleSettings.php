<?php

namespace App\Services\Calendar;

use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Carbon;

/**
 * Réglages du calendrier : à partir de quand, quels jours, à quelles heures.
 * Ils sont enregistrés avec le tournoi pour programmer ensuite la phase finale de la même façon.
 */
final class ScheduleSettings
{
    /**
     * @param  list<int>  $days  jours de la semaine joués (1 = lundi … 7 = dimanche)
     * @param  list<string>  $times  heures de coup d'envoi, « HH:MM »
     */
    public function __construct(
        public readonly Carbon $startDate,
        public readonly array $days,
        public readonly array $times,
    ) {
        if ($days === []) {
            throw new BusinessRuleException('Choisissez au moins un jour de match.');
        }
        if ($times === []) {
            throw new BusinessRuleException('Indiquez au moins un horaire de match.');
        }
        foreach ($times as $time) {
            if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                throw new BusinessRuleException("Horaire invalide : « {$time} » (format attendu : 16:00).");
            }
        }
    }

    public static function fromArray(array $data): self
    {
        $times = collect($data['times'] ?? [])->map(fn ($t) => substr(trim((string) $t), 0, 5))->filter()->unique()->sort()->values()->all();

        return new self(
            Carbon::parse($data['start_date'])->startOfDay(),
            collect($data['days'] ?? [])->map(fn ($d) => (int) $d)->unique()->sort()->values()->all(),
            $times,
        );
    }

    public function toArray(): array
    {
        return ['start_date' => $this->startDate->toDateString(), 'days' => $this->days, 'times' => $this->times];
    }

    /** Même réglages, mais à partir d'une autre date (pour programmer la phase finale après les poules). */
    public function startingFrom(Carbon $date): self
    {
        return new self($date->copy()->startOfDay(), $this->days, $this->times);
    }
}
