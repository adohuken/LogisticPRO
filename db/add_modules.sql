-- Script para agregar módulos faltantes al sistema de permisos
-- LogisticPRO - Expansión de módulos
-- Fecha: 2025-12-06

-- Agregar nuevos módulos sin eliminar los existentes
INSERT INTO modulos (nombre, slug, icono, orden) VALUES
('Etiquetas', 'etiquetas', 'bi-printer', 7),
('Ver Ruta', 'ver-ruta', 'bi-map-fill', 8),
('Optimizar', 'optimizar', 'bi-geo-alt', 9),
('Entregas', 'entregas', 'bi-check-circle', 10),
('Historial', 'historial', 'bi-clock-history', 11),
('Mi Ruta', 'mi-ruta', 'bi-signpost', 12),
('Bodega', 'bodega', 'bi-building', 13),
('Despacho Bodega', 'despacho-bodega', 'bi-box-arrow-right', 14);

-- Asignar permisos al Rol Administrador (ID 1) para los nuevos módulos
-- Etiquetas: Ver, Crear
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='etiquetas'), 'ver,crear');

-- Ver Ruta: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='ver-ruta'), 'ver');

-- Optimizar: Ver, Crear
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='optimizar'), 'ver,crear');

-- Entregas: Ver, Editar
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='entregas'), 'ver,editar');

-- Historial: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='historial'), 'ver');

-- Mi Ruta: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='mi-ruta'), 'ver');

-- Bodega: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='bodega'), 'ver');

-- Despacho Bodega: Ver, Crear
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (1, (SELECT id FROM modulos WHERE slug='despacho-bodega'), 'ver,crear');

-- Asignar permisos al Rol Repartidor (ID 2) para módulos específicos
-- Dashboard: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (2, (SELECT id FROM modulos WHERE slug='dashboard'), 'ver')
ON DUPLICATE KEY UPDATE acciones='ver';

-- Paquetes: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (2, (SELECT id FROM modulos WHERE slug='paquetes'), 'ver')
ON DUPLICATE KEY UPDATE acciones='ver';

-- Entregas: Ver, Editar
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (2, (SELECT id FROM modulos WHERE slug='entregas'), 'ver,editar');

-- Historial: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (2, (SELECT id FROM modulos WHERE slug='historial'), 'ver');

-- Mi Ruta: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (2, (SELECT id FROM modulos WHERE slug='mi-ruta'), 'ver');

-- Asignar permisos al Rol Bodega (ID 4) para módulos específicos
-- Dashboard: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (4, (SELECT id FROM modulos WHERE slug='dashboard'), 'ver')
ON DUPLICATE KEY UPDATE acciones='ver';

-- Paquetes: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (4, (SELECT id FROM modulos WHERE slug='paquetes'), 'ver')
ON DUPLICATE KEY UPDATE acciones='ver';

-- Bodega: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (4, (SELECT id FROM modulos WHERE slug='bodega'), 'ver');

-- Despacho Bodega: Ver, Crear
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (4, (SELECT id FROM modulos WHERE slug='despacho-bodega'), 'ver,crear');

-- Asignar permisos al Rol Operador (ID 3) para módulos específicos
-- Dashboard: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (3, (SELECT id FROM modulos WHERE slug='dashboard'), 'ver')
ON DUPLICATE KEY UPDATE acciones='ver';

-- Paquetes: Ver, Crear, Editar
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (3, (SELECT id FROM modulos WHERE slug='paquetes'), 'ver,crear,editar')
ON DUPLICATE KEY UPDATE acciones='ver,crear,editar';

-- Despacho: Ver, Crear
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (3, (SELECT id FROM modulos WHERE slug='despacho'), 'ver,crear')
ON DUPLICATE KEY UPDATE acciones='ver,crear';
