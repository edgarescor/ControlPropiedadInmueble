<?php

namespace App\Providers;

use App\Policies\RolPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

/** Configuración general de la aplicación. */
class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // El modelo Role es de un paquete, por eso su política se registra a mano.
        // Las demás (User, Corredora, Propiedad) las encuentra Laravel por su nombre.
        Gate::policy(Role::class, RolPolicy::class);

        // Las tablas se manejan con database/sql/*.sql. Esto impide que un
        // `migrate:fresh` o `db:wipe` borre la base de datos en producción.
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Si APP_URL usa https, todos los enlaces se generan con https.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
