<?php

namespace App\Support;

/**
 * Catálogo de permisos del sistema, agrupados por panel y sección.
 *
 * QUÉ HACE: es la única lista oficial de permisos. Cada clave se arma como
 * "panel.seccion.accion"; por ejemplo "cliente.propiedades.crear".
 *
 * RELACIONADO CON:
 *  - Tabla `permissions` (se carga desde database/sql/02_datos_iniciales.sql).
 *  - app/Policies/*, que consultan estos permisos con User::puede().
 *  - app/Filament/Esquemas/MatrizPermisos.php, que dibuja las casillas.
 *
 * PARA AGREGAR UN PERMISO: 1) súmalo aquí, 2) insértalo en la tabla
 * `permissions` con guard_name = 'web' y 3) ejecuta
 * `php artisan permission:cache-reset`.
 */
final class CatalogoPermisos
{
    /** Rol con acceso total. No se puede editar ni eliminar. */
    public const ROL_SUPER_ADMIN = 'Super Administrador';

    /** Nombre visible de cada panel. */
    public const PANELES = [
        'cliente' => 'Panel de clientes',
        'admin' => 'Panel de administrador',
    ];

    /** Secciones: clave => [etiqueta visible, acciones => etiqueta visible]. */
    public const SECCIONES = [
        'cliente.panel' => [
            'etiqueta' => 'Acceso al panel de clientes',
            'acciones' => ['acceder' => 'Puede entrar'],
        ],
        'cliente.propiedades' => [
            'etiqueta' => 'Propiedades',
            'acciones' => ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar'],
        ],
        'cliente.mapa' => [
            'etiqueta' => 'Mapa de propiedades',
            'acciones' => ['ver' => 'Ver'],
        ],
        'cliente.corredoras' => [
            'etiqueta' => 'Mis corredoras',
            'acciones' => ['crear' => 'Crear', 'editar' => 'Editar datos'],
        ],
        'admin.panel' => [
            'etiqueta' => 'Acceso al panel de administrador',
            'acciones' => ['acceder' => 'Puede entrar'],
        ],
        'admin.usuarios' => [
            'etiqueta' => 'Usuarios',
            'acciones' => ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar', 'bloquear' => 'Bloquear acceso'],
        ],
        'admin.permisos' => [
            'etiqueta' => 'Asignación de permisos',
            'acciones' => ['asignar' => 'Asignar roles y permisos a usuarios'],
        ],
        'admin.roles' => [
            'etiqueta' => 'Roles',
            'acciones' => ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar'],
        ],
        'admin.corredoras' => [
            'etiqueta' => 'Corredoras',
            'acciones' => ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar', 'bloquear' => 'Bloquear acceso', 'reasignar' => 'Cambiar de usuario'],
        ],
        'admin.propiedades' => [
            'etiqueta' => 'Propiedades',
            'acciones' => ['ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar'],
        ],
    ];

    /**
     * Devuelve todas las claves completas de permisos.
     * Relacionado con: las pruebas, que las comparan con la tabla `permissions`.
     *
     * @return list<string>
     */
    public static function todos(): array
    {
        $claves = [];

        foreach (self::SECCIONES as $seccion => $datos) {
            foreach (array_keys($datos['acciones']) as $accion) {
                $claves[] = "{$seccion}.{$accion}";
            }
        }

        return $claves;
    }
}
