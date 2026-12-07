<?php

namespace App\Models;

use App\Enums\PlayerCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Joueur : fiche unique, réutilisée pour tous les tournois (RG1).
 */
#[Fillable(['last_name', 'first_name', 'birth_date', 'category', 'phone', 'neighborhood', 'photo_path', 'photo_consent', 'archived_at'])]
// RG10 : le téléphone et la date de naissance ne sortent jamais dans une réponse publique sérialisée.
#[Hidden(['phone', 'birth_date'])]
class Player extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'category' => PlayerCategory::class,
            'photo_consent' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /** Nom affiché : « NOM Prénom ». */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => mb_strtoupper($this->last_name).' '.$this->first_name);
    }

    public function rosterEntries(): HasMany
    {
        return $this->hasMany(RosterEntry::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    /** Joueurs non archivés, proposés dans les listes de saisie. */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * RG1 : cherche les fiches qui ressemblent à celle-ci.
     * Doublon possible = même nom et prénom (sans tenir compte de la casse),
     * et même date de naissance ou même téléphone quand ils sont renseignés.
     *
     * @return Collection<int, Player>
     */
    public static function possibleDuplicates(string $lastName, string $firstName, ?string $birthDate, ?string $phone, ?int $ignoreId = null)
    {
        $phone = self::normalizePhone($phone);

        return self::query()
            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower(trim($lastName))])
            ->whereRaw('LOWER(first_name) = ?', [mb_strtolower(trim($firstName))])
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->get()
            ->filter(function (Player $p) use ($birthDate, $phone) {
                // Sans date ni téléphone, l'homonymie seule suffit à alerter.
                if (! $birthDate && ! $phone) {
                    return true;
                }

                return ($birthDate && $p->birth_date?->isSameDay(Carbon::parse($birthDate)))
                    || ($phone && self::normalizePhone($p->phone) === $phone);
            })
            ->values();
    }

    /** Garde uniquement les chiffres, pour comparer « 77 123 45 67 » et « 771234567 ». */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return $digits === '' ? null : $digits;
    }
}
