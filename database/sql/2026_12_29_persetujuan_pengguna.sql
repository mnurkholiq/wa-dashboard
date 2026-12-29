-- Peran admin dan status persetujuan akun.
-- Aman dijalankan lebih dari sekali di MySQL 8 maupun MariaDB.

-- 1. Peran pengguna
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role') = 0,
  'ALTER TABLE `users` ADD COLUMN `role` enum(''user'',''admin'') NOT NULL DEFAULT ''user'' AFTER `password`',
  'DO 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Status akun. Akun yang sudah ada langsung aktif karena kolom dibuat dengan nilai 'active'.
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'status') = 0,
  'ALTER TABLE `users` ADD COLUMN `status` enum(''pending'',''active'',''blocked'') NOT NULL DEFAULT ''active'' AFTER `role`',
  'DO 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Akun baru setelah ini menunggu persetujuan
ALTER TABLE `users` ALTER COLUMN `status` SET DEFAULT 'pending';

-- 4. Jadikan akun pertama sebagai admin, hanya jika belum ada admin sama sekali
SET @first_user = IF(
  (SELECT COUNT(*) FROM `users` WHERE `role` = 'admin') = 0,
  (SELECT MIN(`id`) FROM `users` WHERE `status` = 'active'),
  NULL
);
UPDATE `users` SET `role` = 'admin' WHERE `id` = @first_user;
