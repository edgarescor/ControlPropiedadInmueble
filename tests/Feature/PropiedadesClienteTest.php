<?php

namespace Tests\Feature;

use App\Filament\Cliente\Pages\EditarCorredora;
use App\Filament\Cliente\Pages\RegistrarCorredora;
use App\Filament\Cliente\Resources\Propiedades\Pages\CrearPropiedad;
use App\Filament\Cliente\Resources\Propiedades\Pages\EditarPropiedad;
use App\Filament\Cliente\Resources\Propiedades\Pages\ListarPropiedades;
use App\Filament\Cliente\Resources\Propiedades\Pages\VerPropiedad;
use App\Models\Corredora;
use App\Models\Propiedad;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Panel de clientes: propiedades, fotos, mapa y corredoras. */
class PropiedadesClienteTest extends TestCase
{
    private User $usuario;

    private Corredora $corredora;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->usuario = $this->crearUsuario('Corredor de propiedades');
        $this->corredora = $this->crearCorredora($this->usuario);
        $this->actingAs($this->usuario);
        Filament::setCurrentPanel('cliente');
        Filament::setTenant($this->corredora);
        Filament::bootCurrentPanel();
    }

    /** @return array<string, mixed> */
    private function formulario(array $cambios = []): array
    {
        return [
            'operacion' => 'venta', 'estado' => 'disponible', 'titulo' => 'Casa nueva', 'tipo' => 'casa',
            'moneda' => 'UF', 'valor' => '8.950,50', 'valor_gastos_comunes' => '95.000',
            'aplica_contribuciones' => true, 'valor_contribuciones' => '285.000',
            'region_id' => 13, 'comuna_id' => 13123, 'direccion' => 'Av. Providencia 100',
            'latitud' => -33.42, 'longitud' => -70.61, 'superficie_util' => '62,5', ...$cambios,
        ];
    }

    public function test_crea_una_propiedad_con_fotos_y_montos_en_formato_chileno(): void
    {
        Livewire::test(CrearPropiedad::class)
            ->fillForm($this->formulario(['fotos_rutas' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]))
            ->call('create')
            ->assertHasNoFormErrors();

        $propiedad = Propiedad::sole();
        $this->assertSame($this->usuario->id, $propiedad->user_id);
        $this->assertSame($this->corredora->id, $propiedad->corredora_id);
        $this->assertSame('8950.50', $propiedad->valor);
        $this->assertSame('95000.00', $propiedad->valor_gastos_comunes);
        $this->assertSame('285000.00', $propiedad->valor_contribuciones);
        $this->assertEquals(62.5, $propiedad->superficie_util);
        $this->assertSame('UF 8.950,50', $propiedad->valorFormateado());
        $this->assertStringStartsWith('CI-', $propiedad->codigo);
        $this->assertCount(2, $propiedad->fotos);
        Storage::disk('public')->assertExists($propiedad->fotos_rutas);

        Livewire::test(VerPropiedad::class, ['record' => $propiedad->id])->assertOk()->assertSee('UF 8.950,50')->assertSee('$285.000 por trimestre');
        Livewire::test(ListarPropiedades::class)->assertCanSeeTableRecords([$propiedad])->assertSee($propiedad->fotos[0]->ruta);
    }

    public function test_valida_montos_y_campos_obligatorios(): void
    {
        Livewire::test(CrearPropiedad::class)
            ->fillForm($this->formulario(['valor' => '450.00.0', 'titulo' => null, 'comuna_id' => null, 'latitud' => 95]))
            ->call('create')
            ->assertHasFormErrors(['valor', 'titulo' => 'required', 'comuna_id' => 'required', 'latitud']);

        $this->assertSame(0, Propiedad::count());
    }

    public function test_editar_conserva_los_datos_y_permite_ordenar_y_quitar_fotos(): void
    {
        $propiedad = $this->crearPropiedad($this->corredora, ['valor' => 1250000, 'aplica_contribuciones' => true, 'valor_contribuciones' => 1000]);
        foreach (['x.jpg', 'y.jpg', 'z.jpg'] as $nombre) {
            Storage::disk('public')->put("propiedades/{$nombre}", 'foto');
        }
        $propiedad->sincronizarFotos(['propiedades/x.jpg', 'propiedades/y.jpg', 'propiedades/z.jpg']);

        Livewire::test(EditarPropiedad::class, ['record' => $propiedad->id])
            ->assertFormSet(['valor' => '1.250.000', 'region_id' => 13, 'comuna_id' => 13101])
            ->fillForm(['fotos_rutas' => ['propiedades/z.jpg', 'propiedades/x.jpg'], 'aplica_contribuciones' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $propiedad->refresh();
        $this->assertSame('1250000.00', $propiedad->valor);
        $this->assertNull($propiedad->valor_contribuciones);
        $this->assertSame(['propiedades/z.jpg', 'propiedades/x.jpg'], $propiedad->fotos_rutas);
        $this->assertSame('propiedades/z.jpg', $propiedad->portada->ruta);
        Storage::disk('public')->assertMissing('propiedades/y.jpg');
        Storage::disk('public')->assertExists('propiedades/z.jpg');
    }

    public function test_rechaza_la_ruta_de_una_foto_ajena(): void
    {
        $propiedad = $this->crearPropiedad($this->corredora);

        Livewire::test(EditarPropiedad::class, ['record' => $propiedad->id])
            ->set('data.fotos_rutas', ['k' => 'propiedades/de-otro.jpg'])
            ->call('save')
            ->assertHasFormErrors(['fotos_rutas']);
    }

    public function test_el_codigo_es_unico_solo_dentro_de_la_corredora(): void
    {
        $this->crearPropiedad($this->corredora, ['codigo' => 'A-1']);
        $this->crearPropiedad($this->crearCorredora($this->usuario, 'Otra'), ['codigo' => 'B-1']);

        Livewire::test(CrearPropiedad::class)->fillForm($this->formulario(['codigo' => 'A-1']))->call('create')->assertHasFormErrors(['codigo' => 'unique']);
        Livewire::test(CrearPropiedad::class)->fillForm($this->formulario(['codigo' => 'B-1']))->call('create')->assertHasNoFormErrors();
    }

    public function test_sin_permiso_no_puede_crear_editar_ni_eliminar(): void
    {
        $propiedad = $this->crearPropiedad($this->corredora);
        $this->usuario->syncRoles([]);
        $this->usuario->syncPermissions(['cliente.panel.acceder', 'cliente.propiedades.ver']);

        $this->get('/app/corredora-uno/propiedades')->assertOk()->assertDontSee('Agregar propiedad');
        $this->get('/app/corredora-uno/propiedades/crear')->assertForbidden();
        $this->get("/app/corredora-uno/propiedades/{$propiedad->id}/editar")->assertForbidden();
        $this->get('/app/corredora-uno/mapa')->assertForbidden();
        $this->assertFalse($this->usuario->can('delete', $propiedad));
    }

    public function test_busca_la_direccion_en_el_mapa(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '-33.4263123', 'lon' => '-70.6170456']])]);

        Livewire::test(CrearPropiedad::class)
            ->fillForm($this->formulario(['latitud' => null, 'longitud' => null]))
            ->callAction(TestAction::make('buscarDireccion')->schemaComponent())
            ->assertFormSet(['latitud' => -33.4263123, 'longitud' => -70.6170456]);

        Http::assertSent(fn ($r): bool => $r['q'] === 'Av. Providencia 100, Providencia, Metropolitana de Santiago, Chile');
    }

    public function test_si_el_buscador_falla_se_puede_seguir(): void
    {
        Http::fake(['*' => Http::response(null, 500)]);

        Livewire::test(CrearPropiedad::class)
            ->fillForm($this->formulario(['latitud' => null, 'longitud' => null]))
            ->callAction(TestAction::make('buscarDireccion')->schemaComponent())
            ->assertNotified('No encontramos esa dirección')
            ->call('create')->assertHasNoFormErrors();
    }

    public function test_registra_y_edita_corredoras_propias(): void
    {
        Livewire::test(RegistrarCorredora::class)
            ->fillForm(['tipo' => 'corredora', 'nombre' => 'Corredora Uno', 'rut' => '76.086.428-5'])
            ->call('register')
            ->assertHasNoFormErrors();

        $nueva = $this->usuario->corredoras()->latest('id')->first();
        $this->assertSame('corredora-uno-2', $nueva->slug);
        $this->assertSame('76086428-5', $nueva->rut);

        Livewire::test(RegistrarCorredora::class)
            ->fillForm(['tipo' => 'corredora', 'nombre' => 'X', 'rut' => '76.086.428-1'])
            ->call('register')
            ->assertHasFormErrors(['rut']);

        Livewire::test(EditarCorredora::class)->fillForm(['nombre' => 'Nombre nuevo'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Nombre nuevo', $this->corredora->fresh()->nombre);
    }
}
