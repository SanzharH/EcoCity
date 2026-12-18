-- MySQL dump 10.13  Distrib 8.0.44, for Win64 (x86_64)
--
-- Host: 127.0.1.30    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.0.44

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `directions`
--

DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `placeholder_image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directions_name_unique` (`name`),
  UNIQUE KEY `directions_slug_unique` (`slug`),
  KEY `directions_sort_order_index` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `directions`
--

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES (1,'Уборка парков и скверов','parks','Сбор мусора, уборка листвы и уход за зелёными зонами городских парков и скверов.','event-park.jpg',1,'2026-12-18 07:28:52','2026-12-18 07:28:52'),(2,'Очистка берегов водоёмов','water','Очистка берегов рек, озёр и каналов от пластика и бытовых отходов.','event-river.jpg',2,'2026-12-18 07:28:52','2026-12-18 07:28:52'),(3,'Уборка городских улиц','streets','Уборка дворов, улиц и общественных пространств вместе с жителями района.','event-street.jpg',3,'2026-12-18 07:28:52','2026-12-18 07:28:52'),(4,'Озеленение территорий','greening','Высадка деревьев и кустарников, разбивка клумб и уход за молодыми насаждениями.','event-greening.jpg',4,'2026-12-18 07:28:52','2026-12-18 07:28:52');
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `status` enum('confirmed','waitlisted','cancelled_by_team','removed_by_admin','event_cancelled','waitlist_expired') COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_size` smallint unsigned NOT NULL,
  `waitlisted_at` timestamp(6) NULL DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  `end_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ended_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_team_id` bigint unsigned GENERATED ALWAYS AS (if((`status` in (_utf8mb4'confirmed',_utf8mb4'waitlisted')),`team_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registrations_active_unique` (`event_id`,`active_team_id`),
  KEY `event_registrations_ended_by_foreign` (`ended_by`),
  KEY `event_registrations_event_id_status_index` (`event_id`,`status`),
  KEY `event_registrations_team_id_status_index` (`team_id`,`status`),
  KEY `event_registrations_event_id_status_waitlisted_at_index` (`event_id`,`status`,`waitlisted_at`),
  CONSTRAINT `event_registrations_ended_by_foreign` FOREIGN KEY (`ended_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `event_registrations_team_size_positive` CHECK ((`team_size` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `status`, `team_size`, `waitlisted_at`, `confirmed_at`, `ended_at`, `end_reason`, `ended_by`, `created_at`, `updated_at`) VALUES (1,1,1,'confirmed',5,NULL,'2026-12-14 07:28:52',NULL,NULL,NULL,'2026-12-14 07:28:52','2026-12-14 07:28:52'),(2,1,2,'confirmed',7,NULL,'2026-12-15 07:28:52',NULL,NULL,NULL,'2026-12-15 07:28:52','2026-12-15 07:28:52'),(3,2,3,'confirmed',8,NULL,'2026-12-14 07:28:52',NULL,NULL,NULL,'2026-12-14 07:28:52','2026-12-14 07:28:52'),(4,3,3,'confirmed',8,NULL,'2026-12-16 07:28:52',NULL,NULL,NULL,'2026-12-16 07:28:52','2026-12-16 07:28:52'),(5,3,1,'waitlisted',5,'2026-12-17 07:28:52.000000',NULL,NULL,NULL,NULL,'2026-12-17 07:28:52','2026-12-17 07:28:52'),(6,4,4,'confirmed',3,NULL,'2026-12-10 07:28:52',NULL,NULL,NULL,'2026-12-10 07:28:52','2026-12-10 07:28:52'),(7,4,5,'confirmed',2,NULL,'2026-12-11 07:28:52',NULL,NULL,NULL,'2026-12-11 07:28:52','2026-12-11 07:28:52'),(8,5,1,'confirmed',4,NULL,'2026-11-18 07:28:52',NULL,NULL,NULL,'2026-11-18 07:28:52','2026-11-18 07:28:52'),(9,5,3,'confirmed',8,NULL,'2026-11-19 07:28:52',NULL,NULL,NULL,'2026-11-19 07:28:52','2026-11-19 07:28:52'),(10,6,2,'event_cancelled',7,NULL,'2026-12-09 07:28:52','2026-12-17 07:28:52','Неблагоприятный прогноз погоды: штормовое предупреждение',1,'2026-12-09 07:28:52','2026-12-18 07:28:53');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_status_changes`
--

DROP TABLE IF EXISTS `event_status_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `from_status` enum('draft','registration_open','registration_closed','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` enum('draft','registration_open','registration_closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `event_status_changes_changed_by_foreign` (`changed_by`),
  KEY `event_status_changes_event_id_created_at_index` (`event_id`,`created_at`),
  CONSTRAINT `event_status_changes_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `event_status_changes_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_status_changes`
--

LOCK TABLES `event_status_changes` WRITE;
/*!40000 ALTER TABLE `event_status_changes` DISABLE KEYS */;
INSERT INTO `event_status_changes` VALUES (1,1,NULL,'draft',1,NULL,'2026-12-12 07:28:52'),(2,1,'draft','registration_open',1,NULL,'2026-12-12 08:28:52'),(3,2,NULL,'draft',1,NULL,'2026-12-12 07:28:52'),(4,2,'draft','registration_open',1,NULL,'2026-12-12 08:28:52'),(5,3,NULL,'draft',1,NULL,'2026-12-14 07:28:52'),(6,3,'draft','registration_open',1,NULL,'2026-12-14 08:28:52'),(7,4,NULL,'draft',1,NULL,'2026-12-06 07:28:52'),(8,4,'draft','registration_open',1,NULL,'2026-12-06 08:28:52'),(9,4,'registration_open','registration_closed',1,NULL,'2026-12-17 19:00:00'),(10,5,NULL,'draft',1,NULL,'2026-11-12 07:28:52'),(11,5,'draft','registration_open',1,NULL,'2026-11-12 08:28:52'),(12,5,'registration_open','registration_closed',1,NULL,'2026-11-26 19:00:00'),(13,5,'registration_closed','completed',1,NULL,'2026-11-28 10:00:00'),(14,6,NULL,'draft',1,NULL,'2026-12-07 07:28:52'),(15,6,'draft','registration_open',1,NULL,'2026-12-07 08:28:52'),(16,6,'registration_open','cancelled',1,'Неблагоприятный прогноз погоды: штормовое предупреждение','2026-12-17 07:28:52'),(17,7,NULL,'draft',1,NULL,'2026-12-16 07:28:52'),(18,8,NULL,'draft',1,NULL,'2026-12-17 07:28:52'),(19,8,'draft','registration_open',1,NULL,'2026-12-17 08:28:52');
/*!40000 ALTER TABLE `event_status_changes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `direction_id` bigint unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `status` enum('draft','registration_open','registration_closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `cancel_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_direction_id_foreign` (`direction_id`),
  KEY `events_created_by_foreign` (`created_by`),
  KEY `events_status_starts_at_index` (`status`,`starts_at`),
  KEY `events_starts_at_index` (`starts_at`),
  KEY `events_status_registration_ends_at_index` (`status`,`registration_ends_at`),
  CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `events_cancel_reason_required` CHECK (((`status` <> _utf8mb4'cancelled') or (`cancel_reason` is not null))),
  CONSTRAINT `events_ends_after_starts` CHECK ((`ends_at` > `starts_at`)),
  CONSTRAINT `events_max_participants_positive` CHECK ((`max_participants` > 0)),
  CONSTRAINT `events_registration_period_valid` CHECK ((`registration_ends_at` >= `registration_starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,1,'Субботник в Центральном парке','Приглашаем команды на большой весенний субботник в Центральном парке.\n\nУберём аллеи и газоны после зимы, соберём мусор у прудов, покрасим скамейки и подготовим клумбы к посадке цветов. Инвентарь, перчатки и мешки выдаём на месте, после уборки — горячий чай и общее фото.','2026-12-25 05:00:00','2026-12-25 09:00:00','г. Астана, Центральный парк, главный вход со стороны ул. Кенесары',20,'2026-12-12 19:00:00','2026-12-23 18:59:00','registration_open',NULL,NULL,1,1,'2026-12-12 07:28:52','2026-12-18 07:28:53'),(2,2,'Очистка берега реки Есиль','Очищаем левый берег реки Есиль от пластика, стекла и бытового мусора.\n\nРаботаем вдоль прогулочной зоны и у воды, отдельно собираем пластик на переработку. Обязательна закрытая обувь, перчатки и мешки предоставит EcoCity.','2026-12-25 08:00:00','2026-12-25 12:00:00','г. Астана, набережная реки Есиль, у моста Атырау',15,'2026-12-12 19:00:00','2026-12-24 18:59:00','registration_open',NULL,NULL,1,1,'2026-12-12 07:28:52','2026-12-18 07:28:53'),(3,3,'Чистые улицы Старого города','Наводим порядок на улицах Старого города вместе с жителями района.\n\nУбираем тротуары, дворы и детские площадки, собираем крупный мусор и оформляем отчёт о проблемных местах для акимата. Сбор у здания старого вокзала.','2026-12-30 04:00:00','2026-12-30 07:00:00','г. Астана, ул. Бейбитшилик, 2, у здания старого вокзала',10,'2026-12-14 19:00:00','2026-12-28 18:59:00','registration_open',NULL,NULL,1,1,'2026-12-14 07:28:52','2026-12-18 07:28:53'),(4,4,'Высадка деревьев в сквере Победы','Высаживаем 60 молодых клёнов и лип в сквере Победы.\n\nКаждая команда получит свой участок, саженцы, лопаты и инструкцию от городского дендролога. После посадки каждое дерево получит табличку с названием команды.','2026-12-20 05:00:00','2026-12-20 10:00:00','г. Астана, сквер Победы, пр. Республики',30,'2026-12-07 19:00:00','2026-12-17 18:59:00','registration_closed',NULL,NULL,1,1,'2026-12-06 07:28:52','2026-12-18 07:28:53'),(5,2,'Весенняя уборка набережной','Большая весенняя уборка городской набережной после схода снега.\n\nСобрали мусор вдоль всей прогулочной зоны и у воды, вывезли 40 мешков отходов. Спасибо всем командам за участие!','2026-11-28 05:00:00','2026-11-28 08:00:00','г. Астана, набережная Есиля, район парка «Жеруйык»',25,'2026-11-12 19:00:00','2026-11-26 18:59:00','completed',NULL,NULL,1,1,'2026-11-12 07:28:52','2026-12-18 07:28:53'),(6,3,'Эко-марафон','Командный эко-марафон: за четыре часа команды убирают закреплённые за ними кварталы.\n\nПобедители определяются по количеству собранного и рассортированного мусора. Мероприятие отменено из-за штормового предупреждения.','2027-01-02 03:00:00','2027-01-02 07:00:00','г. Астана, площадь Независимости',50,'2026-12-07 19:00:00','2026-12-28 18:59:00','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение',NULL,1,1,'2026-12-07 07:28:52','2026-12-18 07:28:53'),(7,4,'Озеленение школьного двора','Вместе с учениками школы № 45 озеленяем школьный двор.\n\nПлан: высадка кустарников вдоль забора, разбивка двух клумб и установка скворечников. Черновик — детали уточняются с администрацией школы.','2027-01-17 05:00:00','2027-01-17 08:00:00','г. Астана, ул. Сыганак, 14, школа-лицей № 45',20,'2026-12-22 19:00:00','2027-01-12 18:59:00','draft',NULL,NULL,1,1,'2026-12-16 07:28:52','2026-12-18 07:28:53'),(8,1,'Уборка лесопарка','Убираем тропы и поляны городского лесопарка, освобождаем от мусора опушки и места для пикников.\n\nМаршрут — 5 км по лесным тропам, работаем группами по командам. Возьмите удобную обувь и воду.','2027-01-12 05:00:00','2027-01-12 09:00:00','г. Астана, лесопарк «Ботанический», вход с ул. Орынбор',40,'2026-12-19 19:00:00','2027-01-07 18:59:00','registration_open',NULL,NULL,1,1,'2026-12-17 07:28:52','2026-12-18 07:28:53');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_17_000001_create_directions_table',1),(5,'2026_12_17_000002_create_teams_tables',1),(6,'2026_12_17_000003_create_events_tables',1),(7,'2026_12_17_000004_create_volunteer_applications_table',1),(8,'2026_12_17_000005_create_notifications_and_audit_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notifications_notifiable_type_notifiable_id_read_at_index` (`notifiable_type`,`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('82a74f72-1ef9-46fa-adea-7be2fb2f9890','App\\Notifications\\SeededNotification','App\\Models\\User',3,'{\"kind\":\"registration_confirmed\",\"message\":\"\\u0420\\u0435\\u0433\\u0438\\u0441\\u0442\\u0440\\u0430\\u0446\\u0438\\u044f \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u044b \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u043d\\u0430 \\u043c\\u0435\\u0440\\u043e\\u043f\\u0440\\u0438\\u044f\\u0442\\u0438\\u0435 \\u00ab\\u0421\\u0443\\u0431\\u0431\\u043e\\u0442\\u043d\\u0438\\u043a \\u0432 \\u0426\\u0435\\u043d\\u0442\\u0440\\u0430\\u043b\\u044c\\u043d\\u043e\\u043c \\u043f\\u0430\\u0440\\u043a\\u0435\\u00bb \\u043f\\u043e\\u0434\\u0442\\u0432\\u0435\\u0440\\u0436\\u0434\\u0435\\u043d\\u0430.\",\"url\":\"\\/events\\/1\"}','2026-12-14 10:28:52','2026-12-14 07:28:52','2026-12-14 07:28:52'),('ba21972f-3530-4eb2-8ca1-59627118d9ef','App\\Notifications\\SeededNotification','App\\Models\\User',3,'{\"kind\":\"join_request_created\",\"message\":\"\\u0410\\u043b\\u0435\\u043a\\u0441\\u0435\\u0439 \\u041c\\u043e\\u0440\\u043e\\u0437\\u043e\\u0432 \\u043f\\u043e\\u0434\\u0430\\u043b(\\u0430) \\u0437\\u0430\\u044f\\u0432\\u043a\\u0443 \\u043d\\u0430 \\u0432\\u0441\\u0442\\u0443\\u043f\\u043b\\u0435\\u043d\\u0438\\u0435 \\u0432 \\u043a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0443 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb.\",\"url\":\"\\/teams\\/1\"}',NULL,'2026-12-17 11:28:52','2026-12-17 11:28:52'),('fed447b9-57aa-4151-b5fe-0b6ea17d93f9','App\\Notifications\\SeededNotification','App\\Models\\User',3,'{\"kind\":\"waitlisted\",\"message\":\"\\u041a\\u043e\\u043c\\u0430\\u043d\\u0434\\u0430 \\u00ab\\u0417\\u0435\\u043b\\u0451\\u043d\\u044b\\u0439 \\u043f\\u0430\\u0442\\u0440\\u0443\\u043b\\u044c\\u00bb \\u043f\\u043e\\u0441\\u0442\\u0430\\u0432\\u043b\\u0435\\u043d\\u0430 \\u0432 \\u043b\\u0438\\u0441\\u0442 \\u043e\\u0436\\u0438\\u0434\\u0430\\u043d\\u0438\\u044f \\u043c\\u0435\\u0440\\u043e\\u043f\\u0440\\u0438\\u044f\\u0442\\u0438\\u044f \\u00ab\\u0427\\u0438\\u0441\\u0442\\u044b\\u0435 \\u0443\\u043b\\u0438\\u0446\\u044b \\u0421\\u0442\\u0430\\u0440\\u043e\\u0433\\u043e \\u0433\\u043e\\u0440\\u043e\\u0434\\u0430\\u00bb.\",\"url\":\"\\/events\"}',NULL,'2026-12-17 07:28:52','2026-12-17 07:28:52');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registration_members`
--

DROP TABLE IF EXISTS `registration_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `registration_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL,
  `attendance_marked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_members_registration_id_user_id_unique` (`registration_id`,`user_id`),
  KEY `registration_members_user_id_attended_index` (`user_id`,`attended`),
  CONSTRAINT `registration_members_registration_id_foreign` FOREIGN KEY (`registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `registration_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registration_members`
--

LOCK TABLES `registration_members` WRITE;
/*!40000 ALTER TABLE `registration_members` DISABLE KEYS */;
INSERT INTO `registration_members` VALUES (1,1,3,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(2,1,4,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(3,1,5,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(4,1,6,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(5,1,7,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(6,2,8,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(7,2,9,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(8,2,10,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(9,2,11,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(10,2,12,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(11,2,13,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(12,2,14,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(13,3,15,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(14,3,16,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(15,3,17,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(16,3,18,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(17,3,19,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(18,3,20,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(19,3,21,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(20,3,22,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(21,4,15,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(22,4,16,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(23,4,17,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(24,4,18,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(25,4,19,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(26,4,20,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(27,4,21,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(28,4,22,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(29,6,23,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(30,6,24,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(31,6,25,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(32,7,26,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(33,7,27,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(34,8,3,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(35,8,4,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(36,8,5,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(37,8,6,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(38,9,15,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(39,9,16,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(40,9,17,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(41,9,18,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(42,9,19,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(43,9,20,1,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(44,9,21,0,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(45,9,22,0,'2026-11-29 07:00:00','2026-12-18 07:28:53','2026-12-18 07:28:53'),(46,10,8,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(47,10,9,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(48,10,10,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(49,10,11,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(50,10,12,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(51,10,13,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53'),(52,10,14,NULL,NULL,'2026-12-18 07:28:53','2026-12-18 07:28:53');
/*!40000 ALTER TABLE `registration_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_invites`
--

DROP TABLE IF EXISTS `team_invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_invites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `max_uses` smallint unsigned NOT NULL,
  `uses` smallint unsigned NOT NULL DEFAULT '0',
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invites_token_hash_unique` (`token_hash`),
  KEY `team_invites_team_id_foreign` (`team_id`),
  KEY `team_invites_created_by_foreign` (`created_by`),
  KEY `team_invites_expires_at_index` (`expires_at`),
  CONSTRAINT `team_invites_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `team_invites_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_invites_max_uses_positive` CHECK ((`max_uses` > 0)),
  CONSTRAINT `team_invites_uses_within_limit` CHECK ((`uses` <= `max_uses`))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_invites`
--

LOCK TABLES `team_invites` WRITE;
/*!40000 ALTER TABLE `team_invites` DISABLE KEYS */;
INSERT INTO `team_invites` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049','2026-12-21 07:28:52',5,0,NULL,'2026-12-18 07:28:52','2026-12-18 07:28:52'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04','2026-12-16 07:28:52',5,0,NULL,'2026-12-13 07:28:52','2026-12-13 07:28:52');
/*!40000 ALTER TABLE `team_invites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_join_requests`
--

DROP TABLE IF EXISTS `team_join_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_join_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` enum('pending','approved','rejected','withdrawn','annulled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `message` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `pending_user_id` bigint unsigned GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`user_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_join_requests_pending_unique` (`team_id`,`pending_user_id`),
  KEY `team_join_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `team_join_requests_team_id_status_index` (`team_id`,`status`),
  KEY `team_join_requests_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `team_join_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `team_join_requests_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `team_join_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_join_requests`
--

LOCK TABLES `team_join_requests` WRITE;
/*!40000 ALTER TABLE `team_join_requests` DISABLE KEYS */;
INSERT INTO `team_join_requests` (`id`, `team_id`, `user_id`, `status`, `message`, `review_comment`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES (1,4,29,'pending',NULL,NULL,NULL,NULL,'2026-12-17 01:28:52','2026-12-17 01:28:52'),(2,1,30,'pending',NULL,NULL,NULL,NULL,'2026-12-17 11:28:52','2026-12-17 11:28:52'),(3,3,30,'pending',NULL,NULL,NULL,NULL,'2026-12-17 12:28:52','2026-12-17 12:28:52'),(4,2,31,'rejected',NULL,'Сейчас команда укомплектована, попробуйте позже.',8,'2026-12-18 05:28:52','2026-12-17 07:28:52','2026-12-18 07:28:53');
/*!40000 ALTER TABLE `team_join_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `joined_at` timestamp NOT NULL,
  `left_at` timestamp NULL DEFAULT NULL,
  `leave_reason` enum('left','removed_by_captain','removed_by_admin','blocked','team_disbanded') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS (if((`left_at` is null),`user_id`,NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_members_active_user_unique` (`active_user_id`),
  KEY `team_members_user_id_foreign` (`user_id`),
  KEY `team_members_team_id_left_at_index` (`team_id`,`left_at`),
  KEY `team_members_left_at_index` (`left_at`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `team_members_left_after_joined` CHECK (((`left_at` is null) or (`left_at` >= `joined_at`))),
  CONSTRAINT `team_members_reason_with_left` CHECK (((`left_at` is null) = (`leave_reason` is null)))
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `joined_at`, `left_at`, `leave_reason`, `created_at`, `updated_at`) VALUES (1,1,3,'2026-11-08 07:28:52',NULL,NULL,'2026-11-08 07:28:52','2026-11-08 07:28:52'),(2,1,4,'2026-11-08 07:28:52',NULL,NULL,'2026-11-08 07:28:52','2026-11-08 07:28:52'),(3,1,5,'2026-11-08 07:28:52',NULL,NULL,'2026-11-08 07:28:52','2026-11-08 07:28:52'),(4,1,6,'2026-11-08 07:28:52',NULL,NULL,'2026-11-08 07:28:52','2026-11-08 07:28:52'),(5,1,7,'2026-12-08 07:28:52',NULL,NULL,'2026-12-08 07:28:52','2026-12-08 07:28:52'),(6,2,8,'2026-10-31 07:28:52',NULL,NULL,'2026-10-31 07:28:52','2026-10-31 07:28:52'),(7,2,9,'2026-10-31 07:28:52',NULL,NULL,'2026-10-31 07:28:52','2026-10-31 07:28:52'),(8,2,10,'2026-10-31 07:28:52',NULL,NULL,'2026-10-31 07:28:52','2026-10-31 07:28:52'),(9,2,11,'2026-10-31 07:28:52',NULL,NULL,'2026-10-31 07:28:52','2026-10-31 07:28:52'),(10,2,12,'2026-10-31 07:28:52',NULL,NULL,'2026-10-31 07:28:52','2026-10-31 07:28:52'),(11,2,13,'2026-10-31 07:28:52',NULL,NULL,'2026-10-31 07:28:52','2026-10-31 07:28:52'),(12,2,14,'2026-10-31 07:28:52',NULL,NULL,'2026-10-31 07:28:52','2026-10-31 07:28:52'),(13,3,15,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(14,3,16,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(15,3,17,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(16,3,18,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(17,3,19,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(18,3,20,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(19,3,21,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(20,3,22,'2026-10-24 07:28:52',NULL,NULL,'2026-10-24 07:28:52','2026-10-24 07:28:52'),(21,4,23,'2026-11-18 07:28:52',NULL,NULL,'2026-11-18 07:28:52','2026-11-18 07:28:52'),(22,4,24,'2026-11-18 07:28:52',NULL,NULL,'2026-11-18 07:28:52','2026-11-18 07:28:52'),(23,4,25,'2026-11-18 07:28:52',NULL,NULL,'2026-11-18 07:28:52','2026-11-18 07:28:52'),(24,5,26,'2026-11-28 07:28:52',NULL,NULL,'2026-11-28 07:28:52','2026-11-28 07:28:52'),(25,5,27,'2026-11-28 07:28:52',NULL,NULL,'2026-11-28 07:28:52','2026-11-28 07:28:52'),(26,6,28,'2026-12-03 07:28:52',NULL,NULL,'2026-12-03 07:28:52','2026-12-03 07:28:52'),(27,7,29,'2026-09-14 07:28:52','2026-11-18 07:28:52','team_disbanded','2026-09-14 07:28:52','2026-12-18 07:28:53');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teams`
--

DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_key` varchar(50) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`disbanded_at` is null),lower(regexp_replace(trim(`name`),_utf8mb4'[[:space:]]+',_utf8mb4' ')),NULL)) STORED,
  `description` text COLLATE utf8mb4_unicode_ci,
  `captain_id` bigint unsigned DEFAULT NULL,
  `disbanded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_name_key_unique` (`name_key`),
  KEY `teams_captain_id_foreign` (`captain_id`),
  KEY `teams_disbanded_at_index` (`disbanded_at`),
  CONSTRAINT `teams_captain_id_foreign` FOREIGN KEY (`captain_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teams`
--

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `description`, `captain_id`, `disbanded_at`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль','Убираем парки и скверы каждые выходные. Новичкам всегда рады!',3,NULL,'2026-11-03 07:28:52','2026-11-03 07:28:52'),(2,'Чистый берег','Команда, которая очищает берега Есиля и городских прудов от пластика.',8,NULL,'2026-10-29 07:28:52','2026-10-29 07:28:52'),(3,'Эко-десант','Выезжаем туда, где нужна помощь: от дворов до набережных.',15,NULL,'2026-10-19 07:28:52','2026-10-19 07:28:52'),(4,'Листопад','Сажаем деревья и ухаживаем за молодыми саженцами.',23,NULL,'2026-11-13 07:28:52','2026-11-13 07:28:52'),(5,'Городские садовники','Разбиваем клумбы и озеленяем дворы.',26,NULL,'2026-11-23 07:28:52','2026-11-23 07:28:52'),(6,'Одиночка','Пока нас один, но мы ищем единомышленников.',28,NULL,'2026-12-03 07:28:52','2026-12-03 07:28:52'),(7,'Старая гвардия','Одна из первых команд EcoCity.',NULL,'2026-11-18 07:28:52','2026-09-09 07:28:52','2026-12-18 07:28:53');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blocked_at` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_name_index` (`name`),
  KEY `users_created_at_index` (`created_at`),
  KEY `users_role_index` (`role`),
  KEY `users_is_blocked_index` (`is_blocked`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77010000001','$2y$12$bhgOid8XT3rHKfghXT3Q0eOi/dfMcZch8gbDBezbpBtvPfh3TRX.a','admin',0,NULL,NULL,0,NULL,'2026-08-20 07:28:52','2026-12-18 07:28:52'),(2,'Второй администратор','admin2@ecocity.wsk','+77010000002','$2y$12$TnN8/ARL2sz/qwp0aAeOz.pHeJY/fz.1ldPzm6thNpWK0tYTdlJgq','admin',0,NULL,NULL,0,NULL,'2026-08-20 07:28:52','2026-12-18 07:28:53'),(3,'Айгерим Касымова','user01@ecocity.wsk','+77022071329','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-20 07:28:52','2026-09-20 07:28:52'),(4,'Данияр Нурланов','user02@ecocity.wsk','+77052142658','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-21 07:28:52','2026-09-21 07:28:52'),(5,'Алия Сейткали','user03@ecocity.wsk','+77072213987','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-22 07:28:52','2026-09-22 07:28:52'),(6,'Тимур Абдрахманов','user04@ecocity.wsk','+77082285216','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-23 07:28:52','2026-09-23 07:28:52'),(7,'Мадина Жумабаева','user05@ecocity.wsk','+77472356545','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-24 07:28:52','2026-09-24 07:28:52'),(8,'Ерлан Мухамедиев','user06@ecocity.wsk','+77712427874','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-25 07:28:52','2026-09-25 07:28:52'),(9,'Анна Кузнецова','user07@ecocity.wsk','+77752499103','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-26 07:28:52','2026-09-26 07:28:52'),(10,'Арман Ахметов','user08@ecocity.wsk','+77772560432','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-27 07:28:52','2026-09-27 07:28:52'),(11,'Сабина Есенова','user09@ecocity.wsk','+77782631761','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-28 07:28:52','2026-09-28 07:28:52'),(12,'Дмитрий Волков','user10@ecocity.wsk','+77012703090','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-29 07:28:52','2026-09-29 07:28:52'),(13,'Жанар Омарова','user11@ecocity.wsk','+77022774319','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-09-30 07:28:52','2026-09-30 07:28:52'),(14,'Руслан Бекмуханов','user12@ecocity.wsk','+77052845648','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-01 07:28:52','2026-10-01 07:28:52'),(15,'Асель Темирбекова','user13@ecocity.wsk','+77072916977','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-02 07:28:52','2026-10-02 07:28:52'),(16,'Нурсултан Иманов','user14@ecocity.wsk','+77082988206','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-03 07:28:52','2026-10-03 07:28:52'),(17,'Екатерина Смирнова','user15@ecocity.wsk','+77473059535','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-04 07:28:52','2026-10-04 07:28:52'),(18,'Бауыржан Сапаров','user16@ecocity.wsk','+77713120864','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-05 07:28:52','2026-10-05 07:28:52'),(19,'Динара Калиева','user17@ecocity.wsk','+77753192193','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-06 07:28:52','2026-10-06 07:28:52'),(20,'Ильяс Тулегенов','user18@ecocity.wsk','+77773263422','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-07 07:28:52','2026-10-07 07:28:52'),(21,'Камила Рахимова','user19@ecocity.wsk','+77783334751','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-08 07:28:52','2026-10-08 07:28:52'),(22,'Олжас Жаксылыков','user20@ecocity.wsk','+77013406080','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-09 07:28:52','2026-10-09 07:28:52'),(23,'Мария Петренко','user21@ecocity.wsk','+77023477309','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-10 07:28:52','2026-10-10 07:28:52'),(24,'Азамат Исаев','user22@ecocity.wsk','+77053548638','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-11 07:28:52','2026-10-11 07:28:52'),(25,'Гульнара Ибраимова','user23@ecocity.wsk','+77073619967','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-12 07:28:52','2026-10-12 07:28:52'),(26,'Санжар Утепов','user24@ecocity.wsk','+77083681296','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-13 07:28:52','2026-10-13 07:28:52'),(27,'Диана Ли','user25@ecocity.wsk','+77473752525','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-14 07:28:52','2026-10-14 07:28:52'),(28,'Максат Ермеков','user26@ecocity.wsk','+77713823854','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-15 07:28:52','2026-10-15 07:28:52'),(29,'Айжан Бейсенова','user27@ecocity.wsk','+77753895183','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-16 07:28:52','2026-10-16 07:28:52'),(30,'Алексей Морозов','user28@ecocity.wsk','+77773966412','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-17 07:28:52','2026-10-17 07:28:52'),(31,'Лаура Аманжолова','user29@ecocity.wsk','+77784037741','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',0,NULL,NULL,0,NULL,'2026-10-18 07:28:52','2026-10-18 07:28:52'),(32,'Кайрат Шаяхметов','user30@ecocity.wsk','+77014109070','$2y$12$5hZPuZDKIxw3h05m93wZT.IbCP2lVdLNwji.pmjImnc.Pbkeoo9sS','user',1,'Нарушение правил сообщества','2026-12-15 07:28:52',0,NULL,'2026-10-19 07:28:52','2026-10-19 07:28:52');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `volunteer_applications`
--

DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `participation_format` enum('individual','team') COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `prefers_weekday_morning` tinyint(1) NOT NULL DEFAULT '0',
  `prefers_weekday_evening` tinyint(1) NOT NULL DEFAULT '0',
  `prefers_weekend` tinyint(1) NOT NULL DEFAULT '0',
  `comment` text COLLATE utf8mb4_unicode_ci,
  `consented_at` timestamp NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reject_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_applications_user_id_unique` (`user_id`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_status_created_at_index` (`status`,`created_at`),
  KEY `volunteer_applications_email_index` (`email`),
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `volunteer_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `volunteer_applications_team_name_required` CHECK (((`participation_format` = _utf8mb4'individual') or (`team_name` is not null))),
  CONSTRAINT `volunteer_applications_time_selected` CHECK (((0 <> `prefers_weekday_morning`) or (0 <> `prefers_weekday_evening`) or (0 <> `prefers_weekend`)))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `volunteer_applications`
--

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` VALUES (1,'Ербол Касенов','erbol.kassenov@example.kz','+77025551234','individual',NULL,1,0,0,1,'Хочу помогать в уборке парков по выходным.','2026-12-15 07:28:52','pending',NULL,NULL,NULL,NULL,'127.0.0.1','2026-12-15 07:28:52','2026-12-15 07:28:52'),(2,'Светлана Ким','svetlana.kim@example.kz','+77075551235','team','Листопад',4,0,1,1,'Мои друзья уже в команде «Листопад», хочу к ним.','2026-12-16 07:28:52','pending',NULL,NULL,NULL,NULL,'127.0.0.1','2026-12-16 07:28:52','2026-12-16 07:28:52'),(3,'Нурлан Абенов','nurlan.abenov@example.kz','+77475551236','team','Новые лица',3,1,0,0,NULL,'2026-12-17 07:28:52','pending',NULL,NULL,NULL,NULL,'127.0.0.1','2026-12-17 07:28:52','2026-12-17 07:28:52'),(4,'Лаура Аманжолова','user29@ecocity.wsk','+77784037741','individual',NULL,2,0,1,1,'Живу рядом с набережной, готова выходить на уборку берега.','2026-11-28 07:28:52','approved',NULL,1,'2026-11-29 07:28:52',31,'127.0.0.1','2026-11-28 07:28:52','2026-12-18 07:28:53'),(5,'Игорь Сидоренко','igor.sidorenko@example.kz','+77775551237','individual',NULL,3,1,0,0,'Рекламирую свои услуги по вывозу мусора.','2026-12-08 07:28:52','rejected','Заявка содержит рекламу коммерческих услуг и не связана с волонтёрством.',1,'2026-12-09 07:28:52',NULL,'127.0.0.1','2026-12-08 07:28:52','2026-12-18 07:28:53');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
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
-- MySQL dump 10.13  Distrib 8.0.44, for Win64 (x86_64)
--
-- Host: 127.0.1.30    Database: ecocity
-- ------------------------------------------------------
-- Server version	8.0.44

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`),
  CONSTRAINT `sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
