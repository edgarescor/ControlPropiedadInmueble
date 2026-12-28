<?php

namespace App\Filament\Cliente\Resources\Propiedades\Pages;

use App\Filament\Cliente\Resources\Propiedades\PropiedadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/** Listado de propiedades de la corredora activa. */
class ListarPropiedades extends ListRecords
{
    protected static string $resource = PropiedadResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar propiedad')->icon('heroicon-o-plus')];
    }
}
