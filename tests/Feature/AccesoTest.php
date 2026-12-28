<?php

namespace Tests\Feature;

use App\Filament\Paginas\IniciarSesion;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Acceso a paneles, bloqueo y aislamiento entre corredoras. */
class AccesoTest extends TestCase
{
    public function test_cada_rol_entra_solo_a_su_panel(): void
    {
        $cliente = $this->crearUsuario('Dueño de propiedades');
        $this->crearCorredora($cliente, 'Mia');
        $this->actingAs($cliente)->get('/admin')->assertForbidden();
        $this->actingAs($cliente)->get('/app')->assertRedirect('/app/mia');
        $this->actingAs($cliente)->get('/app/mia')->assertOk();

        $this->flushSession();
        $admin = $this->crearUsuario('Administrador', 'admin@prueba.test');
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/app')->assertForbidden();
        $this->actingAs($admin)->get('/admin/roles')->assertForbidden();
    }

    public function test_un_cliente_sin_corredoras_llega_a_crear_la_primera(): void
    {
        $cliente = $this->crearUsuario('Corredor de propiedades');
        $this->actingAs($cliente)->get('/app')->assertRedirect('/app/new');
        $this->actingAs($cliente)->get('/app/new')->assertOk();
    }

    public function test_un_cliente_sin_corredoras_ni_permiso_ve_un_aviso(): void
    {
        $cliente = $this->crearUsuario('Corredor de propiedades');
        $cliente->roles->first()->revokePermissionTo('cliente.corredoras.crear');

        $this->actingAs($cliente->fresh())->get('/app')->assertForbidden()->assertSee('No tienes corredoras disponibles');
    }

    public function test_no_se_puede_entrar_a_una_corredora_ajena_ni_bloqueada(): void
    {
        $ana = $this->crearUsuario('Corredor de propiedades', 'ana@prueba.test');
        $beto = $this->crearUsuario('Corredor de propiedades', 'beto@prueba.test');
        $deAna = $this->crearCorredora($ana, 'De Ana');
        $this->crearCorredora($beto, 'De Beto');

        $this->actingAs($ana)->get('/app/de-beto/propiedades')->assertNotFound();
        $this->actingAs($ana)->get('/app/de-ana/propiedades')->assertOk();

        $deAna->bloquear();
        $this->actingAs($ana)->get('/app/de-ana/propiedades')->assertNotFound();
    }

    public function test_las_propiedades_no_se_mezclan_entre_corredoras_del_mismo_usuario(): void
    {
        $ana = $this->crearUsuario('Corredor de propiedades');
        $uno = $this->crearCorredora($ana, 'Uno');
        $dos = $this->crearCorredora($ana, 'Dos');
        $propiedad = $this->crearPropiedad($uno, ['titulo' => 'Casa exclusiva de Uno', 'latitud' => -33.4, 'longitud' => -70.6]);

        $this->actingAs($ana)->get('/app/uno/propiedades')->assertSee('Casa exclusiva de Uno');
        $this->actingAs($ana)->get('/app/dos/propiedades')->assertOk()->assertDontSee('Casa exclusiva de Uno');
        $this->actingAs($ana)->get('/app/uno/mapa')->assertSee('Casa exclusiva de Uno');
        $this->actingAs($ana)->get('/app/dos/mapa')->assertOk()->assertDontSee('Casa exclusiva de Uno');
        $this->actingAs($ana)->get("/app/uno/propiedades/{$propiedad->id}/editar")->assertOk();
        $this->actingAs($ana)->get("/app/dos/propiedades/{$propiedad->id}")->assertNotFound();
        $this->actingAs($ana)->get("/app/dos/propiedades/{$propiedad->id}/editar")->assertNotFound();
    }

    public function test_un_usuario_bloqueado_no_puede_iniciar_sesion_y_ve_el_motivo(): void
    {
        $cliente = $this->crearUsuario('Corredor de propiedades');
        $cliente->bloquear('No pagó', null);
        Filament::setCurrentPanel('cliente');

        Livewire::test(IniciarSesion::class)
            ->fillForm(['email' => $cliente->email, 'password' => 'clave-segura'])
            ->call('authenticate')
            ->assertHasFormErrors(['email' => 'Tu cuenta está bloqueada. Contacta al administrador.']);

        // Con una contraseña incorrecta no se revela que la cuenta existe ni que está bloqueada.
        Livewire::test(IniciarSesion::class)
            ->fillForm(['email' => $cliente->email, 'password' => 'incorrecta'])
            ->call('authenticate')
            ->assertHasFormErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);

        $this->assertGuest();
    }

    public function test_al_iniciar_sesion_se_guarda_el_ultimo_acceso(): void
    {
        $cliente = $this->crearUsuario('Corredor de propiedades');
        Filament::setCurrentPanel('cliente');

        Livewire::test(IniciarSesion::class)
            ->fillForm(['email' => $cliente->email, 'password' => 'clave-segura'])
            ->call('authenticate')->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($cliente);
        $this->assertNotNull($cliente->fresh()->ultimo_acceso_en);
    }

    public function test_bloquear_expulsa_a_quien_ya_estaba_conectado(): void
    {
        $cliente = $this->crearUsuario('Corredor de propiedades');
        $this->crearCorredora($cliente, 'Mia');
        DB::table('sessions')->insert(['id' => 'abierta', 'user_id' => $cliente->id, 'payload' => '', 'last_activity' => time()]);

        $cliente->bloquear(null, null);

        $this->assertDatabaseMissing('sessions', ['id' => 'abierta']);
        $this->actingAs($cliente)->get('/app/mia')->assertRedirect('/app/login');
        $this->assertGuest();
    }

    public function test_el_modo_oscuro_esta_deshabilitado(): void
    {
        $this->assertFalse(Filament::getPanel('cliente')->hasDarkMode());
        $this->assertFalse(Filament::getPanel('admin')->hasDarkMode());
        $this->get('/app/login')->assertOk()->assertSee('images/logo.svg');
    }
}
