<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Format de compétition d'un tournoi.
 */
enum TournamentFormat: string implements HasColor, HasLabel
{
    case GroupsThenKnockout = 'groups_knockout';
    case Groups = 'groups';
    case Knockout = 'knockout';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::GroupsThenKnockout => 'Poules puis phase finale',
            self::Groups => 'Poules (championnat)',
            self::Knockout => 'Élimination directe',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::GroupsThenKnockout => 'primary',
            self::Groups => 'info',
            self::Knockout => 'warning',
        };
    }
}
