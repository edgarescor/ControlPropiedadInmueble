<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Situación comercial de la propiedad.
 * Relacionado con: columna propiedades.estado.
 */
enum EstadoPropiedad: string implements HasColor, HasLabel
{
    case Disponible = 'disponible';
    case Reservada = 'reservada';
    case Arrendada = 'arrendada';
    case Vendida = 'vendida';
    case Pausada = 'pausada';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Disponible => 'success',
            self::Reservada => 'warning',
            self::Arrendada, self::Vendida => 'info',
            self::Pausada => 'gray',
        };
    }
}
