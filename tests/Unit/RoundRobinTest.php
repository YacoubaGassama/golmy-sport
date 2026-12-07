<?php

namespace Tests\Unit;

use App\Services\Calendar\RoundRobin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RoundRobinTest extends TestCase
{
    public static function sizes(): array
    {
        return [[2], [3], [4], [5], [6], [8]];
    }

    #[DataProvider('sizes')]
    public function test_every_pair_meets_exactly_once(int $n): void
    {
        $rounds = RoundRobin::rounds(range(1, $n));

        $this->assertCount($n % 2 === 0 ? $n - 1 : $n, $rounds);

        $pairs = [];
        foreach ($rounds as $games) {
            $teamsThisRound = [];
            foreach ($games as [$home, $away]) {
                $this->assertNotSame($home, $away);
                $key = min($home, $away).'-'.max($home, $away);
                $this->assertArrayNotHasKey($key, $pairs, "La paire {$key} se rencontre deux fois.");
                $pairs[$key] = true;
                $teamsThisRound[] = $home;
                $teamsThisRound[] = $away;
            }
            // Personne ne joue deux fois dans la même journée.
            $this->assertSame(count($teamsThisRound), count(array_unique($teamsThisRound)));
        }
        $this->assertCount($n * ($n - 1) / 2, $pairs);
    }
}
