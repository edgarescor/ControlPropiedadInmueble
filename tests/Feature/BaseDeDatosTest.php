<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CatalogoPermisos;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Comprueba los archivos de database/sql. */
class BaseDeDatosTest extends TestCase
{
    public function test_todas_las_tablas_y_columnas_tienen_descripcion(): void
    {
        $base = DB::connection()->getDatabaseName();

        $this->assertSame([], DB::select('SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = ? AND column_comment = ""', [$base]));
        $this->assertSame([], DB::select('SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_comment = ""', [$base]));
    }

    public function test_los_permisos_del_sql_coinciden_con_el_catalogo(): void
    {
        $this->assertEqualsCanonicalizing(CatalogoPermisos::todos(), Permission::pluck('name')->all());
    }

    public function test_estan_todas_las_regiones_y_comunas(): void
    {
        $this->assertSame(16, DB::table('regiones')->count());
        $this->assertSame(346, DB::table('comunas')->count());
    }

    public function test_la_base_impide_que_una_propiedad_tenga_otro_usuario_que_su_corredora(): void
    {
        $propiedad = $this->crearPropiedad($this->crearCorredora($this->crearUsuario('Corredor de propiedades')));
        $otro = $this->crearUsuario('Corredor de propiedades', 'otro@prueba.test');

        $this->expectException(QueryException::class);
        DB::table('propiedades')->where('id', $propiedad->id)->update(['user_id' => $otro->id]);
    }

    public function test_los_datos_demo_funcionan(): void
    {
        // Se quitan las órdenes de transacción para no cerrar la transacción de la prueba.
        $sql = str_replace(['START TRANSACTION;', 'COMMIT;'], '', file_get_contents(database_path('sql/03_datos_demo.sql')));
        DB::unprepared($sql);

        $corredor = User::where('email', 'corredor@demo.test')->sole();
        $this->assertTrue(Hash::check('demo1234', $corredor->password));
        $this->assertTrue($corredor->hasRole('Corredor de propiedades'));
        $this->assertSame(2, $corredor->corredoras()->count());
        $this->assertSame(4, $corredor->propiedades()->count());
        $this->assertTrue(User::where('email', 'admin@demo.test')->sole()->esSuperAdmin());
    }

    public function test_el_comando_crea_un_super_administrador(): void
    {
        $this->artisan('control:crear-admin')
            ->expectsQuestion('Correo electrónico', 'jefe@prueba.test')
            ->expectsQuestion('Nombre completo', 'Jefe')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'clave-segura')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'jefe@prueba.test')->sole()->esSuperAdmin());
    }
}
