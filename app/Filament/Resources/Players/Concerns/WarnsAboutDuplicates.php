<?php

namespace App\Filament\Resources\Players\Concerns;

use App\Filament\Resources\Players\PlayerResource;
use App\Models\Player;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * RG1 : avant d'enregistrer une fiche joueur, on cherche les doublons possibles.
 * S'il y en a, on prévient l'administrateur et on bloque jusqu'à ce qu'il coche la case de confirmation.
 */
trait WarnsAboutDuplicates
{
    /** Noms des fiches qui ressemblent à celle en cours de saisie (affiche la case de confirmation). */
    public array $duplicates = [];

    protected function checkDuplicates(?int $ignoreId = null): void
    {
        $data = $this->form->getRawState();

        if (! empty($data['confirm_not_duplicate'])) {
            return;
        }

        $found = Player::possibleDuplicates(
            $data['last_name'] ?? '', $data['first_name'] ?? '', $data['birth_date'] ?? null, $data['phone'] ?? null, $ignoreId,
        );

        if ($found->isEmpty()) {
            return;
        }

        $this->duplicates = $found->map(fn (Player $p) => $p->full_name)->all();

        $list = $found->map(fn (Player $p) => sprintf(
            '<a href="%s" class="underline" target="_blank">%s</a>%s',
            e(PlayerResource::getUrl('edit', ['record' => $p])),
            e($p->full_name),
            $p->birth_date ? ' — né(e) le '.$p->birth_date->format('d/m/Y') : '',
        ))->implode('<br>');

        Notification::make()
            ->title('Doublon possible')
            ->body(new HtmlString("Une fiche ressemble à celle-ci :<br>{$list}<br>Vérifiez avant de continuer."))
            ->warning()->persistent()->send();

        $this->halt();
    }
}
