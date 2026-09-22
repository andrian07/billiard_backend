<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Sinkronisasi realtime ke sistem eksternal "onlinereport" (lihat config/online_report.php untuk URL-nya).
// Dipanggil setelah insert/update/delete berhasil pada tabel yang disinkronkan (ms_user, transaction,
// transaction_cafe, transaction_cafe_detail, table_active, category_meja, ms_payment) supaya datanya
// sama dengan billingbilliad. Fire-and-forget: kegagalan curl TIDAK membatalkan operasi lokal yang
// memanggilnya, tapi disimpan ke online_report_sync_queue supaya dicoba lagi otomatis pada sync()
// berikutnya, dan setiap percobaan (sukses maupun gagal) dicatat ke online_report_sync_log.
class Online_report {

    private $CI;

    // batas jumlah item antrian gagal yang dicoba ulang setiap kali sync() dipanggil, supaya satu
    // request tidak ikut lama kalau ada banyak item gagal menumpuk
    const RETRY_BATCH_LIMIT = 5;
    // sengaja dibuat pendek (bukan default beberapa menit ala browser) supaya kalau onlinereport
    // mati/tidak ada internet, transaksi yang sedang berjalan tidak ikut menunggu lama - gagal cepat,
    // dicatat & diantrikan, baru lanjut. Lihat juga early-break di retry_pending().
    const HTTP_TIMEOUT = 2;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('online_report', true);
        $this->CI->load->database();
    }

    private function url()
    {
        return $this->CI->config->item('online_report_url', 'online_report');
    }

    private function api_key()
    {
        return $this->CI->config->item('online_report_api_key', 'online_report');
    }

    // titik masuk utama - panggil setelah insert/update/delete berhasil di tabel yang disinkronkan.
    // $table nama tabel lokal (mis. 'transaction_cafe'), $action 'insert'|'update'|'delete',
    // $id primary key baris tsb, $data seluruh kolom baris (array asosiatif) - null untuk delete.
    public function sync($table, $action, $id, $data = null)
    {
        $this->retry_pending();
        $this->send($table, $action, $id, $data);
    }

    // coba kirim ulang antrian yang sebelumnya gagal (paling lama dulu), dibatasi RETRY_BATCH_LIMIT
    // per panggilan supaya operasi yang sedang berjalan tidak tertahan lama oleh backlog
    private function retry_pending()
    {
        $this->CI->db->where('status', 'pending');
        $this->CI->db->order_by('id', 'ASC');
        $this->CI->db->limit(self::RETRY_BATCH_LIMIT);
        $rows = $this->CI->db->get('online_report_sync_queue')->result();

        foreach ($rows as $row) {
            $payload = $row->payload !== null ? json_decode($row->payload, true) : null;
            $result = $this->request($row->table_name, $row->action, $row->record_id, $payload);
            $this->log($row->table_name, $row->action, $row->record_id, $result);

            if ($result['success']) {
                $this->CI->db->where('id', $row->id);
                $this->CI->db->delete('online_report_sync_queue');
                continue;
            }

            $this->CI->db->where('id', $row->id);
            $this->CI->db->update('online_report_sync_queue', array(
                'attempts' => (int) $row->attempts + 1,
                'last_error' => $result['error'],
            ));

            // http_code 0 = server sama sekali tidak bisa dihubungi (mis. tidak ada internet/DNS gagal),
            // beda dengan http_code lain (server terjangkau tapi menjawab error) yang sifatnya spesifik
            // per-item. Kalau penyebabnya konektivitas, item lain di batch ini nyaris pasti akan gagal
            // dengan alasan sama - berhenti di sini supaya transaksi yang memanggil sync() tidak ikut
            // menunggu (jumlah_item_pending x HTTP_TIMEOUT) detik, cukup satu kali percobaan gagal.
            if ($result['http_code'] === 0) {
                break;
            }
        }
    }

    private function send($table, $action, $id, $data)
    {
        $result = $this->request($table, $action, $id, $data);
        $this->log($table, $action, $id, $result);

        if (!$result['success']) {
            $this->CI->db->insert('online_report_sync_queue', array(
                'table_name' => $table,
                'action' => $action,
                'record_id' => $id,
                'payload' => $data !== null ? json_encode($data) : null,
                'status' => 'pending',
                'attempts' => 1,
                'last_error' => $result['error'],
            ));
        }
    }

    // POST {online_report_url} - body: {table, action, id, data}.
    // return array('success'=>bool, 'http_code'=>int, 'response'=>string|null, 'error'=>string|null)
    private function request($table, $action, $id, $data)
    {
        $url = $this->url();
        $body = json_encode(array(
            'table' => $table,
            'action' => $action,
            'id' => $id,
            'data' => $data,
        ));

        $options = array(
            'http' => array(
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n" . "X-Sync-Api-Key: " . $this->api_key() . "\r\n",
                'content' => $body,
                'timeout' => self::HTTP_TIMEOUT,
                'ignore_errors' => true,
            ),
        );

        $context = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            $error = error_get_last();
            $message = $error ? $error['message'] : 'Gagal menghubungi onlinereport';
            return array('success' => false, 'http_code' => 0, 'response' => null, 'error' => $message);
        }

        $http_code = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $http_code = (int) $matches[1];
        }

        if ($http_code !== 200) {
            return array(
                'success' => false,
                'http_code' => $http_code,
                'response' => $response,
                'error' => 'HTTP ' . $http_code . ' dari onlinereport',
            );
        }

        return array('success' => true, 'http_code' => $http_code, 'response' => $response, 'error' => null);
    }

    private function log($table, $action, $id, $result)
    {
        $this->CI->db->insert('online_report_sync_log', array(
            'table_name' => $table,
            'action' => $action,
            'record_id' => $id,
            'http_code' => $result['http_code'],
            'success' => $result['success'] ? 1 : 0,
            'response' => $result['response'] !== null ? substr($result['response'], 0, 2000) : null,
            'error' => $result['error'],
        ));
    }
}
