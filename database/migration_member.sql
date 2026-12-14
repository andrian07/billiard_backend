-- Migration: master member + potongan member di transaksi billing & cafe
-- Member punya potongan tetap, Persen (0-100% dari tagihan) atau Rupiah (nominal tetap).
-- Potongan member diterapkan SETELAH promo (dihitung dari sisa tagihan), lihat
-- Master_model::member_discount_amount().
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

-- Ditulis lewat UPDATE terpisah setelah insert transaksi (bukan di payload insert), supaya
-- payload yang disinkron ke onlinereport tidak berubah bentuk - total_bill yang disinkron sudah
-- termasuk potongan member.
ALTER TABLE `transaction`
  ADD COLUMN `transaction_member_id` INT NULL AFTER `transaction_customer_id`,
  ADD COLUMN `transaction_member_discount` INT NOT NULL DEFAULT 0 AFTER `transaction_discount`;

ALTER TABLE `transaction_cafe`
  ADD COLUMN `transaction_cafe_member_id` INT NULL AFTER `transaction_cafe_customer_name`,
  ADD COLUMN `transaction_cafe_member_discount` INT NOT NULL DEFAULT 0 AFTER `transaction_cafe_discount`;
