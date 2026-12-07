<?php

namespace App\Models;

use App\Enums\PlayerCategory;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tournoi : format, effectifs autorisés, barème des points.
 */
#[Fillable(['name', 'sport', 'category', 'season_id', 'starts_on', 'ends_on', 'format', 'status', 'groups_count',
    'min_players', 'max_players', 'points_win', 'points_draw', 'points_loss', 'rules'])]
class Tournament extends Model
{
    use HasFactory;

    protected $attributes = [
        'sport' => 'football',
        'status' => 'draft',
    ];

    protected static function booted(): void
    {
        // RG9 : plus aucune modification une fois le tournoi clôturé.
        static::updating(function (Tournament $tournament) {
            if ($tournament->getOriginal('status') === TournamentStatus::Closed) {
                throw new BusinessRuleException("Ce tournoi est clôturé : il n'est plus modifiable.");
            }
        });
    }

    protected function casts(): array
    {
        return [
            'category' => PlayerCategory::class,
            'format' => TournamentFormat::class,
            'status' => TournamentStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function pitches(): BelongsToMany
    {
        return $this->belongsToMany(Pitch::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }

    /** RG4 : une équipe ne peut être inscrite que si les inscriptions sont ouvertes. */
    public function acceptsRegistrations(): bool
    {
        return $this->status === TournamentStatus::RegistrationOpen;
    }

    /** RG9 : un tournoi clôturé passe dans l'historique et n'est plus modifiable. */
    public function isLocked(): bool
    {
        return $this->status === TournamentStatus::Closed;
    }

    /**
     * Changements de statut autorisés :
     * brouillon → inscriptions ouvertes ⇄ inscriptions closes → en cours → clôturé.
     */
    public const TRANSITIONS = [
        'draft' => ['registration_open'],
        'registration_open' => ['draft', 'registration_closed'],
        'registration_closed' => ['registration_open', 'ongoing'],
        'ongoing' => ['closed'],
        'closed' => [],
    ];

    public function canTransitionTo(TournamentStatus $to): bool
    {
        return in_array($to->value, self::TRANSITIONS[$this->status->value], true);
    }

    public function transitionTo(TournamentStatus $to): void
    {
        if (! $this->canTransitionTo($to)) {
            throw new BusinessRuleException("Le tournoi ne peut pas passer de « {$this->status->getLabel()} » à « {$to->getLabel()} ».");
        }

        // Retour en brouillon impossible quand des équipes sont déjà inscrites.
        if ($to === TournamentStatus::Draft && $this->registrations()->exists()) {
            throw new BusinessRuleException('Des équipes sont déjà inscrites : le tournoi ne peut pas repasser en brouillon.');
        }

        // RG3 : pour démarrer, chaque équipe doit avoir un effectif réglementaire.
        if ($to === TournamentStatus::Ongoing) {
            $incomplete = $this->registrations()->with('team')->withCount('rosterEntries')->get()
                ->reject(fn (Registration $r) => $r->roster_entries_count >= $this->min_players
                    && $r->roster_entries_count <= $this->max_players)
                ->map(fn (Registration $r) => $r->team->name);
            if ($this->registrations()->count() < 2) {
                throw new BusinessRuleException('Il faut au moins deux équipes inscrites pour démarrer le tournoi.');
            }
            if ($incomplete->isNotEmpty()) {
                throw new BusinessRuleException("Effectif hors règlement ({$this->min_players} à {$this->max_players} joueurs) : ".$incomplete->implode(', ').'.');
            }
        }

        $this->update(['status' => $to]);
    }
}
