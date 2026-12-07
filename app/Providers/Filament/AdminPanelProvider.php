<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Espace d’administration de la commission sportive, sur /admin (§8).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Thème bleu et blanc, aux couleurs de l'écusson de Golmy.
            ->brandName('Golmy Sport')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('images/favicon.png'))
            ->colors([
                // Bleu de l'écusson, décliné en nuances (600 = boutons, 700 = survol).
                'primary' => array_map(fn (string $hex) => Color::convertToOklch($hex), [
                    50 => '#eef2ff', 100 => '#dfe5ff', 200 => '#c2ccff', 300 => '#9aa8f7', 400 => '#6b7cec',
                    500 => '#3e52d6', 600 => '#1f35bd', 700 => '#1428a0', 800 => '#12237f', 900 => '#0f1d66', 950 => '#0a1240',
                ]),
                'info' => Color::Sky,
                'gray' => Color::Slate,
            ])
            ->darkMode(false)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.theme'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn () => view('filament.ausg-credit', ['class' => 'golmy-ausg--login']))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.ausg-credit', ['class' => 'golmy-ausg--sidebar']))
            ->navigationGroups(['Compétitions', 'Joueurs', 'Administration'])
            ->globalSearchKeyBindings(['ctrl+k'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
