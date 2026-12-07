<?php

namespace App\Providers;

use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // En développement, signale les relations chargées une par une (requêtes N+1)
        // et les attributs inexistants, au lieu de les laisser passer.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Les sections de formulaire prennent toute la largeur.
        Section::configureUsing(fn (Section $section) => $section->columnSpanFull());
    }
}
