-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Servidor: sql302.infinityfree.com
-- Tiempo de generación: 23-01-2026 a las 09:23:13
-- Versión del servidor: 11.4.9-MariaDB
-- Versión de PHP: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `if0_40971426_logisticpro_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estados`
--

CREATE TABLE `estados` (
  `id` int(11) NOT NULL,
  `nombre_estado` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `estados`
--

INSERT INTO `estados` (`id`, `nombre_estado`, `descripcion`) VALUES
(1, 'Pendiente', 'Paquete registrado, esperando recolección'),
(2, 'En Ruta', 'Paquete en vehículo de reparto'),
(3, 'Entregado', 'Paquete entregado al destinatario'),
(4, 'No Entregado', 'Intento fallido de entrega');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_seguimiento`
--

CREATE TABLE `historial_seguimiento` (
  `id` int(11) NOT NULL,
  `paquete_id` int(11) NOT NULL,
  `estado_anterior` enum('pendiente','en_ruta','entregado','cancelado') DEFAULT NULL,
  `estado_nuevo` enum('pendiente','en_ruta','entregado','cancelado') NOT NULL,
  `latitud` decimal(10,8) DEFAULT NULL,
  `longitud` decimal(11,8) DEFAULT NULL,
  `foto_entrega` varchar(255) DEFAULT NULL,
  `firma_entrega` varchar(255) DEFAULT NULL,
  `notas_entrega` text DEFAULT NULL,
  `comentario` text DEFAULT NULL,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `historial_seguimiento`
--

INSERT INTO `historial_seguimiento` (`id`, `paquete_id`, `estado_anterior`, `estado_nuevo`, `latitud`, `longitud`, `foto_entrega`, `firma_entrega`, `notas_entrega`, `comentario`, `fecha_actualizacion`) VALUES
(1, 1, NULL, 'pendiente', '12.04475500', '-86.21315000', NULL, NULL, NULL, NULL, '2025-11-30 16:05:13'),
(2, 2, NULL, 'pendiente', '12.04475500', '-86.21315000', NULL, NULL, NULL, NULL, '2025-11-30 16:05:13'),
(3, 3, NULL, 'pendiente', '12.04475500', '-86.21315000', NULL, NULL, NULL, NULL, '2025-11-30 16:05:58'),
(4, 1, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 16:46:29'),
(5, 4, NULL, 'pendiente', '12.12080000', '-86.26830000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(6, 5, NULL, 'pendiente', '12.11560000', '-86.23610000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(7, 6, NULL, 'pendiente', '12.11670000', '-86.26970000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(8, 7, NULL, 'pendiente', '12.13280000', '-86.25080000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(9, 8, NULL, 'pendiente', '12.10890000', '-86.25030000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(10, 9, NULL, 'pendiente', '12.14190000', '-86.27440000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(11, 10, NULL, 'pendiente', '12.14610000', '-86.25470000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(12, 11, NULL, 'pendiente', '12.13610000', '-86.26560000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(13, 12, NULL, 'pendiente', '12.13640000', '-86.25140000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(14, 13, NULL, 'pendiente', '12.12780000', '-86.25810000', NULL, NULL, NULL, NULL, '2025-11-30 17:04:44'),
(15, 2, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:16:25'),
(16, 3, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(17, 4, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(18, 5, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(19, 6, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(20, 7, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(21, 8, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(22, 9, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(23, 10, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(24, 11, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(25, 12, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(26, 13, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-30 19:17:06'),
(27, 1, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, NULL, NULL, 'Entrega confirmada por repartidor', '2025-12-03 04:24:10'),
(28, 2, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, NULL, NULL, 'Entrega confirmada por repartidor', '2025-12-03 04:24:35'),
(29, 3, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, NULL, NULL, 'Entregado', '2025-12-03 04:28:18'),
(30, 4, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, NULL, NULL, 'Entregado', '2025-12-03 04:28:23'),
(31, 5, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, NULL, NULL, 'Entregado', '2025-12-03 04:34:19'),
(32, 6, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, NULL, NULL, 'Entregado', '2025-12-03 04:34:24'),
(33, 7, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, NULL, NULL, 'Entregado', '2025-12-03 04:34:29'),
(34, 8, 'en_ruta', 'entregado', '0.00000000', '0.00000000', NULL, 'uploads/entregas/firma_8_1764738672.png', '', '', '2025-12-03 05:11:12'),
(35, 9, 'en_ruta', 'entregado', '12.04916330', '-86.21839070', NULL, 'uploads/entregas/firma_9_1765095677.png', '', '', '2025-12-07 08:21:17'),
(36, 16, NULL, 'pendiente', '12.12291500', '-86.26402000', NULL, NULL, NULL, NULL, '2025-12-07 11:25:53'),
(37, 16, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-10 21:47:49'),
(38, 17, NULL, 'pendiente', '12.10022300', '-86.30556500', NULL, NULL, NULL, NULL, '2026-01-23 14:13:32'),
(39, 17, 'pendiente', 'en_ruta', NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-23 14:14:13');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modulos`
--

CREATE TABLE `modulos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `icono` varchar(50) DEFAULT NULL,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `modulos`
--

INSERT INTO `modulos` (`id`, `nombre`, `slug`, `icono`, `orden`) VALUES
(1, 'Dashboard', 'dashboard', 'bi-speedometer2', 1),
(2, 'Paquetes', 'paquetes', 'bi-box-seam', 2),
(3, 'Despacho', 'despacho', 'bi-truck', 3),
(4, 'Rutas', 'rutas', 'bi-map', 4),
(5, 'Usuarios', 'usuarios', 'bi-people', 5),
(6, 'Configuración', 'configuracion', 'bi-gear', 6),
(7, 'Etiquetas', 'etiquetas', 'bi-printer', 7),
(8, 'Ver Ruta', 'ver-ruta', 'bi-map-fill', 8),
(9, 'Optimizar', 'optimizar', 'bi-geo-alt', 9),
(10, 'Entregas', 'entregas', 'bi-check-circle', 10),
(11, 'Historial', 'historial', 'bi-clock-history', 11),
(12, 'Mi Ruta', 'mi-ruta', 'bi-signpost', 12),
(13, 'Bodega', 'bodega', 'bi-building', 13),
(14, 'Despacho Bodega', 'despacho-bodega', 'bi-box-arrow-right', 14),
(15, 'Ordenar Menú', 'ordenar-menu', 'bi-list-nested', 15);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `paquetes`
--

CREATE TABLE `paquetes` (
  `id` int(11) NOT NULL,
  `tracking_id` varchar(20) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `destinatario_nombre` varchar(100) NOT NULL,
  `email_destinatario` varchar(255) DEFAULT NULL,
  `direccion_destino` varchar(255) NOT NULL,
  `lat_destino` decimal(10,8) NOT NULL,
  `lon_destino` decimal(11,8) NOT NULL,
  `estado` enum('pendiente','en_ruta','entregado','cancelado') DEFAULT 'pendiente',
  `repartidor_id` int(11) DEFAULT NULL,
  `bodega_id` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_despacho` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `paquetes`
--

INSERT INTO `paquetes` (`id`, `tracking_id`, `descripcion`, `destinatario_nombre`, `email_destinatario`, `direccion_destino`, `lat_destino`, `lon_destino`, `estado`, `repartidor_id`, `bodega_id`, `fecha_creacion`, `fecha_actualizacion`, `fecha_despacho`) VALUES
(1, 'PKG-692C6B3905EA2', 'este es un tes para ver si guarda todo lo en la base de datos y', 'Prueba 1', NULL, 'Villa Kelly 3ra calle', '12.04475500', '-86.21315000', 'entregado', 2, NULL, '2025-11-30 16:05:13', '2025-12-03 04:24:10', NULL),
(2, 'PKG-692C6B3906B3F', 'este es un tes para ver si guarda todo lo en la base de datos y', 'Prueba 1', NULL, 'Villa Kelly 3ra calle', '12.04475500', '-86.21315000', 'entregado', 2, NULL, '2025-11-30 16:05:13', '2025-12-03 04:24:35', NULL),
(3, 'PKG-692C6B6666C25', 'este es un tes para ver si guarda todo lo en la base de datos y', 'Prueba 1', NULL, 'Villa Kelly 3ra calle', '12.04475500', '-86.21315000', 'entregado', 2, NULL, '2025-11-30 16:05:58', '2025-12-03 04:28:18', NULL),
(4, 'PKG-692C792C43204', 'Caja pequeña - Electrónicos', 'María González', 'maria@ejemplo.com', 'Metrocentro, frente a Pizza Hut', '12.12080000', '-86.26830000', 'entregado', 2, NULL, '2025-11-30 17:04:44', '2025-12-03 04:28:23', NULL),
(5, 'PKG-692C792C43D88', 'Sobre - Documentos', 'Carlos Ramírez', 'carlos@ejemplo.com', 'Plaza Inter, entrada principal', '12.11560000', '-86.23610000', 'entregado', 2, NULL, '2025-11-30 17:04:44', '2025-12-03 04:34:19', NULL),
(6, 'PKG-692C792C4446E', 'Paquete mediano - Libros', 'Ana Martínez', 'ana@ejemplo.com', 'Universidad Centroamericana (UCA)', '12.11670000', '-86.26970000', 'entregado', 2, NULL, '2025-11-30 17:04:44', '2025-12-03 04:34:24', NULL),
(7, 'PKG-692C792C44500', 'Caja grande - Ropa', 'Roberto Silva', 'roberto@ejemplo.com', 'Rotonda El Güegüense', '12.13280000', '-86.25080000', 'entregado', 2, NULL, '2025-11-30 17:04:44', '2025-12-03 04:34:29', NULL),
(8, 'PKG-692C792C44570', 'Sobre - Tarjetas', 'Laura Pérez', 'laura@ejemplo.com', 'Galería Santo Domingo', '12.10890000', '-86.25030000', 'entregado', 2, NULL, '2025-11-30 17:04:44', '2025-12-03 05:11:12', NULL),
(9, 'PKG-692C792C445EA', 'Paquete pequeño - Medicinas', 'José Hernández', 'jose@ejemplo.com', 'Hospital Militar', '12.14190000', '-86.27440000', 'entregado', 2, NULL, '2025-11-30 17:04:44', '2025-12-07 08:21:17', NULL),
(10, 'PKG-692C792C4466A', 'Caja mediana - Repuestos', 'Patricia López', 'patricia@ejemplo.com', 'Mercado Oriental, entrada sur', '12.14610000', '-86.25470000', 'en_ruta', 2, NULL, '2025-11-30 17:04:44', '2025-11-30 19:17:06', NULL),
(11, 'PKG-692C792C44714', 'Sobre - Boletos', 'Miguel Ángel Torres', 'miguel@ejemplo.com', 'Estadio Nacional Denis Martínez', '12.13610000', '-86.26560000', 'en_ruta', 2, NULL, '2025-11-30 17:04:44', '2025-11-30 19:17:06', NULL),
(12, 'PKG-692C792C44794', 'Paquete pequeño - Artesanías', 'Sofía Morales', 'sofia@ejemplo.com', 'Catedral Metropolitana de Managua', '12.13640000', '-86.25140000', 'en_ruta', 2, NULL, '2025-11-30 17:04:44', '2025-11-30 19:17:06', NULL),
(13, 'PKG-692C792C44821', 'Caja grande - Juguetes', 'Fernando Castillo', 'fernando@ejemplo.com', 'Parque Las Palmas', '12.12780000', '-86.25810000', 'en_ruta', 2, NULL, '2025-11-30 17:04:44', '2025-11-30 19:17:06', NULL),
(14, 'PKG-692D18095345A', NULL, 'Cliente Prueba', NULL, 'Managua Centro', '12.13640000', '-86.25140000', 'en_ruta', NULL, NULL, '2025-12-01 04:22:33', '2025-12-01 04:22:33', NULL),
(15, 'PKG-692D1952C5E40', '', 'Cliente Prueba', '', 'Managua Centro', '12.13640000', '-86.25140000', 'en_ruta', 7, NULL, '2025-12-01 04:28:02', '2026-01-10 21:30:59', NULL),
(16, 'PKG2025120712FD59', 'esto es un test', 'Juan Perez', 'test@test.com', 'tese', '12.12291500', '-86.26402000', 'en_ruta', 7, NULL, '2025-12-07 11:25:53', '2026-01-10 21:47:49', NULL),
(17, 'PKG20260123C69529', 'casa roja', 'Bryan Rivas', 'bryan@gmail.com', 'Loma linda', '12.10022300', '-86.30556500', 'en_ruta', 2, NULL, '2026-01-23 14:13:32', '2026-01-23 14:14:13', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `permisos`
--

CREATE TABLE `permisos` (
  `id` int(11) NOT NULL,
  `rol_id` int(11) NOT NULL,
  `modulo_id` int(11) NOT NULL,
  `acciones` varchar(255) DEFAULT 'ver'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `permisos`
--

INSERT INTO `permisos` (`id`, `rol_id`, `modulo_id`, `acciones`) VALUES
(9, 3, 1, 'ver'),
(10, 3, 2, 'ver,crear,editar'),
(11, 3, 3, 'ver,crear'),
(12, 3, 4, 'ver'),
(30, 3, 1, 'ver'),
(31, 3, 2, 'ver,crear,editar'),
(32, 3, 3, 'ver,crear'),
(34, 4, 1, 'ver'),
(35, 4, 2, 'ver'),
(36, 4, 13, 'ver'),
(37, 4, 14, 'ver,crear'),
(38, 4, 3, 'ver'),
(62, 1, 1, 'ver,crear,editar,eliminar'),
(63, 1, 2, 'ver,crear,editar,eliminar'),
(64, 1, 3, 'ver,crear,editar,eliminar'),
(65, 1, 4, 'ver,crear,editar,eliminar'),
(66, 1, 5, 'ver,crear,editar,eliminar'),
(67, 1, 6, 'ver,crear,editar,eliminar'),
(68, 1, 7, 'ver,crear'),
(69, 1, 8, 'ver'),
(70, 1, 9, 'ver,crear'),
(71, 1, 10, 'ver,crear,editar,eliminar'),
(72, 1, 11, 'ver'),
(73, 1, 12, 'ver'),
(74, 1, 13, 'ver'),
(75, 1, 14, 'ver,crear'),
(112, 2, 1, 'ver'),
(113, 2, 2, 'ver'),
(114, 2, 3, 'ver'),
(115, 2, 10, 'ver'),
(116, 2, 11, 'ver'),
(117, 2, 12, 'ver'),
(118, 1, 15, 'ver');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`, `descripcion`, `fecha_creacion`) VALUES
(1, 'Administrador', 'Acceso total al sistema', '2025-12-06 01:26:21'),
(2, 'Repartidor', 'Acceso limitado a rutas y entregas', '2025-12-06 01:26:21'),
(3, 'Operador', 'Gestión de paquetes y despacho', '2025-12-06 01:26:21'),
(4, 'Bodega', 'Personal de bodega y almacén', '2025-12-06 22:52:21');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ubicaciones_repartidor`
--

CREATE TABLE `ubicaciones_repartidor` (
  `id` int(11) NOT NULL,
  `repartidor_id` int(11) NOT NULL,
  `latitud` decimal(10,8) NOT NULL,
  `longitud` decimal(11,8) NOT NULL,
  `precision_metros` float DEFAULT NULL,
  `velocidad` float DEFAULT NULL,
  `heading` float DEFAULT NULL,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ubicaciones_repartidor`
--

INSERT INTO `ubicaciones_repartidor` (`id`, `repartidor_id`, `latitud`, `longitud`, `precision_metros`, `velocidad`, `heading`, `fecha_actualizacion`) VALUES
(1, 7, '12.04489700', '-86.21300110', 45.6, NULL, NULL, '2026-01-11 15:45:03'),
(11, 2, '12.14436416', '-86.24503926', 86, NULL, NULL, '2026-01-23 14:15:50');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) DEFAULT NULL,
  `rol` enum('admin','repartidor','bodega') NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `rol_id`, `rol`, `fecha_creacion`) VALUES
(1, 'Administrador Principal', 'admin@logisticpro.com', '$2y$10$RiEg7npmv6VckKBczju9qe26HZ0pmvf8SMNr5xO5aqqCsPtpZTVse', 1, 'admin', '2025-11-30 15:41:12'),
(2, 'Juan Repartidor', 'juan@logisticpro.com', '$2y$10$xJT2Bg17cICTvTX0C3zRpezYOPGw1EvwiQgbEmylpoIgflQYMKDIO', 2, 'repartidor', '2025-11-30 15:41:12'),
(3, 'Bodega Central', 'bodega@logisticpro.com', '$2y$10$H6v84jcZ.gko7p5xFKH0b.xIU/XOADmUkvGX0fM.dAdC/KB8iCH2y', 4, 'bodega', '2025-11-30 17:58:54'),
(7, 'Repartidor Test', 'repartotest@logisticpro.com', '$2y$10$Z4ZVchdMRWYQ.3oHYsVmxuVwzJ8RKuWwah9OWRXrKc8uKAxzRFZ9K', 2, 'repartidor', '2026-01-10 20:30:11');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `estados`
--
ALTER TABLE `estados`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `historial_seguimiento`
--
ALTER TABLE `historial_seguimiento`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paquete_id` (`paquete_id`);

--
-- Indices de la tabla `modulos`
--
ALTER TABLE `modulos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indices de la tabla `paquetes`
--
ALTER TABLE `paquetes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tracking_id` (`tracking_id`),
  ADD KEY `repartidor_id` (`repartidor_id`);

--
-- Indices de la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `rol_id` (`rol_id`),
  ADD KEY `modulo_id` (`modulo_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `ubicaciones_repartidor`
--
ALTER TABLE `ubicaciones_repartidor`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_repartidor` (`repartidor_id`),
  ADD KEY `idx_fecha` (`fecha_actualizacion`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_usuario_rol` (`rol_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `estados`
--
ALTER TABLE `estados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `historial_seguimiento`
--
ALTER TABLE `historial_seguimiento`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT de la tabla `modulos`
--
ALTER TABLE `modulos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `paquetes`
--
ALTER TABLE `paquetes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `permisos`
--
ALTER TABLE `permisos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=119;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `ubicaciones_repartidor`
--
ALTER TABLE `ubicaciones_repartidor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `historial_seguimiento`
--
ALTER TABLE `historial_seguimiento`
  ADD CONSTRAINT `historial_seguimiento_ibfk_1` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `paquetes`
--
ALTER TABLE `paquetes`
  ADD CONSTRAINT `paquetes_ibfk_1` FOREIGN KEY (`repartidor_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD CONSTRAINT `permisos_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permisos_ibfk_2` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ubicaciones_repartidor`
--
ALTER TABLE `ubicaciones_repartidor`
  ADD CONSTRAINT `ubicaciones_repartidor_ibfk_1` FOREIGN KEY (`repartidor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
