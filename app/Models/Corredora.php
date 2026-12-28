<?php

namespace App\Models;

use App\Enums\TipoCorredora;
use Filament\Models\Contracts\HasName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Corredora: es el TENANT del panel de clientes. Tabla: `corredoras`.
 *
 * QUÉ HACE: separa los registros de cada empresa para la que trabaja un
 * corredor. Un dueño sin empresa usa una corredora de tipo "particular".
 *
 * RELACIONADO CON:
 *  - ClientePanelProvider::panel(), que la registra con ->tenant().
 *  - User::getTenants(), que decide cuáles ve cada usuario.
 */
class Corredora extends Model implements HasName
{
    use SoftDeletes;

    protected $table = 'corredoras';

    /**
     * `user_id` y `activa` no están aquí a propósito: solo se cambian con
     * reasignarA(), bloquear() y desbloquear(), o al crear el registro.
     */
    protected $fillable = ['tipo', 'nombre', 'rut', 'email', 'telefono', 'direccion'];

    protected $attributes = ['activa' => true, 'tipo' => 'corredora'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCorredora::class,
            'activa' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Genera la dirección web (slug) una sola vez, para no romper enlaces guardados.
        static::creating(function (Corredora $corredora): void {
            $corredora->slug ??= self::generarSlug($corredora->nombre);
        });

        // Al eliminar definitivamente, borra antes sus propiedades y fotos.
        static::forceDeleting(function (Corredora $corredora): void {
            $corredora->propiedades()->withTrashed()->get()->each->forceDelete();
        });
    }

    /** Único usuario de la corredora. Relacionado con: corredoras.user_id. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /** Propiedades de la corredora. Filament usa esta relación para el multitenancy. */
    public function propiedades(): HasMany
    {
        return $this->hasMany(Propiedad::class);
    }

    /**
     * Cambia el usuario que administra la corredora.
     * Las propiedades cambian de usuario por la llave foránea compuesta
     * `propiedades_corredora_user_fk` (ON UPDATE CASCADE).
     */
    public function reasignarA(User $usuario): void
    {
        $this->forceFill(['user_id' => $usuario->getKey()])->save();
        $this->setRelation('usuario', $usuario);
    }

    /** Impide que el cliente entre a esta corredora. Ver User::canAccessTenant(). */
    public function bloquear(): void
    {
        $this->forceFill(['activa' => false])->save();
    }

    /** Devuelve el acceso a la corredora. */
    public function desbloquear(): void
    {
        $this->forceFill(['activa' => true])->save();
    }

    /** Nombre que muestra Filament en el selector de empresas. */
    public function getFilamentName(): string
    {
        return $this->nombre;
    }

    /** Crea un slug único a partir del nombre: "Los Robles" => "los-robles". */
    private static function generarSlug(string $nombre): string
    {
        // "new" es la dirección de la página de registro del panel de clientes.
        $base = Str::slug($nombre) ?: 'corredora';
        $base = in_array($base, ['new', 'login', 'logout', 'profile', 'password-reset'], true) ? "{$base}-1" : $base;
        $slug = $base;

        for ($i = 2; self::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
