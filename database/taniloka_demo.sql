-- TaniLoka: skema dan DATA CONTOH (dummy). Akun demo: pemilik / kasir, kata sandi TaniLoka123.
CREATE DATABASE IF NOT EXISTS taniloka_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE taniloka_demo;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `categories` VALUES (4,'Alat Pertanian');
INSERT INTO `categories` VALUES (2,'Benih');
INSERT INTO `categories` VALUES (3,'Pestisida');
INSERT INTO `categories` VALUES (1,'Pupuk');
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `price` int(10) unsigned NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `unit` varchar(20) NOT NULL DEFAULT 'pcs',
  `low_stock_threshold` int(11) NOT NULL DEFAULT 5,
  `description` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `chk_products_stock` CHECK (`stock` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `products` VALUES (1,'TL-0001','Pupuk Urea 50 kg',1,390000,15,'karung',5,'Pupuk nitrogen untuk padi dan palawija.',1);
INSERT INTO `products` VALUES (2,'TL-0002','Pupuk NPK 50 kg',1,420000,19,'karung',5,'Pupuk majemuk NPK.',1);
INSERT INTO `products` VALUES (3,'TL-0003','Benih Padi Unggul 5 kg',2,85000,43,'pak',10,'Benih padi varietas unggul.',1);
INSERT INTO `products` VALUES (4,'TL-0004','Benih Cabai Rawit 10 g',2,28000,67,'sachet',10,NULL,1);
INSERT INTO `products` VALUES (5,'TL-0005','Benih Kangkung 100 g',2,22000,22,'pak',5,NULL,1);
INSERT INTO `products` VALUES (6,'TL-0006','Insektisida Cair 250 ml',3,65000,27,'botol',6,'Untuk hama ulat dan wereng.',1);
INSERT INTO `products` VALUES (7,'TL-0007','Herbisida 1 L',3,98000,4,'botol',6,'Pembasmi gulma.',1);
INSERT INTO `products` VALUES (8,'TL-0008','Cangkul',4,85000,18,'pcs',3,NULL,1);
INSERT INTO `products` VALUES (9,'TL-0009','Sabit',4,35000,18,'pcs',4,NULL,1);
INSERT INTO `products` VALUES (10,'TL-0010','Sprayer Punggung 16 L',4,265000,0,'unit',2,'Alat semprot manual.',1);
DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sale_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `product_name_snapshot` varchar(100) NOT NULL,
  `unit_price` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `subtotal` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_items_sale` (`sale_id`),
  KEY `idx_items_product` (`product_id`),
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `sale_items` VALUES (1,1,1,'Pupuk Urea 50 kg',390000,1,390000);
INSERT INTO `sale_items` VALUES (2,1,7,'Herbisida 1 L',98000,1,98000);
INSERT INTO `sale_items` VALUES (3,1,8,'Cangkul',85000,1,85000);
INSERT INTO `sale_items` VALUES (4,2,4,'Benih Cabai Rawit 10 g',28000,1,28000);
INSERT INTO `sale_items` VALUES (5,2,5,'Benih Kangkung 100 g',22000,1,22000);
INSERT INTO `sale_items` VALUES (6,3,8,'Cangkul',85000,3,255000);
INSERT INTO `sale_items` VALUES (7,3,9,'Sabit',35000,3,105000);
INSERT INTO `sale_items` VALUES (8,3,10,'Sprayer Punggung 16 L',265000,3,795000);
INSERT INTO `sale_items` VALUES (9,4,9,'Sabit',35000,1,35000);
INSERT INTO `sale_items` VALUES (10,5,5,'Benih Kangkung 100 g',22000,2,44000);
INSERT INTO `sale_items` VALUES (11,5,8,'Cangkul',85000,3,255000);
INSERT INTO `sale_items` VALUES (12,6,2,'Pupuk NPK 50 kg',420000,1,420000);
INSERT INTO `sale_items` VALUES (13,6,10,'Sprayer Punggung 16 L',265000,2,530000);
INSERT INTO `sale_items` VALUES (14,7,4,'Benih Cabai Rawit 10 g',28000,2,56000);
INSERT INTO `sale_items` VALUES (15,7,9,'Sabit',35000,2,70000);
INSERT INTO `sale_items` VALUES (16,7,10,'Sprayer Punggung 16 L',265000,3,795000);
INSERT INTO `sale_items` VALUES (17,8,1,'Pupuk Urea 50 kg',390000,2,780000);
INSERT INTO `sale_items` VALUES (18,8,2,'Pupuk NPK 50 kg',420000,1,420000);
INSERT INTO `sale_items` VALUES (19,8,3,'Benih Padi Unggul 5 kg',85000,1,85000);
INSERT INTO `sale_items` VALUES (20,9,2,'Pupuk NPK 50 kg',420000,3,1260000);
INSERT INTO `sale_items` VALUES (21,9,6,'Insektisida Cair 250 ml',65000,3,195000);
INSERT INTO `sale_items` VALUES (22,9,7,'Herbisida 1 L',98000,3,294000);
INSERT INTO `sale_items` VALUES (23,10,5,'Benih Kangkung 100 g',22000,1,22000);
INSERT INTO `sale_items` VALUES (24,10,9,'Sabit',35000,3,105000);
INSERT INTO `sale_items` VALUES (25,11,3,'Benih Padi Unggul 5 kg',85000,1,85000);
INSERT INTO `sale_items` VALUES (26,11,7,'Herbisida 1 L',98000,1,98000);
INSERT INTO `sale_items` VALUES (27,11,9,'Sabit',35000,1,35000);
INSERT INTO `sale_items` VALUES (28,12,6,'Insektisida Cair 250 ml',65000,2,130000);
INSERT INTO `sale_items` VALUES (29,12,7,'Herbisida 1 L',98000,2,196000);
INSERT INTO `sale_items` VALUES (30,13,9,'Sabit',35000,1,35000);
INSERT INTO `sale_items` VALUES (31,14,4,'Benih Cabai Rawit 10 g',28000,1,28000);
INSERT INTO `sale_items` VALUES (32,14,5,'Benih Kangkung 100 g',22000,3,66000);
INSERT INTO `sale_items` VALUES (33,15,5,'Benih Kangkung 100 g',22000,2,44000);
INSERT INTO `sale_items` VALUES (34,15,6,'Insektisida Cair 250 ml',65000,3,195000);
INSERT INTO `sale_items` VALUES (35,15,7,'Herbisida 1 L',98000,1,98000);
DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_number` varchar(30) NOT NULL,
  `cashier_id` int(10) unsigned NOT NULL,
  `transaction_date` datetime NOT NULL,
  `total` bigint(20) unsigned NOT NULL,
  `amount_paid` bigint(20) unsigned NOT NULL,
  `change_amount` bigint(20) unsigned NOT NULL,
  `status` enum('completed','cancelled') NOT NULL DEFAULT 'completed',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sales_transaction_number` (`transaction_number`),
  KEY `idx_sales_date` (`transaction_date`),
  KEY `idx_sales_cashier` (`cashier_id`),
  CONSTRAINT `fk_sales_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `sales` VALUES (1,'TL-20261216-0001',2,'2026-12-16 09:29:15',573000,600000,27000,'completed');
INSERT INTO `sales` VALUES (2,'TL-20261216-0002',2,'2026-12-16 09:02:46',50000,50000,0,'cancelled');
INSERT INTO `sales` VALUES (3,'TL-20261217-0001',2,'2026-12-17 15:16:38',1155000,1200000,45000,'completed');
INSERT INTO `sales` VALUES (4,'TL-20261217-0002',2,'2026-12-17 12:21:48',35000,50000,15000,'completed');
INSERT INTO `sales` VALUES (5,'TL-20261218-0001',2,'2026-12-18 17:23:36',299000,300000,1000,'completed');
INSERT INTO `sales` VALUES (6,'TL-20261218-0002',2,'2026-12-18 13:51:37',950000,950000,0,'completed');
INSERT INTO `sales` VALUES (7,'TL-20261219-0001',2,'2026-12-19 09:22:02',921000,950000,29000,'completed');
INSERT INTO `sales` VALUES (8,'TL-20261219-0002',2,'2026-12-19 12:41:23',1285000,1300000,15000,'completed');
INSERT INTO `sales` VALUES (9,'TL-20261219-0003',2,'2026-12-19 10:01:15',1749000,1750000,1000,'completed');
INSERT INTO `sales` VALUES (10,'TL-20261219-0004',2,'2026-12-19 09:53:49',127000,150000,23000,'completed');
INSERT INTO `sales` VALUES (11,'TL-20261220-0001',2,'2026-12-20 16:55:15',218000,250000,32000,'completed');
INSERT INTO `sales` VALUES (12,'TL-20261220-0002',2,'2026-12-20 14:00:14',326000,350000,24000,'completed');
INSERT INTO `sales` VALUES (13,'TL-20261221-0001',2,'2026-12-21 17:22:45',35000,50000,15000,'completed');
INSERT INTO `sales` VALUES (14,'TL-20261221-0002',2,'2026-12-21 17:47:45',94000,100000,6000,'completed');
INSERT INTO `sales` VALUES (15,'TL-20261221-0003',2,'2026-12-21 18:12:45',337000,350000,13000,'completed');
DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `type` enum('initial','sale','cancel','adjustment') NOT NULL,
  `quantity_change` int(11) NOT NULL,
  `stock_after` int(11) NOT NULL,
  `sale_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_moves_product` (`product_id`),
  KEY `idx_moves_created` (`created_at`),
  KEY `idx_moves_sale` (`sale_id`),
  KEY `fk_moves_user` (`user_id`),
  CONSTRAINT `fk_moves_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_moves_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_moves_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `stock_movements` VALUES (1,1,1,'initial',18,18,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (2,2,1,'initial',24,24,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (3,3,1,'initial',45,45,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (4,4,1,'initial',70,70,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (5,5,1,'initial',30,30,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (6,6,1,'initial',35,35,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (7,7,1,'initial',12,12,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (8,8,1,'initial',15,15,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (9,9,1,'initial',20,20,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (10,10,1,'initial',8,8,NULL,'2026-12-14 18:37:45');
INSERT INTO `stock_movements` VALUES (11,1,2,'sale',-1,17,1,'2026-12-16 09:29:15');
INSERT INTO `stock_movements` VALUES (12,7,2,'sale',-1,11,1,'2026-12-16 09:29:15');
INSERT INTO `stock_movements` VALUES (13,8,2,'sale',-1,14,1,'2026-12-16 09:29:15');
INSERT INTO `stock_movements` VALUES (14,4,2,'sale',-1,69,2,'2026-12-16 09:02:46');
INSERT INTO `stock_movements` VALUES (15,5,2,'sale',-1,29,2,'2026-12-16 09:02:46');
INSERT INTO `stock_movements` VALUES (16,8,2,'sale',-3,11,3,'2026-12-17 15:16:38');
INSERT INTO `stock_movements` VALUES (17,9,2,'sale',-3,17,3,'2026-12-17 15:16:38');
INSERT INTO `stock_movements` VALUES (18,10,2,'sale',-3,5,3,'2026-12-17 15:16:38');
INSERT INTO `stock_movements` VALUES (19,9,2,'sale',-1,16,4,'2026-12-17 12:21:48');
INSERT INTO `stock_movements` VALUES (20,5,2,'sale',-2,27,5,'2026-12-18 17:23:36');
INSERT INTO `stock_movements` VALUES (21,8,2,'sale',-3,8,5,'2026-12-18 17:23:36');
INSERT INTO `stock_movements` VALUES (22,2,2,'sale',-1,23,6,'2026-12-18 13:51:37');
INSERT INTO `stock_movements` VALUES (23,10,2,'sale',-2,3,6,'2026-12-18 13:51:37');
INSERT INTO `stock_movements` VALUES (24,4,2,'sale',-2,67,7,'2026-12-19 09:22:02');
INSERT INTO `stock_movements` VALUES (25,9,2,'sale',-2,14,7,'2026-12-19 09:22:02');
INSERT INTO `stock_movements` VALUES (26,10,2,'sale',-3,0,7,'2026-12-19 09:22:02');
INSERT INTO `stock_movements` VALUES (27,1,2,'sale',-2,15,8,'2026-12-19 12:41:23');
INSERT INTO `stock_movements` VALUES (28,2,2,'sale',-1,22,8,'2026-12-19 12:41:23');
INSERT INTO `stock_movements` VALUES (29,3,2,'sale',-1,44,8,'2026-12-19 12:41:23');
INSERT INTO `stock_movements` VALUES (30,2,2,'sale',-3,19,9,'2026-12-19 10:01:15');
INSERT INTO `stock_movements` VALUES (31,6,2,'sale',-3,32,9,'2026-12-19 10:01:15');
INSERT INTO `stock_movements` VALUES (32,7,2,'sale',-3,8,9,'2026-12-19 10:01:15');
INSERT INTO `stock_movements` VALUES (33,5,2,'sale',-1,26,10,'2026-12-19 09:53:49');
INSERT INTO `stock_movements` VALUES (34,9,2,'sale',-3,11,10,'2026-12-19 09:53:49');
INSERT INTO `stock_movements` VALUES (35,3,2,'sale',-1,43,11,'2026-12-20 16:55:15');
INSERT INTO `stock_movements` VALUES (36,7,2,'sale',-1,7,11,'2026-12-20 16:55:15');
INSERT INTO `stock_movements` VALUES (37,9,2,'sale',-1,10,11,'2026-12-20 16:55:15');
INSERT INTO `stock_movements` VALUES (38,6,2,'sale',-2,30,12,'2026-12-20 14:00:14');
INSERT INTO `stock_movements` VALUES (39,7,2,'sale',-2,5,12,'2026-12-20 14:00:14');
INSERT INTO `stock_movements` VALUES (40,9,2,'sale',-1,9,13,'2026-12-21 17:22:45');
INSERT INTO `stock_movements` VALUES (41,4,2,'sale',-1,66,14,'2026-12-21 17:47:45');
INSERT INTO `stock_movements` VALUES (42,5,2,'sale',-3,23,14,'2026-12-21 17:47:45');
INSERT INTO `stock_movements` VALUES (43,5,2,'sale',-2,21,15,'2026-12-21 18:12:45');
INSERT INTO `stock_movements` VALUES (44,6,2,'sale',-3,27,15,'2026-12-21 18:12:45');
INSERT INTO `stock_movements` VALUES (45,7,2,'sale',-1,4,15,'2026-12-21 18:12:45');
INSERT INTO `stock_movements` VALUES (46,4,1,'cancel',1,67,2,'2026-12-21 17:37:45');
INSERT INTO `stock_movements` VALUES (47,5,1,'cancel',1,22,2,'2026-12-21 17:37:45');
INSERT INTO `stock_movements` VALUES (48,9,1,'adjustment',9,18,NULL,'2026-12-21 18:07:45');
INSERT INTO `stock_movements` VALUES (49,8,1,'adjustment',10,18,NULL,'2026-12-21 18:09:25');
DROP TABLE IF EXISTS `store_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `store_name` varchar(100) NOT NULL,
  `address` varchar(200) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `receipt_footer` varchar(200) NOT NULL DEFAULT 'Terima kasih sudah berbelanja di TaniLoka.',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `store_settings` VALUES (1,'Toko Tani Makmur','Jl. Subak No. 12, Denpasar','Telp. 0361-123456','Terima kasih sudah berbelanja di TaniLoka.');
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('owner','cashier') NOT NULL,
  `store_code` varchar(12) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `failed_logins` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `users` VALUES (1,'Ayu Lestari','pemilik@taniloka.test','pemilik','$2y$10$Jj.8cm7AYzJDqFwlIweT4e35SbEqxFnIYG6V7Swf34o6Mf/pYGLla','owner','TL-82F5A7',1,0,NULL);
INSERT INTO `users` VALUES (2,'Kadek Ayu','kasir@taniloka.test','kasir','$2y$10$Jj.8cm7AYzJDqFwlIweT4e35SbEqxFnIYG6V7Swf34o6Mf/pYGLla','cashier','TL-82F5A7',1,0,NULL);
SET FOREIGN_KEY_CHECKS=1;
