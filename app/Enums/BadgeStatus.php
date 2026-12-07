<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État d'un badge de la commission (RG18).
 */
enum BadgeStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Revoked = 'revoked';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Revoked => 'Révoqué',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Revoked => 'danger',
        };
    }
}
