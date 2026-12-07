<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * État d'une licence (RG12).
 */
enum LicenseStatus: string implements HasColor, HasLabel
{
    case Valid = 'valid';
    case Suspended = 'suspended';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Valid => 'Valide',
            self::Suspended => 'Suspendue',
            self::Expired => 'Expirée',
            self::Cancelled => 'Annulée',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Suspended => 'warning',
            self::Expired => 'gray',
            self::Cancelled => 'danger',
        };
    }
}
