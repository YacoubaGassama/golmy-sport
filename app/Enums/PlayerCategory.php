<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Catégorie d'âge d'un joueur ou d'un tournoi.
 */
enum PlayerCategory: string implements HasColor, HasLabel
{
    case Minimes = 'minimes';
    case Cadets = 'cadets';
    case Juniors = 'juniors';
    case Seniors = 'seniors';
    case Veterans = 'veterans';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Minimes => 'Minimes',
            self::Cadets => 'Cadets',
            self::Juniors => 'Juniors',
            self::Seniors => 'Seniors',
            self::Veterans => 'Vétérans',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Minimes => 'gray',
            self::Cadets => 'gray',
            self::Juniors => 'gray',
            self::Seniors => 'primary',
            self::Veterans => 'gray',
        };
    }
}
