<?php

namespace App\Models;

use App\Enums\EstadoPropiedad;
use App\Enums\Moneda;
use App\Enums\Operacion;
use App\Enums\TipoPropiedad;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Propiedad en arriendo o venta. Tabla: `propiedades`.
 *
 * REGLA IMPORTANTE: user_id siempre es el usuario de la corredora. Nunca se
 * pide en un formulario; lo asigna este modelo y lo protege la base de datos.
 *
 * RELACIONADO CON:
 *  - app/Filament/Esquemas/FormularioPropiedad.php (formulario de ambos paneles).
 *  - app/Policies/PropiedadPolicy.php (quién puede hacer qué).
 */
class Propiedad extends Model
{
    use SoftDeletes;

    protected $table = 'propiedades';

    protected $fillable = [
        'codigo', 'titulo', 'descripcion', 'operacion', 'tipo', 'estado',
        'moneda', 'valor', 'valor_gastos_comunes', 'aplica_contribuciones',
        'valor_contribuciones', 'rol_avaluo', 'dormitorios', 'banos',
        'estacionamientos', 'superficie_util', 'superficie_total',
        'comuna_id', 'direccion', 'complemento', 'latitud', 'longitud',
    ];

    protected function casts(): array
    {
        return [
            'operacion' => Operacion::class,
            'tipo' => TipoPropiedad::class,
            'estado' => EstadoPropiedad::class,
            'moneda' => Moneda::class,
            'valor' => 'decimal:2',
            'valor_gastos_comunes' => 'decimal:2',
            'valor_contribuciones' => 'decimal:2',
            'aplica_contribuciones' => 'boolean',
            'latitud' => 'float',
            'longitud' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Propiedad $propiedad): void {
            // Copia el usuario desde la corredora (una propiedad = un solo usuario).
            if ($propiedad->isDirty('corredora_id') || ! $propiedad->user_id) {
                $propiedad->user_id = Corredora::withTrashed()
                    ->whereKey($propiedad->corredora_id)
                    ->value('user_id');
            }

            // Si no aplica contribuciones, no se guarda un monto antiguo.
            if (! $propiedad->aplica_contribuciones) {
                $propiedad->valor_contribuciones = null;
            }
        });

        // Código automático basado en el id: CI-00001.
        static::created(function (Propiedad $propiedad): void {
            if (blank($propiedad->codigo)) {
                $propiedad->codigo = 'CI-'.str_pad((string) $propiedad->getKey(), 5, '0', STR_PAD_LEFT);
                $propiedad->saveQuietly();
            }
        });

        // Al eliminar definitivamente, borra las fotos una a una para quitar los archivos.
        static::forceDeleting(function (Propiedad $propiedad): void {
            $propiedad->fotos()->get()->each->delete();
        });
    }

    /** Único usuario de la propiedad. Relacionado con: propiedades.user_id. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /** Corredora (tenant). Filament usa esta relación para filtrar por empresa. */
    public function corredora(): BelongsTo
    {
        return $this->belongsTo(Corredora::class)->withTrashed();
    }

    /** Comuna donde está ubicada. Relacionado con: propiedades.comuna_id. */
    public function comuna(): BelongsTo
    {
        return $this->belongsTo(Comuna::class);
    }

    /** Fotos en el orden elegido por el usuario. */
    public function fotos(): HasMany
    {
        return $this->hasMany(PropiedadFoto::class)->orderBy('orden');
    }

    /** Foto de portada: la primera de la galería. */
    public function portada(): HasOne
    {
        return $this->hasOne(PropiedadFoto::class)->ofMany('orden', 'min');
    }

    /**
     * Rutas de las fotos ya guardadas.
     * Relacionado con: el campo "fotos_rutas" del formulario, que las usa para
     * mostrar la galería y para rechazar rutas que no sean de esta propiedad.
     */
    protected function fotosRutas(): Attribute
    {
        return Attribute::get(fn (): array => $this->fotos()->pluck('ruta')->all())->withoutObjectCaching();
    }

    /** Valor con formato chileno, por ejemplo "$450.000" o "UF 3.500". */
    public function valorFormateado(): string
    {
        return $this->moneda->formatear($this->valor);
    }

    /** Dirección completa en una línea para listados, fichas y mapa. */
    public function direccionCompleta(): string
    {
        return collect([$this->direccion, $this->complemento, $this->comuna?->nombre])->filter()->implode(', ');
    }

    /**
     * Deja la galería igual a la lista recibida: agrega, reordena y elimina.
     * Relacionado con: app/Filament/Concerns/GuardaFotosPropiedad.php.
     *
     * @param  array<string>  $rutas  Rutas en el orden en que deben mostrarse.
     */
    public function sincronizarFotos(array $rutas): void
    {
        $rutas = array_values(array_unique($rutas));
        $actuales = $this->fotos()->get()->keyBy('ruta');

        $actuales->reject(fn (PropiedadFoto $foto): bool => in_array($foto->ruta, $rutas, true))->each->delete();

        foreach ($rutas as $orden => $ruta) {
            $foto = $actuales->get($ruta) ?? new PropiedadFoto(['propiedad_id' => $this->getKey(), 'ruta' => $ruta]);
            $foto->fill(['orden' => $orden])->save();
        }
    }
}
