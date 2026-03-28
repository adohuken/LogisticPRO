-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: logisticpro_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `configuracion`
--

DROP TABLE IF EXISTS `configuracion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `configuracion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clave` varchar(50) NOT NULL,
  `valor` text DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `clave` (`clave`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracion`
--

LOCK TABLES `configuracion` WRITE;
/*!40000 ALTER TABLE `configuracion` DISABLE KEYS */;
INSERT INTO `configuracion` VALUES (1,'empresa_lat','12.136389','Latitud de la Empresa','2026-01-31 15:27:18','2026-01-31 15:27:18'),(2,'empresa_lon','-86.251389','Longitud de la Empresa','2026-01-31 15:27:18','2026-01-31 15:27:18'),(3,'empresa_nombre','LogisticPRO','Nombre de la Empresa','2026-01-31 15:27:18','2026-01-31 15:27:18'),(4,'radio_busqueda','10','Radio de búsqueda predeterminado (km)','2026-01-31 15:27:18','2026-01-31 15:27:18');
/*!40000 ALTER TABLE `configuracion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `estados`
--

DROP TABLE IF EXISTS `estados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `estados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_estado` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `estados`
--

LOCK TABLES `estados` WRITE;
/*!40000 ALTER TABLE `estados` DISABLE KEYS */;
INSERT INTO `estados` VALUES (1,'Pendiente','Paquete registrado, esperando recolección'),(2,'En Ruta','Paquete en vehículo de reparto'),(3,'Entregado','Paquete entregado al destinatario'),(4,'No Entregado','Intento fallido de entrega');
/*!40000 ALTER TABLE `estados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historial_paquetes`
--

DROP TABLE IF EXISTS `historial_paquetes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historial_paquetes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `paquete_id` int(11) NOT NULL,
  `estado_anterior` varchar(50) DEFAULT NULL,
  `nuevo_estado` varchar(50) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_cambio` datetime DEFAULT current_timestamp(),
  `detalles` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `paquete_id` (`paquete_id`),
  CONSTRAINT `historial_paquetes_ibfk_1` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historial_paquetes`
--

LOCK TABLES `historial_paquetes` WRITE;
/*!40000 ALTER TABLE `historial_paquetes` DISABLE KEYS */;
INSERT INTO `historial_paquetes` VALUES (1,27,'asignado','entregado',2,'2026-01-31 11:47:32','{\"notas\":\"se entrego a la persona de recepcion \",\"lat\":36.642,\"lon\":-78.3256}'),(2,28,'asignado','en_ruta',2,'2026-01-31 12:04:33','{\"msg\":\"Recibido de Bodega\",\"firma_bodega\":\"uploads\\/firmas_bodega\\/recepcion_1769882673_2.png\"}'),(3,29,'asignado','en_ruta',2,'2026-01-31 12:36:40','{\"msg\":\"Recibido de Bodega\",\"firma_bodega\":\"uploads\\/firmas_bodega\\/recepcion_1769884600_2.png\"}'),(4,29,'en_ruta','entregado',2,'2026-01-31 12:40:30','{\"notas\":\"\",\"lat\":36.642,\"lon\":-78.3256}'),(5,12,'en_ruta','entregado',2,'2026-01-31 12:41:28','{\"notas\":\"\",\"lat\":36.642,\"lon\":-78.3256}');
/*!40000 ALTER TABLE `historial_paquetes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historial_seguimiento`
--

DROP TABLE IF EXISTS `historial_seguimiento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historial_seguimiento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `paquete_id` int(11) NOT NULL,
  `estado_anterior` enum('pendiente','en_ruta','entregado','cancelado') DEFAULT NULL,
  `estado_nuevo` enum('pendiente','en_ruta','entregado','cancelado') NOT NULL,
  `latitud` decimal(10,8) DEFAULT NULL,
  `longitud` decimal(11,8) DEFAULT NULL,
  `foto_entrega` varchar(255) DEFAULT NULL,
  `firma_entrega` varchar(255) DEFAULT NULL,
  `notas_entrega` text DEFAULT NULL,
  `comentario` text DEFAULT NULL,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `paquete_id` (`paquete_id`),
  CONSTRAINT `historial_seguimiento_ibfk_1` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historial_seguimiento`
--

LOCK TABLES `historial_seguimiento` WRITE;
/*!40000 ALTER TABLE `historial_seguimiento` DISABLE KEYS */;
INSERT INTO `historial_seguimiento` VALUES (1,1,NULL,'pendiente',12.04475500,-86.21315000,NULL,NULL,NULL,NULL,'2025-11-30 16:05:13'),(2,2,NULL,'pendiente',12.04475500,-86.21315000,NULL,NULL,NULL,NULL,'2025-11-30 16:05:13'),(3,3,NULL,'pendiente',12.04475500,-86.21315000,NULL,NULL,NULL,NULL,'2025-11-30 16:05:58'),(4,1,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 16:46:29'),(5,4,NULL,'pendiente',12.12080000,-86.26830000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(6,5,NULL,'pendiente',12.11560000,-86.23610000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(7,6,NULL,'pendiente',12.11670000,-86.26970000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(8,7,NULL,'pendiente',12.13280000,-86.25080000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(9,8,NULL,'pendiente',12.10890000,-86.25030000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(10,9,NULL,'pendiente',12.14190000,-86.27440000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(11,10,NULL,'pendiente',12.14610000,-86.25470000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(12,11,NULL,'pendiente',12.13610000,-86.26560000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(13,12,NULL,'pendiente',12.13640000,-86.25140000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(14,13,NULL,'pendiente',12.12780000,-86.25810000,NULL,NULL,NULL,NULL,'2025-11-30 17:04:44'),(15,2,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:16:25'),(16,3,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(17,4,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(18,5,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(19,6,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(20,7,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(21,8,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(22,9,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(23,10,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(24,11,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(25,12,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(26,13,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2025-11-30 19:17:06'),(27,1,'en_ruta','entregado',0.00000000,0.00000000,NULL,NULL,NULL,'Entrega confirmada por repartidor','2025-12-03 04:24:10'),(28,2,'en_ruta','entregado',0.00000000,0.00000000,NULL,NULL,NULL,'Entrega confirmada por repartidor','2025-12-03 04:24:35'),(29,3,'en_ruta','entregado',0.00000000,0.00000000,NULL,NULL,NULL,'Entregado','2025-12-03 04:28:18'),(30,4,'en_ruta','entregado',0.00000000,0.00000000,NULL,NULL,NULL,'Entregado','2025-12-03 04:28:23'),(31,5,'en_ruta','entregado',0.00000000,0.00000000,NULL,NULL,NULL,'Entregado','2025-12-03 04:34:19'),(32,6,'en_ruta','entregado',0.00000000,0.00000000,NULL,NULL,NULL,'Entregado','2025-12-03 04:34:24'),(33,7,'en_ruta','entregado',0.00000000,0.00000000,NULL,NULL,NULL,'Entregado','2025-12-03 04:34:29'),(34,8,'en_ruta','entregado',0.00000000,0.00000000,NULL,'uploads/entregas/firma_8_1764738672.png','','','2025-12-03 05:11:12'),(35,9,'en_ruta','entregado',12.04916330,-86.21839070,NULL,'uploads/entregas/firma_9_1765095677.png','','','2025-12-07 08:21:17'),(36,16,NULL,'pendiente',12.12291500,-86.26402000,NULL,NULL,NULL,NULL,'2025-12-07 11:25:53'),(37,16,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2026-01-10 21:47:49'),(38,17,NULL,'pendiente',12.10022300,-86.30556500,NULL,NULL,NULL,NULL,'2026-01-23 14:13:32'),(39,17,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2026-01-23 14:14:13'),(40,20,'','en_ruta',NULL,NULL,NULL,NULL,NULL,NULL,'2026-01-26 22:49:09'),(41,23,'pendiente','',12.16587600,-86.34361300,NULL,NULL,NULL,'Logística - Datos de Envío Completados','2026-01-30 14:36:41'),(42,23,'pendiente','',12.13835500,-86.33541600,NULL,NULL,NULL,'Logística - Datos de Envío Completados','2026-01-30 14:46:58'),(43,18,'pendiente','en_ruta',NULL,NULL,NULL,NULL,NULL,'Confirmado por Repartidor','2026-01-30 17:04:15'),(44,26,'pendiente','',12.09108700,-86.22922200,NULL,NULL,NULL,'Logística - Datos de Envío Completados','2026-01-30 20:10:30'),(45,26,'','en_ruta',NULL,NULL,NULL,NULL,NULL,'Confirmado por Repartidor','2026-01-30 20:12:19'),(46,26,'en_ruta','entregado',0.00000000,0.00000000,NULL,'uploads/entregas/firma_26_1769804065.png','se entrego a la persona indicada','se entrego a la persona indicada','2026-01-30 20:14:25'),(47,27,'pendiente','',12.08569500,-86.32507300,NULL,NULL,NULL,'Logística - Datos de Envío Completados','2026-01-31 17:39:02'),(48,23,'','en_ruta',NULL,NULL,NULL,NULL,NULL,'Confirmado por Repartidor','2026-01-31 17:39:23'),(49,27,'','entregado',36.64200000,-78.32560000,NULL,'uploads/entregas/firma_27_1769881652.png','se entrego a la persona de recepcion ','se entrego a la persona de recepcion ','2026-01-31 17:47:32'),(50,28,'pendiente','',12.16931600,-86.40738500,NULL,NULL,NULL,'Logística - Datos de Envío Completados','2026-01-31 17:56:00'),(51,28,'','en_ruta',NULL,NULL,NULL,NULL,NULL,'Confirmado por Repartidor','2026-01-31 18:04:33'),(52,29,'pendiente','',12.13466300,-86.33957900,NULL,NULL,NULL,'Logística - Datos de Envío Completados','2026-01-31 18:36:17'),(53,29,'','en_ruta',NULL,NULL,NULL,NULL,NULL,'Confirmado por Repartidor','2026-01-31 18:36:40'),(54,29,'en_ruta','entregado',36.64200000,-78.32560000,NULL,'uploads/entregas/firma_29_1769884830.png','','','2026-01-31 18:40:30'),(55,12,'en_ruta','entregado',36.64200000,-78.32560000,NULL,'uploads/entregas/firma_12_1769884888.png','','','2026-01-31 18:41:28'),(56,30,'pendiente','',12.12243200,-86.31221500,NULL,NULL,NULL,'Logística - Datos de Envío Completados','2026-02-01 23:26:24');
/*!40000 ALTER TABLE `historial_seguimiento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modulos`
--

DROP TABLE IF EXISTS `modulos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `modulos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `icono` varchar(50) DEFAULT NULL,
  `orden` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modulos`
--

LOCK TABLES `modulos` WRITE;
/*!40000 ALTER TABLE `modulos` DISABLE KEYS */;
INSERT INTO `modulos` VALUES (1,'Dashboard','dashboard','bi-speedometer2',1),(2,'Envíos','paquetes','bi-box-seam',2),(3,'Despacho','despacho','bi-truck',3),(4,'Rutas','rutas','bi-map',4),(5,'Usuarios','usuarios','bi-people',5),(6,'Configuración','configuracion','bi-gear',6),(7,'Etiquetas','etiquetas','bi-qr-code',8),(8,'Ver Ruta','ver-ruta','bi-geo-alt',9),(9,'Optimizar Ruta','optimizar','bi-lightning-charge',17),(10,'Entregas','entregas','bi-box-seam',13),(11,'Historial','historial','bi-clock-history',14),(12,'Mi Ruta','mi-ruta','bi-map',15),(15,'Ordenar Menú','ordenar-menu','bi-list',16),(18,'Recetas','recetas','bi-receipt',10),(19,'Alistamiento','alistamiento','bi-clipboard-check',11),(20,'Asignación de Paquetes','preparacion-paquetes','bi-boxes',7),(21,'Historial Alistamiento','historial-alistamiento','bi-clock-history',12);
/*!40000 ALTER TABLE `modulos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paquete_items`
--

DROP TABLE IF EXISTS `paquete_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paquete_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `paquete_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `paquete_id` (`paquete_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `paquete_items_ibfk_1` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `paquete_items_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paquete_items`
--

LOCK TABLES `paquete_items` WRITE;
/*!40000 ALTER TABLE `paquete_items` DISABLE KEYS */;
INSERT INTO `paquete_items` VALUES (3,23,5,2),(4,26,17,3),(5,27,18,1),(6,28,5,1),(7,28,3,1),(8,28,12,2),(9,28,11,1),(10,29,10,2),(11,30,19,2);
/*!40000 ALTER TABLE `paquete_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paquetes`
--

DROP TABLE IF EXISTS `paquetes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paquetes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tracking_id` varchar(20) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `destinatario_nombre` varchar(100) NOT NULL,
  `email_destinatario` varchar(255) DEFAULT NULL,
  `telefono_destinatario` varchar(20) DEFAULT NULL,
  `direccion_destino` varchar(255) NOT NULL,
  `lat_destino` decimal(10,8) NOT NULL,
  `lon_destino` decimal(11,8) NOT NULL,
  `estado` enum('picking','pendiente','asignado','retirado','en_ruta','entregado','no_entregado') DEFAULT 'pendiente',
  `repartidor_id` int(11) DEFAULT NULL,
  `bodega_id` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_despacho` timestamp NULL DEFAULT NULL,
  `orden_visita` int(11) DEFAULT 9999,
  `receta_id` int(11) DEFAULT NULL,
  `fecha_retiro` datetime DEFAULT NULL,
  `usuario_retiro` int(11) DEFAULT NULL,
  `fecha_entrega` datetime DEFAULT NULL,
  `nombre_recibe` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tracking_id` (`tracking_id`),
  KEY `repartidor_id` (`repartidor_id`),
  KEY `idx_paquetes_receta` (`receta_id`),
  CONSTRAINT `fk_paquetes_receta` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `paquetes_ibfk_1` FOREIGN KEY (`repartidor_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paquetes`
--

LOCK TABLES `paquetes` WRITE;
/*!40000 ALTER TABLE `paquetes` DISABLE KEYS */;
INSERT INTO `paquetes` VALUES (1,'PKG-692C6B3905EA2','este es un tes para ver si guarda todo lo en la base de datos y','Prueba 1',NULL,NULL,'Villa Kelly 3ra calle',12.04475500,-86.21315000,'entregado',2,NULL,'2025-11-30 16:05:13','2025-12-03 04:24:10',NULL,9999,NULL,NULL,NULL,NULL,NULL),(2,'PKG-692C6B3906B3F','este es un tes para ver si guarda todo lo en la base de datos y','Prueba 1',NULL,NULL,'Villa Kelly 3ra calle',12.04475500,-86.21315000,'entregado',2,NULL,'2025-11-30 16:05:13','2025-12-03 04:24:35',NULL,9999,NULL,NULL,NULL,NULL,NULL),(3,'PKG-692C6B6666C25','este es un tes para ver si guarda todo lo en la base de datos y','Prueba 1',NULL,NULL,'Villa Kelly 3ra calle',12.04475500,-86.21315000,'entregado',2,NULL,'2025-11-30 16:05:58','2025-12-03 04:28:18',NULL,9999,NULL,NULL,NULL,NULL,NULL),(4,'PKG-692C792C43204','Caja pequeña - Electrónicos','María González','maria@ejemplo.com',NULL,'Metrocentro, frente a Pizza Hut',12.12080000,-86.26830000,'entregado',2,NULL,'2025-11-30 17:04:44','2025-12-03 04:28:23',NULL,9999,NULL,NULL,NULL,NULL,NULL),(5,'PKG-692C792C43D88','Sobre - Documentos','Carlos Ramírez','carlos@ejemplo.com',NULL,'Plaza Inter, entrada principal',12.11560000,-86.23610000,'entregado',2,NULL,'2025-11-30 17:04:44','2025-12-03 04:34:19',NULL,9999,NULL,NULL,NULL,NULL,NULL),(6,'PKG-692C792C4446E','Paquete mediano - Libros','Ana Martínez','ana@ejemplo.com',NULL,'Universidad Centroamericana (UCA)',12.11670000,-86.26970000,'entregado',2,NULL,'2025-11-30 17:04:44','2025-12-03 04:34:24',NULL,9999,NULL,NULL,NULL,NULL,NULL),(7,'PKG-692C792C44500','Caja grande - Ropa','Roberto Silva','roberto@ejemplo.com',NULL,'Rotonda El Güegüense',12.13280000,-86.25080000,'entregado',2,NULL,'2025-11-30 17:04:44','2025-12-03 04:34:29',NULL,9999,NULL,NULL,NULL,NULL,NULL),(8,'PKG-692C792C44570','Sobre - Tarjetas','Laura Pérez','laura@ejemplo.com',NULL,'Galería Santo Domingo',12.10890000,-86.25030000,'entregado',2,NULL,'2025-11-30 17:04:44','2025-12-03 05:11:12',NULL,9999,NULL,NULL,NULL,NULL,NULL),(9,'PKG-692C792C445EA','Paquete pequeño - Medicinas','José Hernández','jose@ejemplo.com',NULL,'Hospital Militar',12.14190000,-86.27440000,'entregado',2,NULL,'2025-11-30 17:04:44','2025-12-07 08:21:17',NULL,9999,NULL,NULL,NULL,NULL,NULL),(10,'PKG-692C792C4466A','Caja mediana - Repuestos','Patricia López','patricia@ejemplo.com',NULL,'Mercado Oriental, entrada sur',12.14610000,-86.25470000,'en_ruta',2,NULL,'2025-11-30 17:04:44','2026-01-24 15:27:43',NULL,1,NULL,NULL,NULL,NULL,NULL),(11,'PKG-692C792C44714','Sobre - Boletos','Miguel Ángel Torres','miguel@ejemplo.com',NULL,'Estadio Nacional Denis Martínez',12.13610000,-86.26560000,'en_ruta',2,NULL,'2025-11-30 17:04:44','2026-01-24 15:27:43',NULL,2,NULL,NULL,NULL,NULL,NULL),(12,'PKG-692C792C44794','Paquete pequeño - Artesanías','Sofía Morales','sofia@ejemplo.com',NULL,'Catedral Metropolitana de Managua',12.13640000,-86.25140000,'entregado',2,NULL,'2025-11-30 17:04:44','2026-01-31 18:41:28',NULL,3,NULL,NULL,NULL,NULL,NULL),(13,'PKG-692C792C44821','Caja grande - Juguetes','Fernando Castillo','fernando@ejemplo.com',NULL,'Parque Las Palmas',12.12780000,-86.25810000,'en_ruta',2,NULL,'2025-11-30 17:04:44','2026-01-24 15:27:43',NULL,4,NULL,NULL,NULL,NULL,NULL),(14,'PKG-692D18095345A',NULL,'Cliente Prueba',NULL,NULL,'Managua Centro',12.13640000,-86.25140000,'en_ruta',7,NULL,'2025-12-01 04:22:33','2026-01-23 17:50:09',NULL,9999,NULL,NULL,NULL,NULL,NULL),(15,'PKG-692D1952C5E40','','Cliente Prueba','',NULL,'Managua Centro',12.13640000,-86.25140000,'en_ruta',7,NULL,'2025-12-01 04:28:02','2026-01-10 21:30:59',NULL,9999,NULL,NULL,NULL,NULL,NULL),(16,'PKG2025120712FD59','esto es un test','Juan Perez','test@test.com',NULL,'tese',12.12291500,-86.26402000,'en_ruta',7,NULL,'2025-12-07 11:25:53','2026-01-10 21:47:49',NULL,9999,NULL,NULL,NULL,NULL,NULL),(17,'PKG20260123C69529','casa roja','Bryan Rivas','bryan@gmail.com',NULL,'Loma linda',12.10022300,-86.30556500,'entregado',2,NULL,'2026-01-23 14:13:32','2026-01-23 17:15:28',NULL,9999,NULL,NULL,NULL,NULL,NULL),(18,'REC0008-260126','test','Cliente Receta','',NULL,'Dirección Cliente (Pendiente)',13.56590200,-85.57587600,'en_ruta',2,1,'2026-01-26 17:18:40','2026-01-30 17:04:15',NULL,9999,8,NULL,NULL,NULL,NULL),(19,'REC0010-260126','','Cliente Receta',NULL,NULL,'Dirección Cliente (Pendiente)',0.00000000,0.00000000,'asignado',7,1,'2026-01-26 17:24:11','2026-01-26 21:34:48',NULL,9999,10,NULL,NULL,NULL,NULL),(20,'2020-260126','','Cliente Receta','',NULL,'Dirección Cliente (Pendiente)',12.01111400,-86.31698000,'en_ruta',2,1,'2026-01-26 21:30:22','2026-01-29 17:50:14','2026-01-26 22:49:09',9999,17,NULL,NULL,NULL,NULL),(21,'156573-260126','','Cliente Receta',NULL,NULL,'Dirección Cliente (Pendiente)',0.00000000,0.00000000,'asignado',7,1,'2026-01-26 22:55:08','2026-01-26 22:55:08',NULL,9999,16,NULL,NULL,NULL,NULL),(23,'REC-0006-300126','','Kit Reparación Motor','soporteit@mastertec.com.ni','84231946','Managua Nicaragua',12.13835500,-86.33541600,'en_ruta',2,NULL,'2026-01-30 14:36:41','2026-01-31 17:39:23',NULL,9999,6,NULL,NULL,NULL,NULL),(26,'16848745-30012621103','cajita pqeuañas 8*8','JUanito perzoza','ejemplo@mail.com','85456538','las colinas',12.09108700,-86.22922200,'entregado',2,NULL,'2026-01-30 20:10:30','2026-01-30 20:14:25',NULL,9999,18,NULL,NULL,NULL,NULL),(27,'310126-310126183902','caja grande para evitar q se mal logre','Preuba de Historial Log','testet@mastertec.com.ni','26218985','Managua Nicaragua',12.08569500,-86.32507300,'entregado',2,NULL,'2026-01-31 17:39:02','2026-01-31 17:47:32',NULL,9999,19,NULL,NULL,NULL,NULL),(28,'REC-0009-31012618560','test','Kit Embrague Reforzado','teste@mastertetc.com.ni','tets','test',12.16931600,-86.40738500,'en_ruta',2,NULL,'2026-01-31 17:56:00','2026-01-31 18:04:33',NULL,9999,9,NULL,NULL,NULL,NULL),(29,'REC-0001-31012619361','tuti','Kit Reparación Motor','tuti@tuti.com','tuti','la misma',12.13466300,-86.33957900,'entregado',2,NULL,'2026-01-31 18:36:17','2026-01-31 18:40:30',NULL,9999,1,NULL,NULL,NULL,NULL),(30,'233418-010226182624','preguguntar por aldair molina.','aldana marcos y moslduras','','84857004','caruna rl 1c arriba 3c al lago',12.12243200,-86.31221500,'asignado',2,NULL,'2026-02-01 23:26:24','2026-02-01 23:26:24',NULL,9999,20,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `paquetes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permisos`
--

DROP TABLE IF EXISTS `permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permisos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rol_id` int(11) NOT NULL,
  `modulo_id` int(11) NOT NULL,
  `acciones` varchar(255) DEFAULT 'ver',
  PRIMARY KEY (`id`),
  KEY `rol_id` (`rol_id`),
  KEY `modulo_id` (`modulo_id`),
  CONSTRAINT `permisos_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permisos_ibfk_2` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=133 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permisos`
--

LOCK TABLES `permisos` WRITE;
/*!40000 ALTER TABLE `permisos` DISABLE KEYS */;
INSERT INTO `permisos` VALUES (9,3,1,'ver'),(10,3,2,'ver,crear,editar'),(11,3,3,'ver,crear'),(12,3,4,'ver'),(30,3,1,'ver'),(31,3,2,'ver,crear,editar'),(32,3,3,'ver,crear'),(62,1,1,'ver,crear,editar,eliminar'),(63,1,2,'ver,crear,editar,eliminar'),(64,1,3,'ver,crear,editar,eliminar'),(65,1,4,'ver,crear,editar,eliminar'),(66,1,5,'ver,crear,editar,eliminar'),(67,1,6,'ver,crear,editar,eliminar'),(68,1,7,'ver,crear'),(69,1,8,'ver'),(70,1,9,'ver,crear'),(71,1,10,'ver,crear,editar,eliminar'),(72,1,11,'ver'),(73,1,12,'ver'),(118,1,15,'ver'),(119,4,1,'ver'),(120,4,2,'ver'),(121,4,3,'ver'),(123,1,21,'ver_modulo,ver_detalles'),(125,4,21,'ver_modulo,ver_detalles'),(126,2,1,'ver'),(127,2,3,'ver'),(128,2,10,'ver'),(129,2,11,'ver'),(130,2,12,'ver'),(131,3,20,'ver,crear,editar'),(132,1,20,'ver,crear,editar,eliminar');
/*!40000 ALTER TABLE `permisos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `cantidad` int(11) DEFAULT 0,
  `precio` decimal(10,2) DEFAULT 0.00,
  `bodega_id` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `bodega_id` (`bodega_id`),
  KEY `codigo_2` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,'S254','Balinera',NULL,0,0.00,0,'2026-01-23 22:20:25','2026-01-23 22:20:25'),(2,'S259','Cruz cardanica',NULL,0,0.00,0,'2026-01-23 22:24:07','2026-01-23 22:24:07'),(3,'PROD-001','Filtro de Aceite',NULL,99,0.00,1,'2026-01-23 22:43:46','2026-01-31 17:56:00'),(4,'PROD-002','Bujía Iridium',NULL,100,0.00,1,'2026-01-23 22:43:46','2026-01-23 22:43:46'),(5,'PROD-003','Aceite 10W-30',NULL,97,0.00,1,'2026-01-23 22:43:46','2026-01-31 17:56:00'),(6,'PROD-004','Pastillas de Freno',NULL,100,0.00,1,'2026-01-23 22:43:46','2026-01-23 22:43:46'),(7,'PROD-005','Amortiguador Delantero',NULL,100,0.00,1,'2026-01-23 22:43:46','2026-01-23 22:43:46'),(8,'PROD-006','Batería 12V',NULL,100,0.00,1,'2026-01-23 22:43:46','2026-01-23 22:43:46'),(9,'PROD-007','Radiador',NULL,100,0.00,1,'2026-01-23 22:43:46','2026-01-23 22:43:46'),(10,'PROD-008','Espejo Retrovisor',NULL,98,0.00,1,'2026-01-23 22:43:46','2026-01-31 18:36:17'),(11,'PROD-009','Líquido de Frenos',NULL,99,0.00,1,'2026-01-23 22:43:46','2026-01-31 17:56:00'),(12,'PROD-010','Kit de Embrague',NULL,98,0.00,1,'2026-01-23 22:43:46','2026-01-31 17:56:00'),(13,'4528','Perno expasor',NULL,0,0.00,0,'2026-01-26 15:19:45','2026-01-26 15:19:45'),(14,'7854','goloso',NULL,0,0.00,0,'2026-01-26 15:20:31','2026-01-26 15:20:31'),(15,'8547','pasta gipson',NULL,0,0.00,0,'2026-01-26 15:20:31','2026-01-26 15:20:31'),(16,'5252','Teste para ver la hora de creacion',NULL,0,0.00,0,'2026-01-26 20:36:28','2026-01-26 20:36:28'),(17,'52523','cruz cardanica',NULL,-3,0.00,0,'2026-01-30 20:07:44','2026-01-30 20:10:30'),(18,'3636','prueba log',NULL,-1,0.00,0,'2026-01-31 17:37:18','2026-01-31 17:39:02'),(19,'1243','cruz cardanica',NULL,-2,0.00,0,'2026-02-01 23:24:45','2026-02-01 23:26:24');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `receta_items`
--

DROP TABLE IF EXISTS `receta_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receta_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `receta_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `receta_id` (`receta_id`),
  CONSTRAINT `receta_items_ibfk_1` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `receta_items_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `receta_items`
--

LOCK TABLES `receta_items` WRITE;
/*!40000 ALTER TABLE `receta_items` DISABLE KEYS */;
INSERT INTO `receta_items` VALUES (10,1,10,2),(11,2,11,3),(12,3,6,5),(13,3,5,3),(14,4,12,5),(15,4,4,3),(16,5,10,5),(17,5,12,3),(18,6,5,2),(19,7,4,1),(20,7,5,5),(21,7,7,4),(22,8,4,3),(23,8,9,3),(24,8,8,3),(25,9,5,1),(26,9,3,1),(27,9,12,2),(28,9,11,1),(29,10,11,4),(30,10,7,2),(31,11,4,2),(32,11,6,1),(33,12,5,5),(34,12,9,5),(35,12,4,5),(36,12,10,2),(37,13,6,3),(38,13,10,4),(39,14,3,5),(40,14,5,5),(41,15,8,2),(42,15,12,5),(43,15,9,4),(45,16,13,10),(46,16,14,10),(47,16,15,2),(49,17,16,1),(50,18,17,3),(51,19,18,1),(52,20,19,2);
/*!40000 ALTER TABLE `receta_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recetas`
--

DROP TABLE IF EXISTS `recetas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recetas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_factura` varchar(50) NOT NULL,
  `cliente` varchar(100) NOT NULL,
  `usuario_creacion` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','alistado','asignado','retirado','entregado','en_ruta') DEFAULT 'pendiente',
  `fecha_alistamiento` datetime DEFAULT NULL,
  `usuario_alistamiento` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_factura` (`codigo_factura`),
  KEY `idx_recetas_estado` (`estado`),
  KEY `usuario_creacion` (`usuario_creacion`),
  CONSTRAINT `recetas_ibfk_1` FOREIGN KEY (`usuario_creacion`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recetas`
--

LOCK TABLES `recetas` WRITE;
/*!40000 ALTER TABLE `recetas` DISABLE KEYS */;
INSERT INTO `recetas` VALUES (1,'REC-0001','Kit Reparación Motor',1,'2026-01-23 13:43:46','entregado','2026-01-29 15:23:17',1),(2,'REC-0002','Kit Afinamiento Toyota',1,'2026-01-23 04:43:46','alistado','2026-01-29 15:26:23',1),(3,'REC-0003','Mantenimiento 5000 KM',1,'2026-01-22 16:43:46','alistado','2026-01-31 12:35:50',1),(4,'REC-0004','Mantenimiento 5000 KM',1,'2026-01-22 23:43:46','alistado','2026-01-30 14:16:34',1),(5,'REC-0005','Kit Reparación Motor',1,'2026-01-23 08:43:46','alistado','2026-01-29 15:24:37',1),(6,'REC-0006','Kit Reparación Motor',1,'2026-01-23 19:43:46','en_ruta','2026-01-26 17:07:55',1),(7,'REC-0007','Kit Suspensión Delantera',1,'2026-01-22 04:43:46','pendiente',NULL,NULL),(8,'REC-0008','Kit Suspensión Delantera',1,'2026-01-22 01:43:46','asignado','2026-01-26 09:17:47',1),(9,'REC-0009','Kit Embrague Reforzado',1,'2026-01-23 15:43:46','en_ruta','2026-01-26 17:08:09',1),(10,'REC-0010','Kit Suspensión Delantera',1,'2026-01-22 03:43:46','asignado','2026-01-26 11:24:02',1),(11,'REC-0011','Paquete Eléctrico Básico',1,'2026-01-22 23:43:46','alistado','2026-01-31 11:55:26',1),(12,'REC-0012','Kit Suspensión Delantera',1,'2026-01-22 06:43:46','pendiente',NULL,NULL),(13,'REC-0013','Kit Reparación Motor',1,'2026-01-21 23:43:46','pendiente',NULL,NULL),(14,'REC-0014','Paquete Eléctrico Básico',1,'2026-01-22 00:43:46','alistado','2026-01-26 15:14:23',1),(15,'REC-0015','Kit Afinamiento Toyota',1,'2026-01-22 11:43:46','pendiente',NULL,NULL),(16,'156573','Fulanito de tal',1,'2026-01-26 15:19:45','asignado','2026-01-26 15:21:59',1),(17,'2020','Tetsto',1,'2026-01-26 20:36:28','retirado','2026-01-26 15:21:47',1),(18,'16848745','JUanito perzoza',1,'2026-01-30 20:07:44','entregado','2026-01-30 14:08:12',1),(19,'310126','Preuba de Historial Log',1,'2026-01-31 17:37:18','entregado','2026-01-31 11:38:05',1),(20,'233418','aldana marcos y moslduras',1,'2026-02-01 23:24:45','','2026-02-01 15:25:12',1);
/*!40000 ALTER TABLE `recetas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Administrador','Acceso total al sistema','2025-12-06 01:26:21'),(2,'Repartidor','Acceso limitado a rutas y entregas','2025-12-06 01:26:21'),(3,'Logistica','Gestión de paquetes y despacho','2025-12-06 01:26:21'),(4,'Bodega','Personal de bodega y almacén','2025-12-06 22:52:21');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sucursales`
--

DROP TABLE IF EXISTS `sucursales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sucursales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `direccion` text DEFAULT NULL,
  `lat` decimal(10,8) DEFAULT NULL,
  `lon` decimal(11,8) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sucursales`
--

LOCK TABLES `sucursales` WRITE;
/*!40000 ALTER TABLE `sucursales` DISABLE KEYS */;
INSERT INTO `sucursales` VALUES (1,'LogisticPRO',NULL,12.13638900,-86.25138900,NULL,1,'2026-01-31 15:43:18');
/*!40000 ALTER TABLE `sucursales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ubicaciones_repartidor`
--

DROP TABLE IF EXISTS `ubicaciones_repartidor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ubicaciones_repartidor` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `repartidor_id` int(11) NOT NULL,
  `latitud` decimal(10,8) NOT NULL,
  `longitud` decimal(11,8) NOT NULL,
  `precision_metros` float DEFAULT NULL,
  `velocidad` float DEFAULT NULL,
  `heading` float DEFAULT NULL,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_repartidor` (`repartidor_id`),
  KEY `idx_fecha` (`fecha_actualizacion`),
  CONSTRAINT `ubicaciones_repartidor_ibfk_1` FOREIGN KEY (`repartidor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ubicaciones_repartidor`
--

LOCK TABLES `ubicaciones_repartidor` WRITE;
/*!40000 ALTER TABLE `ubicaciones_repartidor` DISABLE KEYS */;
INSERT INTO `ubicaciones_repartidor` VALUES (1,7,12.04489700,-86.21300110,45.6,NULL,NULL,'2026-01-11 15:45:03'),(11,2,12.14436416,-86.24503926,86,NULL,NULL,'2026-01-23 14:15:50');
/*!40000 ALTER TABLE `ubicaciones_repartidor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) DEFAULT NULL,
  `rol` enum('admin','repartidor','bodega') NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_usuario_rol` (`rol_id`),
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Administrador Principal','admin@logisticpro.com','$2y$10$RiEg7npmv6VckKBczju9qe26HZ0pmvf8SMNr5xO5aqqCsPtpZTVse',1,'admin','2025-11-30 15:41:12'),(2,'Juan Repartidor','juan@logisticpro.com','$2y$10$xJT2Bg17cICTvTX0C3zRpezYOPGw1EvwiQgbEmylpoIgflQYMKDIO',2,'repartidor','2025-11-30 15:41:12'),(3,'Bodega Central','bodega@logisticpro.com','$2y$10$H6v84jcZ.gko7p5xFKH0b.xIU/XOADmUkvGX0fM.dAdC/KB8iCH2y',4,'bodega','2025-11-30 17:58:54'),(7,'Repartidor Test','repartotest@logisticpro.com','$2y$10$Z4ZVchdMRWYQ.3oHYsVmxuVwzJ8RKuWwah9OWRXrKc8uKAxzRFZ9K',2,'repartidor','2026-01-10 20:30:11');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-03-28 13:03:20
