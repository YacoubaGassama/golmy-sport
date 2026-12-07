<?php

namespace App\Models;

use App\Enums\DiplomaType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Diplôme remis à un joueur (distinction de tournoi ou homme du match).
 */
#[Fillable(['number', 'type', 'tournament_id', 'game_id', 'player_id', 'awarded_on'])]
class Diploma extends Model
{
    protected function casts(): array
    {
        return ['awarded_on' => 'date', 'type' => DiplomaType::class];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
