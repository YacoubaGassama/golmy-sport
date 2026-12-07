<?php

namespace App\Models;

use App\Enums\SelectionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sélection de l'équipe nationale de Golmy (RG19 : visible du public une fois publiée).
 */
#[Fillable(['competition', 'selection_date', 'coach', 'staff', 'status', 'published_at'])]
class Selection extends Model
{
    protected function casts(): array
    {
        return ['selection_date' => 'date', 'published_at' => 'datetime', 'status' => SelectionStatus::class];
    }

    public function selectedPlayers(): HasMany
    {
        return $this->hasMany(SelectedPlayer::class);
    }
}
