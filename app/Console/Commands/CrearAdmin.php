<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\CatalogoPermisos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Crea un Super Administrador, o convierte en uno a un usuario existente.
 *
 * Uso: php artisan control:crear-admin
 * Relacionado con: rol "Super Administrador" de 02_datos_iniciales.sql.
 */
class CrearAdmin extends Command
{
    protected $signature = 'control:crear-admin {--nombre=} {--email=}';

    protected $description = 'Crea un usuario con control total del sistema';

    public function handle(): int
    {
        $email = $this->option('email') ?? $this->ask('Correo electrónico');

        if ($usuario = User::withTrashed()->where('email', $email)->first()) {
            if (! $this->confirm("{$usuario->name} ya existe. ¿Darle control total y quitar cualquier bloqueo?")) {
                return self::FAILURE;
            }

            $usuario->trashed() && $usuario->restore();
            $usuario->desbloquear();
            $usuario->assignRole(CatalogoPermisos::ROL_SUPER_ADMIN);
            $this->info('Listo. Su contraseña no cambió.');

            return self::SUCCESS;
        }

        $datos = [
            'name' => $this->option('nombre') ?? $this->ask('Nombre completo'),
            'email' => $email,
            'password' => $this->secret('Contraseña (mínimo 8 caracteres)'),
        ];

        $validador = Validator::make($datos, [
            'name' => ['required', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'min:8'],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create($datos)->assignRole(CatalogoPermisos::ROL_SUPER_ADMIN);
        $this->info('Administrador creado. Entra en '.url('/admin'));

        return self::SUCCESS;
    }
}
