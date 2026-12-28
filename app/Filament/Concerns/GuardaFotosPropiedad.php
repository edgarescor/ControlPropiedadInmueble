<?php

namespace App\Filament\Concerns;

use App\Models\Propiedad;

/**
 * Guarda la galería de fotos al crear o editar una propiedad.
 *
 * El campo "fotos_rutas" no es una columna: se separa de los datos antes de
 * guardar y luego se sincroniza con la tabla `propiedad_fotos`.
 * Relacionado con: Propiedad::sincronizarFotos() y las páginas Crear/Editar.
 */
trait GuardaFotosPropiedad
{
    /** @var array<string>|null */
    private ?array $fotosRutas = null;

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    protected function separarFotos(array $datos): array
    {
        if (array_key_exists('fotos_rutas', $datos)) {
            $this->fotosRutas = $datos['fotos_rutas'] ?? [];
            unset($datos['fotos_rutas']);
        }

        return $datos;
    }

    protected function guardarFotos(): void
    {
        if ($this->fotosRutas === null) {
            return;
        }

        /** @var Propiedad $propiedad */
        $propiedad = $this->getRecord();
        $propiedad->sincronizarFotos($this->fotosRutas);
        $this->fotosRutas = null;
    }
}
