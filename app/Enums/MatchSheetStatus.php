<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État d'une feuille de match (RG15 : validée = verrouillée).
 */
enum MatchSheetStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Validated = 'validated';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Validated => 'Validée',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Validated => 'success',
        };
    }
}
