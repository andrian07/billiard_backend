<?php

class master_model extends CI_Model {
    public function __construct() {
        parent::__construct();
    }

    // sama pola dengan Opname_model::is_owner()/Pin_model::is_owner() - role 1 = owner/superadmin
    public function is_owner($user_id) {
        $this->db->where('user_id', $user_id);
        $this->db->where('is_active', 'Y');
        $user = $this->db->get('ms_user')->row();
        return $user && (int) $user->userrole === 1;
    }

    public function get_user_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->db->where('is_active', 'Y');
        $total_items = (int) $this->db->count_all_results('ms_user');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->select('*');
        $this->db->where('is_active', 'Y');
        $this->db->order_by('user_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('ms_user');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->user_id,
                'name' => $row->username,
                'role' => $row->userrole,
            );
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

    public function get_user_by_id($user_id) {
        $this->db->where('user_id', $user_id);
        $this->db->where('is_active', 'Y');
        return $this->db->get('ms_user')->row();
    }

    public function is_username_exists($username, $exclude_id = null) {
        $this->db->where('username', $username);
        $this->db->where('is_active', 'Y');
        if ($exclude_id) $this->db->where('user_id !=', $exclude_id);
        return $this->db->count_all_results('ms_user') > 0;
    }

    // ambil baris ms_user apa adanya (tanpa filter is_active) buat dikirim ke onlinereport - dipanggil
    // setelah insert/update ms_user berhasil. password (hash) SENGAJA ikut dikirim atas permintaan eksplisit.
    private function sync_ms_user($user_id, $action) {
        $this->db->where('user_id', $user_id);
        $row = $this->db->get('ms_user')->row_array();
        if (!$row) return;

        $this->online_report->sync('ms_user', $action, $user_id, $row);
    }

    public function add_user($username, $password, $userrole) {
        $data = array(
            'username' => $username,
            'password' => md5($password),
            'userrole' => $userrole,
            'is_active' => 'Y',
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->db->insert('ms_user', $data);
        $user_id = $this->db->insert_id();
        $this->sync_ms_user($user_id, 'insert');
        return $user_id;
    }

    public function edit_user($user_id, $data) {
        if (!$this->get_user_by_id($user_id)) return false;
        $this->db->where('user_id', $user_id);
        $success = $this->db->update('ms_user', $data);
        if ($success) $this->sync_ms_user($user_id, 'update');
        return $success;
    }

    public function delete_user($user_id) {
        if (!$this->get_user_by_id($user_id)) return false;
        $this->db->where('user_id', $user_id);
        $success = $this->db->update('ms_user', array('is_active' => 'N'));
        if ($success) $this->sync_ms_user($user_id, 'delete');
        return $success;
    }

    public function reset_pass_user($user_id) {
        if (!$this->get_user_by_id($user_id)) return false;
        $this->db->where('user_id', $user_id);
        $success = $this->db->update('ms_user', array('password' => md5('12345')));
        if ($success) $this->sync_ms_user($user_id, 'update');
        return $success;
    }

    public function get_customer_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->db->where('customer_active', 'Y');
        $total_items = (int) $this->db->count_all_results('ms_customer');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->select('customer_id, customer_id_number, customer_name, customer_phone, customer_address, customer_email, customer_saldo, customer_verification, customer_created_at');
        $this->db->where('customer_active', 'Y');
        $this->db->order_by('customer_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('ms_customer');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->customer_id,
                'id_number' => $row->customer_id_number,
                'name' => $row->customer_name,
                'phone' => $row->customer_phone,
                'address' => $row->customer_address,
                'email' => $row->customer_email,
                'saldo' => (int) $row->customer_saldo,
                'verification' => $row->customer_verification,
                'created_at' => $row->customer_created_at,
            );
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

    public function get_customer_list_no_pagging() {
        $this->db->select('customer_id, customer_id_number, customer_name, customer_phone, customer_address, customer_email, customer_saldo, customer_verification, customer_created_at');
        $this->db->where('customer_active', 'Y');
        $this->db->order_by('customer_id', 'ASC');
        $query = $this->db->get('ms_customer');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->customer_id,
                'id_number' => $row->customer_id_number,
                'name' => $row->customer_name,
                'phone' => $row->customer_phone,
                'address' => $row->customer_address,
                'email' => $row->customer_email,
                'saldo' => (int) $row->customer_saldo,
                'verification' => $row->customer_verification,
                'created_at' => $row->customer_created_at,
            );
        }

        return $data;
    }

    // dipakai Master::sync_customer() untuk tahu customer_id mana dari gameon yang sudah ada di lokal,
    // supaya tidak insert dobel
    public function get_existing_customer_ids(array $customer_ids) {
        if (empty($customer_ids)) return array();
        $this->db->select('customer_id');
        $this->db->where_in('customer_id', $customer_ids);
        $query = $this->db->get('ms_customer');
        return array_map(function ($row) { return (int) $row->customer_id; }, $query->result());
    }

    // insert satu customer dari hasil gameon->latest_customer() ke DB lokal. customer_id & customer_id_number
    // dipakai APA ADANYA dari gameon (bukan di-generate ulang) supaya ID tetap identik dengan gameon
    public function insert_customer_from_gameon($row) {
        $data = array(
            'customer_id' => $row['id'],
            'customer_id_number' => $row['id_number'],
            'customer_name' => $row['name'],
            'customer_phone' => $row['phone'],
            'customer_address' => $row['address'],
            'customer_pass' => $row['password'],
            'customer_email' => $row['email'],
            'customer_saldo' => $row['saldo'],
            'customer_verification' => $row['verification'],
            'customer_active' => 'Y',
            'customer_created_at' => $row['created_at'],
        );
        $this->db->insert('ms_customer', $data);
        return $this->db->affected_rows() > 0;
    }

    public function delete_customer($customer_id) {
        if (!$this->get_customer_by_id($customer_id)) return false;
        $this->db->where('customer_id', $customer_id);
        return $this->db->update('ms_customer', array('customer_active' => 'N'));
    }

    public function reset_pass_customer($customer_id) {
        if (!$this->get_customer_by_id($customer_id)) return false;
        $this->db->where('customer_id', $customer_id);
        return $this->db->update('ms_customer', array('customer_pass' => md5('12345')));
    }

    // NOTE (rekonstruksi): fungsi ini sebelumnya sempat hilang dari file ini (dipindahkan ke gameon) dan
    // tidak sempat terbaca isi aslinya sebelum hilang - ditulis ulang secara fungsional mengikuti pola
    // get_X_by_id lain di codebase ini, bukan hasil revert persis dari kode asli.
    public function get_customer_by_id($customer_id) {
        $this->db->where('customer_id', $customer_id);
        return $this->db->get('ms_customer')->row();
    }

    private function generate_transaksi_saldo_inv() {
        // format: INV/SLD/DD/MM00001, sequence 00001-99999 lalu diulang lagi dari 00001
        $total = $this->db->count_all_results('transaksi_saldo');
        $seq = ($total % 99999) + 1;
        $seq = str_pad($seq, 5, '0', STR_PAD_LEFT);
        return 'INV/SLD/' . date('d') . '/' . date('m') . $seq;
    }

    // tambah saldo customer dari pilihan ms_saldo (top up). billing_api HANYA mencatat transaksinya
    // (insert transaksi_saldo) - TIDAK update ms_customer.customer_saldo dan TIDAK ada history_saldo lokal.
    // Saldo & histori penuh jadi tanggung jawab gameon (lihat Master::add_customer_saldo() controller,
    // yang push hasil fungsi ini ke gameon lewat Gameon::update_online()).
    // return array('transaksi_saldo_id' => ..., ...) kalau berhasil, 'SALDO_OPTION_NOT_FOUND' kalau
    // ms_saldo_id tidak ditemukan/tidak aktif, false kalau customer tidak ditemukan
    public function add_customer_saldo($customer_id, $ms_saldo_id, $payment_id, $created_by, $paid_by, $branch = 1) {
        $this->db->where('ms_saldo_id', $ms_saldo_id);
        $this->db->where('ms_saldo_active', 'Y');
        $saldo_option = $this->db->get('ms_saldo')->row();
        if (!$saldo_option) return 'SALDO_OPTION_NOT_FOUND';

        $customer = $this->db->where('customer_id', $customer_id)->get('ms_customer')->row();
        if (!$customer) return false;

        $inv = $this->generate_transaksi_saldo_inv();
        $nominal = (int) $saldo_option->ms_saldo_nominal;
        $pay = (int) $saldo_option->ms_saldo_price - (int) $saldo_option->ms_saldo_discount;
        $discount_pay = (int) $saldo_option->ms_saldo_discount;

        $this->db->insert('transaksi_saldo', array(
            'transaksi_saldo_inv' => $inv,
            'customer_id' => $customer_id,
            'transaksi_saldo_amount' => $ms_saldo_id,
            'transaksi_saldo_nominal' => $nominal,
            'transaction_saldo_pay' => $pay,
            'transaction_discount_pay' => $discount_pay,
            'transaksi_saldo_payment_id' => $payment_id,
            'transaksi_saldo_status' => 'Done',
            'created_by' => $created_by,
            'paid_by' => $paid_by,
            'transaksi_saldo_upload_status' => 'N',
            'branch' => $branch,
        ));
        $transaksi_saldo_id = $this->db->insert_id();
        if (!$transaksi_saldo_id) return false;

        return array(
            'transaksi_saldo_id' => (int) $transaksi_saldo_id,
            'transaksi_saldo_inv' => $inv,
            'nominal' => $nominal,
            'pay' => $pay,
            'discount_pay' => $discount_pay,
        );
    }

    // NOTE (rekonstruksi): ditulis ulang secara fungsional, bukan hasil revert persis. dipanggil dari
    // Billing::payment() saat use_saldo = Y, saldo sudah dipastikan cukup oleh caller sebelum ini dipanggil.
    // potong saldo customer secara lokal (billing_api tidak punya history_saldo lagi - histori penuh ada
    // di gameon). return true kalau berhasil, 'INSUFFICIENT' kalau saldo kurang
    public function deduct_customer_saldo($customer_id, $amount, $ref_type, $ref_id, $created_by, $branch = 1) {
        $amount = (int) $amount;

        // UPDATE bersyarat (customer_saldo >= amount) dalam satu query atomik - saldo dicek DAN dipotong
        // sekaligus, supaya dua transaksi Potong Saldo yang datang nyaris bersamaan untuk customer yang
        // sama tidak bisa berdua-duanya lolos memotong saldo yang sama (race condition)
        $this->db->where('customer_id', $customer_id);
        $this->db->where('customer_saldo >=', $amount);
        $this->db->set('customer_saldo', 'customer_saldo - ' . $amount, false);
        $this->db->update('ms_customer');

        if ($this->db->affected_rows() <= 0) {
            return 'INSUFFICIENT';
        }

        return true;
    }

    // membatalkan potongan saldo yang sudah terlanjur jalan kalau transaksi yang menyertainya gagal
    // dibuat (mis. add_transaction() gagal setelah deduct_customer_saldo() sudah berhasil memotong)
    public function refund_customer_saldo($customer_id, $amount) {
        $this->db->where('customer_id', $customer_id);
        $this->db->set('customer_saldo', 'customer_saldo + ' . (int) $amount, false);
        return $this->db->update('ms_customer');
    }

    public function get_price_list() {
        $this->db->order_by('master_price_id', 'ASC');
        $query = $this->db->get('ms_master_price');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->master_price_id,
                'days' => $row->master_price_days,
                'time' => (int) $row->master_price_time,
                'price' => (int) $row->master_price_price,
                'price_2' => (int) $row->master_price_price_2,
                'price_3' => (int) $row->master_price_price_3,
                'price_4' => (int) $row->master_price_price_4,
                'price_5' => (int) $row->master_price_price_5,
            );
        }

        return $data;
    }

    public function get_price_by_id($master_price_id) {
        $this->db->where('master_price_id', $master_price_id);
        return $this->db->get('ms_master_price')->row();
    }

    public function edit_price($master_price_id, $data) {
        if (!$this->get_price_by_id($master_price_id)) return false;
        $this->db->where('master_price_id', $master_price_id);
        return $this->db->update('ms_master_price', $data);
    }

    public function get_payment_list() {
        $this->db->where('payment_active', 'Y');
        $this->db->order_by('payment_id', 'ASC');
        $query = $this->db->get('ms_payment');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->payment_id,
                'name' => $row->payment_name,
            );
        }

        return $data;
    }

    // ---------------------------------------------------------------- master payment
    // Daftar untuk halaman Master Payment: SEMUA metode (aktif & nonaktif). Dropdown pembayaran di
    // kasir tetap memakai get_payment_list() yang hanya aktif. Tidak ada hapus permanen karena
    // transaksi lama merujuk payment_id - cukup dinonaktifkan.
    public function get_payment_master_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $total_items = (int) $this->db->count_all_results('ms_payment');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->order_by('payment_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('ms_payment');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->payment_id,
                'name' => $row->payment_name,
                'active' => $row->payment_active === 'Y',
            );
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

    public function get_payment_by_id($payment_id) {
        $this->db->where('payment_id', $payment_id);
        return $this->db->get('ms_payment')->row();
    }

    public function is_payment_name_exists($name, $exclude_id = null) {
        $this->db->where('payment_name', $name);
        if ($exclude_id) $this->db->where('payment_id !=', $exclude_id);
        return $this->db->count_all_results('ms_payment') > 0;
    }

    public function count_active_payments($exclude_id = null) {
        $this->db->where('payment_active', 'Y');
        if ($exclude_id) $this->db->where('payment_id !=', $exclude_id);
        return (int) $this->db->count_all_results('ms_payment');
    }

    public function add_payment($name) {
        $this->db->insert('ms_payment', array('payment_name' => $name, 'payment_active' => 'Y'));
        return $this->db->insert_id();
    }

    public function edit_payment($payment_id, $data) {
        if (!$this->get_payment_by_id($payment_id)) return false;
        $this->db->where('payment_id', $payment_id);
        return $this->db->update('ms_payment', $data);
    }

    public function get_promo_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->db->where('ms_promo_active', 'Y');
        $total_items = (int) $this->db->count_all_results('ms_promo');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->where('ms_promo_active', 'Y');
        $this->db->order_by('ms_promo_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('ms_promo');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_promo($row);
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

    public function get_promo_list_no_pagging() {
        $this->db->where('ms_promo_active', 'Y');
        $this->db->order_by('ms_promo_id', 'ASC');
        $query = $this->db->get('ms_promo');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_promo($row);
        }

        return $data;
    }

    // valid_days: string "1,3" (1=Senin..7=Minggu, lihat date('N')) atau null = berlaku semua hari.
    // valid_time_start/valid_time_end: jam 0-24 (dua-duanya wajib diisi bersamaan atau dikosongkan
    // bersamaan) = jendela jam berlaku promo, dicek di Billing_model::validate_promo_schedule().
    private function map_promo($row) {
        return array(
            'id' => (int) $row->ms_promo_id,
            'name' => $row->ms_promo_name,
            'tipe' => $row->ms_promo_tipe,
            'value' => (int) $row->ms_promo_value,
            'hour' => $row->hour !== null ? (int) $row->hour : null,
            'valid_days' => $row->valid_days,
            'valid_time_start' => $row->valid_time_start !== null ? (int) $row->valid_time_start : null,
            'valid_time_end' => $row->valid_time_end !== null ? (int) $row->valid_time_end : null,
        );
    }

    public function add_promo($name, $tipe, $value, $hour = null, $valid_days = null, $valid_time_start = null, $valid_time_end = null) {
        $data = array(
            'ms_promo_name' => $name,
            'ms_promo_tipe' => $tipe,
            'ms_promo_value' => $value,
            'hour' => $hour,
            'valid_days' => $valid_days,
            'valid_time_start' => $valid_time_start,
            'valid_time_end' => $valid_time_end,
            'ms_promo_active' => 'Y',
        );
        $this->db->insert('ms_promo', $data);
        return $this->db->insert_id();
    }

    public function get_promo_by_id($promo_id) {
        $this->db->where('ms_promo_id', $promo_id);
        return $this->db->get('ms_promo')->row();
    }

    public function edit_promo($promo_id, $data) {
        if (!$this->get_promo_by_id($promo_id)) return false;
        $this->db->where('ms_promo_id', $promo_id);
        return $this->db->update('ms_promo', $data);
    }

    public function delete_promo($promo_id) {
        if (!$this->get_promo_by_id($promo_id)) return false;
        $this->db->where('ms_promo_id', $promo_id);
        return $this->db->update('ms_promo', array('ms_promo_active' => 'N'));
    }

    public function is_promo_name_exists($name, $exclude_id = null) {
        $this->db->where('ms_promo_name', $name);
        $this->db->where('ms_promo_active', 'Y');
        if ($exclude_id) $this->db->where('ms_promo_id !=', $exclude_id);
        return $this->db->count_all_results('ms_promo') > 0;
    }

    public function is_promo_in_use($promo_id) {
        $this->db->where('table_promo_id', $promo_id);
        $this->db->where('table_active', 1);
        return $this->db->count_all_results('table_active') > 0;
    }

    /**
     * Member - pelanggan tetap dengan potongan tetap, Persen (0-100) atau Rupiah (nominal).
     * Terpisah dari ms_customer (customer GameOn yang disinkron dari luar, punya saldo/poin/PIN).
     * Dihapus = soft delete (member_active 'N'), sama seperti promo.
     */
    private function map_member($row) {
        return array(
            'id' => (int) $row->member_id,
            'name' => $row->member_name,
            'phone' => $row->member_phone,
            'discount_type' => $row->member_discount_type,
            'discount_value' => (int) $row->member_discount_value,
        );
    }

    public function get_member_list($page = 1, $per_page = 20, $search = '') {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $apply_filter = function () use ($search) {
            $this->db->where('member_active', 'Y');
            if ($search !== '') {
                $this->db->group_start();
                $this->db->like('member_name', $search);
                $this->db->or_like('member_phone', $search);
                $this->db->group_end();
            }
        };

        $apply_filter();
        $total_items = (int) $this->db->count_all_results('ms_member');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $apply_filter();
        $this->db->order_by('member_name', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('ms_member');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_member($row);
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

    public function get_member_list_no_pagging() {
        $this->db->where('member_active', 'Y');
        $this->db->order_by('member_name', 'ASC');
        $query = $this->db->get('ms_member');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_member($row);
        }
        return $data;
    }

    public function add_member($name, $phone, $discount_type, $discount_value) {
        $this->db->insert('ms_member', array(
            'member_name' => $name,
            'member_phone' => $phone !== '' ? $phone : null,
            'member_discount_type' => $discount_type,
            'member_discount_value' => $discount_value,
            'member_active' => 'Y',
        ));
        return $this->db->insert_id();
    }

    public function get_member_by_id($member_id) {
        $this->db->where('member_id', $member_id);
        return $this->db->get('ms_member')->row();
    }

    // dipakai saat pembayaran - member yang sudah dihapus (nonaktif) tidak boleh dapat potongan lagi
    public function get_active_member($member_id) {
        if (empty($member_id)) return null;
        $this->db->where('member_id', (int) $member_id);
        $this->db->where('member_active', 'Y');
        return $this->db->get('ms_member')->row();
    }

    public function edit_member($member_id, $data) {
        if (!$this->get_member_by_id($member_id)) return false;
        $this->db->where('member_id', $member_id);
        return $this->db->update('ms_member', $data);
    }

    public function delete_member($member_id) {
        if (!$this->get_member_by_id($member_id)) return false;
        $this->db->where('member_id', $member_id);
        return $this->db->update('ms_member', array('member_active' => 'N'));
    }

    public function is_member_phone_exists($phone, $exclude_id = null) {
        if ($phone === '' || $phone === null) return false;
        $this->db->where('member_phone', $phone);
        $this->db->where('member_active', 'Y');
        if ($exclude_id) $this->db->where('member_id !=', $exclude_id);
        return $this->db->count_all_results('ms_member') > 0;
    }

    // Nominal potongan member dari $amount (tagihan SETELAH promo/diskon, sebelum pajak). Dibatasi
    // 0..$amount supaya potongan tidak pernah membuat tagihan minus. Rumus yang sama dipakai FE
    // untuk pratinjau (Member.discountFor) - server tetap yang menentukan nominal yang tersimpan.
    public function member_discount_amount($member, $amount) {
        $amount = max(0, (int) $amount);
        if (!$member || $amount === 0) return 0;

        $value = max(0, (int) $member->member_discount_value);
        $discount = $member->member_discount_type === 'Persen'
            ? (int) round($amount * min($value, 100) / 100)
            : $value;

        return min($discount, $amount);
    }

    /**
     * Cafe Promo - beda dari ms_promo (billing): satu promo cafe menempel ke satu/lebih
     * produk (ms_promo_cafe_product) sekaligus, dan tipe/value-nya langsung menentukan
     * HARGA JUAL produk itu (bukan diskon dari total transaksi). Dipakai Master_model::
     * get_product_list() (harga tampil) dan Cafe_model::save_transaction_cafe() (harga
     * dipakai saat checkout, dihitung ulang di server - lihat get_cafe_promo_price_map()).
     */
    private function map_promo_cafe($row, $product_ids) {
        return array(
            'id' => (int) $row->ms_promo_cafe_id,
            'name' => $row->ms_promo_cafe_name,
            'tipe' => $row->ms_promo_cafe_tipe,
            'value' => (int) $row->ms_promo_cafe_value,
            'product_ids' => $product_ids,
            // jumlah tiap produk (dipakai tipe Paket; tipe lain selalu 1)
            'product_qty' => $this->get_promo_cafe_product_qty($row->ms_promo_cafe_id),
        );
    }

    public function get_promo_cafe_product_qty($promo_cafe_id) {
        $this->db->select('product_id, qty');
        $this->db->where('ms_promo_cafe_id', $promo_cafe_id);
        $this->db->order_by('ms_promo_cafe_product_id', 'ASC');
        $map = array();
        foreach ($this->db->get('ms_promo_cafe_product')->result() as $r) {
            $map[(int) $r->product_id] = max(1, (int) $r->qty);
        }
        return $map;
    }

    private function get_promo_cafe_product_ids($promo_cafe_id) {
        $this->db->select('product_id');
        $this->db->where('ms_promo_cafe_id', $promo_cafe_id);
        $this->db->order_by('ms_promo_cafe_product_id', 'ASC');
        $rows = $this->db->get('ms_promo_cafe_product')->result();
        return array_map(function ($r) { return (int) $r->product_id; }, $rows);
    }

    public function get_promo_cafe_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->db->where('ms_promo_cafe_active', 'Y');
        $total_items = (int) $this->db->count_all_results('ms_promo_cafe');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->where('ms_promo_cafe_active', 'Y');
        $this->db->order_by('ms_promo_cafe_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('ms_promo_cafe');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_promo_cafe($row, $this->get_promo_cafe_product_ids($row->ms_promo_cafe_id));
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

    // daftar promo cafe TANPA paginasi - dipakai dropdown "Pilih Promo" di CafePaymentDialog (Flutter)
    // supaya kasir bisa memilih dari semua promo cafe aktif sekaligus, sama pola dengan
    // get_promo_list_no_pagging() untuk promo billing.
    public function get_promo_cafe_list_no_pagging() {
        $this->db->where('ms_promo_cafe_active', 'Y');
        $this->db->order_by('ms_promo_cafe_id', 'ASC');
        $query = $this->db->get('ms_promo_cafe');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_promo_cafe($row, $this->get_promo_cafe_product_ids($row->ms_promo_cafe_id));
        }
        return $data;
    }

    public function get_promo_cafe_by_id($promo_cafe_id) {
        $this->db->where('ms_promo_cafe_id', $promo_cafe_id);
        return $this->db->get('ms_promo_cafe')->row();
    }

    // product_id yang sudah dipakai promo cafe AKTIF lain (dikecualikan promo_cafe_id ini sendiri
    // kalau sedang edit) - satu produk cuma boleh ada di satu promo cafe aktif supaya harga efektifnya
    // tidak ambigu. Return array product_id yang bentrok (kosong = aman).
    // Satu produk hanya boleh di satu promo cafe aktif, KECUALI tipe Paket: paket tidak mengubah harga per
    // produk (diskonnya per set), jadi produk yang sama boleh ada di banyak paket dan di promo lain.
    // $tipe = tipe promo yang sedang disimpan; Paket tidak dicek, dan promo Paket aktif tidak dianggap bentrok.
    public function get_products_already_in_other_promo_cafe($product_ids, $exclude_promo_cafe_id = null, $tipe = null) {
        if (empty($product_ids)) return array();
        if ($tipe === 'Paket') return array();
        $this->db->select('pcp.product_id', false);
        $this->db->from('ms_promo_cafe_product pcp');
        $this->db->join('ms_promo_cafe pc', 'pc.ms_promo_cafe_id = pcp.ms_promo_cafe_id');
        $this->db->where('pc.ms_promo_cafe_active', 'Y');
        $this->db->where('pc.ms_promo_cafe_tipe !=', 'Paket');
        $this->db->where_in('pcp.product_id', $product_ids);
        if ($exclude_promo_cafe_id) $this->db->where('pcp.ms_promo_cafe_id !=', $exclude_promo_cafe_id);
        $rows = $this->db->get()->result();
        return array_map(function ($r) { return (int) $r->product_id; }, $rows);
    }

    // Promo tipe Paket: harga paket tidak boleh melebihi total harga normal isinya (qty x harga produk),
    // kalau tidak paket justru lebih mahal dari beli satuan dan potongannya selalu 0.
    // $product_ids null = pakai isi paket yang sudah tersimpan ($promo_cafe_id, untuk edit tanpa ganti produk).
    // return: pesan error, atau null kalau valid / bukan tipe Paket.
    public function get_paket_price_error($tipe, $value, $product_ids, $qty_map = array(), $promo_cafe_id = null) {
        if ($tipe !== 'Paket') return null;

        if ($product_ids === null) {
            if (!$promo_cafe_id) return null;
            $rows = $this->db->where('ms_promo_cafe_id', $promo_cafe_id)->get('ms_promo_cafe_product')->result();
            $product_ids = array();
            foreach ($rows as $r) {
                $product_ids[] = (int) $r->product_id;
                if (empty($qty_map[(int) $r->product_id])) $qty_map[(int) $r->product_id] = max(1, (int) $r->qty);
            }
        }
        if (empty($product_ids)) return null;

        $products = $this->db->select('product_id, product_price')->where_in('product_id', $product_ids)->get('ms_product')->result();
        $total = 0;
        foreach ($products as $p) {
            $qty = isset($qty_map[(int) $p->product_id]) ? max(1, (int) $qty_map[(int) $p->product_id]) : 1;
            $total += (int) $p->product_price * $qty;
        }
        if ((int) $value > $total) {
            return 'Harga paket (Rp ' . number_format((int) $value, 0, ',', '.') . ') tidak boleh melebihi total harga item (Rp ' . number_format($total, 0, ',', '.') . ')';
        }
        return null;
    }

    public function add_promo_cafe($name, $tipe, $value, $product_ids, $qty_map = array()) {
        $this->db->trans_start();
        $this->db->insert('ms_promo_cafe', array(
            'ms_promo_cafe_name' => $name,
            'ms_promo_cafe_tipe' => $tipe,
            'ms_promo_cafe_value' => $value,
            'ms_promo_cafe_active' => 'Y',
        ));
        $promo_cafe_id = $this->db->insert_id();
        foreach ($product_ids as $pid) {
            $this->db->insert('ms_promo_cafe_product', array(
                'ms_promo_cafe_id' => $promo_cafe_id,
                'product_id' => (int) $pid,
                'qty' => isset($qty_map[(int) $pid]) ? max(1, (int) $qty_map[(int) $pid]) : 1,
            ));
        }
        $this->db->trans_complete();
        return $this->db->trans_status() ? $promo_cafe_id : false;
    }

    public function edit_promo_cafe($promo_cafe_id, $data, $product_ids = null, $qty_map = array()) {
        if (!$this->get_promo_cafe_by_id($promo_cafe_id)) return false;

        $this->db->trans_start();
        if (!empty($data)) {
            $this->db->where('ms_promo_cafe_id', $promo_cafe_id);
            $this->db->update('ms_promo_cafe', $data);
        }
        // product_ids dikirim = full replace daftar produk promo ini (bukan tambah/kurang parsial)
        if ($product_ids !== null) {
            $this->db->where('ms_promo_cafe_id', $promo_cafe_id);
            $this->db->delete('ms_promo_cafe_product');
            foreach ($product_ids as $pid) {
                $this->db->insert('ms_promo_cafe_product', array(
                    'ms_promo_cafe_id' => $promo_cafe_id,
                    'product_id' => (int) $pid,
                    'qty' => isset($qty_map[(int) $pid]) ? max(1, (int) $qty_map[(int) $pid]) : 1,
                ));
            }
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function delete_promo_cafe($promo_cafe_id) {
        if (!$this->get_promo_cafe_by_id($promo_cafe_id)) return false;
        $this->db->where('ms_promo_cafe_id', $promo_cafe_id);
        return $this->db->update('ms_promo_cafe', array('ms_promo_cafe_active' => 'N'));
    }

    public function is_promo_cafe_name_exists($name, $exclude_id = null) {
        $this->db->where('ms_promo_cafe_name', $name);
        $this->db->where('ms_promo_cafe_active', 'Y');
        if ($exclude_id) $this->db->where('ms_promo_cafe_id !=', $exclude_id);
        return $this->db->count_all_results('ms_promo_cafe') > 0;
    }

    public function get_category_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->db->where('is_active', 'Y');
        $total_items = (int) $this->db->count_all_results('category');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->where('is_active', 'Y');
        $this->db->order_by('category_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('category');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->category_id,
                'name' => $row->category_name,
            );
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

    public function get_category_list_no_pagging() {
        $this->db->where('is_active', 'Y');
        $this->db->order_by('category_id', 'ASC');
        $query = $this->db->get('category');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->category_id,
                'name' => $row->category_name,
            );
        }

        return $data;
    }

    public function add_category($name) {
        $data = array(
            'category_name' => $name,
            'is_active' => 'Y',
        );
        $this->db->insert('category', $data);
        return $this->db->insert_id();
    }

    public function get_category_by_id($category_id) {
        $this->db->where('category_id', $category_id);
        return $this->db->get('category')->row();
    }

    public function is_category_name_exists($name, $exclude_id = null) {
        $this->db->where('category_name', $name);
        $this->db->where('is_active', 'Y');
        if ($exclude_id) $this->db->where('category_id !=', $exclude_id);
        return $this->db->count_all_results('category') > 0;
    }

    public function edit_category($category_id, $data) {
        if (!$this->get_category_by_id($category_id)) return false;
        $this->db->where('category_id', $category_id);
        return $this->db->update('category', $data);
    }

    public function delete_category($category_id) {
        if (!$this->get_category_by_id($category_id)) return false;
        $this->db->where('category_id', $category_id);
        return $this->db->update('category', array('is_active' => 'N'));
    }

    public function is_category_in_use($category_id) {
        $this->db->where('category_id', $category_id);
        $this->db->where('is_active', 'Y');
        return $this->db->count_all_results('ms_product') > 0;
    }

    public function get_unit_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->db->where('is_active', 'Y');
        $total_items = (int) $this->db->count_all_results('unit');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->where('is_active', 'Y');
        $this->db->order_by('unit_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get('unit');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->unit_id,
                'name' => $row->unit_name,
            );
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

    public function get_unit_list_no_pagging() {
        $this->db->where('is_active', 'Y');
        $this->db->order_by('unit_id', 'ASC');
        $query = $this->db->get('unit');

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = array(
                'id' => (int) $row->unit_id,
                'name' => $row->unit_name,
            );
        }

        return $data;
    }

    public function add_unit($name) {
        $data = array(
            'unit_name' => $name,
            'is_active' => 'Y',
        );
        $this->db->insert('unit', $data);
        return $this->db->insert_id();
    }

    public function get_unit_by_id($unit_id) {
        $this->db->where('unit_id', $unit_id);
        return $this->db->get('unit')->row();
    }

    public function is_unit_name_exists($name, $exclude_id = null) {
        $this->db->where('unit_name', $name);
        $this->db->where('is_active', 'Y');
        if ($exclude_id) $this->db->where('unit_id !=', $exclude_id);
        return $this->db->count_all_results('unit') > 0;
    }

    public function edit_unit($unit_id, $data) {
        if (!$this->get_unit_by_id($unit_id)) return false;
        $this->db->where('unit_id', $unit_id);
        return $this->db->update('unit', $data);
    }

    public function delete_unit($unit_id) {
        if (!$this->get_unit_by_id($unit_id)) return false;
        $this->db->where('unit_id', $unit_id);
        return $this->db->update('unit', array('is_active' => 'N'));
    }

    public function is_unit_in_use($unit_id) {
        $this->db->where('unit_id', $unit_id);
        $this->db->where('is_active', 'Y');
        return $this->db->count_all_results('ms_product') > 0;
    }

    private function map_product($row) {
        return array(
            'id' => (int) $row->product_id,
            'category_id' => (int) $row->category_id,
            'category_name' => isset($row->category_name) ? $row->category_name : null,
            'unit_id' => (int) $row->unit_id,
            'unit_name' => isset($row->unit_name) ? $row->unit_name : null,
            'code' => $row->product_code,
            'name' => $row->product_name,
            'cogs' => (int) $row->product_cogs,
            'price' => (int) $row->product_price,
            'image' => $row->product_image,
            'image_url' => base_url('uploads/products/' . $row->product_image),
            'stock' => (int) $row->product_stock,
            'reduce_stock' => $row->reduce_stock,
        );
    }

    public function get_product_by_id($product_id) {
        $this->db->where('product_id', $product_id);
        return $this->db->get('ms_product')->row();
    }

    private function generate_product_code() {
        $this->db->select_max('product_id');
        $row = $this->db->get('ms_product')->row();
        $next_id = ($row && $row->product_id) ? ((int) $row->product_id + 1) : 1;
        return 'P-' . str_pad($next_id, 4, '0', STR_PAD_LEFT);
    }

    public function get_product_list($page = 1, $per_page = 20) {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->db->where('is_active', 'Y');
        $total_items = (int) $this->db->count_all_results('ms_product');
        $total_pages = $total_items > 0 ? (int) ceil($total_items / $per_page) : 0;

        $this->db->select('p.*, c.category_name, u.unit_name');
        $this->db->from('ms_product p');
        $this->db->join('category c', 'c.category_id = p.category_id', 'left');
        $this->db->join('unit u', 'u.unit_id = p.unit_id', 'left');
        $this->db->where('p.is_active', 'Y');
        $this->db->order_by('p.product_id', 'ASC');
        $this->db->limit($per_page, $offset);
        $query = $this->db->get();

        $data = array();
        foreach ($query->result() as $row) {
            $data[] = $this->map_product($row);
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


    public function add_product($category_id, $unit_id, $name, $price, $cogs = 0, $image = 'default.jpg', $stock = 0, $reduce_stock = 'Y') {
        $data = array(
            'category_id' => $category_id,
            'unit_id' => $unit_id,
            'product_code' => $this->generate_product_code(),
            'product_name' => $name,
            'product_cogs' => $cogs,
            'product_price' => $price,
            'product_image' => $image,
            'product_stock' => $stock,
            'reduce_stock' => $reduce_stock,
            'is_active' => 'Y',
        );
        $this->db->insert('ms_product', $data);
        return $this->db->insert_id();
    }

    public function edit_product($product_id, $data) {
        if (!$this->get_product_by_id($product_id)) return false;
        $this->db->where('product_id', $product_id);
        return $this->db->update('ms_product', $data);
    }

    public function delete_product($product_id) {
        if (!$this->get_product_by_id($product_id)) return false;
        $this->db->where('product_id', $product_id);
        return $this->db->update('ms_product', array('is_active' => 'N'));
    }

}

?>