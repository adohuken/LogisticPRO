-- Script para asignar permisos faltantes al rol Bodega
-- LogisticPRO - Fix permisos Bodega

-- Verificar que el rol Bodega existe (ID 4)
-- Si no existe, crearlo primero

-- Insertar rol Bodega si no existe
INSERT IGNORE INTO roles (id, nombre, descripcion) 
VALUES (4, 'Bodega', 'Personal de bodega y almacén');

-- Asignar permisos al rol Bodega (ID 4)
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
VALUES (4, (SELECT id FROM modulos WHERE slug='bodega'), 'ver')
ON DUPLICATE KEY UPDATE acciones='ver';

-- Despacho Bodega: Ver, Crear
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (4, (SELECT id FROM modulos WHERE slug='despacho-bodega'), 'ver,crear')
ON DUPLICATE KEY UPDATE acciones='ver,crear';

-- Despacho: Ver (para coordinación)
INSERT INTO permisos (rol_id, modulo_id, acciones) 
VALUES (4, (SELECT id FROM modulos WHERE slug='despacho'), 'ver')
ON DUPLICATE KEY UPDATE acciones='ver';
