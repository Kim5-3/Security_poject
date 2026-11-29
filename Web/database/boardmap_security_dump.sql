-- =====================================================================
-- BoardMap Security - SQL dump (handout 16.2). TEST DATA ONLY.
-- Generated 2026-11-29 09:19 PHT by scripts/build_demo_dump.php, which fills an empty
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
INSERT INTO `users` VALUES ('2023-0100','Admin',NULL,'Demo',NULL,'1996-11-29',30,'1 Main Street','Poblacion','Butuan','Agusan','Philippines','8600','demoadmin@example.com','demoadmin','$argon2id$v=19$m=65536,t=4,p=1$Z2RaUHJUMGtpbC51TzJ5Rw$C0NLF3YisgOt5lCa4BCzDRp6AlEt0gkXdh9pS7/KvLo','admin','nk3GW+irjMs9IDc1TDRBu2tPbAPJ5ALjv5ro86ZV5VdFzyOj1AP+','Renter',NULL,NULL,'2026-11-29 09:19:12','2026-11-29 09:19:12',1,'2026-11-29 09:19:12');
INSERT INTO `users` VALUES ('2023-0101','Maria','Clara','Santos',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Butuan','Agusan','Philippines','8600','mariasantos@example.com','mariasantos','$argon2id$v=19$m=65536,t=4,p=1$ZHNYSGZYRTZ6RkpuS29MaA$PVzysZd2gYhI4ZuLwsPOtxYyR6UpA355E0ZvMVOEsbM','user','3aaW1zlYhiYjbnsaLqwBE82TpBNEnavfuSkbZ3DD67I/MCuwoVbc','Renter',NULL,NULL,'2026-11-29 09:19:04','2026-11-29 09:19:05',2,'2026-11-29 09:19:04');
INSERT INTO `users` VALUES ('2023-0102','Jose',NULL,'Reyes',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Cabadbaran','Agusan','Philippines','8600','josereyes@example.com','josereyes','$argon2id$v=19$m=65536,t=4,p=1$SWtVd0l5QmZHQi5VWWZRdw$4icXa+uhvhM//7VSE4811R9VMjVhx06ATjN43WLcrvw','user','fk6fQMrfEqoP1in89U16lPCwdlv7amL3B/GqBq4zkz4LqR/Au6TT','Boarding House Owner',NULL,NULL,'2026-11-29 09:19:05','2026-11-29 09:19:06',2,'2026-11-29 09:19:05');
INSERT INTO `users` VALUES ('2023-0103','Ana','Luz','Garcia',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Surigao','Agusan','Philippines','8600','anagarcia@example.com','anagarcia','$argon2id$v=19$m=65536,t=4,p=1$YkpIODhYOG82cmtPOVNIcw$kDlKi8PSrWm4wPmOS0njXgtGpnqreGvHoVTvX8NAAus','user','KHwOpHP6i82+k2tCjhMWmhuMg9hoq9WDYUUYbv0O0JkJaSFQaES3','Renter',NULL,NULL,'2026-11-29 09:19:07','2026-11-29 09:19:08',2,'2026-11-29 09:19:07');
INSERT INTO `users` VALUES ('2023-0104','Paolo',NULL,'Mendoza',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Bayugan','Agusan','Philippines','8600','paolomendoza@example.com','paolomendoza','$argon2id$v=19$m=65536,t=4,p=1$dmRPd0V2dGRkZ0E0RHdoMA$2IGkIhAqvblJScb4n2VryDMGMEn0jY6fP7mOZcdnl0g','user','CcUQRvijzuc0ImDw7oltJvnwZGlAxAGstLZqpm1ER3zpj8OWgcw1','Boarding House Owner',NULL,NULL,'2026-11-29 09:19:08','2026-11-29 09:19:10',2,'2026-11-29 09:19:08');
INSERT INTO `users` VALUES ('2023-0105','Liza','Mae','Torres',NULL,'2001-11-29',25,'12 Rizal Street','Doongan','Nasipit','Agusan','Philippines','8600','lizatorres@example.com','lizatorres','$argon2id$v=19$m=65536,t=4,p=1$bEZ2S1oycjg1N1czbzdZNg$MRK6dGppXDsy9E9GGPfDrsN8UeW6I30ZtWT3zGRLs4Y','user','fjFe3vYHSd8ihOX25stL5x6N7d3sI6IU2IPoF3AGAQ3yMtZonjSj','Renter',NULL,NULL,'2026-11-29 09:19:10','2026-11-29 09:19:11',2,'2026-11-29 09:19:10');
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
INSERT INTO `auth_answers` VALUES (1,'2023-0101',1,'$argon2id$v=19$m=65536,t=4,p=1$Z1hlZDNkQllJQmhpYm0zWA$EI5EvjXHuJS9NS5m+IS/ErLDiPfcLnNp/rqkNVRm3eI','2026-11-29 09:19:04');
INSERT INTO `auth_answers` VALUES (2,'2023-0101',3,'$argon2id$v=19$m=65536,t=4,p=1$bVRIMzhkNXBoNksyMDF1Nw$ugPocoCs2OB1vPaqsorv/WfcbXbhqKvtIoaEa4rU2G8','2026-11-29 09:19:04');
INSERT INTO `auth_answers` VALUES (3,'2023-0101',8,'$argon2id$v=19$m=65536,t=4,p=1$Ly43U1R0eENCTFNzeHB0Qg$YjO8NVNYvgEV5bfLOkG3fcQQeN+oWyVFUrtMlKZmcVg','2026-11-29 09:19:05');
INSERT INTO `auth_answers` VALUES (4,'2023-0102',2,'$argon2id$v=19$m=65536,t=4,p=1$c2IuMlFoZTRtUUNHRmtTVw$wTs56m9/FPEHw52pQqGocd/rLzk+Bqa9/vWNluymiEI','2026-11-29 09:19:05');
INSERT INTO `auth_answers` VALUES (5,'2023-0102',5,'$argon2id$v=19$m=65536,t=4,p=1$QndoWkpvbU00SXFiTmhJVQ$kAjO9SgC03ZQjTxi58DXji1PMfK/rQ8MMSfuqMjc6GA','2026-11-29 09:19:06');
INSERT INTO `auth_answers` VALUES (6,'2023-0102',7,'$argon2id$v=19$m=65536,t=4,p=1$ZFJzT1R3UUFwSUJuUmIvRw$p60tpxNGSLkB2WucjiRGFarI72aUt2YeEcuds5dHFhU','2026-11-29 09:19:06');
INSERT INTO `auth_answers` VALUES (7,'2023-0103',4,'$argon2id$v=19$m=65536,t=4,p=1$U1NPemN5SFpXZVdwdlF4cw$7HbajJ1nfwGX8mf0mPdDHqBV9yU7fTYwDDvjOamLEV4','2026-11-29 09:19:07');
INSERT INTO `auth_answers` VALUES (8,'2023-0103',6,'$argon2id$v=19$m=65536,t=4,p=1$Ylh6TG9rbzUyUjVMc1RKaw$YPeTvn5BeyRSMIEo+ATG2ENfhzNp2s4Mmi9TijrxtVw','2026-11-29 09:19:07');
INSERT INTO `auth_answers` VALUES (9,'2023-0103',1,'$argon2id$v=19$m=65536,t=4,p=1$dlA5RVlhVnBlWjJwU1BEag$mNfgPYO7aiaCKfG4sIb/mk3Zsfo74kPCvaRfPqbFqhs','2026-11-29 09:19:08');
INSERT INTO `auth_answers` VALUES (10,'2023-0104',3,'$argon2id$v=19$m=65536,t=4,p=1$U3pyNmVaamxySFFHeFcyOQ$OPSEt0X18cIETwulzzIPj+jCqeBC3Pxk2jzMaxsX1X0','2026-11-29 09:19:09');
INSERT INTO `auth_answers` VALUES (11,'2023-0104',7,'$argon2id$v=19$m=65536,t=4,p=1$eVhNQUJaV1lpN3FhQmxLTA$+wwlLhrU4jrasg9I9N1BnTxCfFp3pVy3gb4nkvCvlLA','2026-11-29 09:19:09');
INSERT INTO `auth_answers` VALUES (12,'2023-0104',8,'$argon2id$v=19$m=65536,t=4,p=1$ZE9XaGZGcGMzeXg5bnYwMA$jGNrCs/NUOWvxDMbTeKVUhZbpPr6IPC8Nk+c3v3o/xU','2026-11-29 09:19:10');
INSERT INTO `auth_answers` VALUES (13,'2023-0105',5,'$argon2id$v=19$m=65536,t=4,p=1$NGo5RjJlelVLSkIwdzJPMg$fWewwIZRb1t0sOm0ODsw886jx8B9frNyAuFkLvKfQoU','2026-11-29 09:19:10');
INSERT INTO `auth_answers` VALUES (14,'2023-0105',2,'$argon2id$v=19$m=65536,t=4,p=1$YUJaRHV5QVRsMy9RM2pQcg$g+dt4CIC6R/SdZKX7Ozy7NZo4Y0Wezd7S/US0F2+f7A','2026-11-29 09:19:11');
INSERT INTO `auth_answers` VALUES (15,'2023-0105',6,'$argon2id$v=19$m=65536,t=4,p=1$MEZQSkp4bkFVeEF2eEQzTQ$rXRaVfGdH96m41RghBxkugwFtI1n5ZvFDU5JLH2oNWk','2026-11-29 09:19:11');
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
INSERT INTO `otp_codes` VALUES (1,'2023-0101','register','$2y$10$ZJj0lwj/id.2yUYO7N.bI.5SoK7aqhku./aktd2mvrF/dWZzRbm36',0,'2026-11-29 09:24:05','2026-11-29 09:19:05',NULL,'2026-11-29 09:19:05');
INSERT INTO `otp_codes` VALUES (2,'2023-0102','register','$2y$10$Vqtk0x3t9DBg5QSxndUhMuygGWSd/Bc86oipwXrHSN5v.RcdCFHHS',0,'2026-11-29 09:24:06','2026-11-29 09:19:06',NULL,'2026-11-29 09:19:06');
INSERT INTO `otp_codes` VALUES (3,'2023-0103','register','$2y$10$eoo6dYmc25d2cvPDtpzC2OvWA6HaUYmyK10k1JqzOnX2omz8ucbcW',0,'2026-11-29 09:24:08','2026-11-29 09:19:08',NULL,'2026-11-29 09:19:08');
INSERT INTO `otp_codes` VALUES (4,'2023-0104','register','$2y$10$C3iLFCGWGquinYN/Ye2vNOfB0PKEGQc/J7/j07Q9ximdsc3HByFWK',0,'2026-11-29 09:24:10','2026-11-29 09:19:10',NULL,'2026-11-29 09:19:10');
INSERT INTO `otp_codes` VALUES (5,'2023-0105','register','$2y$10$Kupgjirg8rpbgVzgjyaKY.ToijjXz9ci1zniRlOIcggkmV.23mjNq',0,'2026-11-29 09:24:11','2026-11-29 09:19:11',NULL,'2026-11-29 09:19:11');
INSERT INTO `otp_codes` VALUES (6,'2023-0101','login','$2y$10$pFN2fO4QTD27NJkiRTNNYuv9v7I2zr62L5q1h5bNhkvYwuw3eD3Na',0,'2026-11-29 09:24:12','2026-11-29 09:19:12',NULL,'2026-11-29 09:19:12');
INSERT INTO `otp_codes` VALUES (7,'2023-0102','login','$2y$10$rKV64QtwdD/liw7TiStvXuULFCJlzpRZXA1dDGF9xYP5VCIteOjxy',0,'2026-11-29 09:24:13','2026-11-29 09:19:13',NULL,'2026-11-29 09:19:13');
INSERT INTO `otp_codes` VALUES (8,'2023-0103','login','$2y$10$DtsuIeoAwW/pDuVnlgjaJeBJzSXWhq20dBnMUCHDHaFmIX8roT4BS',0,'2026-11-29 09:24:13','2026-11-29 09:19:14',NULL,'2026-11-29 09:19:13');
INSERT INTO `otp_codes` VALUES (9,'2023-0104','login','$2y$10$LNQAtHn/7STjexSAnk5kU.6R2GzswMO1fLvgEI6jEjy/49ikLLJ4S',0,'2026-11-29 09:24:14','2026-11-29 09:19:14',NULL,'2026-11-29 09:19:14');
INSERT INTO `otp_codes` VALUES (10,'2023-0105','login','$2y$10$GEtooRY57/cW8OGQ5PzB3O39z/m8S//5svVLtMtvzll7.fbgW0bHS',0,'2026-11-29 09:24:15','2026-11-29 09:19:15',NULL,'2026-11-29 09:19:15');
INSERT INTO `otp_codes` VALUES (11,'2023-0100','login','$2y$10$dbDTw0EONNdofDN8ZbJDU.6LglTFnJtyvfwzeeJlyxLcNPqTTpuJS',0,'2026-11-29 09:24:15','2026-11-29 09:19:15',NULL,'2026-11-29 09:19:15');
INSERT INTO `otp_codes` VALUES (12,'2023-0101','reset','$2y$10$6wanZoX/mjiRSGqLM.hVq.j8JPp9zjU.DvKHWo1e0jskv8rZHt/bC',0,'2026-11-29 09:24:16','2026-11-29 09:19:16',NULL,'2026-11-29 09:19:16');
INSERT INTO `otp_codes` VALUES (13,'2023-0102','reset','$2y$10$34Fpg/DP1UdL/aseQtVyF.3fIM3YS2Azdmd.ztx0qpQD8/6ncg432',0,'2026-11-29 09:24:17','2026-11-29 09:19:18',NULL,'2026-11-29 09:19:17');
INSERT INTO `otp_codes` VALUES (14,'2023-0103','reset','$2y$10$BcfwSWNeD6Jieya4hgLp4uIGvHQUtDDeQEOE9W1Z1jUSslWG2pTqC',0,'2026-11-29 09:24:19','2026-11-29 09:19:19',NULL,'2026-11-29 09:19:19');
INSERT INTO `otp_codes` VALUES (15,'2023-0104','reset','$2y$10$jHVIkQ05rgWNl.61VMBdzeX/12YifolQMFBdipzaGOiqKrXgRojny',0,'2026-11-29 09:24:20','2026-11-29 09:19:20',NULL,'2026-11-29 09:19:20');
INSERT INTO `otp_codes` VALUES (16,'2023-0105','reset','$2y$10$52uFD.gUSaqZlGUkjQRBBeWXa61UnCX1IhnktzobYdkLUGHIRhdVW',0,'2026-11-29 09:24:22','2026-11-29 09:19:22',NULL,'2026-11-29 09:19:22');
INSERT INTO `otp_codes` VALUES (17,'2023-0101','login','$2y$10$FxA0bVqiWT3F2kFpYIUV9.2MDAr56xgUNuVp4oXlskrhqihi51qeu',3,'2026-11-29 09:24:23',NULL,'2026-11-29 09:19:23','2026-11-29 09:19:23');
INSERT INTO `otp_codes` VALUES (18,'2023-0102','login','$2y$10$n8k0KppnWKTqWqgWjx7zs.kQwHm8HqdzJSq4ui9Ys8dQD8GXwzqsi',3,'2026-11-29 09:24:24',NULL,'2026-11-29 09:19:24','2026-11-29 09:19:24');
INSERT INTO `otp_codes` VALUES (19,'2023-0103','login','$2y$10$rYCb/o5bQ5yi9WzW5EGeQ.BRowiFEsoOvXgJ08o7kGUw3w0FXZKMy',3,'2026-11-29 09:24:25',NULL,'2026-11-29 09:19:25','2026-11-29 09:19:25');
INSERT INTO `otp_codes` VALUES (20,'2023-0104','login','$2y$10$DA401ppWi9wZgYMq6jlCquvbFtKF3VAxhMlkCpiH.Y0BNJ6328yxS',3,'2026-11-29 09:24:26',NULL,'2026-11-29 09:19:26','2026-11-29 09:19:26');
INSERT INTO `otp_codes` VALUES (21,'2023-0105','login','$2y$10$sSedWVx1RlKHYt0mhvM1XunPyVqrfJ2J/fShYLjQ3gtkHJkWBJ6AW',3,'2026-11-29 09:24:27',NULL,'2026-11-29 09:19:27','2026-11-29 09:19:27');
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
INSERT INTO `login_state` VALUES ('anagarcia',3,'2026-11-29 09:19:46',1,'198.51.100.42','2026-11-29 09:19:31');
INSERT INTO `login_state` VALUES ('guest1user1',1,NULL,0,'203.0.113.1','2026-11-29 09:19:35');
INSERT INTO `login_state` VALUES ('guest1user10',1,NULL,0,'203.0.113.1','2026-11-29 09:19:38');
INSERT INTO `login_state` VALUES ('guest1user2',1,NULL,0,'203.0.113.1','2026-11-29 09:19:35');
INSERT INTO `login_state` VALUES ('guest1user3',1,NULL,0,'203.0.113.1','2026-11-29 09:19:36');
INSERT INTO `login_state` VALUES ('guest1user4',1,NULL,0,'203.0.113.1','2026-11-29 09:19:36');
INSERT INTO `login_state` VALUES ('guest1user5',1,NULL,0,'203.0.113.1','2026-11-29 09:19:36');
INSERT INTO `login_state` VALUES ('guest1user6',1,NULL,0,'203.0.113.1','2026-11-29 09:19:37');
INSERT INTO `login_state` VALUES ('guest1user7',1,NULL,0,'203.0.113.1','2026-11-29 09:19:37');
INSERT INTO `login_state` VALUES ('guest1user8',1,NULL,0,'203.0.113.1','2026-11-29 09:19:37');
INSERT INTO `login_state` VALUES ('guest1user9',1,NULL,0,'203.0.113.1','2026-11-29 09:19:38');
INSERT INTO `login_state` VALUES ('guest2user1',1,NULL,0,'203.0.113.2','2026-11-29 09:19:39');
INSERT INTO `login_state` VALUES ('guest2user10',1,NULL,0,'203.0.113.2','2026-11-29 09:19:42');
INSERT INTO `login_state` VALUES ('guest2user2',1,NULL,0,'203.0.113.2','2026-11-29 09:19:39');
INSERT INTO `login_state` VALUES ('guest2user3',1,NULL,0,'203.0.113.2','2026-11-29 09:19:39');
INSERT INTO `login_state` VALUES ('guest2user4',1,NULL,0,'203.0.113.2','2026-11-29 09:19:40');
INSERT INTO `login_state` VALUES ('guest2user5',1,NULL,0,'203.0.113.2','2026-11-29 09:19:40');
INSERT INTO `login_state` VALUES ('guest2user6',1,NULL,0,'203.0.113.2','2026-11-29 09:19:41');
INSERT INTO `login_state` VALUES ('guest2user7',1,NULL,0,'203.0.113.2','2026-11-29 09:19:41');
INSERT INTO `login_state` VALUES ('guest2user8',1,NULL,0,'203.0.113.2','2026-11-29 09:19:41');
INSERT INTO `login_state` VALUES ('guest2user9',1,NULL,0,'203.0.113.2','2026-11-29 09:19:42');
INSERT INTO `login_state` VALUES ('guest3user1',1,NULL,0,'203.0.113.3','2026-11-29 09:19:43');
INSERT INTO `login_state` VALUES ('guest3user10',1,NULL,0,'203.0.113.3','2026-11-29 09:19:46');
INSERT INTO `login_state` VALUES ('guest3user2',1,NULL,0,'203.0.113.3','2026-11-29 09:19:43');
INSERT INTO `login_state` VALUES ('guest3user3',1,NULL,0,'203.0.113.3','2026-11-29 09:19:44');
INSERT INTO `login_state` VALUES ('guest3user4',1,NULL,0,'203.0.113.3','2026-11-29 09:19:44');
INSERT INTO `login_state` VALUES ('guest3user5',1,NULL,0,'203.0.113.3','2026-11-29 09:19:44');
INSERT INTO `login_state` VALUES ('guest3user6',1,NULL,0,'203.0.113.3','2026-11-29 09:19:45');
INSERT INTO `login_state` VALUES ('guest3user7',1,NULL,0,'203.0.113.3','2026-11-29 09:19:45');
INSERT INTO `login_state` VALUES ('guest3user8',1,NULL,0,'203.0.113.3','2026-11-29 09:19:46');
INSERT INTO `login_state` VALUES ('guest3user9',1,NULL,0,'203.0.113.3','2026-11-29 09:19:46');
INSERT INTO `login_state` VALUES ('guest4user1',1,NULL,0,'203.0.113.4','2026-11-29 09:19:47');
INSERT INTO `login_state` VALUES ('guest4user10',1,NULL,0,'203.0.113.4','2026-11-29 09:19:50');
INSERT INTO `login_state` VALUES ('guest4user2',1,NULL,0,'203.0.113.4','2026-11-29 09:19:47');
INSERT INTO `login_state` VALUES ('guest4user3',1,NULL,0,'203.0.113.4','2026-11-29 09:19:48');
INSERT INTO `login_state` VALUES ('guest4user4',1,NULL,0,'203.0.113.4','2026-11-29 09:19:48');
INSERT INTO `login_state` VALUES ('guest4user5',1,NULL,0,'203.0.113.4','2026-11-29 09:19:48');
INSERT INTO `login_state` VALUES ('guest4user6',1,NULL,0,'203.0.113.4','2026-11-29 09:19:49');
INSERT INTO `login_state` VALUES ('guest4user7',1,NULL,0,'203.0.113.4','2026-11-29 09:19:49');
INSERT INTO `login_state` VALUES ('guest4user8',1,NULL,0,'203.0.113.4','2026-11-29 09:19:50');
INSERT INTO `login_state` VALUES ('guest4user9',1,NULL,0,'203.0.113.4','2026-11-29 09:19:50');
INSERT INTO `login_state` VALUES ('guest5user1',1,NULL,0,'203.0.113.5','2026-11-29 09:19:51');
INSERT INTO `login_state` VALUES ('guest5user10',1,NULL,0,'203.0.113.5','2026-11-29 09:19:54');
INSERT INTO `login_state` VALUES ('guest5user2',1,NULL,0,'203.0.113.5','2026-11-29 09:19:51');
INSERT INTO `login_state` VALUES ('guest5user3',1,NULL,0,'203.0.113.5','2026-11-29 09:19:51');
INSERT INTO `login_state` VALUES ('guest5user4',1,NULL,0,'203.0.113.5','2026-11-29 09:19:52');
INSERT INTO `login_state` VALUES ('guest5user5',1,NULL,0,'203.0.113.5','2026-11-29 09:19:52');
INSERT INTO `login_state` VALUES ('guest5user6',1,NULL,0,'203.0.113.5','2026-11-29 09:19:53');
INSERT INTO `login_state` VALUES ('guest5user7',1,NULL,0,'203.0.113.5','2026-11-29 09:19:53');
INSERT INTO `login_state` VALUES ('guest5user8',1,NULL,0,'203.0.113.5','2026-11-29 09:19:53');
INSERT INTO `login_state` VALUES ('guest5user9',1,NULL,0,'203.0.113.5','2026-11-29 09:19:54');
INSERT INTO `login_state` VALUES ('jdelacruz',3,'2026-11-29 09:19:49',1,'198.51.100.62','2026-11-29 09:19:34');
INSERT INTO `login_state` VALUES ('josereyes',3,'2026-11-29 09:19:45',1,'198.51.100.41','2026-11-29 09:19:30');
INSERT INTO `login_state` VALUES ('lizatorres',3,'2026-11-29 09:19:48',1,'198.51.100.44','2026-11-29 09:19:33');
INSERT INTO `login_state` VALUES ('mariasantos',3,'2026-11-29 09:19:43',1,'198.51.100.40','2026-11-29 09:19:28');
INSERT INTO `login_state` VALUES ('paolomendoza',3,'2026-11-29 09:19:47',1,'198.51.100.43','2026-11-29 09:19:32');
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
INSERT INTO `ip_blocks` VALUES (1,'203.0.113.1',10,'2026-11-29 09:19:38','2026-11-29 09:29:38');
INSERT INTO `ip_blocks` VALUES (2,'203.0.113.2',10,'2026-11-29 09:19:42','2026-11-29 09:29:42');
INSERT INTO `ip_blocks` VALUES (3,'203.0.113.3',10,'2026-11-29 09:19:46','2026-11-29 09:29:46');
INSERT INTO `ip_blocks` VALUES (4,'203.0.113.4',10,'2026-11-29 09:19:50','2026-11-29 09:29:50');
INSERT INTO `ip_blocks` VALUES (5,'203.0.113.5',10,'2026-11-29 09:19:54','2026-11-29 09:29:54');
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
INSERT INTO `password_history` VALUES (1,'2023-0101','$argon2id$v=19$m=65536,t=4,p=1$LlhNdFBQLktyMzJYM0E0dA$T/KRiFJ+2ZpNtUy4i6xz43R35GYpJBJ2B6tDTiUeHDY','2026-11-29 09:19:05');
INSERT INTO `password_history` VALUES (2,'2023-0102','$argon2id$v=19$m=65536,t=4,p=1$clJyZVpoeTdHOHU2Z0dEcw$OgiQzeJYBTg7PtywsL0xNNC5JPsHf05pUZM4ppQEL8w','2026-11-29 09:19:06');
INSERT INTO `password_history` VALUES (3,'2023-0103','$argon2id$v=19$m=65536,t=4,p=1$SGpXVm44ZlZTRTVPZ2FXcA$DfJsqqA6xDTszryEuGsdGisgY1sor/+aMuHZrM71dLQ','2026-11-29 09:19:08');
INSERT INTO `password_history` VALUES (4,'2023-0104','$argon2id$v=19$m=65536,t=4,p=1$bnZ3TXNNREFCeGdlczhZOA$VwWvFosuDTME/ne/12CbgN0IVfOKmVGgTPQcnvB0GqY','2026-11-29 09:19:10');
INSERT INTO `password_history` VALUES (5,'2023-0105','$argon2id$v=19$m=65536,t=4,p=1$cFJWSm52ZW5TUmdmTFA0SA$jfu3sFXWawvj0OsgQxwsmz4XPQVrsehK6ougrcKrwXo','2026-11-29 09:19:11');
INSERT INTO `password_history` VALUES (6,'2023-0100','$argon2id$v=19$m=65536,t=4,p=1$Z2RaUHJUMGtpbC51TzJ5Rw$C0NLF3YisgOt5lCa4BCzDRp6AlEt0gkXdh9pS7/KvLo','2026-11-29 09:19:12');
INSERT INTO `password_history` VALUES (7,'2023-0101','$argon2id$v=19$m=65536,t=4,p=1$ZHNYSGZYRTZ6RkpuS29MaA$PVzysZd2gYhI4ZuLwsPOtxYyR6UpA355E0ZvMVOEsbM','2026-11-29 09:19:17');
INSERT INTO `password_history` VALUES (8,'2023-0102','$argon2id$v=19$m=65536,t=4,p=1$SWtVd0l5QmZHQi5VWWZRdw$4icXa+uhvhM//7VSE4811R9VMjVhx06ATjN43WLcrvw','2026-11-29 09:19:18');
INSERT INTO `password_history` VALUES (9,'2023-0103','$argon2id$v=19$m=65536,t=4,p=1$YkpIODhYOG82cmtPOVNIcw$kDlKi8PSrWm4wPmOS0njXgtGpnqreGvHoVTvX8NAAus','2026-11-29 09:19:20');
INSERT INTO `password_history` VALUES (10,'2023-0104','$argon2id$v=19$m=65536,t=4,p=1$dmRPd0V2dGRkZ0E0RHdoMA$2IGkIhAqvblJScb4n2VryDMGMEn0jY6fP7mOZcdnl0g','2026-11-29 09:19:21');
INSERT INTO `password_history` VALUES (11,'2023-0105','$argon2id$v=19$m=65536,t=4,p=1$bEZ2S1oycjg1N1czbzdZNg$MRK6dGppXDsy9E9GGPfDrsN8UeW6I30ZtWT3zGRLs4Y','2026-11-29 09:19:22');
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
INSERT INTO `password_resets` VALUES (1,'2023-0101','7263b1be15b26173f28ce8d1f67800ead117bf9c0eeb8e279e22ea28498a5505','2026-11-29 09:19:16','2026-11-29 09:29:16','2026-11-29 09:19:16');
INSERT INTO `password_resets` VALUES (2,'2023-0102','cdbc4e9194496a90ecbc3f9f4b6060f0a4857a173b07d801359410a2fd1fb939','2026-11-29 09:19:18','2026-11-29 09:29:18','2026-11-29 09:19:18');
INSERT INTO `password_resets` VALUES (3,'2023-0103','4c545f18cb04489f5d9342d7f07c7b802e8b9ecdedc6d4eb3b219c5d93d4a6b0','2026-11-29 09:19:19','2026-11-29 09:29:19','2026-11-29 09:19:19');
INSERT INTO `password_resets` VALUES (4,'2023-0104','f40b0c1ad272f33d942f90ca3abacc77e29127b833c42d467967db7f455c579a','2026-11-29 09:19:20','2026-11-29 09:29:20','2026-11-29 09:19:21');
INSERT INTO `password_resets` VALUES (5,'2023-0105','23a0dccf8f1d116ee9406b36e35c04fb15a7f7a398d29870309117d5012d5a37','2026-11-29 09:19:22','2026-11-29 09:29:22','2026-11-29 09:19:22');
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
) ENGINE=InnoDB AUTO_INCREMENT=164 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,'REGISTERED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 09:19:05');
INSERT INTO `activity_log` VALUES (2,'OTP_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 09:19:05');
INSERT INTO `activity_log` VALUES (3,'ACCOUNT_VERIFIED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 09:19:05');
INSERT INTO `activity_log` VALUES (4,'REGISTERED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 09:19:06');
INSERT INTO `activity_log` VALUES (5,'OTP_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 09:19:06');
INSERT INTO `activity_log` VALUES (6,'ACCOUNT_VERIFIED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 09:19:06');
INSERT INTO `activity_log` VALUES (7,'REGISTERED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 09:19:08');
INSERT INTO `activity_log` VALUES (8,'OTP_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 09:19:08');
INSERT INTO `activity_log` VALUES (9,'ACCOUNT_VERIFIED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 09:19:08');
INSERT INTO `activity_log` VALUES (10,'REGISTERED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 09:19:10');
INSERT INTO `activity_log` VALUES (11,'OTP_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 09:19:10');
INSERT INTO `activity_log` VALUES (12,'ACCOUNT_VERIFIED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 09:19:10');
INSERT INTO `activity_log` VALUES (13,'REGISTERED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Account saved, waiting for email verification','2026-11-29 09:19:11');
INSERT INTO `activity_log` VALUES (14,'OTP_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Purpose: register','2026-11-29 09:19:11');
INSERT INTO `activity_log` VALUES (15,'ACCOUNT_VERIFIED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Registration OTP accepted','2026-11-29 09:19:11');
INSERT INTO `activity_log` VALUES (16,'OTP_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 09:19:12');
INSERT INTO `activity_log` VALUES (17,'LOGIN_SUCCESS','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 09:19:12');
INSERT INTO `activity_log` VALUES (18,'OTP_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 09:19:13');
INSERT INTO `activity_log` VALUES (19,'LOGIN_SUCCESS','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 09:19:13');
INSERT INTO `activity_log` VALUES (20,'OTP_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 09:19:13');
INSERT INTO `activity_log` VALUES (21,'LOGIN_SUCCESS','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 09:19:14');
INSERT INTO `activity_log` VALUES (22,'OTP_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 09:19:14');
INSERT INTO `activity_log` VALUES (23,'LOGIN_SUCCESS','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 09:19:14');
INSERT INTO `activity_log` VALUES (24,'OTP_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 09:19:15');
INSERT INTO `activity_log` VALUES (25,'LOGIN_SUCCESS','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 09:19:15');
INSERT INTO `activity_log` VALUES (26,'OTP_SENT','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Purpose: login','2026-11-29 09:19:15');
INSERT INTO `activity_log` VALUES (27,'LOGIN_SUCCESS','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Password and OTP verified','2026-11-29 09:19:15');
INSERT INTO `activity_log` VALUES (28,'ADMIN_VIEWED_DASHBOARD','demoadmin','2023-0100','127.0.0.1','BMS-AUDIT','Dashboard opened','2026-11-29 09:19:15');
INSERT INTO `activity_log` VALUES (29,'ADMIN_ACCESS_DENIED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Path: /admin/dashboard','2026-11-29 09:19:15');
INSERT INTO `activity_log` VALUES (30,'RESET_REQUESTED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 09:19:16');
INSERT INTO `activity_log` VALUES (31,'OTP_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 09:19:16');
INSERT INTO `activity_log` VALUES (32,'PASSWORD_CHANGED','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 09:19:17');
INSERT INTO `activity_log` VALUES (33,'ALERT_EMAIL_SENT','mariasantos','2023-0101','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 09:19:17');
INSERT INTO `activity_log` VALUES (34,'RESET_REQUESTED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 09:19:17');
INSERT INTO `activity_log` VALUES (35,'OTP_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 09:19:17');
INSERT INTO `activity_log` VALUES (36,'PASSWORD_CHANGED','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 09:19:18');
INSERT INTO `activity_log` VALUES (37,'ALERT_EMAIL_SENT','josereyes','2023-0102','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 09:19:18');
INSERT INTO `activity_log` VALUES (38,'RESET_REQUESTED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 09:19:18');
INSERT INTO `activity_log` VALUES (39,'OTP_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 09:19:19');
INSERT INTO `activity_log` VALUES (40,'PASSWORD_CHANGED','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 09:19:20');
INSERT INTO `activity_log` VALUES (41,'ALERT_EMAIL_SENT','anagarcia','2023-0103','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 09:19:20');
INSERT INTO `activity_log` VALUES (42,'RESET_REQUESTED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 09:19:20');
INSERT INTO `activity_log` VALUES (43,'OTP_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 09:19:20');
INSERT INTO `activity_log` VALUES (44,'PASSWORD_CHANGED','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 09:19:21');
INSERT INTO `activity_log` VALUES (45,'ALERT_EMAIL_SENT','paolomendoza','2023-0104','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 09:19:21');
INSERT INTO `activity_log` VALUES (46,'RESET_REQUESTED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Forgot Password started','2026-11-29 09:19:21');
INSERT INTO `activity_log` VALUES (47,'OTP_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Purpose: reset','2026-11-29 09:19:22');
INSERT INTO `activity_log` VALUES (48,'PASSWORD_CHANGED','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Password changed through Forgot Password','2026-11-29 09:19:22');
INSERT INTO `activity_log` VALUES (49,'ALERT_EMAIL_SENT','lizatorres','2023-0105','127.0.0.1','BMS-AUDIT','Password changed alert','2026-11-29 09:19:22');
INSERT INTO `activity_log` VALUES (50,'OTP_SENT','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Purpose: login','2026-11-29 09:19:23');
INSERT INTO `activity_log` VALUES (51,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 09:19:23');
INSERT INTO `activity_log` VALUES (52,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 09:19:23');
INSERT INTO `activity_log` VALUES (53,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 09:19:23');
INSERT INTO `activity_log` VALUES (54,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','No active code (login)','2026-11-29 09:19:23');
INSERT INTO `activity_log` VALUES (55,'OTP_FAILED','mariasantos','2023-0101','198.51.100.20','BMS-AUDIT','No active code (login)','2026-11-29 09:19:23');
INSERT INTO `activity_log` VALUES (56,'OTP_SENT','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Purpose: login','2026-11-29 09:19:24');
INSERT INTO `activity_log` VALUES (57,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 09:19:24');
INSERT INTO `activity_log` VALUES (58,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 09:19:24');
INSERT INTO `activity_log` VALUES (59,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 09:19:24');
INSERT INTO `activity_log` VALUES (60,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','No active code (login)','2026-11-29 09:19:24');
INSERT INTO `activity_log` VALUES (61,'OTP_FAILED','josereyes','2023-0102','198.51.100.21','BMS-AUDIT','No active code (login)','2026-11-29 09:19:24');
INSERT INTO `activity_log` VALUES (62,'OTP_SENT','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Purpose: login','2026-11-29 09:19:25');
INSERT INTO `activity_log` VALUES (63,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 09:19:25');
INSERT INTO `activity_log` VALUES (64,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 09:19:25');
INSERT INTO `activity_log` VALUES (65,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 09:19:25');
INSERT INTO `activity_log` VALUES (66,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','No active code (login)','2026-11-29 09:19:25');
INSERT INTO `activity_log` VALUES (67,'OTP_FAILED','anagarcia','2023-0103','198.51.100.22','BMS-AUDIT','No active code (login)','2026-11-29 09:19:25');
INSERT INTO `activity_log` VALUES (68,'OTP_SENT','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Purpose: login','2026-11-29 09:19:26');
INSERT INTO `activity_log` VALUES (69,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 09:19:26');
INSERT INTO `activity_log` VALUES (70,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 09:19:26');
INSERT INTO `activity_log` VALUES (71,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 09:19:26');
INSERT INTO `activity_log` VALUES (72,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','No active code (login)','2026-11-29 09:19:26');
INSERT INTO `activity_log` VALUES (73,'OTP_FAILED','paolomendoza','2023-0104','198.51.100.23','BMS-AUDIT','No active code (login)','2026-11-29 09:19:26');
INSERT INTO `activity_log` VALUES (74,'OTP_SENT','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Purpose: login','2026-11-29 09:19:27');
INSERT INTO `activity_log` VALUES (75,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Wrong code, attempt 1 of 3 (login)','2026-11-29 09:19:27');
INSERT INTO `activity_log` VALUES (76,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Wrong code, attempt 2 of 3 (login)','2026-11-29 09:19:27');
INSERT INTO `activity_log` VALUES (77,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','Wrong code, attempt 3 of 3 (login)','2026-11-29 09:19:27');
INSERT INTO `activity_log` VALUES (78,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','No active code (login)','2026-11-29 09:19:27');
INSERT INTO `activity_log` VALUES (79,'OTP_FAILED','lizatorres','2023-0105','198.51.100.24','BMS-AUDIT','No active code (login)','2026-11-29 09:19:27');
INSERT INTO `activity_log` VALUES (80,'LOGIN_FAILED','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:27');
INSERT INTO `activity_log` VALUES (81,'LOGIN_FAILED','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:28');
INSERT INTO `activity_log` VALUES (82,'LOGIN_FAILED','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:28');
INSERT INTO `activity_log` VALUES (83,'LOCKOUT_TIER_1','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 09:19:28');
INSERT INTO `activity_log` VALUES (84,'ALERT_EMAIL_SENT','mariasantos','2023-0101','198.51.100.40','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 09:19:28');
INSERT INTO `activity_log` VALUES (85,'LOGIN_FAILED','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:29');
INSERT INTO `activity_log` VALUES (86,'LOGIN_FAILED','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:29');
INSERT INTO `activity_log` VALUES (87,'LOGIN_FAILED','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:30');
INSERT INTO `activity_log` VALUES (88,'LOCKOUT_TIER_1','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 09:19:30');
INSERT INTO `activity_log` VALUES (89,'ALERT_EMAIL_SENT','josereyes','2023-0102','198.51.100.41','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 09:19:30');
INSERT INTO `activity_log` VALUES (90,'LOGIN_FAILED','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:30');
INSERT INTO `activity_log` VALUES (91,'LOGIN_FAILED','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:30');
INSERT INTO `activity_log` VALUES (92,'LOGIN_FAILED','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:31');
INSERT INTO `activity_log` VALUES (93,'LOCKOUT_TIER_1','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 09:19:31');
INSERT INTO `activity_log` VALUES (94,'ALERT_EMAIL_SENT','anagarcia','2023-0103','198.51.100.42','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 09:19:31');
INSERT INTO `activity_log` VALUES (95,'LOGIN_FAILED','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:31');
INSERT INTO `activity_log` VALUES (96,'LOGIN_FAILED','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:31');
INSERT INTO `activity_log` VALUES (97,'LOGIN_FAILED','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:32');
INSERT INTO `activity_log` VALUES (98,'LOCKOUT_TIER_1','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 09:19:32');
INSERT INTO `activity_log` VALUES (99,'ALERT_EMAIL_SENT','paolomendoza','2023-0104','198.51.100.43','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 09:19:32');
INSERT INTO `activity_log` VALUES (100,'LOGIN_FAILED','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:32');
INSERT INTO `activity_log` VALUES (101,'LOGIN_FAILED','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:33');
INSERT INTO `activity_log` VALUES (102,'LOGIN_FAILED','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:33');
INSERT INTO `activity_log` VALUES (103,'LOCKOUT_TIER_1','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 09:19:33');
INSERT INTO `activity_log` VALUES (104,'ALERT_EMAIL_SENT','lizatorres','2023-0105','198.51.100.44','BMS-AUDIT','Lockout tier 1 alert','2026-11-29 09:19:33');
INSERT INTO `activity_log` VALUES (105,'LOGIN_FAILED','jdelacruz',NULL,'198.51.100.60','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:34');
INSERT INTO `activity_log` VALUES (106,'LOGIN_FAILED','jdelacruz',NULL,'198.51.100.61','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:34');
INSERT INTO `activity_log` VALUES (107,'LOGIN_FAILED','jdelacruz',NULL,'198.51.100.62','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:34');
INSERT INTO `activity_log` VALUES (108,'LOCKOUT_TIER_1','jdelacruz',NULL,'198.51.100.62','BMS-AUDIT','3 consecutive failures, locked 15 seconds','2026-11-29 09:19:34');
INSERT INTO `activity_log` VALUES (109,'LOGIN_FAILED','guest1user1',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:35');
INSERT INTO `activity_log` VALUES (110,'LOGIN_FAILED','guest1user2',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:35');
INSERT INTO `activity_log` VALUES (111,'LOGIN_FAILED','guest1user3',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:36');
INSERT INTO `activity_log` VALUES (112,'LOGIN_FAILED','guest1user4',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:36');
INSERT INTO `activity_log` VALUES (113,'LOGIN_FAILED','guest1user5',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:36');
INSERT INTO `activity_log` VALUES (114,'LOGIN_FAILED','guest1user6',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:37');
INSERT INTO `activity_log` VALUES (115,'LOGIN_FAILED','guest1user7',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:37');
INSERT INTO `activity_log` VALUES (116,'LOGIN_FAILED','guest1user8',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:37');
INSERT INTO `activity_log` VALUES (117,'LOGIN_FAILED','guest1user9',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:38');
INSERT INTO `activity_log` VALUES (118,'LOGIN_FAILED','guest1user10',NULL,'203.0.113.1','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:38');
INSERT INTO `activity_log` VALUES (119,'IP_BLOCKED','guest1user10',NULL,'203.0.113.1','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 09:19:38');
INSERT INTO `activity_log` VALUES (120,'LOGIN_FAILED','guest2user1',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:39');
INSERT INTO `activity_log` VALUES (121,'LOGIN_FAILED','guest2user2',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:39');
INSERT INTO `activity_log` VALUES (122,'LOGIN_FAILED','guest2user3',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:39');
INSERT INTO `activity_log` VALUES (123,'LOGIN_FAILED','guest2user4',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:40');
INSERT INTO `activity_log` VALUES (124,'LOGIN_FAILED','guest2user5',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:40');
INSERT INTO `activity_log` VALUES (125,'LOGIN_FAILED','guest2user6',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:41');
INSERT INTO `activity_log` VALUES (126,'LOGIN_FAILED','guest2user7',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:41');
INSERT INTO `activity_log` VALUES (127,'LOGIN_FAILED','guest2user8',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:41');
INSERT INTO `activity_log` VALUES (128,'LOGIN_FAILED','guest2user9',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:42');
INSERT INTO `activity_log` VALUES (129,'LOGIN_FAILED','guest2user10',NULL,'203.0.113.2','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:42');
INSERT INTO `activity_log` VALUES (130,'IP_BLOCKED','guest2user10',NULL,'203.0.113.2','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 09:19:42');
INSERT INTO `activity_log` VALUES (131,'LOGIN_FAILED','guest3user1',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:43');
INSERT INTO `activity_log` VALUES (132,'LOGIN_FAILED','guest3user2',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:43');
INSERT INTO `activity_log` VALUES (133,'LOGIN_FAILED','guest3user3',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:44');
INSERT INTO `activity_log` VALUES (134,'LOGIN_FAILED','guest3user4',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:44');
INSERT INTO `activity_log` VALUES (135,'LOGIN_FAILED','guest3user5',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:44');
INSERT INTO `activity_log` VALUES (136,'LOGIN_FAILED','guest3user6',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:45');
INSERT INTO `activity_log` VALUES (137,'LOGIN_FAILED','guest3user7',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:45');
INSERT INTO `activity_log` VALUES (138,'LOGIN_FAILED','guest3user8',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:46');
INSERT INTO `activity_log` VALUES (139,'LOGIN_FAILED','guest3user9',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:46');
INSERT INTO `activity_log` VALUES (140,'LOGIN_FAILED','guest3user10',NULL,'203.0.113.3','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:46');
INSERT INTO `activity_log` VALUES (141,'IP_BLOCKED','guest3user10',NULL,'203.0.113.3','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 09:19:46');
INSERT INTO `activity_log` VALUES (142,'LOGIN_FAILED','guest4user1',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:47');
INSERT INTO `activity_log` VALUES (143,'LOGIN_FAILED','guest4user2',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:47');
INSERT INTO `activity_log` VALUES (144,'LOGIN_FAILED','guest4user3',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:48');
INSERT INTO `activity_log` VALUES (145,'LOGIN_FAILED','guest4user4',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:48');
INSERT INTO `activity_log` VALUES (146,'LOGIN_FAILED','guest4user5',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:48');
INSERT INTO `activity_log` VALUES (147,'LOGIN_FAILED','guest4user6',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:49');
INSERT INTO `activity_log` VALUES (148,'LOGIN_FAILED','guest4user7',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:49');
INSERT INTO `activity_log` VALUES (149,'LOGIN_FAILED','guest4user8',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:50');
INSERT INTO `activity_log` VALUES (150,'LOGIN_FAILED','guest4user9',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:50');
INSERT INTO `activity_log` VALUES (151,'LOGIN_FAILED','guest4user10',NULL,'203.0.113.4','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:50');
INSERT INTO `activity_log` VALUES (152,'IP_BLOCKED','guest4user10',NULL,'203.0.113.4','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 09:19:50');
INSERT INTO `activity_log` VALUES (153,'LOGIN_FAILED','guest5user1',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:51');
INSERT INTO `activity_log` VALUES (154,'LOGIN_FAILED','guest5user2',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:51');
INSERT INTO `activity_log` VALUES (155,'LOGIN_FAILED','guest5user3',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:51');
INSERT INTO `activity_log` VALUES (156,'LOGIN_FAILED','guest5user4',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:52');
INSERT INTO `activity_log` VALUES (157,'LOGIN_FAILED','guest5user5',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:52');
INSERT INTO `activity_log` VALUES (158,'LOGIN_FAILED','guest5user6',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:53');
INSERT INTO `activity_log` VALUES (159,'LOGIN_FAILED','guest5user7',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:53');
INSERT INTO `activity_log` VALUES (160,'LOGIN_FAILED','guest5user8',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:53');
INSERT INTO `activity_log` VALUES (161,'LOGIN_FAILED','guest5user9',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:54');
INSERT INTO `activity_log` VALUES (162,'LOGIN_FAILED','guest5user10',NULL,'203.0.113.5','BMS-AUDIT','Wrong username or password','2026-11-29 09:19:54');
INSERT INTO `activity_log` VALUES (163,'IP_BLOCKED','guest5user10',NULL,'203.0.113.5','BMS-AUDIT','10 failures within 10 minutes; blocked 10 minutes','2026-11-29 09:19:54');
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
INSERT INTO `security_flags` VALUES (1,'IP over threshold','HIGH','203.0.113.1','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (2,'IP over threshold','HIGH','203.0.113.2','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (3,'IP over threshold','HIGH','203.0.113.3','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (4,'IP over threshold','HIGH','203.0.113.4','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (5,'IP over threshold','HIGH','203.0.113.5','10 failures in 10 min, 10 usernames (10 in 24 h)','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (6,'Account targeted','MED','jdelacruz','failures from 3 IPs (3 failures)','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (7,'OTP guessing','MED','mariasantos','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (8,'OTP guessing','MED','josereyes','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (9,'OTP guessing','MED','anagarcia','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (10,'OTP guessing','MED','paolomendoza','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 09:19:55');
INSERT INTO `security_flags` VALUES (11,'OTP guessing','MED','lizatorres','5 wrong OTPs in 10 min','2026-11-29','2026-11-29 09:19:55');
/*!40000 ALTER TABLE `security_flags` ENABLE KEYS */;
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
