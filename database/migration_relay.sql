-- Migration: lampu meja lewat box relay, dikontrol reader di dalam aplikasi kasir Windows
-- (lib/services/relay; protokol box: relay n ON = huruf besar ke-n + CR, mis. A; OFF = huruf kecil + CR,
-- mis. a), menggantikan reader.exe lama yang membaca file sinyal di folder reader/.
--
-- Setting box (COM port, baud rate) dan statusnya disimpan lokal di aplikasi (Developer Setting,
-- Ctrl+Shift+R) - TIDAK di database. Database hanya menyimpan antrian perintah lampu dari Billing;
-- reader mengambilnya lewat Relay/reader_poll lalu melaporkan hasilnya lewat Relay/reader_result.

-- Antrian perintah ON/OFF per relay. status: pending -> sent (sudah diambil reader) -> done / error.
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

-- Sisa versi sebelumnya (setting & status box sempat disimpan di database).
DROP TABLE IF EXISTS `relay_state`;
DROP TABLE IF EXISTS `relay_test`;
