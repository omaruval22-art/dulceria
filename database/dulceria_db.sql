-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: dulceria_db
-- ------------------------------------------------------
-- Server version	9.6.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
SET @MYSQLDUMP_TEMP_LOG_BIN = @@SESSION.SQL_LOG_BIN;
SET @@SESSION.SQL_LOG_BIN= 0;

--
-- GTID state at the beginning of the backup 
--

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ 'f52580d5-3742-11f1-b10a-f8edfc25a40a:1-63';

--
-- Table structure for table `detalle_venta`
--

DROP TABLE IF EXISTS `detalle_venta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_venta` (
  `id_detalle` int NOT NULL AUTO_INCREMENT,
  `id_venta` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` int NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `fk_detalle_venta` (`id_venta`),
  KEY `fk_detalle_producto` (`id_producto`),
  CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detalle_venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_venta`
--

LOCK TABLES `detalle_venta` WRITE;
/*!40000 ALTER TABLE `detalle_venta` DISABLE KEYS */;
INSERT INTO `detalle_venta` VALUES (1,1,1,3,85.00,255.00),(2,1,5,1,35.00,35.00),(3,2,1,4,85.00,340.00),(4,2,5,5,35.00,175.00),(5,2,4,3,55.00,165.00),(6,2,2,7,65.50,458.50),(7,3,4,3,55.00,165.00),(8,3,2,1,65.50,65.50),(9,3,5,4,35.00,140.00);
/*!40000 ALTER TABLE `detalle_venta` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal`
--

DROP TABLE IF EXISTS `personal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal` (
  `codigo_personal` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `rol` enum('administrador','empleado') NOT NULL,
  `turno` varchar(30) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `pin` varchar(255) NOT NULL,
  PRIMARY KEY (`codigo_personal`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal`
--

LOCK TABLES `personal` WRITE;
/*!40000 ALTER TABLE `personal` DISABLE KEYS */;
INSERT INTO `personal` VALUES (1,'Omar','Ruvalcaba','administrador','Mixto','Zapopan','3300000000','omar@gmail.com','000000'),(2,'Gabriela','Garcia','administrador','Mixto','Guadalajara','3322222222','gabriela@gmail.com','111111'),(3,'Sofia','Villegas','empleado','Matutino','Guadalajara','3333333333','sofia.caja@gmail.com','222222'),(4,'Diego','Martinez','empleado','Vespertino','Zapopan','4444444444','diego.almacen@gmail.com','333333'),(5,'Manuel','Osuna','empleado','Matutino','Zapopan','3333333300','manuelo@outlook.com','$2y$10$FzGKek8S/w/akVeN9R2Rtug2AYYy8ZKK.1K/SQZIthFQ9SQ69x0IW'),(6,'Andrea','Lopez','empleado','Mixto','Guadalajara','3333333399','andrelo@outlook.com','$2y$10$5XSKZzrAwJJ3Cngsig0QBud0xM/I6eLRvb8BRhvQDkyiDZXX6QYsW'),(7,'Angel','Perez','empleado','Mixto','Zapopan','3333333338','angelp@outlook.com','$2y$10$wxhu6VFEdjqzvXCphy8qiOXYvnyGzfhBMj1dxy3qe/GwuNjLVJjfW');
/*!40000 ALTER TABLE `personal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id_producto` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text,
  `tipo` varchar(50) DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `cantidad` int NOT NULL DEFAULT '0',
  `sku` varchar(50) NOT NULL,
  `imagen` varchar(255) DEFAULT 'logo.png',
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `sku` (`sku`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,'Ranas de Chocolate','Ranas de chocolate con leche de 70% cacao. Incluye una cromo coleccionable de un mago famoso.','Chocolates',85.00,43,'HD-CHO-001','prod_HD-CHO-001_1785371345.png'),(2,'Grageas de Sabores','Caja de grageas con sabores que van desde cereza y manzana hasta cera de oído y huevo podrido.','Gominolas',65.50,80,'HD-GRA-002','prod_HD-GRA-002_1785372223.png'),(3,'Varitas de Regaliz','Varitas elaboradas con extracto de regaliz negro dulce y un toque de extracto de raíz de saúco.','Regaliz',45.00,75,'HD-REG-003','prod_HD-REG-003_1785371546.png'),(4,'Sapos de Menta','Chocolates en forma de sapo rellenos de crema de menta crujiente que saltan levemente en el estómago.','Chocolates',55.00,34,'HD-CHO-004','prod_HD-CHO-004_1785372071.png'),(5,'Plumas de Azúcar','Dulces translúcidos en forma de pluma de escribir. Ideales para chupar en clase sin ser descubierto.','Caramelos',35.00,110,'HD-CAR-005','prod_HD-CAR-005_1785371687.png'),(6,'Caramelos Explosivos','Pequeños caramelos efervescentes que chispean al contacto con la lengua, creando una sensación mágica de burbujas.','Caramelos',40.00,90,'HD-CAR-006','prod_HD-CAR-006_1785373888.png'),(7,'Nubes de Frambuesa','Suaves malvaviscos rosados con sabor a frambuesa y un toque de vainilla, que se derriten mágicamente en la boca.','Malvaviscos',38.00,110,'HD-MAL-007','logo.png');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas` (
  `id_venta` int NOT NULL AUTO_INCREMENT,
  `folio` varchar(50) NOT NULL,
  `cantidad` int NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `iva` decimal(10,2) NOT NULL,
  `monto_total` decimal(10,2) NOT NULL,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP,
  `codigo_personal` int NOT NULL,
  PRIMARY KEY (`id_venta`),
  UNIQUE KEY `folio` (`folio`),
  KEY `fk_ventas_personal` (`codigo_personal`),
  CONSTRAINT `fk_ventas_personal` FOREIGN KEY (`codigo_personal`) REFERENCES `personal` (`codigo_personal`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

LOCK TABLES `ventas` WRITE;
/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
INSERT INTO `ventas` VALUES (1,'FL-20260730-63948',4,250.00,40.00,290.00,'2026-07-29 18:15:51',1),(2,'FL-20260730-893A4',19,981.47,157.03,1138.50,'2026-07-29 18:52:06',4),(3,'FL-20260730-757DA',8,319.40,51.10,370.50,'2026-07-29 18:54:27',2);
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
UNLOCK TABLES;
SET @@SESSION.SQL_LOG_BIN = @MYSQLDUMP_TEMP_LOG_BIN;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-07-30  1:47:11
