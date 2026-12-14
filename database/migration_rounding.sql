-- Pembulatan total bayar ke atas ke kelipatan rounding_step (bawaan 500; 0 = tanpa pembulatan).
-- Contoh step 500: 400 -> 500, 700 -> 1.000, 1.200 -> 1.500.
INSERT INTO `app_setting` (`setting_key`, `setting_value`) VALUES ('rounding_step', '500')
  ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;

ALTER TABLE `transaction` ADD COLUMN `transaction_rounding` INT NOT NULL DEFAULT 0 AFTER `transaction_service_percent`;
ALTER TABLE `transaction_cafe` ADD COLUMN `transaction_cafe_rounding` INT NOT NULL DEFAULT 0 AFTER `transaction_cafe_service_percent`;
