<?php

namespace App\Models;

use App\Enums\LicenseStatus;
use App\Enums\PlayerCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Licence d'un joueur pour une saison (RG11, RG12).
 */
#[Fillable(['number', 'player_id', 'season_id', 'team_id', 'category', 'photo_path', 'issued_on', 'status', 'status_reason'])]
class License extends Model
{
    protected function casts(): array
    {
        return ['issued_on' => 'date', 'category' => PlayerCategory::class, 'status' => LicenseStatus::class];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
