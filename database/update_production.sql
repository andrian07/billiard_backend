-- ============================================================================
-- UPDATE DATABASE PRODUCTION (aman dijalankan berulang: yang sudah ada dilewati)
-- Jalankan di database yang dipakai backend production (mis. `billing`).
-- BACKUP DATABASE DULU sebelum menjalankan.
-- Isi: relay, member, PPN & service, pembulatan, promo Nominal & Paket, menu Master Payment.
-- ============================================================================

-- ---- Tabel baru -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `relay_command` (
  `command_id` INT NOT NULL AUTO_INCREMENT,
  `relay_number` INT NOT NULL,
  `action` ENUM('on','off') NOT NULL,
  `source` VARCHAR(30) NOT NULL DEFAULT 'billing',
  `status` ENUM('pending','sent','done','error') NOT NULL DEFAULT 'pending',
  `message` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at` DATETIME NULL,
  `done_at` DATETIME NULL,
  PRIMARY KEY (`command_id`),
  KEY `idx_status` (`status`, `command_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ms_member` (
  `member_id` INT NOT NULL AUTO_INCREMENT,
  `member_name` VARCHAR(150) NOT NULL,
  `member_phone` VARCHAR(30) NULL,
  `member_discount_type` ENUM('Persen','Rupiah') NOT NULL DEFAULT 'Persen',
  `member_discount_value` INT NOT NULL DEFAULT 0,
  `member_active` ENUM('Y','N') NOT NULL DEFAULT 'Y',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `app_setting` (
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `app_setting` (`setting_key`, `setting_value`) VALUES
  ('tax_active', '0'),
  ('tax_percent', '10'),
  ('service_active', '0'),
  ('service_percent', '3'),
  ('rounding_step', '500');

-- ---- Kolom baru (ditambah hanya kalau belum ada) ---------------------------
SET @db = DATABASE();
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction' AND COLUMN_NAME = 'transaction_member_id') = 0, 'ALTER TABLE `transaction` ADD COLUMN `transaction_member_id` INT NULL', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction' AND COLUMN_NAME = 'transaction_member_discount') = 0, 'ALTER TABLE `transaction` ADD COLUMN `transaction_member_discount` INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction' AND COLUMN_NAME = 'transaction_service_charge') = 0, 'ALTER TABLE `transaction` ADD COLUMN `transaction_service_charge` INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction' AND COLUMN_NAME = 'transaction_tax_percent') = 0, 'ALTER TABLE `transaction` ADD COLUMN `transaction_tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction' AND COLUMN_NAME = 'transaction_service_percent') = 0, 'ALTER TABLE `transaction` ADD COLUMN `transaction_service_percent` DECIMAL(5,2) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction' AND COLUMN_NAME = 'transaction_rounding') = 0, 'ALTER TABLE `transaction` ADD COLUMN `transaction_rounding` INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction_cafe' AND COLUMN_NAME = 'transaction_cafe_member_id') = 0, 'ALTER TABLE `transaction_cafe` ADD COLUMN `transaction_cafe_member_id` INT NULL', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction_cafe' AND COLUMN_NAME = 'transaction_cafe_member_discount') = 0, 'ALTER TABLE `transaction_cafe` ADD COLUMN `transaction_cafe_member_discount` INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction_cafe' AND COLUMN_NAME = 'transaction_cafe_service_charge') = 0, 'ALTER TABLE `transaction_cafe` ADD COLUMN `transaction_cafe_service_charge` INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction_cafe' AND COLUMN_NAME = 'transaction_cafe_tax_percent') = 0, 'ALTER TABLE `transaction_cafe` ADD COLUMN `transaction_cafe_tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction_cafe' AND COLUMN_NAME = 'transaction_cafe_service_percent') = 0, 'ALTER TABLE `transaction_cafe` ADD COLUMN `transaction_cafe_service_percent` DECIMAL(5,2) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'transaction_cafe' AND COLUMN_NAME = 'transaction_cafe_rounding') = 0, 'ALTER TABLE `transaction_cafe` ADD COLUMN `transaction_cafe_rounding` INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ms_promo_cafe_product' AND COLUMN_NAME = 'qty') = 0, 'ALTER TABLE `ms_promo_cafe_product` ADD COLUMN `qty` INT NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- ---- Tipe promo baru ------------------------------------------------------
ALTER TABLE `ms_promo` MODIFY `ms_promo_tipe` ENUM('Diskon','Fix','Nominal') NOT NULL;
ALTER TABLE `ms_promo_cafe` MODIFY `ms_promo_cafe_tipe` ENUM('Diskon','Fix','Nominal','Paket') NOT NULL;

-- ---- Menu Master Payment + hak akses Owner (role 1) ------------------------
INSERT INTO `ms_menu` (`menu_id`, `menu_code`, `menu_name`, `menu_active`)
SELECT 32, 'master_payment', 'Master Payment', 'Y' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `ms_menu` WHERE `menu_code` = 'master_payment');

INSERT INTO `role_access` (`role_id`, `menu_id`, `can_view`, `can_add`, `can_edit`, `can_delete`)
SELECT 1, m.`menu_id`, 'Y', 'Y', 'Y', 'Y' FROM `ms_menu` m
WHERE m.`menu_code` = 'master_payment'
  AND NOT EXISTS (SELECT 1 FROM `role_access` r WHERE r.`role_id` = 1 AND r.`menu_id` = m.`menu_id`);

-- ---- Paket promo tersimpan di pesanan tertunda (keep) ------------------------
SET @db = DATABASE();
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'keep_transaction' AND COLUMN_NAME = 'keep_transaction_promo_cafe_id') = 0, 'ALTER TABLE `keep_transaction` ADD COLUMN `keep_transaction_promo_cafe_id` INT NULL', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
