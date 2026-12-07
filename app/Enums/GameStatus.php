<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État d'un match.
 */
enum GameStatus: string implements HasColor, HasLabel
{
    case Scheduled = 'scheduled';
    case Played = 'played';
    case Forfeit = 'forfeit';
    case Postponed = 'postponed';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Scheduled => 'Programmé',
            self::Played => 'Joué',
            self::Forfeit => 'Forfait',
            self::Postponed => 'Reporté',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Scheduled => 'gray',
            self::Played => 'success',
            self::Forfeit => 'danger',
            self::Postponed => 'warning',
        };
    }
}
