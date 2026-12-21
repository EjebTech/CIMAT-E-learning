/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.20-11.8.9-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: Elearning_CIMAT
-- ------------------------------------------------------
-- Server version	11.8.9-MariaDB-0+deb13u1 from Debian

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `administrateurs`
--

DROP TABLE IF EXISTS `administrateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `administrateurs` (
  `MatAdmin` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `NomAdmin` varchar(255) NOT NULL,
  `PrenomAdmin` varchar(255) NOT NULL,
  `EmailAdmin` varchar(255) NOT NULL,
  `TelAdmin` varchar(255) DEFAULT NULL,
  `MdpAdmin` varchar(255) NOT NULL,
  `RoleAdmin` varchar(255) NOT NULL DEFAULT 'admin',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `user_type` varchar(20) DEFAULT NULL,
  `DerniereConnexion` datetime DEFAULT NULL,
  PRIMARY KEY (`MatAdmin`),
  UNIQUE KEY `administrateurs_emailadmin_unique` (`EmailAdmin`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `administrateurs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `administrateurs` WRITE;
/*!40000 ALTER TABLE `administrateurs` DISABLE KEYS */;
INSERT INTO `administrateurs` VALUES
(3,'Edmond','Barou','ejebtech@gmail.com',NULL,'$2y$12$J0/MdWG6j8Cr1Usu1y5np.MAhbpx0RUuBt0iaSI3jJ7EVCTg5RJVm','super_admin','2026-12-21 19:36:36','2026-12-21 20:11:43',1,NULL,'administrateur','2026-12-21 20:11:43'),
(4,'Administrateur','2','admin1@gmail.com',NULL,'$2y$12$4f.YP174dStljjEKXTOZauqNj6OWqTHmLAh9BZWP7AU1amnTR62aq','admin','2026-12-21 19:40:19','2026-12-21 19:40:19',1,NULL,'administrateur',NULL),
(5,'Landry','Adou','adou.landry@komptech-cimat.net',NULL,'$2y$12$AMJG2GuH1zG6/BjXsnUEau0D7S5EkUZSq/2ygGXUM7CyFWStvKuje','super_admin','2026-12-21 19:52:30','2026-12-21 19:52:30',1,NULL,'administrateur',NULL);
/*!40000 ALTER TABLE `administrateurs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES
('laravel-cache-roster:project:v3:6b522b4c4715c4ce658c8a240997c508','O:26:\"Laravel\\Roster\\ProjectScan\":8:{s:8:\"basePath\";s:38:\"/home/ejeb/Downloads/CIMAT E-learning/\";s:3:\"php\";O:35:\"Laravel\\Roster\\Ecosystems\\Ecosystem\":2:{s:9:\"\0*\0byName\";a:116:{s:10:\"brick/math\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:10:\"brick/math\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";E:43:\"Laravel\\Roster\\Enums\\PackageSource:Composer\";s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/brick/math\";}s:31:\"carbonphp/carbon-doctrine-types\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:31:\"carbonphp/carbon-doctrine-types\";s:10:\"\0*\0version\";s:5:\"3.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:76:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/carbonphp/carbon-doctrine-types\";}s:23:\"dflydev/dot-access-data\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"dflydev/dot-access-data\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/dflydev/dot-access-data\";}s:18:\"doctrine/inflector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"doctrine/inflector\";s:10:\"\0*\0version\";s:5:\"2.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/doctrine/inflector\";}s:14:\"doctrine/lexer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"doctrine/lexer\";s:10:\"\0*\0version\";s:5:\"3.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/doctrine/lexer\";}s:29:\"dragonmantank/cron-expression\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"dragonmantank/cron-expression\";s:10:\"\0*\0version\";s:5:\"3.6.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:74:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/dragonmantank/cron-expression\";}s:23:\"egulias/email-validator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"egulias/email-validator\";s:10:\"\0*\0version\";s:5:\"4.0.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/egulias/email-validator\";}s:18:\"fruitcake/php-cors\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"fruitcake/php-cors\";s:10:\"\0*\0version\";s:5:\"1.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/fruitcake/php-cors\";}s:27:\"graham-campbell/result-type\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"graham-campbell/result-type\";s:10:\"\0*\0version\";s:5:\"1.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:72:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/graham-campbell/result-type\";}s:17:\"guzzlehttp/guzzle\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"guzzlehttp/guzzle\";s:10:\"\0*\0version\";s:5:\"8.3.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/guzzlehttp/guzzle\";}s:19:\"guzzlehttp/promises\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"guzzlehttp/promises\";s:10:\"\0*\0version\";s:5:\"3.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/guzzlehttp/promises\";}s:15:\"guzzlehttp/psr7\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"guzzlehttp/psr7\";s:10:\"\0*\0version\";s:5:\"3.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/guzzlehttp/psr7\";}s:23:\"guzzlehttp/uri-template\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"guzzlehttp/uri-template\";s:10:\"\0*\0version\";s:5:\"2.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/guzzlehttp/uri-template\";}s:17:\"laravel/framework\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"laravel/framework\";s:10:\"\0*\0version\";s:7:\"13.38.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^13.17\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/framework\";}s:15:\"laravel/prompts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"laravel/prompts\";s:10:\"\0*\0version\";s:6:\"0.3.26\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/prompts\";}s:28:\"laravel/serializable-closure\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:28:\"laravel/serializable-closure\";s:10:\"\0*\0version\";s:5:\"2.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:73:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/serializable-closure\";}s:14:\"laravel/tinker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"laravel/tinker\";s:10:\"\0*\0version\";s:5:\"3.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^3.0\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/tinker\";}s:17:\"league/commonmark\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"league/commonmark\";s:10:\"\0*\0version\";s:6:\"2.10.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/league/commonmark\";}s:13:\"league/config\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"league/config\";s:10:\"\0*\0version\";s:5:\"1.2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/league/config\";}s:16:\"league/flysystem\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"league/flysystem\";s:10:\"\0*\0version\";s:6:\"3.36.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/league/flysystem\";}s:22:\"league/flysystem-local\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"league/flysystem-local\";s:10:\"\0*\0version\";s:6:\"3.35.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/league/flysystem-local\";}s:26:\"league/mime-type-detection\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:26:\"league/mime-type-detection\";s:10:\"\0*\0version\";s:6:\"1.17.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:71:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/league/mime-type-detection\";}s:10:\"league/uri\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:10:\"league/uri\";s:10:\"\0*\0version\";s:5:\"7.9.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:55:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/league/uri\";}s:21:\"league/uri-interfaces\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"league/uri-interfaces\";s:10:\"\0*\0version\";s:5:\"7.9.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/league/uri-interfaces\";}s:15:\"monolog/monolog\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"monolog/monolog\";s:10:\"\0*\0version\";s:6:\"3.12.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/monolog/monolog\";}s:13:\"nesbot/carbon\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"nesbot/carbon\";s:10:\"\0*\0version\";s:6:\"3.15.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/nesbot/carbon\";}s:12:\"nette/schema\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"nette/schema\";s:10:\"\0*\0version\";s:5:\"1.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/nette/schema\";}s:11:\"nette/utils\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"nette/utils\";s:10:\"\0*\0version\";s:5:\"4.1.6\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/nette/utils\";}s:16:\"nikic/php-parser\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"nikic/php-parser\";s:10:\"\0*\0version\";s:5:\"5.9.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/nikic/php-parser\";}s:19:\"nunomaduro/termwind\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"nunomaduro/termwind\";s:10:\"\0*\0version\";s:5:\"2.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/nunomaduro/termwind\";}s:19:\"phpoption/phpoption\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"phpoption/phpoption\";s:10:\"\0*\0version\";s:6:\"1.10.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phpoption/phpoption\";}s:9:\"psr/clock\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:9:\"psr/clock\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/clock\";}s:13:\"psr/container\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"psr/container\";s:10:\"\0*\0version\";s:5:\"2.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/container\";}s:20:\"psr/event-dispatcher\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"psr/event-dispatcher\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/event-dispatcher\";}s:15:\"psr/http-client\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"psr/http-client\";s:10:\"\0*\0version\";s:5:\"1.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/http-client\";}s:16:\"psr/http-factory\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/http-factory\";s:10:\"\0*\0version\";s:5:\"1.1.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/http-factory\";}s:16:\"psr/http-message\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/http-message\";s:10:\"\0*\0version\";s:3:\"2.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/http-message\";}s:7:\"psr/log\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:7:\"psr/log\";s:10:\"\0*\0version\";s:5:\"3.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:52:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/log\";}s:16:\"psr/simple-cache\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"psr/simple-cache\";s:10:\"\0*\0version\";s:5:\"3.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psr/simple-cache\";}s:9:\"psy/psysh\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:9:\"psy/psysh\";s:10:\"\0*\0version\";s:7:\"0.12.24\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:54:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/psy/psysh\";}s:17:\"ramsey/collection\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"ramsey/collection\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/ramsey/collection\";}s:11:\"ramsey/uuid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"ramsey/uuid\";s:10:\"\0*\0version\";s:5:\"4.9.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/ramsey/uuid\";}s:13:\"symfony/clock\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"symfony/clock\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:58:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/clock\";}s:15:\"symfony/console\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/console\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/console\";}s:20:\"symfony/css-selector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"symfony/css-selector\";s:10:\"\0*\0version\";s:6:\"7.4.18\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/css-selector\";}s:29:\"symfony/deprecation-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"symfony/deprecation-contracts\";s:10:\"\0*\0version\";s:5:\"3.7.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:74:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/deprecation-contracts\";}s:21:\"symfony/error-handler\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/error-handler\";s:10:\"\0*\0version\";s:6:\"7.4.20\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/error-handler\";}s:24:\"symfony/event-dispatcher\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:24:\"symfony/event-dispatcher\";s:10:\"\0*\0version\";s:6:\"7.4.17\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:69:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/event-dispatcher\";}s:34:\"symfony/event-dispatcher-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:34:\"symfony/event-dispatcher-contracts\";s:10:\"\0*\0version\";s:5:\"3.7.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:79:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/event-dispatcher-contracts\";}s:14:\"symfony/finder\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/finder\";s:10:\"\0*\0version\";s:6:\"7.4.20\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/finder\";}s:23:\"symfony/http-foundation\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"symfony/http-foundation\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/http-foundation\";}s:19:\"symfony/http-kernel\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"symfony/http-kernel\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/http-kernel\";}s:14:\"symfony/mailer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/mailer\";s:10:\"\0*\0version\";s:6:\"7.4.19\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/mailer\";}s:12:\"symfony/mime\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"symfony/mime\";s:10:\"\0*\0version\";s:6:\"7.4.19\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/mime\";}s:22:\"symfony/polyfill-ctype\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-ctype\";s:10:\"\0*\0version\";s:6:\"1.37.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-ctype\";}s:30:\"symfony/polyfill-intl-grapheme\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:30:\"symfony/polyfill-intl-grapheme\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:75:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-intl-grapheme\";}s:25:\"symfony/polyfill-intl-idn\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/polyfill-intl-idn\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-intl-idn\";}s:32:\"symfony/polyfill-intl-normalizer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:32:\"symfony/polyfill-intl-normalizer\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:77:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-intl-normalizer\";}s:25:\"symfony/polyfill-mbstring\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/polyfill-mbstring\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-mbstring\";}s:22:\"symfony/polyfill-php80\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php80\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-php80\";}s:22:\"symfony/polyfill-php82\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php82\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-php82\";}s:22:\"symfony/polyfill-php83\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php83\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-php83\";}s:22:\"symfony/polyfill-php84\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php84\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-php84\";}s:22:\"symfony/polyfill-php85\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php85\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-php85\";}s:22:\"symfony/polyfill-php86\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"symfony/polyfill-php86\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-php86\";}s:21:\"symfony/polyfill-time\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/polyfill-time\";s:10:\"\0*\0version\";s:6:\"1.42.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-time\";}s:21:\"symfony/polyfill-uuid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"symfony/polyfill-uuid\";s:10:\"\0*\0version\";s:6:\"1.43.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/polyfill-uuid\";}s:15:\"symfony/process\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/process\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/process\";}s:15:\"symfony/routing\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"symfony/routing\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/routing\";}s:25:\"symfony/service-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"symfony/service-contracts\";s:10:\"\0*\0version\";s:5:\"3.7.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/service-contracts\";}s:14:\"symfony/string\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"symfony/string\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/string\";}s:19:\"symfony/translation\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"symfony/translation\";s:10:\"\0*\0version\";s:6:\"7.4.17\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/translation\";}s:29:\"symfony/translation-contracts\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:29:\"symfony/translation-contracts\";s:10:\"\0*\0version\";s:5:\"3.7.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:74:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/translation-contracts\";}s:11:\"symfony/uid\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"symfony/uid\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/uid\";}s:18:\"symfony/var-dumper\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"symfony/var-dumper\";s:10:\"\0*\0version\";s:6:\"7.4.21\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/var-dumper\";}s:33:\"tijsverkoyen/css-to-inline-styles\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:33:\"tijsverkoyen/css-to-inline-styles\";s:10:\"\0*\0version\";s:5:\"2.4.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:78:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/tijsverkoyen/css-to-inline-styles\";}s:16:\"vlucas/phpdotenv\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"vlucas/phpdotenv\";s:10:\"\0*\0version\";s:5:\"5.7.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/vlucas/phpdotenv\";}s:19:\"voku/portable-ascii\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"voku/portable-ascii\";s:10:\"\0*\0version\";s:5:\"2.1.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/voku/portable-ascii\";}s:15:\"composer/semver\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"composer/semver\";s:10:\"\0*\0version\";s:5:\"3.6.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/composer/semver\";}s:14:\"fakerphp/faker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"fakerphp/faker\";s:10:\"\0*\0version\";s:6:\"1.24.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^1.23\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/fakerphp/faker\";}s:11:\"filp/whoops\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"filp/whoops\";s:10:\"\0*\0version\";s:6:\"2.18.7\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/filp/whoops\";}s:21:\"hamcrest/hamcrest-php\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"hamcrest/hamcrest-php\";s:10:\"\0*\0version\";s:5:\"3.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/hamcrest/hamcrest-php\";}s:22:\"laravel/agent-detector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"laravel/agent-detector\";s:10:\"\0*\0version\";s:5:\"2.0.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/agent-detector\";}s:13:\"laravel/boost\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:13:\"laravel/boost\";s:10:\"\0*\0version\";s:6:\"2.10.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^2.10\";s:7:\"\0*\0path\";s:58:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/boost\";}s:11:\"laravel/mcp\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"laravel/mcp\";s:10:\"\0*\0version\";s:5:\"1.1.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:56:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/mcp\";}s:12:\"laravel/pail\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"laravel/pail\";s:10:\"\0*\0version\";s:5:\"1.2.7\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^1.2.5\";s:7:\"\0*\0path\";s:57:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/pail\";}s:11:\"laravel/pao\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"laravel/pao\";s:10:\"\0*\0version\";s:5:\"1.1.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^1.0.6\";s:7:\"\0*\0path\";s:56:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/pao\";}s:12:\"laravel/pint\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"laravel/pint\";s:10:\"\0*\0version\";s:6:\"1.32.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:5:\"^1.27\";s:7:\"\0*\0path\";s:57:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/pint\";}s:14:\"laravel/roster\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"laravel/roster\";s:10:\"\0*\0version\";s:5:\"1.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/laravel/roster\";}s:15:\"mockery/mockery\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"mockery/mockery\";s:10:\"\0*\0version\";s:6:\"1.6.15\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^1.6\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/mockery/mockery\";}s:17:\"myclabs/deep-copy\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"myclabs/deep-copy\";s:10:\"\0*\0version\";s:6:\"1.14.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/myclabs/deep-copy\";}s:20:\"nunomaduro/collision\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"nunomaduro/collision\";s:10:\"\0*\0version\";s:5:\"8.9.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^8.6\";s:7:\"\0*\0path\";s:65:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/nunomaduro/collision\";}s:16:\"phar-io/manifest\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:16:\"phar-io/manifest\";s:10:\"\0*\0version\";s:5:\"2.0.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:61:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phar-io/manifest\";}s:15:\"phar-io/version\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"phar-io/version\";s:10:\"\0*\0version\";s:5:\"3.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phar-io/version\";}s:25:\"phpunit/php-code-coverage\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-code-coverage\";s:10:\"\0*\0version\";s:6:\"12.5.8\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phpunit/php-code-coverage\";}s:25:\"phpunit/php-file-iterator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-file-iterator\";s:10:\"\0*\0version\";s:5:\"6.0.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phpunit/php-file-iterator\";}s:19:\"phpunit/php-invoker\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"phpunit/php-invoker\";s:10:\"\0*\0version\";s:5:\"6.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:64:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phpunit/php-invoker\";}s:25:\"phpunit/php-text-template\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:25:\"phpunit/php-text-template\";s:10:\"\0*\0version\";s:5:\"5.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:70:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phpunit/php-text-template\";}s:17:\"phpunit/php-timer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"phpunit/php-timer\";s:10:\"\0*\0version\";s:5:\"8.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phpunit/php-timer\";}s:15:\"phpunit/phpunit\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:15:\"phpunit/phpunit\";s:10:\"\0*\0version\";s:7:\"12.5.40\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:8:\"^12.5.12\";s:7:\"\0*\0path\";s:60:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/phpunit/phpunit\";}s:20:\"sebastian/cli-parser\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/cli-parser\";s:10:\"\0*\0version\";s:5:\"4.2.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/cli-parser\";}s:20:\"sebastian/comparator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/comparator\";s:10:\"\0*\0version\";s:5:\"7.1.8\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/comparator\";}s:20:\"sebastian/complexity\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:20:\"sebastian/complexity\";s:10:\"\0*\0version\";s:5:\"5.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:65:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/complexity\";}s:14:\"sebastian/diff\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"sebastian/diff\";s:10:\"\0*\0version\";s:5:\"7.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/diff\";}s:21:\"sebastian/environment\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:21:\"sebastian/environment\";s:10:\"\0*\0version\";s:5:\"8.1.2\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:66:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/environment\";}s:18:\"sebastian/exporter\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"sebastian/exporter\";s:10:\"\0*\0version\";s:5:\"7.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:63:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/exporter\";}s:22:\"sebastian/global-state\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:22:\"sebastian/global-state\";s:10:\"\0*\0version\";s:5:\"8.0.3\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:67:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/global-state\";}s:23:\"sebastian/lines-of-code\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:23:\"sebastian/lines-of-code\";s:10:\"\0*\0version\";s:5:\"4.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:68:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/lines-of-code\";}s:27:\"sebastian/object-enumerator\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"sebastian/object-enumerator\";s:10:\"\0*\0version\";s:5:\"7.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:72:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/object-enumerator\";}s:26:\"sebastian/object-reflector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:26:\"sebastian/object-reflector\";s:10:\"\0*\0version\";s:5:\"5.0.0\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:71:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/object-reflector\";}s:27:\"sebastian/recursion-context\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:27:\"sebastian/recursion-context\";s:10:\"\0*\0version\";s:5:\"7.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:72:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/recursion-context\";}s:14:\"sebastian/type\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:14:\"sebastian/type\";s:10:\"\0*\0version\";s:5:\"6.0.4\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:59:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/type\";}s:17:\"sebastian/version\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"sebastian/version\";s:10:\"\0*\0version\";s:5:\"6.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/sebastian/version\";}s:28:\"staabm/side-effects-detector\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:28:\"staabm/side-effects-detector\";s:10:\"\0*\0version\";s:5:\"1.0.5\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:73:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/staabm/side-effects-detector\";}s:12:\"symfony/yaml\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"symfony/yaml\";s:10:\"\0*\0version\";s:6:\"7.4.23\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:57:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/symfony/yaml\";}s:17:\"theseer/tokenizer\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"theseer/tokenizer\";s:10:\"\0*\0version\";s:5:\"2.0.1\";s:9:\"\0*\0source\";r:8;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:0;s:13:\"\0*\0constraint\";s:0:\"\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/vendor/theseer/tokenizer\";}}s:11:\"\0*\0packages\";O:32:\"Laravel\\Roster\\PackageCollection\":2:{s:8:\"\0*\0items\";a:116:{i:0;r:5;i:1;r:13;i:2;r:21;i:3;r:29;i:4;r:37;i:5;r:45;i:6;r:53;i:7;r:61;i:8;r:69;i:9;r:77;i:10;r:85;i:11;r:93;i:12;r:101;i:13;r:109;i:14;r:117;i:15;r:125;i:16;r:133;i:17;r:141;i:18;r:149;i:19;r:157;i:20;r:165;i:21;r:173;i:22;r:181;i:23;r:189;i:24;r:197;i:25;r:205;i:26;r:213;i:27;r:221;i:28;r:229;i:29;r:237;i:30;r:245;i:31;r:253;i:32;r:261;i:33;r:269;i:34;r:277;i:35;r:285;i:36;r:293;i:37;r:301;i:38;r:309;i:39;r:317;i:40;r:325;i:41;r:333;i:42;r:341;i:43;r:349;i:44;r:357;i:45;r:365;i:46;r:373;i:47;r:381;i:48;r:389;i:49;r:397;i:50;r:405;i:51;r:413;i:52;r:421;i:53;r:429;i:54;r:437;i:55;r:445;i:56;r:453;i:57;r:461;i:58;r:469;i:59;r:477;i:60;r:485;i:61;r:493;i:62;r:501;i:63;r:509;i:64;r:517;i:65;r:525;i:66;r:533;i:67;r:541;i:68;r:549;i:69;r:557;i:70;r:565;i:71;r:573;i:72;r:581;i:73;r:589;i:74;r:597;i:75;r:605;i:76;r:613;i:77;r:621;i:78;r:629;i:79;r:637;i:80;r:645;i:81;r:653;i:82;r:661;i:83;r:669;i:84;r:677;i:85;r:685;i:86;r:693;i:87;r:701;i:88;r:709;i:89;r:717;i:90;r:725;i:91;r:733;i:92;r:741;i:93;r:749;i:94;r:757;i:95;r:765;i:96;r:773;i:97;r:781;i:98;r:789;i:99;r:797;i:100;r:805;i:101;r:813;i:102;r:821;i:103;r:829;i:104;r:837;i:105;r:845;i:106;r:853;i:107;r:861;i:108;r:869;i:109;r:877;i:110;r:885;i:111;r:893;i:112;r:901;i:113;r:909;i:114;r:917;i:115;r:925;}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}}s:2:\"js\";O:37:\"Laravel\\Roster\\Ecosystems\\JsEcosystem\":3:{s:9:\"\0*\0byName\";a:6:{s:17:\"@tailwindcss/vite\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:17:\"@tailwindcss/vite\";s:10:\"\0*\0version\";s:5:\"4.0.0\";s:9:\"\0*\0source\";E:38:\"Laravel\\Roster\\Enums\\PackageSource:Npm\";s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^4.0.0\";s:7:\"\0*\0path\";s:68:\"/home/ejeb/Downloads/CIMAT E-learning/node_modules/@tailwindcss/vite\";}s:12:\"concurrently\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:12:\"concurrently\";s:10:\"\0*\0version\";s:6:\"10.0.3\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:7:\"^10.0.3\";s:7:\"\0*\0path\";s:63:\"/home/ejeb/Downloads/CIMAT E-learning/node_modules/concurrently\";}s:19:\"laravel-vite-plugin\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:19:\"laravel-vite-plugin\";s:10:\"\0*\0version\";s:3:\"3.1\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:4:\"^3.1\";s:7:\"\0*\0path\";s:70:\"/home/ejeb/Downloads/CIMAT E-learning/node_modules/laravel-vite-plugin\";}s:11:\"tailwindcss\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:11:\"tailwindcss\";s:10:\"\0*\0version\";s:5:\"4.0.0\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^4.0.0\";s:7:\"\0*\0path\";s:62:\"/home/ejeb/Downloads/CIMAT E-learning/node_modules/tailwindcss\";}s:4:\"vite\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:4:\"vite\";s:10:\"\0*\0version\";s:5:\"8.0.0\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:1;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^8.0.0\";s:7:\"\0*\0path\";s:55:\"/home/ejeb/Downloads/CIMAT E-learning/node_modules/vite\";}s:18:\"@laravel/multiplex\";O:22:\"Laravel\\Roster\\Package\":7:{s:7:\"\0*\0name\";s:18:\"@laravel/multiplex\";s:10:\"\0*\0version\";s:5:\"0.4.1\";s:9:\"\0*\0source\";r:1057;s:6:\"\0*\0dev\";b:0;s:9:\"\0*\0direct\";b:1;s:13:\"\0*\0constraint\";s:6:\"^0.4.1\";s:7:\"\0*\0path\";s:69:\"/home/ejeb/Downloads/CIMAT E-learning/node_modules/@laravel/multiplex\";}}s:11:\"\0*\0packages\";O:32:\"Laravel\\Roster\\PackageCollection\":2:{s:8:\"\0*\0items\";a:6:{i:0;r:1054;i:1;r:1062;i:2;r:1070;i:3;r:1078;i:4;r:1086;i:5;r:1094;}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}s:17:\"\0*\0packageManager\";N;}s:6:\"stacks\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:1:{i:0;E:32:\"Laravel\\Roster\\Enums\\Stack:Blade\";}}s:21:\"browserTestFrameworks\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}s:9:\"frontends\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:0:{}}s:6:\"agents\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:2:{i:0;E:37:\"Laravel\\Roster\\Enums\\Agent:ClaudeCode\";i:1;E:32:\"Laravel\\Roster\\Enums\\Agent:Codex\";}}s:7:\"editors\";O:30:\"Laravel\\Roster\\Support\\EnumSet\":1:{s:8:\"\0*\0cases\";a:1:{i:0;E:31:\"Laravel\\Roster\\Enums\\Editor:Zed\";}}}',1797884878);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `corrections`
--

DROP TABLE IF EXISTS `corrections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `corrections` (
  `CodeCorrection` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `Note` decimal(5,2) NOT NULL,
  `Commentaire` text DEFAULT NULL,
  `CodeRendu` bigint(20) unsigned NOT NULL,
  `MatProf` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `MatAdmin` bigint(20) unsigned DEFAULT NULL,
  `user_type` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`CodeCorrection`),
  UNIQUE KEY `corrections_coderendu_unique` (`CodeRendu`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `corrections`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `corrections` WRITE;
/*!40000 ALTER TABLE `corrections` DISABLE KEYS */;
INSERT INTO `corrections` VALUES
(1,16.00,'Bon travail.',1,1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,NULL,'administrateur'),
(2,12.00,'À approfondir.',2,1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,NULL,'administrateur'),
(3,19.00,'Bon travail.',3,NULL,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,1,'administrateur'),
(4,11.00,'À approfondir.',5,1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,NULL,'administrateur'),
(5,18.00,'Bon travail.',6,4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,NULL,'administrateur'),
(6,14.00,'Bon travail.',7,NULL,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,1,'administrateur'),
(7,17.00,'Bon travail.',9,4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,NULL,'administrateur'),
(8,13.00,'À approfondir.',10,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(9,9.00,'À approfondir.',11,NULL,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,1,'administrateur'),
(10,12.00,'À approfondir.',13,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(11,19.00,'Bon travail.',14,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(12,15.00,'Bon travail.',15,NULL,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,1,'administrateur'),
(13,18.00,'Bon travail.',17,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(14,14.00,'Bon travail.',18,2,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(15,10.00,'À approfondir.',19,NULL,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,1,'administrateur'),
(16,13.00,'À approfondir.',21,2,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(17,9.00,'À approfondir.',22,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(18,16.00,'Bon travail.',23,NULL,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,1,'administrateur'),
(19,19.00,'Bon travail.',25,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(20,15.00,'Bon travail.',26,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(21,11.00,'À approfondir.',27,NULL,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,1,'administrateur'),
(22,14.00,'Bon travail.',29,1,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(23,10.00,'À approfondir.',30,2,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,NULL,'administrateur'),
(24,17.00,'Bon travail.',31,NULL,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,1,'administrateur'),
(25,9.00,'À approfondir.',33,2,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,NULL,'administrateur'),
(26,16.00,'Bon travail.',34,1,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,NULL,'administrateur'),
(27,12.00,'À approfondir.',35,NULL,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,1,'administrateur'),
(28,9.00,'Très mauvais',16,1,'2026-12-20 19:38:22','2026-12-20 19:38:22',1,NULL,'administrateur'),
(29,19.00,'parfait',28,1,'2026-12-20 19:38:48','2026-12-20 19:38:48',1,NULL,'administrateur'),
(30,11.00,NULL,32,2,'2026-12-20 19:46:23','2026-12-20 19:46:23',1,NULL,'administrateur'),
(31,7.00,NULL,36,2,'2026-12-20 19:46:30','2026-12-20 19:46:30',1,NULL,'administrateur'),
(32,6.00,NULL,20,2,'2026-12-20 19:46:42','2026-12-20 19:46:42',1,NULL,'administrateur'),
(33,9.00,NULL,24,2,'2026-12-20 19:46:56','2026-12-20 19:46:56',1,NULL,'administrateur'),
(34,11.00,NULL,4,1,'2026-12-21 16:03:50','2026-12-21 16:03:50',1,NULL,'administrateur');
/*!40000 ALTER TABLE `corrections` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `cours`
--

DROP TABLE IF EXISTS `cours`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cours` (
  `IdCours` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `TitreCours` varchar(255) NOT NULL,
  `DescCours` text DEFAULT NULL,
  `TypeCours` varchar(255) NOT NULL,
  `FichierCours` varchar(255) DEFAULT NULL,
  `UrlCours` varchar(255) DEFAULT NULL,
  `IdMod` bigint(20) unsigned NOT NULL,
  `MatProf` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `user_type` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`IdCours`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cours`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cours` WRITE;
/*!40000 ALTER TABLE `cours` DISABLE KEYS */;
INSERT INTO `cours` VALUES
(1,'Anglais aéronautique : le vocabulaire de l’aéroport','Les mots essentiels de l’enregistrement à l’embarquement.','pdf','courses/pdf/3KOTyhfMgsxc3buncDkPwgN9OwSzv75SZcP6ok6s.pdf',NULL,1,1,'2026-12-13 23:18:23','2026-12-13 23:18:23',1,'administrateur'),
(2,'Accueillir un passager en anglais','Formules d’accueil et d’orientation.','video',NULL,'https://www.youtube.com/watch?v=aqz-KE-bpKQ',1,1,'2026-12-13 23:18:23','2026-12-13 23:18:23',1,'administrateur'),
(3,'Traitement de texte : mise en forme','Styles, tableaux et sommaire.','pdf','courses/pdf/bOfhvXUuIWa9ruXt5KajTwyrKIWasfXGj8uDieSf.pdf',NULL,2,2,'2026-12-13 23:18:23','2026-12-13 23:18:23',1,'administrateur'),
(4,'Tableur : les formules de base','Somme, moyenne et conditions.','video',NULL,'https://www.youtube.com/watch?v=aqz-KE-bpKQ',2,2,'2026-12-13 23:18:23','2026-12-13 23:18:23',1,'administrateur'),
(5,'Lecture d’un billet électronique','Coupons, statuts et validité.','pdf','courses/pdf/MBjECC4sNXgUpKCewKrT5DMxtAyg0Ic3j2Nxhc4k.pdf',NULL,3,3,'2026-12-13 23:18:23','2026-12-13 23:18:23',1,'administrateur'),
(6,'Réservation et émission','Du dossier passager au billet.','video',NULL,'https://www.youtube.com/watch?v=aqz-KE-bpKQ',3,3,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(7,'Sécurité et sûreté en cabine','Contrôles avant le vol et procédures.','pdf','courses/pdf/Z3ksDEeGpyrN3b63uoPO8h6xjGdcezigAl64PgTo.pdf',NULL,4,4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(8,'La démonstration de sécurité','Gestes et annonces en cabine.','video',NULL,'https://www.youtube.com/watch?v=aqz-KE-bpKQ',4,4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(9,'Bases de la tarification aérienne','Tarif de base, taxes et surcharges.','pdf','courses/pdf/agcyaxjVHbtkMifsHwF0lyC5Hq3QkPtp8wQRh9zx.pdf',NULL,6,5,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(10,'Les classes de réservation','Conditions tarifaires associées.','video',NULL,'https://www.youtube.com/watch?v=aqz-KE-bpKQ',6,5,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur');
/*!40000 ALTER TABLE `cours` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `cours_groupe`
--

DROP TABLE IF EXISTS `cours_groupe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cours_groupe` (
  `IdCours` bigint(20) unsigned NOT NULL,
  `IdGroupe` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`IdCours`,`IdGroupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cours_groupe`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cours_groupe` WRITE;
/*!40000 ALTER TABLE `cours_groupe` DISABLE KEYS */;
INSERT INTO `cours_groupe` VALUES
(1,1),
(1,2),
(1,3),
(2,1),
(2,2),
(2,3),
(3,2),
(3,3),
(4,2),
(4,3),
(5,2),
(6,2),
(7,1),
(8,1),
(9,3),
(10,3);
/*!40000 ALTER TABLE `cours_groupe` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `etudiant_groupe`
--

DROP TABLE IF EXISTS `etudiant_groupe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `etudiant_groupe` (
  `MatEtud` bigint(20) unsigned NOT NULL,
  `IdGroupe` bigint(20) unsigned NOT NULL,
  `DateDebut` date NOT NULL,
  `DateFin` date DEFAULT NULL,
  `Moyenne` decimal(5,2) DEFAULT NULL,
  `Resultat` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`MatEtud`,`IdGroupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `etudiant_groupe`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `etudiant_groupe` WRITE;
/*!40000 ALTER TABLE `etudiant_groupe` DISABLE KEYS */;
INSERT INTO `etudiant_groupe` VALUES
(1,1,'2026-12-13',NULL,NULL,NULL),
(2,1,'2026-12-13',NULL,NULL,NULL),
(3,1,'2026-12-13',NULL,NULL,NULL),
(4,1,'2026-12-13',NULL,NULL,NULL),
(5,1,'2026-12-13',NULL,NULL,NULL),
(6,1,'2026-12-13',NULL,NULL,NULL),
(7,2,'2026-12-13',NULL,6.57,'echoue'),
(8,2,'2026-12-13',NULL,5.86,'echoue'),
(9,1,'2026-12-14',NULL,NULL,NULL),
(9,2,'2026-12-14','2026-12-14',NULL,NULL),
(10,2,'2026-12-13',NULL,4.86,'echoue'),
(11,2,'2026-12-13',NULL,0.00,'echoue'),
(12,2,'2026-12-13',NULL,0.00,'echoue'),
(13,3,'2026-12-13',NULL,NULL,NULL),
(14,3,'2026-12-13',NULL,NULL,NULL),
(15,3,'2026-12-13',NULL,NULL,NULL),
(16,3,'2026-12-13',NULL,NULL,NULL),
(17,3,'2026-12-14',NULL,NULL,NULL),
(18,3,'2026-12-13',NULL,NULL,NULL),
(19,3,'2026-12-14',NULL,NULL,NULL),
(21,5,'2026-12-14',NULL,NULL,NULL),
(34,3,'2026-12-21',NULL,NULL,NULL);
/*!40000 ALTER TABLE `etudiant_groupe` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `etudiants`
--

DROP TABLE IF EXISTS `etudiants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `etudiants` (
  `MatEtud` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `NomEtud` varchar(255) NOT NULL,
  `PrenomEtud` varchar(255) NOT NULL,
  `EmailEtud` varchar(255) NOT NULL,
  `TelEtud` varchar(255) DEFAULT NULL,
  `MdpEtud` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `IdForm` bigint(20) unsigned DEFAULT NULL,
  `SessionInscription` varchar(7) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `user_type` varchar(20) DEFAULT NULL,
  `DerniereConnexion` datetime DEFAULT NULL,
  PRIMARY KEY (`MatEtud`),
  UNIQUE KEY `etudiants_emailetud_unique` (`EmailEtud`),
  KEY `etudiants_idform_foreign` (`IdForm`),
  CONSTRAINT `etudiants_idform_foreign` FOREIGN KEY (`IdForm`) REFERENCES `formations` (`IdForm`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `etudiants`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `etudiants` WRITE;
/*!40000 ALTER TABLE `etudiants` DISABLE KEYS */;
INSERT INTO `etudiants` VALUES
(1,'Bamba','Aïcha','etudiant1@example.test','+225 01 00 00 00 01','$2y$12$EgWCXb6476rZEH9KNn.vDeo4IiaZV5mJfK076enLJSOsYklzmFLd.','2026-12-13 23:18:19','2026-12-13 23:18:19',1,1,'2026-12',NULL,'administrateur',NULL),
(2,'Ouattara','Yannick','etudiant2@example.test','+225 01 00 00 00 02','$2y$12$DcP8DEEJcNpGwcySiRQNnOfttwVHMYcednECYqZm/t5l4aoELNauq','2026-12-13 23:18:19','2026-12-13 23:18:19',1,1,'2026-12',NULL,'administrateur',NULL),
(3,'N’Guessan','Prisca','etudiant3@example.test','+225 01 00 00 00 03','$2y$12$ZYgqrZcc9UYMMKPkslIfDu0DyAUvN43t3jcfQrmwrqAIjizQh213C','2026-12-13 23:18:19','2026-12-13 23:18:19',1,1,'2026-12',NULL,'administrateur',NULL),
(4,'Diabaté','Moussa','etudiant4@example.test','+225 01 00 00 00 04','$2y$12$V8kZwj7fmwxz2l8Iz//R/eUlLwAtY/CxIi6MQNJuWle.G2IAReTCa','2026-12-13 23:18:20','2026-12-13 23:18:20',1,1,'2026-12',NULL,'administrateur',NULL),
(5,'Aka','Estelle','etudiant5@example.test','+225 01 00 00 00 05','$2y$12$ewnXnA7JER5jaczqv8nCpuMfwv2pEb9doHcKMjLGKoReODhedkbO2','2026-12-13 23:18:20','2026-12-13 23:18:20',1,1,'2026-12',NULL,'administrateur',NULL),
(6,'Fofana','Junior','etudiant6@example.test','+225 01 00 00 00 06','$2y$12$H0tLyrLU347PhlojTSiGW.diJLEy.dqdgvO1OXa/XMWkL2/VZ8tUe','2026-12-13 23:18:20','2026-12-13 23:18:20',1,1,'2026-12',NULL,'administrateur',NULL),
(7,'Sangaré','Awa','etudiant7@example.test','+225 01 00 00 00 07','$2y$12$iyjWGpNSbgST69l4ysGPj.j6tAtBlUS9dpH3UHX9cunilulwaArp.','2026-12-13 23:18:20','2026-12-13 23:18:20',1,2,'2026-12',NULL,'administrateur',NULL),
(8,'Kouassi','Franck','etudiant8@example.test','+225 01 00 00 00 08','$2y$12$6.LsYgjypWZdqwg7Br54j.hAAROh9tUdUlJIb9CJ0UrWCN6C2ptHm','2026-12-13 23:18:21','2026-12-13 23:18:21',1,2,'2026-12',NULL,'administrateur',NULL),
(9,'Touré','Nadia','etudiant9@example.test','+225 01 00 00 00 09','$2y$12$lYgiBwtM.ZE55sXiMoUCRu1Ly4tUTdXCmfqdKuGLB8Gl8lXf7efqe','2026-12-13 23:18:21','2026-12-14 07:42:53',1,1,'2026-12',NULL,'administrateur',NULL),
(10,'Gnagne','Hervé','etudiant10@example.test','+225 01 00 00 00 10','$2y$12$gL2NVTSWTebAX5LFMwGHquY8eE49UB35/rbElyAl0exlqF3oJAi0m','2026-12-13 23:18:21','2026-12-13 23:18:21',1,2,'2026-12',NULL,'administrateur',NULL),
(11,'Cissé','Salimata','etudiant11@example.test','+225 01 00 00 00 11','$2y$12$put2vr5UjLZXXMH4NrznJe0bHzCafcOCUvxwbKODk0J2TyaLj44He','2026-12-13 23:18:21','2026-12-13 23:18:21',1,2,'2026-12',NULL,'administrateur',NULL),
(12,'Assi','Christian','etudiant12@example.test','+225 01 00 00 00 12','$2y$12$146srdKfS6nU.InlltqdW.pbSG7k/Z8jrsq8HFvx6eom2GbGkSzda','2026-12-13 23:18:22','2026-12-13 23:18:22',1,2,'2026-12',NULL,'administrateur',NULL),
(13,'Doumbia','Kader','etudiant13@example.test','+225 01 00 00 00 13','$2y$12$RWrbq8wLODiHyate/iXERedppe6bhQzFNyFdEo6EGh/2ds1oiWona','2026-12-13 23:18:22','2026-12-13 23:18:22',1,3,'2026-12',NULL,'administrateur',NULL),
(14,'Ehui','Grâce','etudiant14@example.test','+225 01 00 00 00 14','$2y$12$uMd2kRBa7AAUPbjyjKekyOXKc6Oa.thE1ghk5XJXLxQ6PBkG0WWhe','2026-12-13 23:18:22','2026-12-13 23:18:22',1,3,'2026-12',NULL,'administrateur',NULL),
(15,'Konaté','Ibrahim','etudiant15@example.test','+225 01 00 00 00 15','$2y$12$R5XOge6sGkWQtYl60FE.9ulec0SXxAWDhF8KfUzSUwQIZXlqQveMC','2026-12-13 23:18:22','2026-12-13 23:18:22',1,3,'2026-12',NULL,'administrateur',NULL),
(16,'Brou','Larissa','etudiant16@example.test','+225 01 00 00 00 16','$2y$12$0ZZbwy9.972WyYO9YT5cheV3h5u3oXiQXCe3Hf2IxRrJST24QUuA.','2026-12-13 23:18:23','2026-12-13 23:18:23',1,3,'2026-12',NULL,'administrateur',NULL),
(17,'Zadi','Olivier','etudiant17@example.test','+225 01 00 00 00 17','$2y$12$tnSzo2O3DkhQJyly/FdecuodI8mVhjryfseKSxcixcTJWTY02I4OW','2026-12-13 23:18:23','2026-12-13 23:18:23',1,3,'2026-12',NULL,'administrateur',NULL),
(18,'Méité','Rokia','etudiant18@example.test','+225 01 00 00 00 18','$2y$12$DI98bdhgf3QWHOvJgrkwvOMRF3uomwTixB76gg8lwp0pQgZWh4epm','2026-12-13 23:18:23','2026-12-13 23:18:23',1,3,'2026-12',NULL,'administrateur',NULL),
(19,'xcv','kjh','nik@gmail.com','987654','$2y$12$ncSghzGDGKbstnD20I/KgeJanxrdbSmLlhA8onoeM2LCPmwYWy.XG','2026-12-14 07:07:24','2026-12-14 07:08:01',1,3,'2026-12',NULL,'administrateur',NULL),
(20,'xnld','bqako','nj@gmail.com',NULL,'$2y$12$yAeXDb2c2V4TkrhSYxGva.2mNKt1kZZM5W99gVta9kRYxxOJgb.H6','2026-12-14 07:11:21','2026-12-14 13:03:39',1,2,'2026-12',NULL,'administrateur',NULL),
(21,'kj','cv','g@gmail.com',NULL,'$2y$12$Lo22lRwel22Y9bYgnpf92OEev2u0tSBWdG9h5Lblq0mmkyapwHAJu','2026-12-14 10:42:54','2026-12-14 10:42:54',1,2,'2026-12',NULL,'administrateur',NULL),
(22,'Kouassi','Aya','etudiant.dec1@example.test','+225 07 00 01 01 01','$2y$12$C4NJcL44WcIkmp3eS3Yd7u2APd.6b3bv0sif/IjAguRlOmdCZGSLa','2026-12-18 10:10:35','2026-12-18 10:10:35',1,1,'2026-12',NULL,'administrateur',NULL),
(23,'Traoré','Moussa','etudiant.dec2@example.test','+225 07 00 01 02 02','$2y$12$s2JckUwKE7ZM13ot1PCEGOx49713PRak3FSr3hAMzZOiNzTSGkGFe','2026-12-18 10:10:35','2026-12-18 10:10:35',1,2,'2026-12',NULL,'administrateur',NULL),
(24,'Koné','Fatou','etudiant.dec3@example.test','+225 07 00 01 03 03','$2y$12$QufbrLt7TWRlA9KrKMF5lO1O.sAj/k.ywwIExhLU1Fn4oNO66/mGC','2026-12-18 10:10:36','2026-12-18 10:10:36',1,3,'2026-12',NULL,'administrateur',NULL),
(25,'Yao','Serge','etudiant.dec4@example.test','+225 07 00 01 04 04','$2y$12$67xoSCtzBJeEhDOKBhyuc.7m9HgFJrKZm3geyHNU.iR8ZMwycEDu6','2026-12-18 10:10:37','2026-12-18 10:10:37',1,1,'2026-12',NULL,'administrateur',NULL),
(26,'Bamba','Awa','etudiant.dec5@example.test','+225 07 00 01 05 05','$2y$12$Vre.lgHnlJWmCDczmrgj0eV8xIHMBAFE/l9nb/N/m.ut/8MnRpWtO','2026-12-18 10:10:38','2026-12-18 10:10:38',1,2,'2026-12',NULL,'administrateur',NULL),
(27,'Coulibaly','Ibrahim','etudiant.dec6@example.test','+225 07 00 01 06 06','$2y$12$.Jcn/5ylIlcv4miLgg4TFO/9REUFGY0WxWFyRXydBLSC6wTrutQIW','2026-12-18 10:10:39','2026-12-18 10:10:39',1,3,'2026-12',NULL,'administrateur',NULL),
(28,'N’Guessan','Marie','etudiant.dec7@example.test','+225 07 00 01 07 07','$2y$12$2yVOy1SRs1ItHaHQhzAN7uBoQ27J34wPMNrWbKcgK9/an.EkUdqbi','2026-12-18 10:10:39','2026-12-18 10:10:39',1,1,'2026-12',NULL,'administrateur',NULL),
(29,'Diabaté','Salif','etudiant.dec8@example.test','+225 07 00 01 08 08','$2y$12$AIcQX/YFy7qt.WiP5fQBIOjgDdyNy5jxbXEMKP34QT4KNgVSxjIQ.','2026-12-18 10:10:40','2026-12-18 10:10:40',1,2,'2026-12',NULL,'administrateur',NULL),
(30,'Ouattara','Nadia','etudiant.dec9@example.test','+225 07 00 01 09 09','$2y$12$Rhyfcp3opInVo36iZZvawOrjLvTuw4Wbx.0d28uY0TKchChP6/jQW','2026-12-18 10:10:41','2026-12-18 10:10:41',1,3,'2026-12',NULL,'administrateur',NULL),
(31,'Soro','Kévin','etudiant.dec10@example.test','+225 07 00 01 10 10','$2y$12$Opqj3ei8XXeI7aP2mp9feuVOQr2kuwCQX0QmCbXz27dsLO4myOFGq','2026-12-18 10:10:42','2026-12-18 10:10:42',1,1,'2026-12',NULL,'administrateur',NULL),
(32,'Touré','Mariam','etudiant.dec11@example.test','+225 07 00 01 11 11','$2y$12$fMzFXMScCXFKF3WbXAX1weS2UsOgTr1uQ2hXiGwXOz/v8XLl7bQbS','2026-12-18 10:10:43','2026-12-18 10:10:43',1,2,'2026-12',NULL,'administrateur',NULL),
(33,'Gnagne','Patrick','etudiant.dec12@example.test','+225 07 00 01 12 12','$2y$12$w8eAjScI1o/Z0vaUWT4TPuZVB9LmF6zDzRhGCszjYxGcdr.0fv4MS','2026-12-18 10:10:44','2026-12-18 10:10:44',1,3,'2026-12',NULL,'administrateur',NULL),
(34,'xyz','zz','xyz@gmail.com',NULL,'$2y$12$egwiQBbT1hSLyX9ey5uuqOYqv9EGqBR21Hg9fhQ.9ssg9dW8Sp72m','2026-12-21 19:43:23','2026-12-21 19:45:48',1,3,'2027-03',NULL,'administrateur',NULL);
/*!40000 ALTER TABLE `etudiants` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `evaluations`
--

DROP TABLE IF EXISTS `evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluations` (
  `CodeEval` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `TitreEval` varchar(255) NOT NULL,
  `TypeEval` varchar(255) NOT NULL,
  `Instructions` text DEFAULT NULL,
  `FichierEval` varchar(255) DEFAULT NULL,
  `MatProf` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `IdGroupe` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `IdMod` bigint(20) unsigned DEFAULT NULL,
  `FichierCorrection` varchar(255) DEFAULT NULL,
  `DateEcheance` datetime DEFAULT NULL,
  `user_type` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`CodeEval`),
  KEY `evaluations_idgroupe_foreign` (`IdGroupe`),
  KEY `evaluations_idmod_foreign` (`IdMod`),
  CONSTRAINT `evaluations_idgroupe_foreign` FOREIGN KEY (`IdGroupe`) REFERENCES `groupes` (`IdGroupe`),
  CONSTRAINT `evaluations_idmod_foreign` FOREIGN KEY (`IdMod`) REFERENCES `modules` (`IdMod`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evaluations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `evaluations` WRITE;
/*!40000 ALTER TABLE `evaluations` DISABLE KEYS */;
INSERT INTO `evaluations` VALUES
(1,'Exercice de Anglais – Groupe PNC','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/GHrDBa5C7dYQBegTzmuQ6jIbGMou7wM7J7FfrSuT.pdf',1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,1,1,'corrections/BobQjYQ2KLlEOGTVhC4oa0qB6TYoBImBIGieVUqK.pdf',NULL,'administrateur'),
(2,'Devoir de Anglais – Groupe PNC','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/xlNri1CZWsN10ZjVjLev4zit0QZCqUePjEhavmzb.pdf',1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,1,1,NULL,NULL,'administrateur'),
(3,'Exercice de PNC – Groupe PNC','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/xhAeLJxM5iQaGz2JGYnXxPjE0AueplqtcHwcZQ2t.pdf',4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,1,4,'corrections/dN9AlQMQl7LVyZn8bZkpEWPUK5rxmedVoGa9flhJ.pdf',NULL,'administrateur'),
(4,'Devoir de PNC – Groupe PNC','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/tWGlKViMGJUvM0GSAcSNrnckzx1rvzxW4lA29MG3.pdf',4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,1,4,NULL,NULL,'administrateur'),
(5,'Exercice de Anglais – Groupe Billetterie','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/cLcor7z5pDkJsacYfDWfB6NDI0nOVP1Gv578vl3x.pdf',1,'2026-12-13 23:18:24','2026-12-13 23:18:24',2,1,1,'corrections/UNMytHr4TKvBmb0b2XkOErZsa3zN3Xkda9e6ODCl.pdf',NULL,'administrateur'),
(6,'Devoir de Anglais – Groupe Billetterie','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/bRgJDG6DkEk11U8G72J87v0tSEOuBrq3tBsto0SU.pdf',1,'2026-12-13 23:18:24','2026-12-13 23:18:24',2,1,1,NULL,NULL,'administrateur'),
(7,'Exercice de Informatique – Groupe Billetterie','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/E2lVsJAqSqjoDKruEubzDwlpxdeVw1DxlQQxcJHQ.pdf',2,'2026-12-13 23:18:24','2026-12-13 23:18:24',2,1,2,'corrections/yyiikrmfvEqaUvfQnasFcBVQoc9V0HjHmYkpf2Q8.pdf',NULL,'administrateur'),
(8,'Devoir de Informatique – Groupe Billetterie','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/V87w3DQ0V5UkeUeJ0aBZa1PA6JJb2kRYpU80S5Fd.pdf',2,'2026-12-13 23:18:24','2026-12-13 23:18:24',2,1,2,NULL,NULL,'administrateur'),
(9,'Exercice de Billetterie – Groupe Billetterie','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/Ve2EdrR1pH5Rgo3W5eMKShcjWaAJ6ajg5zuvfn47.pdf',3,'2026-12-13 23:18:24','2026-12-13 23:18:24',2,1,3,'corrections/hmbYssnI0qsIY00916DTp8dCN9FMUZuse30DmsWi.pdf',NULL,'administrateur'),
(10,'Devoir de Billetterie – Groupe Billetterie','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/tfyNtBJOG2lPc2hSaMtHB10XNONVZHPegiJtWIQy.pdf',3,'2026-12-13 23:18:24','2026-12-13 23:18:24',2,1,3,NULL,NULL,'administrateur'),
(11,'Exercice de Anglais – Groupe Tarification','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/fpbcVwWPGlxOH18NgyqWFUWkR6a1sQe1yrj3cAO4.pdf',1,'2026-12-13 23:18:24','2026-12-13 23:18:24',3,1,1,'corrections/M27iCIyWQaAuAidsZ7rBEEOgo9CrDOXMxvwnxfI5.pdf',NULL,'administrateur'),
(12,'Devoir de Anglais – Groupe Tarification','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/2jNbRgtEynet0kr16oHGPufHhV2XVjWFKSwwDtrj.pdf',1,'2026-12-13 23:18:24','2026-12-13 23:18:24',3,1,1,NULL,NULL,'administrateur'),
(13,'Exercice de Informatique – Groupe Tarification','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/EjssopQeTaJQ9gVx0SZF8dxvbmoQLTjhuqJZqAc8.pdf',2,'2026-12-13 23:18:24','2026-12-13 23:18:24',3,1,2,'corrections/6Ff83ydcydkyOvRITJTwPTJmg41LvV6zcd1cbxYr.pdf',NULL,'administrateur'),
(14,'Devoir de Informatique – Groupe Tarification','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/DSVDtYEYi8cxHSeyBoyiaun8FacXZc2lQR5AMnyu.pdf',2,'2026-12-13 23:18:24','2026-12-14 10:59:51',3,1,2,'corrections/TkfEoHqsipV34oaOAiv31nA7iEh7ycudjHYp7lXy.docx',NULL,'administrateur'),
(15,'Exercice de Tarification – Groupe Tarification','exercice','Cours n°1. Répondez aux questions du sujet.','evaluations/leJtoWOAFwh8bZVvYxRpCwfyVAinffP0LxKoOSEr.pdf',5,'2026-12-13 23:18:24','2026-12-13 23:18:24',3,1,6,'corrections/NToE5GvYq6M7xKDmsuKYvdQMUNvXpxg1sueV9ZUG.pdf',NULL,'administrateur'),
(16,'Devoir de Tarification – Groupe Tarification','devoir','Cours n°2. Rédigez une réponse complète d’une page.','evaluations/1v2FnCQo3Z9KDlWtHgAB6cvL0iE0RFWZjFF3PJJL.pdf',5,'2026-12-13 23:18:24','2026-12-14 07:04:47',3,1,6,'corrections/Qek5DCey8gPR6jWLvHu1cXfNoPCigKS3J4SSBVRG.docx',NULL,'administrateur'),
(17,'exo 1','exercice','pour le cours sur ...','evaluations/6Jla9Kb488A5UBPDd2C8Bh2HB7wr3i4p2jlROtjS.docx',1,'2026-12-14 08:05:19','2026-12-20 18:45:17',2,1,1,NULL,'2026-12-20 18:47:00','administrateur');
/*!40000 ALTER TABLE `evaluations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `formation_module`
--

DROP TABLE IF EXISTS `formation_module`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `formation_module` (
  `IdForm` bigint(20) unsigned NOT NULL,
  `IdMod` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`IdForm`,`IdMod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `formation_module`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `formation_module` WRITE;
/*!40000 ALTER TABLE `formation_module` DISABLE KEYS */;
INSERT INTO `formation_module` VALUES
(1,1),
(1,4),
(2,1),
(2,2),
(2,3),
(3,1),
(3,2),
(3,6);
/*!40000 ALTER TABLE `formation_module` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `formations`
--

DROP TABLE IF EXISTS `formations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `formations` (
  `IdForm` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `NomForm` varchar(255) NOT NULL,
  `DescForm` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `user_type` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`IdForm`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `formations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `formations` WRITE;
/*!40000 ALTER TABLE `formations` DISABLE KEYS */;
INSERT INTO `formations` VALUES
(1,'Personnel Naviguant Commercial',NULL,'2026-12-07 02:21:12','2026-12-07 02:21:12',1,'administrateur'),
(2,'BILLETTERIE',NULL,'2026-12-07 02:21:16','2026-12-07 02:21:16',1,'administrateur'),
(3,'Tarification',NULL,'2026-12-07 02:21:20','2026-12-07 02:21:20',1,'administrateur');
/*!40000 ALTER TABLE `formations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `groupe_professeur`
--

DROP TABLE IF EXISTS `groupe_professeur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `groupe_professeur` (
  `IdGroupe` bigint(20) unsigned NOT NULL,
  `MatProf` bigint(20) unsigned NOT NULL,
  `IdMod` bigint(20) unsigned DEFAULT NULL,
  `TermineLe` datetime DEFAULT NULL,
  PRIMARY KEY (`IdGroupe`,`MatProf`),
  UNIQUE KEY `groupe_professeur_idgroupe_idmod_unique` (`IdGroupe`,`IdMod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groupe_professeur`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `groupe_professeur` WRITE;
/*!40000 ALTER TABLE `groupe_professeur` DISABLE KEYS */;
INSERT INTO `groupe_professeur` VALUES
(1,1,1,'2026-12-21 16:04:01'),
(1,4,4,NULL),
(2,1,1,'2026-12-20 19:39:31'),
(2,2,2,'2026-12-20 19:47:13'),
(2,3,3,'2026-12-20 19:47:58'),
(3,2,2,NULL),
(3,5,6,NULL),
(3,21,1,'2026-12-21 20:18:03'),
(5,1,1,NULL),
(5,2,2,NULL),
(5,3,3,NULL);
/*!40000 ALTER TABLE `groupe_professeur` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `groupe_professeur_historique`
--

DROP TABLE IF EXISTS `groupe_professeur_historique`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `groupe_professeur_historique` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `IdGroupe` bigint(20) unsigned NOT NULL,
  `MatProf` bigint(20) unsigned NOT NULL,
  `DateFin` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `groupe_professeur_historique_idgroupe_index` (`IdGroupe`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groupe_professeur_historique`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `groupe_professeur_historique` WRITE;
/*!40000 ALTER TABLE `groupe_professeur_historique` DISABLE KEYS */;
INSERT INTO `groupe_professeur_historique` VALUES
(1,3,1,'2026-12-21 20:17:34');
/*!40000 ALTER TABLE `groupe_professeur_historique` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `groupes`
--

DROP TABLE IF EXISTS `groupes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `groupes` (
  `IdGroupe` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `NomGroupe` varchar(255) NOT NULL,
  `DescGroupe` text DEFAULT NULL,
  `IdForm` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `SessionInscription` varchar(7) DEFAULT NULL,
  `SessionFin` varchar(7) DEFAULT NULL,
  `TermineLe` datetime DEFAULT NULL,
  `user_type` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`IdGroupe`),
  KEY `groupes_idform_foreign` (`IdForm`),
  CONSTRAINT `groupes_idform_foreign` FOREIGN KEY (`IdForm`) REFERENCES `formations` (`IdForm`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groupes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `groupes` WRITE;
/*!40000 ALTER TABLE `groupes` DISABLE KEYS */;
INSERT INTO `groupes` VALUES
(1,'Groupe PNC','Promotion PNC',1,'2026-12-13 23:18:20','2026-12-13 23:18:20',1,'2026-12',NULL,NULL,'administrateur'),
(2,'Groupe Billetterie','Promotion Billetterie',2,'2026-12-13 23:18:22','2026-12-20 19:47:58',1,'2026-12',NULL,'2026-12-20 19:47:58','administrateur'),
(3,'Groupe Tarification','Promotion Tarification',3,'2026-12-13 23:18:23','2026-12-13 23:18:23',1,'2026-12',NULL,NULL,'administrateur'),
(5,'BILLETTERIE',NULL,2,'2026-12-14 10:54:58','2026-12-14 13:18:52',1,'2026-12',NULL,NULL,'administrateur');
/*!40000 ALTER TABLE `groupes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_12_03_131528_create_formations_table',1),
(5,'2026_12_03_131530_create_modules_table',1),
(6,'2026_12_03_131531_create_professeurs_table',1),
(7,'2026_12_03_131533_create_etudiants_table',1),
(8,'2026_12_03_131534_create_administrateurs_table',1),
(9,'2026_12_03_131536_create_groupes_table',1),
(10,'2026_12_03_131537_create_cours_table',1),
(11,'2026_12_03_131539_create_evaluations_table',1),
(12,'2026_12_03_131540_create_rendus_table',1),
(13,'2026_12_03_131542_create_corrections_table',1),
(14,'2026_12_03_131543_create_formation_module_table',1),
(15,'2026_12_03_131544_create_etudiant_groupe_table',1),
(16,'2026_12_03_131546_create_groupe_professeur_table',1),
(17,'2026_12_07_031306_add_group_to_evaluations_table',1),
(18,'2026_12_13_194332_add_user_id_to_tables',1),
(19,'2026_12_13_200016_add_formation_and_session_to_etudiants_table',1),
(20,'2026_12_13_202312_add_module_and_session_to_group_tables',1),
(21,'2026_12_13_204658_create_groupe_professeur_historique_table',1),
(22,'2026_12_13_211044_drop_note_max_eval_from_evaluations_table',1),
(23,'2026_12_13_211611_create_cours_groupe_table',1),
(24,'2026_12_13_212251_link_evaluations_to_modules',1),
(25,'2026_12_13_212800_add_correction_file_to_evaluations_table',1),
(26,'2026_12_13_212801_add_admin_to_corrections_table',1),
(27,'2026_12_13_230444_hash_existing_admin_passwords',1),
(28,'2026_12_13_230636_add_unique_indexes_to_rendus_and_corrections',1),
(29,'2026_12_17_085340_add_date_echeance_to_evaluations_table',2),
(30,'2026_12_20_190522_add_session_fin_to_groupes_table',3),
(31,'2026_12_20_191539_add_cloture_columns_to_groupes_tables',4),
(32,'2026_12_21_192925_add_remember_token_to_account_tables',5),
(33,'2026_12_21_200348_add_user_type_and_last_login_columns',6);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `modules`
--

DROP TABLE IF EXISTS `modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `modules` (
  `IdMod` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `NomMod` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `user_type` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`IdMod`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modules`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `modules` WRITE;
/*!40000 ALTER TABLE `modules` DISABLE KEYS */;
INSERT INTO `modules` VALUES
(1,'Anglais','2026-12-07 02:21:28','2026-12-07 02:21:28',1,'administrateur'),
(2,'Informatique','2026-12-07 02:21:32','2026-12-07 02:21:32',1,'administrateur'),
(3,'Billetterie','2026-12-07 02:50:44','2026-12-07 02:50:44',1,'administrateur'),
(4,'PNC','2026-12-07 02:50:45','2026-12-07 03:00:07',1,'administrateur'),
(6,'Tarification','2026-12-07 03:00:07','2026-12-07 03:00:07',1,'administrateur');
/*!40000 ALTER TABLE `modules` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `professeurs`
--

DROP TABLE IF EXISTS `professeurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `professeurs` (
  `MatProf` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `NomProf` varchar(255) NOT NULL,
  `PrenomProf` varchar(255) NOT NULL,
  `EmailProf` varchar(255) NOT NULL,
  `TelProf` varchar(255) DEFAULT NULL,
  `MdpProf` varchar(255) NOT NULL,
  `IdMod` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `user_type` varchar(20) DEFAULT NULL,
  `DerniereConnexion` datetime DEFAULT NULL,
  PRIMARY KEY (`MatProf`),
  UNIQUE KEY `professeurs_emailprof_unique` (`EmailProf`),
  KEY `professeurs_idmod_foreign` (`IdMod`),
  CONSTRAINT `professeurs_idmod_foreign` FOREIGN KEY (`IdMod`) REFERENCES `modules` (`IdMod`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `professeurs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `professeurs` WRITE;
/*!40000 ALTER TABLE `professeurs` DISABLE KEYS */;
INSERT INTO `professeurs` VALUES
(1,'Irie','Jacobs','prof1@example.test','+225 05 00 00 00 01','$2y$12$CAD1xVkp7OYFaHL0kweHU.FUxJpCU054y3FEjeKyt6HiFMR2k1ZDW',1,'2026-12-13 23:18:18','2026-12-13 23:18:18',1,NULL,'administrateur',NULL),
(2,'Yao','Kouadio','prof2@example.test','+225 05 00 00 00 02','$2y$12$Rb8rrVFrLRDgmAbaUAVAuOs/xuc8gmGpAqZ/61UTgJD0mwZ6pb77i',2,'2026-12-13 23:18:18','2026-12-13 23:18:18',1,NULL,'administrateur',NULL),
(3,'Traoré','Fatou','prof3@example.test','+225 05 00 00 00 03','$2y$12$tmYfuUz9YUyEeI3wglKJmOrV.d8cNwhtAUAbqLC4KEA/S9AEzVmk2',3,'2026-12-13 23:18:18','2026-12-13 23:18:18',1,NULL,'administrateur',NULL),
(4,'Koné','Ismaël','prof4@example.test','+225 05 00 00 00 04','$2y$12$G6Dz.xk8KJNkciwCfON3pOVmN3Zw7M73UOLTD2r6tR8v6EVm861Uu',4,'2026-12-13 23:18:18','2026-12-13 23:18:18',1,NULL,'administrateur',NULL),
(5,'Coulibaly','Marie','prof5@example.test','+225 05 00 00 00 05','$2y$12$UgRpL8iFg3RRFJ//1tPBR.8WKcanjnbSxPNXaI4RUv68V1IYRxnty',6,'2026-12-13 23:18:19','2026-12-13 23:18:19',1,NULL,'administrateur',NULL),
(6,'Adou','Paul','formateur.1.1@example.test','+225 05 00 02 01 01','$2y$12$j38KQx/DREwb2s0ukBDt3u5QxXvhLVbk4jEHgEK3WHXXbiGMWizQe',1,'2026-12-18 10:10:45','2026-12-18 10:10:45',1,NULL,'administrateur',NULL),
(7,'Brou','Claire','formateur.1.2@example.test','+225 05 00 02 01 02','$2y$12$EquRL/1tZ84REMNM5ytYfudljmV7S9L2/kHog00HA0Gy3oztAPrWS',1,'2026-12-18 10:10:46','2026-12-18 10:10:46',1,NULL,'administrateur',NULL),
(8,'Dago','Henri','formateur.1.3@example.test','+225 05 00 02 01 03','$2y$12$MGCIcZbqehZFA7n5mMePr.9Jom8gfs.WpwcAqWW6bmVYcvLnzc9FC',1,'2026-12-18 10:10:47','2026-12-18 10:10:47',1,NULL,'administrateur',NULL),
(9,'Adou','Paul','formateur.2.4@example.test','+225 05 00 02 02 04','$2y$12$Dvn/JU9f.bVl9UMCBeDUq.P2tp2l8DxWcxzT4EzmBADwKgDi3BXpu',2,'2026-12-18 10:10:48','2026-12-18 10:10:48',1,NULL,'administrateur',NULL),
(10,'Brou','Claire','formateur.2.5@example.test','+225 05 00 02 02 05','$2y$12$tPd9wQSANGC.vPGfQGaCGeNkV8wp3Oy3xn6g0RtmG184pLcwgD9Dy',2,'2026-12-18 10:10:49','2026-12-18 10:10:49',1,NULL,'administrateur',NULL),
(11,'Dago','Henri','formateur.2.6@example.test','+225 05 00 02 02 06','$2y$12$I3GG49UhPF3RQOnPr3/bse5ysg35iFc2OdfRSsGgtsJR38sQSJRZq',2,'2026-12-18 10:10:50','2026-12-18 10:10:50',1,NULL,'administrateur',NULL),
(12,'Adou','Paul','formateur.3.7@example.test','+225 05 00 02 03 07','$2y$12$oB74J4Wqe1S063EAb6P9xuXmBlBAnm1Q..9wboIaHPon5oYlgH1N6',3,'2026-12-18 10:10:51','2026-12-18 10:10:51',1,NULL,'administrateur',NULL),
(13,'Brou','Claire','formateur.3.8@example.test','+225 05 00 02 03 08','$2y$12$HcTcLOELNBslgaCaPFy94emKWwg4qLuRw4tOJWjtUh56I0uYkoSim',3,'2026-12-18 10:10:52','2026-12-18 10:10:52',1,NULL,'administrateur',NULL),
(14,'Dago','Henri','formateur.3.9@example.test','+225 05 00 02 03 09','$2y$12$fnxgOtKwm3Fqr7HKDJ2kRexSbeP6.iNOpCVcdvFwNCC2/VvcewWOK',3,'2026-12-18 10:10:52','2026-12-18 10:10:52',1,NULL,'administrateur',NULL),
(15,'Adou','Paul','formateur.4.10@example.test','+225 05 00 02 04 10','$2y$12$9Ps2nF/HP6y802n1ZyvzI.KiGWEqy6In8FnYuMgFa4v1Rap7/Zsiq',4,'2026-12-18 10:10:53','2026-12-18 10:10:53',1,NULL,'administrateur',NULL),
(16,'Brou','Claire','formateur.4.11@example.test','+225 05 00 02 04 11','$2y$12$1x2hRD.g.hIVVgWtW/yMHe/nrEjg3nHIlA1Uu46BHjzk1XEksZiaG',4,'2026-12-18 10:10:54','2026-12-18 10:10:54',1,NULL,'administrateur',NULL),
(17,'Dago','Henri','formateur.4.12@example.test','+225 05 00 02 04 12','$2y$12$5/1RNGI.yO8j2HBabnJ4AeYE6TyTvoZlzv8krD6.pWekNQF272lOe',4,'2026-12-18 10:10:55','2026-12-18 10:10:55',1,NULL,'administrateur',NULL),
(18,'Adou','Paul','formateur.6.13@example.test','+225 05 00 02 06 13','$2y$12$7RzlYhyS3557dsJwniPjb.KZlTwJpuFRv7ZiHUAwmPW4UY92Lw1ZW',6,'2026-12-18 10:10:56','2026-12-18 10:10:56',1,NULL,'administrateur',NULL),
(19,'Brou','Claire','formateur.6.14@example.test','+225 05 00 02 06 14','$2y$12$eiBiO9Q.WjF5naW5d/uu8ePJrM2LiOmIA8hv2brsiMXZDEeFa94pq',6,'2026-12-18 10:10:57','2026-12-18 10:10:57',1,NULL,'administrateur',NULL),
(20,'Dago','Henri','formateur.6.15@example.test','+225 05 00 02 06 15','$2y$12$lpUDGai3/BCWREptq4WwguDc/1xFWQwrwoj7.zGN8JdWbLI9Y0hOS',6,'2026-12-18 10:10:58','2026-12-18 10:10:58',1,NULL,'administrateur',NULL),
(21,'mr','taki','taki@gmail.com','666','$2y$12$imezIguhAaJNDvOqw0tRWOAxSMziEkyQ9A/w8yu.h4tRfpMhNs5w2',1,'2026-12-21 20:16:11','2026-12-21 20:16:34',3,NULL,'administrateur','2026-12-21 20:16:34');
/*!40000 ALTER TABLE `professeurs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `rendus`
--

DROP TABLE IF EXISTS `rendus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rendus` (
  `CodeRendu` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `FichierRendu` varchar(255) NOT NULL,
  `MatEtud` bigint(20) unsigned NOT NULL,
  `CodeEval` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `user_type` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`CodeRendu`),
  UNIQUE KEY `rendus_matetud_codeeval_unique` (`MatEtud`,`CodeEval`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rendus`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `rendus` WRITE;
/*!40000 ALTER TABLE `rendus` DISABLE KEYS */;
INSERT INTO `rendus` VALUES
(1,'rendus/7jLmn7Qm1QVw7f85SsYdEdk4GL5t7fFfQdDzkPFZ.pdf',1,1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(2,'rendus/gJxFHtJcVlgtAl9laAmSN2DcwX6GmorAr2znir3C.pdf',1,2,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(3,'rendus/obHhhZZDJrpXMaQHzW7zAZm1FNsLkJLagXyMcwmJ.pdf',1,3,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(4,'rendus/Ts4zynTVC5tuclMGjJz2nmPcWzbDkc2BCRLSg848.pdf',2,1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(5,'rendus/EV4RscdhyMX3ZImWFzLBOp0q23Umisl0qTWEfh0W.pdf',2,2,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(6,'rendus/Ew2qBv1NXpHqDkO9LQd6ecrok2mIawNwCoQ3SwM9.pdf',2,4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(7,'rendus/Qh12zwBgNX4U76wsJRuH6oULBC9aI23gwDWrOwvr.pdf',3,1,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(8,'rendus/1c8qVHzH3HxKQx74SLcb7BzKvHgGj79MOMr20PTK.pdf',3,3,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(9,'rendus/aGBLPtvNTzwrY0D3kyjZ4lA1ViKk3bMzqPXssJjs.pdf',3,4,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(10,'rendus/GARI8c1bR3eF9tRaS1kRp5NJZKNo6MCixvAMnf7u.pdf',4,2,'2026-12-13 23:18:24','2026-12-13 23:18:24',1,'administrateur'),
(11,'rendus/ZnMNEXmhhOowque9r5YXAx1yLUsgpDBqVmtBXR2G.pdf',4,3,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(12,'rendus/d0oSl3FO0FxTOpKKY4S683QHbMU9uflr2Rwl0Mfs.pdf',4,4,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(13,'rendus/mwLmwMggvzuqwU3QcIogUjVYVmEyFhGl13owRfRE.pdf',7,5,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(14,'rendus/QQs9pFdjY5i7368cC1WvrbgzlDPfML7uvy9HjBJC.pdf',7,6,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(15,'rendus/Efi3GlGHLurnjKcGwpPlAJcqofezRR1kLjglBCoe.pdf',7,7,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(16,'rendus/cfn5rnKF2Kxob0VAkreGF3XfaL84Q81MpeUON5rS.pdf',8,5,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(17,'rendus/rVhYcoRd1IRiDhPN7oy09asZAa1aWQrm44bg7yCS.pdf',8,6,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(18,'rendus/FIfjUIDvXPGGbjalHd71DKXCfERnMBatWIRLutEm.pdf',8,8,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(19,'rendus/wZSzGAuiQnQIoBugIMz6j9ifTejhFtCqhXjCJ1wE.pdf',9,5,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(20,'rendus/IvCGrZAELN1a9m2I8LRzj1C5A72MGj67fin7lmVh.pdf',9,7,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(21,'rendus/9yOxmqMGaZ00VsuIhbF4rLK4aWzX7JCkyN3X1ddJ.pdf',9,8,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(22,'rendus/GGPy8uYri2FoctqJsEqqdo7s51DHQvHNIg88JLFe.pdf',10,6,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(23,'rendus/HfJg5iq5KRxFIofG4MXXhtyHcarPh201vG8wWHgu.pdf',10,7,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(24,'rendus/gzTKMh4NYRSoIvehR419UkalKUf3sPOtBbEtTEop.pdf',10,8,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(25,'rendus/pImyBJJpIvW3QPWiPBAg6x9sTIfpis7NOYcayB7f.pdf',13,11,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(26,'rendus/B93q4MFFgxg80uTF0BAjT7gVr1cA7yPkZSYL4nKt.pdf',13,12,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(27,'rendus/sLiKjWKWGnnloo1EOnLJ1DivRQ6buzb4vjSq3XsY.pdf',13,13,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(28,'rendus/WaO28KLJyml7iTPbkLwg6mlDe29tgevVHmhAnAzJ.pdf',14,11,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(29,'rendus/P4WjbJgF2Cg2k9K28sGDcOwVf0oUO55n0gc2HbFH.pdf',14,12,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(30,'rendus/zpEnyWv90mIUPhSan3t1WpiKGhmcThIctPpTnOHM.pdf',14,14,'2026-12-13 23:18:25','2026-12-13 23:18:25',1,'administrateur'),
(31,'rendus/u9MXTtnYxayWkETwyoM4oDBk7vcIhYp9fJJz05HU.pdf',15,11,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,'administrateur'),
(32,'rendus/sHVZEKKKngMHVNYZqQNc96ojVw8FdJvty5n7w8rS.pdf',15,13,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,'administrateur'),
(33,'rendus/Wiw25udzSW67BabXqvXCoU9SyPnGuaWJcwLZJ45U.pdf',15,14,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,'administrateur'),
(34,'rendus/RLrkEQ1KIh0XOSDvINGytAhQM9sHMtIMxzxXKejJ.pdf',16,12,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,'administrateur'),
(35,'rendus/IoqX3f20j257ztrq7rIhtfMdIDvHdqevR1t72nax.pdf',16,13,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,'administrateur'),
(36,'rendus/D9bHrFQsPeNlnaLjJxoYbaKBfDUCbobIS6FYzNtY.pdf',16,14,'2026-12-13 23:18:26','2026-12-13 23:18:26',1,'administrateur');
/*!40000 ALTER TABLE `rendus` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES
('eaLk396S46iRSJhndg4szIRvqxm1L4X5ElufXYxm',21,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJDNFJEUVF3YllPckl3ZlZHdlNSQWNPdzlQbjU4TVVuYVh6RHN1YlJxIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbG9jYWxob3N0OjgwMDBcL1RlYWNoZXJcL01lcy1ncm91cGVzIiwicm91dGUiOiJQcm9mZXNzZXVyLmdyb3VwZXMifSwibG9naW5fcHJvZl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoyMSwicGFzc3dvcmRfaGFzaF9wcm9mIjoiZDY1NjNlOWZiZTRjZDE5MmZiZTE1MjczZDRmYTgyMGMxN2RiODMzOGVjMDhmMjk5ZTYwZjllZDExNzM1NjI1ZCJ9',1797884298),
('TGGwyJ2scVWWyZ3DGnygYhRiJQlRNVXDJQYfvyUM',NULL,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64; rv:153.0) Gecko/20100101 Firefox/153.0','eyJfdG9rZW4iOiJoNkxyS0lmZWJiUjY0WU1wNUZ6RzhZWjNFcVQzMzYzZGFYWlNXZVVkIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwIiwicm91dGUiOiJDb25uZXhpb24ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797884039),
('USWAE7767THC4TtIkoctH2vESCW3udNEFTxI8dWM',NULL,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64; rv:153.0) Gecko/20100101 Firefox/153.0','eyJfdG9rZW4iOiJ5WVdtS1BiYTFZTGtFQ0pkRXlZbTJJUFJCc3RxbXhzVUs1ZGp4QXV2IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvbG9jYWxob3N0OjgwMDBcL0FkbWluXC9MaXN0LWFkbWluIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwOlwvXC9sb2NhbGhvc3Q6ODAwMFwvQWRtaW5cL0xpc3QtYWRtaW4iLCJyb3V0ZSI6IkFkbWluaXN0cmF0ZXVyLmxpc3RlLWFkbWluaXN0cmF0ZXVycyJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797884039),
('w9y9Lo8ka4pl1Fa4PUoWkbyLgVYlvdf1LswCNpxp',3,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64; rv:153.0) Gecko/20100101 Firefox/153.0','eyJfdG9rZW4iOiJ5amhlRzdQS21uVXpPMVRZd1J0dEt6VXNFOHJKQkZ4dVhmbWtmWncxIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbG9jYWxob3N0OjgwMDBcL0FkbWluXC9Hcm91cHNcLzNcL1RlYWNoZXJzIiwicm91dGUiOiJBZG1pbmlzdHJhdGV1ci5wcm9mZXNzZXVycy1kdS1ncm91cGUifSwibG9naW5fYWRtaW5fNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MywicGFzc3dvcmRfaGFzaF9hZG1pbiI6ImY3YWIzZWE2NzllYjE5MDNmMWYxMzBlNDQwZDU4ZThhNGE3ZTQ1ODhmYjU0M2M3YjA3ZWNhOWI1YWUyNmE5NjQifQ==',1797884254);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-12-21 20:24:27
