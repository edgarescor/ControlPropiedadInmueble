<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Corredoras\Pages\CrearCorredora;
use App\Filament\Admin\Resources\Corredoras\Pages\ListarCorredoras;
use App\Filament\Admin\Resources\Propiedades\Pages\CrearPropiedad;
use App\Filament\Admin\Resources\Propiedades\Pages\EditarPropiedad;
use App\Filament\Admin\Resources\Roles\Pages\CrearRol;
use App\Filament\Admin\Resources\Roles\Pages\EditarRol;
use App\Filament\Admin\Resources\Usuarios\Pages\CrearUsuario;
use App\Filament\Admin\Resources\Usuarios\Pages\EditarUsuario;
use App\Filament\Admin\Resources\Usuarios\Pages\ListarUsuarios;
use App\Filament\Admin\Resources\Usuarios\RelationManagers\CorredorasRelationManager;
use App\Models\Corredora;
use App\Models\Propiedad;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Panel de administrador: usuarios, permisos, bloqueos y corredoras. */
class AdministracionTest extends TestCase
{
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super = $this->crearUsuario('Super Administrador', 'super@prueba.test');
        $this->entrarComo($this->super);
    }

    private function entrarComo(User $usuario): void
    {
        $this->actingAs($usuario);
        Filament::setCurrentPanel('admin');
        Filament::bootCurrentPanel();
    }

    private function rol(string $nombre): int
    {
        return Role::findByName($nombre)->id;
    }

    public function test_todas_las_paginas_abren(): void
    {
        $corredora = $this->crearCorredora($this->crearUsuario('Corredor de propiedades'));
        $propiedad = $this->crearPropiedad($corredora);

        foreach (['', '/usuarios', '/usuarios/crear', "/usuarios/{$corredora->user_id}/editar", '/roles', '/roles/crear',
            '/roles/'.$this->rol('Administrador').'/editar', '/corredoras', '/corredoras/crear', "/corredoras/{$corredora->id}/editar",
            '/propiedades', '/propiedades/crear', "/propiedades/{$propiedad->id}", "/propiedades/{$propiedad->id}/editar", '/profile'] as $ruta) {
            $this->get("/admin{$ruta}")->assertOk();
        }
    }

    public function test_crea_un_usuario_con_rol_y_permisos_adicionales(): void
    {
        Livewire::test(CrearUsuario::class)
            ->fillForm([
                'name' => 'Nuevo', 'email' => 'nuevo@prueba.test', 'password' => 'clave-segura',
                'rol_ids' => [$this->rol('Corredor de propiedades')],
                'matriz' => ['admin_propiedades' => ['ver']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $usuario = User::where('email', 'nuevo@prueba.test')->sole();
        $this->assertTrue($usuario->puede('cliente.propiedades.crear'));
        $this->assertTrue($usuario->puede('admin.propiedades.ver'));
        $this->assertFalse($usuario->puede('admin.propiedades.editar'));
        $this->assertSame(['admin.propiedades.ver'], $usuario->permissions->pluck('name')->all());
    }

    public function test_editar_sin_contrasena_no_la_cambia_y_actualiza_permisos(): void
    {
        $usuario = $this->crearUsuario('Corredor de propiedades');
        $clave = $usuario->password;

        Livewire::test(EditarUsuario::class, ['record' => $usuario->id])
            ->fillForm(['name' => 'Otro nombre', 'rol_ids' => [$this->rol('Dueño de propiedades')]])
            ->call('save')
            ->assertHasNoFormErrors();

        $usuario = $usuario->fresh();
        $this->assertSame($clave, $usuario->password);
        $this->assertSame('Otro nombre', $usuario->name);
        $this->assertSame(['Dueño de propiedades'], $usuario->getRoleNames()->all());
    }

    public function test_un_administrador_comun_crea_clientes_pero_no_administradores(): void
    {
        $this->entrarComo($this->crearUsuario('Administrador', 'admin@prueba.test'));
        $datos = ['name' => 'Nuevo', 'email' => 'nuevo@prueba.test', 'password' => 'clave-segura'];

        Livewire::test(CrearUsuario::class)
            ->fillForm([...$datos, 'rol_ids' => [$this->rol('Super Administrador')]])
            ->call('create')->assertHasErrors(['data.rol_ids.0']);
        Livewire::test(CrearUsuario::class)
            ->fillForm([...$datos, 'rol_ids' => [$this->rol('Administrador')]])
            ->call('create')->assertHasErrors(['data.rol_ids.0']);
        Livewire::test(CrearUsuario::class)
            ->fillForm([...$datos, 'rol_ids' => [$this->rol('Corredor de propiedades')]])
            ->set('data.matriz.admin_roles', ['editar'])
            ->call('create')->assertHasNoFormErrors();

        // El campo de permisos estaba oculto, por lo que un valor forzado se ignora.
        $this->assertFalse(User::where('email', 'nuevo@prueba.test')->sole()->puede('admin.roles.editar'));
        $this->get("/admin/usuarios/{$this->super->id}/editar")->assertForbidden();
    }

    public function test_nadie_se_bloquea_ni_se_elimina_a_si_mismo(): void
    {
        $this->assertFalse($this->super->can('bloquear', $this->super));
        $this->assertFalse($this->super->can('delete', $this->super));
        $this->assertFalse($this->super->can('asignarPermisos', $this->super));

        Livewire::test(ListarUsuarios::class)->assertActionHidden(TestAction::make('bloquear')->table($this->super));
    }

    public function test_bloquea_desbloquea_elimina_y_restaura_usuarios(): void
    {
        $usuario = $this->crearUsuario('Corredor de propiedades');
        $lista = Livewire::test(ListarUsuarios::class);

        $lista->callAction(TestAction::make('bloquear')->table($usuario), ['motivo' => 'Prueba']);
        $this->assertTrue($usuario->fresh()->estaBloqueado());
        $this->assertSame($this->super->id, $usuario->fresh()->bloqueado_por);

        $lista->callAction(TestAction::make('desbloquear')->table($usuario->fresh()));
        $this->assertFalse($usuario->fresh()->estaBloqueado());

        $lista->callAction(TestAction::make('delete')->table($usuario->fresh()));
        $this->assertSoftDeleted($usuario);

        Livewire::test(EditarUsuario::class, ['record' => $usuario->id])->callAction('restore');
        $this->assertNotSoftDeleted($usuario);
    }

    public function test_reasignar_una_corredora_mueve_sus_propiedades(): void
    {
        $ana = $this->crearUsuario('Corredor de propiedades', 'ana@prueba.test');
        $beto = $this->crearUsuario('Corredor de propiedades', 'beto@prueba.test');
        $corredora = $this->crearCorredora($ana);
        $propiedad = $this->crearPropiedad($corredora);

        Livewire::test(ListarCorredoras::class)->callAction(TestAction::make('reasignar')->table($corredora), ['user_id' => $beto->id]);
        $this->assertSame($beto->id, $corredora->fresh()->user_id);
        $this->assertSame($beto->id, $propiedad->fresh()->user_id);
        $this->assertFalse($ana->canAccessTenant($corredora));
        $this->assertTrue($beto->canAccessTenant($corredora));

        Livewire::test(CorredorasRelationManager::class, ['ownerRecord' => $ana, 'pageClass' => EditarUsuario::class])
            ->callAction(TestAction::make('asignarExistente')->table(), ['corredora_id' => $corredora->id]);
        $this->assertSame($ana->id, $propiedad->fresh()->user_id);
    }

    public function test_crea_corredoras_para_un_usuario(): void
    {
        $ana = $this->crearUsuario('Corredor de propiedades', 'ana@prueba.test');

        Livewire::test(CrearCorredora::class)->fillForm(['user_id' => $ana->id, 'tipo' => 'corredora', 'nombre' => 'Una'])->call('create')->assertHasNoFormErrors();
        Livewire::test(CorredorasRelationManager::class, ['ownerRecord' => $ana, 'pageClass' => EditarUsuario::class])
            ->callAction(TestAction::make('create')->table(), ['tipo' => 'particular', 'nombre' => 'Otra'])->assertHasNoFormErrors();

        $this->assertSame(['Otra', 'Una'], $ana->corredoras()->orderBy('nombre')->pluck('nombre')->all());
    }

    public function test_crea_y_mueve_propiedades_entre_corredoras(): void
    {
        $una = $this->crearCorredora($this->crearUsuario('Corredor de propiedades', 'ana@prueba.test'), 'Una');
        $otra = $this->crearCorredora($this->crearUsuario('Corredor de propiedades', 'beto@prueba.test'), 'Otra');

        Livewire::test(CrearPropiedad::class)->fillForm([
            'corredora_id' => $una->id, 'operacion' => 'arriendo', 'estado' => 'disponible', 'titulo' => 'Depto', 'tipo' => 'departamento',
            'moneda' => 'CLP', 'valor' => '450.000', 'region_id' => 5, 'comuna_id' => 5109, 'direccion' => 'Calle 1',
        ])->call('create')->assertHasNoFormErrors();

        $propiedad = Propiedad::sole();
        $this->assertSame($una->user_id, $propiedad->user_id);
        $this->assertSame('450000.00', $propiedad->valor);

        Livewire::test(EditarPropiedad::class, ['record' => $propiedad->id])->fillForm(['corredora_id' => $otra->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame($otra->user_id, $propiedad->fresh()->user_id);
    }

    public function test_eliminar_definitivamente_borra_corredoras_propiedades_y_fotos(): void
    {
        Storage::fake('public');
        $usuario = $this->crearUsuario('Corredor de propiedades');
        $corredora = $this->crearCorredora($usuario);
        Storage::disk('public')->put('propiedades/a.jpg', 'foto');
        $this->crearPropiedad($corredora)->sincronizarFotos(['propiedades/a.jpg']);
        $usuario->delete();

        Livewire::test(EditarUsuario::class, ['record' => $usuario->id])->callAction('forceDelete');

        $this->assertNull(User::withTrashed()->find($usuario->id));
        $this->assertSame(0, Corredora::withTrashed()->count());
        $this->assertSame(0, Propiedad::withTrashed()->count());
        Storage::disk('public')->assertMissing('propiedades/a.jpg');
    }

    public function test_crea_y_edita_roles_pero_protege_al_super_administrador(): void
    {
        Livewire::test(CrearRol::class)
            ->fillForm(['name' => 'Solo lectura', 'matriz' => ['cliente_panel' => ['acceder'], 'cliente_propiedades' => ['ver']]])
            ->call('create')->assertHasNoFormErrors();

        $rol = Role::findByName('Solo lectura');
        $this->assertEqualsCanonicalizing(['cliente.panel.acceder', 'cliente.propiedades.ver'], $rol->permissions->pluck('name')->all());

        Livewire::test(EditarRol::class, ['record' => $rol->id])
            ->assertFormSet(['matriz.cliente_propiedades' => ['ver']])
            ->fillForm(['matriz.cliente_propiedades' => ['ver', 'crear']])
            ->call('save')->assertHasNoFormErrors();
        $this->assertTrue($rol->fresh()->hasPermissionTo('cliente.propiedades.crear'));

        $this->get('/admin/roles/'.$this->rol('Super Administrador').'/editar')->assertForbidden();
        $this->assertFalse($this->super->can('delete', Role::findByName('Super Administrador')));
    }
}
