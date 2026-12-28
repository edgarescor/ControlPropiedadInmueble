<?php

namespace App\Filament\Admin\Resources\Corredoras\Pages;

use App\Filament\Admin\Resources\Corredoras\CorredoraResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/** Listado de corredoras. */
class ListarCorredoras extends ListRecords
{
    protected static string $resource = CorredoraResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->icon('heroicon-o-plus')];
    }
}
