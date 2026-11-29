-- =====================================================================
-- BoardMap Security - SQL dump (handout 16.2). TEST DATA ONLY.
-- Generated 2026-11-29 18:00 PHT by scripts/build_demo_dump.php, which fills an empty
-- test database by driving the real application (registration, OTP, log-in,
-- Forgot / Change Password, failed log-ins) and then runs scripts/monitor.php.
-- Every table has at least 5 rows. People, emails (@example.com) and IPs
-- (RFC 5737 documentation ranges) are fictitious.
--
-- Passwords, security answers and OTPs are stored as hashes; contact numbers
-- are AES-256-GCM ciphertext made with the TEST key (config.test.php, not in Git).
-- Demo log-ins: the 5 users' current password is 'Changed#Pass2026' (their first
-- password 'Demo#Pass2026' is in password_history); demoadmin uses 'Demo#Pass2026'.
-- Import into an empty database:  mysql -u root -P 3307 <dbname> < boardmap_security_dump.sql
-- =====================================================================

-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: boardmap_security_test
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
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_number` char(9) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `family_name` varchar(50) NOT NULL,
  `name_extension` varchar(10) DEFAULT NULL,
  `birthdate` date NOT NULL,
  `age` tinyint(3) unsigned NOT NULL COMMENT 'Calculated by the server, never taken from the browser',
  `street` varchar(50) NOT NULL,
  `barangay` varchar(50) NOT NULL,
  `city` varchar(50) NOT NULL,
  `province` varchar(50) NOT NULL,
  `country` varchar(50) NOT NULL,
  `zip_code` char(4) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'password_hash() Argon2id - never plain text',
  `role` enum('user','admin') NOT NULL DEFAULT 'user' COMMENT 'admin is only set by scripts/create_admin.php',
  `contact_number_enc` varchar(255) NOT NULL COMMENT 'AES-256-GCM ciphertext (protection 13)',
  `account_type` varchar(30) NOT NULL,
  `id_expiry_date` date DEFAULT NULL COMMENT 'System field: Valid ID Expiration Date',
  `affiliation` varchar(100) DEFAULT NULL COMMENT 'System field: School / Workplace / Business',
  `monthly_budget` int(10) unsigned DEFAULT NULL,
  `target_move_in` date DEFAULT NULL,
  `privacy_consent_at` datetime NOT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `session_version` int(10) unsigned NOT NULL DEFAULT 1 COMMENT 'Incremented on password change to end other sessions',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_number`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('2023-0100','Admin',NULL,'Demo',NULL,'1996-11-29',30,'1 Main Street','Poblacion','Butuan','Agusan','Philippines','8600','demoadmin@example.com','demoadmin','$argon2id$v=19$m=65536,t=4,p=1$Q2h5azVBS05yWVh6allmSw$wP9qjaqlIQBLcANDIqUWD0LiA87O8KxL+nNmTvV1wPY','admin','Mmk5vvAs263ebgexPPRedFFpKXqKMmROLKm8gYRpQ8P52Q5LjMEx','Renter',NULL,NULL,NULL,NULL,'2026-11-29 18:00:03','2026-11-29 18:00:03',1,'2026-11-29 18:00:03');
INSERT INTO `users` VALUES ('2023-0101','Maria','Clara','Santos',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Butuan','Agusan','Philippines','8600','mariasantos@example.com','mariasantos','$argon2id$v=19$m=65536,t=4,p=1$OHlTOGdXM04wVzlSaHBWQw$VWkjeQqDHSOp+5GbMCcv3Nma68CZbUhLkIYTG0obrl8','user','2mObzR7gzkvTxmOjeSpG+E9u+1ZULIL7pny1xeHnwJNmCl+N9/gs','Renter','2029-11-29','CSU Cabadbaran',NULL,NULL,'2026-11-29 17:59:52','2026-11-29 17:59:54',2,'2026-11-29 17:59:52');
INSERT INTO `users` VALUES ('2023-0102','Jose',NULL,'Reyes',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Cabadbaran','Agusan','Philippines','8600','josereyes@example.com','josereyes','$argon2id$v=19$m=65536,t=4,p=1$NjBsWFdKenp5a3ZjMk42Vg$NmNwiUwcdDTMELsKc51+jWHRXyOYMfR+demLcfWEaQw','user','FQygWgV4mx+ZqNvpIEOID46baihDXLydhduaPcOxi21QqH/7RvHE','Boarding House Owner','2029-11-29','CSU Cabadbaran',NULL,NULL,'2026-11-29 17:59:54','2026-11-29 17:59:56',2,'2026-11-29 17:59:54');
INSERT INTO `users` VALUES ('2023-0103','Ana','Luz','Garcia',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Surigao','Agusan','Philippines','8600','anagarcia@example.com','anagarcia','$argon2id$v=19$m=65536,t=4,p=1$S3ZzckRBR1I2MVpDc2RKMA$4yazI0lFuvI58ffz9czld49PWfwHI8GCHuohgDzlCWo','user','0IRvzUl+AjyBDDXmWdGmvTcBfL2yBiW3v5W3Jc5FJ23kZBBiU/4I','Renter','2029-11-29','CSU Cabadbaran',NULL,NULL,'2026-11-29 17:59:57','2026-11-29 17:59:58',2,'2026-11-29 17:59:57');
INSERT INTO `users` VALUES ('2023-0104','Paolo',NULL,'Mendoza',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Bayugan','Agusan','Philippines','8600','paolomendoza@example.com','paolomendoza','$argon2id$v=19$m=65536,t=4,p=1$cnB2YXJON1BPT3lmaWNNNQ$d5yG4Ty/Oe1a+a2P+Pm0ZVJBhdU16hryZpEek7qaJzA','user','aHXyaW3UPSQTZCjrsP9COAxtmUsB4nc7gV8K8kETcRpeeKIZvC6f','Boarding House Owner','2029-11-29','CSU Cabadbaran',NULL,NULL,'2026-11-29 17:59:59','2026-11-29 18:00:01',2,'2026-11-29 17:59:59');
INSERT INTO `users` VALUES ('2023-0105','Liza','Mae','Torres',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Nasipit','Agusan','Philippines','8600','lizatorres@example.com','lizatorres','$argon2id$v=19$m=65536,t=4,p=1$ZnUxV1NxdW16VlVVMmlWZg$4qV9vmjC3HTdKl1ZkIMHik4atCkM9E07YB/2+rGj/dM','user','byrsCcQbssUeAYabpV/we5kClT/c4nqd1jN2TcjaMQ6N4GooJGZa','Renter','2029-11-29','CSU Cabadbaran',NULL,NULL,'2026-11-29 18:00:01','2026-11-29 18:00:02',2,'2026-11-29 18:00:01');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auth_answers`
--

DROP TABLE IF EXISTS `auth_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `auth_answers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(9) NOT NULL,
  `question_no` tinyint(3) unsigned NOT NULL COMMENT '1-8, see php/questions.php (handout section 5)',
  `answer_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_answer_user_question` (`user_id`,`question_no`),
  CONSTRAINT `fk_answer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_number`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auth_answers`
--

LOCK TABLES `auth_answers` WRITE;
/*!40000 ALTER TABLE `auth_answers` DISABLE KEYS */;
INSERT INTO `auth_answers` VALUES (1,'2023-0101',1,'$argon2id$v=19$m=65536,t=4,p=1$VWtwYmtKaUl3Snp4cXFoVQ$L0BciO2YXuPqkWB0YCoZpJA9ZC8FTLvXNef3Pcw9efU','2026-11-29 17:59:53');
INSERT INTO `auth_answers` VALUES (2,'2023-0101',3,'$argon2id$v=19$m=65536,t=4,p=1$bWJlODJGY2xNeUxsUC9aaQ$+GAmM/xh58VFx96ztgRUku92qO6HeiMsRmmi3EyQxx0','2026-11-29 17:59:53');
INSERT INTO `auth_answers` VALUES (3,'2023-0101',8,'$argon2id$v=19$m=65536,t=4,p=1$UlVwU2xMZ3M3ZGgxS0VpRw$/RBBdPa9pjJf0YOfAY+566cxtOJcOcuRevbwoJCE6as','2026-11-29 17:59:54');
INSERT INTO `auth_answers` VALUES (4,'2023-0102',2,'$argon2id$v=19$m=65536,t=4,p=1$bUhJYU9TRGNvLk5qc1p5YQ$rMuQn9+zJoupTKKoa7F/Y4M061tvImTwmKEA0S7T8cg','2026-11-29 17:59:55');
INSERT INTO `auth_answers` VALUES (5,'2023-0102',5,'$argon2id$v=19$m=65536,t=4,p=1$c0ZkU2NuN3BhVzJSaVlxSw$3L0ykTb374xxpyK4xV5zjO3/Fv8arK+L+9nAKD33vJ4','2026-11-29 17:59:55');
INSERT INTO `auth_answers` VALUES (6,'2023-0102',7,'$argon2id$v=19$m=65536,t=4,p=1$NUdQYnFjMVBWR0wuSzMxQw$Erzt1MPZ053DSit7KVYIsEia+QNN9//IF4IOd3j55o8','2026-11-29 17:59:56');
INSERT INTO `auth_answers` VALUES (7,'2023-0103',4,'$argon2id$v=19$m=65536,t=4,p=1$Lk5aODhmVmVMbXc5cTNvSA$Nhw8Q0B1p9ARMQmZlHvjxB4VGtK9B8I8mR0K2dD/bC0','2026-11-29 17:59:57');
INSERT INTO `auth_answers` VALUES (8,'2023-0103',6,'$argon2id$v=19$m=65536,t=4,p=1$QXhURjBFY1BxdWxKbm03Sg$M7O1Tr46aThEggpoouOAxfzctBv0fqscTOJXc5M4MXY','2026-11-29 17:59:58');
INSERT INTO `auth_answers` VALUES (9,'2023-0103',1,'$argon2id$v=19$m=65536,t=4,p=1$N05IV044aWw5dHVRV2NqaA$e/fX5TSVwqvmqlpIoRmFmjXaYogcoSOgpNDzdd+Hzq8','2026-11-29 17:59:58');
INSERT INTO `auth_answers` VALUES (10,'2023-0104',3,'$argon2id$v=19$m=65536,t=4,p=1$c2ZDRHA2akJFZjNnaTA4UQ$W1eOJfUXcpPR/VEuNZoECXL2G5kqojctBdWRvEDaKug','2026-11-29 18:00:00');
INSERT INTO `auth_answers` VALUES (11,'2023-0104',7,'$argon2id$v=19$m=65536,t=4,p=1$eG5ybEl3Q3AvMFM4dFhGVg$oXGLl8V+yDyRo/2mzMjzB0kFExIoAsClpcciAYwlJr8','2026-11-29 18:00:00');
INSERT INTO `auth_answers` VALUES (12,'2023-0104',8,'$argon2id$v=19$m=65536,t=4,p=1$NWFSb2tBYnI5RUpQRVVDNA$RBYHUqdY2jaMOP7MNmZZq/EB8nxx8ncjcgGwlkJ8CO4','2026-11-29 18:00:00');
INSERT INTO `auth_answers` VALUES (13,'2023-0105',5,'$argon2id$v=19$m=65536,t=4,p=1$aGFRMkwxd0RQbG9aZWhiRQ$bOg4VwyVXlyOJCf9N3mTH/z5h+6LY5/CefbLoj6fkaE','2026-11-29 18:00:01');
INSERT INTO `auth_answers` VALUES (14,'2023-0105',2,'$argon2id$v=19$m=65536,t=4,p=1$dWhxeHAxWk9Hb0VNdDgvQg$YeZOozdxCf4qeAdge1F2yuEO1GayggqSNebX+Qi480k','2026-11-29 18:00:02');
INSERT INTO `auth_answers` VALUES (15,'2023-0105',6,'$argon2id$v=19$m=65536,t=4,p=1$b3NKTGdLRFJkbXBMaDNaZQ$nUHHnxaOMWb1olSYsVSG9kFK96TorR8EuJPyV4hzzTo','2026-11-29 18:00:02');
/*!40000 ALTER TABLE `auth_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_codes`
--

DROP TABLE IF EXISTS `otp_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otp_codes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(9) NOT NULL,
  `purpose` enum('register','login','reset') NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL COMMENT 'Set when 3 wrong tries or a newer code replaces it',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_otp_user_purpose` (`user_id`,`purpose`,`created_at`),
  CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_number`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_codes`
--

LOCK TABLES `otp_codes` WRITE;
/*!40000 ALTER TABLE `otp_codes` DISABLE KEYS */;
INSERT INTO `otp_codes` VALUES (1,'2023-0101','register','$2y$10$5xQMkg46lrWaFy03aa4sU.TvHqvXtRb.PrXCEDgoKGthdc9Mf3KTG',0,'2026-11-29 18:04:54','2026-11-29 17:59:54',NULL,'2026-11-29 17:59:54');
INSERT INTO `otp_codes` VALUES (2,'2023-0102','register','$2y$10$TXCFRcherTv41DtYrtyr1.HvfLIP0pCt4sTT2sEltdCqQ4LjeIl1W',0,'2026-11-29 18:04:56','2026-11-29 17:59:56',NULL,'2026-11-29 17:59:56');
INSERT INTO `otp_codes` VALUES (3,'2023-0103','register','$2y$10$OP7re2pFgUGmeVvgIfuM/eq/.Smwk3z891RZSbPPeywIbudgiU3ZG',0,'2026-11-29 18:04:58','2026-11-29 17:59:58',NULL,'2026-11-29 17:59:58');
INSERT INTO `otp_codes` VALUES (4,'2023-0104','register','$2y$10$dDWqpkHOSqmO8VCunRzHH.X75OiVwfmwEl8TxfeLCKiFcUUeIE8ya',0,'2026-11-29 18:05:00','2026-11-29 18:00:01',NULL,'2026-11-29 18:00:00');
INSERT INTO `otp_codes` VALUES (5,'2023-0105','register','$2y$10$jdLqR7rTXo0Mv3U5nzAe6uoeHwonbRBbpuCdgiVyhuqSO2BMR335i',0,'2026-11-29 18:05:02','2026-11-29 18:00:02',NULL,'2026-11-29 18:00:02');
INSERT INTO `otp_codes` VALUES (6,'2023-0101','login','$2y$10$MG18WVhhSyKlOI9qN3XHx./gW1O3veXOs8tWYRwTPq97Q2D1mdjh2',0,'2026-11-29 18:05:04','2026-11-29 18:00:04',NULL,'2026-11-29 18:00:04');
INSERT INTO `otp_codes` VALUES (7,'2023-0102','login','$2y$10$DlBV7C733emujz0hNo9cveI9oIOpw1pqh8lDCUFQyquaYx433jUTu',0,'2026-11-29 18:05:04','2026-11-29 18:00:05',NULL,'2026-11-29 18:00:04');
INSERT INTO `otp_codes` VALUES (8,'2023-0103','login','$2y$10$yH/qO5zXZfXK/5JqyLXja.VtLaWix3slh1OMSkBOF2Da.2zUDmb0q',0,'2026-11-29 18:05:05','2026-11-29 18:00:05',NULL,'2026-11-29 18:00:05');
INSERT INTO `otp_codes` VALUES (9,'2023-0104','login','$2y$10$J5EqS9d0WFRIFlOxZLE7tuHall1lKUcucV5ur0hmPoucPJbYz3eq.',0,'2026-11-29 18:05:06','2026-11-29 18:00:06',NULL,'2026-11-29 18:00:06');
INSERT INTO `otp_codes` VALUES (10,'2023-0105','login','$2y$10$nXEcWUcYbaz1hO0xM2UNzenyOgHB4qfLkh4z0ipnqcMxgwO.dI5w6',0,'2026-11-29 18:05:07','2026-11-29 18:00:07',NULL,'2026-11-29 18:00:07');
INSERT INTO `otp_codes` VALUES (11,'2023-0100','login','$2y$10$y6yMWJlz/ZmJ/vZYRHXD/eeNFVPWJVYm7i75CUb.q5ngWuvYSZ4QG',0,'2026-11-29 18:05:07','2026-11-29 18:00:08',NULL,'2026-11-29 18:00:07');
INSERT INTO `otp_codes` VALUES (12,'2023-0101','reset','$2y$10$IWV1YwV6RjyQXfPyDW6DLedOQPaoqcXGCkS1mGysDftTbTfOnVG7u',0,'2026-11-29 18:05:11','2026-11-29 18:00:11',NULL,'2026-11-29 18:00:11');
INSERT INTO `otp_codes` VALUES (13,'2023-0102','reset','$2y$10$bR/wfxio7YN9SNk/xk3t9OCr3.V8M3Bj/LSJ5JXBZu0vQYPzcY2em',0,'2026-11-29 18:05:13','2026-11-29 18:00:13',NULL,'2026-11-29 18:00:13');
INSERT INTO `otp_codes` VALUES (14,'2023-0103','reset','$2y$10$3Wqu81avEa44ZkgC/6Z/.uTL71M/K64RWYkr0jLhH8rfy9iAeOKD.',0,'2026-11-29 18:05:15','2026-11-29 18:00:15',NULL,'2026-11-29 18:00:15');
INSERT INTO `otp_codes` VALUES (15,'2023-0104','reset','$2y$10$6JORG1vphzZ73D0JgfMIVuVyRXBRClgqupKFySKHyP1nbBAnMAdKO',0,'2026-11-29 18:05:16','2026-11-29 18:00:16',NULL,'2026-11-29 18:00:16');
INSERT INTO `otp_codes` VALUES (16,'2023-0105','reset','$2y$10$fwsIki6wYn187zoIJr6BqOZ.C8cQvq8BK/7vxc/vp.6ggFiceugsm',0,'2026-11-29 18:05:18','2026-11-29 18:00:18',NULL,'2026-11-29 18:00:18');
INSERT INTO `otp_codes` VALUES (17,'2023-0101','login','$2y$10$jDP/bULKXV6wJrukNgeaQ.NtEVmdg301cuMK4Rg8w82yDYS6R8h9S',3,'2026-11-29 18:05:19',NULL,'2026-11-29 18:00:20','2026-11-29 18:00:19');
INSERT INTO `otp_codes` VALUES (18,'2023-0102','login','$2y$10$VA0TrV1t2MQzNtArLj8rt.tJH3Qf/BONlbjhQZiCeM5O0MbEjSbBG',3,'2026-11-29 18:05:20',NULL,'2026-11-29 18:00:21','2026-11-29 18:00:20');
INSERT INTO `otp_codes` VALUES (19,'2023-0103','login','$2y$10$ZtojKRz2z5NzfAESaqNKP.dn4gB9Va4k6bKgpZ3jxQRgsJceuVTlq',3,'2026-11-29 18:05:21',NULL,'2026-11-29 18:00:22','2026-11-29 18:00:21');
INSERT INTO `otp_codes` VALUES (20,'2023-0104','login','$2y$10$fM.DzMuzMugHLuowFCa7CuAmB8LMeAEY8bsXydcAGWRQPQt/zsmPe',3,'2026-11-29 18:05:22',NULL,'2026-11-29 18:00:23','2026-11-29 18:00:22');
INSERT INTO `otp_codes` VALUES (21,'2023-0105','login','$2y$10$/Xot3isFHYz6yfKzHhay9.hYjBhMk298Oo2JpebDdNh6KlRWrTZQq',3,'2026-11-29 18:05:23',NULL,'2026-11-29 18:00:24','2026-11-29 18:00:23');
/*!40000 ALTER TABLE `otp_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_state`
--

DROP TABLE IF EXISTS `login_state`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_state` (
  `username_key` varchar(100) NOT NULL,
  `consecutive_failures` int(10) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `alerted_tier` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT 'Highest tier already emailed (once per tier)',
  `last_ip` varchar(45) DEFAULT NULL,
  `last_failure_at` datetime DEFAULT NULL,
  PRIMARY KEY (`username_key`),
  KEY `ix_login_state_ip` (`last_ip`,`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_state`
--

LOCK TABLES `login_state` WRITE;
/*!40000 ALTER TABLE `login_state` DISABLE KEYS */;
INSERT INTO `login_state` VALUES ('anagarcia',3,'2026-11-29 18:00:43',1,'198.51.100.42','2026-11-29 18:00:28');
INSERT INTO `login_state` VALUES ('guest1user1',1,NULL,0,'203.0.113.1','2026-11-29 18:00:32');
INSERT INTO `login_state` VALUES ('guest1user10',1,NULL,0,'203.0.113.1','2026-11-29 18:00:35');
INSERT INTO `login_state` VALUES ('guest1user2',1,NULL,0,'203.0.113.1','2026-11-29 18:00:32');
INSERT INTO `login_state` VALUES ('guest1user3',1,NULL,0,'203.0.113.1','2026-11-29 18:00:32');
INSERT INTO `login_state` VALUES ('guest1user4',1,NULL,0,'203.0.113.1','2026-11-29 18:00:33');
INSERT INTO `login_state` VALUES ('guest1user5',1,NULL,0,'203.0.113.1','2026-11-29 18:00:33');
INSERT INTO `login_state` VALUES ('guest1user6',1,NULL,0,'203.0.113.1','2026-11-29 18:00:34');
INSERT INTO `login_state` VALUES ('guest1user7',1,NULL,0,'203.0.113.1','2026-11-29 18:00:34');
INSERT INTO `login_state` VALUES ('guest1user8',1,NULL,0,'203.0.113.1','2026-11-29 18:00:34');
INSERT INTO `login_state` VALUES ('guest1user9',1,NULL,0,'203.0.113.1','2026-11-29 18:00:35');
INSERT INTO `login_state` VALUES ('guest2user1',1,NULL,0,'203.0.113.2','2026-11-29 18:00:36');
INSERT INTO `login_state` VALUES ('guest2user10',1,NULL,0,'203.0.113.2','2026-11-29 18:00:40');
INSERT INTO `login_state` VALUES ('guest2user2',1,NULL,0,'203.0.113.2','2026-11-29 18:00:36');
INSERT INTO `login_state` VALUES ('guest2user3',1,NULL,0,'203.0.113.2','2026-11-29 18:00:37');
INSERT INTO `login_state` VALUES ('guest2user4',1,NULL,0,'203.0.113.2','2026-11-29 18:00:37');
INSERT INTO `login_state` VALUES ('guest2user5',1,NULL,0,'203.0.113.2','2026-11-29 18:00:38');
INSERT INTO `login_state` VALUES ('guest2user6',1,NULL,0,'203.0.113.2','2026-11-29 18:00:38');
INSERT INTO `login_state` VALUES ('guest2user7',1,NULL,0,'203.0.113.2','2026-11-29 18:00:38');
INSERT INTO `login_state` VALUES ('guest2user8',1,NULL,0,'203.0.113.2','2026-11-29 18:00:39');
INSERT INTO `login_state` VALUES ('guest2user9',1,NULL,0,'203.0.113.2','2026-11-29 18:00:39');
INSERT INTO `login_state` VALUES ('guest3user1',1,NULL,0,'203.0.113.3','2026-11-29 18:00:40');
INSERT INTO `login_state` VALUES ('guest3user10',1,NULL,0,'203.0.113.3','2026-11-29 18:00:44');
INSERT INTO `login_state` VALUES ('guest3user2',1,NULL,0,'203.0.113.3','2026-11-29 18:00:40');
INSERT INTO `login_state` VALUES ('guest3user3',1,NULL,0,'203.0.113.3','2026-11-29 18:00:41');
INSERT INTO `login_state` VALUES ('guest3user4',1,NULL,0,'203.0.113.3','2026-11-29 18:00:41');
INSERT INTO `login_state` VALUES ('guest3user5',1,NULL,0,'203.0.113.3','2026-11-29 18:00:42');
INSERT INTO `login_state` VALUES ('guest3user6',1,NULL,0,'203.0.113.3','2026-11-29 18:00:42');
INSERT INTO `login_state` VALUES ('guest3user7',1,NULL,0,'203.0.113.3','2026-11-29 18:00:43');
INSERT INTO `login_state` VALUES ('guest3user8',1,NULL,0,'203.0.113.3','2026-11-29 18:00:43');
INSERT INTO `login_state` VALUES ('guest3user9',1,NULL,0,'203.0.113.3','2026-11-29 18:00:43');
INSERT INTO `login_state` VALUES ('guest4user1',1,NULL,0,'203.0.113.4','2026-11-29 18:00:44');
INSERT INTO `login_state` VALUES ('guest4user10',1,NULL,0,'203.0.113.4','2026-11-29 18:00:48');
INSERT INTO `login_state` VALUES ('guest4user2',1,NULL,0,'203.0.113.4','2026-11-29 18:00:45');
INSERT INTO `login_state` VALUES ('guest4user3',1,NULL,0,'203.0.113.4','2026-11-29 18:00:45');
INSERT INTO `login_state` VALUES ('guest4user4',1,NULL,0,'203.0.113.4','2026-11-29 18:00:45');
INSERT INTO `login_state` VALUES ('guest4user5',1,NULL,0,'203.0.113.4','2026-11-29 18:00:46');
INSERT INTO `login_state` VALUES ('guest4user6',1,NULL,0,'203.0.113.4','2026-11-29 18:00:46');
INSERT INTO `login_state` VALUES ('guest4user7',1,NULL,0,'203.0.113.4','2026-11-29 18:00:47');
INSERT INTO `login_state` VALUES ('guest4user8',1,NULL,0,'203.0.113.4','2026-11-29 18:00:47');
INSERT INTO `login_state` VALUES ('guest4user9',1,NULL,0,'203.0.113.4','2026-11-29 18:00:48');
INSERT INTO `login_state` VALUES ('guest5user1',1,NULL,0,'203.0.113.5','2026-11-29 18:00:48');
INSERT INTO `login_state` VALUES ('guest5user10',1,NULL,0,'203.0.113.5','2026-11-29 18:00:52');
INSERT INTO `login_state` VALUES ('guest5user2',1,NULL,0,'203.0.113.5','2026-11-29 18:00:49');
INSERT INTO `login_state` VALUES ('guest5user3',1,NULL,0,'203.0.113.5','2026-11-29 18:00:49');
INSERT INTO `login_state` VALUES ('guest5user4',1,NULL,0,'203.0.113.5','2026-11-29 18:00:50');
INSERT INTO `login_state` VALUES ('guest5user5',1,NULL,0,'203.0.113.5','2026-11-29 18:00:50');
INSERT INTO `login_state` VALUES ('guest5user6',1,NULL,0,'203.0.113.5','2026-11-29 18:00:51');
INSERT INTO `login_state` VALUES ('guest5user7',1,NULL,0,'203.0.113.5','2026-11-29 18:00:51');
INSERT INTO `login_state` VALUES ('guest5user8',1,NULL,0,'203.0.113.5','2026-11-29 18:00:52');
INSERT INTO `login_state` VALUES ('guest5user9',1,NULL,0,'203.0.113.5','2026-11-29 18:00:52');
INSERT INTO `login_state` VALUES ('jdelacruz',3,'2026-11-29 18:00:46',1,'198.51.100.62','2026-11-29 18:00:31');
INSERT INTO `login_state` VALUES ('josereyes',3,'2026-11-29 18:00:41',1,'198.51.100.41','2026-11-29 18:00:26');
INSERT INTO `login_state` VALUES ('lizatorres',3,'2026-11-29 18:00:45',1,'198.51.100.44','2026-11-29 18:00:30');
INSERT INTO `login_state` VALUES ('mariasantos',3,'2026-11-29 18:00:40',1,'198.51.100.40','2026-11-29 18:00:25');
INSERT INTO `login_state` VALUES ('paolomendoza',3,'2026-11-29 18:00:44',1,'198.51.100.43','2026-11-29 18:00:29');
/*!40000 ALTER TABLE `login_state` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip_blocks`
--

DROP TABLE IF EXISTS `ip_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ip_blocks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `failure_count` int(10) unsigned NOT NULL,
  `blocked_at` datetime NOT NULL DEFAULT current_timestamp(),
  `blocked_until` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_ip_blocks` (`ip_address`,`blocked_until`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_blocks`
--

LOCK TABLES `ip_blocks` WRITE;
/*!40000 ALTER TABLE `ip_blocks` DISABLE KEYS */;
INSERT INTO `ip_blocks` VALUES (1,'203.0.113.1',10,'2026-11-29 18:00:35','2026-11-29 18:10:35');
INSERT INTO `ip_blocks` VALUES (2,'203.0.113.2',10,'2026-11-29 18:00:40','2026-11-29 18:10:40');
INSERT INTO `ip_blocks` VALUES (3,'203.0.113.3',10,'2026-11-29 18:00:44','2026-11-29 18:10:44');
INSERT INTO `ip_blocks` VALUES (4,'203.0.113.4',10,'2026-11-29 18:00:48','2026-11-29 18:10:48');
INSERT INTO `ip_blocks` VALUES (5,'203.0.113.5',10,'2026-11-29 18:00:52','2026-11-29 18:10:52');
/*!40000 ALTER TABLE `ip_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_history`
--

DROP TABLE IF EXISTS `password_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(9) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_history_user` (`user_id`,`created_at`),
  CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_number`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_history`
--

LOCK TABLES `password_history` WRITE;
/*!40000 ALTER TABLE `password_history` DISABLE KEYS */;
INSERT INTO `password_history` VALUES (1,'2023-0101','$argon2id$v=19$m=65536,t=4,p=1$M3JZNGJicE9xQkNrdC5XYQ$FGGsXgPV1LGYfAzHCVW83AIZZ0gG2tymMD6e5Cl5n5o','2026-11-29 17:59:54');
INSERT INTO `password_history` VALUES (2,'2023-0102','$argon2id$v=19$m=65536,t=4,p=1$ZzlTSjFqcmVTT0cyelFjVw$v5n7WCeS7w+8j3yXhl5I0ACmQnl317E0vViRY7pH2To','2026-11-29 17:59:56');
INSERT INTO `password_history` VALUES (3,'2023-0103','$argon2id$v=19$m=65536,t=4,p=1$b09TT0xvZ3IvZ0Vqc3R1WA$M1tBr6RFLCCB4UhxjV3TBltJK1P1lCOeAhcx+auxXjQ','2026-11-29 17:59:58');
INSERT INTO `password_history` VALUES (4,'2023-0104','$argon2id$v=19$m=65536,t=4,p=1$aDVkT04wV3UyUXQ4VU5YeA$lVKvQgVPwzpzcwIhy6Gob7+SbppArUfkydcdIKRNhvA','2026-11-29 18:00:00');
INSERT INTO `password_history` VALUES (5,'2023-0105','$argon2id$v=19$m=65536,t=4,p=1$RlN6cmg3bGhyZGhIcDVZbg$hv/9MzbKqMtFNzBCxa55M0TmKceWu/wS5xMQGbOkflg','2026-11-29 18:00:02');
INSERT INTO `password_history` VALUES (6,'2023-0100','$argon2id$v=19$m=65536,t=4,p=1$Q2h5azVBS05yWVh6allmSw$wP9qjaqlIQBLcANDIqUWD0LiA87O8KxL+nNmTvV1wPY','2026-11-29 18:00:03');
INSERT INTO `password_history` VALUES (7,'2023-0101','$argon2id$v=19$m=65536,t=4,p=1$OHlTOGdXM04wVzlSaHBWQw$VWkjeQqDHSOp+5GbMCcv3Nma68CZbUhLkIYTG0obrl8','2026-11-29 18:00:12');
INSERT INTO `password_history` VALUES (8,'2023-0102','$argon2id$v=19$m=65536,t=4,p=1$NjBsWFdKenp5a3ZjMk42Vg$NmNwiUwcdDTMELsKc51+jWHRXyOYMfR+demLcfWEaQw','2026-11-29 18:00:14');
INSERT INTO `password_history` VALUES (9,'2023-0103','$argon2id$v=19$m=65536,t=4,p=1$S3ZzckRBR1I2MVpDc2RKMA$4yazI0lFuvI58ffz9czld49PWfwHI8GCHuohgDzlCWo','2026-11-29 18:00:16');
INSERT INTO `password_history` VALUES (10,'2023-0104','$argon2id$v=19$m=65536,t=4,p=1$cnB2YXJON1BPT3lmaWNNNQ$d5yG4Ty/Oe1a+a2P+Pm0ZVJBhdU16hryZpEek7qaJzA','2026-11-29 18:00:17');
INSERT INTO `password_history` VALUES (11,'2023-0105','$argon2id$v=19$m=65536,t=4,p=1$ZnUxV1NxdW16VlVVMmlWZg$4qV9vmjC3HTdKl1ZkIMHik4atCkM9E07YB/2+rGj/dM','2026-11-29 18:00:19');
/*!40000 ALTER TABLE `password_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` char(9) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reset_token` (`token_hash`),
  KEY `fk_reset_user` (`user_id`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_number`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
INSERT INTO `password_resets` VALUES (1,'2023-0101','888191e56cd272f95cb124fb24c71e5f66b09979189617b5e4ca3b8e53ee8eac','2026-11-29 18:00:11','2026-11-29 18:10:11','2026-11-29 18:00:12');
INSERT INTO `password_resets` VALUES (2,'2023-0102','091fb2cc633cf5f4118b33cb015babc2437cc49148321e05697404533ec6c5f0','2026-11-29 18:00:13','2026-11-29 18:10:13','2026-11-29 18:00:13');
INSERT INTO `password_resets` VALUES (3,'2023-0103','984d3d842b990cd5e36b76d0dee2091df7770d4528355f85163058467969af3e','2026-11-29 18:00:15','2026-11-29 18:10:15','2026-11-29 18:00:15');
INSERT INTO `password_resets` VALUES (4,'2023-0104','a4ab4ccb95066e7ee05d5352f2cc4c83ef64f98d5658c533ad6ccec61239d44f','2026-11-29 18:00:16','2026-11-29 18:10:16','2026-11-29 18:00:17');
INSERT INTO `password_resets` VALUES (5,'2023-0105','371ee5e8664025d08c98c7496b0035be184fc43f8de1e289fc3913365ae5b93e','2026-11-29 18:00:18','2026-11-29 18:10:18','2026-11-29 18:00:19');
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(40) NOT NULL,
  `username_typed` varchar(100) DEFAULT NULL COMMENT 'Exactly as typed - attacker controlled, always escape on output',
  `user_id` char(9) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `details` varchar(500) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_log_time` (`created_at`),
  KEY `ix_log_type_time` (`event_type`,`created_at`),
  KEY `ix_log_ip_time` (`ip_address`,`created_at`),
  KEY `ix_log_user_time` (`username_typed`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=175 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,'REGISTERED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 17:59:54');
INSERT INTO `activity_log` VALUES (2,'OTP_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 17:59:54');
INSERT INTO `activity_log` VALUES (3,'ACCOUNT_VERIFIED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 17:59:54');
INSERT INTO `activity_log` VALUES (4,'REGISTERED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 17:59:56');
INSERT INTO `activity_log` VALUES (5,'OTP_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 17:59:56');
INSERT INTO `activity_log` VALUES (6,'ACCOUNT_VERIFIED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 17:59:56');
INSERT INTO `activity_log` VALUES (7,'REGISTERED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 17:59:58');
INSERT INTO `activity_log` VALUES (8,'OTP_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 17:59:58');
INSERT INTO `activity_log` VALUES (9,'ACCOUNT_VERIFIED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 17:59:58');
INSERT INTO `activity_log` VALUES (10,'REGISTERED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 18:00:00');
INSERT INTO `activity_log` VALUES (11,'OTP_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 18:00:00');
INSERT INTO `activity_log` VALUES (12,'ACCOUNT_VERIFIED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 18:00:01');
INSERT INTO `activity_log` VALUES (13,'REGISTERED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 18:00:02');
INSERT INTO `activity_log` VALUES (14,'OTP_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 18:00:02');
INSERT INTO `activity_log` VALUES (15,'ACCOUNT_VERIFIED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 18:00:02');
INSERT INTO `activity_log` VALUES (16,'OTP_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 18:00:04');
INSERT INTO `activity_log` VALUES (17,'LOGIN_SUCCESS','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 18:00:04');
INSERT INTO `activity_log` VALUES (18,'OTP_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 18:00:04');
INSERT INTO `activity_log` VALUES (19,'LOGIN_SUCCESS','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 18:00:05');
INSERT INTO `activity_log` VALUES (20,'OTP_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 18:00:05');
INSERT INTO `activity_log` VALUES (21,'LOGIN_SUCCESS','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 18:00:05');
INSERT INTO `activity_log` VALUES (22,'OTP_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 18:00:06');
INSERT INTO `activity_log` VALUES (23,'LOGIN_SUCCESS','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 18:00:06');
INSERT INTO `activity_log` VALUES (24,'OTP_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 18:00:07');
INSERT INTO `activity_log` VALUES (25,'LOGIN_SUCCESS','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 18:00:07');
INSERT INTO `activity_log` VALUES (26,'OTP_SENT','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 18:00:07');
INSERT INTO `activity_log` VALUES (27,'LOGIN_SUCCESS','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 18:00:08');
INSERT INTO `activity_log` VALUES (28,'ADMIN_VIEWED_DASHBOARD','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Dashboard opened','2026-11-29 18:00:08');
INSERT INTO `activity_log` VALUES (29,'ADMIN_ACCESS_DENIED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Path: /admin/dashboard','2026-11-29 18:00:08');
INSERT INTO `activity_log` VALUES (30,'LISTING_SUBMITTED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Listing 1 submitted for review','2026-11-29 18:00:08');
INSERT INTO `activity_log` VALUES (31,'LISTING_APPROVED','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Listing 1 approved','2026-11-29 18:00:08');
INSERT INTO `activity_log` VALUES (32,'LISTING_SUBMITTED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Listing 2 submitted for review','2026-11-29 18:00:09');
INSERT INTO `activity_log` VALUES (33,'LISTING_APPROVED','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Listing 2 approved','2026-11-29 18:00:09');
INSERT INTO `activity_log` VALUES (34,'LISTING_SUBMITTED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Listing 3 submitted for review','2026-11-29 18:00:09');
INSERT INTO `activity_log` VALUES (35,'LISTING_SUBMITTED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Listing 4 submitted for review','2026-11-29 18:00:10');
INSERT INTO `activity_log` VALUES (36,'LISTING_APPROVED','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Listing 4 approved','2026-11-29 18:00:10');
INSERT INTO `activity_log` VALUES (37,'LISTING_SUBMITTED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Listing 5 submitted for review','2026-11-29 18:00:10');
INSERT INTO `activity_log` VALUES (38,'LISTING_REJECTED','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Listing 5 rejected: Please upload clear photos of the actual rooms and the comfort room, and add the exact purok.','2026-11-29 18:00:10');
INSERT INTO `activity_log` VALUES (39,'LISTING_SUBMITTED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Listing 6 submitted for review','2026-11-29 18:00:10');
INSERT INTO `activity_log` VALUES (40,'LISTING_APPROVED','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Listing 6 approved','2026-11-29 18:00:10');
INSERT INTO `activity_log` VALUES (41,'RESET_REQUESTED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 18:00:11');
INSERT INTO `activity_log` VALUES (42,'OTP_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 18:00:11');
INSERT INTO `activity_log` VALUES (43,'PASSWORD_CHANGED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 18:00:12');
INSERT INTO `activity_log` VALUES (44,'ALERT_EMAIL_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 18:00:12');
INSERT INTO `activity_log` VALUES (45,'RESET_REQUESTED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 18:00:12');
INSERT INTO `activity_log` VALUES (46,'OTP_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 18:00:13');
INSERT INTO `activity_log` VALUES (47,'PASSWORD_CHANGED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 18:00:14');
INSERT INTO `activity_log` VALUES (48,'ALERT_EMAIL_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 18:00:14');
INSERT INTO `activity_log` VALUES (49,'RESET_REQUESTED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 18:00:14');
INSERT INTO `activity_log` VALUES (50,'OTP_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 18:00:15');
INSERT INTO `activity_log` VALUES (51,'PASSWORD_CHANGED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 18:00:16');
INSERT INTO `activity_log` VALUES (52,'ALERT_EMAIL_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 18:00:16');
INSERT INTO `activity_log` VALUES (53,'RESET_REQUESTED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 18:00:16');
INSERT INTO `activity_log` VALUES (54,'OTP_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 18:00:16');
INSERT INTO `activity_log` VALUES (55,'PASSWORD_CHANGED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 18:00:17');
INSERT INTO `activity_log` VALUES (56,'ALERT_EMAIL_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 18:00:17');
INSERT INTO `activity_log` VALUES (57,'RESET_REQUESTED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 18:00:17');
INSERT INTO `activity_log` VALUES (58,'OTP_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 18:00:18');
INSERT INTO `activity_log` VALUES (59,'PASSWORD_CHANGED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 18:00:19');
INSERT INTO `activity_log` VALUES (60,'ALERT_EMAIL_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 18:00:19');
INSERT INTO `activity_log` VALUES (61,'OTP_SENT','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Purpose: login','2026-11-29 18:00:19');
INSERT INTO `activity_log` VALUES (62,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 18:00:19');
INSERT INTO `activity_log` VALUES (63,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 18:00:20');
INSERT INTO `activity_log` VALUES (64,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 18:00:20');
INSERT INTO `activity_log` VALUES (65,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','No active code (login)','2026-11-29 18:00:20');
INSERT INTO `activity_log` VALUES (66,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','No active code (login)','2026-11-29 18:00:20');
INSERT INTO `activity_log` VALUES (67,'OTP_SENT','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Purpose: login','2026-11-29 18:00:20');
INSERT INTO `activity_log` VALUES (68,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 18:00:21');
INSERT INTO `activity_log` VALUES (69,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 18:00:21');
INSERT INTO `activity_log` VALUES (70,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 18:00:21');
INSERT INTO `activity_log` VALUES (71,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','No active code (login)','2026-11-29 18:00:21');
INSERT INTO `activity_log` VALUES (72,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','No active code (login)','2026-11-29 18:00:21');
INSERT INTO `activity_log` VALUES (73,'OTP_SENT','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Purpose: login','2026-11-29 18:00:21');
INSERT INTO `activity_log` VALUES (74,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 18:00:21');
INSERT INTO `activity_log` VALUES (75,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 18:00:22');
INSERT INTO `activity_log` VALUES (76,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 18:00:22');
INSERT INTO `activity_log` VALUES (77,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','No active code (login)','2026-11-29 18:00:22');
INSERT INTO `activity_log` VALUES (78,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','No active code (login)','2026-11-29 18:00:22');
INSERT INTO `activity_log` VALUES (79,'OTP_SENT','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Purpose: login','2026-11-29 18:00:22');
INSERT INTO `activity_log` VALUES (80,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 18:00:22');
INSERT INTO `activity_log` VALUES (81,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 18:00:23');
INSERT INTO `activity_log` VALUES (82,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 18:00:23');
INSERT INTO `activity_log` VALUES (83,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','No active code (login)','2026-11-29 18:00:23');
INSERT INTO `activity_log` VALUES (84,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','No active code (login)','2026-11-29 18:00:23');
INSERT INTO `activity_log` VALUES (85,'OTP_SENT','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Purpose: login','2026-11-29 18:00:23');
INSERT INTO `activity_log` VALUES (86,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 18:00:24');
INSERT INTO `activity_log` VALUES (87,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 18:00:24');
INSERT INTO `activity_log` VALUES (88,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 18:00:24');
INSERT INTO `activity_log` VALUES (89,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','No active code (login)','2026-11-29 18:00:24');
INSERT INTO `activity_log` VALUES (90,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','No active code (login)','2026-11-29 18:00:24');
INSERT INTO `activity_log` VALUES (91,'LOGIN_FAILED','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:24');
INSERT INTO `activity_log` VALUES (92,'LOGIN_FAILED','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:25');
INSERT INTO `activity_log` VALUES (93,'LOGIN_FAILED','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:25');
INSERT INTO `activity_log` VALUES (94,'LOCKOUT_TIER_1','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 18:00:25');
INSERT INTO `activity_log` VALUES (95,'ALERT_EMAIL_SENT','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 18:00:25');
INSERT INTO `activity_log` VALUES (96,'LOGIN_FAILED','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:26');
INSERT INTO `activity_log` VALUES (97,'LOGIN_FAILED','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:26');
INSERT INTO `activity_log` VALUES (98,'LOGIN_FAILED','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:26');
INSERT INTO `activity_log` VALUES (99,'LOCKOUT_TIER_1','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 18:00:26');
INSERT INTO `activity_log` VALUES (100,'ALERT_EMAIL_SENT','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 18:00:26');
INSERT INTO `activity_log` VALUES (101,'LOGIN_FAILED','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:27');
INSERT INTO `activity_log` VALUES (102,'LOGIN_FAILED','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:27');
INSERT INTO `activity_log` VALUES (103,'LOGIN_FAILED','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:28');
INSERT INTO `activity_log` VALUES (104,'LOCKOUT_TIER_1','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 18:00:28');
INSERT INTO `activity_log` VALUES (105,'ALERT_EMAIL_SENT','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 18:00:28');
INSERT INTO `activity_log` VALUES (106,'LOGIN_FAILED','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:28');
INSERT INTO `activity_log` VALUES (107,'LOGIN_FAILED','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:28');
INSERT INTO `activity_log` VALUES (108,'LOGIN_FAILED','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:29');
INSERT INTO `activity_log` VALUES (109,'LOCKOUT_TIER_1','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 18:00:29');
INSERT INTO `activity_log` VALUES (110,'ALERT_EMAIL_SENT','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 18:00:29');
INSERT INTO `activity_log` VALUES (111,'LOGIN_FAILED','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:29');
INSERT INTO `activity_log` VALUES (112,'LOGIN_FAILED','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:30');
INSERT INTO `activity_log` VALUES (113,'LOGIN_FAILED','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:30');
INSERT INTO `activity_log` VALUES (114,'LOCKOUT_TIER_1','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 18:00:30');
INSERT INTO `activity_log` VALUES (115,'ALERT_EMAIL_SENT','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 18:00:30');
INSERT INTO `activity_log` VALUES (116,'LOGIN_FAILED','jdelacruz',NULL,'198.51.100.60','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:31');
INSERT INTO `activity_log` VALUES (117,'LOGIN_FAILED','jdelacruz',NULL,'198.51.100.61','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:31');
INSERT INTO `activity_log` VALUES (118,'LOGIN_FAILED','jdelacruz',NULL,'198.51.100.62','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:31');
INSERT INTO `activity_log` VALUES (119,'LOCKOUT_TIER_1','jdelacruz',NULL,'198.51.100.62','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 18:00:31');
INSERT INTO `activity_log` VALUES (120,'LOGIN_FAILED','guest1user1',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:32');
INSERT INTO `activity_log` VALUES (121,'LOGIN_FAILED','guest1user2',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:32');
INSERT INTO `activity_log` VALUES (122,'LOGIN_FAILED','guest1user3',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:32');
INSERT INTO `activity_log` VALUES (123,'LOGIN_FAILED','guest1user4',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:33');
INSERT INTO `activity_log` VALUES (124,'LOGIN_FAILED','guest1user5',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:33');
INSERT INTO `activity_log` VALUES (125,'LOGIN_FAILED','guest1user6',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:34');
INSERT INTO `activity_log` VALUES (126,'LOGIN_FAILED','guest1user7',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:34');
INSERT INTO `activity_log` VALUES (127,'LOGIN_FAILED','guest1user8',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:34');
INSERT INTO `activity_log` VALUES (128,'LOGIN_FAILED','guest1user9',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:35');
INSERT INTO `activity_log` VALUES (129,'LOGIN_FAILED','guest1user10',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:35');
INSERT INTO `activity_log` VALUES (130,'IP_BLOCKED','guest1user10',NULL,'203.0.113.1','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 18:00:35');
INSERT INTO `activity_log` VALUES (131,'LOGIN_FAILED','guest2user1',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:36');
INSERT INTO `activity_log` VALUES (132,'LOGIN_FAILED','guest2user2',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:36');
INSERT INTO `activity_log` VALUES (133,'LOGIN_FAILED','guest2user3',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:37');
INSERT INTO `activity_log` VALUES (134,'LOGIN_FAILED','guest2user4',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:37');
INSERT INTO `activity_log` VALUES (135,'LOGIN_FAILED','guest2user5',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:38');
INSERT INTO `activity_log` VALUES (136,'LOGIN_FAILED','guest2user6',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:38');
INSERT INTO `activity_log` VALUES (137,'LOGIN_FAILED','guest2user7',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:38');
INSERT INTO `activity_log` VALUES (138,'LOGIN_FAILED','guest2user8',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:39');
INSERT INTO `activity_log` VALUES (139,'LOGIN_FAILED','guest2user9',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:39');
INSERT INTO `activity_log` VALUES (140,'LOGIN_FAILED','guest2user10',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:40');
INSERT INTO `activity_log` VALUES (141,'IP_BLOCKED','guest2user10',NULL,'203.0.113.2','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 18:00:40');
INSERT INTO `activity_log` VALUES (142,'LOGIN_FAILED','guest3user1',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:40');
INSERT INTO `activity_log` VALUES (143,'LOGIN_FAILED','guest3user2',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:40');
INSERT INTO `activity_log` VALUES (144,'LOGIN_FAILED','guest3user3',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:41');
INSERT INTO `activity_log` VALUES (145,'LOGIN_FAILED','guest3user4',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:41');
INSERT INTO `activity_log` VALUES (146,'LOGIN_FAILED','guest3user5',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:42');
INSERT INTO `activity_log` VALUES (147,'LOGIN_FAILED','guest3user6',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:42');
INSERT INTO `activity_log` VALUES (148,'LOGIN_FAILED','guest3user7',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:43');
INSERT INTO `activity_log` VALUES (149,'LOGIN_FAILED','guest3user8',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:43');
INSERT INTO `activity_log` VALUES (150,'LOGIN_FAILED','guest3user9',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:43');
INSERT INTO `activity_log` VALUES (151,'LOGIN_FAILED','guest3user10',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:44');
INSERT INTO `activity_log` VALUES (152,'IP_BLOCKED','guest3user10',NULL,'203.0.113.3','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 18:00:44');
INSERT INTO `activity_log` VALUES (153,'LOGIN_FAILED','guest4user1',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:44');
INSERT INTO `activity_log` VALUES (154,'LOGIN_FAILED','guest4user2',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:45');
INSERT INTO `activity_log` VALUES (155,'LOGIN_FAILED','guest4user3',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:45');
INSERT INTO `activity_log` VALUES (156,'LOGIN_FAILED','guest4user4',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:45');
INSERT INTO `activity_log` VALUES (157,'LOGIN_FAILED','guest4user5',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:46');
INSERT INTO `activity_log` VALUES (158,'LOGIN_FAILED','guest4user6',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:46');
INSERT INTO `activity_log` VALUES (159,'LOGIN_FAILED','guest4user7',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:47');
INSERT INTO `activity_log` VALUES (160,'LOGIN_FAILED','guest4user8',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:47');
INSERT INTO `activity_log` VALUES (161,'LOGIN_FAILED','guest4user9',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:48');
INSERT INTO `activity_log` VALUES (162,'LOGIN_FAILED','guest4user10',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:48');
INSERT INTO `activity_log` VALUES (163,'IP_BLOCKED','guest4user10',NULL,'203.0.113.4','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 18:00:48');
INSERT INTO `activity_log` VALUES (164,'LOGIN_FAILED','guest5user1',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:48');
INSERT INTO `activity_log` VALUES (165,'LOGIN_FAILED','guest5user2',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:49');
INSERT INTO `activity_log` VALUES (166,'LOGIN_FAILED','guest5user3',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:49');
INSERT INTO `activity_log` VALUES (167,'LOGIN_FAILED','guest5user4',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:50');
INSERT INTO `activity_log` VALUES (168,'LOGIN_FAILED','guest5user5',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:50');
INSERT INTO `activity_log` VALUES (169,'LOGIN_FAILED','guest5user6',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:51');
INSERT INTO `activity_log` VALUES (170,'LOGIN_FAILED','guest5user7',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:51');
INSERT INTO `activity_log` VALUES (171,'LOGIN_FAILED','guest5user8',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:52');
INSERT INTO `activity_log` VALUES (172,'LOGIN_FAILED','guest5user9',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:52');
INSERT INTO `activity_log` VALUES (173,'LOGIN_FAILED','guest5user10',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 18:00:52');
INSERT INTO `activity_log` VALUES (174,'IP_BLOCKED','guest5user10',NULL,'203.0.113.5','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 18:00:52');
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_flags`
--

DROP TABLE IF EXISTS `security_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_flags` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pattern` varchar(40) NOT NULL,
  `severity` enum('HIGH','MED','LOW') NOT NULL,
  `target` varchar(100) NOT NULL,
  `details` varchar(255) NOT NULL,
  `flag_day` date NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flag_daily` (`pattern`,`target`,`flag_day`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_flags`
--

LOCK TABLES `security_flags` WRITE;
/*!40000 ALTER TABLE `security_flags` DISABLE KEYS */;
INSERT INTO `security_flags` VALUES (1,'IP over threshold','HIGH','203.0.113.1','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (2,'IP over threshold','HIGH','203.0.113.2','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (3,'IP over threshold','HIGH','203.0.113.3','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (4,'IP over threshold','HIGH','203.0.113.4','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (5,'IP over threshold','HIGH','203.0.113.5','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (6,'Account targeted','MED','jdelacruz','failures from 3 IPs (3 failures)','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (7,'OTP guessing','MED','mariasantos','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (8,'OTP guessing','MED','josereyes','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (9,'OTP guessing','MED','anagarcia','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (10,'OTP guessing','MED','paolomendoza','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 18:00:53');
INSERT INTO `security_flags` VALUES (11,'OTP guessing','MED','lizatorres','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 18:00:53');
/*!40000 ALTER TABLE `security_flags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `boarding_houses`
--

DROP TABLE IF EXISTS `boarding_houses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `boarding_houses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` char(9) NOT NULL COMMENT 'Always taken from the session, never from a form',
  `name` varchar(80) NOT NULL,
  `address` varchar(200) NOT NULL,
  `monthly_price` int(10) unsigned NOT NULL COMMENT 'Philippine pesos per month',
  `description` varchar(500) NOT NULL,
  `total_rooms` smallint(5) unsigned NOT NULL,
  `available_rooms` smallint(5) unsigned NOT NULL,
  `amenities` varchar(300) NOT NULL COMMENT 'Comma-separated keys from LISTING_AMENITIES',
  `house_rules` varchar(1000) NOT NULL,
  `contact_phone` char(11) NOT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `status` enum('pending','approved','rejected','unavailable') NOT NULL DEFAULT 'pending',
  `rejection_reason` varchar(500) DEFAULT NULL,
  `reviewed_by` char(9) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `approved_by` char(9) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `submitted_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_bh_owner` (`owner_id`,`status`),
  KEY `ix_bh_status_price` (`status`,`monthly_price`),
  KEY `ix_bh_status_submitted` (`status`,`submitted_at`),
  KEY `fk_bh_reviewer` (`reviewed_by`),
  KEY `fk_bh_approver` (`approved_by`),
  CONSTRAINT `fk_bh_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id_number`),
  CONSTRAINT `fk_bh_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id_number`),
  CONSTRAINT `fk_bh_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id_number`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `boarding_houses`
--

LOCK TABLES `boarding_houses` WRITE;
/*!40000 ALTER TABLE `boarding_houses` DISABLE KEYS */;
INSERT INTO `boarding_houses` VALUES (1,'2023-0102','Villa Rosa Boarding House','P-3 Rizal Street, Barangay 5 (Poblacion), Cabadbaran City',3500,'Villa Rosa Boarding House is a clean, secure boarding house in Cabadbaran City, close to schools, the market and public transport.',10,4,'wifi,water,own_cr,cctv','Curfew at 10 PM.\nNo smoking inside the house.\nVisitors are welcome until 8 PM in the receiving area.\nKeep the common areas clean.','09175550001','villarosaboardinghouse@example.com','approved',NULL,'2023-0100','2026-11-29 18:00:08','2023-0100','2026-11-29 18:00:08','2026-11-29 18:00:08','2026-11-29 18:00:08','2026-11-29 18:00:08');
INSERT INTO `boarding_houses` VALUES (2,'2023-0102','Casa Mia Dormitory','Purok 2, Barangay Comagascas, Cabadbaran City',2500,'Casa Mia Dormitory is a clean, secure boarding house in Cabadbaran City, close to schools, the market and public transport.',16,6,'wifi,shared_cr,kitchen,laundry','Curfew at 10 PM.\nNo smoking inside the house.\nVisitors are welcome until 8 PM in the receiving area.\nKeep the common areas clean.','09175550002','casamiadormitory@example.com','approved',NULL,'2023-0100','2026-11-29 18:00:09','2023-0100','2026-11-29 18:00:09','2026-11-29 18:00:09','2026-11-29 18:00:09','2026-11-29 18:00:09');
INSERT INTO `boarding_houses` VALUES (3,'2023-0102','Greenview Ladies Dorm','Purok 5, Barangay Mabini, Cabadbaran City',2800,'Greenview Ladies Dorm is a clean, secure boarding house in Cabadbaran City, close to schools, the market and public transport.',8,8,'wifi,water,study,cctv','Curfew at 10 PM.\nNo smoking inside the house.\nVisitors are welcome until 8 PM in the receiving area.\nKeep the common areas clean.','09175550003','greenviewladiesdorm@example.com','pending',NULL,NULL,NULL,NULL,NULL,'2026-11-29 18:00:09','2026-11-29 18:00:09','2026-11-29 18:00:09');
INSERT INTO `boarding_houses` VALUES (4,'2023-0104','Sunrise Student Residences','A. Mabini Street, Barangay 11 (Poblacion), Cabadbaran City',4200,'Sunrise Student Residences is a clean, secure boarding house in Cabadbaran City, close to schools, the market and public transport.',12,3,'wifi,own_cr,aircon,furnished,parking','Curfew at 10 PM.\nNo smoking inside the house.\nVisitors are welcome until 8 PM in the receiving area.\nKeep the common areas clean.','09175550004','sunrisestudentresidences@example.com','approved',NULL,'2023-0100','2026-11-29 18:00:10','2023-0100','2026-11-29 18:00:10','2026-11-29 18:00:10','2026-11-29 18:00:10','2026-11-29 18:00:10');
INSERT INTO `boarding_houses` VALUES (5,'2023-0104','Riverside Bedspace','Purok 1, Barangay La Union, Cabadbaran City',1500,'Riverside Bedspace is a clean, secure boarding house in Cabadbaran City, close to schools, the market and public transport.',6,2,'water,shared_cr','Curfew at 10 PM.\nNo smoking inside the house.\nVisitors are welcome until 8 PM in the receiving area.\nKeep the common areas clean.','09175550005','riversidebedspace@example.com','rejected','Please upload clear photos of the actual rooms and the comfort room, and add the exact purok.','2023-0100','2026-11-29 18:00:10',NULL,NULL,'2026-11-29 18:00:10','2026-11-29 18:00:10','2026-11-29 18:00:10');
INSERT INTO `boarding_houses` VALUES (6,'2023-0104','Del Pilar Family Rooms','M. H. del Pilar Street, Barangay 7 (Poblacion), Cabadbaran City',5000,'Del Pilar Family Rooms is a clean, secure boarding house in Cabadbaran City, close to schools, the market and public transport.',5,0,'wifi,water,electricity,kitchen,parking','Curfew at 10 PM.\nNo smoking inside the house.\nVisitors are welcome until 8 PM in the receiving area.\nKeep the common areas clean.','09175550006','delpilarfamilyrooms@example.com','approved',NULL,'2023-0100','2026-11-29 18:00:10','2023-0100','2026-11-29 18:00:10','2026-11-29 18:00:10','2026-11-29 18:00:10','2026-11-29 18:00:10');
/*!40000 ALTER TABLE `boarding_houses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `boarding_house_photos`
--

DROP TABLE IF EXISTS `boarding_house_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `boarding_house_photos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `house_id` int(10) unsigned NOT NULL,
  `file_name` char(36) NOT NULL COMMENT '32 random hex characters + .jpg',
  `width` smallint(5) unsigned NOT NULL,
  `height` smallint(5) unsigned NOT NULL,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_photo_file` (`file_name`),
  KEY `ix_photo_house` (`house_id`,`sort_order`),
  CONSTRAINT `fk_photo_house` FOREIGN KEY (`house_id`) REFERENCES `boarding_houses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `boarding_house_photos`
--

LOCK TABLES `boarding_house_photos` WRITE;
/*!40000 ALTER TABLE `boarding_house_photos` DISABLE KEYS */;
INSERT INTO `boarding_house_photos` VALUES (1,1,'2f45aeee2ca77b764621db4b237ad410.jpg',1600,1067,0,'2026-11-29 18:00:08');
INSERT INTO `boarding_house_photos` VALUES (2,1,'d3b3444d7a2be872558e611a9868d53c.jpg',1600,900,1,'2026-11-29 18:00:08');
INSERT INTO `boarding_house_photos` VALUES (3,2,'feb0ff61b4fd636af6b3f0737db20037.jpg',1600,900,0,'2026-11-29 18:00:09');
INSERT INTO `boarding_house_photos` VALUES (4,3,'5291f4dc4866f3de518671ffda6c4e7a.jpg',1600,900,0,'2026-11-29 18:00:09');
INSERT INTO `boarding_house_photos` VALUES (5,4,'d90de5d4f5cd8e58f5b64b58fba42ff2.jpg',455,395,0,'2026-11-29 18:00:10');
INSERT INTO `boarding_house_photos` VALUES (6,4,'d67ea92a9bb541b7653fadd8f7bdde07.jpg',1600,1067,1,'2026-11-29 18:00:10');
INSERT INTO `boarding_house_photos` VALUES (7,5,'96f7ce4dbb27b05b78bbe10391433941.jpg',1600,900,0,'2026-11-29 18:00:10');
INSERT INTO `boarding_house_photos` VALUES (8,6,'2f1768b922d040d50a6a25e289826836.jpg',1600,1067,0,'2026-11-29 18:00:10');
/*!40000 ALTER TABLE `boarding_house_photos` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
