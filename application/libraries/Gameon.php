<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// client http sederhana untuk memanggil API gameon (server pusat)
class Gameon {

    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('gameon', true);
    }

    private function base_url()
    {
        return rtrim($this->CI->config->item('gameon_base_url', 'gameon'), '/');
    }

    // GET/POST ke {gameon_base_url}/index.php/api/{path}, $body null = GET, $body array = POST JSON
    // return array('success' => bool, 'http_code' => int, 'code' => int|null, 'result' => mixed, 'error' => string|null)
    private function request($path, $body = null)
    {
        // gameon_base_url kosong = sync gameon dimatikan, jangan coba request sama sekali
        if ($this->base_url() === '') {
            return array('success' => false, 'http_code' => 0, 'code' => null, 'result' => null, 'error' => 'gameon belum dikonfigurasi (gameon_base_url kosong)');
        }

        $url = $this->base_url() . '/index.php/api/' . $path;

        $headers = array();
        $options = array(
            'method' => 'GET',
            'timeout' => 5,
            'ignore_errors' => true,
        );

        if ($body !== null) {
            $json = json_encode($body);
            $headers[] = 'Content-Type: application/json';
            $options['method'] = 'POST';
            $options['content'] = $json;
        }
        if (!empty($headers)) {
            $options['header'] = implode("\r\n", $headers);
        }

        $context = stream_context_create(array('http' => $options));
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            $error = error_get_last();
            $message = $error ? $error['message'] : 'Gagal menghubungi gameon';
            return array('success' => false, 'http_code' => 0, 'code' => null, 'result' => null, 'error' => $message);
        }

        $http_code = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $http_code = (int) $matches[1];
        }

        $decoded = json_decode((string) $response, true);
        $code = is_array($decoded) && isset($decoded['code']) ? (int) $decoded['code'] : null;
        $result = is_array($decoded) && array_key_exists('result', $decoded) ? $decoded['result'] : null;

        if ($code !== 200) {
            $message = is_string($result) ? $result : ('HTTP ' . $http_code . ' dari gameon');
            return array('success' => false, 'http_code' => $http_code, 'code' => $code, 'result' => $result, 'error' => $message);
        }

        return array('success' => true, 'http_code' => $http_code, 'code' => $code, 'result' => $result, 'error' => null);
    }

    // GET {gameon_base_url}/index.php/api/latest_customer?limit=...
    public function latest_customer($limit = 1)
    {
        return $this->request('latest_customer?limit=' . (int) $limit);
    }

    // POST {gameon_base_url}/index.php/api/receive_customer - push customer baru ke gameon.
    // $data wajib berisi customer_id & customer_id_number yang SAMA dengan yang baru dibuat di lokal
    public function receive_customer($data)
    {
        return $this->request('receive_customer', $data);
    }

    // Service update_online - push transaksi yang baru terjadi di cabang ke gameon supaya data cabang &
    // gameon tetap sinkron selama cabang online. Untuk sekarang baru menangani top up saldo, lewat
    // endpoint gameon add_customer_saldo (nama service di sisi cabang & nama endpoint di gameon
    // sengaja beda: service ini dirancang jadi satu pintu untuk jenis update lain nantinya juga)
    public function update_online($data)
    {
        return $this->request('add_customer_saldo', $data);
    }

    // POST {gameon_base_url}/index.php/api/check_saldo - tanya ke gameon apakah saldo customer cukup
    // buat dipotong sebesar $amount. Dipakai sebelum potong saldo saat payment - saldo asli sekarang
    // cuma valid di gameon, billing_api tidak lagi jadi source of truth untuk saldo.
    public function check_saldo($customer_id, $amount)
    {
        return $this->request('check_saldo', array('customer_id' => $customer_id, 'amount' => $amount));
    }

}
