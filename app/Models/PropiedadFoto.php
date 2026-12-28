<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Foto de una propiedad. Tabla: `propiedad_fotos`.
 * La foto con orden 0 es la portada.
 */
class PropiedadFoto extends Model
{
    protected $table = 'propiedad_fotos';

    protected $fillable = ['propiedad_id', 'ruta', 'orden'];

    /**
     * Al borrar el registro también borra el archivo del disco.
     * Se espera a que termine la transacción para no perder la foto si algo falla.
     */
    protected static function booted(): void
    {
        static::deleted(function (PropiedadFoto $foto): void {
            DB::afterCommit(fn () => Storage::disk('public')->delete($foto->ruta));
        });
    }

    /** Propiedad dueña de la foto. Relacionado con: propiedad_fotos.propiedad_id. */
    public function propiedad(): BelongsTo
    {
        return $this->belongsTo(Propiedad::class);
    }

    /** Dirección web pública de la foto. Requiere `php artisan storage:link`. */
    public function url(): string
    {
        return Storage::disk('public')->url($this->ruta);
    }
}
