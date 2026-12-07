<?php

namespace App\Models;

use App\Enums\GamePhase;
use App\Enums\GameStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Match (« game » en code, car « match » est un mot réservé de PHP).
 */
#[Fillable(['tournament_id', 'home_team_id', 'away_team_id', 'pitch_id', 'scheduled_at', 'phase', 'group_name', 'round', 'home_score', 'away_score', 'forfeit_team_id', 'status'])]
class Game extends Model
{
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

    public function pitch(): BelongsTo
    {
        return $this->belongsTo(Pitch::class);
    }

    public function matchSheet(): HasOne
    {
        return $this->hasOne(MatchSheet::class);
    }
}
