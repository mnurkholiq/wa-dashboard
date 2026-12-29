-- Tabel failed_jobs dan koreksi sent_at lama yang tersimpan 7 jam terlalu awal.
-- Aman dijalankan lebih dari sekali di MySQL 8 maupun MariaDB.

-- 1. Tabel failed_jobs: dipakai Laravel Queue (config/queue.php) untuk mencatat
--    job broadcast yang gagal, tetapi belum ada di database.
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`, `queue`, `failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Koreksi sent_at lama yang tersimpan 7 jam terlalu awal.
--    Hanya menyentuh baris yang "terkirim sebelum dibuat", jadi data benar tidak berubah.
UPDATE `outbox_messages`
SET `sent_at` = DATE_ADD(`sent_at`, INTERVAL 7 HOUR)
WHERE `sent_at` < `created_at`;
