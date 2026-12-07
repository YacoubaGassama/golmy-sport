<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Phase d'un match dans le tournoi.
 */
enum GamePhase: string implements HasColor, HasLabel
{
    case Group = 'group';
    case RoundOf16 = 'round_of_16';
    case QuarterFinal = 'quarter_final';
    case SemiFinal = 'semi_final';
    case ThirdPlace = 'third_place';
    case Final = 'final';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Group => 'Poule',
            self::RoundOf16 => 'Huitième de finale',
            self::QuarterFinal => 'Quart de finale',
            self::SemiFinal => 'Demi-finale',
            self::ThirdPlace => 'Match pour la 3e place',
            self::Final => 'Finale',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Group => 'gray',
            self::RoundOf16 => 'info',
            self::QuarterFinal => 'info',
            self::SemiFinal => 'warning',
            self::ThirdPlace => 'warning',
            self::Final => 'success',
        };
    }

    /** Vrai pour les matchs à élimination directe (un vainqueur est obligatoire). */
    public function isKnockout(): bool
    {
        return $this !== self::Group;
    }

    /** Ordre chronologique des phases (la petite finale et la finale sont au même niveau). */
    public function order(): int
    {
        return match ($this) {
            self::Group => 0,
            self::RoundOf16 => 1,
            self::QuarterFinal => 2,
            self::SemiFinal => 3,
            self::ThirdPlace, self::Final => 4,
        };
    }

    /** Phase correspondant au nombre d'équipes encore en lice (16, 8, 4 ou 2). */
    public static function forTeamCount(int $teams): ?self
    {
        return match ($teams) {
            16 => self::RoundOf16,
            8 => self::QuarterFinal,
            4 => self::SemiFinal,
            2 => self::Final,
            default => null,
        };
    }
}
