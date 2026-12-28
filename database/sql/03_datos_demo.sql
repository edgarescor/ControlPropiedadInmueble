-- =====================================================================
--  CONTROL INMUEBLE · 03_datos_demo.sql  (OPCIONAL)
--  Usuarios, corredoras y propiedades ficticias para probar el sistema.
--  NO cargar en producción: la contraseña de estas cuentas es conocida.
--
--    admin@demo.test     Super Administrador      /admin
--    corredor@demo.test  Corredor, 2 corredoras   /app
--    dueno@demo.test     Dueño, 1 propiedad       /app
--    Contraseña de todos: demo1234
-- =====================================================================

SET NAMES utf8mb4;
START TRANSACTION;

SET @clave = '$2y$12$bdRvvV0FPw3fo8gpkIBjd.jtYBFyWQNqTCjy9VCUHCnZCIXstEj6.';

INSERT INTO `users` (`name`, `email`, `telefono`, `password`, `created_at`, `updated_at`) VALUES
  ('Administrador Demo', 'admin@demo.test', NULL, @clave, NOW(), NOW()),
  ('Corredor Demo', 'corredor@demo.test', '+56 9 1111 1111', @clave, NOW(), NOW()),
  ('Dueño Demo', 'dueno@demo.test', '+56 9 2222 2222', @clave, NOW(), NOW());

SET @admin    = (SELECT id FROM `users` WHERE email = 'admin@demo.test');
SET @corredor = (SELECT id FROM `users` WHERE email = 'corredor@demo.test');
SET @dueno    = (SELECT id FROM `users` WHERE email = 'dueno@demo.test');

INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`)
SELECT id, 'App\\Models\\User', CASE name
         WHEN 'Super Administrador' THEN @admin
         WHEN 'Corredor de propiedades' THEN @corredor
         ELSE @dueno END
FROM `roles` WHERE name IN ('Super Administrador', 'Corredor de propiedades', 'Dueño de propiedades');

INSERT INTO `corredoras` (`user_id`, `tipo`, `nombre`, `slug`, `email`, `created_at`, `updated_at`) VALUES
  (@corredor, 'corredora', 'Corredora Los Robles', 'corredora-los-robles', 'contacto@losrobles.test', NOW(), NOW()),
  (@corredor, 'corredora', 'Corredora Costa Azul', 'corredora-costa-azul', 'contacto@costaazul.test', NOW(), NOW()),
  (@dueno, 'particular', 'Mis propiedades', 'mis-propiedades', NULL, NOW(), NOW());

SET @robles = (SELECT id FROM `corredoras` WHERE slug = 'corredora-los-robles');
SET @costa  = (SELECT id FROM `corredoras` WHERE slug = 'corredora-costa-azul');
SET @propia = (SELECT id FROM `corredoras` WHERE slug = 'mis-propiedades');

INSERT INTO `propiedades`
  (`user_id`, `corredora_id`, `codigo`, `titulo`, `descripcion`, `operacion`, `tipo`, `estado`, `moneda`, `valor`,
   `valor_gastos_comunes`, `aplica_contribuciones`, `valor_contribuciones`, `rol_avaluo`, `dormitorios`, `banos`,
   `estacionamientos`, `superficie_util`, `superficie_total`, `comuna_id`, `direccion`, `complemento`,
   `latitud`, `longitud`, `created_at`, `updated_at`)
VALUES
  (@corredor, @robles, 'ROB-001', 'Departamento luminoso cerca del metro', 'Orientación norte, cocina equipada y bodega.', 'arriendo', 'departamento', 'disponible', 'CLP', 650000, 95000, 0, NULL, NULL, 2, 2, 1, 62, 70, 13123, 'Av. Providencia 1550', 'Depto. 804', -33.4263000, -70.6170000, NOW(), NOW()),
  (@corredor, @robles, 'ROB-002', 'Casa familiar con patio', 'Casa de dos pisos en barrio residencial.', 'venta', 'casa', 'reservada', 'UF', 8950.50, NULL, 1, 285000, '1234-56', 4, 3, 2, 140, 320, 13120, 'Irarrázaval 3400', NULL, -33.4540000, -70.5980000, NOW(), NOW()),
  (@corredor, @robles, 'ROB-003', 'Oficina en el centro', 'Planta libre con dos privados.', 'arriendo', 'oficina', 'arrendada', 'UF', 28, 120000, 0, NULL, NULL, NULL, 1, NULL, 48, 48, 13101, 'Huérfanos 1160', 'Of. 502', -33.4390000, -70.6530000, NOW(), NOW()),
  (@corredor, @costa, 'COS-001', 'Departamento con vista al mar', 'A pasos de la playa.', 'venta', 'departamento', 'disponible', 'UF', 6200, 140000, 1, 198000, '987-12', 3, 2, 1, 88, 102, 5109, 'Av. San Martín 800', 'Depto. 1203', -33.0130000, -71.5510000, NOW(), NOW()),
  (@dueno, @propia, 'CASA-1', 'Casa en arriendo', NULL, 'arriendo', 'casa', 'disponible', 'CLP', 480000, NULL, 0, NULL, NULL, 3, 1, 1, 85, 160, 13119, 'Av. Pajaritos 2900', NULL, -33.4790000, -70.7470000, NOW(), NOW());

COMMIT;
