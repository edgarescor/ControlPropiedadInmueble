<?php

namespace App\Models;

use App\Support\CatalogoPermisos;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

/**
 * Usuario del sistema: administrador, corredor o dueño. Tabla: `users`.
 *
 * QUÉ HACE: además de iniciar sesión, decide a qué panel entra
 * (canAccessPanel) y qué corredoras puede ver (getTenants).
 *
 * RELACIONADO CON:
 *  - Roles y permisos: trait HasRoles y app/Support/CatalogoPermisos.php.
 *  - Bloqueo: app/Http/Middleware/ExpulsarUsuarioBloqueado.php.
 */
class User extends Authenticatable implements FilamentUser, HasTenants
{
    use HasRoles, Notifiable, SoftDeletes;

    /** Guard usado por los roles y permisos (columna guard_name). */
    protected string $guard_name = 'web';

    /** El bloqueo no se asigna en masa: solo con bloquear() y desbloquear(). */
    protected $fillable = ['name', 'email', 'telefono', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'bloqueado_en' => 'datetime',
            'ultimo_acceso_en' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // Al eliminar (también en forma lógica) se cierran sus sesiones abiertas.
        static::deleted(fn (User $usuario) => $usuario->cerrarSesiones());

        // Al eliminar definitivamente, borra antes corredoras, propiedades y fotos.
        static::forceDeleting(function (User $usuario): void {
            $usuario->corredoras()->withTrashed()->get()->each->forceDelete();
        });
    }

    // ------------------------------------------------------------------
    //  Relaciones
    // ------------------------------------------------------------------

    /** Un usuario puede tener varias corredoras. Relacionado con: corredoras.user_id. */
    public function corredoras(): HasMany
    {
        return $this->hasMany(Corredora::class);
    }

    /** Un usuario puede tener varias propiedades. Relacionado con: propiedades.user_id. */
    public function propiedades(): HasMany
    {
        return $this->hasMany(Propiedad::class);
    }

    /** Administrador que aplicó el bloqueo. Relacionado con: users.bloqueado_por. */
    public function bloqueadoPor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'bloqueado_por')->withTrashed();
    }

    // ------------------------------------------------------------------
    //  Permisos
    // ------------------------------------------------------------------

    /** Indica si tiene el rol con acceso total. */
    public function esSuperAdmin(): bool
    {
        return $this->hasRole(CatalogoPermisos::ROL_SUPER_ADMIN);
    }

    /**
     * Consulta un permiso del catálogo; el Super Administrador siempre lo tiene.
     * Es el punto único que usan las políticas, páginas y paneles.
     */
    public function puede(string $permiso): bool
    {
        return $this->esSuperAdmin() || $this->checkPermissionTo($permiso);
    }

    // ------------------------------------------------------------------
    //  Acceso a paneles y corredoras (Filament)
    // ------------------------------------------------------------------

    /** Filament lo consulta al iniciar sesión y en cada página. */
    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->estaBloqueado() && $this->puede("{$panel->getId()}.panel.acceder");
    }

    /** Corredoras que aparecen en el selector de empresas. */
    public function getTenants(Panel $panel): Collection
    {
        return $this->corredoras()->where('activa', true)->orderBy('nombre')->get();
    }

    /**
     * Impide entrar a una corredora ajena o bloqueada escribiendo su dirección.
     * Consulta la base de datos para que un cambio del administrador rija al instante.
     */
    public function canAccessTenant(Model $tenant): bool
    {
        return $this->corredoras()->where('activa', true)->whereKey($tenant->getKey())->exists();
    }

    // ------------------------------------------------------------------
    //  Bloqueo de acceso
    // ------------------------------------------------------------------

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_en !== null;
    }

    /**
     * Bloquea al usuario y cierra sus sesiones.
     * Relacionado con: la acción "Bloquear" de UsuarioResource.
     */
    public function bloquear(?string $motivo, ?User $administrador): void
    {
        $this->forceFill([
            'bloqueado_en' => now(),
            'motivo_bloqueo' => $motivo,
            'bloqueado_por' => $administrador?->getKey(),
        ])->save();

        $this->cerrarSesiones();
    }

    /** Devuelve el acceso al usuario. */
    public function desbloquear(): void
    {
        $this->forceFill(['bloqueado_en' => null, 'motivo_bloqueo' => null, 'bloqueado_por' => null])->save();
    }

    /** Borra las sesiones guardadas e invalida la opción "Recordarme". */
    public function cerrarSesiones(): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $this->getKey())->delete();
        }

        if ($this->exists) {
            $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
        }
    }
}
