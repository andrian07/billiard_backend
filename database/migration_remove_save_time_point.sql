-- Migration: hapus fitur simpan waktu (save time) & poin customer
-- Kode PHP untuk kedua fitur ini sudah dihapus dari project (Billing/Master/Setting controller & model,
-- Gameon library). Migration ini membuang tabel & kolom terkait di database yang jadi tidak terpakai.

-- Point Exchange (katalog tukar poin jadi hadiah)
DROP TABLE IF EXISTS ms_point_exchange;

-- setting global on/off untuk fitur simpan waktu & poin
DROP TABLE IF EXISTS save_time_setting;
DROP TABLE IF EXISTS save_point_setting;

-- kolom simpan waktu & poin di meja
ALTER TABLE table_active DROP COLUMN use_saved_time;
ALTER TABLE table_active DROP COLUMN table_point;

-- kolom poin customer
ALTER TABLE ms_customer DROP COLUMN customer_point;
