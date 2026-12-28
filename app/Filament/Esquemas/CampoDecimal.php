<?php

namespace App\Filament\Esquemas;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

/**
 * Campo numérico con formato chileno: 1.250.000,50.
 *
 * QUÉ HACE: muestra puntos de miles mientras se escribe y entrega un número
 * normal (1250000.5) al guardar. Evita que "450.000" se guarde como 450.
 * Relacionado con: montos y superficies de FormularioPropiedad.
 */
class CampoDecimal
{
    public static function make(string $nombre, string $etiqueta, float $maximo = 999_999_999_999): TextInput
    {
        return TextInput::make($nombre)
            ->label($etiqueta)
            ->inputMode('decimal')
            ->autocomplete(false)
            ->mask(RawJs::make("\$money(\$input, ',', '.', 2)"))
            ->formatStateUsing(fn ($state): ?string => self::mostrar($state))
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($maximo): void {
                $numero = self::leer($value);

                if ($numero === null) {
                    $fail('Ingresa un número válido, por ejemplo 450.000 o 1.250,5.');
                } elseif ($numero > $maximo) {
                    $fail('El número ingresado es demasiado grande.');
                }
            })
            ->dehydrateStateUsing(fn ($state): ?float => self::leer($state));
    }

    /** Número de la base de datos => texto chileno. */
    public static function mostrar(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $texto = number_format((float) $valor, 2, ',', '.');

        return str_ends_with($texto, ',00') ? substr($texto, 0, -3) : $texto;
    }

    /** Texto chileno => número. Devuelve null si está vacío o no es válido. */
    public static function leer(mixed $texto): ?float
    {
        $texto = trim((string) $texto);

        if (! preg_match('/^(\d{1,3}(\.\d{3})+|\d+)(,\d{1,2})?$/', $texto)) {
            return null;
        }

        return (float) str_replace(['.', ','], ['', '.'], $texto);
    }
}
