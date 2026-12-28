<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Comuna de Chile. Tabla: `comunas`. El id es el código oficial (CUT).
 * Los datos se cargan desde database/sql/02_datos_iniciales.sql.
 */
class Comuna extends Model
{
    protected $table = 'comunas';

    public $timestamps = false;

    /** Región a la que pertenece. Relacionado con: comunas.region_id. */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}
