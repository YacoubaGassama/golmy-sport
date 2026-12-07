<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ligne d'effectif : un joueur dans une équipe pour un tournoi.
 */
#[Fillable(['registration_id', 'player_id'])]
class RosterEntry extends Model
{
    protected static function booted(): void
    {
        static::creating(function (RosterEntry $entry) {
            $registration = $entry->registration;
            $tournament = $registration->tournament;

            // Copie du tournoi : la contrainte unique (tournament_id, player_id) garantit RG2 en base.
            $entry->tournament_id = $registration->tournament_id;

            if ($tournament->isLocked()) {
                throw new BusinessRuleException('Ce tournoi est clôturé : son effectif ne peut plus changer.');
            }

            // RG2 : message clair avant que la base ne refuse le doublon.
            $other = self::where('tournament_id', $tournament->id)->where('player_id', $entry->player_id)
                ->with('registration.team')->first();
            if ($other) {
                throw new BusinessRuleException("Ce joueur est déjà dans l'équipe « {$other->registration->team->name} » pour ce tournoi.");
            }

            // RG3 : pas plus que le maximum autorisé.
            if ($registration->rosterEntries()->count() >= $tournament->max_players) {
                throw new BusinessRuleException("L'effectif est complet ({$tournament->max_players} joueurs au maximum).");
            }
        });

        // Retirer le capitaine de l'effectif lui retire aussi le brassard.
        static::deleted(function (RosterEntry $entry) {
            Registration::whereKey($entry->registration_id)->where('captain_id', $entry->player_id)
                ->update(['captain_id' => null]);
        });
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
