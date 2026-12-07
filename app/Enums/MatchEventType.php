<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Événement saisi sur une feuille de match.
 */
enum MatchEventType: string implements HasColor, HasLabel
{
    case Goal = 'goal';
    case YellowCard = 'yellow_card';
    case RedCard = 'red_card';
    case Substitution = 'substitution';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Goal => 'But',
            self::YellowCard => 'Carton jaune',
            self::RedCard => 'Carton rouge',
            self::Substitution => 'Remplacement',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Goal => 'success',
            self::YellowCard => 'warning',
            self::RedCard => 'danger',
            self::Substitution => 'info',
        };
    }
}
