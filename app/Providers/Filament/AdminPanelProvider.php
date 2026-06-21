<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Filament admin panel provider.
 *
 * Module resource discovery strategy (see ADR-0001):
 * Native discoverResources() called once per module path.
 * No bridge package. Explicit, owned, zero third-party magic.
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
            ->colors(['primary' => Color::Amber])

            // Core app resources
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')

            // Catalog module resources (ADR-0001: native discovery)
            ->discoverResources(in: base_path('Modules/Catalog/app/Filament/Resources'), for: 'Modules\\Catalog\\Filament\\Resources')
            ->discoverPages(in: base_path('Modules/Catalog/app/Filament/Pages'), for: 'Modules\\Catalog\\Filament\\Pages')

            // Order module resources (ADR-0001: native discovery)
            ->discoverResources(in: base_path('Modules/Order/app/Filament/Resources'), for: 'Modules\\Order\\Filament\\Resources')
            ->discoverPages(in: base_path('Modules/Order/app/Filament/Pages'), for: 'Modules\\Order\\Filament\\Pages')

            ->pages([Dashboard::class])
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
