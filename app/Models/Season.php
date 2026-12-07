<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Saison sportive : une licence est valable une saison (RG12).
 */
#[Fillable(['label', 'starts_on', 'ends_on'])]
class Season extends Model
{
    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    /** Saison en cours à la date du jour, s'il y en a une. */
    public static function current(): ?self
    {
        return self::whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())->first();
    }
}
