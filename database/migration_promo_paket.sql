-- Tipe promo cafe "Paket": beberapa produk (masing-masing dengan jumlah) dijual dengan SATU harga paket
-- (ms_promo_cafe_value). Berlaku per set lengkap yang ada di keranjang.
ALTER TABLE `ms_promo_cafe` MODIFY `ms_promo_cafe_tipe` ENUM('Diskon','Fix','Nominal','Paket') NOT NULL;
ALTER TABLE `ms_promo_cafe_product` ADD COLUMN `qty` INT NOT NULL DEFAULT 1;
