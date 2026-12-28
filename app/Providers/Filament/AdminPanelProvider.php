<?php

namespace App\Providers\Filament;

use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * PANEL DE ADMINISTRADOR (/admin): control total de usuarios, permisos,
 * corredoras y propiedades. No usa multitenancy: ve los datos de todos.
 */
class AdminPanelProvider extends PanelProvider
{
    use ConfiguraPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configuracionComun($panel)
            // El id también es el prefijo de los permisos: admin.panel.acceder.
            ->id('admin')
            ->path('admin')
            ->navigationGroups(['Accesos', 'Inmuebles'])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->pages([Dashboard::class]);
    }
}
