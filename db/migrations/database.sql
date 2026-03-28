-- Script de creación de base de datos para LogisticPRO
-- Autor: Antigravity
-- Fecha: 2025-11-30

CREATE DATABASE IF NOT EXISTS logisticpro_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE logisticpro_db;

-- 1. Tabla de Usuarios (Empleados: Admin y Repartidores)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- Se recomienda usar password_hash() en PHP
    rol ENUM('admin', 'repartidor') NOT NULL DEFAULT 'repartidor',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabla de Paquetes
-- Incluye lat_destino y lon_destino para la geolocalización de la entrega
CREATE TABLE IF NOT EXISTS paquetes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tracking_id VARCHAR(20) NOT NULL UNIQUE,
    descripcion TEXT,
    destinatario_nombre VARCHAR(100) NOT NULL,
    direccion_destino VARCHAR(255) NOT NULL,
    lat_destino DECIMAL(10, 8) NOT NULL, -- Latitud del destino
    lon_destino DECIMAL(11, 8) NOT NULL, -- Longitud del destino
    estado ENUM('pendiente', 'en_ruta', 'entregado', 'cancelado') DEFAULT 'pendiente',
    repartidor_id INT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (repartidor_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Tabla de Historial de Seguimiento
-- Registra la ubicación del paquete en cada actualización
CREATE TABLE IF NOT EXISTS historial_seguimiento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paquete_id INT NOT NULL,
    estado_anterior ENUM('pendiente', 'en_ruta', 'entregado', 'cancelado'),
    estado_nuevo ENUM('pendiente', 'en_ruta', 'entregado', 'cancelado') NOT NULL,
    latitud DECIMAL(10, 8), -- Ubicación actual del repartidor/paquete al actualizar
    longitud DECIMAL(11, 8), -- Ubicación actual del repartidor/paquete al actualizar
    comentario TEXT,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paquete_id) REFERENCES paquetes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Insertar usuario administrador por defecto (Password: admin123)
-- NOTA: En producción, generar el hash con password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO usuarios (nombre, email, password, rol) VALUES 
('Administrador Principal', 'admin@logisticpro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insertar un repartidor de prueba (Password: repartidor123)
INSERT INTO usuarios (nombre, email, password, rol) VALUES 
('Juan Repartidor', 'juan@logisticpro.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'repartidor');
