<?php

namespace App\Services\Standings;

use App\Models\Team;

/**
 * Une ligne de classement de poule.
 */
final class StandingRow
{
    public int $rank = 0;

    public int $played = 0;

    public int $won = 0;

    public int $drawn = 0;

    public int $lost = 0;

    public int $goalsFor = 0;

    public int $goalsAgainst = 0;

    public int $points = 0;

    public function __construct(public readonly Team $team) {}

    public function goalDifference(): int
    {
        return $this->goalsFor - $this->goalsAgainst;
    }
}
