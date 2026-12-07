<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cycle de vie d'un tournoi (RG4 : inscriptions seulement si ouvertes ; RG9 : clôturé = historique).
 */
enum TournamentStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case RegistrationOpen = 'registration_open';
    case RegistrationClosed = 'registration_closed';
    case Ongoing = 'ongoing';
    case Closed = 'closed';

    /** Libellé affiché dans l'interface. */
    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::RegistrationOpen => 'Inscriptions ouvertes',
            self::RegistrationClosed => 'Inscriptions closes',
            self::Ongoing => 'En cours',
            self::Closed => 'Clôturé',
        };
    }

    /** Couleur du badge dans les tableaux Filament. */
    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::RegistrationOpen => 'success',
            self::RegistrationClosed => 'warning',
            self::Ongoing => 'info',
            self::Closed => 'danger',
        };
    }
}
