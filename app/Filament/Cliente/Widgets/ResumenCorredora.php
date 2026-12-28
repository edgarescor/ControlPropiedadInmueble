<?php

namespace App\Filament\Cliente\Widgets;

use App\Enums\EstadoPropiedad;
use App\Enums\Operacion;
use App\Models\Corredora;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Totales de la corredora activa en el escritorio del panel de clientes. */
class ResumenCorredora extends StatsOverviewWidget
{
    protected int|array|null $columns = ['default' => 2, 'lg' => 4];

    public static function canView(): bool
    {
        return auth()->user()->puede('cliente.propiedades.ver');
    }

    protected function getStats(): array
    {
        /** @var Corredora $corredora */
        $corredora = Filament::getTenant();

        return [
            Stat::make('Propiedades', $corredora->propiedades()->count())->icon('heroicon-o-home-modern'),
            Stat::make('Disponibles', $corredora->propiedades()->where('estado', EstadoPropiedad::Disponible)->count())->icon('heroicon-o-check-circle'),
            Stat::make('En arriendo', $corredora->propiedades()->where('operacion', Operacion::Arriendo)->count())->icon('heroicon-o-key'),
            Stat::make('En venta', $corredora->propiedades()->where('operacion', Operacion::Venta)->count())->icon('heroicon-o-banknotes'),
        ];
    }
}
