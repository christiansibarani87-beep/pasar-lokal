-- PasarLokal: peningkatan marketplace (jalankan SEKALI di phpMyAdmin > database pasarlokal > tab SQL)
-- Aman untuk data yang ada (hanya MENAMBAH) dan boleh dijalankan ulang. Untuk MariaDB (bawaan XAMPP).

-- 1) Login Google
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `google_id` VARCHAR(64) NULL AFTER `email`,
  ADD UNIQUE INDEX IF NOT EXISTS `users_google_id_unique` (`google_id`);

-- 2) Kolom baru produk (cerita, bahan, sertifikasi, pre-order, kurasi)
ALTER TABLE `products`
  ADD COLUMN IF NOT EXISTS `cerita` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `bahan` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `sertifikasi` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `preorder_days` SMALLINT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS `is_featured` TINYINT(1) NOT NULL DEFAULT 0;

-- 3) Kolom baru penjual (cerita pengrajin, legalitas, verifikasi)
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `cerita_pengrajin` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `legalitas_usaha` VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS `verified_at` TIMESTAMP NULL DEFAULT NULL;

-- 4) Favorit
CREATE TABLE IF NOT EXISTS `wishlists` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wishlists_user_id_product_id_unique` (`user_id`,`product_id`),
  KEY `wishlists_product_id_foreign` (`product_id`),
  CONSTRAINT `wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wishlists_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Komplain / retur
CREATE TABLE IF NOT EXISTS `order_complaints` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `jenis` VARCHAR(20) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Diajukan',
  `catatan_admin` TEXT NULL,
  `handled_by` BIGINT UNSIGNED NULL,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_complaints_order_id_foreign` (`order_id`),
  KEY `order_complaints_user_id_foreign` (`user_id`),
  KEY `order_complaints_handled_by_foreign` (`handled_by`),
  KEY `order_complaints_status_created_at_index` (`status`,`created_at`),
  CONSTRAINT `order_complaints_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_complaints_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_complaints_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
