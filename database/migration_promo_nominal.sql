-- Tipe promo baru "Nominal": potongan dalam rupiah (bukan persen). Billiard: dipotong dari tagihan.
-- Cafe: dipotong dari harga tiap produk di promo itu.
ALTER TABLE `ms_promo` MODIFY `ms_promo_tipe` ENUM('Diskon','Fix','Nominal') NOT NULL;
ALTER TABLE `ms_promo_cafe` MODIFY `ms_promo_cafe_tipe` ENUM('Diskon','Fix','Nominal') NOT NULL;
