<?php

namespace App\Filament\Concerns;

use App\Exceptions\BusinessRuleException;
use Filament\Notifications\Notification;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * À ajouter aux pages et gestionnaires de relations Filament.
 *
 * Les règles de gestion sont vérifiées dans les modèles, qui lèvent une BusinessRuleException.
 * Ce trait (crochet « exception » de Livewire) transforme ces erreurs en notification lisible
 * au lieu d'une page d'erreur, et arrête l'action en cours.
 */
trait ShowsBusinessRuleErrors
{
    public function exception($e, $stopPropagation): void
    {
        $message = match (true) {
            $e instanceof BusinessRuleException => $e->getMessage(),
            // Filet de sécurité : une contrainte unique de la base a refusé l'enregistrement.
            $e instanceof UniqueConstraintViolationException => 'Cet enregistrement existe déjà.',
            // Clé étrangère : on tente de supprimer une donnée encore utilisée ailleurs (code MySQL 1451).
            $e instanceof QueryException && ($e->errorInfo[1] ?? null) === 1451 => 'Suppression impossible : cette donnée est utilisée ailleurs (tournoi, licence, feuille de match…).',
            default => null,
        };

        if ($message === null) {
            return; // autre erreur : traitement normal de Laravel
        }

        Notification::make()->title('Action impossible')->body($message)->danger()->persistent()->send();
        $stopPropagation();
    }
}
