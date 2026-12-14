<?php
defined('BASEPATH') OR exit('No direct script access allowed');
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Content-Type, Content-Length, Accept-Encoding");
header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");

class Setting extends CI_Controller {

	public function __construct(){
		parent::__construct();
		if (strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
			http_response_code(200);
			exit();
		}
		$this->load->helper('url');
		$this->load->library('session');
		$this->load->model('setting_model');
		$this->load->helper(array('url', 'html'));
		date_default_timezone_set('Asia/Jakarta');
	}
	public function index()
	{
		echo "API 1.0 Billing";die();
	}

	/**
	 * Saldo (pilihan nominal top up saldo customer)
	 */

	public function saldo_list()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->setting_model->get_saldo_list($page, $per_page);
		echo json_encode(['code' => 200, 'result' => $data]);
	}

	public function saldo_list_no_pagging()
	{
		$data = $this->setting_model->get_saldo_list_no_pagging();
		echo json_encode(['code' => 200, 'result' => $data]);
	}

	public function add_saldo()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$nominal = isset($body['ms_saldo_nominal']) ? (int) $body['ms_saldo_nominal'] : 0;
		$price = isset($body['ms_saldo_price']) ? (int) $body['ms_saldo_price'] : 0;
		$discount = isset($body['ms_saldo_discount']) ? (int) $body['ms_saldo_discount'] : 0;

		if ($nominal <= 0 || $price <= 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_saldo_nominal dan ms_saldo_price wajib diisi']);
			return;
		}
		if ($this->setting_model->is_saldo_nominal_exists($nominal)) {
			echo json_encode(['code' => 0, 'result' => 'Pilihan saldo dengan nominal ini sudah ada']);
			return;
		}

		$ms_saldo_id = $this->setting_model->add_saldo($nominal, $price, $discount);
		if ($ms_saldo_id) {
			echo json_encode(['code' => 200, 'result' => 'Pilihan saldo berhasil ditambahkan', 'ms_saldo_id' => $ms_saldo_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan pilihan saldo']);
		}
	}

	public function edit_saldo()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$ms_saldo_id = isset($body['ms_saldo_id']) ? (int) $body['ms_saldo_id'] : 0;
		if ($ms_saldo_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_saldo_id wajib diisi']);
			return;
		}

		$active = isset($body['ms_saldo_active']) ? $body['ms_saldo_active'] : null;
		if (!empty($active) && !in_array($active, array('Y', 'N'))) {
			echo json_encode(['code' => 0, 'result' => 'ms_saldo_active harus Y atau N']);
			return;
		}

		$data = array();
		if (isset($body['ms_saldo_nominal']) && (int) $body['ms_saldo_nominal'] > 0) $data['ms_saldo_nominal'] = (int) $body['ms_saldo_nominal'];
		if (isset($body['ms_saldo_price']) && (int) $body['ms_saldo_price'] > 0) $data['ms_saldo_price'] = (int) $body['ms_saldo_price'];
		if (isset($body['ms_saldo_discount'])) $data['ms_saldo_discount'] = (int) $body['ms_saldo_discount'];
		if (!empty($active)) $data['ms_saldo_active'] = $active;

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}
		if (isset($data['ms_saldo_nominal']) && $this->setting_model->is_saldo_nominal_exists($data['ms_saldo_nominal'], $ms_saldo_id)) {
			echo json_encode(['code' => 0, 'result' => 'Pilihan saldo dengan nominal ini sudah ada']);
			return;
		}

		$success = $this->setting_model->edit_saldo($ms_saldo_id, $data);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Pilihan saldo berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah pilihan saldo']);
		}
	}

	public function delete_saldo()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$ms_saldo_id = isset($body['ms_saldo_id']) ? (int) $body['ms_saldo_id'] : 0;
		if ($ms_saldo_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'ms_saldo_id wajib diisi']);
			return;
		}

		$success = $this->setting_model->delete_saldo($ms_saldo_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Pilihan saldo berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus pilihan saldo']);
		}
	}

	/**
	 * End Saldo
	 */

	/**
	 * Category Meja
	 */

	public function category_meja()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$page = !empty($body['page']) ? (int) $body['page'] : 1;
		$per_page = !empty($body['per_page']) ? (int) $body['per_page'] : 20;
		$data = $this->setting_model->get_category_meja_list($page, $per_page);
		echo json_encode($data);
	}

	public function add_category_meja()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$name = isset($body['category_meja_name']) ? trim($body['category_meja_name']) : '';
		if ($name === '') {
			echo json_encode(['code' => 0, 'result' => 'category_meja_name wajib diisi']);
			return;
		}

		$price = isset($body['category_meja_price']) ? (int) $body['category_meja_price'] : 1;
		if (!in_array($price, array(1, 2, 3, 4, 5))) {
			echo json_encode(['code' => 0, 'result' => 'category_meja_price harus 1, 2, 3, 4, atau 5']);
			return;
		}
		if ($this->setting_model->is_category_meja_name_exists($name)) {
			echo json_encode(['code' => 0, 'result' => 'Nama kategori meja sudah digunakan']);
			return;
		}

		$category_meja_id = $this->setting_model->add_category_meja($name, $price);
		if ($category_meja_id) {
			echo json_encode(['code' => 200, 'result' => 'Kategori meja berhasil ditambahkan', 'category_meja_id' => $category_meja_id]);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menambahkan kategori meja']);
		}
	}

	public function edit_category_meja()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$category_meja_id = isset($body['category_meja_id']) ? (int) $body['category_meja_id'] : 0;
		if ($category_meja_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'category_meja_id wajib diisi']);
			return;
		}

		$active = isset($body['category_meja_active']) ? $body['category_meja_active'] : null;
		if (!empty($active) && !in_array($active, array('Y', 'N'))) {
			echo json_encode(['code' => 0, 'result' => 'category_meja_active harus Y atau N']);
			return;
		}

		$price = isset($body['category_meja_price']) ? (int) $body['category_meja_price'] : null;
		if ($price !== null && !in_array($price, array(1, 2, 3, 4, 5))) {
			echo json_encode(['code' => 0, 'result' => 'category_meja_price harus 1, 2, 3, 4, atau 5']);
			return;
		}

		$data = array();
		if (!empty($body['category_meja_name'])) $data['category_meja_name'] = trim($body['category_meja_name']);
		if ($price !== null) $data['category_meja_price'] = $price;
		if (!empty($active)) $data['category_meja_active'] = $active;

		if (isset($data['category_meja_name']) && $this->setting_model->is_category_meja_name_exists($data['category_meja_name'], $category_meja_id)) {
			echo json_encode(['code' => 0, 'result' => 'Nama kategori meja sudah digunakan']);
			return;
		}

		if (empty($data)) {
			echo json_encode(['code' => 0, 'result' => 'Tidak ada data yang diubah']);
			return;
		}

		$success = $this->setting_model->edit_category_meja($category_meja_id, $data);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Kategori meja berhasil diubah']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal mengubah kategori meja']);
		}
	}

	public function delete_category_meja()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$category_meja_id = isset($body['category_meja_id']) ? (int) $body['category_meja_id'] : 0;
		if ($category_meja_id <= 0) {
			echo json_encode(['code' => 0, 'result' => 'category_meja_id wajib diisi']);
			return;
		}

		$success = $this->setting_model->delete_category_meja($category_meja_id);
		if ($success) {
			echo json_encode(['code' => 200, 'result' => 'Kategori meja berhasil dihapus']);
		} else {
			echo json_encode(['code' => 0, 'result' => 'Gagal menghapus kategori meja']);
		}
	}

	/**
	 * End Category Meja
	 */

	/**
	 * PPN & service fee/charge (aktif/tidak + persen) - lihat Setting_model::get_charge_setting().
	 * Dibaca semua kasir, diubah dari Developer Setting di aplikasi.
	 */
	public function charge_setting()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		echo json_encode(['code' => 200, 'result' => $this->setting_model->get_charge_setting()]);
	}

	public function set_charge_setting()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$tax_percent = isset($body['tax_percent']) ? (float) $body['tax_percent'] : -1;
		$service_percent = isset($body['service_percent']) ? (float) $body['service_percent'] : -1;
		if ($tax_percent < 0 || $tax_percent > 100 || $service_percent < 0 || $service_percent > 100) {
			echo json_encode(['code' => 0, 'result' => 'Persen PPN dan service harus di antara 0 dan 100']);
			return;
		}

		if (isset($body['rounding_step']) && ((int) $body['rounding_step'] < 0 || (int) $body['rounding_step'] > 100000)) {
			echo json_encode(['code' => 0, 'result' => 'Pembulatan harus di antara 0 dan 100000']);
			return;
		}

		$ok = $this->setting_model->set_charge_setting(
			!empty($body['tax_active']), $tax_percent, !empty($body['service_active']), $service_percent,
			isset($body['rounding_step']) ? (int) $body['rounding_step'] : null
		);
		if (!$ok) {
			echo json_encode(['code' => 0, 'result' => 'Gagal menyimpan pengaturan']);
			return;
		}
		echo json_encode(['code' => 200, 'result' => $this->setting_model->get_charge_setting()]);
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
}

?>