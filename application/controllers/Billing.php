<?php
defined('BASEPATH') OR exit('No direct script access allowed');
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Content-Type, Content-Length, Accept-Encoding");
header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");

class Billing extends CI_Controller {

	public function __construct(){
		parent::__construct();
		if (strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
			http_response_code(200);
			exit();
		}
		$this->load->helper('url');
		$this->load->library('session');
		$this->load->library('gameon');
		$this->load->model('billing_model');
		$this->load->model('master_model');
		$this->load->model('relay_model');
		$this->load->helper(array('url', 'html'));
		date_default_timezone_set('Asia/Jakarta');
	}
	public function index()
	{
		echo "API 1.0 Billing";die();
	}

    public function get_table_list()
    {
        $data = $this->billing_model->get_table_list();
        echo json_encode($data);
    }

    public function book_table()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        $customer_id = isset($body['table_customer_id']) ? (int) $body['table_customer_id'] : 0;
        $promo_id = isset($body['table_promo_id']) ? (int) $body['table_promo_id'] : 0;
        $mode = isset($body['table_mode']) ? $body['table_mode'] : '';
        $start_time = isset($body['table_start_time']) ? $body['table_start_time'] : '';

        if ($table_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'Nomor Meja Wajib Diisi']);
            return;
        }
        if ($mode === '') {
            echo json_encode(['code' => 0, 'result' => 'Mode Wajib Diisi']);
            return;
        }
        if ($start_time === '') {
            echo json_encode(['code' => 0, 'result' => 'Jam Mulai Wajib Diisi']);
            return;
        }
        if (!in_array($mode, array('Reguler', 'Timer'))) {
            echo json_encode(['code' => 0, 'result' => 'table_mode harus Reguler atau Timer']);
            return;
        }

        $data = array(
            'table_customer_id' => $customer_id,
            'table_promo_id' => $promo_id,
            'table_mode' => $mode,
            'table_start_time' => $start_time,
            'table_active' => 1,
        );

        if ($mode === 'Timer') {
            if (empty($body['table_end_time'])) {
                echo json_encode(['code' => 0, 'result' => 'table_end_time wajib diisi untuk mode Timer']);
                return;
            }
            if (empty($body['table_duration']) || $body['table_duration'] === '00:00:00') {
                echo json_encode(['code' => 0, 'result' => 'Durasi Wajib Diisi']);
                return;
            }
            $data['table_end_time'] = $body['table_end_time'];
            $data['table_duration'] = $body['table_duration'];
        } else {
            $data['table_end_time'] = null;
            $data['table_duration'] = null;
        }

        // hari/jendela jam berlaku promo (lihat Billing_model::validate_promo_schedule) - dicek di sini
        // juga (bukan cuma nanti pas bayar) supaya penolakan langsung terlihat saat booking, dengan
        // rencana durasi yang sudah diketahui di muka untuk mode Timer
        if (!empty($promo_id)) {
            $promo = $this->master_model->get_promo_by_id($promo_id);
            if ($promo) {
                $schedule_error = $this->billing_model->validate_promo_schedule($promo, $start_time, $data['table_end_time'], $mode);
                if ($schedule_error !== null) {
                    echo json_encode(['code' => 0, 'result' => $schedule_error]);
                    return;
                }
            }
        }

        $table_row = $this->billing_model->get_table_by_id($table_id);

        $success = $this->billing_model->book_table($table_id, $data);
        if ($success) {
            if ($table_row) $this->_write_relay_signal($table_row->relay_number, 'on');
            echo json_encode(['code' => 200, 'result' => 'Meja berhasil dibooking']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal booking meja']);
        }
    }

    public function edit_table_active()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        if ($table_id <= 0 || !isset($body['table_active'])) {
            echo json_encode(['code' => 0, 'result' => 'table_id dan table_active wajib diisi']);
            return;
        }
        $active = (int) $body['table_active'] ? 1 : 0;

        $success = $this->billing_model->edit_table_active($table_id, $active);
        if ($success) {
            echo json_encode(['code' => 200, 'result' => 'table_active berhasil diubah']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal mengubah table_active']);
        }
    }

    public function setting_table()
    {
        $data = $this->billing_model->get_setting_table();
        echo json_encode(['code' => 200, 'result' => $data]);
    }

    public function update_setting_table()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        if ($table_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'table_id wajib diisi']);
            return;
        }

        $table = $this->billing_model->get_table_by_id($table_id);
        if (!$table) {
            echo json_encode(['code' => 0, 'result' => 'Meja tidak ditemukan']);
            return;
        }

        $update = array();
        if (isset($body['table_relay'])) $update['table_relay'] = $body['table_relay'];
        if (isset($body['table_number'])) $update['table_number'] = $body['table_number'];
        // category_meja_id selalu >= 1, jadi 0/kosong dianggap "tidak diisi" (bukan permintaan mengosongkan category) untuk mencegah ke-reset tidak sengaja
        if (!empty($body['table_category'])) $update['table_category'] = (int) $body['table_category'];

        if (empty($update)) {
            echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
            return;
        }

        $success = $this->billing_model->update_setting_table($table_id, $update);
        if ($success) {
            echo json_encode(['code' => 200, 'result' => 'Setting meja berhasil diubah']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal mengubah setting meja']);
        }
    }

    public function reset_table()
    {

        $success = $this->billing_model->reset_table();
        if ($success) {
            echo json_encode(['code' => 200, 'result' => 'Semua meja berhasil direset']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal mereset meja']);
        }
    }

    // sinkronkan ulang relay fisik semua meja sesuai table_active di DB (mis. setelah reader/listrik
    // restart, relay fisik bisa tidak sinkron dengan status meja di sistem). Perintahnya masuk antrian
    // relay_command, dijalankan berurutan oleh program reader (lihat Relay_model).
    public function reset_lampu()
    {
        $this->relay_model->enqueue_actual_states('reset');
        echo json_encode(['code' => 200, 'result' => 'Perintah reset lampu dikirim ke box relay']);
    }

    // dipanggil dari FE saat countdown meja mode Timer mencapai 0 - hanya
    // matikan lampu (sinyal relay off), sesi/table_active TIDAK disentuh
    // sama sekali, jadi meja tetap "Belum Dibayar" menunggu staff proses
    // pembayaran/cancel seperti biasa.
    public function timer_expired()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        if ($table_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'table_id wajib diisi']);
            return;
        }

        $table = $this->billing_model->get_table_by_id($table_id);
        if (!$table) {
            echo json_encode(['code' => 0, 'result' => 'Meja tidak ditemukan']);
            return;
        }

        $this->_write_relay_signal($table->relay_number, 'off');
        echo json_encode(['code' => 200, 'result' => 'Sinyal lampu off terkirim']);
    }

    public function transaction_list()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $page = !empty($body['page']) ? (int) $body['page'] : 1;
        $per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;

        $data = $this->billing_model->get_transaction_list($page, $per_page);
        echo json_encode(['code' => 200, 'result' => $data]);
    }

    public function transaction_saldo_list()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $page = !empty($body['page']) ? (int) $body['page'] : 1;
        $per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;

        $data = $this->billing_model->get_transaction_saldo_list($page, $per_page);
        echo json_encode(['code' => 200, 'result' => $data]);
    }

    public function total_transaction_per_cashier()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $user_id = isset($body['user_id']) ? (int) $body['user_id'] : 0;
        if ($user_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'user_id wajib diisi']);
            return;
        }

        $data = $this->billing_model->get_total_transaction_per_cashier($user_id);
        echo json_encode(['code' => 200, 'result' => $data]);
    }

    public function transaction_detail()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $transaction_id = isset($body['transaction_id']) ? (int) $body['transaction_id'] : 0;
        if ($transaction_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'transaction_id wajib diisi']);
            return;
        }

        $data = $this->billing_model->get_transaction_detail($transaction_id);
        if (!$data) {
            echo json_encode(['code' => 0, 'result' => 'Transaksi tidak ditemukan']);
            return;
        }

        $customer = $this->billing_model->get_customer_detail($data['customer_id']);
        $data['member_name'] = $customer ? $customer->customer_name : null;

        $promo = $this->billing_model->get_promo_detail($data['promo_id']);
        $data['promo'] = $promo ? array(
            'id' => (int) $promo->ms_promo_id,
            'name' => $promo->ms_promo_name,
            'tipe' => $promo->ms_promo_tipe,
            'value' => (int) $promo->ms_promo_value,
        ) : null;

        echo json_encode(['code' => 200, 'result' => $data]);
    }

    // ubah metode pembayaran transaksi billing yang sudah selesai - ditolak kalau metode lama ATAU
    // baru adalah "Potong Saldo" (lihat Billing_model::edit_payment_transaction()) supaya saldo
    // customer tidak jadi tidak sinkron (belum ada logika koreksi saldo untuk kasus edit setelah
    // transaksi jadi)
    public function edit_payment_transaction()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $transaction_id = isset($body['transaction_id']) ? (int) $body['transaction_id'] : 0;
        $payment_id = isset($body['payment_id']) ? (int) $body['payment_id'] : 0;
        $created_by = isset($body['created_by']) ? trim($body['created_by']) : '';

        if ($transaction_id <= 0 || $payment_id <= 0 || $created_by === '') {
            echo json_encode(['code' => 0, 'result' => 'transaction_id, payment_id, dan created_by wajib diisi']);
            return;
        }

        $result = $this->billing_model->edit_payment_transaction($transaction_id, $payment_id, $created_by);

        if ($result === 'NOT_FOUND') {
            echo json_encode(['code' => 0, 'result' => 'Transaksi tidak ditemukan']);
        } else if ($result === 'CANCELLED') {
            echo json_encode(['code' => 0, 'result' => 'Transaksi yang sudah dibatalkan tidak bisa diubah metode pembayarannya']);
        } else if ($result === 'PAYMENT_NOT_FOUND') {
            echo json_encode(['code' => 0, 'result' => 'Metode pembayaran tidak ditemukan']);
        } else if ($result === 'SALDO_NOT_ALLOWED') {
            echo json_encode(['code' => 0, 'result' => 'Metode pembayaran Potong Saldo tidak bisa diubah lewat sini - batalkan transaksi lalu buat ulang']);
        } else if ($result) {
            echo json_encode(['code' => 200, 'result' => 'Metode pembayaran berhasil diubah']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal mengubah metode pembayaran']);
        }
    }

    // batalkan transaksi billing yang sudah selesai/dibayar, dari halaman Transaksi - beda dari
    // cancel_table() di bawah ini yang membatalkan sesi meja yang BELUM dibayar dalam 6 menit pertama
    public function cancel_transaction()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $transaction_id = isset($body['transaction_id']) ? (int) $body['transaction_id'] : 0;
        $created_by = isset($body['created_by']) ? trim($body['created_by']) : '';
        if ($transaction_id <= 0 || $created_by === '') {
            echo json_encode(['code' => 0, 'result' => 'transaction_id dan created_by wajib diisi']);
            return;
        }

        $result = $this->billing_model->cancel_transaction($transaction_id, $created_by);
        if ($result === 'NOT_FOUND') {
            echo json_encode(['code' => 0, 'result' => 'Transaksi tidak ditemukan']);
        } else if ($result === 'ALREADY_CANCELLED') {
            echo json_encode(['code' => 0, 'result' => 'Transaksi sudah dibatalkan sebelumnya']);
        } else if ($result) {
            echo json_encode(['code' => 200, 'result' => 'Transaksi berhasil dibatalkan']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal membatalkan transaksi']);
        }
    }

    public function cancel_table()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        $created_by = isset($body['created_by']) ? $body['created_by'] : '';
        $paid_by = isset($body['paid_by']) ? (int) $body['paid_by'] : 0;

        if ($table_id <= 0 || $created_by === '') {
            echo json_encode(['code' => 0, 'result' => 'table_id dan created_by wajib diisi']);
            return;
        }

        $table = $this->billing_model->get_table_by_id($table_id);
        if (!$table) {
            echo json_encode(['code' => 0, 'result' => 'Meja tidak ditemukan']);
            return;
        }
        if (!$table->table_active || empty($table->table_start_time)) {
            echo json_encode(['code' => 0, 'result' => 'Meja belum dibooking']);
            return;
        }

        // batal meja hanya boleh dalam 6 menit pertama sejak sesi dimulai - mencegah meja yang
        // sudah dipakai lama dibatalkan begitu saja tanpa tercatat sebagai transaksi/pembayaran
        $elapsed_minutes = (time() - strtotime($table->table_start_time)) / 60;
        if ($elapsed_minutes > 6) {
            echo json_encode(['code' => 0, 'result' => 'Meja hanya bisa dibatalkan dalam 6 menit pertama sejak sesi dimulai']);
            return;
        }

        // klaim meja secara atomik sebelum membatalkan, supaya beberapa permintaan cancel yang datang
        // nyaris bersamaan untuk meja yang sama tidak bisa semuanya berhasil (lihat claim_table_for_payment,
        // dipakai juga oleh payment() untuk masalah yang persis sama)
        if (!$this->billing_model->claim_table_for_payment($table_id)) {
            echo json_encode(['code' => 0, 'result' => 'Meja tidak sedang aktif atau sudah dibatalkan']);
            return;
        }

        $branch = $this->_resolve_branch($paid_by, $created_by);
        $transaction_id = $this->billing_model->cancel_table($table_id, $created_by, $paid_by, $branch);
        if ($transaction_id) {
            $this->_write_relay_signal($table->relay_number, 'off');
            echo json_encode(['code' => 200, 'result' => 'Meja berhasil dibatalkan', 'transaction_id' => $transaction_id]);
        } else {
            $this->billing_model->unclaim_table($table_id);
            echo json_encode(['code' => 0, 'result' => 'Gagal membatalkan meja']);
        }
    }

    public function add_duration()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        $additional_duration = isset($body['additional_duration']) ? $body['additional_duration'] : '';

        if ($table_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'table_id wajib diisi']);
            return;
        }
        if (empty($additional_duration) || $additional_duration === '00:00:00') {
            echo json_encode(['code' => 0, 'result' => 'additional_duration wajib diisi']);
            return;
        }

        $table = $this->billing_model->get_table_by_id($table_id);
        if (!$table) {
            echo json_encode(['code' => 0, 'result' => 'Meja tidak ditemukan']);
            return;
        }
        if (!$table->table_active) {
            echo json_encode(['code' => 0, 'result' => 'Meja belum dibooking']);
            return;
        }
        if ($table->table_mode !== 'Timer') {
            echo json_encode(['code' => 0, 'result' => 'Tambah durasi hanya berlaku untuk mode Timer']);
            return;
        }
        if ($this->billing_model->is_fix_promo($table->table_promo_id)) {
            echo json_encode(['code' => 0, 'result' => 'Meja dengan promo paket (Fix) tidak bisa ditambah durasi']);
            return;
        }

        $success = $this->billing_model->add_duration($table_id, $additional_duration);
        if ($success) {
            echo json_encode(['code' => 200, 'result' => 'Durasi berhasil ditambahkan']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan durasi']);
        }
    }

    // "genapkan waktu" - konversi meja mode Reguler (hitung naik, open-ended) jadi Timer dengan target
    // durasi total dari table_start_time (mis. sudah jalan 01:35:00, digenapkan ke 02:00:00 -> jadi
    // Timer dengan sisa hitung mundur 00:25:00). target_duration wajib lebih besar dari waktu yang
    // sudah berjalan, supaya sisa waktunya tidak negatif/langsung habis.
    public function round_up_duration()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        $target_duration = isset($body['target_duration']) ? $body['target_duration'] : '';

        if ($table_id <= 0 || empty($target_duration)) {
            echo json_encode(['code' => 0, 'result' => 'table_id dan target_duration wajib diisi']);
            return;
        }

        $table = $this->billing_model->get_table_by_id($table_id);
        if (!$table) {
            echo json_encode(['code' => 0, 'result' => 'Meja tidak ditemukan']);
            return;
        }
        if (!$table->table_active) {
            echo json_encode(['code' => 0, 'result' => 'Meja belum dibooking']);
            return;
        }
        if ($table->table_mode !== 'Reguler') {
            echo json_encode(['code' => 0, 'result' => 'Genapkan waktu hanya berlaku untuk mode Reguler']);
            return;
        }
        if (empty($table->table_start_time)) {
            echo json_encode(['code' => 0, 'result' => 'Meja belum memiliki waktu mulai']);
            return;
        }

        $target_seconds = $this->_duration_to_seconds($target_duration);
        if ($target_seconds <= 0) {
            echo json_encode(['code' => 0, 'result' => 'target_duration tidak valid']);
            return;
        }

        $start_ts = strtotime($table->table_start_time);
        $elapsed_seconds = max(0, time() - $start_ts);

        if ($target_seconds <= $elapsed_seconds) {
            echo json_encode(['code' => 0, 'result' => 'Waktu genap harus lebih besar dari waktu yang sudah berjalan']);
            return;
        }

        $success = $this->billing_model->book_table($table_id, array(
            'table_mode' => 'Timer',
            'table_end_time' => date('Y-m-d H:i:s', $start_ts + $target_seconds),
            'table_duration' => gmdate('H:i:s', $target_seconds),
        ));

        if ($success) {
            echo json_encode(['code' => 200, 'result' => 'Waktu berhasil digenapkan']);
        } else {
            echo json_encode(['code' => 0, 'result' => 'Gagal menggenapkan waktu']);
        }
    }

    private function _duration_to_seconds($duration)
    {
        $parts = explode(':', $duration);
        if (count($parts) !== 3) return 0;
        return ((int) $parts[0]) * 3600 + ((int) $parts[1]) * 60 + ((int) $parts[2]);
    }

    public function move_table()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $from_table_id = isset($body['from_table_id']) ? (int) $body['from_table_id'] : 0;
        $to_table_id = isset($body['to_table_id']) ? (int) $body['to_table_id'] : 0;

        if ($from_table_id <= 0 || $to_table_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'from_table_id dan to_table_id wajib diisi']);
            return;
        }
        if ($from_table_id === $to_table_id) {
            echo json_encode(['code' => 0, 'result' => 'Meja asal dan tujuan tidak boleh sama']);
            return;
        }

        $from_table = $this->billing_model->get_table_by_id($from_table_id);
        if (!$from_table) {
            echo json_encode(['code' => 0, 'result' => 'Meja asal tidak ditemukan']);
            return;
        }
        if (!$from_table->table_active) {
            echo json_encode(['code' => 0, 'result' => 'Meja asal belum dibooking']);
            return;
        }

        $to_table = $this->billing_model->get_table_by_id($to_table_id);
        if (!$to_table) {
            echo json_encode(['code' => 0, 'result' => 'Meja tujuan tidak ditemukan']);
            return;
        }
        if ($to_table->table_active) {
            echo json_encode(['code' => 0, 'result' => 'Meja tujuan sedang terpakai']);
            return;
        }
        if ((int) $from_table->table_category !== (int) $to_table->table_category) {
            echo json_encode(['code' => 0, 'result' => 'Meja tujuan harus category yang sama dengan meja asal']);
            return;
        }

        // klaim kedua meja secara atomik sebelum memindahkan, supaya beberapa permintaan move yang datang
        // nyaris bersamaan (mis. 2 sumber berebut tujuan yang sama, atau meja asal yang sama dipindah dua
        // kali) tidak bisa semuanya berhasil
        if (!$this->billing_model->claim_table_for_payment($from_table_id)) {
            echo json_encode(['code' => 0, 'result' => 'Meja asal tidak sedang aktif']);
            return;
        }
        if (!$this->billing_model->claim_free_table($to_table_id)) {
            // gagal klaim tujuan - kembalikan klaim meja asal supaya tidak nyangkut nonaktif
            $this->billing_model->unclaim_table($from_table_id);
            echo json_encode(['code' => 0, 'result' => 'Meja tujuan sedang dipakai proses lain']);
            return;
        }

        $success = $this->billing_model->move_table($from_table_id, $to_table_id);
        if ($success) {
            $this->_write_relay_signal($from_table->relay_number, 'off');
            $this->_write_relay_signal($to_table->relay_number, 'on');
            echo json_encode(['code' => 200, 'result' => 'Meja berhasil dipindahkan']);
        } else {
            // gagal memindahkan setelah kedua meja terlanjur diklaim - kembalikan keduanya ke kondisi semula
            $this->billing_model->unclaim_table($from_table_id);
            $this->billing_model->mark_table_free($to_table_id);
            echo json_encode(['code' => 0, 'result' => 'Gagal memindahkan meja']);
        }
    }


    public function payment()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $mode = isset($body['transaction_mode']) ? $body['transaction_mode'] : null;
        $customer_id = !empty($body['transaction_customer_id']) ? (int) $body['transaction_customer_id'] : null;
        // transaction_payment_id & transaction_promo_id NOT NULL di database, default 0 apabila tidak dikirim
        $payment_id = !empty($body['transaction_payment_id']) ? (int) $body['transaction_payment_id'] : 0;
        $promo_id = !empty($body['transaction_promo_id']) ? (int) $body['transaction_promo_id'] : 0;
        $start_time = isset($body['transaction_start_time']) ? $body['transaction_start_time'] : '';
        $end_time = !empty($body['transaction_end_time']) ? $body['transaction_end_time'] : null;
        $duration = !empty($body['transaction_duration']) ? $body['transaction_duration'] : null;
        $sub_total = isset($body['transaction_sub_total']) ? (int) $body['transaction_sub_total'] : 0;
        $tax = isset($body['transaction_tax']) ? (int) $body['transaction_tax'] : 0;
        $total_bill = isset($body['transaction_total_bill']) ? (int) $body['transaction_total_bill'] : 0;
        $table = isset($body['transaction_table']) ? (int) $body['transaction_table'] : 0;
        $created_by = isset($body['created_by']) ? $body['created_by'] : '';
        $paid_by = isset($body['paid_by']) ? (int) $body['paid_by'] : 0;

        if ($start_time === '' || $table <= 0 || $created_by === '' || $paid_by <= 0) {
            echo json_encode(['code' => 0, 'result' => 'transaction_start_time, transaction_table, created_by, paid_by wajib diisi']);
            return;
        }

        // pembayaran dengan transaction_payment_id yang payment_name-nya "Potong Saldo" otomatis memotong
        // saldo customer (ms_customer.customer_saldo) - bukan dari flag terpisah di payload
        $payment_row = $payment_id > 0 ? $this->billing_model->get_payment_by_id($payment_id) : null;
        $use_saldo = ($payment_row && $payment_row->payment_name === 'Potong Saldo') ? 'Y' : 'N';
        if ($use_saldo === 'Y' && empty($customer_id)) {
            echo json_encode(['code' => 0, 'result' => 'Silahkan isi nama customer terlebih dahulu']);
            return;
        }

        $table_row = $this->billing_model->get_table_by_id($table);

        // PPN & service (persen dari Developer Setting) ikut dihitung ulang di calculate_price(); diisi
        // dari sana, 0 kalau meja tidak punya sesi
        $service = 0;
        $tax_percent = 0;
        $service_percent = 0;
        $promo_discount = null;
        $rounding = 0;
        $rounding_step = 0;

        // nominal tagihan SELALU dihitung ulang oleh backend (tidak trust payload), untuk kedua mode.
        // mode diambil dari table_row->table_mode (state tersimpan di server), bukan dari transaction_mode
        // yang dikirim client, supaya client tidak bisa menghindari perhitungan ulang dengan mengaku mode lain.
        // Timer -> ditagih sesuai waktu yang benar-benar terpakai (start s/d sekarang, dibatasi table_end_time kalau overtime).
        // Reguler -> tidak ada table_end_time, selalu ditagih dari start_time sampai sekarang (checkout)
        if ($table_row && !empty($table_row->table_start_time)) {
            $effective_mode = !empty($table_row->table_mode) ? $table_row->table_mode : $mode;

            if ($effective_mode === 'Timer') {
                $now_ts = time();
                $end_ts = !empty($table_row->table_end_time) ? min(strtotime($table_row->table_end_time), $now_ts) : $now_ts;
                $billing_end_time = date('Y-m-d H:i:s', $end_ts);
            } else {
                $billing_end_time = date('Y-m-d H:i:s', time());
            }

            $price_tier = $this->billing_model->get_category_meja_price_tier($table_row->table_category);
            $price = $this->billing_model->calculate_price($table_row->table_start_time, $billing_end_time, $promo_id, $price_tier, $effective_mode);

            if (!empty($price['promo_rejected_reason'])) {
                echo json_encode(['code' => 0, 'result' => $price['promo_rejected_reason']]);
                return;
            }

            $sub_total = $price['total_billing'];
            $tax = $price['total_tax'];
            $service = $price['total_service'];
            $tax_percent = $price['tax_percent'];
            $service_percent = $price['service_percent'];
            // promo persen: diskon yang dicatat = nominal yang benar-benar dipotong dari subtotal. Promo Fix
            // tetap memakai perhitungan lama di add_transaction()
            if ($price['total_promo'] > 0) $promo_discount = $price['total_promo'];
            $total_bill = $price['total_transaksi'];
            $rounding = $price['total_pembulatan'];
            $rounding_step = $price['rounding_step'];
            // transaction_end_time (dan otomatis "Selesai"/"Durasi" di nota) ikut $billing_end_time
            // ini - bukan $end_time mentah dari client - supaya nota menampilkan jam akhir yang
            // BENAR-BENAR dipakai untuk menghitung tagihan. Untuk Timer yang overtime, ini artinya
            // jam habis Timer (bukan jam checkout sebenarnya yang bisa belasan menit lebih lambat),
            // konsisten dengan sub_total/total_bill di atas yang juga tidak menghitung overtime itu.
            $end_time = $billing_end_time;
        }

        // potongan member - diterapkan SETELAH promo, dari sisa tagihan sebelum pajak (lihat
        // Master_model::member_discount_amount()). Dihitung di sini sebelum potong saldo, supaya
        // saldo yang dipotong sudah nominal akhir.
        $member_id = !empty($body['transaction_member_id']) ? (int) $body['transaction_member_id'] : 0;
        $member_discount = 0;
        if ($member_id > 0) {
            $member = $this->master_model->get_active_member($member_id);
            if (!$member) {
                echo json_encode(['code' => 0, 'result' => 'Member tidak ditemukan atau sudah tidak aktif']);
                return;
            }
            $this->load->model('setting_model');
            $member_base = $total_bill - $tax - $service - $rounding;
            $member_discount = $this->master_model->member_discount_amount($member, $member_base);
            // PPN & service dihitung ulang dari sisa setelah potongan member
            $charges = Setting_model::charges_for(max(0, $member_base - $member_discount), $tax_percent, $service_percent);
            $tax = $charges['tax'];
            $service = $charges['service'];
            $rounded = Setting_model::round_up_total(max(0, $member_base - $member_discount) + $tax + $service, $rounding_step);
            $total_bill = $rounded['total'];
            $rounding = $rounded['rounding'];
        }

        // use_saldo: potong total_bill dari saldo customer DI SINI juga (bukan setelah transaksi dibuat),
        // supaya kalau saldonya ternyata kurang, tidak ada transaksi yang keburu tercatat sama sekali.
        // Kecukupan saldo divalidasi ke gameon (source kebenaran saldo customer - billing_api tidak lagi
        // menyimpan saldo yang valid, lihat Master::add_customer_saldo()). Deduct lokal di bawah tetap
        // pakai UPDATE atomik sebagai guard teknis terhadap race condition, terlepas dari hasil cek gameon.
        $saldo_deducted = false;
        if ($use_saldo === 'Y' && $total_bill > 0) {
            $customer = $this->master_model->get_customer_by_id($customer_id);
            if (!$customer) {
                echo json_encode(['code' => 0, 'result' => 'Customer tidak ditemukan']);
                return;
            }

            $saldo_check = $this->gameon->check_saldo($customer_id, $total_bill);
            if (!$saldo_check['success']) {
                echo json_encode(['code' => 0, 'result' => 'Gagal memvalidasi saldo ke gameon: ' . $saldo_check['error']]);
                return;
            }
            if (empty($saldo_check['result']['sufficient'])) {
                echo json_encode(['code' => 0, 'result' => 'Saldo customer tidak mencukupi']);
                return;
            }

            $branch_for_saldo = $this->_resolve_branch($paid_by, $created_by);
            $saldo_result = $this->master_model->deduct_customer_saldo((int) $customer_id, $total_bill, 'Transaction', null, $created_by, $branch_for_saldo);
            if ($saldo_result === 'INSUFFICIENT' || !$saldo_result) {
                echo json_encode(['code' => 0, 'result' => 'Saldo customer tidak mencukupi']);
                return;
            }
            $saldo_deducted = true;
        }

        // klaim meja secara atomik sebelum membuat transaksi, supaya 2 permintaan payment yang datang
        // nyaris bersamaan untuk meja yang sama tidak bisa dua-duanya berhasil (lihat claim_table_for_payment)
        if (!$this->billing_model->claim_table_for_payment($table)) {
            // saldo mungkin sudah terlanjur dipotong di blok validasi use_saldo di atas (dipotong duluan
            // supaya race condition-nya sendiri tertutup) - kalau klaim meja ternyata gagal di sini,
            // potongan itu harus dikembalikan supaya customer tidak dirugikan untuk pembayaran yang
            // sebenarnya tidak pernah tercatat
            if ($saldo_deducted) {
                $this->master_model->refund_customer_saldo((int) $customer_id, $total_bill);
            }
            echo json_encode(['code' => 0, 'result' => 'Meja tidak sedang aktif atau sudah dibayar']);
            return;
        }

        $branch = $this->_resolve_branch($paid_by, $created_by);

        $transaction = $this->billing_model->add_transaction(array(
            'mode' => $mode,
            'customer_id' => $customer_id,
            'payment_id' => $payment_id,
            'promo_id' => $promo_id,
            'start_time' => $start_time,
            'end_time' => $end_time,
            'duration' => $duration,
            'start_at' => $table_row ? $table_row->table_start_time : null,
            'sub_total' => $sub_total,
            'tax' => $tax,
            'total_bill' => $total_bill,
            'table' => $table,
            'created_by' => $created_by,
            'paid_by' => $paid_by,
            'branch' => $branch,
        ) + ($promo_discount !== null ? array('discount' => $promo_discount) : array()));

        if ($transaction) {
            $this->billing_model->set_transaction_charges($transaction['id'], $service, $tax_percent, $service_percent, $rounding);
            if ($member_id > 0) {
                $this->billing_model->set_transaction_member($transaction['id'], $member_id, $member_discount);
            }
            $this->billing_model->clear_table($table);
            if ($table_row) $this->_write_relay_signal($table_row->relay_number, 'off');

            echo json_encode([
                'code' => 200,
                'result' => 'Pembayaran berhasil disimpan',
                'transaction_id' => $transaction['id'],
                'transaction_inv' => $transaction['inv'],
                // jam akhir yang BENAR-BENAR dipakai menghitung tagihan & disimpan - FE memakainya di nota supaya
                // sama dengan cetak ulang (Timer overtime: jam habis Timer, bukan jam checkout)
                'end_time' => $end_time,
                'total_bill' => $total_bill,
                'member_discount' => $member_discount,
                'tax' => $tax,
                'service_charge' => $service,
                'rounding' => $rounding,
                'tax_percent' => $tax_percent,
                'service_percent' => $service_percent,
            ]);
        } else {
            // gagal menyimpan transaksi setelah meja terlanjur diklaim - kembalikan table_active supaya
            // meja tidak nyangkut nonaktif tanpa ada transaksi yang tercatat
            $this->billing_model->unclaim_table($table);
            // kalau saldo sudah terlanjur dipotong juga, kembalikan supaya customer tidak kehilangan
            // saldo untuk pembayaran yang sebenarnya gagal
            if ($saldo_deducted) {
                $this->master_model->refund_customer_saldo((int) $customer_id, $total_bill);
            }
            echo json_encode(['code' => 0, 'result' => 'Gagal menyimpan pembayaran']);
        }
    }

    public function calculation_price()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $table_id = isset($body['table_id']) ? (int) $body['table_id'] : 0;
        if ($table_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'table_id wajib diisi']);
            return;
        }

        $table = $this->billing_model->get_table_by_id($table_id);
        if (!$table) {
            echo json_encode(['code' => 0, 'result' => 'Meja tidak ditemukan']);
            return;
        }
        if (empty($table->table_start_time)) {
            echo json_encode(['code' => 0, 'result' => 'Meja belum dibooking']);
            return;
        }

        $start_time = $table->table_start_time;
        $now_ts = time();
        if (!empty($table->table_end_time)) {
            // mode Timer: kalau masih ada sisa durasi (table_end_time > sekarang), dihitung sampai sekarang (checkout lebih awal).
            // kalau table_end_time sudah lewat, tetap pakai table_end_time sebagai patokan (tidak dikenakan biaya overtime)
            $end_ts = min(strtotime($table->table_end_time), $now_ts);
        } else {
            // mode Reguler: tidak ada end_time, selalu dihitung sampai sekarang (checkout)
            $end_ts = $now_ts;
        }
        $end_time = date('Y-m-d H:i:s', $end_ts);
        $promo_id = (int) $table->table_promo_id;
        $price_tier = $this->billing_model->get_category_meja_price_tier($table->table_category);

        $data = $this->billing_model->calculate_price($start_time, $end_time, $promo_id, $price_tier, $table->table_mode);
        $data['table_id'] = (int) $table->table_id;
        $data['table_customer_id'] = $table->table_customer_id !== null ? (int) $table->table_customer_id : null;
        $data['table_promo_id'] = $promo_id;
        $data['table_mode'] = $table->table_mode;
        $data['start_time'] = $start_time;
        $data['end_time'] = $end_time;

        $promo = $this->billing_model->get_promo_detail($promo_id);
        $data['promo'] = $promo ? array(
            'id' => (int) $promo->ms_promo_id,
            'name' => $promo->ms_promo_name,
            'tipe' => $promo->ms_promo_tipe,
            'value' => (int) $promo->ms_promo_value,
        ) : null;

        $customer = $this->billing_model->get_customer_detail($table->table_customer_id);
        $data['member_name'] = $customer ? $customer->customer_name : null;

        echo json_encode(['code' => 200, 'result' => $data]);
    }

    private function _post_body()
    {
        if ($this->input->method() !== 'post') {
            http_response_code(405);
            echo json_encode(['code' => 405, 'result' => 'Method Not Allowed, gunakan POST']);
            return null;
        }
        return (array) json_decode(file_get_contents('php://input'), true);
    }

    // cabang milik user yang melakukan aksi: dicari dari ms_user.user_branch, coba lewat paid_by
    // (user_id) dulu, kalau tidak ada coba lewat created_by (username), default 1 kalau keduanya gagal
    private function _resolve_branch($paid_by = null, $created_by = null)
    {
        if (!empty($paid_by)) {
            $user = $this->db->where('user_id', (int) $paid_by)->get('ms_user')->row();
            if ($user) return (int) $user->user_branch;
        }
        if (!empty($created_by)) {
            $user = $this->db->where('username', $created_by)->get('ms_user')->row();
            if ($user) return (int) $user->user_branch;
        }
        return 1;
    }

    // perintah relay masuk antrian relay_command, dijalankan program reader baru
    // (di dalam aplikasi kasir Windows, lib/services/relay) yang memegang COM port box Arduino - menggantikan file sinyal
    // {relay}on.txt/{relay}off.txt untuk reader.exe lama
    private function _write_relay_signal($relay_number, $status)
    {
        $this->relay_model->enqueue($relay_number, $status, 'billing');
    }

}

