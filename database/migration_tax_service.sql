-- PPN (pajak) & service fee/charge di nota billing dan cafe.
-- Pengaturan aktif/persen disimpan di app_setting (diubah dari Developer Setting di aplikasi);
-- nilai yang berlaku saat transaksi disimpan ke kolom transaksi supaya cetak ulang & laporan
-- tetap benar walau pengaturan diubah kemudian. transaction_tax / transaction_cafe_tax sudah ada.

CREATE TABLE IF NOT EXISTS `app_setting` (
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `app_setting` (`setting_key`, `setting_value`) VALUES
  ('tax_active', '0'),
  ('tax_percent', '10'),
  ('service_active', '0'),
  ('service_percent', '3');

ALTER TABLE `transaction`
  ADD COLUMN `transaction_service_charge` INT NOT NULL DEFAULT 0,
  ADD COLUMN `transaction_tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0,
  ADD COLUMN `transaction_service_percent` DECIMAL(5,2) NOT NULL DEFAULT 0;

ALTER TABLE `transaction_cafe`
  ADD COLUMN `transaction_cafe_service_charge` INT NOT NULL DEFAULT 0,
  ADD COLUMN `transaction_cafe_tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0,
  ADD COLUMN `transaction_cafe_service_percent` DECIMAL(5,2) NOT NULL DEFAULT 0;
