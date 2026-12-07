<?php

namespace App\Models;

use App\Enums\BadgeStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Badge nominatif d'un membre de la commission, valable une période et révocable (RG18).
 */
#[Fillable(['number', 'committee_member_id', 'role', 'valid_from', 'valid_until', 'status', 'revoked_at'])]
class Badge extends Model
{
    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_until' => 'date', 'revoked_at' => 'datetime', 'status' => BadgeStatus::class];
    }

    public function committeeMember(): BelongsTo
    {
        return $this->belongsTo(CommitteeMember::class);
    }
}
