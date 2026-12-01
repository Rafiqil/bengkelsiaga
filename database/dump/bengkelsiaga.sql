-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table bengkelsiaga.cache
DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.cache: ~4 rows (approximately)
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
	('bengkelsiaga-cache-1272a9c6688d3bd3aef9d84695231dc27680532e', 'i:2;', 1796102862),
	('bengkelsiaga-cache-1272a9c6688d3bd3aef9d84695231dc27680532e:timer', 'i:1796102861;', 1796102861),
	('bengkelsiaga-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:3;', 1796099462),
	('bengkelsiaga-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1796099462;', 1796099462);

-- Dumping structure for table bengkelsiaga.cache_locks
DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.cache_locks: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.customers
DROP TABLE IF EXISTS `customers`;
CREATE TABLE IF NOT EXISTS `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customers_phone_index` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.customers: ~0 rows (approximately)
INSERT INTO `customers` (`id`, `name`, `phone`, `email`, `created_at`, `updated_at`) VALUES
	(1, 'rafiqil', '6282211283036', 'rafiqil13092017@gmail.com', '2026-11-29 01:38:42', '2026-11-29 01:38:42');

-- Dumping structure for table bengkelsiaga.failed_jobs
DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.failed_jobs: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.inventory_transactions
DROP TABLE IF EXISTS `inventory_transactions`;
CREATE TABLE IF NOT EXISTS `inventory_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `spare_part_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_transactions_order_id_foreign` (`order_id`),
  KEY `inventory_transactions_user_id_foreign` (`user_id`),
  KEY `inventory_transactions_spare_part_id_created_at_index` (`spare_part_id`,`created_at`),
  CONSTRAINT `inventory_transactions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_transactions_spare_part_id_foreign` FOREIGN KEY (`spare_part_id`) REFERENCES `spare_parts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_transactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.inventory_transactions: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.jobs
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.jobs: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.job_batches
DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE IF NOT EXISTS `job_batches` (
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

-- Dumping data for table bengkelsiaga.job_batches: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.mechanics
DROP TABLE IF EXISTS `mechanics`;
CREATE TABLE IF NOT EXISTS `mechanics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `specialization` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT '0',
  `commission_rate` decimal(5,2) NOT NULL DEFAULT '20.00',
  `last_latitude` decimal(10,7) DEFAULT NULL,
  `last_longitude` decimal(10,7) DEFAULT NULL,
  `last_located_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mechanics_user_id_unique` (`user_id`),
  KEY `mechanics_is_available_index` (`is_available`),
  CONSTRAINT `mechanics_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.mechanics: ~3 rows (approximately)
INSERT INTO `mechanics` (`id`, `user_id`, `phone`, `address`, `specialization`, `is_available`, `commission_rate`, `last_latitude`, `last_longitude`, `last_located_at`, `created_at`, `updated_at`) VALUES
	(1, 3, '081211110001', 'Banda Aceh', 'Motor & Mobil', 1, 20.00, 5.3793236, 95.9611054, '2026-11-29 01:40:38', '2026-11-28 07:49:47', '2026-11-29 01:40:38'),
	(2, 4, '081211110002', 'Banda Aceh', 'Motor', 1, 20.00, NULL, NULL, NULL, '2026-11-28 07:49:47', '2026-11-28 07:49:47'),
	(3, 5, '081211110003', 'Banda Aceh', 'Mobil', 1, 20.00, NULL, NULL, NULL, '2026-11-28 07:49:48', '2026-11-28 07:49:48');

-- Dumping structure for table bengkelsiaga.mechanic_locations
DROP TABLE IF EXISTS `mechanic_locations`;
CREATE TABLE IF NOT EXISTS `mechanic_locations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `mechanic_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `mechanic_locations_mechanic_id_foreign` (`mechanic_id`),
  KEY `mechanic_locations_order_id_recorded_at_index` (`order_id`,`recorded_at`),
  KEY `mechanic_locations_recorded_at_index` (`recorded_at`),
  CONSTRAINT `mechanic_locations_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mechanic_locations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.mechanic_locations: ~2 rows (approximately)
INSERT INTO `mechanic_locations` (`id`, `mechanic_id`, `order_id`, `latitude`, `longitude`, `recorded_at`) VALUES
	(1, 1, 1, 5.3793236, 95.9611054, '2026-11-29 01:40:33'),
	(2, 1, 1, 5.3793236, 95.9611054, '2026-11-29 01:40:38');

-- Dumping structure for table bengkelsiaga.migrations
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.migrations: ~0 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2026_01_01_000001_create_mechanics_table', 1),
	(5, '2026_01_01_000002_create_customers_table', 1),
	(6, '2026_01_01_000003_create_vehicles_table', 1),
	(7, '2026_01_01_000004_create_service_categories_table', 1),
	(8, '2026_01_01_000005_create_services_table', 1),
	(9, '2026_01_01_000006_create_spare_parts_table', 1),
	(10, '2026_01_01_000007_create_orders_table', 1),
	(11, '2026_01_01_000008_create_order_status_histories_table', 1),
	(12, '2026_01_01_000009_create_order_rejections_table', 1),
	(13, '2026_01_01_000010_create_mechanic_locations_table', 1),
	(14, '2026_01_01_000011_create_order_services_table', 1),
	(15, '2026_01_01_000012_create_order_parts_table', 1),
	(16, '2026_01_01_000013_create_inventory_transactions_table', 1),
	(17, '2026_01_01_000014_create_payments_table', 1),
	(18, '2026_01_01_000015_create_receipts_table', 1),
	(19, '2026_01_01_000016_create_reviews_table', 1),
	(20, '2026_01_01_000017_create_order_photos_table', 2),
	(21, '2026_01_01_000018_add_report_indexes', 3);

-- Dumping structure for table bengkelsiaga.orders
DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `vehicle_id` bigint unsigned NOT NULL,
  `mechanic_id` bigint unsigned DEFAULT NULL,
  `service_category_id` bigint unsigned DEFAULT NULL,
  `problem_description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu_mekanik',
  `labor_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `additional_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `additional_cost_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parts_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `mechanic_notes` text COLLATE utf8mb4_unicode_ci,
  `payment_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum_bayar',
  `accepted_at` timestamp NULL DEFAULT NULL,
  `arrived_at` timestamp NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`order_number`),
  KEY `orders_customer_id_foreign` (`customer_id`),
  KEY `orders_vehicle_id_foreign` (`vehicle_id`),
  KEY `orders_service_category_id_foreign` (`service_category_id`),
  KEY `orders_created_at_index` (`created_at`),
  KEY `orders_mechanic_id_status_index` (`mechanic_id`,`status`),
  KEY `orders_status_index` (`status`),
  KEY `orders_payment_status_index` (`payment_status`),
  KEY `orders_status_paid_at_index` (`status`,`paid_at`),
  KEY `orders_completed_at_index` (`completed_at`),
  KEY `orders_cancelled_at_index` (`cancelled_at`),
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `orders_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_service_category_id_foreign` FOREIGN KEY (`service_category_id`) REFERENCES `service_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.orders: ~2 rows (approximately)
INSERT INTO `orders` (`id`, `order_number`, `customer_id`, `vehicle_id`, `mechanic_id`, `service_category_id`, `problem_description`, `notes`, `latitude`, `longitude`, `address`, `status`, `labor_cost`, `additional_cost`, `additional_cost_note`, `parts_total`, `total_amount`, `mechanic_notes`, `payment_status`, `accepted_at`, `arrived_at`, `started_at`, `completed_at`, `paid_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES
	(1, 'BS-2026-001', 1, 1, 1, 3, 'darurat cepat cepat', 'biru', 5.3792869, 95.9609468, 'Sigli, Kota Sigli, Pidie, Aceh, 24111, Indonesia', 'sedang_dikerjakan', 0.00, 0.00, NULL, 0.00, 0.00, NULL, 'belum_bayar', '2026-11-29 01:40:22', '2026-11-29 01:40:36', '2026-11-29 01:40:39', NULL, NULL, NULL, '2026-11-29 01:38:42', '2026-11-29 01:40:39'),
	(2, 'BS-2026-002', 1, 2, 1, 1, 'mesin mata mendadak', 'biru,glee gapui', 5.2956410, 95.9314880, 'Teungoh Seuwiek, Indrajaya, Pidie, Aceh, 24164, Indonesia', 'mekanik_ditemukan', 0.00, 0.00, NULL, 0.00, 0.00, NULL, 'belum_bayar', '2026-11-30 21:30:13', NULL, NULL, NULL, NULL, NULL, '2026-11-30 21:21:54', '2026-11-30 21:30:13');

-- Dumping structure for table bengkelsiaga.order_parts
DROP TABLE IF EXISTS `order_parts`;
CREATE TABLE IF NOT EXISTS `order_parts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `spare_part_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `qty` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_parts_order_id_foreign` (`order_id`),
  KEY `order_parts_spare_part_id_foreign` (`spare_part_id`),
  CONSTRAINT `order_parts_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_parts_spare_part_id_foreign` FOREIGN KEY (`spare_part_id`) REFERENCES `spare_parts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.order_parts: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.order_photos
DROP TABLE IF EXISTS `order_photos`;
CREATE TABLE IF NOT EXISTS `order_photos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_photos_uploaded_by_foreign` (`uploaded_by`),
  KEY `order_photos_order_id_index` (`order_id`),
  CONSTRAINT `order_photos_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_photos_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.order_photos: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.order_rejections
DROP TABLE IF EXISTS `order_rejections`;
CREATE TABLE IF NOT EXISTS `order_rejections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `mechanic_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_rejections_order_id_mechanic_id_unique` (`order_id`,`mechanic_id`),
  KEY `order_rejections_mechanic_id_foreign` (`mechanic_id`),
  CONSTRAINT `order_rejections_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_rejections_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.order_rejections: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.order_services
DROP TABLE IF EXISTS `order_services`;
CREATE TABLE IF NOT EXISTS `order_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `qty` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_services_order_id_foreign` (`order_id`),
  KEY `order_services_service_id_foreign` (`service_id`),
  CONSTRAINT `order_services_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_services_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.order_services: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.order_status_histories
DROP TABLE IF EXISTS `order_status_histories`;
CREATE TABLE IF NOT EXISTS `order_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_status_histories_changed_by_foreign` (`changed_by`),
  KEY `order_status_histories_order_id_created_at_index` (`order_id`,`created_at`),
  CONSTRAINT `order_status_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.order_status_histories: ~7 rows (approximately)
INSERT INTO `order_status_histories` (`id`, `order_id`, `status`, `note`, `changed_by`, `created_at`, `updated_at`) VALUES
	(1, 1, 'menunggu_mekanik', 'Pesanan dibuat oleh pelanggan.', NULL, '2026-11-29 01:38:42', '2026-11-29 01:38:42'),
	(2, 1, 'mekanik_ditemukan', 'Order diterima oleh Budi Santoso.', 3, '2026-11-29 01:40:22', '2026-11-29 01:40:22'),
	(3, 1, 'menuju_lokasi', 'Mekanik berangkat menuju lokasi pelanggan.', 3, '2026-11-29 01:40:28', '2026-11-29 01:40:28'),
	(4, 1, 'mekanik_tiba', 'Mekanik tiba di lokasi.', 3, '2026-11-29 01:40:36', '2026-11-29 01:40:36'),
	(5, 1, 'sedang_dikerjakan', 'Pengerjaan dimulai.', 3, '2026-11-29 01:40:39', '2026-11-29 01:40:39'),
	(6, 2, 'menunggu_mekanik', 'Pesanan dibuat oleh pelanggan.', NULL, '2026-11-30 21:21:54', '2026-11-30 21:21:54'),
	(7, 2, 'mekanik_ditemukan', 'Order diterima oleh Budi Santoso.', 3, '2026-11-30 21:30:13', '2026-11-30 21:30:13');

-- Dumping structure for table bengkelsiaga.password_reset_tokens
DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.password_reset_tokens: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.payments
DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `reference` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT '1',
  `paid_at` timestamp NULL DEFAULT NULL,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_order_id_unique` (`order_id`),
  UNIQUE KEY `payments_reference_unique` (`reference`),
  KEY `payments_confirmed_by_foreign` (`confirmed_by`),
  KEY `payments_status_index` (`status`),
  KEY `payments_status_paid_at_index` (`status`,`paid_at`),
  CONSTRAINT `payments_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.payments: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.receipts
DROP TABLE IF EXISTS `receipts`;
CREATE TABLE IF NOT EXISTS `receipts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned NOT NULL,
  `receipt_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipts_order_id_unique` (`order_id`),
  UNIQUE KEY `receipts_payment_id_unique` (`payment_id`),
  UNIQUE KEY `receipts_receipt_number_unique` (`receipt_number`),
  CONSTRAINT `receipts_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `receipts_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.receipts: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.reviews
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `mechanic_id` bigint unsigned NOT NULL,
  `rating` tinyint unsigned NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `mechanic_feedback` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_order_id_unique` (`order_id`),
  KEY `reviews_mechanic_id_index` (`mechanic_id`),
  CONSTRAINT `reviews_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.reviews: ~0 rows (approximately)

-- Dumping structure for table bengkelsiaga.services
DROP TABLE IF EXISTS `services`;
CREATE TABLE IF NOT EXISTS `services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_category_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `services_service_category_id_foreign` (`service_category_id`),
  KEY `services_is_active_index` (`is_active`),
  CONSTRAINT `services_service_category_id_foreign` FOREIGN KEY (`service_category_id`) REFERENCES `service_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.services: ~6 rows (approximately)
INSERT INTO `services` (`id`, `service_category_id`, `name`, `description`, `price`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 6, 'Panggilan Darurat + Diagnosa', 'Biaya datang ke lokasi dan pemeriksaan awal.', 75000.00, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(2, 2, 'Ganti Aki (Lokasi)', 'Jasa penggantian aki di lokasi.', 40000.00, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(3, 3, 'Tambal Ban Tubeless', 'Tambal ban tubeless di lokasi.', 25000.00, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(4, 1, 'Ganti Busi', 'Jasa penggantian busi.', 20000.00, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(5, 4, 'Servis Rem Darurat', 'Pemeriksaan dan penyetelan rem.', 50000.00, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(6, 5, 'Towing (<10 km)', 'Derek kendaraan ke bengkel.', 150000.00, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48');

-- Dumping structure for table bengkelsiaga.service_categories
DROP TABLE IF EXISTS `service_categories`;
CREATE TABLE IF NOT EXISTS `service_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.service_categories: ~6 rows (approximately)
INSERT INTO `service_categories` (`id`, `name`, `slug`, `created_at`, `updated_at`) VALUES
	(1, 'Mesin', 'mesin', '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(2, 'Kelistrikan / Aki', 'kelistrikan', '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(3, 'Ban & Roda', 'ban-roda', '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(4, 'Rem', 'rem', '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(5, 'Towing', 'towing', '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(6, 'Lainnya', 'lainnya', '2026-11-28 07:49:48', '2026-11-28 07:49:48');

-- Dumping structure for table bengkelsiaga.sessions
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.sessions: ~5 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('0KlMgC7Fv0B6Ubq0ELCff0mpZVoXFixOU0ugmOed', NULL, '2404:c0:5413:f1d9:10b6:bf37:b4a:a490', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Mobile Safari/537.36', 'eyJfdG9rZW4iOiJmMzZWVlhXd1JzY0VHMzRmRFQ4UTRNOUlMaVh0dzRwSlVmV0JmeFp1IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9waGVudGVybWluZS1jb25ncmF0dWxhdGlvbnMtc3ByaW50LWZyaWRheS50cnljbG91ZGZsYXJlLmNvbSIsInJvdXRlIjoiaG9tZSJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1796102283),
	('105fJzNrVJTeWQJoyMmkJLBBX2rJBlthBmx6H4Lr', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJaZG1RVndWYmpraUp0VlpBVGRpMEZsenJRdkV1ZzBOa01JMTZVSGtFIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDAiLCJyb3V0ZSI6ImhvbWUifSwib3JkZXJfYWNjZXNzIjpbIkJTLTIwMjYtMDAyIl19', 1796105955),
	('CthtLgoWA0YtbKdcthTV1yRDVm4sbrRfQ3edw7E9', NULL, '114.122.11.240', 'WhatsApp/2.23.20.0', 'eyJfdG9rZW4iOiJFcE1GVHM2RHAyb1Q2dVB6MVhhcXVLU25NZTlBVmlOMzVIS2VqUE02IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9waGVudGVybWluZS1jb25ncmF0dWxhdGlvbnMtc3ByaW50LWZyaWRheS50cnljbG91ZGZsYXJlLmNvbSIsInJvdXRlIjoiaG9tZSJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1796102040),
	('oUHHgxfS2Uq9TTVQHrUiF94jC45r7UN144pBwY0S', 3, '125.165.42.99', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJkWjU5YTM5dndvcnZHdGRVSGMwTkVtNE1aSVVZVVBLOXR0N0xOZVA4IiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL3BoZW50ZXJtaW5lLWNvbmdyYXR1bGF0aW9ucy1zcHJpbnQtZnJpZGF5LnRyeWNsb3VkZmxhcmUuY29tXC9tZWthbmlrXC9vcmRlclwvMiIsInJvdXRlIjoibWVjaGFuaWMuam9icy5zaG93In0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjozLCJwYXNzd29yZF9oYXNoX3dlYiI6IjA0MjYxZmNmNWNmNzlhMWI2NjViYjYxOGU0NjIxZGU0NjQ5YTdhYjU3OGRhYTVkNDNiMDQyYmUwYjkyMDE2YzAifQ==', 1796102862),
	('RVC8e5yScUL0WVjDRIFvRFewb5hRIDBxBpc1Sxfp', NULL, '114.122.11.240', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'eyJfdG9rZW4iOiJHY0lZWWJ3QkdoMEp5VmNBRGJUbVU4aGNzaXY0c0VTRW1SbDFZUzhXIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9waGVudGVybWluZS1jb25ncmF0dWxhdGlvbnMtc3ByaW50LWZyaWRheS50cnljbG91ZGZsYXJlLmNvbSIsInJvdXRlIjoiaG9tZSJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1796102042);

-- Dumping structure for table bengkelsiaga.spare_parts
DROP TABLE IF EXISTS `spare_parts`;
CREATE TABLE IF NOT EXISTS `spare_parts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'semua',
  `price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stock` int unsigned NOT NULL DEFAULT '0',
  `min_stock` int unsigned NOT NULL DEFAULT '5',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `spare_parts_sku_unique` (`sku`),
  KEY `spare_parts_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.spare_parts: ~5 rows (approximately)
INSERT INTO `spare_parts` (`id`, `sku`, `name`, `vehicle_type`, `price`, `stock`, `min_stock`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'AKI-12V5', 'Aki Kering 12V 5Ah (Motor)', 'motor', 215000.00, 12, 3, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(2, 'BUSI-NGK', 'Busi NGK Standar', 'semua', 25000.00, 40, 10, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(3, 'BAN-DLM', 'Ban Dalam Motor', 'motor', 30000.00, 20, 5, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(4, 'KMP-DPN', 'Kampas Rem Depan', 'motor', 85000.00, 15, 5, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48'),
	(5, 'OLI-1L', 'Oli Mesin 1L', 'semua', 60000.00, 30, 8, 1, '2026-11-28 07:49:48', '2026-11-28 07:49:48');

-- Dumping structure for table bengkelsiaga.users
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mechanic',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.users: ~5 rows (approximately)
INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `role`, `is_active`, `remember_token`, `created_at`, `updated_at`) VALUES
	(1, 'Administrator', 'admin', 'admin@bengkelsiaga.test', '$2y$12$rvlc7SkSVsu2KHVjXuO3i.BpuobSEP7VNC2MKTz18BNP0/w.xgNrG', 'admin', 1, NULL, '2026-11-28 07:49:47', '2026-11-28 07:49:47'),
	(2, 'Kasir Utama', 'kasir', 'kasir@bengkelsiaga.test', '$2y$12$ojStBN/9t7G856k6kaWVwO5PFkJEb0xWKWDtEQZC3WIuZeAc2nVya', 'cashier', 1, NULL, '2026-11-28 07:49:47', '2026-11-28 07:49:47'),
	(3, 'Budi Santoso', 'budi', 'budi@bengkelsiaga.test', '$2y$12$9k1q1yhjeaN4lowlygzbHOiY/GpSu0o.anh/bDuLb7TUDF0CwDAu.', 'mechanic', 1, NULL, '2026-11-28 07:49:47', '2026-11-28 07:49:47'),
	(4, 'Hendra Wijaya', 'hendra', 'hendra@bengkelsiaga.test', '$2y$12$wKMYsejWwGQMjYZAy2eyoOdkX.z0zEPHCoRMr.fuQjk9GR9aO8n9W', 'mechanic', 1, NULL, '2026-11-28 07:49:47', '2026-11-28 07:49:47'),
	(5, 'Agus Prayitno', 'agus', 'agus@bengkelsiaga.test', '$2y$12$LWdzg7UVEW6Ck6sqmwnTe.7KNYHKWCUT5mcSrw9VnBcLlG0/aGw22', 'mechanic', 1, NULL, '2026-11-28 07:49:48', '2026-11-28 07:49:48');

-- Dumping structure for table bengkelsiaga.vehicles
DROP TABLE IF EXISTS `vehicles`;
CREATE TABLE IF NOT EXISTS `vehicles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint unsigned NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plate_number` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vehicles_customer_id_foreign` (`customer_id`),
  KEY `vehicles_plate_number_index` (`plate_number`),
  CONSTRAINT `vehicles_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table bengkelsiaga.vehicles: ~1 rows (approximately)
INSERT INTO `vehicles` (`id`, `customer_id`, `type`, `brand`, `model`, `plate_number`, `created_at`, `updated_at`) VALUES
	(1, 1, 'motor', 'Scoppy', '2020', 'BL 1234', '2026-11-29 01:38:42', '2026-11-29 01:38:42'),
	(2, 1, 'motor', 'Scoppy', '2020', 'BL 2345', '2026-11-30 21:21:54', '2026-11-30 21:21:54');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
