<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Endpoint sistem "onlinereport" eksternal (controller Sync::receive() di project onlinereport) -
// setiap insert/update/delete pada ms_user, transaction, transaction_cafe, transaction_cafe_detail,
// table_active, category_meja, dan ms_payment di-push ke sini lewat Online_report::sync() supaya
// datanya sinkron dengan billingbilliad. Ubah nilai ini kalau alamat onlinereport berubah.
$config['online_report_url'] = 'http://[::1]/onlinereport/sync/receive';

// harus SAMA PERSIS dengan $config['sync_api_key'] di
// onlinereport/application/config/sync.php - dikirim lewat header X-Sync-Api-Key di setiap request
$config['online_report_api_key'] = 'billiard-onlinereport-sync-2026';
