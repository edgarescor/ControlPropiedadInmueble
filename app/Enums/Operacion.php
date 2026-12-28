<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Calificación de la propiedad: para arriendo o para la venta.
 * Relacionado con: columna propiedades.operacion.
 */
enum Operacion: string implements HasColor, HasLabel
{
    case Arriendo = 'arriendo';
    case Venta = 'venta';

    public function getLabel(): string
    {
        return match ($this) {
            self::Arriendo => 'Arriendo',
            self::Venta => 'Venta',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Arriendo => 'primary',
            self::Venta => 'gray',
        };
    }
}
