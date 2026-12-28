<?php

namespace App\Providers\Filament;

use App\Filament\Cliente\Pages\EditarCorredora;
use App\Filament\Cliente\Pages\RegistrarCorredora;
use App\Http\Middleware\AvisarSinCorredoras;
use App\Models\Corredora;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * PANEL DE CLIENTES (/app): corredores y dueños de propiedades.
 *
 * Usa multitenancy: la corredora activa va en la dirección (/app/los-robles)
 * y Filament filtra automáticamente las propiedades por ella.
 * Relacionado con: User::getTenants(), User::canAccessTenant() y Corredora.
 */
class ClientePanelProvider extends PanelProvider
{
    use ConfiguraPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configuracionComun($panel)
            ->default()
            // El id también es el prefijo de los permisos: cliente.panel.acceder.
            ->id('cliente')
            ->path('app')
            ->authMiddleware([AvisarSinCorredoras::class])
            ->tenant(Corredora::class, slugAttribute: 'slug', ownershipRelationship: 'corredora')
            ->tenantRegistration(RegistrarCorredora::class)
            ->tenantProfile(EditarCorredora::class)
            ->discoverResources(in: app_path('Filament/Cliente/Resources'), for: 'App\Filament\Cliente\Resources')
            ->discoverPages(in: app_path('Filament/Cliente/Pages'), for: 'App\Filament\Cliente\Pages')
            ->discoverWidgets(in: app_path('Filament/Cliente/Widgets'), for: 'App\Filament\Cliente\Widgets')
            ->pages([Dashboard::class]);
    }
}
