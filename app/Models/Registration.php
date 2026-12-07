<?php

namespace App\Models;

use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Inscription d'une équipe à un tournoi, avec sa poule, son capitaine et son effectif.
 */
#[Fillable(['tournament_id', 'team_id', 'group_name', 'captain_id'])]
class Registration extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        // RG4 : inscription seulement quand le tournoi accepte les inscriptions.
        static::creating(function (Registration $registration) {
            if (! $registration->tournament->acceptsRegistrations()) {
                throw new BusinessRuleException('Les inscriptions de ce tournoi ne sont pas ouvertes.');
            }
        });

        // Une équipe ne se désinscrit plus une fois le tournoi démarré.
        static::deleting(function (Registration $registration) {
            if (in_array($registration->tournament->status, [TournamentStatus::Ongoing, TournamentStatus::Closed], true)) {
                throw new BusinessRuleException('Le tournoi a commencé : cette équipe ne peut plus être désinscrite.');
            }
        });

        // Le capitaine doit faire partie de l'effectif de l'équipe.
        static::saving(function (Registration $registration) {
            if ($registration->captain_id && $registration->exists
                && ! $registration->rosterEntries()->where('player_id', $registration->captain_id)->exists()) {
                throw new BusinessRuleException("Le capitaine doit faire partie de l'effectif de l'équipe.");
            }
        });
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'captain_id');
    }

    public function rosterEntries(): HasMany
    {
        return $this->hasMany(RosterEntry::class)->chaperone('registration');
    }

    /** RG3 : l'effectif est-il entre le minimum et le maximum du tournoi ? */
    public function rosterIsComplete(): bool
    {
        $count = $this->rosterEntries()->count();

        return $count >= $this->tournament->min_players && $count <= $this->tournament->max_players;
    }
}
