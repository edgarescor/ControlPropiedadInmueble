-- =====================================================================
--  CONTROL INMUEBLE · 01_estructura.sql
--  Motor: MariaDB 10.6 o superior · Juego de caracteres: utf8mb4
-- ---------------------------------------------------------------------
--  Este archivo reemplaza a las migraciones de Laravel. Orden de carga:
--    1) 01_estructura.sql       Tablas, relaciones y descripciones.
--    2) 02_datos_iniciales.sql  Regiones, comunas, permisos y roles.
--    3) 03_datos_demo.sql       OPCIONAL: usuarios y propiedades de prueba.
--
--  Este archivo NO borra tablas: si ya existen, la carga se detiene.
--
--  Relaciones principales:
--    users 1 ──── N corredoras   (un usuario tiene varias corredoras;
--                                 una corredora tiene un solo usuario)
--    users 1 ──── N propiedades  (un usuario tiene varias propiedades;
--                                 una propiedad tiene un solo usuario)
--    corredoras 1 ── N propiedades      (multitenancy: tenant = corredora)
--    propiedades 1 ── N propiedad_fotos
--
--  Para leer las descripciones desde la base de datos:
--    SHOW FULL COLUMNS FROM propiedades;
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
--  1. USUARIOS Y ACCESO
-- ---------------------------------------------------------------------

CREATE TABLE `users` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único del usuario',
  `name`              VARCHAR(255)    NOT NULL COMMENT 'Nombre completo del usuario',
  `email`             VARCHAR(255)    NOT NULL COMMENT 'Correo electrónico; se usa para iniciar sesión y no se repite',
  `telefono`          VARCHAR(30)         NULL DEFAULT NULL COMMENT 'Teléfono de contacto del usuario',
  `email_verified_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha en que se verificó el correo (campo estándar de Laravel)',
  `password`          VARCHAR(255)    NOT NULL COMMENT 'Contraseña cifrada con bcrypt; nunca se guarda en texto plano',
  `remember_token`    VARCHAR(100)        NULL DEFAULT NULL COMMENT 'Token de la opción "Recordarme"; se renueva al bloquear al usuario',
  `bloqueado_en`      TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de bloqueo del acceso; NULL significa que el usuario está activo',
  `motivo_bloqueo`    VARCHAR(255)        NULL DEFAULT NULL COMMENT 'Motivo del bloqueo escrito por el administrador',
  `bloqueado_por`     BIGINT UNSIGNED     NULL DEFAULT NULL COMMENT 'Administrador que aplicó el bloqueo (users.id)',
  `ultimo_acceso_en`  TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha del último inicio de sesión correcto',
  `created_at`        TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de creación del registro',
  `updated_at`        TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de la última modificación',
  `deleted_at`        TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de eliminación lógica; NULL significa que el registro está vigente',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_bloqueado_en_index` (`bloqueado_en`),
  KEY `users_bloqueado_por_index` (`bloqueado_por`),
  CONSTRAINT `users_bloqueado_por_fk` FOREIGN KEY (`bloqueado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuarios del sistema: administradores, corredores y dueños de propiedades';

CREATE TABLE `password_reset_tokens` (
  `email`      VARCHAR(255) NOT NULL COMMENT 'Correo del usuario que pidió recuperar su contraseña',
  `token`      VARCHAR(255) NOT NULL COMMENT 'Token cifrado incluido en el enlace de recuperación',
  `created_at` TIMESTAMP        NULL DEFAULT NULL COMMENT 'Fecha de emisión; el token vence según config/auth.php',
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Solicitudes vigentes de recuperación de contraseña (tabla estándar de Laravel)';

CREATE TABLE `sessions` (
  `id`            VARCHAR(255)    NOT NULL COMMENT 'Identificador de la sesión guardado en la cookie',
  `user_id`       BIGINT UNSIGNED     NULL DEFAULT NULL COMMENT 'Usuario dueño de la sesión (users.id); NULL si es un visitante',
  `ip_address`    VARCHAR(45)         NULL DEFAULT NULL COMMENT 'Dirección IP desde la que se conecta (IPv4 o IPv6)',
  `user_agent`    TEXT                NULL COMMENT 'Navegador y dispositivo utilizados',
  `payload`       LONGTEXT        NOT NULL COMMENT 'Contenido de la sesión serializado por Laravel',
  `last_activity` INT             NOT NULL COMMENT 'Última actividad en formato Unix timestamp',
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Sesiones abiertas; al bloquear a un usuario se borran las suyas para expulsarlo de inmediato';

-- ---------------------------------------------------------------------
--  2. ROLES Y PERMISOS (estructura del paquete spatie/laravel-permission)
-- ---------------------------------------------------------------------

CREATE TABLE `permissions` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único del permiso',
  `name`       VARCHAR(125)    NOT NULL COMMENT 'Clave con formato panel.seccion.accion, por ejemplo cliente.propiedades.crear',
  `guard_name` VARCHAR(125)    NOT NULL COMMENT 'Guard de autenticación de Laravel; este sistema siempre usa web',
  `created_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de creación del registro',
  `updated_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de la última modificación',
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Permisos por sección del sistema; el catálogo está en app/Support/CatalogoPermisos.php';

CREATE TABLE `roles` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único del rol',
  `name`       VARCHAR(125)    NOT NULL COMMENT 'Nombre visible del rol, por ejemplo Corredor de propiedades',
  `guard_name` VARCHAR(125)    NOT NULL COMMENT 'Guard de autenticación de Laravel; este sistema siempre usa web',
  `created_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de creación del registro',
  `updated_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de la última modificación',
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Roles: grupos de permisos que se asignan a los usuarios';

CREATE TABLE `model_has_permissions` (
  `permission_id` BIGINT UNSIGNED NOT NULL COMMENT 'Permiso otorgado (permissions.id)',
  `model_type`    VARCHAR(255)    NOT NULL COMMENT 'Clase del modelo que recibe el permiso; aquí siempre App\\Models\\User',
  `model_id`      BIGINT UNSIGNED NOT NULL COMMENT 'Usuario que recibe el permiso (users.id)',
  PRIMARY KEY (`permission_id`, `model_id`, `model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`, `model_type`),
  CONSTRAINT `model_has_permissions_permission_id_fk` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Permisos adicionales dados directamente a un usuario, además de los de su rol';

CREATE TABLE `model_has_roles` (
  `role_id`    BIGINT UNSIGNED NOT NULL COMMENT 'Rol asignado (roles.id)',
  `model_type` VARCHAR(255)    NOT NULL COMMENT 'Clase del modelo que recibe el rol; aquí siempre App\\Models\\User',
  `model_id`   BIGINT UNSIGNED NOT NULL COMMENT 'Usuario que recibe el rol (users.id)',
  PRIMARY KEY (`role_id`, `model_id`, `model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`, `model_type`),
  CONSTRAINT `model_has_roles_role_id_fk` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Roles asignados a cada usuario';

CREATE TABLE `role_has_permissions` (
  `permission_id` BIGINT UNSIGNED NOT NULL COMMENT 'Permiso incluido en el rol (permissions.id)',
  `role_id`       BIGINT UNSIGNED NOT NULL COMMENT 'Rol que contiene el permiso (roles.id)',
  PRIMARY KEY (`permission_id`, `role_id`),
  KEY `role_has_permissions_role_id_index` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_fk` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_fk` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Permisos que contiene cada rol';

-- ---------------------------------------------------------------------
--  3. TERRITORIO (división político-administrativa de Chile)
-- ---------------------------------------------------------------------

CREATE TABLE `regiones` (
  `id`     TINYINT UNSIGNED  NOT NULL COMMENT 'Código oficial de la región (CUT de SUBDERE), por ejemplo 13',
  `nombre` VARCHAR(100)      NOT NULL COMMENT 'Nombre oficial de la región',
  `orden`  TINYINT UNSIGNED  NOT NULL COMMENT 'Posición de norte a sur para mostrarla en los listados',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Las 16 regiones de Chile';

CREATE TABLE `comunas` (
  `id`        SMALLINT UNSIGNED NOT NULL COMMENT 'Código oficial de la comuna (CUT de SUBDERE), por ejemplo 13123',
  `region_id` TINYINT UNSIGNED  NOT NULL COMMENT 'Región a la que pertenece la comuna (regiones.id)',
  `nombre`    VARCHAR(100)      NOT NULL COMMENT 'Nombre oficial de la comuna',
  PRIMARY KEY (`id`),
  KEY `comunas_region_id_nombre_index` (`region_id`, `nombre`),
  CONSTRAINT `comunas_region_id_fk` FOREIGN KEY (`region_id`) REFERENCES `regiones` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Las 346 comunas de Chile';

-- ---------------------------------------------------------------------
--  4. CORREDORAS (tenants)
-- ---------------------------------------------------------------------

CREATE TABLE `corredoras` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único de la corredora',
  `user_id`    BIGINT UNSIGNED NOT NULL COMMENT 'Único usuario que administra la corredora (users.id)',
  `tipo`       ENUM('corredora','particular') NOT NULL DEFAULT 'corredora' COMMENT 'corredora = empresa de corretaje; particular = cartera propia de un dueño',
  `nombre`     VARCHAR(150)    NOT NULL COMMENT 'Nombre visible en el selector de empresas',
  `slug`       VARCHAR(170)    NOT NULL COMMENT 'Nombre usado en la dirección web: /app/{slug}',
  `rut`        VARCHAR(12)         NULL DEFAULT NULL COMMENT 'RUT de la empresa sin puntos y con guion, por ejemplo 76543210-3',
  `email`      VARCHAR(255)        NULL DEFAULT NULL COMMENT 'Correo de contacto de la corredora',
  `telefono`   VARCHAR(30)         NULL DEFAULT NULL COMMENT 'Teléfono de contacto de la corredora',
  `direccion`  VARCHAR(255)        NULL DEFAULT NULL COMMENT 'Dirección comercial de la corredora',
  `activa`     TINYINT(1)      NOT NULL DEFAULT 1 COMMENT '1 = el cliente puede entrar; 0 = acceso bloqueado por el administrador',
  `created_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de creación del registro',
  `updated_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de la última modificación',
  `deleted_at` TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de eliminación lógica; NULL significa que el registro está vigente',
  PRIMARY KEY (`id`),
  UNIQUE KEY `corredoras_slug_unique` (`slug`),
  UNIQUE KEY `corredoras_id_user_id_unique` (`id`, `user_id`) COMMENT 'Necesaria para la llave foránea compuesta de propiedades',
  KEY `corredoras_user_id_index` (`user_id`),
  CONSTRAINT `corredoras_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Empresas (tenants) entre las que puede cambiar cada usuario cliente';

-- ---------------------------------------------------------------------
--  5. PROPIEDADES
-- ---------------------------------------------------------------------

CREATE TABLE `propiedades` (
  `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador único de la propiedad',
  `user_id`               BIGINT UNSIGNED NOT NULL COMMENT 'Único usuario al que pertenece el registro; siempre es el usuario de la corredora',
  `corredora_id`          BIGINT UNSIGNED NOT NULL COMMENT 'Corredora (tenant) que administra la propiedad (corredoras.id)',
  `codigo`                VARCHAR(30)         NULL DEFAULT NULL COMMENT 'Código interno; si se deja vacío se genera uno como CI-00001',
  `titulo`                VARCHAR(150)    NOT NULL COMMENT 'Título breve de la propiedad',
  `descripcion`           TEXT                NULL COMMENT 'Descripción libre de la propiedad',
  `operacion`             ENUM('arriendo','venta') NOT NULL COMMENT 'Calificación: propiedad para arriendo o propiedad para la venta',
  `tipo`                  ENUM('casa','departamento','oficina','local','bodega','estacionamiento','terreno','parcela') NOT NULL COMMENT 'Tipo de inmueble',
  `estado`                ENUM('disponible','reservada','arrendada','vendida','pausada') NOT NULL DEFAULT 'disponible' COMMENT 'Situación comercial actual',
  `moneda`                ENUM('CLP','UF') NOT NULL DEFAULT 'CLP' COMMENT 'Moneda del valor de arriendo o venta',
  `valor`                 DECIMAL(14,2) UNSIGNED NOT NULL COMMENT 'Valor mensual si es arriendo o precio total si es venta, en la moneda indicada',
  `valor_gastos_comunes`  DECIMAL(14,2) UNSIGNED NULL DEFAULT NULL COMMENT 'Gastos comunes mensuales en pesos (CLP); NULL si no tiene',
  `aplica_contribuciones` TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '1 = la propiedad paga contribuciones; 0 = exenta o no aplica',
  `valor_contribuciones`  DECIMAL(14,2) UNSIGNED NULL DEFAULT NULL COMMENT 'Cuota trimestral de contribuciones en pesos (CLP); NULL si no aplica',
  `rol_avaluo`            VARCHAR(20)         NULL DEFAULT NULL COMMENT 'Rol de avalúo del SII, por ejemplo 1234-56',
  `dormitorios`           TINYINT UNSIGNED    NULL DEFAULT NULL COMMENT 'Cantidad de dormitorios',
  `banos`                 TINYINT UNSIGNED    NULL DEFAULT NULL COMMENT 'Cantidad de baños',
  `estacionamientos`      TINYINT UNSIGNED    NULL DEFAULT NULL COMMENT 'Cantidad de estacionamientos incluidos',
  `superficie_util`       DECIMAL(10,2) UNSIGNED NULL DEFAULT NULL COMMENT 'Superficie útil o construida en metros cuadrados',
  `superficie_total`      DECIMAL(12,2) UNSIGNED NULL DEFAULT NULL COMMENT 'Superficie total o de terreno en metros cuadrados',
  `comuna_id`             SMALLINT UNSIGNED NOT NULL COMMENT 'Comuna donde está ubicada (comunas.id); la región se obtiene desde la comuna',
  `direccion`             VARCHAR(255)    NOT NULL COMMENT 'Calle y número',
  `complemento`           VARCHAR(100)        NULL DEFAULT NULL COMMENT 'Departamento, oficina, block, torre u otra referencia',
  `latitud`               DECIMAL(10,7)       NULL DEFAULT NULL COMMENT 'Latitud del punto en el mapa (WGS84), por ejemplo -33.4372000',
  `longitud`              DECIMAL(10,7)       NULL DEFAULT NULL COMMENT 'Longitud del punto en el mapa (WGS84), por ejemplo -70.6506000',
  `created_at`            TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de creación del registro',
  `updated_at`            TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de la última modificación',
  `deleted_at`            TIMESTAMP           NULL DEFAULT NULL COMMENT 'Fecha de eliminación lógica; NULL significa que el registro está vigente',
  PRIMARY KEY (`id`),
  UNIQUE KEY `propiedades_corredora_id_codigo_unique` (`corredora_id`, `codigo`),
  KEY `propiedades_corredora_id_user_id_index` (`corredora_id`, `user_id`),
  KEY `propiedades_corredora_operacion_estado_index` (`corredora_id`, `operacion`, `estado`),
  KEY `propiedades_user_id_index` (`user_id`),
  KEY `propiedades_comuna_id_index` (`comuna_id`),
  CONSTRAINT `propiedades_user_id_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  -- Garantiza que la propiedad y su corredora tengan el mismo usuario. Si el
  -- administrador reasigna la corredora, sus propiedades cambian de usuario solas.
  CONSTRAINT `propiedades_corredora_user_fk` FOREIGN KEY (`corredora_id`, `user_id`) REFERENCES `corredoras` (`id`, `user_id`) ON UPDATE CASCADE,
  CONSTRAINT `propiedades_comuna_id_fk` FOREIGN KEY (`comuna_id`) REFERENCES `comunas` (`id`),
  CONSTRAINT `propiedades_latitud_chk` CHECK (`latitud` IS NULL OR `latitud` BETWEEN -90 AND 90),
  CONSTRAINT `propiedades_longitud_chk` CHECK (`longitud` IS NULL OR `longitud` BETWEEN -180 AND 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Propiedades en arriendo o venta registradas por corredores y dueños';

CREATE TABLE `propiedad_fotos` (
  `id`           BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT COMMENT 'Identificador único de la foto',
  `propiedad_id` BIGINT UNSIGNED   NOT NULL COMMENT 'Propiedad a la que pertenece la foto (propiedades.id)',
  `ruta`         VARCHAR(255)      NOT NULL COMMENT 'Ruta del archivo dentro de storage/app/public',
  `orden`        SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Posición en la galería; la foto con orden 0 es la portada',
  `created_at`   TIMESTAMP             NULL DEFAULT NULL COMMENT 'Fecha de creación del registro',
  `updated_at`   TIMESTAMP             NULL DEFAULT NULL COMMENT 'Fecha de la última modificación',
  PRIMARY KEY (`id`),
  KEY `propiedad_fotos_propiedad_id_orden_index` (`propiedad_id`, `orden`),
  CONSTRAINT `propiedad_fotos_propiedad_id_fk` FOREIGN KEY (`propiedad_id`) REFERENCES `propiedades` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Fotos de cada propiedad, ordenadas';
