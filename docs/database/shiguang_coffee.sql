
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
DROP TABLE IF EXISTS `addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `addresses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `label` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `detail` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `addresses_user_id_foreign` (`user_id`),
  CONSTRAINT `addresses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `addresses` WRITE;
/*!40000 ALTER TABLE `addresses` DISABLE KEYS */;
INSERT INTO `addresses` VALUES (1,1,'公司','晚风','13800138000','滨江互联网产业园 3 号楼 12 层',1,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(2,1,'家','晚风','13800138000','湖滨路 88 号 万象城 A 座 1203',0,'2026-12-27 18:27:26','2026-12-27 18:27:26');
/*!40000 ALTER TABLE `addresses` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `banners` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned DEFAULT NULL,
  `kicker` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtitle` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `banners_product_id_foreign` (`product_id`),
  CONSTRAINT `banners_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `banners` WRITE;
/*!40000 ALTER TABLE `banners` DISABLE KEYS */;
INSERT INTO `banners` VALUES (1,6,'秋 日 限 定','桂花燕麦拿铁','第二杯半价 · 仅限本周','/assets/xd/8c7450ef55548ae4eade8bdef3c9a49e.jpg',1,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(2,10,'本 周 新 品','黑巧燕麦摩卡','浓郁可可 · 暖冬上线','/assets/xd/cd88f67a8d115704e0e8a7ba5a6d884d.jpg',2,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(3,11,'店 长 推 荐','日晒花魁手冲','花香与莓果 · 单一产地','/assets/xd/b0d6f7e1371aaedaecf84e33039860e6.jpg',3,1,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `banners` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `spec_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed',
  `spec_text` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` json DEFAULT NULL,
  `qty` int unsigned NOT NULL DEFAULT '1',
  `unit_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_items_cart_id_product_id_spec_key_unique` (`cart_id`,`product_id`,`spec_key`),
  KEY `cart_items_product_id_foreign` (`product_id`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
INSERT INTO `cart_items` VALUES (1,1,1,'big-hot-half','大杯 · 热饮 · 半糖','{\"cup\": \"big\", \"temp\": \"hot\", \"sugar\": \"half\"}',1,36.00,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(2,1,4,'fixed','现烤 · 加热',NULL,1,18.00,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(3,1,2,'big-ice-none','大杯 · 冰饮 · 无糖','{\"cup\": \"big\", \"temp\": \"ice\", \"sugar\": \"none\"}',1,24.00,'2026-12-27 18:27:26','2026-12-27 18:27:26');
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `carts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `note` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coupon_mode` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'auto',
  `user_coupon_id` bigint unsigned DEFAULT NULL,
  `invoice_title` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `carts_user_id_unique` (`user_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
INSERT INTO `carts` VALUES (1,1,'少冰 · 需要餐具','auto',NULL,NULL,'2026-12-27 18:27:26','2026-12-27 18:27:26');
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'coffee','咖啡',1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(2,'tea','茶饮',2,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(3,'dessert','甜点',3,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed',
  `value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `min_order` decimal(10,2) NOT NULL DEFAULT '0.00',
  `max_discount` decimal(10,2) DEFAULT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `description` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `is_claimable` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`),
  KEY `coupons_product_id_foreign` (`product_id`),
  CONSTRAINT `coupons_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
INSERT INTO `coupons` VALUES (1,'COFFEE6','咖啡时光券','fixed',6.00,50.00,NULL,NULL,'满 50 元减 6 元，全场饮品甜品通用','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(2,'SHARE12','双杯分享券','fixed',12.00,80.00,NULL,NULL,'满 80 元减 12 元，和同事分享更划算','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(3,'WEEKEND20','周末悠享券','fixed',20.00,100.00,NULL,NULL,'满 100 元减 20 元，周末慢下来喝一杯','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(4,'DESSERT4','甜品抵扣券','fixed',4.00,20.00,NULL,NULL,'满 20 元减 4 元，搭配咖啡一起点更配','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(5,'DRINK90','饮品9折券','percent',10.00,40.00,5.00,NULL,'满 40 元享 9 折，最高减 5 元','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(6,'NEW88','新客尝鲜券','fixed',8.00,88.00,NULL,NULL,'满 88 元减 8 元','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(7,'FIRST8','首单立减券','fixed',8.00,0.00,NULL,NULL,'首单立减 8 元，任意饮品可用','2027-12-31',1,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(8,'REDEEM_OAT','燕麦拿铁兑换券','free_item',0.00,0.00,NULL,1,'凭券兑换一杯燕麦拿铁（抵扣该商品最低单价）','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(9,'REDEEM_CROISSANT','黄油可颂兑换券','free_item',0.00,0.00,NULL,4,'凭券兑换一只黄油可颂（抵扣该商品最低单价）','2027-12-31',0,1,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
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
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `favorites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `favorites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `favorites_user_id_product_id_unique` (`user_id`,`product_id`),
  KEY `favorites_product_id_foreign` (`product_id`),
  CONSTRAINT `favorites_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `favorites` WRITE;
/*!40000 ALTER TABLE `favorites` DISABLE KEYS */;
INSERT INTO `favorites` VALUES (1,1,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(2,1,2,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(3,1,3,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(4,1,4,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(5,1,5,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(6,1,6,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(7,1,8,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(8,1,9,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(9,1,10,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(10,1,11,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(11,1,12,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(12,1,14,'2026-12-27 18:27:26','2026-12-27 18:27:26');
/*!40000 ALTER TABLE `favorites` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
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
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_01_000001_create_shiguang_tables',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `name` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `spec_text` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` json DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `qty` int unsigned NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,1,1,'燕麦拿铁','/assets/xd/9c48604b4cf8af5fc69976962f053297.jpg','大杯 · 热饮 · 半糖','{\"cup\": \"big\", \"temp\": \"hot\", \"sugar\": \"half\"}',36.00,1,36.00,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(2,1,4,'黄油可颂','/assets/xd/bebcdd36e5d1b5b776be2c924a3a50ff.jpg','现烤 · 加热',NULL,18.00,1,18.00,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(3,2,2,'冰美式','/assets/xd/e1ab71a86be061afd2f4a43aae404b46.jpg','大杯 · 冰饮 · 无糖','{\"cup\": \"big\", \"temp\": \"ice\", \"sugar\": \"none\"}',24.00,1,24.00,'2026-12-27 18:27:26','2026-12-27 18:27:26'),(4,2,9,'芝士蛋糕','/assets/xd/040b451aae2727c6f4bf27cc270b1510.jpg','冷藏 · 即食',NULL,22.00,1,22.00,'2026-12-27 18:27:26','2026-12-27 18:27:26');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `store_id` bigint unsigned NOT NULL,
  `pickup_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pickup_date` date DEFAULT NULL,
  `pickup_time` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_title` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'wechat',
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `packing_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'making',
  `user_coupon_id` bigint unsigned DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `is_reviewed` tinyint(1) NOT NULL DEFAULT '0',
  `after_sale_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_no_unique` (`order_no`),
  UNIQUE KEY `orders_pickup_unique` (`store_id`,`pickup_date`,`pickup_code`),
  KEY `orders_user_id_foreign` (`user_id`),
  CONSTRAINT `orders_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'SG202612050001',1,1,'A28','2026-12-28','10:45','少冰，谢谢',NULL,'wechat',54.00,0.00,0.00,54.00,'making',NULL,'2026-12-27 18:27:26',NULL,0,NULL,'2026-12-28 02:32:00','2026-12-27 18:27:26'),(2,'SG202612080002',1,1,'B16','2026-12-08','14:15',NULL,NULL,'wechat',46.00,0.00,2.00,48.00,'completed',NULL,'2026-12-08 07:20:00','2026-12-08 07:45:00',1,NULL,'2026-12-08 07:20:00','2026-12-08 07:20:00');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `name` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_en` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `series` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `short_desc` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `image` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` decimal(2,1) NOT NULL DEFAULT '4.8',
  `rating_count` int unsigned NOT NULL DEFAULT '0',
  `tag` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fixed_spec` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `options` json DEFAULT NULL,
  `defaults` json DEFAULT NULL,
  `is_drink` tinyint(1) NOT NULL DEFAULT '1',
  `is_menu` tinyint(1) NOT NULL DEFAULT '1',
  `is_addon` tinyint(1) NOT NULL DEFAULT '0',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `products_category_id_foreign` (`category_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,'燕麦拿铁','OAT LATTE','拿铁','丝滑燕麦奶 · 双份浓缩','双份浓缩与丝绒燕麦奶交融，表层撒入现磨肉桂，入口绵密，回甘悠长。',32.00,'/assets/xd/9c48604b4cf8af5fc69976962f053297.jpg',4.8,268,'招牌',NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 4, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 8, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"hot\", \"sugar\": \"half\"}',1,1,0,1,1,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(2,1,'冰美式','ICED AMERICANO','美式','埃塞俄比亚豆 · 柑橘尾韵','埃塞俄比亚耶加雪菲冷萃基底，柑橘与莓果尾韵，清爽不苦涩。',22.00,'/assets/xd/e1ab71a86be061afd2f4a43aae404b46.jpg',4.7,186,NULL,NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 2, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 4, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"ice\", \"sugar\": \"none\"}',1,1,0,0,1,2,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(3,1,'桂花冷萃','OSMANTHUS COLD BREW','特调','12 小时冷萃 · 桂花蜜','12 小时慢冷萃，融入手熬桂花蜜，花香清雅，冰爽顺滑。',30.00,'/assets/xd/c22ae75622546b10a0fe3e960a0eeff7.jpg',4.9,152,'限定',NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 4, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 8, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"ice\", \"sugar\": \"half\"}',1,1,0,0,1,3,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(4,3,'黄油可颂','BUTTER CROISSANT','甜点','每日现烤 · 三十二层','每日现烤，三十二层起酥，黄油香气与酥脆口感层层递进。',18.00,'/assets/xd/bebcdd36e5d1b5b776be2c924a3a50ff.jpg',4.8,203,NULL,'现烤 · 加热',NULL,NULL,0,1,1,1,1,4,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(5,3,'提拉米苏','TIRAMISU','甜点','马斯卡彭 · 酒香手指饼','马斯卡彭芝士与酒香手指饼层层叠叠，撒上可可粉，绵密不腻。',26.00,'/assets/xd/1db67a23b3f83429609da8a78d38436e.jpg',4.9,141,NULL,'冷藏 · 即食',NULL,NULL,0,1,0,0,1,5,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(6,1,'桂花燕麦拿铁','OSMANTHUS OAT LATTE','拿铁','金桂飘香 · 燕麦柔滑','当季金桂与燕麦奶相遇，一杯喝到整个秋天的温柔。',34.00,'/assets/xd/8c7450ef55548ae4eade8bdef3c9a49e.jpg',4.9,97,'限定',NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 4, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 8, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"hot\", \"sugar\": \"half\"}',1,1,0,0,1,6,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(7,2,'茉莉初雪','JASMINE SNOW','茶饮','茉莉雪芽 · 清爽回甘','茉莉雪芽冷萃茶底，清透花香，尾韵回甘。',24.00,'/assets/xd/c22ae75622546b10a0fe3e960a0eeff7.jpg',4.6,74,'新品',NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 3, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 6, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"ice\", \"sugar\": \"half\"}',1,1,0,0,1,7,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(8,2,'蜜桃乌龙','PEACH OOLONG','茶饮','白桃果香 · 乌龙茶底','白桃果香与炭焙乌龙交织，甜美不腻。',26.00,'/assets/xd/b0d6f7e1371aaedaecf84e33039860e6.jpg',4.7,88,NULL,NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 3, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 6, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"ice\", \"sugar\": \"half\"}',1,1,0,0,1,8,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(9,3,'芝士蛋糕','CHEESECAKE','甜点','蓝莓果酱 · 绵密奶香','绵密奶香芝士搭配自制蓝莓果酱，酸甜平衡。',22.00,'/assets/xd/040b451aae2727c6f4bf27cc270b1510.jpg',4.8,112,'新品','冷藏 · 即食',NULL,NULL,0,0,1,0,1,9,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(10,1,'黑巧燕麦摩卡','DARK MOCHA','拿铁','黑巧挂壁 · 浓郁可可','70% 黑巧与浓缩咖啡、燕麦奶融合，浓郁可可香。',36.00,'/assets/xd/cd88f67a8d115704e0e8a7ba5a6d884d.jpg',4.9,66,'新品',NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 4, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 8, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"hot\", \"sugar\": \"half\"}',1,0,0,0,1,10,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(11,1,'日晒花魁手冲','ETHIOPIA HAMBELLA','美式','花香与莓果 · 单一产地','日晒花魁单一产地手冲，花香与莓果调性明亮。',38.00,'/assets/xd/b0d6f7e1371aaedaecf84e33039860e6.jpg',4.9,58,'限定',NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 4, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 8, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"hot\", \"sugar\": \"none\"}',1,0,0,0,1,11,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(12,1,'生椰拿铁','COCONUT LATTE','拿铁','生椰乳 · 丝滑清甜','生椰乳与浓缩咖啡碰撞，清甜丝滑，夏日人气之选。',30.00,'/assets/xd/c22ae75622546b10a0fe3e960a0eeff7.jpg',4.7,131,NULL,NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 4, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 8, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"ice\", \"sugar\": \"half\"}',1,0,0,0,1,12,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(13,1,'焦糖玛奇朵','CARAMEL MACCHIATO','拿铁','焦糖香气 · 绵密奶泡','手熬焦糖与绵密奶泡，香甜醇厚。',32.00,'/assets/xd/9c48604b4cf8af5fc69976962f053297.jpg',4.8,120,NULL,NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 4, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 8, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"hot\", \"sugar\": \"half\"}',1,0,0,0,1,13,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(14,2,'抹茶拿铁','MATCHA LATTE','茶饮','宇治抹茶 · 微苦回甘','宇治抹茶与鲜奶调制，茶香馥郁，微苦回甘。',28.00,'/assets/xd/c22ae75622546b10a0fe3e960a0eeff7.jpg',4.7,45,NULL,NULL,'{\"cup\": [{\"key\": \"mid\", \"delta\": 0, \"label\": \"中杯\"}, {\"key\": \"big\", \"delta\": 3, \"label\": \"大杯\"}, {\"key\": \"xl\", \"delta\": 6, \"label\": \"超大杯\"}], \"temp\": [{\"key\": \"hot\", \"delta\": 0, \"label\": \"热饮\"}, {\"key\": \"ice\", \"delta\": 0, \"label\": \"冰饮\"}], \"sugar\": [{\"key\": \"norm\", \"delta\": 0, \"label\": \"标准糖\"}, {\"key\": \"half\", \"delta\": 0, \"label\": \"半糖\"}, {\"key\": \"none\", \"delta\": 0, \"label\": \"无糖\"}]}','{\"cup\": \"mid\", \"temp\": \"hot\", \"sugar\": \"half\"}',1,0,0,0,1,14,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `rewards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rewards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `points_cost` int unsigned NOT NULL,
  `coupon_id` bigint unsigned NOT NULL,
  `sort` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rewards_coupon_id_foreign` (`coupon_id`),
  CONSTRAINT `rewards_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `rewards` WRITE;
/*!40000 ALTER TABLE `rewards` DISABLE KEYS */;
INSERT INTO `rewards` VALUES (1,'燕麦拿铁兑换券',800,8,1,1,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(2,'黄油可颂兑换券',500,9,2,1,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `rewards` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `search_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `search_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `keyword` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `search_histories_user_id_keyword_index` (`user_id`,`keyword`),
  CONSTRAINT `search_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `search_histories` WRITE;
/*!40000 ALTER TABLE `search_histories` DISABLE KEYS */;
INSERT INTO `search_histories` VALUES (1,1,'可颂','2026-12-27 18:27:26','2026-12-27 18:27:26'),(2,1,'大杯冰美式','2026-12-27 18:27:26','2026-12-27 18:27:26'),(3,1,'燕麦拿铁','2026-12-27 18:27:26','2026-12-27 18:27:26');
/*!40000 ALTER TABLE `search_histories` ENABLE KEYS */;
UNLOCK TABLES;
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
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('52EUdLXYR74W0JXguobecvWHpoSSVOaHbJXQlhBy',NULL,'127.0.0.1','curl/8.23.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiUDgxNGZNeW5wOGUwelYyTEJNT3FqYnhTZ0tTVm44emtKcnkyTDNrUCI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czoyOToiaHR0cDovLzEyNy4wLjAuMTo4MDAxL3Byb2ZpbGUiO31zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czoyOToiaHR0cDovLzEyNy4wLjAuMTo4MDAxL3Byb2ZpbGUiO3M6NToicm91dGUiO047fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1798396055),('Ia9gEnVNCuyXBHZgT5ovlej7GhA32cz1QjR5x513',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.10248','YTozOntzOjY6Il90b2tlbiI7czo0MDoiVDBYeHFvMU5jdHpzNE1ubmxRbGxlOFFGMFQ0aHpxQ1FldFllRzZTTSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMSI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798396051),('IAz7IDUGJE5YycNmLy9RX9l98RbyQwiVF3R9grjJ',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; zh-CN) WindowsPowerShell/5.1.26100.10248','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUnJEV0R3cU8wcVpsdHBxUFhPV0N3YUgydXZsam1GV2NlaWRnWndIaiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMS9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1798396051);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `stores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stores` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `distance_text` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '距你 320m',
  `hours_text` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '营业至 22:00',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `stores` WRITE;
/*!40000 ALTER TABLE `stores` DISABLE KEYS */;
INSERT INTO `stores` VALUES (1,'拾光咖啡 · 万象城店','湖滨路 88 号 L1-12','距你 320m','营业至 22:00','/assets/xd/27ba7119a84fa15097afeaada0eb3fef.jpg',1,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `stores` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `coupon_id` bigint unsigned NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unused',
  `claimed_at` timestamp NULL DEFAULT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_coupons_coupon_id_foreign` (`coupon_id`),
  KEY `user_coupons_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `user_coupons_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_coupons_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_coupons` WRITE;
/*!40000 ALTER TABLE `user_coupons` DISABLE KEYS */;
INSERT INTO `user_coupons` VALUES (1,1,1,'unused','2026-12-17 18:27:25',NULL,NULL,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(2,1,2,'unused','2026-12-18 18:27:25',NULL,NULL,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(3,1,3,'unused','2026-12-19 18:27:25',NULL,NULL,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(4,1,4,'unused','2026-12-20 18:27:25',NULL,NULL,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(5,1,5,'unused','2026-12-21 18:27:25',NULL,NULL,'2026-12-27 18:27:25','2026-12-27 18:27:25'),(6,1,6,'unused','2026-12-22 18:27:25',NULL,NULL,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `user_coupons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nickname` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `points` int unsigned NOT NULL DEFAULT '0',
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `growth_value` int unsigned NOT NULL DEFAULT '0',
  `member_level` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'silver',
  `is_demo` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_phone_unique` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'晚风','13800138000','$2y$12$25UUKPwJsFTZqhlp6jCAmud1lxNhbDkeJw1F/7ZRyQDquuk0xniFm','/assets/xd/ca507d31d7a6bef27f3b52056fc55cfc.jpg',1280,188.00,560,'gold',1,NULL,'2026-12-27 18:27:25','2026-12-27 18:27:25');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

