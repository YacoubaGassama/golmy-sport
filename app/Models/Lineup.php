<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Joueur inscrit sur une feuille de match (RG14 : numéro unique dans l'équipe).
 */
#[Fillable(['match_sheet_id', 'team_id', 'player_id', 'shirt_number', 'is_starter', 'is_captain'])]
class Lineup extends Model
{
    protected function casts(): array
    {
        return ['is_starter' => 'boolean', 'is_captain' => 'boolean'];
    }

    public function matchSheet(): BelongsTo
    {
        return $this->belongsTo(MatchSheet::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
