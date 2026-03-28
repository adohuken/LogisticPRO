-- Vaciar tablas actuales (opcional, para evitar duplicados si ya existen pero están corruptos)
TRUNCATE TABLE modulos;
TRUNCATE TABLE permisos;

-- Insertar Módulos
INSERT INTO modulos (nombre, slug, icono, orden) VALUES
('Dashboard', 'dashboard', 'bi-speedometer2', 1),
('Paquetes', 'paquetes', 'bi-box-seam', 2),
('Despacho', 'despacho', 'bi-truck', 3),
('Rutas', 'rutas', 'bi-map', 4),
('Usuarios', 'usuarios', 'bi-people', 5),
('Configuración', 'configuracion', 'bi-gear', 6);

-- Asignar permisos al Rol Administrador (ID 1)
-- Asumimos que el rol ID 1 es Admin. Si no, habría que buscarlo.
-- Dashboard: Ver
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (1, (SELECT id FROM modulos WHERE slug='dashboard'), 'ver');
-- Paquetes: Ver, Crear, Editar, Eliminar
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (1, (SELECT id FROM modulos WHERE slug='paquetes'), 'ver,crear,editar,eliminar');
-- Despacho: Ver, Crear
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (1, (SELECT id FROM modulos WHERE slug='despacho'), 'ver,crear');
-- Rutas: Ver, Optimizar
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (1, (SELECT id FROM modulos WHERE slug='rutas'), 'ver,optimizar');
-- Usuarios: Ver, Crear, Editar, Eliminar
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (1, (SELECT id FROM modulos WHERE slug='usuarios'), 'ver,crear,editar,eliminar');
-- Configuración: Ver, Editar
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES (1, (SELECT id FROM modulos WHERE slug='configuracion'), 'ver,editar');
