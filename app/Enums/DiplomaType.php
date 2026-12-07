<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Distinction remise à un joueur.
 */
enum DiplomaType: string implements HasColor, HasLabel
{
    case BestPlayer = 'best_player';
    case TopScorer = 'top_scorer';
    case BestGoalkeeper = 'best_goalkeeper';
    case FairPlay = 'fair_play';
    case Revelation = 'revelation';
    case ManOfTheMatch = 'man_of_the_match';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::BestPlayer => 'Meilleur joueur',
            self::TopScorer => 'Meilleur buteur',
            self::BestGoalkeeper => 'Meilleur gardien',
            self::FairPlay => 'Fair-play',
            self::Revelation => 'Révélation',
            self::ManOfTheMatch => 'Homme du match',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::BestPlayer => 'primary',
            self::TopScorer => 'success',
            self::BestGoalkeeper => 'info',
            self::FairPlay => 'gray',
            self::Revelation => 'warning',
            self::ManOfTheMatch => 'success',
        };
    }
}
