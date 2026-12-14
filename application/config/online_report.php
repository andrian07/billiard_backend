<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Endpoint sistem "onlinereport" eksternal (controller Sync::receive() di project onlinereport_v2) -
// setiap insert/update/delete pada ms_user, transaction, transaction_cafe, transaction_cafe_detail,
// table_active, category_meja, dan ms_payment di-push ke sini lewat Online_report::sync() supaya
// datanya sinkron dengan billingbilliad. Ubah nilai ini kalau alamat onlinereport berubah.
//
// Diarahkan ke server onlinereport_v2 yang sudah di-deploy online (server-awa) - sebelumnya sempat
// dipakai untuk instance lokal (http://[::1]/onlinereport_v2/sync/receive) selama development, tapi
// sekarang production memakai server terpisah ini. Server ini pakai SSL self-signed, makanya
// Online_report::request() menonaktifkan verifikasi cert (lihat catatan di sana).
// Contoh: 'https://ipocket.server-awa.com/sync/receive'
//
// OPSIONAL - kosong = sync online mati. Baris di bawah ini ditulis ulang otomatis dari halaman
// Sync Online di aplikasi (Online_report::set_url()); boleh juga diedit manual.
$config['online_report_url'] = '';

// harus SAMA PERSIS dengan $config['sync_api_key'] di
// onlinereport_v2/application/config/sync.php - dikirim lewat header X-Sync-Api-Key di setiap request
$config['online_report_api_key'] = 'billiard-onlinereport-sync-2026';
