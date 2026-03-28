-- 1. Crear tabla de Roles
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Crear tabla de Módulos
CREATE TABLE IF NOT EXISTS modulos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE, -- Identificador para código (ej: 'dashboard', 'paquetes')
    icono VARCHAR(50), -- Clase de icono (ej: 'bi-speedometer2')
    orden INT DEFAULT 0
) ENGINE=InnoDB;

-- 3. Crear tabla de Permisos (Relación Rol-Módulo)
CREATE TABLE IF NOT EXISTS permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rol_id INT NOT NULL,
    modulo_id INT NOT NULL,
    acciones VARCHAR(255) DEFAULT 'ver', -- JSON o lista separada por comas: 'ver,crear,editar,eliminar'
    FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (modulo_id) REFERENCES modulos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Modificar tabla Usuarios
-- Agregamos rol_id, mantenemos 'rol' enum por compatibilidad temporal (se eliminará después)
ALTER TABLE usuarios ADD COLUMN rol_id INT AFTER password;
ALTER TABLE usuarios ADD CONSTRAINT fk_usuario_rol FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE SET NULL;

-- 5. Insertar Datos Iniciales (Seed)

-- Roles
INSERT INTO roles (nombre, descripcion) VALUES 
('Administrador', 'Acceso total al sistema'),
('Repartidor', 'Acceso limitado a rutas y entregas'),
('Operador', 'Gestión de paquetes y despacho');

-- Módulos
INSERT INTO modulos (nombre, slug, icono, orden) VALUES 
('Dashboard', 'dashboard', 'bi-speedometer2', 1),
('Paquetes', 'paquetes', 'bi-box-seam', 2),
('Despacho', 'despacho', 'bi-truck', 3),
('Rutas', 'rutas', 'bi-map', 4),
('Usuarios', 'usuarios', 'bi-people', 5),
('Configuración', 'configuracion', 'bi-gear', 6);

-- Permisos para Administrador (Acceso a todo)
INSERT INTO permisos (rol_id, modulo_id, acciones)
SELECT 1, id, 'ver,crear,editar,eliminar' FROM modulos;

-- Permisos para Repartidor (Solo Rutas y Dashboard limitado)
-- Nota: El repartidor tiene su propio dashboard en /repartidor, pero si entra al admin:
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES 
((SELECT id FROM roles WHERE nombre = 'Repartidor'), (SELECT id FROM modulos WHERE slug = 'rutas'), 'ver');

-- Permisos para Operador (Paquetes, Despacho, Rutas)
INSERT INTO permisos (rol_id, modulo_id, acciones) VALUES 
((SELECT id FROM roles WHERE nombre = 'Operador'), (SELECT id FROM modulos WHERE slug = 'dashboard'), 'ver'),
((SELECT id FROM roles WHERE nombre = 'Operador'), (SELECT id FROM modulos WHERE slug = 'paquetes'), 'ver,crear,editar'),
((SELECT id FROM roles WHERE nombre = 'Operador'), (SELECT id FROM modulos WHERE slug = 'despacho'), 'ver,crear'),
((SELECT id FROM roles WHERE nombre = 'Operador'), (SELECT id FROM modulos WHERE slug = 'rutas'), 'ver');

-- 6. Migrar Usuarios Existentes
UPDATE usuarios SET rol_id = (SELECT id FROM roles WHERE nombre = 'Administrador') WHERE rol = 'admin';
UPDATE usuarios SET rol_id = (SELECT id FROM roles WHERE nombre = 'Repartidor') WHERE rol = 'repartidor';
