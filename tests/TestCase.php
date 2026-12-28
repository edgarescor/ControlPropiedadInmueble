<?php

namespace Tests;

use App\Models\Corredora;
use App\Models\Propiedad;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Base de las pruebas. Carga los mismos archivos SQL que se usan en producción,
 * así las pruebas también validan database/sql.
 */
abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    private static bool $baseCargada = false;

    protected function setUpTraits(): array
    {
        if (! self::$baseCargada) {
            $this->cargarBase();
            self::$baseCargada = true;
        }

        return parent::setUpTraits();
    }

    private function cargarBase(): void
    {
        $base = DB::connection()->getDatabaseName();

        // Seguro para no borrar nunca la base real.
        if (! str_ends_with($base, '_test')) {
            throw new RuntimeException("Las pruebas solo pueden usar una base terminada en _test, no {$base}.");
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (DB::select('SHOW TABLES') as $tabla) {
            DB::statement('DROP TABLE `'.array_values((array) $tabla)[0].'`');
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        foreach (['01_estructura', '02_datos_iniciales'] as $archivo) {
            DB::unprepared(file_get_contents(database_path("sql/{$archivo}.sql")));
        }

        DB::purge();
    }

    protected function crearUsuario(string $rol, string $email = 'usuario@prueba.test'): User
    {
        return User::create(['name' => "Usuario {$email}", 'email' => $email, 'password' => 'clave-segura'])->assignRole($rol);
    }

    protected function crearCorredora(User $usuario, string $nombre = 'Corredora Uno'): Corredora
    {
        return $usuario->corredoras()->save(new Corredora(['nombre' => $nombre]))->refresh();
    }

    /** @param array<string, mixed> $datos */
    protected function crearPropiedad(Corredora $corredora, array $datos = []): Propiedad
    {
        $propiedad = new Propiedad([
            'titulo' => 'Casa de prueba', 'operacion' => 'arriendo', 'tipo' => 'casa', 'estado' => 'disponible',
            'moneda' => 'CLP', 'valor' => 450000, 'comuna_id' => 13101, 'direccion' => 'Calle 123', ...$datos,
        ]);
        $propiedad->corredora()->associate($corredora);

        // Con una corredora activa, Filament asigna esa a todo lo que se crea.
        $activa = Filament::getTenant();
        Filament::setTenant(null, isQuiet: true);
        $propiedad->save();
        Filament::setTenant($activa, isQuiet: true);

        return $propiedad->refresh();
    }
}
