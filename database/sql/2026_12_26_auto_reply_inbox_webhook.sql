-- Tabel Auto-Reply, Kotak Masuk (inbox), dan kolom webhook_url.
-- Aman dijalankan lebih dari sekali di MySQL 8 maupun MariaDB.
-- Tabel dan data yang sudah ada tidak dihapus atau ditimpa.

-- 1. Kolom users.webhook_url (hanya ditambah jika belum ada)
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'webhook_url') = 0,
  'ALTER TABLE `users` ADD COLUMN `webhook_url` varchar(500) DEFAULT NULL AFTER `api_key`',
  'DO 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Aturan balasan otomatis (device_id NULL = berlaku untuk semua perangkat user)
CREATE TABLE IF NOT EXISTS `auto_replies` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `device_id` int DEFAULT NULL,
  `match_type` enum('exact','contains','default') NOT NULL DEFAULT 'contains',
  `keyword` varchar(255) DEFAULT NULL,
  `reply_message` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ar_user` (`user_id`, `is_active`),
  KEY `idx_ar_device` (`device_id`),
  CONSTRAINT `fk_ar_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ar_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Riwayat pesan masuk beserta balasan dan status penerusan webhook
CREATE TABLE IF NOT EXISTS `inbox_messages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `device_id` int NOT NULL,
  `message_id` varchar(100) NOT NULL,
  `sender_jid` varchar(100) NOT NULL,
  `sender_number` varchar(30) DEFAULT NULL,
  `sender_name` varchar(150) DEFAULT NULL,
  `message_type` varchar(30) NOT NULL DEFAULT 'text',
  `message` text,
  `reply_type` enum('auto','manual') DEFAULT NULL,
  `reply_message` text,
  `reply_error` text,
  `replied_at` timestamp NULL DEFAULT NULL,
  `webhook_status` enum('none','sent','failed') NOT NULL DEFAULT 'none',
  `received_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inbox_device_message` (`device_id`, `message_id`),
  KEY `idx_inbox_user` (`user_id`, `id`),
  KEY `idx_inbox_sender` (`device_id`, `sender_jid`, `replied_at`),
  CONSTRAINT `fk_inbox_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inbox_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
