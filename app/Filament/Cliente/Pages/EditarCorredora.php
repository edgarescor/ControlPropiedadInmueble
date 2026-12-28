<?php

namespace App\Filament\Cliente\Pages;

use App\Filament\Esquemas\FormularioCorredora;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Schema;

/**
 * Edita los datos de la corredora activa.
 * El permiso necesario es cliente.corredoras.editar (ver CorredoraPolicy::update).
 */
class EditarCorredora extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Datos de la corredora';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'md' => 2])->components(FormularioCorredora::campos());
    }
}
