<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Équipe (quartier). Elle s'inscrit aux tournois avec un effectif propre à chacun.
 */
#[Fillable(['name', 'neighborhood', 'logo_path'])]
class Team extends Model
{
    protected function casts(): array
    {
        return [];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }
}
