<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Región de Chile. Tabla: `regiones`. El id es el código oficial (CUT).
 * Los datos se cargan desde database/sql/02_datos_iniciales.sql.
 */
class Region extends Model
{
    protected $table = 'regiones';

    public $timestamps = false;

    /** Comunas de la región. Relacionado con: comunas.region_id. */
    public function comunas(): HasMany
    {
        return $this->hasMany(Comuna::class);
    }
}
