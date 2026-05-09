-- MySQL dump 10.13  Distrib 8.0.36, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: pxe_manager
-- ------------------------------------------------------
-- Server version	8.0.45-0ubuntu0.22.04.1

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

CREATE DATABASE IF NOT EXISTS pxe_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pxe_manager;
--
-- Table structure for table `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=153 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,1,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:22:35'),(2,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:22:49'),(3,1,'create_user','Usuari \'11111\' creat','127.0.0.1','2026-04-12 16:23:04'),(4,1,'create_user','Usuari \'22222\' creat (admin)','127.0.0.1','2026-04-12 16:23:07'),(5,1,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:24:20'),(6,NULL,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:24:24'),(7,NULL,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:24:31'),(8,NULL,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:24:37'),(9,NULL,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:24:39'),(10,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:24:44'),(11,1,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:25:12'),(12,2,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:25:17'),(13,2,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:25:19'),(14,6,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:25:23'),(15,6,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:25:25'),(16,NULL,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:25:30'),(17,NULL,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:25:32'),(18,NULL,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:25:36'),(19,NULL,'change_role','Usuari \'Antonio Morillas\' → rol admin','127.0.0.1','2026-04-12 16:26:03'),(20,NULL,'change_role','Usuari \'Antonio Morillas\' → rol admin','127.0.0.1','2026-04-12 16:26:09'),(21,NULL,'delete_user','Usuari \'Antonio Morillas\' eliminat','127.0.0.1','2026-04-12 16:26:18'),(22,NULL,'change_role','Usuari \'Antonio Morillas\' → rol user','127.0.0.1','2026-04-12 16:26:35'),(23,NULL,'change_role','Usuari \'Antonio Morillas\' → rol user','127.0.0.1','2026-04-12 16:26:41'),(24,NULL,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:26:51'),(25,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:26:56'),(26,1,'delete_user','Usuari \'Antonio Morillas\' eliminat','127.0.0.1','2026-04-12 16:27:04'),(27,1,'change_role','Usuari \'Antonio Morillas\' → rol admin','127.0.0.1','2026-04-12 16:27:15'),(28,1,'change_role','Usuari \'Antonio Morillas\' → rol admin','127.0.0.1','2026-04-12 16:27:17'),(29,1,'create_user','Usuari \'372478234\' creat (admin)','127.0.0.1','2026-04-12 16:27:24'),(30,1,'create_user','Usuari \'4674956\' creat','127.0.0.1','2026-04-12 16:27:30'),(31,1,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:31:46'),(32,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:32:05'),(33,1,'upload','Sistema \'fedora\' (fedora) pujat correctament','127.0.0.1','2026-04-12 16:34:44'),(34,1,'upload','Sistema \'fedora43\' (fedora) pujat correctament','127.0.0.1','2026-04-12 16:35:19'),(35,1,'delete','Sistema \'fedora43\' eliminat','127.0.0.1','2026-04-12 16:36:10'),(36,1,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:36:13'),(37,6,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 16:36:20'),(38,6,'upload','Sistema \'ubuntu\' (ubuntu) pujat correctament','127.0.0.1','2026-04-12 16:36:36'),(39,6,'logout','Cierre de sesión','127.0.0.1','2026-04-12 16:36:58'),(40,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-12 18:32:08'),(41,1,'upload','Sistema \'proves\' (generic) pujat correctament','127.0.0.1','2026-04-12 18:33:32'),(42,1,'logout','Cierre de sesión','127.0.0.1','2026-04-12 18:34:56'),(43,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:10:19'),(44,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:11:50'),(45,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:12:50'),(46,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:12:52'),(47,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:19:19'),(48,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:23:08'),(49,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:23:17'),(50,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:23:19'),(51,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:24:04'),(52,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:24:06'),(53,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:29:05'),(54,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:29:27'),(55,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:32:36'),(56,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:32:38'),(57,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 10:54:55'),(58,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 10:55:07'),(59,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 11:01:29'),(60,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 11:01:33'),(61,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 11:02:29'),(62,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 11:02:33'),(63,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-13 11:11:16'),(64,1,'logout','Cierre de sesión','127.0.0.1','2026-04-13 11:11:23'),(65,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-16 12:03:16'),(66,1,'upload','Sistema \'abc\' (fedora) pujat correctament','127.0.0.1','2026-04-16 12:04:10'),(67,1,'logout','Cierre de sesión','127.0.0.1','2026-04-16 12:04:25'),(68,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-16 12:06:30'),(69,1,'logout','Cierre de sesión','127.0.0.1','2026-04-16 12:06:37'),(70,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-16 12:06:40'),(71,1,'logout','Cierre de sesión','127.0.0.1','2026-04-16 12:06:42'),(72,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-16 12:06:53'),(73,1,'logout','Cierre de sesión','127.0.0.1','2026-04-16 12:06:58'),(74,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-18 12:26:41'),(75,1,'logout','Cierre de sesión','127.0.0.1','2026-04-18 12:27:14'),(76,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-19 01:07:48'),(77,1,'delete','Sistema \'abc\' eliminat','127.0.0.1','2026-04-19 01:07:55'),(78,1,'delete','Sistema \'fedora\' eliminat','127.0.0.1','2026-04-19 01:07:57'),(79,1,'delete','Sistema \'proves\' eliminat','127.0.0.1','2026-04-19 01:07:59'),(80,1,'delete','Sistema \'ubuntu\' eliminat','127.0.0.1','2026-04-19 01:08:01'),(81,1,'delete_user','Usuari \'\' eliminat','127.0.0.1','2026-04-19 01:08:20'),(82,1,'delete_user','Usuari \'\' eliminat','127.0.0.1','2026-04-19 01:08:22'),(83,1,'delete_user','Usuari \'Antonio Morillas\' eliminat','127.0.0.1','2026-04-19 01:08:33'),(84,1,'delete_user','Usuari \'Antonio Morillas\' eliminat','127.0.0.1','2026-04-19 01:08:34'),(85,1,'logout','Cierre de sesión','127.0.0.1','2026-04-19 01:08:49'),(86,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-19 18:00:22'),(87,1,'logout','Cierre de sesión','127.0.0.1','2026-04-19 18:21:21'),(88,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-20 23:31:53'),(89,1,'upload','Sistema \'a\' (ubuntu, NFS) pujat correctament','127.0.0.1','2026-04-20 23:35:06'),(90,1,'upload','Sistema \'b\' (ubuntu, NFS) pujat correctament','127.0.0.1','2026-04-20 23:35:38'),(91,1,'logout','Cierre de sesión','127.0.0.1','2026-04-20 23:42:52'),(92,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-20 23:52:43'),(93,1,'upload','Sistema \'v\' (ubuntu, NFS) pujat correctament','127.0.0.1','2026-04-20 23:52:55'),(94,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-21 23:05:55'),(95,1,'upload','Sistema \'qqq\' (ubuntu, squashfs) pujat correctament','127.0.0.1','2026-04-21 23:06:44'),(96,1,'upload','Sistema \'fedora\' (fedora, squashfs) pujat correctament','127.0.0.1','2026-04-21 23:08:10'),(97,1,'upload','Sistema \'fedora-nfs\' (fedora, NFS) pujat correctament','127.0.0.1','2026-04-21 23:08:49'),(98,1,'delete','Sistema \'a\' eliminat','127.0.0.1','2026-04-21 23:09:11'),(99,1,'delete','Sistema \'b\' eliminat','127.0.0.1','2026-04-21 23:09:13'),(100,1,'delete','Sistema \'qqq\' eliminat','127.0.0.1','2026-04-21 23:09:15'),(101,1,'delete','Sistema \'v\' eliminat','127.0.0.1','2026-04-21 23:09:17'),(102,1,'upload','Sistema \'ubuntu\' (ubuntu, squashfs) pujat correctament','127.0.0.1','2026-04-21 23:10:12'),(103,1,'upload','Sistema \'ubuntu-nfs\' (ubuntu, NFS) pujat correctament','127.0.0.1','2026-04-21 23:10:49'),(104,1,'logout','Cierre de sesión','127.0.0.1','2026-04-21 23:30:55'),(105,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-22 00:15:31'),(106,1,'logout','Cierre de sesión','127.0.0.1','2026-04-22 00:18:25'),(107,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-28 11:37:53'),(108,1,'delete','Sistema \'fedora\' eliminat','127.0.0.1','2026-04-28 11:38:03'),(109,1,'delete','Sistema \'fedora-nfs\' eliminat','127.0.0.1','2026-04-28 11:38:04'),(110,1,'delete','Sistema \'ubuntu\' eliminat','127.0.0.1','2026-04-28 11:38:08'),(111,1,'delete','Sistema \'ubuntu-nfs\' eliminat','127.0.0.1','2026-04-28 11:38:10'),(112,1,'logout','Cierre de sesión','127.0.0.1','2026-04-28 11:38:26'),(113,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-30 17:08:32'),(114,1,'logout','Cierre de sesión','127.0.0.1','2026-04-30 17:12:13'),(115,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-30 17:12:15'),(116,1,'logout','Cierre de sesión','127.0.0.1','2026-04-30 17:17:41'),(117,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-30 18:48:12'),(118,1,'upload','Sistema \'ubuntu24\' (ubuntu, squashfs) pujat correctament','127.0.0.1','2026-04-30 18:49:19'),(119,1,'upload','Sistema \'fedora43\' (fedora, squashfs) pujat correctament','127.0.0.1','2026-04-30 18:59:25'),(120,1,'upload','Sistema \'fedora41\' (fedora, NFS) pujat correctament','127.0.0.1','2026-04-30 19:06:58'),(121,1,'upload','Sistema \'ubuntu22\' (ubuntu, NFS) pujat correctament','127.0.0.1','2026-04-30 19:08:14'),(122,1,'edit','Sistema #16 actualitzat','127.0.0.1','2026-04-30 19:14:59'),(123,1,'delete','Sistema \'ubuntu24\' eliminat','127.0.0.1','2026-04-30 19:16:53'),(124,1,'upload','Sistema \'ubuntu24\' (ubuntu, squashfs) pujat correctament','127.0.0.1','2026-04-30 19:17:36'),(125,1,'logout','Cierre de sesión','127.0.0.1','2026-04-30 19:22:49'),(126,1,'login','Inici de sessió correcte','127.0.0.1','2026-04-30 19:25:55'),(127,1,'edit','Sistema #16 actualitzat','127.0.0.1','2026-04-30 19:43:23'),(128,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 13:50:32'),(129,1,'logout','Cierre de sesión','127.0.0.1','2026-05-01 14:01:59'),(130,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 14:02:29'),(131,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 14:16:05'),(132,1,'logout','Cierre de sesión','127.0.0.1','2026-05-01 14:39:31'),(133,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 15:47:30'),(134,1,'logout','Cierre de sesión','127.0.0.1','2026-05-01 16:10:22'),(135,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 17:04:53'),(136,1,'upload','Sistema \'super\' (ubuntu, squashfs) pujat correctament','127.0.0.1','2026-05-01 17:06:55'),(137,1,'edit','Sistema #19 actualitzat','127.0.0.1','2026-05-01 17:07:53'),(138,1,'edit','Sistema #18 actualitzat','127.0.0.1','2026-05-01 17:08:26'),(139,1,'logout','Cierre de sesión','127.0.0.1','2026-05-01 17:09:20'),(140,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 17:11:19'),(141,1,'logout','Cierre de sesión','127.0.0.1','2026-05-01 17:16:23'),(142,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 17:31:36'),(143,1,'logout','Cierre de sesión','127.0.0.1','2026-05-01 18:13:43'),(144,1,'login','Inici de sessió correcte','127.0.0.1','2026-05-01 18:13:45'),(145,1,'edit','Sistema #16 actualitzat','127.0.0.1','2026-05-01 18:35:20'),(146,1,'edit','Sistema #21 actualitzat','127.0.0.1','2026-05-01 18:36:05'),(147,1,'edit','Sistema #24 actualitzat','127.0.0.1','2026-05-01 18:39:51'),(148,1,'edit','Sistema #20 actualitzat','127.0.0.1','2026-05-01 18:39:53'),(149,1,'edit','Sistema #25 actualitzat','127.0.0.1','2026-05-01 18:39:56'),(150,1,'edit','Sistema #22 actualitzat','127.0.0.1','2026-05-01 18:40:00'),(151,1,'edit','Sistema #23 actualitzat','127.0.0.1','2026-05-01 18:40:02'),(152,1,'edit','Sistema #16 actualitzat','127.0.0.1','2026-05-01 18:43:03');
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pxe_systems`
--

DROP TABLE IF EXISTS `pxe_systems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pxe_systems` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `distro` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `boot_type` enum('squashfs','nfs') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'squashfs',
  `kernel_ver` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `boot_params` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `label` (`label`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `pxe_systems_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pxe_systems`
--

LOCK TABLES `pxe_systems` WRITE;
/*!40000 ALTER TABLE `pxe_systems` DISABLE KEYS */;
INSERT INTO `pxe_systems` VALUES (15,'fedora43','fedora examen bbdd','fedora','squashfs',NULL,'root=live:http://${server_ip}/lives/fedora43/squashfs.img rd.live.image rd.live.overlay.overlayfs quiet',1,'2026-04-30 18:59:25','2026-04-30 18:59:25'),(16,'fedora41','fedora 41 practiques anglès','fedora','nfs',NULL,'root=nfs:${server_ip}:${manager_path}/fedora41 ip=dhcp rd.neednet=1 locale=ca_ES vconsole.keymap=es quiet',1,'2026-04-30 19:06:58','2026-05-01 18:35:20'),(17,'ubuntu22','examen so','ubuntu','nfs',NULL,'root=/dev/nfs boot=casper netboot=nfs nfsroot=${server_ip}:${manager_path}/ubuntu22 ip=dhcp locale=ca_ES keyboard-configuration/layoutcode=es quiet splash',1,'2026-04-30 19:08:14','2026-04-30 19:08:14'),(18,'ubuntu24','examen test tutoria','ubuntu','squashfs',NULL,'boot=casper netboot=url url=http://${server_ip}/lives/ubuntu24/squashfs.img quiet splash',1,'2026-04-30 19:17:36','2026-04-30 19:17:36'),(19,'super','examen test','ubuntu','squashfs',NULL,'boot=casper netboot=url url=http://${server_ip}/lives/super/squashfs.img',1,'2026-05-01 17:06:55','2026-05-01 17:07:53'),(20,'fedora43-nfs','fedora 43 (NFS)','fedora','nfs',NULL,'root=nfs:${server_ip}:${manager_path}/fedora43-nfs/rootfs ip=dhcp rd.neednet=1 locale=ca_ES vconsole.keymap=es quiet',1,'2026-04-30 18:59:25','2026-05-01 18:39:53'),(21,'fedora42-nfs','fedora 42 (NFS)','fedora','nfs',NULL,'root=nfs:${server_ip}:${manager_path}/fedora42-nfs/rootfs ip=dhcp rd.neednet=1 locale=ca_ES vconsole.keymap=es quiet',1,'2026-04-30 19:06:58','2026-05-01 18:36:05'),(22,'ubuntu24-nfs','ubuntu 24 (NFS)','ubuntu','nfs',NULL,'root=/dev/nfs boot=casper netboot=nfs nfsroot=${server_ip}:${manager_path}/ubuntu24-nfs/rootfs ip=dhcp locale=ca_ES keyboard-configuration/layoutcode=es quiet splash',1,'2026-04-30 19:08:14','2026-05-01 18:40:00'),(23,'ubuntu24-squashfs','ubuntu 24','ubuntu','squashfs',NULL,'boot=casper netboot=url url=http://${server_ip}/lives/ubuntu24-squashfs/squashfs.img quiet splash',1,'2026-04-30 19:17:36','2026-05-01 18:40:02'),(24,'fedora42-squashfs','fedora 42','fedora','squashfs',NULL,'root=live:http://${server_ip}/lives/fedora42-squashfs/squashfs.img rd.live.image rd.live.overlay.overlayfs quiet',1,'2026-05-01 17:06:55','2026-05-01 18:39:51'),(25,'fedora43-squashfs','fedora 43','fedora','squashfs',NULL,'root=live:http://${server_ip}/lives/fedora43-squashfs/squashfs.img rd.live.image rd.live.overlay.overlayfs quiet',1,'2026-05-01 17:06:55','2026-05-01 18:39:56');
/*!40000 ALTER TABLE `pxe_systems` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fullname` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `last_login` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES 
(2,'11111111H','user1',NULL,0,'2026-04-12 16:23:04','2026-04-12 16:25:17'),
(3,'22222222J','user2',NULL,0,'2026-04-12 16:25:23','2026-04-12 16:36:20');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

-- ─── Primer admin (NIF en majúscules) ─────────────────────────────────────────
UPDATE users SET is_admin = 1 WHERE username = 'TU_NIF';


/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-05-01 18:45:44
