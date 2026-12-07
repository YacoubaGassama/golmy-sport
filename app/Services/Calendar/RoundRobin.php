<?php

namespace App\Services\Calendar;

/**
 * Championnat « tous contre tous » (méthode du cercle).
 *
 * Avec n équipes : n-1 journées si n est pair, n journées si n est impair (une équipe est exempte à chaque journée).
 * Chaque paire d'équipes se rencontre exactement une fois ; on alterne qui reçoit pour équilibrer.
 */
class RoundRobin
{
    /**
     * @param  list<int>  $teamIds
     * @return list<list<array{0: int, 1: int}>> journées → matchs [domicile, extérieur]
     */
    public static function rounds(array $teamIds): array
    {
        $teams = array_values($teamIds);
        if (count($teams) < 2) {
            return [];
        }
        if (count($teams) % 2 === 1) {
            $teams[] = null; // exempt
        }

        $n = count($teams);
        $rounds = [];

        for ($r = 0; $r < $n - 1; $r++) {
            $games = [];
            for ($i = 0; $i < $n / 2; $i++) {
                $a = $teams[$i];
                $b = $teams[$n - 1 - $i];
                if ($a === null || $b === null) {
                    continue;
                }
                // Alternance domicile/extérieur selon la journée.
                $games[] = ($r + $i) % 2 === 0 ? [$a, $b] : [$b, $a];
            }
            $rounds[] = $games;

            // Rotation : la première équipe reste fixe, les autres tournent d'un cran.
            $last = array_pop($teams);
            array_splice($teams, 1, 0, [$last]);
        }

        return $rounds;
    }
}
