<?php

namespace App\Filament\Esquemas;

use App\Support\CatalogoPermisos;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Arr;

/**
 * Casillas de permisos agrupadas por panel y sección.
 *
 * Los permisos llevan puntos ("cliente.propiedades.ver") y Filament usa los
 * puntos para anidar datos; por eso aquí la sección se escribe con guion bajo:
 * matriz.cliente_propiedades => ['ver', 'crear'].
 *
 * RELACIONADO CON: CatalogoPermisos (origen de las casillas), RolResource
 * (permisos del rol) y UsuarioResource (permisos adicionales del usuario).
 */
class MatrizPermisos
{
    /** @return array<int, Section> Una sección por panel. */
    public static function componentes(): array
    {
        $secciones = [];

        foreach (CatalogoPermisos::PANELES as $panel => $titulo) {
            $grupos = [];

            foreach (CatalogoPermisos::SECCIONES as $clave => $datos) {
                if (str_starts_with($clave, "{$panel}.")) {
                    $grupos[] = Fieldset::make($datos['etiqueta'])->columns(1)->schema([
                        CheckboxList::make('matriz.'.str_replace('.', '_', $clave))
                            ->hiddenLabel()
                            ->options($datos['acciones'])
                            ->bulkToggleable(count($datos['acciones']) > 1)
                            ->columns(['default' => 2]),
                    ]);
                }
            }

            $secciones[] = Section::make($titulo)->columns(['default' => 1, 'lg' => 2])->schema($grupos);
        }

        return $secciones;
    }

    /**
     * Lista de permisos => estado del formulario.
     *
     * @param  iterable<string>  $permisos
     * @return array<string, list<string>>
     */
    public static function aFormulario(iterable $permisos): array
    {
        $permisos = collect($permisos);

        return Arr::mapWithKeys(CatalogoPermisos::SECCIONES, fn (array $datos, string $clave): array => [
            str_replace('.', '_', $clave) => array_values(array_filter(
                array_map('strval', array_keys($datos['acciones'])),
                fn (string $accion): bool => $permisos->contains("{$clave}.{$accion}"),
            )),
        ]);
    }

    /**
     * Estado del formulario => lista de permisos. Ignora claves desconocidas.
     *
     * @param  array<string, array<string>|null>  $matriz
     * @return list<string>
     */
    public static function aPermisos(array $matriz): array
    {
        return array_values(array_filter(
            CatalogoPermisos::todos(),
            function (string $permiso) use ($matriz): bool {
                [$panel, $seccion, $accion] = explode('.', $permiso);

                return in_array($accion, $matriz["{$panel}_{$seccion}"] ?? [], true);
            },
        ));
    }
}
