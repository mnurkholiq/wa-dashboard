-- API key untuk setiap perangkat WhatsApp.
-- Aman dijalankan lebih dari sekali di MySQL 8 maupun MariaDB.
-- Perangkat lama mendapat key otomatis saat halaman Perangkat dibuka.
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'devices' AND COLUMN_NAME = 'api_key') = 0,
  'ALTER TABLE `devices` ADD COLUMN `api_key` varchar(64) DEFAULT NULL AFTER `session_name`, ADD UNIQUE KEY `uq_devices_api_key` (`api_key`)',
  'DO 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
