# Control Inmueble

Sistema para administrar propiedades en arriendo y venta, para corredores y dueños.

- **Panel de clientes:** `/app`. Cada usuario cambia entre sus corredoras y ve solo las propiedades de la que tiene activa.
- **Panel de administrador:** `/admin`. Usuarios, roles y permisos, bloqueos, corredoras y todas las propiedades.

Laravel 12 · Filament 5 · PHP 8.2 o superior · MariaDB 10.6 o superior.

## Instalación

Necesitas Composer y las extensiones de PHP `intl`, `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `fileinfo` y `gd`. No necesitas Node.

1. Instala las dependencias y crea la configuración:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Crea la base de datos y escribe sus datos en `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). Pon también la dirección del sitio en `APP_URL`; las fotos dependen de ella.

3. Carga las tablas **en este orden**, desde phpMyAdmin o la terminal. No uses `php artisan migrate`.

   ```bash
   mariadb -u USUARIO -p control_inmueble < database/sql/01_estructura.sql
   mariadb -u USUARIO -p control_inmueble < database/sql/02_datos_iniciales.sql
   ```

4. Publica la carpeta de fotos y crea tu administrador:

   ```bash
   php artisan storage:link
   php artisan control:crear-admin
   ```

5. Para probar en tu computador: `php artisan serve` y abre <http://127.0.0.1:8000/admin>. Usa `APP_URL=http://127.0.0.1:8000`.

### Datos de prueba (opcional)

`database/sql/03_datos_demo.sql` crea tres cuentas con contraseña `demo1234`: `admin@demo.test`, `corredor@demo.test` y `dueno@demo.test`. No lo cargues en producción.

### En producción

- La raíz pública del sitio debe ser la carpeta `public/`, nunca la del proyecto.
- En `.env`: `APP_ENV=production`, `APP_DEBUG=false` y `APP_URL` con `https://`. Sin https, el teléfono no entrega su ubicación.
- Instala con `composer install --no-dev --optimize-autoloader` y luego ejecuta `php artisan optimize`.
- Las fotos llegan a 8 MB: en PHP usa `upload_max_filesize=12M` y `post_max_size=64M`.
- Configura las variables `MAIL_*`. Sin ellas, "¿Ha olvidado su contraseña?" no envía correos.
- `storage/` y `bootstrap/cache/` deben tener permiso de escritura.

## Cómo está organizado

| Qué | Dónde |
| --- | --- |
| Tablas y descripción de cada columna | `database/sql/01_estructura.sql` |
| Lista de permisos | `app/Support/CatalogoPermisos.php` |
| Quién puede hacer qué | `app/Policies/` |
| Relaciones y reglas de datos | `app/Models/` |
| Configuración de los paneles | `app/Providers/Filament/` |
| Pantallas del cliente y del administrador | `app/Filament/Cliente/`, `app/Filament/Admin/` |
| Formularios compartidos | `app/Filament/Esquemas/` |
| Colores | `public/css/control-inmueble.css` |
| Mapas | `public/js/mapas.js` |

### Relaciones

- Un usuario tiene varias corredoras; cada corredora tiene un solo usuario (`corredoras.user_id`).
- Un usuario tiene varias propiedades; cada propiedad tiene un solo usuario (`propiedades.user_id`).
- Cada propiedad pertenece a una corredora. La base de datos obliga a que ambas tengan el mismo usuario, y al cambiar el usuario de una corredora sus propiedades se mueven con ella.
- Un dueño sin empresa usa una corredora de tipo `particular` ("Propiedades propias").

### Permisos

- El rol define los permisos base; a cada usuario se le pueden sumar otros. Para quitarle un permiso que viene del rol, crea otro rol.
- **Super Administrador** tiene acceso total y no se puede editar.
- **Administrador** gestiona usuarios clientes, corredoras y propiedades, pero no roles ni otros administradores.
- `admin.permisos.asignar` y `admin.roles.editar` permiten ampliar el acceso de otros: entrégalos solo a personas de confianza.

### Cambiar la base de datos

Escribe un archivo nuevo en `database/sql/` (por ejemplo `04_agregar_columna.sql`) con su `ALTER TABLE` y un `COMMENT` por columna. Actualiza también `01_estructura.sql` para instalaciones nuevas.

## Mapas

Usan OpenStreetMap, que no pide clave ni cobro, pero está pensado para uso moderado. Si el sitio llega a tener mucho tráfico, cambia el proveedor en `public/js/mapas.js` y `app/Services/Geocodificador.php`.

## Pruebas

Crea una base vacía `control_inmueble_test` y da acceso al usuario de `.env`. Las pruebas la borran y la cargan desde `database/sql`.

```bash
php artisan test
```

## Aviso de Composer

`composer audit` informa un problema en `openspout`, que Filament usa para importar hojas de cálculo. La versión corregida exige un PHP más nuevo que 8.2. Este sistema no importa archivos, por lo que no queda expuesto; actualízala si subes la versión de PHP.
