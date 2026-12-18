<?php
defined('BASEPATH') OR exit('No direct script access allowed');
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Content-Type, Content-Length, Accept-Encoding");
header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method, Authorization");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");

class Master extends CI_Controller {

	public function __construct(){
		parent::__construct();
		if (strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
			http_response_code(200);
			exit();
		}
		$this->load->helper('url');
		$this->load->library('session');
		$this->load->library('gameon');
		$this->load->model('master_model');
		$this->load->helper(array('url', 'html'));
		date_default_timezone_set('Asia/Jakarta');
	}
	public function index()
	{
		echo "API 1.0 Billing";die();
	}


	/**
	 * master user
	 */
	public function user_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->master_model->get_user_list($page, $per_page);
		echo json_encode($data);
	}

	public function add_user()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$username = isset($body['username']) ? trim($body['username']) : '';
		$password = isset($body['password']) ? $body['password'] : '';
		$userrole = isset($body['role']) ? $body['role'] : '';

		if ($username === '' || $password === '' || $userrole === '') {
			echo json_encode(['code' => 0, 'result' => 'username, password, role wajib diisi']);
			return;
		}
		// dibandingkan sebagai angka (bukan string exact-match) supaya varian seperti "01", " 1",
		// "1.0", "+1" tidak lolos dari pengecekan cuma karena tidak persis sama dengan string "1" -
		// MySQL tetap akan menyimpannya sebagai integer 1 di kolom userrole yang bertipe int
		if ((int) $userrole === 1) {
			echo json_encode(['code' => 0, 'result' => 'Role superadmin tidak dapat diberikan lewat API']);
			return;
		}
		if ($this->master_model->is_username_exists($username)) {
			echo json_encode(['code' => 0, 'result' => 'Username sudah digunakan']);
			return;
		}

		$user_id = $this->master_model->add_user($username, $password, $userrole);
		if ($user_id) {
			echo json_encode(['code' => 200, 'result' => 'User berhasil ditambahkan', 'user_id' => $user_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan user']);
		}
	}

	public function edit_user()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$user_id = isset($body['user_id']) ? (int) $body['user_id'] : 0;
		if ($user_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'user_id wajib diisi']);
			return;
		}

		$target = $this->master_model->get_user_by_id($user_id);
		if ($target && (string) $target->userrole === '1') {
			echo json_encode(['code' => 0, 'result' => 'Akun superadmin tidak dapat diubah']);
			return;
		}

		// lihat catatan di add_user() - dibandingkan sebagai angka, bukan string exact-match
		if (!empty($body['role']) && (int) $body['role'] === 1) {
			echo json_encode(['code' => 0, 'result' => 'Role superadmin tidak dapat diberikan lewat API']);
			return;
		}

		$data = array();
		if (!empty($body['username'])) $data['username'] = trim($body['username']);
		if (!empty($body['password'])) $data['password'] = md5($body['password']);
		if (!empty($body['role'])) $data['userrole'] = $body['role'];

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}
		if (isset($data['username']) && $this->master_model->is_username_exists($data['username'], $user_id)) {
			echo json_encode(['code' => 0, 'result' => 'Username sudah digunakan']);
			return;
		}

		$success = $this->master_model->edit_user($user_id, $data);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'User berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah user']);
		}
	}

	public function delete_user()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$user_id = isset($body['user_id']) ? (int) $body['user_id'] : 0;
		if ($user_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'user_id wajib diisi']);
			return;
		}

		$target = $this->master_model->get_user_by_id($user_id);
		if ($target && (string) $target->userrole === '1') {
			echo json_encode(['code' => 0, 'result' => 'Akun superadmin tidak dapat dihapus']);
			return;
		}

		$success = $this->master_model->delete_user($user_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'User berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus user']);
		}
	}

	public function reset_pass_user()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$user_id = isset($body['user_id']) ? (int) $body['user_id'] : 0;
		if ($user_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'user_id wajib diisi']);
			return;
		}

		$target = $this->master_model->get_user_by_id($user_id);
		if ($target && (string) $target->userrole === '1') {
			echo json_encode(['code' => 0, 'result' => 'Password akun superadmin tidak dapat direset']);
			return;
		}

		$success = $this->master_model->reset_pass_user($user_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Password berhasil direset']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mereset password']);
		}
	}

	// QR code karyawan (user) untuk di-print. Isinya URL GET absensi (Auth::add_absensi), sekali di-scan = otomatis check-in/check-out.
	// GET /master/user_qrcode/{user_id} -> langsung menampilkan gambar QR code (image/png), tinggal dibuka di browser lalu di-print
	public function user_qrcode($user_id = null)
	{
		$user_id = (int) $user_id;
		if ($user_id <= 0) {
			http_response_code(400);
			echo json_encode(['code' => 0, 'result' => 'user_id wajib diisi']);
			return;
		}

		$user = $this->master_model->get_user_by_id($user_id);
		if (!$user) {
			http_response_code(404);
			echo json_encode(['code' => 0, 'result' => 'User tidak ditemukan']);
			return;
		}

		$absen_url = base_url('index.php/auth/add_absensi/' . $user_id);

		$options = new \chillerlan\QRCode\QROptions([
			'outputType' => \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG,
			'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
			'scale' => 8,
			'imageBase64' => false,
		]);

		$qrcode = new \chillerlan\QRCode\QRCode($options);
		$png = $qrcode->render($absen_url);

		while (ob_get_level() > 0) ob_end_clean();
		header('Content-Type: image/png');
		header('Content-Disposition: inline; filename="qrcode_' . $user->username . '.png"');
		echo $png;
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

	// trim + gabungkan spasi ganda di tengah nama jadi satu spasi, supaya pengecekan nama
	// duplikat (is_*_name_exists) tidak bisa dilewati cuma dengan menyisipkan spasi ekstra
	private function _normalize_name($name)
	{
		return trim(preg_replace('/\s+/', ' ', (string) $name));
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

	/**
	 * End master user
	 */

	/**
	 * master customer
	 */

	public function customer_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->master_model->get_customer_list($page, $per_page);
		echo json_encode($data);
	}

	public function customer_list_no_pagging()
	{
		$data = $this->master_model->get_customer_list_no_pagging();
		echo json_encode($data);
	}

	// tarik customer baru dari gameon (server pusat) yang belum ada di DB lokal, lalu insert. Dipanggil
	// manual dari tombol "Sync Customer" di aplikasi. Pakai HTTP API (bukan akses DB langsung) karena
	// gameon akan dipindah ke hosting - alamatnya cukup diganti lewat config/gameon.php
	public function sync_customer()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$gameon_result = $this->gameon->latest_customer(100000);
		if (!$gameon_result['success']) {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengambil data dari gameon: ' . $gameon_result['error']]);
			return;
		}

		$rows = is_array($gameon_result['result']) ? $gameon_result['result'] : array();
		if (empty($rows)) {
			echo json_encode(['code' => 200, 'result' => 'Tidak ada customer baru untuk disinkronkan', 'synced_count' => 0]);
			return;
		}

		$ids = array_map(function ($row) { return (int) $row['id']; }, $rows);
		$existing_ids = $this->master_model->get_existing_customer_ids($ids);

		$synced_count = 0;
		foreach ($rows as $row) {
			if (in_array((int) $row['id'], $existing_ids, true)) continue;
			if ($this->master_model->insert_customer_from_gameon($row)) {
				$synced_count++;
			}
		}

		echo json_encode([
			'code' => 200,
			'result' => $synced_count > 0
				? "$synced_count customer baru berhasil disinkronkan"
				: 'Tidak ada customer baru untuk disinkronkan',
			'synced_count' => $synced_count,
		]);
	}

	public function delete_customer()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$customer_id = isset($body['customer_id']) ? (int) $body['customer_id'] : 0;
		if ($customer_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'customer_id wajib diisi']);
			return;
		}

		$success = $this->master_model->delete_customer($customer_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Customer berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus customer']);
		}
	}

	public function reset_pass_customer()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$customer_id = isset($body['customer_id']) ? (int) $body['customer_id'] : 0;
		if ($customer_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'customer_id wajib diisi']);
			return;
		}

		$success = $this->master_model->reset_pass_customer($customer_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Password berhasil direset']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mereset password']);
		}
	}

	// tambah saldo customer (top up) dari pilihan ms_saldo. billing_api hanya mencatat transaksi_saldo -
	// saldo & histori penuh (update ms_customer.customer_saldo + history_saldo) jadi tanggung jawab
	// gameon, di-push lewat gameon->update_online() di bawah
	public function add_customer_saldo()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$customer_id = isset($body['customer_id']) ? (int) $body['customer_id'] : 0;
		$ms_saldo_id = isset($body['ms_saldo_id']) ? (int) $body['ms_saldo_id'] : 0;
		$payment_id = isset($body['payment_id']) ? (int) $body['payment_id'] : 0;
		$created_by = isset($body['created_by']) ? trim($body['created_by']) : '';
		$paid_by = isset($body['paid_by']) ? (int) $body['paid_by'] : 0;

		if ($customer_id <= 0 || $ms_saldo_id <= 0 || $payment_id <= 0 || $created_by === '' || $paid_by <= 0) {
			echo json_encode(['code' => 0, 'result' => 'customer_id, ms_saldo_id, payment_id, created_by, paid_by wajib diisi']);
			return;
		}

		if (!$this->master_model->get_customer_by_id($customer_id)) {
			echo json_encode(['code' => 0, 'result' => 'Customer tidak ditemukan']);
			return;
		}

		$branch = $this->_resolve_branch($paid_by, $created_by);
		$result = $this->master_model->add_customer_saldo($customer_id, $ms_saldo_id, $payment_id, $created_by, $paid_by, $branch);
		if ($result === 'SALDO_OPTION_NOT_FOUND') {
			echo json_encode(['code' => 0, 'result' => 'Pilihan saldo tidak ditemukan']);
		} else if ($result) {
			// push ke gameon selagi cabang online, supaya saldo di gameon ikut ter-update. fire-and-forget -
			// kalau gameon gagal/tidak bisa dihubungi, transaksi lokal TETAP dianggap berhasil (tidak di-rollback)
			$push = $this->gameon->update_online(array(
				'type' => 'saldo',
				'transaksi_saldo_id' => $result['transaksi_saldo_id'],
				'transaksi_saldo_inv' => $result['transaksi_saldo_inv'],
				'customer_id' => $customer_id,
				'ms_saldo_id' => $ms_saldo_id,
				'nominal' => $result['nominal'],
				'pay' => $result['pay'],
				'discount_pay' => $result['discount_pay'],
				'payment_id' => $payment_id,
				'created_by' => $created_by,
				'paid_by' => $paid_by,
				'branch' => $branch,
			));
			if (!$push['success']) {
				log_message('error', 'Gagal push saldo ke gameon (transaksi_saldo_id=' . $result['transaksi_saldo_id'] . '): ' . $push['error']);
			}

			echo json_encode(['code' => 200, 'result' => 'Saldo customer berhasil ditambahkan', 'transaksi_saldo_id' => $result['transaksi_saldo_id']]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan saldo customer']);
		}
	}

	/**
	 * End master customer
	 */

	/**
	 * master price
	 */

	public function price_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$data = $this->master_model->get_price_list();
		echo json_encode(['data' => $data]);
	}

	public function edit_price()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$master_price_id = isset($body['master_price_id']) ? (int) $body['master_price_id'] : 0;
		if ($master_price_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'master_price_id wajib diisi']);
			return;
		}

		$editable_fields = array(
			'price' => 'master_price_price',
			'price_2' => 'master_price_price_2',
			'price_3' => 'master_price_price_3',
			'price_4' => 'master_price_price_4',
			'price_5' => 'master_price_price_5',
		);

		$data = array();
		foreach ($editable_fields as $field => $column) {
			if (isset($body[$field])) $data[$column] = (int) $body[$field];
		}

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}

		$success = $this->master_model->edit_price($master_price_id, $data);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Harga berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah harga']);
		}
	}

	/**
	 * End master price
	 */

	/**
	 * Master Payment
	 */

	public function get_payment_list()
	{
		$data = $this->master_model->get_payment_list();
		echo json_encode(['code' => 200, 'result' => $data]);
	}

	// ---- kelola metode pembayaran (halaman Master Payment) ----

	public function payment_master_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		echo json_encode($this->master_model->get_payment_master_list($page, $per_page));
	}

	// "Potong Saldo" memicu pemotongan saldo customer di Billing/Cafe (dikenali dari namanya), jadi nama
	// itu tidak boleh dipakai/ditinggalkan lewat halaman ini
	private function _is_saldo_payment_name($name)
	{
		return strtolower(trim($name)) === 'potong saldo';
	}

	public function add_payment()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$name = isset($body['payment_name']) ? $this->_normalize_name($body['payment_name']) : '';
		if ($name === '') {
			echo json_encode(['code' => 0, 'result' => 'payment_name wajib diisi']);
			return;
		}
		if ($this->_is_saldo_payment_name($name)) {
			echo json_encode(['code' => 0, 'result' => 'Nama "Potong Saldo" khusus untuk pemotongan saldo customer dan tidak bisa dibuat dari sini']);
			return;
		}
		if ($this->master_model->is_payment_name_exists($name)) {
			echo json_encode(['code' => 0, 'result' => 'Nama metode pembayaran sudah digunakan']);
			return;
		}

		$payment_id = $this->master_model->add_payment($name);
		if ($payment_id) {
			echo json_encode(['code' => 200, 'result' => 'Metode pembayaran berhasil ditambahkan', 'payment_id' => $payment_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan metode pembayaran']);
		}
	}

	// payment_name dan/atau payment_active (true/false) - aktif/nonaktif dipakai sebagai pengganti hapus
	public function edit_payment()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$payment_id = isset($body['payment_id']) ? (int) $body['payment_id'] : 0;
		if ($payment_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'payment_id wajib diisi']);
			return;
		}
		$payment = $this->master_model->get_payment_by_id($payment_id);
		if (!$payment) {
			echo json_encode(['code' => 0, 'result' => 'Metode pembayaran tidak ditemukan']);
			return;
		}

		$data = array();
		if (isset($body['payment_name'])) {
			$name = $this->_normalize_name($body['payment_name']);
			if ($name === '') {
				echo json_encode(['code' => 0, 'result' => 'payment_name tidak boleh kosong']);
				return;
			}
			if ($name !== $payment->payment_name) {
				if ($this->_is_saldo_payment_name($payment->payment_name) || $this->_is_saldo_payment_name($name)) {
					echo json_encode(['code' => 0, 'result' => 'Nama "Potong Saldo" khusus untuk pemotongan saldo customer dan tidak bisa diubah dari sini']);
					return;
				}
				if ($this->master_model->is_payment_name_exists($name, $payment_id)) {
					echo json_encode(['code' => 0, 'result' => 'Nama metode pembayaran sudah digunakan']);
					return;
				}
				$data['payment_name'] = $name;
			}
		}
		if (array_key_exists('payment_active', $body)) {
			$active = !empty($body['payment_active']);
			// kasir butuh minimal satu metode aktif untuk bisa membayar
			if (!$active && $this->master_model->count_active_payments($payment_id) === 0) {
				echo json_encode(['code' => 0, 'result' => 'Minimal satu metode pembayaran harus tetap aktif']);
				return;
			}
			$data['payment_active'] = $active ? 'Y' : 'N';
		}

		if (empty($data)) {
			echo json_encode(['code' => 200, 'result' => 'Tidak ada perubahan']);
			return;
		}
		if ($this->master_model->edit_payment($payment_id, $data)) {
			echo json_encode(['code' => 200, 'result' => 'Metode pembayaran berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah metode pembayaran']);
		}
	}

	/**
	 * End master Payment
	 */

	/**
	 * Master Promo
	 */

	public function promo_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->master_model->get_promo_list($page, $per_page);
		echo json_encode($data);
	}

	public function promo_list_no_pagging()
	{
		$data = $this->master_model->get_promo_list_no_pagging();
		echo json_encode($data);
	}

	// mem-parse & memvalidasi valid_days ("1,3" atau [1,3], 1=Senin..7=Minggu sesuai date('N')) dan
	// valid_time_start/valid_time_end (jam 0-24, wajib diisi berdua atau dikosongkan berdua) yang dikirim
	// body add_promo/edit_promo. Dipakai bersama supaya aturannya konsisten di kedua endpoint.
	// Return array('error' => string|null, 'valid_days' => string|null, 'valid_time_start' => int|null, 'valid_time_end' => int|null)
	private function _parse_promo_schedule($body) {
		$valid_days = null;
		if (isset($body['valid_days']) && $body['valid_days'] !== '' && $body['valid_days'] !== null) {
			$raw_days = is_array($body['valid_days']) ? $body['valid_days'] : explode(',', $body['valid_days']);
			$days = array();
			foreach ($raw_days as $d) {
				$d = (int) trim($d);
				if ($d < 1 || $d > 7) {
					return array('error' => 'valid_days harus angka 1-7 (1=Senin, 7=Minggu)');
				}
				if (!in_array($d, $days, true)) $days[] = $d;
			}
			if (!empty($days)) {
				sort($days);
				$valid_days = implode(',', $days);
			}
		}

		$has_start = isset($body['valid_time_start']) && $body['valid_time_start'] !== '';
		$has_end = isset($body['valid_time_end']) && $body['valid_time_end'] !== '';
		$valid_time_start = null;
		$valid_time_end = null;
		if ($has_start || $has_end) {
			if (!$has_start || !$has_end) {
				return array('error' => 'valid_time_start dan valid_time_end wajib diisi bersamaan');
			}
			$valid_time_start = (int) $body['valid_time_start'];
			$valid_time_end = (int) $body['valid_time_end'];
			if ($valid_time_start < 0 || $valid_time_start > 24 || $valid_time_end < 0 || $valid_time_end > 24) {
				return array('error' => 'valid_time_start dan valid_time_end harus antara 0-24');
			}
			// valid_time_start boleh LEBIH BESAR dari valid_time_end - itu artinya jendela melewati
			// tengah malam (mis. 22 s/d 4 = berlaku jam 22:00 malam sampai jam 04:00 keesokan
			// paginya). Hanya start === end (durasi nol, ambigu) yang ditolak - lihat cara jendela
			// ini dibaca di Billing_model::validate_promo_schedule().
			if ($valid_time_start === $valid_time_end) {
				return array('error' => 'valid_time_start tidak boleh sama dengan valid_time_end');
			}
		}

		return array('error' => null, 'valid_days' => $valid_days, 'valid_time_start' => $valid_time_start, 'valid_time_end' => $valid_time_end);
	}

	public function add_promo()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$name = isset($body['ms_promo_name']) ? $this->_normalize_name($body['ms_promo_name']) : '';
		$tipe = isset($body['ms_promo_tipe']) ? $body['ms_promo_tipe'] : '';
		$value = isset($body['ms_promo_value']) ? $body['ms_promo_value'] : '';
		$hour = isset($body['hour']) ? $body['hour'] : '';

		if ($name === '' || $tipe === '' || $value === '') {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_name, ms_promo_tipe, ms_promo_value wajib diisi']);
			return;
		}
		if (!in_array($tipe, array('Diskon', 'Fix', 'Nominal'))) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_tipe harus Diskon, Nominal atau Fix']);
			return;
		}
		if ($tipe === 'Diskon' && ((int) $value < 0 || (int) $value > 100)) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_value untuk tipe Diskon harus antara 0-100']);
			return;
		}
		if (in_array($tipe, array('Fix', 'Nominal')) && (int) $value < 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_value untuk tipe Fix/Nominal tidak boleh negatif']);
			return;
		}
		// promo tipe Fix: jam yang didapat wajib diisi - dipakai untuk auto-isi & mengunci durasi timer
		// saat open billing dengan promo ini dipilih (lihat Billing::book_table())
		if ($tipe === 'Fix' && ((int) $hour) <= 0) {
			echo json_encode(['code' => 0, 'result' => 'hour wajib diisi (lebih dari 0) untuk tipe Fix']);
			return;
		}
		if ($this->master_model->is_promo_name_exists($name)) {
			echo json_encode(['code' => 0, 'result' => 'Nama promo sudah digunakan']);
			return;
		}

		$schedule = $this->_parse_promo_schedule($body);
		if ($schedule['error'] !== null) {
			echo json_encode(['code' => 0, 'result' => $schedule['error']]);
			return;
		}

		$promo_id = $this->master_model->add_promo(
			$name, $tipe, (int) $value, $tipe === 'Fix' ? (int) $hour : null,
			$schedule['valid_days'], $schedule['valid_time_start'], $schedule['valid_time_end']
		);
		if ($promo_id) {
			echo json_encode(['code' => 200, 'result' => 'Promo berhasil ditambahkan', 'promo_id' => $promo_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan promo']);
		}
	}

	public function edit_promo()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$promo_id = isset($body['ms_promo_id']) ? (int) $body['ms_promo_id'] : 0;
		if ($promo_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_id wajib diisi']);
			return;
		}

		if (isset($body['ms_promo_tipe']) && !in_array($body['ms_promo_tipe'], array('Diskon', 'Fix', 'Nominal'))) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_tipe harus Diskon, Nominal atau Fix']);
			return;
		}

		$data = array();
		if (!empty($body['ms_promo_name'])) $data['ms_promo_name'] = $this->_normalize_name($body['ms_promo_name']);
		if (!empty($body['ms_promo_tipe'])) $data['ms_promo_tipe'] = $body['ms_promo_tipe'];
		if (isset($body['ms_promo_value'])) $data['ms_promo_value'] = (int) $body['ms_promo_value'];
		if (isset($body['hour'])) $data['hour'] = $body['hour'] !== '' ? (int) $body['hour'] : null;

		// valid_days/valid_time_start/valid_time_end selalu dikirim bersamaan dari form (full replace),
		// sama seperti pola 'hour' di atas - kosong berarti hapus batasan tersebut
		if (isset($body['valid_days']) || isset($body['valid_time_start']) || isset($body['valid_time_end'])) {
			$schedule = $this->_parse_promo_schedule($body);
			if ($schedule['error'] !== null) {
				echo json_encode(['code' => 0, 'result' => $schedule['error']]);
				return;
			}
			$data['valid_days'] = $schedule['valid_days'];
			$data['valid_time_start'] = $schedule['valid_time_start'];
			$data['valid_time_end'] = $schedule['valid_time_end'];
		}

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}

		$existing_promo = null;
		if (isset($data['ms_promo_value']) || array_key_exists('hour', $data) || isset($data['ms_promo_tipe'])) {
			$effective_tipe = isset($data['ms_promo_tipe']) ? $data['ms_promo_tipe'] : null;
			if ($effective_tipe === null) {
				$existing_promo = $this->master_model->get_promo_by_id($promo_id);
				$effective_tipe = $existing_promo ? $existing_promo->ms_promo_tipe : null;
			}
			if (isset($data['ms_promo_value'])) {
				if ($effective_tipe === 'Diskon' && ($data['ms_promo_value'] < 0 || $data['ms_promo_value'] > 100)) {
					echo json_encode(['code' => 0, 'result' => 'ms_promo_value untuk tipe Diskon harus antara 0-100']);
					return;
				}
				if (in_array($effective_tipe, array('Fix', 'Nominal')) && $data['ms_promo_value'] < 0) {
					echo json_encode(['code' => 0, 'result' => 'ms_promo_value untuk tipe Fix/Nominal tidak boleh negatif']);
					return;
				}
			}
			// promo tipe Fix: jam yang didapat wajib diisi (baik dari payload ini, atau yang sudah
			// tersimpan sebelumnya) - dipakai untuk auto-isi & mengunci durasi timer saat open billing
			if ($effective_tipe === 'Fix') {
				$effective_hour = array_key_exists('hour', $data) ? $data['hour'] : null;
				if ($effective_hour === null) {
					if ($existing_promo === null) $existing_promo = $this->master_model->get_promo_by_id($promo_id);
					$effective_hour = $existing_promo ? $existing_promo->hour : null;
				}
				if (empty($effective_hour) || $effective_hour <= 0) {
					echo json_encode(['code' => 0, 'result' => 'hour wajib diisi (lebih dari 0) untuk tipe Fix']);
					return;
				}
			}
		}
		if (isset($data['ms_promo_name']) && $this->master_model->is_promo_name_exists($data['ms_promo_name'], $promo_id)) {
			echo json_encode(['code' => 0, 'result' => 'Nama promo sudah digunakan']);
			return;
		}

		$success = $this->master_model->edit_promo($promo_id, $data);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Promo berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah promo']);
		}
	}

	public function delete_promo()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$promo_id = isset($body['ms_promo_id']) ? (int) $body['ms_promo_id'] : 0;
		if ($promo_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_id wajib diisi']);
			return;
		}

		if ($this->master_model->is_promo_in_use($promo_id)) {
			echo json_encode(['code' => 0, 'result' => 'Promo masih digunakan di meja aktif, tidak bisa dihapus']);
			return;
		}

		$success = $this->master_model->delete_promo($promo_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Promo berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus promo']);
		}
	}

	/**
	 * master member - lihat Master_model::member_discount_amount() untuk cara potongannya dihitung
	 */
	public function member_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$search = isset($body['search']) ? trim($body['search']) : '';
		$data = $this->master_model->get_member_list($page, $per_page, $search);
		echo json_encode($data);
	}

	public function member_list_no_pagging()
	{
		$data = $this->master_model->get_member_list_no_pagging();
		echo json_encode($data);
	}

	// Return pesan error, atau null kalau valid
	private function _validate_member_discount($type, $value) {
		if (!in_array($type, array('Persen', 'Rupiah'), true)) {
			return 'member_discount_type harus Persen atau Rupiah';
		}
		if (!is_numeric($value) || (int) $value < 0) {
			return 'member_discount_value harus angka 0 atau lebih';
		}
		if ($type === 'Persen' && (int) $value > 100) {
			return 'member_discount_value untuk tipe Persen harus antara 0-100';
		}
		return null;
	}

	public function add_member()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$name = isset($body['member_name']) ? $this->_normalize_name($body['member_name']) : '';
		$phone = isset($body['member_phone']) ? trim($body['member_phone']) : '';
		$type = isset($body['member_discount_type']) ? $body['member_discount_type'] : '';
		$value = isset($body['member_discount_value']) ? $body['member_discount_value'] : '';

		if ($name === '' || $type === '' || $value === '') {
			echo json_encode(['code' => 0, 'result' => 'member_name, member_discount_type, member_discount_value wajib diisi']);
			return;
		}
		$error = $this->_validate_member_discount($type, $value);
		if ($error !== null) {
			echo json_encode(['code' => 0, 'result' => $error]);
			return;
		}
		if ($this->master_model->is_member_phone_exists($phone)) {
			echo json_encode(['code' => 0, 'result' => 'No. HP sudah dipakai member lain']);
			return;
		}

		$member_id = $this->master_model->add_member($name, $phone, $type, (int) $value);
		if ($member_id) {
			echo json_encode(['code' => 200, 'result' => 'Member berhasil ditambahkan', 'member_id' => $member_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan member']);
		}
	}

	public function edit_member()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$member_id = isset($body['member_id']) ? (int) $body['member_id'] : 0;
		if ($member_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'member_id wajib diisi']);
			return;
		}
		$existing = $this->master_model->get_member_by_id($member_id);
		if (!$existing || $existing->member_active !== 'Y') {
			echo json_encode(['code' => 0, 'result' => 'Member tidak ditemukan']);
			return;
		}

		$data = array();
		if (!empty($body['member_name'])) $data['member_name'] = $this->_normalize_name($body['member_name']);
		if (isset($body['member_phone'])) {
			$phone = trim($body['member_phone']);
			if ($this->master_model->is_member_phone_exists($phone, $member_id)) {
				echo json_encode(['code' => 0, 'result' => 'No. HP sudah dipakai member lain']);
				return;
			}
			$data['member_phone'] = $phone !== '' ? $phone : null;
		}
		if (isset($body['member_discount_type']) || isset($body['member_discount_value'])) {
			// tipe & nilai divalidasi berpasangan - kalau cuma salah satu yang dikirim, pasangannya
			// diambil dari data tersimpan, supaya mis. ganti ke Persen dengan nilai lama 50000 ditolak
			$type = isset($body['member_discount_type']) ? $body['member_discount_type'] : $existing->member_discount_type;
			$value = isset($body['member_discount_value']) ? $body['member_discount_value'] : $existing->member_discount_value;
			$error = $this->_validate_member_discount($type, $value);
			if ($error !== null) {
				echo json_encode(['code' => 0, 'result' => $error]);
				return;
			}
			$data['member_discount_type'] = $type;
			$data['member_discount_value'] = (int) $value;
		}

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}

		if ($this->master_model->edit_member($member_id, $data)) {
			echo json_encode(['code' => 200, 'result' => 'Member berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah member']);
		}
	}

	public function delete_member()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$member_id = isset($body['member_id']) ? (int) $body['member_id'] : 0;
		if ($member_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'member_id wajib diisi']);
			return;
		}

		if ($this->master_model->delete_member($member_id)) {
			echo json_encode(['code' => 200, 'result' => 'Member berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus member']);
		}
	}

	/**
	 * End Master Promo
	 */

	/**
	 * Master Promo Cafe - beda dari promo billing di atas: promo cafe menempel ke satu/lebih
	 * produk (product_ids) dan tipe/value-nya langsung jadi HARGA JUAL produk itu (bukan diskon
	 * dari total transaksi). Lihat Master_model::get_cafe_promo_price_map() untuk cara harga
	 * efektifnya dihitung, dipakai di product_list() dan Cafe::save_transaction_cafe().
	 */
	public function promo_cafe_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->master_model->get_promo_cafe_list($page, $per_page);
		echo json_encode($data);
	}

	public function promo_cafe_list_no_pagging()
	{
		$data = $this->master_model->get_promo_cafe_list_no_pagging();
		echo json_encode($data);
	}

	// product_ids: array atau string CSV "1,2,3" - dipakai add_promo_cafe & edit_promo_cafe supaya
	// konsisten. Return array int (kosong = tidak valid/tidak ada).
	private function _parse_product_ids($raw) {
		if (empty($raw)) return array();
		$list = is_array($raw) ? $raw : explode(',', $raw);
		$ids = array();
		foreach ($list as $id) {
			$id = (int) trim($id);
			if ($id > 0 && !in_array($id, $ids, true)) $ids[] = $id;
		}
		return $ids;
	}

	// "5:2,7:1" atau {"5":2} -> product_id => qty (dipakai promo tipe Paket; tanpa isian = 1)
	private function _parse_product_qty($raw) {
		$map = array();
		if (empty($raw)) return $map;
		if (is_array($raw)) {
			foreach ($raw as $pid => $qty) {
				if ((int) $pid > 0) $map[(int) $pid] = max(1, (int) $qty);
			}
			return $map;
		}
		foreach (explode(',', (string) $raw) as $pair) {
			$parts = explode(':', trim($pair));
			if (count($parts) === 2 && (int) $parts[0] > 0) $map[(int) $parts[0]] = max(1, (int) $parts[1]);
		}
		return $map;
	}

	public function add_promo_cafe()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$name = isset($body['ms_promo_cafe_name']) ? $this->_normalize_name($body['ms_promo_cafe_name']) : '';
		$tipe = isset($body['ms_promo_cafe_tipe']) ? $body['ms_promo_cafe_tipe'] : '';
		$value = isset($body['ms_promo_cafe_value']) ? $body['ms_promo_cafe_value'] : '';
		$product_ids = $this->_parse_product_ids(isset($body['product_ids']) ? $body['product_ids'] : null);

		if ($name === '' || $tipe === '' || $value === '') {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_name, ms_promo_cafe_tipe, ms_promo_cafe_value wajib diisi']);
			return;
		}
		if (!in_array($tipe, array('Diskon', 'Fix', 'Nominal', 'Paket'))) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_tipe harus Diskon, Nominal, Paket atau Fix']);
			return;
		}
		if ($tipe === 'Diskon' && ((int) $value < 0 || (int) $value > 100)) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_value untuk tipe Diskon harus antara 0-100']);
			return;
		}
		if (in_array($tipe, array('Fix', 'Nominal', 'Paket')) && (int) $value < 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_value untuk tipe Fix/Nominal tidak boleh negatif']);
			return;
		}
		if (empty($product_ids)) {
			echo json_encode(['code' => 0, 'result' => 'product_ids wajib diisi minimal 1 produk']);
			return;
		}
		if ($this->master_model->is_promo_cafe_name_exists($name)) {
			echo json_encode(['code' => 0, 'result' => 'Nama promo sudah digunakan']);
			return;
		}
		$conflicts = $this->master_model->get_products_already_in_other_promo_cafe($product_ids, null, $tipe);
		if (!empty($conflicts)) {
			echo json_encode(['code' => 0, 'result' => 'Produk sudah dipakai di promo cafe aktif lain', 'product_ids' => $conflicts]);
			return;
		}

		$qty_map = $this->_parse_product_qty(isset($body['product_qty']) ? $body['product_qty'] : null);
		$paket_error = $this->master_model->get_paket_price_error($tipe, $value, $product_ids, $qty_map);
		if ($paket_error !== null) {
			echo json_encode(['code' => 0, 'result' => $paket_error]);
			return;
		}
		$promo_cafe_id = $this->master_model->add_promo_cafe($name, $tipe, (int) $value, $product_ids, $qty_map);
		if ($promo_cafe_id) {
			echo json_encode(['code' => 200, 'result' => 'Promo cafe berhasil ditambahkan', 'promo_cafe_id' => $promo_cafe_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan promo cafe']);
		}
	}

	public function edit_promo_cafe()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$promo_cafe_id = isset($body['ms_promo_cafe_id']) ? (int) $body['ms_promo_cafe_id'] : 0;
		if ($promo_cafe_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_id wajib diisi']);
			return;
		}

		if (isset($body['ms_promo_cafe_tipe']) && !in_array($body['ms_promo_cafe_tipe'], array('Diskon', 'Fix', 'Nominal', 'Paket'))) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_tipe harus Diskon, Nominal, Paket atau Fix']);
			return;
		}

		$data = array();
		if (!empty($body['ms_promo_cafe_name'])) $data['ms_promo_cafe_name'] = $this->_normalize_name($body['ms_promo_cafe_name']);
		if (!empty($body['ms_promo_cafe_tipe'])) $data['ms_promo_cafe_tipe'] = $body['ms_promo_cafe_tipe'];
		if (isset($body['ms_promo_cafe_value'])) $data['ms_promo_cafe_value'] = (int) $body['ms_promo_cafe_value'];

		$product_ids = null;
		if (isset($body['product_ids'])) {
			$product_ids = $this->_parse_product_ids($body['product_ids']);
			if (empty($product_ids)) {
				echo json_encode(['code' => 0, 'result' => 'product_ids wajib diisi minimal 1 produk']);
				return;
			}
		}

		if (empty($data) && $product_ids === null) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}

		if (isset($data['ms_promo_cafe_value']) || isset($data['ms_promo_cafe_tipe'])) {
			$effective_tipe = isset($data['ms_promo_cafe_tipe']) ? $data['ms_promo_cafe_tipe'] : null;
			$existing = null;
			if ($effective_tipe === null) {
				$existing = $this->master_model->get_promo_cafe_by_id($promo_cafe_id);
				$effective_tipe = $existing ? $existing->ms_promo_cafe_tipe : null;
			}
			if (isset($data['ms_promo_cafe_value'])) {
				if ($effective_tipe === 'Diskon' && ($data['ms_promo_cafe_value'] < 0 || $data['ms_promo_cafe_value'] > 100)) {
					echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_value untuk tipe Diskon harus antara 0-100']);
					return;
				}
				if (in_array($effective_tipe, array('Fix', 'Nominal', 'Paket')) && $data['ms_promo_cafe_value'] < 0) {
					echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_value untuk tipe Fix/Nominal tidak boleh negatif']);
					return;
				}
			}
		}
		if (isset($data['ms_promo_cafe_name']) && $this->master_model->is_promo_cafe_name_exists($data['ms_promo_cafe_name'], $promo_cafe_id)) {
			echo json_encode(['code' => 0, 'result' => 'Nama promo sudah digunakan']);
			return;
		}
		if ($product_ids !== null) {
			$conflict_tipe = isset($data['ms_promo_cafe_tipe']) ? $data['ms_promo_cafe_tipe'] : null;
			if ($conflict_tipe === null) {
				$cur = $this->master_model->get_promo_cafe_by_id($promo_cafe_id);
				$conflict_tipe = $cur ? $cur->ms_promo_cafe_tipe : null;
			}
			$conflicts = $this->master_model->get_products_already_in_other_promo_cafe($product_ids, $promo_cafe_id, $conflict_tipe);
			if (!empty($conflicts)) {
				echo json_encode(['code' => 0, 'result' => 'Produk sudah dipakai di promo cafe aktif lain', 'product_ids' => $conflicts]);
				return;
			}
		}

		$qty_map = $this->_parse_product_qty(isset($body['product_qty']) ? $body['product_qty'] : null);
		$cur_promo = $this->master_model->get_promo_cafe_by_id($promo_cafe_id);
		$eff_tipe = isset($data['ms_promo_cafe_tipe']) ? $data['ms_promo_cafe_tipe'] : ($cur_promo ? $cur_promo->ms_promo_cafe_tipe : null);
		$eff_value = isset($data['ms_promo_cafe_value']) ? $data['ms_promo_cafe_value'] : ($cur_promo ? (int) $cur_promo->ms_promo_cafe_value : 0);
		$paket_error = $this->master_model->get_paket_price_error($eff_tipe, $eff_value, $product_ids, $qty_map, $promo_cafe_id);
		if ($paket_error !== null) {
			echo json_encode(['code' => 0, 'result' => $paket_error]);
			return;
		}
		$success = $this->master_model->edit_promo_cafe($promo_cafe_id, $data, $product_ids, $qty_map);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Promo cafe berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah promo cafe']);
		}
	}

	public function delete_promo_cafe()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$promo_cafe_id = isset($body['ms_promo_cafe_id']) ? (int) $body['ms_promo_cafe_id'] : 0;
		if ($promo_cafe_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_promo_cafe_id wajib diisi']);
			return;
		}

		$success = $this->master_model->delete_promo_cafe($promo_cafe_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Promo cafe berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus promo cafe']);
		}
	}

	/**
	 * End Master Promo Cafe
	 */

	/**
	 * Master Category
	 */

	public function category_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->master_model->get_category_list($page, $per_page);
		echo json_encode($data);
	}

	public function category_list_no_pagging()
	{
		$data = $this->master_model->get_category_list_no_pagging();
		echo json_encode($data);
	}

	public function add_category()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$name = isset($body['category_name']) ? $this->_normalize_name($body['category_name']) : '';

		if ($name === '') {
			echo json_encode(['code' => 0, 'result' => 'category_name wajib diisi']);
			return;
		}
		if ($this->master_model->is_category_name_exists($name)) {
			echo json_encode(['code' => 0, 'result' => 'Nama category sudah digunakan']);
			return;
		}

		$category_id = $this->master_model->add_category($name);
		if ($category_id) {
			echo json_encode(['code' => 200, 'result' => 'Category berhasil ditambahkan', 'category_id' => $category_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan category']);
		}
	}

	public function edit_category()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$category_id = isset($body['category_id']) ? (int) $body['category_id'] : 0;
		if ($category_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'category_id wajib diisi']);
			return;
		}

		$data = array();
		if (!empty($body['category_name'])) $data['category_name'] = $this->_normalize_name($body['category_name']);

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}
		if (isset($data['category_name']) && $this->master_model->is_category_name_exists($data['category_name'], $category_id)) {
			echo json_encode(['code' => 0, 'result' => 'Nama category sudah digunakan']);
			return;
		}

		$success = $this->master_model->edit_category($category_id, $data);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Category berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah category']);
		}
	}

	public function delete_category()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$category_id = isset($body['category_id']) ? (int) $body['category_id'] : 0;
		if ($category_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'category_id wajib diisi']);
			return;
		}

		if ($this->master_model->is_category_in_use($category_id)) {
			echo json_encode(['code' => 0, 'result' => 'Category masih digunakan di product aktif, tidak bisa dihapus']);
			return;
		}

		$success = $this->master_model->delete_category($category_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Category berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus category']);
		}
	}

	/**
	 * End Master Category
	 */

	/**
	 * Master Unit
	 */

	public function unit_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->master_model->get_unit_list($page, $per_page);
		echo json_encode($data);
	}

	public function unit_list_no_pagging()
	{
		$data = $this->master_model->get_unit_list_no_pagging();
		echo json_encode($data);
	}

	public function add_unit()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$name = isset($body['unit_name']) ? $this->_normalize_name($body['unit_name']) : '';

		if ($name === '') {
			echo json_encode(['code' => 0, 'result' => 'unit_name wajib diisi']);
			return;
		}
		if ($this->master_model->is_unit_name_exists($name)) {
			echo json_encode(['code' => 0, 'result' => 'Nama unit sudah digunakan']);
			return;
		}

		$unit_id = $this->master_model->add_unit($name);
		if ($unit_id) {
			echo json_encode(['code' => 200, 'result' => 'Unit berhasil ditambahkan', 'unit_id' => $unit_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan unit']);
		}
	}

	public function edit_unit()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$unit_id = isset($body['unit_id']) ? (int) $body['unit_id'] : 0;
		if ($unit_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'unit_id wajib diisi']);
			return;
		}

		$data = array();
		if (!empty($body['unit_name'])) $data['unit_name'] = $this->_normalize_name($body['unit_name']);

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}
		if (isset($data['unit_name']) && $this->master_model->is_unit_name_exists($data['unit_name'], $unit_id)) {
			echo json_encode(['code' => 0, 'result' => 'Nama unit sudah digunakan']);
			return;
		}

		$success = $this->master_model->edit_unit($unit_id, $data);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Unit berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah unit']);
		}
	}

	public function delete_unit()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$unit_id = isset($body['unit_id']) ? (int) $body['unit_id'] : 0;
		if ($unit_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'unit_id wajib diisi']);
			return;
		}

		if ($this->master_model->is_unit_in_use($unit_id)) {
			echo json_encode(['code' => 0, 'result' => 'Unit masih digunakan di product aktif, tidak bisa dihapus']);
			return;
		}

		$success = $this->master_model->delete_unit($unit_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Unit berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus unit']);
		}
	}

	/**
	 * End Master Unit
	 */

	/**
	 * Master Product
	 */

	public function product_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->master_model->get_product_list($page, $per_page);
		echo json_encode($data);
	}

	/**
	 * add_product & edit_product menerima multipart/form-data (bukan JSON) karena upload file gambar
	 * membutuhkan encoding multipart. Field product_image bersifat opsional, dikirim sebagai file.
	 */
	private function _upload_product_image()
	{
		if (empty($_FILES['product_image']) || $_FILES['product_image']['error'] === UPLOAD_ERR_NO_FILE) {
			return array('uploaded' => false);
		}

		$file = $_FILES['product_image'];
		if ($file['error'] !== UPLOAD_ERR_OK) {
			return array('uploaded' => false, 'error' => 'Upload gambar gagal');
		}

		$allowed_ext = array('jpg', 'jpeg', 'png', 'gif');
		$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
		if (!in_array($ext, $allowed_ext)) {
			return array('uploaded' => false, 'error' => 'Format gambar harus jpg, jpeg, png, atau gif');
		}

		$max_size = 2 * 1024 * 1024; // 2MB
		if ($file['size'] > $max_size) {
			return array('uploaded' => false, 'error' => 'Ukuran gambar maksimal 2MB');
		}

		$upload_dir = FCPATH . 'uploads/products/';
		if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

		$filename = 'product_' . date('YmdHis') . '_' . uniqid() . '.' . $ext;
		if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
			return array('uploaded' => false, 'error' => 'Gagal menyimpan gambar');
		}

		return array('uploaded' => true, 'filename' => $filename);
	}

	public function add_product()
	{
		if ($this->input->method() !== 'post') {
			http_response_code(405);
			echo json_encode(['code' => 405, 'result' => 'Method Not Allowed, gunakan POST']);
			return;
		}

		$category_id = (int) $this->input->post('category_id');
		$unit_id = (int) $this->input->post('unit_id');
		$name = trim((string) $this->input->post('product_name'));
		$price = $this->input->post('product_price');
		$cogs = (int) $this->input->post('product_cogs');
		$stock = (int) $this->input->post('product_stock');
		$reduce_stock = $this->input->post('reduce_stock') ? $this->input->post('reduce_stock') : 'Y';

		if ($category_id <= 0 || $unit_id <= 0 || $name === '' || $price === '' || $price === null) {
			echo json_encode(['code' => 0, 'result' => 'category_id, unit_id, product_name, product_price wajib diisi']);
			return;
		}
		if (!in_array($reduce_stock, array('Y', 'N'))) {
			echo json_encode(['code' => 0, 'result' => 'reduce_stock harus Y atau N']);
			return;
		}
		if ((int) $price < 0 || $cogs < 0 || $stock < 0) {
			echo json_encode(['code' => 0, 'result' => 'product_price, product_cogs, product_stock tidak boleh negatif']);
			return;
		}
		if (!$this->master_model->get_category_by_id($category_id)) {
			echo json_encode(['code' => 0, 'result' => 'Category tidak ditemukan']);
			return;
		}
		if (!$this->master_model->get_unit_by_id($unit_id)) {
			echo json_encode(['code' => 0, 'result' => 'Unit tidak ditemukan']);
			return;
		}

		$upload = $this->_upload_product_image();
		if (!empty($upload['error'])) {
			echo json_encode(['code' => 0, 'result' => $upload['error']]);
			return;
		}
		$image = $upload['uploaded'] ? $upload['filename'] : 'default.jpg';

		$product_id = $this->master_model->add_product($category_id, $unit_id, $name, (int) $price, $cogs, $image, $stock, $reduce_stock);
		if ($product_id) {
			echo json_encode(['code' => 200, 'result' => 'Product berhasil ditambahkan', 'product_id' => $product_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan product']);
		}
	}

	public function edit_product()
	{
		if ($this->input->method() !== 'post') {
			http_response_code(405);
			echo json_encode(['code' => 405, 'result' => 'Method Not Allowed, gunakan POST']);
			return;
		}

		$product_id = (int) $this->input->post('product_id');
		if ($product_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'product_id wajib diisi']);
			return;
		}

		if (!$this->master_model->get_product_by_id($product_id)) {
			echo json_encode(['code' => 0, 'result' => 'Product tidak ditemukan']);
			return;
		}

		$reduce_stock = $this->input->post('reduce_stock');
		if (!empty($reduce_stock) && !in_array($reduce_stock, array('Y', 'N'))) {
			echo json_encode(['code' => 0, 'result' => 'reduce_stock harus Y atau N']);
			return;
		}

		$upload = $this->_upload_product_image();
		if (!empty($upload['error'])) {
			echo json_encode(['code' => 0, 'result' => $upload['error']]);
			return;
		}

		$data = array();
		if ($this->input->post('category_id')) $data['category_id'] = (int) $this->input->post('category_id');
		if ($this->input->post('unit_id')) $data['unit_id'] = (int) $this->input->post('unit_id');
		if ($this->input->post('product_name')) $data['product_name'] = trim($this->input->post('product_name'));
		if ($this->input->post('product_cogs') !== null && $this->input->post('product_cogs') !== '') $data['product_cogs'] = (int) $this->input->post('product_cogs');
		if ($this->input->post('product_price') !== null && $this->input->post('product_price') !== '') $data['product_price'] = (int) $this->input->post('product_price');
		if ($this->input->post('product_stock') !== null && $this->input->post('product_stock') !== '') $data['product_stock'] = (int) $this->input->post('product_stock');
		if (!empty($reduce_stock)) $data['reduce_stock'] = $reduce_stock;

		if (isset($data['product_price']) && $data['product_price'] < 0) {
			echo json_encode(['code' => 0, 'result' => 'product_price tidak boleh negatif']);
			return;
		}
		if (isset($data['product_cogs']) && $data['product_cogs'] < 0) {
			echo json_encode(['code' => 0, 'result' => 'product_cogs tidak boleh negatif']);
			return;
		}
		if (isset($data['product_stock']) && $data['product_stock'] < 0) {
			echo json_encode(['code' => 0, 'result' => 'product_stock tidak boleh negatif']);
			return;
		}
		if (isset($data['category_id']) && !$this->master_model->get_category_by_id($data['category_id'])) {
			echo json_encode(['code' => 0, 'result' => 'Category tidak ditemukan']);
			return;
		}
		if (isset($data['unit_id']) && !$this->master_model->get_unit_by_id($data['unit_id'])) {
			echo json_encode(['code' => 0, 'result' => 'Unit tidak ditemukan']);
			return;
		}

		$old_image = null;
		if ($upload['uploaded']) {
			$data['product_image'] = $upload['filename'];
			$product = $this->master_model->get_product_by_id($product_id);
			$old_image = $product ? $product->product_image : null;
		}

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}

		$success = $this->master_model->edit_product($product_id, $data);
		if ($success) {
			if ($old_image && $old_image !== 'default.jpg') {
				$old_path = FCPATH . 'uploads/products/' . $old_image;
				if (file_exists($old_path)) unlink($old_path);
			}
			echo json_encode(['code' => 200, 'result' => 'Product berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah product']);
		}
	}

	public function delete_product()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$product_id = isset($body['product_id']) ? (int) $body['product_id'] : 0;
		if ($product_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'product_id wajib diisi']);
			return;
		}

		$success = $this->master_model->delete_product($product_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Product berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus product']);
		}
	}

	/**
	 * End Master Product
	 */

}

