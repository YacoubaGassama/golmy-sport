<?php

namespace App\Models;

use App\Enums\MatchEventType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Événement de match : but, carton ou remplacement.
 */
#[Fillable(['match_sheet_id', 'team_id', 'type', 'minute', 'player_id', 'replaced_player_id'])]
class MatchEvent extends Model
{
    protected function casts(): array
    {
        return ['type' => MatchEventType::class];
    }

    public function matchSheet(): BelongsTo
    {
        return $this->belongsTo(MatchSheet::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function replacedPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'replaced_player_id');
    }
}
