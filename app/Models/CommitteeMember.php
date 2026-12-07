<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Membre de la commission sportive (reçoit un badge ; peut avoir un compte administrateur).
 */
#[Fillable(['last_name', 'first_name', 'role', 'phone', 'photo_path', 'user_id'])]
class CommitteeMember extends Model
{
    protected function casts(): array
    {
        return [];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class);
    }
}
