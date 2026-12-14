-- Menu "Master Payment" (kelola metode pembayaran: tambah, edit nama, aktif/nonaktif).
-- Tabel ms_payment sudah ada; hanya menu & hak aksesnya yang ditambahkan.
INSERT INTO `ms_menu` (`menu_id`, `menu_code`, `menu_name`, `menu_active`)
SELECT 32, 'master_payment', 'Master Payment', 'Y' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `ms_menu` WHERE `menu_code` = 'master_payment');

INSERT INTO `role_access` (`role_id`, `menu_id`, `can_view`, `can_add`, `can_edit`, `can_delete`)
SELECT 1, m.`menu_id`, 'Y', 'Y', 'Y', 'Y' FROM `ms_menu` m
WHERE m.`menu_code` = 'master_payment'
  AND NOT EXISTS (SELECT 1 FROM `role_access` r WHERE r.`role_id` = 1 AND r.`menu_id` = m.`menu_id`);
