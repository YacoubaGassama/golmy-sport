<?php

namespace App\Models;

use App\Enums\MatchSheetStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Feuille de match : compositions, événements, homme du match ; verrouillée une fois validée (RG15, RG16).
 */
#[Fillable(['game_id', 'referee_name', 'man_of_the_match_id', 'status', 'validated_by', 'validated_at'])]
class MatchSheet extends Model
{
    protected function casts(): array
    {
        return ['validated_at' => 'datetime', 'status' => MatchSheetStatus::class];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function manOfTheMatch(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'man_of_the_match_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function lineups(): HasMany
    {
        return $this->hasMany(Lineup::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class);
    }
}
