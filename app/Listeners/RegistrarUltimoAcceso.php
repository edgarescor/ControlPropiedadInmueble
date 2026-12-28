<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Guarda la fecha del último inicio de sesión en users.ultimo_acceso_en.
 * Laravel lo conecta solo con el evento Login por el tipo del parámetro.
 * Relacionado con: la columna "Último acceso" de UsuarioResource.
 */
class RegistrarUltimoAcceso
{
    public function handle(Login $evento): void
    {
        if ($evento->user instanceof User) {
            $evento->user->forceFill(['ultimo_acceso_en' => now()])->saveQuietly();
        }
    }
}
