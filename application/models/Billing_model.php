<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class billing_model extends CI_Model {
    public function __construct() {
        parent::__construct();
    }

    public function get_table_list() {
        $this->db->select('*');
        $this->db->where('is_active', 1);
        $query = $this->db->get('table_active');
        return $query->result();
    }

    // promo tipe 'Fix' = paket harga+durasi tetap (lihat calculate_price()) - meja yang memakainya
    // tidak boleh ditambah durasi lagi karena akan merusak asumsi paket tetapnya
    public function is_fix_promo($promo_id) {
        if (empty($promo_id)) return false;
        $promo = $this->db->where('ms_promo_id', $promo_id)->get('ms_promo')->row();
        return $promo && $promo->ms_promo_tipe === 'Fix';
    }

    public function get_table_by_id($table_id) {
        $this->db->where('table_id', $table_id);
        return $this->db->get('table_active')->row();
    }

    // daftar meja aktif urut table_id (dipakai reset_lampu, supaya diproses berurutan "meja 1 sampai selesai")
    public function get_table_list_ordered() {
        $this->db->select('table_id, relay_number, table_active');
        $this->db->where('is_active', 1);
        $this->db->order_by('table_id', 'ASC');
        $query = $this->db->get('table_active');
        return $query->result();
    }

    public function get_payment_by_id($payment_id) {
        $this->db->where('payment_id', $payment_id);
        return $this->db->get('ms_payment')->row();
    }

    // transaction_table menyimpan ID internal meja (table_id), yang belum tentu sama dengan nomor meja
    // yang dilihat kasir/pelanggan (table_number) - nota & daftar transaksi harus memakai nomornya.
    private $table_number_cache = null;
    private function table_number_for($table_id) {
        if ($this->table_number_cache === null) {
            $this->table_number_cache = array();
            foreach ($this->db->select('table_id, table_number')->get('table_active')->result() as $r) {
                $this->table_number_cache[(int) $r->table_id] = $r->table_number;
            }
        }
        $table_id = (int) $table_id;
        if (isset($this->table_number_cache[$table_id])) {
            $digits = preg_replace('/\D/', '', (string) $this->table_number_cache[$table_id]);
            if ($digits !== '') return (int) $digits;
        }
        return $table_id;
    }

    // promo Fix: transaction_discount berisi nilai paketnya (harga akhir), bukan potongan sungguhan -
    // di nota/daftar transaksi tidak boleh tampil sebagai "Diskon". Hasil dicache per promo.
    private $fix_promo_cache = array();
    private function is_fix_promo_cached($promo_id) {
        $promo_id = (int) $promo_id;
        if (!isset($this->fix_promo_cache[$promo_id])) {
            $this->fix_promo_cache[$promo_id] = $this->is_fix_promo($promo_id);
        }
        return $this->fix_promo_cache[$promo_id];
    }

    private function map_transaction($row) {
        return array(
            'id' => (int) $row->transaction_id,
            'inv' => $row->transaction_inv,
            'date' => $row->transaction_date,
            'mode' => $row->transaction_mode,
            'customer_id' => $row->transaction_customer_id !== null ? (int) $row->transaction_customer_id : null,
            'payment_id' => (int) $row->transaction_payment_id,
            'promo_id' => (int) $row->transaction_promo_id,
            'start_time' => $row->transaction_start_time,
            'end_time' => $row->transaction_end_time,
            'duration' => $row->transaction_duration,
            'sub_total' => (int) $row->transaction_sub_total,
            'discount' => $this->is_fix_promo_cached($row->transaction_promo_id) ? 0 : (int) $row->transaction_discount,
            'tax' => (int) $row->transaction_tax,
            'service_charge' => isset($row->transaction_service_charge) ? (int) $row->transaction_service_charge : 0,
            'tax_percent' => isset($row->transaction_tax_percent) ? (float) $row->transaction_tax_percent : 0,
            'service_percent' => isset($row->transaction_service_percent) ? (float) $row->transaction_service_percent : 0,
            'member_discount' => isset($row->transaction_member_discount) ? (int) $row->transaction_member_discount : 0,
            'total_bill' => (int) $row->transaction_total_bill,
            'rounding' => isset($row->transaction_rounding) ? (int) $row->transaction_rounding : 0,
            'table' => $this->table_number_for($row->transaction_table),
            'table_category' => isset($row->transaction_table_category) ? $row->transaction_table_category : null,
            'status' => $row->transaction_status,
            'cancelled_by' => $row->transaction_cancelled_by,
            'cancelled_at' => $row->transaction_cancelled_at,
            'payment_type' => $row->transaction_type,
            'created_by' => $row->created_by,
            'paid_by' => (int) $row->paid_by,
            'payment_edited_by' => $row->transaction_payment_edited_by,
            'payment_edited_at' => $row->transaction_payment_edited_at,
        );
    }

    public function get_transaction_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $total_items = (int) $this->db->count_all_results('transaction');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->order_by('transaction_id', 'DESC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('transaction');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_transaction($row);
        }

        return array(
            'data' => $data,
            'pagination' => array(
                'current_page' => $page,
                'per_page' => $per_page,
                'total_items' => $total_items,
                'total_pages' => $total_pages,
                'has_next_page' => $page < $total_pages,
                'has_prev_page' => $page > 1,
            ),
        );
    }

    public function get_transaction_detail($transaction_id) {
        if (empty($transaction_id)) return null;
        $this->db->where('transaction_id', $transaction_id);
        $row = $this->db->get('transaction')->row();
        return $row ? $this->map_transaction($row) : null;
    }

    // ganti metode pembayaran transaksi yang sudah selesai. Ditolak kalau transaksi tidak ditemukan,
    // sudah dibatalkan, metode baru tidak ada, atau metode LAMA/BARU adalah "Potong Saldo" - karena
    // saldo customer sudah/divalidasi & dipotong lewat gameon berdasarkan metode ASLI saat transaksi
    // dibuat (lihat Billing::payment()), dan tidak ada logika koreksi saldo untuk kasus edit setelah itu.
    // return true kalau berhasil, atau salah satu dari 'NOT_FOUND'/'CANCELLED'/'PAYMENT_NOT_FOUND'/'SALDO_NOT_ALLOWED'.
    public function edit_payment_transaction($transaction_id, $payment_id, $created_by) {
        $this->db->where('transaction_id', $transaction_id);
        $transaction = $this->db->get('transaction')->row();
        if (!$transaction) return 'NOT_FOUND';
        if (strtolower($transaction->transaction_status) === 'cancel') return 'CANCELLED';

        $old_payment = $transaction->transaction_payment_id
            ? $this->db->where('payment_id', $transaction->transaction_payment_id)->get('ms_payment')->row()
            : null;
        $new_payment = $this->db->where('payment_id', $payment_id)->get('ms_payment')->row();
        if (!$new_payment) return 'PAYMENT_NOT_FOUND';

        $old_is_saldo = $old_payment && $old_payment->payment_name === 'Potong Saldo';
        $new_is_saldo = $new_payment->payment_name === 'Potong Saldo';
        if ($old_is_saldo || $new_is_saldo) return 'SALDO_NOT_ALLOWED';

        $this->db->trans_start();
        $this->db->where('transaction_id', $transaction_id);
        $this->db->update('transaction', array(
            'transaction_payment_id' => $payment_id,
            'transaction_payment_edited_by' => $created_by,
            'transaction_payment_edited_at' => date('Y-m-d H:i:s'),
        ));
        $this->db->trans_complete();
        if (!$this->db->trans_status()) return false;

        $this->db->where('transaction_id', $transaction_id);
        $updated = $this->db->get('transaction')->row_array();
        if ($updated) {
            $this->online_report->sync('transaction', 'update', $transaction_id, $updated);
        }

        return true;
    }

    // batalkan transaksi billing yang sudah selesai (bukan sesi meja yang belum dibayar - itu lewat
    // cancel_table). Sama seperti Cafe_model::cancel_transaction_cafe: UPDATE bersyarat
    // (status != Cancel) dalam satu query atomik supaya tidak bisa dibatalkan dua kali, lalu catat
    // cancelled_by/at buat jejak audit. Tidak ada stok untuk dikembalikan (beda dari cafe).
    // return true kalau berhasil, 'NOT_FOUND', atau 'ALREADY_CANCELLED'.
    public function cancel_transaction($transaction_id, $created_by) {
        $this->db->where('transaction_id', $transaction_id);
        $transaction = $this->db->get('transaction')->row();
        if (!$transaction) return 'NOT_FOUND';

        $this->db->trans_start();
        $this->db->where('transaction_id', $transaction_id);
        $this->db->where('transaction_status !=', 'Cancel');
        $this->db->update('transaction', array(
            'transaction_status' => 'Cancel',
            'transaction_cancelled_by' => $created_by,
            'transaction_cancelled_at' => date('Y-m-d H:i:s'),
        ));

        if ($this->db->affected_rows() <= 0) {
            $this->db->trans_complete();
            return 'ALREADY_CANCELLED';
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status()) return false;

        $this->db->where('transaction_id', $transaction_id);
        $updated = $this->db->get('transaction')->row_array();
        if ($updated) {
            $this->online_report->sync('transaction', 'update', $transaction_id, $updated);
        }

        return true;
    }

    private function map_transaction_saldo($row) {
        return array(
            'id' => (int) $row->transaksi_saldo_id,
            'inv' => $row->transaksi_saldo_inv,
            'customer_id' => (int) $row->customer_id,
            'customer_name' => isset($row->customer_name) ? $row->customer_name : null,
            'ms_saldo_id' => (int) $row->transaksi_saldo_amount,
            'nominal' => isset($row->ms_saldo_nominal) ? (int) $row->ms_saldo_nominal : null,
            'pay' => (int) $row->transaction_saldo_pay,
            'discount_pay' => (int) $row->transaction_discount_pay,
            'payment_id' => (int) $row->transaksi_saldo_payment_id,
            'payment_name' => isset($row->payment_name) ? $row->payment_name : null,
            'status' => $row->transaksi_saldo_status,
            'created_by' => $row->created_by,
            'created_at' => $row->created_at,
            'paid_by' => (int) $row->paid_by,
        );
    }

    public function get_transaction_saldo_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $total_items = (int) $this->db->count_all_results('transaksi_saldo');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->select('ts.*, c.customer_name, p.payment_name, ms.ms_saldo_nominal', false);
        $this->db->from('transaksi_saldo ts');
        $this->db->join('ms_customer c', 'c.customer_id = ts.customer_id', 'left');
        $this->db->join('ms_payment p', 'p.payment_id = ts.transaksi_saldo_payment_id', 'left');
        $this->db->join('ms_saldo ms', 'ms.ms_saldo_id = ts.transaksi_saldo_amount', 'left');
        $this->db->order_by('ts.transaksi_saldo_id', 'DESC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get();

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_transaction_saldo($row);
        }

        return array(
            'data' => $data,
            'pagination' => array(
                'current_page' => $page,
                'per_page' => $per_page,
                'total_items' => $total_items,
                'total_pages' => $total_pages,
                'has_next_page' => $page < $total_pages,
                'has_prev_page' => $page > 1,
            ),
        );
    }

    private function get_business_day_range() {
        // hari operasional: 06:00 hari ini s/d 05:59:59 besok pagi dianggap 1 hari (jam buka venue
        // 06:00 - 04:00 keesokan harinya, cutoff-nya dipakai jam buka).
        // sebelum jam 06:00 masih dihitung business_date kemarin, jam 06:00 ke atas baru hari berikutnya
        $cutoff_hour = 6;
        $now = time();

        if ((int) date('G', $now) < $cutoff_hour) {
            $business_date = date('Y-m-d', strtotime('-1 day', $now));
        } else {
            $business_date = date('Y-m-d', $now);
        }

        $start = $business_date . sprintf(' %02d:00:00', $cutoff_hour);
        $end = date('Y-m-d', strtotime($start . ' +1 day')) . sprintf(' %02d:59:59', $cutoff_hour - 1);

        return array('business_date' => $business_date, 'start' => $start, 'end' => $end);
    }

    public function get_total_transaction_per_cashier($user_id) {
        $range = $this->get_business_day_range();

        $this->db->select('t.paid_by, u.username, COUNT(t.transaction_id) AS total_transaction, SUM(t.transaction_total_bill) AS total_amount', false);
        $this->db->from('transaction t');
        $this->db->join('ms_user u', 'u.user_id = t.paid_by', 'left');
        $this->db->where('t.created_at >=', $range['start']);
        $this->db->where('t.created_at <', $range['end']);
        $this->db->where('t.transaction_status !=', 'cancel');
        $this->db->group_by('t.paid_by');
        $this->db->order_by('total_amount', 'DESC');
        $query = $this->db->get();

        $cashiers = array();
        $current_cashier = null;
        foreach ($query->result() as $row) {
            $item = array(
                'user_id' => (int) $row->paid_by,
                'username' => $row->username,
                'total_transaction' => (int) $row->total_transaction,
                'total_amount' => (int) $row->total_amount,
            );
            $cashiers[] = $item;
            if ((int) $row->paid_by === (int) $user_id) {
                $current_cashier = $item;
            }
        }

        if ($current_cashier === null) {
            $user = $this->db->where('user_id', $user_id)->get('ms_user')->row();
            $current_cashier = array(
                'user_id' => (int) $user_id,
                'username' => $user ? $user->username : null,
                'total_transaction' => 0,
                'total_amount' => 0,
            );
        }

        return array(
            'business_date' => $range['business_date'],
            'cashiers' => $cashiers,
            'current_cashier' => $current_cashier,
        );
    }

    public function get_promo_detail($promo_id) {
        if (empty($promo_id)) return null;
        $this->db->where('ms_promo_id', $promo_id);
        return $this->db->get('ms_promo')->row();
    }

    public function get_customer_detail($customer_id) {
        if (empty($customer_id)) return null;
        $this->db->where('customer_id', $customer_id);
        return $this->db->get('ms_customer')->row();
    }

    // ambil baris table_active terbaru dan push ke onlinereport - dipanggil setelah setiap update
    // sukses di tabel ini (lihat masing-masing method di bawah untuk titik panggilnya)
    private function sync_table_active($table_id, $action = 'update') {
        $row = $this->get_table_by_id($table_id);
        if ($row) {
            $data = (array) $row;
            // table_active & is_active kolom BIT(1) - mysqli mengembalikannya sebagai string "0"/"1".
            // Kalau dikirim apa adanya (string), sisi onlinereport yang nyimpannya ke kolom BIT(1) juga
            // akan menganggap string '0'/'1' sebagai POLA BIT dari karakternya (ASCII 48/49 - butuh 6 bit),
            // bukan nilai desimal 0/1 - makanya muncul error "Out of range value for column". Cast ke int
            // dulu supaya json_encode mengirim angka murni (0/1), bukan string.
            $data['table_active'] = (int) $row->table_active;
            $data['is_active'] = (int) $row->is_active;
            $this->online_report->sync('table_active', $action, $table_id, $data);
        }
    }

    public function book_table($table_id, $data) {
        if (!$this->get_table_by_id($table_id)) return false;
        $this->db->where('table_id', $table_id);
        $success = $this->db->update('table_active', $data);
        if ($success) $this->sync_table_active($table_id);
        return $success;
    }

    public function edit_table_active($table_id, $active) {
        $this->db->where('table_id', $table_id);
        $success = $this->db->update('table_active', array('table_active' => $active));
        if ($success) $this->sync_table_active($table_id);
        return $success;
    }

    public function get_setting_table() {
        $this->db->select('table_id, relay_number, table_number, table_category, table_active, category_meja_name');
        $this->db->join('category_meja', 'category_meja.category_meja_id = table_active.table_category', 'left');
        $this->db->where('is_active', 1);
        $this->db->order_by('table_id', 'ASC');
        $query = $this->db->get('table_active');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'table_id' => (int) $row->table_id,
                'table_relay' => (int) $row->relay_number,
                'table_number' => $row->table_number,
                // table_category adalah category_meja_id (int) - sebelumnya field ini dipakai
                // seolah-olah berisi NAMA kategori di sisi Flutter, padahal isinya id, jadi
                // simpan kategori disertakan juga namanya (category_meja_name) untuk ditampilkan
                'table_category_id' => $row->table_category !== null ? (int) $row->table_category : null,
                'table_category_name' => $row->category_meja_name,
                'table_active' => $row->table_active,
            );
        }
        return $data;
    }

    public function update_setting_table($table_id, $data) {
        $update = array();
        if (array_key_exists('table_relay', $data)) $update['relay_number'] = (int) $data['table_relay'];
        if (array_key_exists('table_number', $data)) $update['table_number'] = $data['table_number'];
        // category_meja_id selalu >= 1, jadi 0/kosong dianggap "tidak diisi" (bukan permintaan mengosongkan category) untuk mencegah ke-reset tidak sengaja
        if (!empty($data['table_category'])) $update['table_category'] = (int) $data['table_category'];

        if (empty($update)) return false;

        $this->db->where('table_id', $table_id);
        $success = $this->db->update('table_active', $update);
        if ($success) $this->sync_table_active($table_id);
        return $success;
    }

    private function time_to_seconds($time) {
        sscanf($time, '%d:%d:%d', $h, $m, $s);
        return ((int) $h * 3600) + ((int) $m * 60) + (int) $s;
    }

    private function seconds_to_time($seconds) {
        $h = (int) floor($seconds / 3600);
        $m = (int) floor(($seconds % 3600) / 60);
        $s = $seconds % 60;
        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    public function add_duration($table_id, $additional_duration) {
        $table = $this->get_table_by_id($table_id);
        if (!$table) return false;

        $additional_seconds = $this->time_to_seconds($additional_duration);
        $new_duration_seconds = $this->time_to_seconds($table->table_duration) + $additional_seconds;
        $new_end_time = date('Y-m-d H:i:s', strtotime($table->table_end_time) + $additional_seconds);

        $data = array(
            'table_end_time' => $new_end_time,
            'table_duration' => $this->seconds_to_time($new_duration_seconds),
        );

        $this->db->where('table_id', $table_id);
        $success = $this->db->update('table_active', $data);
        if ($success) $this->sync_table_active($table_id);
        return $success;
    }

    private function default_table_state() {
        return array(
            'table_customer_id' => null,
            // table_promo_id NOT NULL di database, jadi direset ke 0
            'table_promo_id' => 0,
            'table_mode' => null,
            'table_start_time' => null,
            'table_end_time' => null,
            'table_duration' => null,
            'table_bill' => 0,
            'table_active' => 0,
        );
    }

    public function reset_table() {
        $ids = array();
        foreach ($this->get_table_list() as $row) $ids[] = (int) $row->table_id;

        $success = $this->db->update('table_active', $this->default_table_state());
        if ($success) {
            foreach ($ids as $table_id) $this->sync_table_active($table_id);
        }
        return $success;
    }

    // "klaim" meja untuk dibayar: UPDATE bersyarat table_active=1 -> 0 dalam satu query atomik.
    // Kalau 2 permintaan payment nyaris bersamaan untuk meja yang sama, MySQL mengunci baris ini
    // selama UPDATE berjalan sehingga hanya SATU yang bisa mengubah table_active dari 1 ke 0 -
    // permintaan kedua akan melihat affected_rows()==0 dan gagal, mencegah pembayaran ganda pada satu sesi.
    public function claim_table_for_payment($table_id) {
        $this->db->where('table_id', $table_id);
        $this->db->where('table_active', 1);
        $this->db->update('table_active', array('table_active' => 0));
        return $this->db->affected_rows() > 0;
    }

    // kembalikan table_active ke 1 kalau add_transaction() gagal setelah klaim berhasil, supaya meja
    // tidak nyangkut nonaktif tanpa ada transaksi yang tercatat
    public function unclaim_table($table_id) {
        $this->db->where('table_id', $table_id);
        return $this->db->update('table_active', array('table_active' => 1));
    }

    // kebalikan dari claim_table_for_payment(): UPDATE bersyarat table_active=0 -> 1, dipakai untuk
    // "mengunci" meja TUJUAN pada move_table() supaya dua perpindahan yang nyaris bersamaan ke meja
    // kosong yang sama tidak bisa berdua-duanya berhasil
    public function claim_free_table($table_id) {
        $this->db->where('table_id', $table_id);
        $this->db->where('table_active', 0);
        $this->db->update('table_active', array('table_active' => 1));
        return $this->db->affected_rows() > 0;
    }

    // kembalikan table_active ke 0 kalau move_table() gagal setelah meja tujuan terlanjur diklaim
    public function mark_table_free($table_id) {
        $this->db->where('table_id', $table_id);
        return $this->db->update('table_active', array('table_active' => 0));
    }

    public function clear_table($table_id) {
        $this->db->where('table_id', $table_id);
        $success = $this->db->update('table_active', $this->default_table_state());
        if ($success) $this->sync_table_active($table_id);
        return $success;
    }

    public function move_table($from_table_id, $to_table_id) {
        $this->db->trans_start();

        $this->db->where('table_id', $from_table_id);
        $source = $this->db->get('table_active')->row();

        if ($source) {
            $data = array(
                'table_customer_id' => $source->table_customer_id,
                'table_promo_id' => $source->table_promo_id,
                'table_mode' => $source->table_mode,
                'table_start_time' => $source->table_start_time,
                'table_end_time' => $source->table_end_time,
                'table_duration' => $source->table_duration,
                'table_bill' => $source->table_bill,
                // table_active TIDAK disalin di sini - meja asal & tujuan sudah benar diklaim/dibebaskan
                // secara atomik oleh claim_table_for_payment()/claim_free_table() di controller sebelum
                // fungsi ini dipanggil (lihat move_table() di Billing.php)
            );

            $this->db->where('table_id', $to_table_id);
            $this->db->update('table_active', $data);

            $this->clear_table($from_table_id);
        }

        $this->db->trans_complete();
        if (!$source || !$this->db->trans_status()) return false;

        $this->sync_table_active($to_table_id);
        return true;
    }

    private function generate_transaction_inv() {
        // format: INV/DD/MM00001, sequence 00001-99999 lalu diulang lagi dari 00001
        $total = $this->db->count_all_results('transaction');
        $seq = ($total % 99999) + 1;
        $seq = str_pad($seq, 5, '0', STR_PAD_LEFT);
        return 'INV/' . date('d') . '/' . date('m') . $seq;
    }

    private function calculate_discount($promo_id, $total_bill) {
        if (empty($promo_id)) return 0;

        $promo = $this->db->where('ms_promo_id', $promo_id)->get('ms_promo')->row();
        if (!$promo) return 0;

        if ($promo->ms_promo_tipe === 'Diskon') {
            return (int) round($total_bill * $promo->ms_promo_value / 100);
        }
        // potongan rupiah, tidak lebih dari tagihannya
        if ($promo->ms_promo_tipe === 'Nominal') {
            return (int) min(max(0, (int) $promo->ms_promo_value), max(0, (int) $total_bill));
        }
        if ($promo->ms_promo_tipe === 'Fix') {
            return (int) $promo->ms_promo_value;
        }
        return 0;
    }

    // nama kategori meja (mis. "Smoking") DI-SNAPSHOT ke kolom transaction_table_category saat
    // transaksi dibuat, bukan disimpan sebagai referensi ke category_meja - supaya riwayat transaksi
    // tetap menunjukkan kategori yang berlaku SAAT itu, walau meja dipindah kategori atau kategori
    // di-rename belakangan (lihat map_transaction() & get_billing_report() yang membaca kolom ini).
    private function get_table_category_name($table_id) {
        $this->db->select('category_meja_name', false);
        $this->db->from('table_active t');
        $this->db->join('category_meja c', 'c.category_meja_id = t.table_category', 'left');
        $this->db->where('t.table_id', $table_id);
        $row = $this->db->get()->row();
        return $row ? $row->category_meja_name : null;
    }

    public function add_transaction($data) {
        $this->db->trans_start();

        $insert = array(
            'transaction_inv' => $this->generate_transaction_inv(),
            'transaction_date' => date('Y-m-d'),
            'transaction_mode' => $data['mode'],
            'transaction_customer_id' => $data['customer_id'],
            'transaction_payment_id' => $data['payment_id'],
            'transaction_promo_id' => $data['promo_id'],
            'transaction_start_time' => $data['start_time'],
            'transaction_end_time' => $data['end_time'],
            'transaction_duration' => $data['duration'],
            'start_at' => !empty($data['start_at']) ? $data['start_at'] : null,
            'transaction_sub_total' => $data['sub_total'],
            // diskon promo yang sudah dihitung controller (dari tagihan SEBELUM diskon) dipakai apa adanya;
            // tanpa itu, hitung dari total_bill seperti sebelumnya
            'transaction_discount' => isset($data['discount']) ? (int) $data['discount'] : $this->calculate_discount($data['promo_id'], $data['total_bill']),
            'transaction_tax' => $data['tax'],
            'transaction_total_bill' => $data['total_bill'],
            'transaction_table' => $data['table'],
            'transaction_table_category' => $this->get_table_category_name($data['table']),
            'transaction_status' => 'Done',
            'transaction_type' => !empty($data['payment_type']) ? $data['payment_type'] : 'Normal',
            'created_by' => $data['created_by'],
            'paid_by' => $data['paid_by'],
            'transaction_upload_status' => 'N',
            'branch' => !empty($data['branch']) ? (int) $data['branch'] : 1,
        );
        $this->db->insert('transaction', $insert);
        $transaction_id = $this->db->insert_id();

        $this->db->trans_complete();
        if (!$this->db->trans_status()) return false;

        $this->online_report->sync('transaction', 'insert', $transaction_id, array_merge(
            array('transaction_id' => $transaction_id),
            $insert
        ));
        // dikembalikan sebagai array (bukan cuma id) supaya caller (Billing::payment()) bisa
        // meneruskan transaction_inv yang ASLI ke Flutter - sebelumnya FE mengarang nomor invoice-nya
        // sendiri (InvoiceRepository._buildInvoiceNumber, cuma counter lokal di memori) yang tidak
        // sinkron sama sekali dengan yang tersimpan di database, jadi nota yang baru dicetak bisa
        // beda nomor dengan yang muncul kalau nanti di-reprint dari daftar transaksi.
        return array('id' => $transaction_id, 'inv' => $insert['transaction_inv']);
    }

    // Kolom member ditulis terpisah dari insert di add_transaction() supaya payload yang disinkron ke
    // onlinereport tidak berubah bentuk (lihat database/migration_member.sql).
    public function set_transaction_member($transaction_id, $member_id, $member_discount) {
        $this->db->where('transaction_id', $transaction_id);
        return $this->db->update('transaction', array(
            'transaction_member_id' => (int) $member_id,
            'transaction_member_discount' => (int) $member_discount,
        ));
    }

    public function cancel_table($table_id, $created_by, $paid_by, $branch = 1) {
        $table = $this->get_table_by_id($table_id);
        if (!$table) return false;

        $this->db->trans_start();

        $insert = array(
            'transaction_inv' => $this->generate_transaction_inv(),
            'transaction_date' => date('Y-m-d'),
            'transaction_mode' => $table->table_mode,
            'transaction_customer_id' => $table->table_customer_id,
            'transaction_payment_id' => 0,
            'transaction_promo_id' => $table->table_promo_id,
            'transaction_start_time' => $table->table_start_time,
            'transaction_end_time' => date('Y-m-d H:i:s'),
            'transaction_duration' => $table->table_duration,
            'transaction_sub_total' => 0,
            'transaction_discount' => 0,
            'transaction_tax' => 0,
            'transaction_total_bill' => 0,
            'transaction_table' => $table_id,
            'transaction_table_category' => $this->get_table_category_name($table_id),
            'transaction_status' => 'cancel',
            'created_by' => $created_by,
            'paid_by' => $paid_by,
            'transaction_upload_status' => 'N',
            'branch' => $branch,
        );
        $this->db->insert('transaction', $insert);
        $transaction_id = $this->db->insert_id();

        $this->clear_table($table_id);

        $this->db->trans_complete();
        if (!$this->db->trans_status()) return false;

        $this->online_report->sync('transaction', 'insert', $transaction_id, array_merge(
            array('transaction_id' => $transaction_id),
            $insert
        ));
        return $transaction_id;
    }

    // category_meja_price (1-5) menentukan kolom harga ms_master_price yang dipakai:
    // 1 = master_price_price, 2 = master_price_price_2, dst sampai 5 = master_price_price_5
    public function get_category_meja_price_tier($category_meja_id) {
        if (empty($category_meja_id)) return 1;

        $this->db->where('category_meja_id', $category_meja_id);
        $row = $this->db->get('category_meja')->row();
        if (!$row || empty($row->category_meja_price)) return 1;

        $tier = (int) $row->category_meja_price;
        return in_array($tier, array(1, 2, 3, 4, 5)) ? $tier : 1;
    }

    private function get_price_per_hour($day, $hour, $price_tier = 1) {
        $price_column = $price_tier > 1 ? 'master_price_price_' . $price_tier : 'master_price_price';

        $this->db->select($price_column, false);
        $this->db->where('master_price_days', $day);
        $this->db->where('master_price_time', $hour);
        $row = $this->db->get('ms_master_price')->row();
        return $row ? (int) $row->$price_column : 0;
    }

    // minute_setting_time (1 atau 6) menentukan kelipatan pembulatan durasi (menit) sebelum dihitung harganya
    private function get_minute_step() {
        $row = $this->db->get('minute_setting')->row();
        if (!$row) return 1;

        $step = (int) $row->minute_setting_time;
        return in_array($step, array(1, 6)) ? $step : 1;
    }

    private function calculate_billing($start_time, $end_time, $price_tier = 1) {
        $start_ts = strtotime($start_time);
        $end_ts = strtotime($end_time);
        $total_minutes = (int) floor(($end_ts - $start_ts) / 60);

        // durasi dibulatkan ke atas ke kelipatan minute_step, mis. step=6 & durasi 62 menit -> dianggap 66 menit.
        // sesi dengan durasi positif (termasuk di bawah 1 menit) tetap ditagih minimal satu minute_step,
        // supaya checkout sesaat setelah booking tidak jadi gratis (total_minutes=0).
        $minute_step = $this->get_minute_step();
        if ($end_ts > $start_ts) {
            $total_minutes = max($minute_step, (int) (ceil($total_minutes / $minute_step) * $minute_step));
        } else {
            $total_minutes = 0;
        }

        // durasi dipecah per blok selama minute_step menit (dihitung dari jam mulai sesi), dan SETIAP blok
        // memakai harga per jam pada saat blok itu DIMULAI - walau blok menyeberang jam pergantian tarif
        // (mis. blok 18:57-19:03 tetap tarif jam 18:xx). Dengan minute_step=1 hasilnya sama dengan hitungan
        // per menit, karena satu menit tidak pernah menyeberang jam.
        $total = 0;
        $cursor_ts = $start_ts;
        $blocks_left = (int) ($total_minutes / $minute_step);
        while ($blocks_left > 0) {
            $price_per_hour = $this->get_price_per_hour(date('l', $cursor_ts), (int) date('G', $cursor_ts), $price_tier);
            $total += ($price_per_hour / 60) * $minute_step;

            $cursor_ts += $minute_step * 60;
            $blocks_left--;
        }

        return (int) round($total);
    }

    // Hari (1=Senin..7=Minggu, sesuai date('N')) dan/atau jendela jam (valid_time_start/valid_time_end,
    // jam 0-24) yang membatasi kapan sebuah promo boleh dipakai - lihat kolom terkait di ms_promo dan
    // validasinya di Master::_parse_promo_schedule(). Promo dengan jendela jam HANYA boleh dipakai untuk
    // mode Timer (durasinya pasti diketahui di muka, bisa dicek pas & sesudahnya - mode Reguler open-ended
    // jadi tidak bisa dijamin selesai dalam jendela). Return null kalau boleh, atau pesan penolakan.
    public function validate_promo_schedule($promo, $start_time, $end_time, $mode) {
        if (empty($promo->valid_days) && $promo->valid_time_start === null && $promo->valid_time_end === null) {
            return null;
        }

        if (!empty($promo->valid_days)) {
            $allowed_days = array_map('intval', explode(',', $promo->valid_days));
            $day_of_week = (int) date('N', strtotime($start_time));
            if (!in_array($day_of_week, $allowed_days, true)) {
                return 'Promo "' . $promo->ms_promo_name . '" tidak berlaku pada hari ini';
            }
        }

        if ($promo->valid_time_start !== null && $promo->valid_time_end !== null) {
            if (strtoupper((string) $mode) !== 'TIMER') {
                return 'Promo "' . $promo->ms_promo_name . '" hanya berlaku untuk mode Timer (ada batas jam berlaku)';
            }

            $hour_of_day = function ($datetime) {
                $ts = strtotime($datetime);
                return ((int) date('H', $ts)) + ((int) date('i', $ts)) / 60 + ((int) date('s', $ts)) / 3600;
            };
            $start_hod = $hour_of_day($start_time);
            // end_hod dihitung sebagai start_hod + durasi (jam), BUKAN hour-of-day terpisah dari
            // end_time - kalau dihitung terpisah, sesi yang melewati tengah malam (mis. mulai 23:00
            // durasi 1 jam -> selesai 00:00 keesokan harinya) akan "membungkus" jadi jam kecil (0.0) dan
            // lolos dari pengecekan batas atas, padahal jelas sudah lewat jendela berlaku promo.
            $end_hod = $end_time !== null
                ? $start_hod + ((strtotime($end_time) - strtotime($start_time)) / 3600)
                : null;

            // valid_time_start bisa lebih besar dari valid_time_end - itu artinya jendela melewati
            // tengah malam (mis. 22 s/d 4 = berlaku 22:00 malam - 04:00 keesokan paginya). Supaya
            // jendela normal (9-12) DAN jendela lintas-tengah-malam (22-4) bisa dicek dengan rumus
            // yang sama, semuanya digeser relatif ke valid_time_start (jadi start jendela = 0) lalu
            // dibungkus modulo 24 jam - window_length adalah panjang jendela dalam jam.
            $window_length = fmod((float) $promo->valid_time_end - (float) $promo->valid_time_start + 24, 24);
            $shifted_start = fmod($start_hod - (float) $promo->valid_time_start + 24, 24);
            $shifted_end = $end_hod !== null ? $shifted_start + ($end_hod - $start_hod) : null;

            if ($shifted_start > $window_length) {
                return 'Promo "' . $promo->ms_promo_name . '" hanya berlaku antara jam ' . $promo->valid_time_start . ':00 - ' . $promo->valid_time_end . ':00';
            }
            if ($shifted_end !== null && $shifted_end > $window_length) {
                return 'Promo "' . $promo->ms_promo_name . '" hanya berlaku sampai jam ' . $promo->valid_time_end . ':00';
            }
        }

        return null;
    }

    public function calculate_price($start_time, $end_time, $promo_id, $price_tier = 1, $mode = null) {
        $promo = !empty($promo_id) ? $this->db->where('ms_promo_id', $promo_id)->get('ms_promo')->row() : null;

        $promo_rejected_reason = null;

        // promo dengan batas jam (ms_promo.hour, mis. "Promo 2 Jam") tidak boleh dipakai kalau waktu
        // main yang SEBENARNYA sudah melebihi batas itu - main lebih pendek dari batas tetap boleh
        // (wajar, mis. beli paket 2 jam tapi baru main 1.5 jam). Kalau melebihi, promo diabaikan
        // (dihitung seperti tidak pilih promo). Divalidasi di sini (bukan cuma di FE) supaya tidak bisa
        // dilewati dengan memanggil Billing/payment langsung.
        if ($promo && !empty($promo->hour)) {
            $elapsed_hours = (strtotime($end_time) - strtotime($start_time)) / 3600;
            if ($elapsed_hours > (float) $promo->hour) {
                $promo_rejected_reason = 'Promo ini hanya berlaku untuk maksimal ' . $promo->hour . ' jam - waktu main sudah melebihi batas tersebut';
                $promo = null;
                $promo_id = null;
            }
        }

        // hari/jendela jam berlaku promo (lihat validate_promo_schedule) - dicek ulang di sini dengan
        // waktu main SEBENARNYA (bisa berubah dari rencana awal kalau ada tambah durasi/checkout lebih
        // awal), bukan cuma sekali di book_table() saat booking
        if ($promo) {
            $schedule_error = $this->validate_promo_schedule($promo, $start_time, $end_time, $mode);
            if ($schedule_error !== null) {
                $promo_rejected_reason = $schedule_error;
                $promo = null;
                $promo_id = null;
            }
        }

        if ($promo && $promo->ms_promo_tipe === 'Fix') {
            // promo Fix: subtotal & total sudah ditentukan oleh ms_promo_value, tidak dihitung ulang, tidak ada diskon.
            // dibatasi minimal 0 supaya promo dengan nilai negatif tidak membuat tagihan minus (sistem "membayar" customer)
            $total_billing = max(0, (int) $promo->ms_promo_value);
            $total_transaksi = max(0, (int) $promo->ms_promo_value);
            $fix_rates = $this->charge_rates();

            return array(
                'total_billing' => $total_billing,
                'total_promo' => 0,
                'total_tax' => 0,
                // harga promo Fix adalah harga akhir yang dibayar customer - tidak ditambah PPN/service
                'total_service' => 0,
                'tax_percent' => 0,
                'service_percent' => 0,
                // persen yang berlaku di Developer Setting (dipakai FE kalau kasir ganti ke promo non-Fix)
                'tax_rate' => $fix_rates['tax'],
                'service_rate' => $fix_rates['service'],
                'total_pembulatan' => 0,
                // promo Fix = harga akhir, tidak dibulatkan lagi
                'rounding_step' => 0,
                'total_transaksi' => $total_transaksi,
                'promo_rejected_reason' => $promo_rejected_reason,
            );
        }

        $total_billing = $this->calculate_billing($start_time, $end_time, $price_tier);
        $total_promo = $this->calculate_discount($promo_id, $total_billing);

        // PPN & service dari tagihan setelah promo (persen dari Developer Setting, 0 kalau dimatikan).
        // dibatasi minimal 0 supaya diskon yang lebih besar dari tagihannya (mis. promo di atas 100%) tidak
        // membuat total tagihan minus.
        $rates = $this->charge_rates();
        $base = max(0, $total_billing - $total_promo);
        $charges = Setting_model::charges_for($base, $rates['tax'], $rates['service']);
        $total_tax = $charges['tax'];
        $total_service = $charges['service'];

        // total (subtotal - diskon + PPN + service) dibulatkan ke atas ke kelipatan rounding_step
        // (Developer Setting, bawaan 500); selisihnya dikirim sebagai total_pembulatan.
        $rounded = Setting_model::round_up_total($base + $total_tax + $total_service, $rates['rounding_step']);
        $total_transaksi = $rounded['total'];

        return array(
            'total_billing' => $total_billing,
            'total_promo' => $total_promo,
            'total_tax' => $total_tax,
            'total_service' => $total_service,
            'tax_percent' => $rates['tax'],
            'service_percent' => $rates['service'],
            'tax_rate' => $rates['tax'],
            'service_rate' => $rates['service'],
            'total_pembulatan' => $rounded['rounding'],
            'rounding_step' => $rates['rounding_step'],
            'total_transaksi' => $total_transaksi,
            'promo_rejected_reason' => $promo_rejected_reason,
        );
    }

    // persen PPN/service yang berlaku sekarang (0 = dimatikan) - lihat Setting_model::charge_rates()
    public function charge_rates() {
        $this->load->model('setting_model');
        return $this->setting_model->charge_rates();
    }

    // service, persen & potongan member ditulis terpisah dari insert di add_transaction() supaya payload
    // yang disinkron ke onlinereport tidak berubah bentuk (lihat database/migration_tax_service.sql)
    public function set_transaction_charges($transaction_id, $service_charge, $tax_percent, $service_percent, $rounding = 0) {
        // hanya menulis kolom yang ADA di database (kolom ini baru lewat migration_tax_service.sql /
        // migration_rounding.sql) - kalau belum dimigrasi dilewati, bukan error
        $values = array(
            'transaction_service_charge' => (int) $service_charge,
            'transaction_tax_percent' => (float) $tax_percent,
            'transaction_service_percent' => (float) $service_percent,
            'transaction_rounding' => (int) $rounding,
        );
        foreach (array_keys($values) as $field) {
            if (!$this->db->field_exists($field, 'transaction')) unset($values[$field]);
        }
        if (empty($values)) return true;

        $this->db->where('transaction_id', $transaction_id);
        return $this->db->update('transaction', $values);
    }
}

?>