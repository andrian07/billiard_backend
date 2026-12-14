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
    // CONNECT_TIMEOUT_MS khusus membatasi fase connect (DNS + TCP + awal TLS handshake) - ini yang
    // dulu jadi penyebab operasi lokal (mis. cancel meja) "nyangkut" lama kalau onlinereport/DNS-nya
    // lambat merespons (bukan langsung menolak): file_get_contents() + stream context timeout yang
    // dipakai sebelumnya TIDAK membatasi fase ini dengan andal di semua kondisi, beda dengan curl.
    // TOTAL_TIMEOUT_MS membatasi keseluruhan (connect + kirim + terima response).
    const CONNECT_TIMEOUT_MS = 1000;
    const TOTAL_TIMEOUT_MS = 2000;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('online_report', true);
        $this->CI->load->database();
    }

    // URL di config/online_report.php - diatur dari halaman Sync Online (set_url()), opsional:
    // kosong = sync online MATI (tidak dikirim, tidak diantrikan).
    public function url()
    {
        return trim((string) $this->CI->config->item('online_report_url', 'online_report'));
    }

    public function is_enabled()
    {
        return $this->url() !== '';
    }

    // Tulis URL baru ke baris $config['online_report_url'] di config/online_report.php (string kosong =
    // matikan sync online). Ditulis lewat file sementara lalu rename, supaya file config tidak pernah
    // setengah tertulis. return null kalau berhasil, atau pesan error.
    public function set_url($url)
    {
        $path = APPPATH . 'config/online_report.php';
        $content = @file_get_contents($path);
        if ($content === false) return 'File config online_report.php tidak bisa dibaca';

        $line = '$config[\'online_report_url\'] = ' . var_export(trim((string) $url), true) . ';';
        // [^\r\n]* - file config pakai CRLF, jadi jangan bergantung pada $ di akhir baris
        $pattern = '/^[ \t]*\$config\[\'online_report_url\'\][ \t]*=[^\r\n]*;/m';
        if (preg_match($pattern, $content)) {
            $content = preg_replace_callback($pattern, function () use ($line) { return $line; }, $content, 1);
        } else {
            $content = rtrim($content) . "\r\n\r\n" . $line . "\r\n";
        }

        $tmp = $path . '.tmp';
        if (@file_put_contents($tmp, $content) === false || !@rename($tmp, $path)) {
            @unlink($tmp);
            return 'File config online_report.php tidak bisa ditulis (cek permission folder application/config)';
        }
        if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
        $this->CI->config->set_item('online_report_url', trim((string) $url));
        $this->CI->config->config['online_report']['online_report_url'] = trim((string) $url);
        return null;
    }

    // Cek apakah server online bisa dihubungi, tanpa mengirim data apa pun. Server yang menjawab
    // apa saja (mis. 404/405 karena bukan POST) dianggap terjangkau - yang dicek hanya koneksinya.
    public function test_connection($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 5000,
            CURLOPT_TIMEOUT_MS => 8000,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ));
        curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) return array('success' => false, 'http_code' => 0, 'error' => $error);
        return array('success' => $http_code > 0, 'http_code' => $http_code, 'error' => null);
    }

    private function api_key()
    {
        return $this->CI->config->item('online_report_api_key', 'online_report');
    }

    // titik masuk utama - panggil setelah insert/update/delete berhasil di tabel yang disinkronkan.
    // $table nama tabel lokal (mis. 'transaction_cafe'), $action 'insert'|'update'|'delete',
    // $id primary key baris tsb, $data seluruh kolom baris (array asosiatif) - null untuk delete.
    //
    // Dibungkus try/catch di sini (bukan cuma di request() untuk kegagalan koneksi) supaya operasi
    // lokal yang memanggil ini (cancel meja, bayar, booking, dst) TETAP BERHASIL walau onlinereport
    // benar-benar tidak bisa dihubungi atau terjadi error tak terduga lain (mis. config url kosong,
    // gagal tulis ke online_report_sync_log/queue) - jaringan/server online TIDAK PERNAH jadi syarat
    // operasi lokal selesai. Tidak berlaku untuk retry_queue_item() - itu dipanggil eksplisit dari
    // tombol "Update Semua" di Sync Online, yang justru butuh tahu sukses/gagalnya per item.
    public function sync($table, $action, $id, $data = null)
    {
        try {
            // URL online tidak diatur = sync online dimatikan: tidak dikirim, tidak diantrikan
            if (!$this->is_enabled()) return;
            $this->retry_pending();
            $this->send($table, $action, $id, $data);
        } catch (\Throwable $e) {
            // sengaja ditelan - lihat catatan di atas
        }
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

    // Coba kirim ulang SATU item spesifik di antrian - dipanggil dari tombol "Update Semua" di halaman
    // Sync Online (lihat Admin_sync::retry_queue_item()). Beda dari retry_pending() (otomatis, dibatasi
    // batch, dipanggil sebelum setiap sync() normal): ini dipanggil eksplisit satu-per-satu oleh Flutter
    // supaya progress per-item (berhasil/gagal) bisa ditampilkan real-time saat tombolnya ditekan.
    // return null kalau queue_id tidak ditemukan (mis. sudah diproses/hilang duluan), atau array hasil.
    public function retry_queue_item($queue_id)
    {
        $this->CI->db->where('id', $queue_id);
        $row = $this->CI->db->get('online_report_sync_queue')->row();
        if (!$row) return null;

        $payload = $row->payload !== null ? json_decode($row->payload, true) : null;
        $result = $this->request($row->table_name, $row->action, $row->record_id, $payload);
        $this->log($row->table_name, $row->action, $row->record_id, $result);

        if ($result['success']) {
            $this->CI->db->where('id', $row->id);
            $this->CI->db->delete('online_report_sync_queue');
        } else {
            $this->CI->db->where('id', $row->id);
            $this->CI->db->update('online_report_sync_queue', array(
                'attempts' => (int) $row->attempts + 1,
                'last_error' => $result['error'],
            ));
        }

        return array(
            'queue_id' => (int) $row->id,
            'table_name' => $row->table_name,
            'action' => $row->action,
            'record_id' => $row->record_id,
            'success' => $result['success'],
            'error' => $result['error'],
        );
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

    // POST {online_report_url} - body: {table, action, id, data}. Pakai curl (bukan
    // file_get_contents + stream context) supaya CONNECT_TIMEOUT_MS benar-benar membatasi fase
    // connect/DNS - lihat catatan di CONNECT_TIMEOUT_MS kenapa ini penting.
    // return array('success'=>bool, 'http_code'=>int, 'response'=>string|null, 'error'=>string|null)
    private function request($table, $action, $id, $data)
    {
        $url = $this->url();
        if (empty($url)) {
            return array(
                'success' => false,
                'http_code' => 0,
                'response' => null,
                'error' => 'online_report_url belum dikonfigurasi',
            );
        }

        $body = json_encode(array(
            'table' => $table,
            'action' => $action,
            'id' => $id,
            'data' => $data,
        ));

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'X-Sync-Api-Key: ' . $this->api_key(),
            ),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => self::CONNECT_TIMEOUT_MS,
            CURLOPT_TIMEOUT_MS => self::TOTAL_TIMEOUT_MS,
            // server onlinereport pakai SSL self-signed (lihat config/online_report.php)
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ));

        $response = curl_exec($ch);
        $curl_errno = curl_errno($ch);
        $curl_error = curl_error($ch);
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curl_errno !== 0) {
            return array('success' => false, 'http_code' => 0, 'response' => null, 'error' => $curl_error);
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
