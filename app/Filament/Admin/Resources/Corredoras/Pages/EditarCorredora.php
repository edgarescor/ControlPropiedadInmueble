<?php

namespace App\Filament\Admin\Resources\Corredoras\Pages;

use App\Filament\Acciones\AccionesCorredora;
use App\Filament\Admin\Resources\Corredoras\CorredoraResource;
use App\Models\Corredora;
use Filament\Resources\Pages\EditRecord;

/** Edita una corredora y su relación con el usuario. */
class EditarCorredora extends EditRecord
{
    protected static string $resource = CorredoraResource::class;

    public function getSubheading(): ?string
    {
        /** @var Corredora $corredora */
        $corredora = $this->getRecord();

        return 'Usuario: '.$corredora->usuario?->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            AccionesCorredora::reasignar(),
            AccionesCorredora::bloquear(),
            AccionesCorredora::desbloquear(),
            ...CorredoraResource::accionesEliminar(),
        ];
    }
}
