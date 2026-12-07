<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Joueur retenu dans une sélection de l'équipe nationale.
 */
#[Fillable(['selection_id', 'player_id', 'position', 'shirt_number', 'is_captain'])]
class SelectedPlayer extends Model
{
    protected function casts(): array
    {
        return ['is_captain' => 'boolean'];
    }

    public function selection(): BelongsTo
    {
        return $this->belongsTo(Selection::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
