-- Migration: tambah kolom start_at di table transaction
-- Diisi dari table_active.table_start_time (jam mulai asli meja saat booking) pada saat payment,
-- terpisah dari transaction_start_time (TIME saja, dikirim client) supaya ada catatan datetime lengkap.
ALTER TABLE `transaction` ADD COLUMN `start_at` DATETIME NULL AFTER `transaction_duration`;
