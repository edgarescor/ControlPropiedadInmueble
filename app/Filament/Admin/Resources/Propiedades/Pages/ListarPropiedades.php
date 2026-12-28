<?php

namespace App\Filament\Admin\Resources\Propiedades\Pages;

use App\Filament\Admin\Resources\Propiedades\PropiedadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/** Listado de propiedades de todas las corredoras. */
class ListarPropiedades extends ListRecords
{
    protected static string $resource = PropiedadResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Agregar propiedad')->icon('heroicon-o-plus')];
    }
}
