<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Corredora;
use App\Models\Propiedad;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Totales del sistema. Cada cifra aparece solo si el usuario puede ver esa sección. */
class ResumenSistema extends StatsOverviewWidget
{
    protected int|array|null $columns = ['default' => 2, 'lg' => 4];

    protected function getStats(): array
    {
        $usuario = auth()->user();
        $cifras = [];

        if ($usuario->puede('admin.usuarios.ver')) {
            $cifras[] = Stat::make('Usuarios', User::count())->icon('heroicon-o-users');
            $cifras[] = Stat::make('Bloqueados', User::whereNotNull('bloqueado_en')->count())->icon('heroicon-o-lock-closed');
        }

        if ($usuario->puede('admin.corredoras.ver')) {
            $cifras[] = Stat::make('Corredoras', Corredora::count())->icon('heroicon-o-building-office-2');
        }

        if ($usuario->puede('admin.propiedades.ver')) {
            $cifras[] = Stat::make('Propiedades', Propiedad::count())->icon('heroicon-o-home-modern');
        }

        return $cifras;
    }
}
