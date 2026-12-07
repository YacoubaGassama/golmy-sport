<?php

namespace App\Models;

use App\Enums\GamePhase;
use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Match (« game » en code, car « match » est un mot réservé de PHP).
 *
 * Règles appliquées ici :
 *  - RG5 : pas deux matchs sur le même terrain, ni deux matchs d'une même équipe, sur des créneaux qui se chevauchent ;
 *  - RG8 : un forfait compte comme une défaite 3-0 ;
 *  - en phase finale, un match nul se départage aux tirs au but.
 */
#[Fillable(['tournament_id', 'home_team_id', 'away_team_id', 'pitch_id', 'scheduled_at', 'phase', 'group_name', 'round',
    'bracket_position', 'home_score', 'away_score', 'home_penalties', 'away_penalties', 'forfeit_team_id', 'status'])]
class Game extends Model
{
    /** Score attribué sur tapis vert en cas de forfait (RG8, à valider avec la commission). */
    public const FORFEIT_SCORE = 3;

    protected $attributes = [
        'phase' => 'group',
        'status' => 'scheduled',
    ];

    protected static function booted(): void
    {
        static::saving(function (Game $game) {
            if ($game->tournament->isLocked()) {
                throw new BusinessRuleException('Ce tournoi est clôturé : ses matchs ne sont plus modifiables.');
            }

            if ($game->home_team_id && $game->home_team_id === $game->away_team_id) {
                throw new BusinessRuleException('Une équipe ne peut pas jouer contre elle-même.');
            }

            if ($game->exists && $game->isFinished() && $game->getOriginal('status') !== GameStatus::Scheduled
                && $game->isDirty(['scheduled_at', 'pitch_id'])) {
                throw new BusinessRuleException('Ce match a déjà un résultat : il ne peut plus être déplacé.');
            }

            // RG5 : vérifié dès que le créneau, le terrain ou les équipes changent.
            if ($game->scheduled_at && $game->isDirty(['scheduled_at', 'pitch_id', 'home_team_id', 'away_team_id'])
                && ($conflict = $game->findConflict())) {
                throw new BusinessRuleException($conflict);
            }
        });
    }

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'phase' => GamePhase::class, 'status' => GameStatus::class];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function forfeitTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'forfeit_team_id');
    }

    public function pitch(): BelongsTo
    {
        return $this->belongsTo(Pitch::class);
    }

    public function matchSheet(): HasOne
    {
        return $this->hasOne(MatchSheet::class);
    }

    /* ------------------------------------------------------------------ */
    /* Calendrier (RG5) */
    /* ------------------------------------------------------------------ */

    /**
     * Cherche un match qui chevauche celui-ci sur le même terrain (tous tournois confondus)
     * ou avec une des deux équipes (même tournoi). Renvoie le message d'erreur, ou null.
     */
    public function findConflict(): ?string
    {
        $duration = $this->tournament->match_duration;
        $start = $this->scheduled_at;
        // Deux créneaux se chevauchent si leurs débuts sont à moins d'une durée de match d'écart.
        $overlapping = fn (Builder $query) => $query
            ->whereKeyNot($this->id ?? 0)
            ->where('scheduled_at', '>', $start->copy()->subMinutes($duration))
            ->where('scheduled_at', '<', $start->copy()->addMinutes($duration));

        if ($this->pitch_id) {
            $other = self::query()->where('pitch_id', $this->pitch_id)->tap($overlapping)->with('pitch')->first();
            if ($other) {
                return "Le terrain « {$other->pitch->name} » est déjà occupé le {$other->scheduled_at->format('d/m/Y à H:i')}.";
            }
        }

        $teams = array_filter([$this->home_team_id, $this->away_team_id]);
        if ($teams) {
            $other = self::query()->where('tournament_id', $this->tournament_id)
                ->where(fn (Builder $query) => $query->whereIn('home_team_id', $teams)->orWhereIn('away_team_id', $teams))
                ->tap($overlapping)->first();
            if ($other) {
                return "Une des deux équipes joue déjà le {$other->scheduled_at->format('d/m/Y à H:i')}.";
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------ */
    /* Résultats (CU-A7) */
    /* ------------------------------------------------------------------ */

    public function isFinished(): bool
    {
        return in_array($this->status, [GameStatus::Played, GameStatus::Forfeit], true);
    }

    /** Équipe gagnante (null en cas de match nul ou de match non joué). */
    public function winnerTeamId(): ?int
    {
        if (! $this->isFinished()) {
            return null;
        }
        if ($this->status === GameStatus::Forfeit) {
            return $this->forfeit_team_id === $this->home_team_id ? $this->away_team_id : $this->home_team_id;
        }

        // Comparaison du score, puis des tirs au but.
        $home = [$this->home_score, $this->home_penalties ?? 0];
        $away = [$this->away_score, $this->away_penalties ?? 0];

        return match (true) {
            $home > $away => $this->home_team_id,
            $away > $home => $this->away_team_id,
            default => null,
        };
    }

    public function loserTeamId(): ?int
    {
        $winner = $this->winnerTeamId();

        return $winner === null ? null : ($winner === $this->home_team_id ? $this->away_team_id : $this->home_team_id);
    }

    /** Saisit le score. En phase finale, un nul doit être départagé aux tirs au but. */
    public function recordScore(int $homeScore, int $awayScore, ?int $homePenalties = null, ?int $awayPenalties = null): void
    {
        $this->ensureResultCanChange();

        if ($homeScore < 0 || $awayScore < 0 || $homeScore > 99 || $awayScore > 99) {
            throw new BusinessRuleException('Le score doit être compris entre 0 et 99.');
        }

        if ($this->phase->isKnockout() && $homeScore === $awayScore) {
            if ($homePenalties === null || $awayPenalties === null || $homePenalties === $awayPenalties) {
                throw new BusinessRuleException('Match nul en phase finale : saisissez les tirs au but, avec un vainqueur.');
            }
        } else {
            $homePenalties = $awayPenalties = null; // pas de tirs au but en poule, ni sans match nul
        }

        $this->update([
            'home_score' => $homeScore, 'away_score' => $awayScore,
            'home_penalties' => $homePenalties, 'away_penalties' => $awayPenalties,
            'forfeit_team_id' => null, 'status' => GameStatus::Played,
        ]);
    }

    /** RG8 : l'équipe forfait perd 3-0. */
    public function recordForfeit(int $forfeitTeamId): void
    {
        $this->ensureResultCanChange();

        if (! in_array($forfeitTeamId, [$this->home_team_id, $this->away_team_id], true)) {
            throw new BusinessRuleException("L'équipe forfait doit être l'une des deux équipes du match.");
        }

        $homeForfeits = $forfeitTeamId === $this->home_team_id;
        $this->update([
            'home_score' => $homeForfeits ? 0 : self::FORFEIT_SCORE,
            'away_score' => $homeForfeits ? self::FORFEIT_SCORE : 0,
            'home_penalties' => null, 'away_penalties' => null,
            'forfeit_team_id' => $forfeitTeamId, 'status' => GameStatus::Forfeit,
        ]);
    }

    /** Efface le résultat (erreur de saisie). */
    public function resetResult(): void
    {
        $this->ensureResultCanChange();

        $this->update([
            'home_score' => null, 'away_score' => null, 'home_penalties' => null, 'away_penalties' => null,
            'forfeit_team_id' => null, 'status' => GameStatus::Scheduled,
        ]);
    }

    private function ensureResultCanChange(): void
    {
        if ($this->tournament->status !== TournamentStatus::Ongoing) {
            throw new BusinessRuleException('Les résultats se saisissent quand le tournoi est « En cours ».');
        }
        if (! $this->home_team_id || ! $this->away_team_id) {
            throw new BusinessRuleException('Les deux équipes de ce match ne sont pas encore connues.');
        }

        // Une fois le tour suivant tiré, les résultats précédents sont figés, sinon le tableau serait faux.
        $laterPhases = collect(GamePhase::cases())->filter(fn (GamePhase $p) => $p->order() > $this->phase->order());
        if ($this->tournament->games()->whereIn('phase', $laterPhases)->exists()) {
            throw new BusinessRuleException($this->phase->isKnockout()
                ? 'Le tour suivant est déjà généré : ce résultat ne peut plus être modifié.'
                : 'La phase finale est déjà générée : les résultats de poule ne peuvent plus être modifiés.');
        }
    }
}
