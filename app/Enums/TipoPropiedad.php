<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Tipo de inmueble.
 * Relacionado con: columna propiedades.tipo.
 */
enum TipoPropiedad: string implements HasLabel
{
    case Casa = 'casa';
    case Departamento = 'departamento';
    case Oficina = 'oficina';
    case Local = 'local';
    case Bodega = 'bodega';
    case Estacionamiento = 'estacionamiento';
    case Terreno = 'terreno';
    case Parcela = 'parcela';

    public function getLabel(): string
    {
        return match ($this) {
            self::Local => 'Local comercial',
            default => ucfirst($this->value),
        };
    }
}
