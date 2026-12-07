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
}
