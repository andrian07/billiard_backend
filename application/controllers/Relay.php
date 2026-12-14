<?php
defined('BASEPATH') OR exit('No direct script access allowed');
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method, Authorization");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");

// Box relay lampu meja. Setting box (COM port, baud rate) dan statusnya disimpan lokal di aplikasi
// kasir Windows - TIDAK di database. Backend hanya menyimpan antrian perintah lampu dari Billing:
//  - tables: daftar relay meja (untuk Test Lampu di Developer Setting)
//  - reader_poll / reader_result: dipanggil reader di dalam aplikasi Windows (lib/services/relay)
class Relay extends CI_Controller {

	public function __construct(){
		parent::__construct();
		if (strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
			http_response_code(200);
			exit();
		}
		$this->load->model('relay_model');
		date_default_timezone_set('Asia/Jakarta');
	}

	public function tables()
	{
		echo json_encode(['code' => 200, 'result' => $this->relay_model->get_table_relays()]);
	}

	// Dipanggil reader setiap ~300ms: matikan lampu timer yang sudah habis, lalu serahkan perintah
	// yang menunggu.
	public function reader_poll()
	{
		if ($this->_post_body() === null) return;

		$this->relay_model->enqueue_expired_timers();
		echo json_encode(['code' => 200, 'result' => array(
			'commands' => $this->relay_model->take_pending(),
		)]);
	}

	public function reader_result()
	{
		$body = $this->_post_body();
		if ($body === null) return;

		$results = isset($body['results']) && is_array($body['results']) ? $body['results'] : array();
		foreach ($results as $r) {
			if (empty($r['command_id'])) continue;
			$this->relay_model->save_result(
				(int) $r['command_id'],
				!empty($r['ok']),
				isset($r['message']) ? (string) $r['message'] : ''
			);
		}
		echo json_encode(['code' => 200, 'result' => count($results) . ' hasil disimpan']);
	}

	private function _post_body()
	{
		if ($this->input->method() !== 'post') {
			http_response_code(405);
			echo json_encode(['code' => 405, 'result' => 'Method Not Allowed, gunakan POST']);
			return null;
		}
		$body = json_decode(file_get_contents('php://input'), true);
		return is_array($body) ? $body : array();
	}
}
