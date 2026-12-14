-- Setup venue: 30 meja billiard (2 tipe) + harga. Menimpa kategori meja, daftar meja, dan harga.
--   Tipe 1 "Billiard Reguler (Lakan Lama)": meja 1-9 dan 17-30   -> harga 1
--   Tipe 2 "Billiard Lakan Baru"          : meja 10-16            -> harga 2 (belum diisi)
--   Harga 3 "Mahjong" disiapkan tanpa meja, belum diisi.
-- Semua meja dibuat NONAKTIF; nyalakan yang dipakai lewat Setting > Table.
-- Relay = nomor meja untuk meja 1-26. Protokol box memakai huruf A-Z (maks 26 relay), jadi meja 27-30
-- diberi relay 0 (tanpa lampu) sampai ada cara lain mengalamatkannya.

START TRANSACTION;

DELETE FROM `category_meja`;
INSERT INTO `category_meja` (`category_meja_id`, `category_meja_name`, `category_meja_price`, `category_meja_active`) VALUES
  (1, 'Billiard Reguler (Lakan Lama)', 1, 'Y'),
  (2, 'Billiard Lakan Baru', 2, 'Y'),
  (3, 'Mahjong', 3, 'Y');

DELETE FROM `table_active`;
INSERT INTO `table_active` (`table_id`, `relay_number`, `table_number`, `table_point`, `table_category`, `table_active`, `is_active`)
SELECT n.n,
       IF(n.n <= 26, n.n, 0),
       LPAD(n.n, 2, '0'),
       1,
       IF(n.n BETWEEN 10 AND 16, 2, 1),
       b'0', b'1'
FROM (
  SELECT a.i + b.i * 10 + 1 AS n FROM
    (SELECT 0 i UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) a,
    (SELECT 0 i UNION SELECT 1 UNION SELECT 2) b
) n
WHERE n.n <= 30;

-- Harga 1 (Reguler/Lakan Lama) 40/45/50rb dan harga 2 (Lakan Baru) 50/55/60rb, pola jam sama.: jam = jam MULAI slot (09 = 09:00-10:00). Harga 2-5 = 0.
--   Senin-Kamis siang 09:00-19:00 = 40.000, malam 19:00-03:00 = 45.000
--   Jumat-Minggu seharian = 50.000; dini hari 00:00-03:00 ikut malam sebelumnya:
--     Selasa-Jumat dini hari (malam Senin-Kamis) = 45.000, Sabtu/Minggu/Senin dini hari = 50.000
--   03:00-09:00 tutup = 0
UPDATE `ms_master_price` SET
  `master_price_price` = CASE
    WHEN `master_price_time` BETWEEN 3 AND 8 THEN 0
    WHEN `master_price_time` BETWEEN 0 AND 2 THEN IF(`master_price_days` IN ('Monday', 'Saturday', 'Sunday'), 50000, 45000)
    WHEN `master_price_days` IN ('Friday', 'Saturday', 'Sunday') THEN 50000
    WHEN `master_price_time` BETWEEN 9 AND 18 THEN 40000
    ELSE 45000
  END,
  `master_price_price_2` = CASE
    WHEN `master_price_time` BETWEEN 3 AND 8 THEN 0
    WHEN `master_price_time` BETWEEN 0 AND 2 THEN IF(`master_price_days` IN ('Monday', 'Saturday', 'Sunday'), 60000, 55000)
    WHEN `master_price_days` IN ('Friday', 'Saturday', 'Sunday') THEN 60000
    WHEN `master_price_time` BETWEEN 9 AND 18 THEN 50000
    ELSE 55000
  END,
  `master_price_price_3` = 0, `master_price_price_4` = 0, `master_price_price_5` = 0;

COMMIT;
