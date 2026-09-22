<?php
defined('BASEPATH') OR exit('No direct script access allowed');
header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: Content-Type, Content-Length, Accept-Encoding");
header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");

// Alat maintenance owner-only untuk mendorong ULANG SELURUH ISI tabel yang disinkronkan ke
// onlinereport lewat jalur Online_report::sync() yang sudah ada (bukan query DB-ke-DB langsung),
// supaya tetap lewat retry-queue/log yang sama dan tetap valid walau onlinereport ada di host
// terpisah. Dipakai untuk kondisi seperti: onlinereport baru dipasang, database-nya di-reset, atau
// dicurigai sudah tidak sinkron - bukan bagian dari alur normal aplikasi sehari-hari.
class Admin_sync extends CI_Controller {

    // sama persis dengan whitelist tabel di onlinereport/application/models/Sync_model.php - kalau
    // salah satu sisi menambah tabel baru, perbarui juga yang satu lagi
    private $tables_pk = array(
        'ms_user' => 'user_id',
        'transaction' => 'transaction_id',
        'transaction_cafe' => 'transaction_cafe_id',
        'transaction_cafe_detail' => 'transaction_cafe_detail_id',
        'transaction_cafe_detail_addon' => 'transaction_cafe_detail_addon_id',
        'table_active' => 'table_id',
        'category_meja' => 'category_meja_id',
        'ms_payment' => 'payment_id',
    );

    public function __construct(){
        parent::__construct();
        if (strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
            http_response_code(200);
            exit();
        }
        $this->load->helper('url');
        $this->load->library('session');
        $this->load->library('online_report');
        $this->load->model('master_model');
        $this->load->helper(array('url', 'html'));
        date_default_timezone_set('Asia/Jakarta');
    }

    // body: { user_id: <owner user_id>, tables: [opsional, subset nama tabel - default semua] }
    public function resync_all()
    {
        $body = $this->_post_body();
        if ($body === null) return;

        $user_id = isset($body['user_id']) ? (int) $body['user_id'] : 0;
        if ($user_id <= 0) {
            echo json_encode(['code' => 0, 'result' => 'user_id wajib diisi']);
            return;
        }
        if (!$this->master_model->is_owner($user_id)) {
            echo json_encode(['code' => 0, 'result' => 'Hanya akun owner yang dapat menjalankan resync']);
            return;
        }

        $requested = isset($body['tables']) && is_array($body['tables']) ? $body['tables'] : null;
        $target_tables = $requested !== null
            ? array_intersect_key($this->tables_pk, array_flip($requested))
            : $this->tables_pk;

        $summary = array();
        foreach ($target_tables as $table => $pk) {
            $rows = $this->db->get($table)->result_array();
            foreach ($rows as $row) {
                $this->online_report->sync($table, 'insert', $row[$pk], $row);
            }
            $summary[$table] = count($rows);
        }

        echo json_encode(['code' => 200, 'result' => 'Resync selesai dikirim', 'summary' => $summary]);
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
