<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Antrian perintah lampu dari Billing untuk reader di dalam aplikasi kasir Windows (lib/services/relay) -
// lihat database/migration_relay.sql. Setting box (COM port dll) dan statusnya TIDAK disimpan di database:
// semuanya lokal di aplikasi. Reader mengambil perintah lewat Relay/reader_poll dan melaporkan hasilnya
// lewat Relay/reader_result.
class Relay_model extends CI_Model {

    // perintah yang sudah diambil reader tapi tidak pernah dilaporkan hasilnya (mis. reader ditutup di
    // tengah jalan) dikembalikan ke antrian setelah selama ini - ON/OFF aman diulang (idempoten)
    const SENT_RETRY_SECONDS = 30;

    public function enqueue($relay_number, $action, $source = 'billing') {
        $relay_number = (int) $relay_number;
        if ($relay_number <= 0 || !in_array($action, array('on', 'off'), true)) return false;

        return $this->db->insert('relay_command', array(
            'relay_number' => $relay_number,
            'action' => $action,
            'source' => $source,
            'status' => 'pending',
        ));
    }

    // Ambil perintah yang menunggu untuk reader, sekaligus menandainya "sent".
    public function take_pending($limit = 20) {
        // perintah "sent" yang tidak pernah dilaporkan -> kembalikan ke antrian
        $this->db->query(
            "UPDATE relay_command SET status = 'pending', sent_at = NULL
             WHERE status = 'sent' AND sent_at < (NOW() - INTERVAL " . self::SENT_RETRY_SECONDS . " SECOND)"
        );

        // Hanya perintah TERBARU per relay yang perlu dijalankan - mis. kalau reader sempat mati semalaman, tidak perlu memutar ulang semua
        // on/off yang tertunda, cukup kondisi akhirnya.
        $this->db->query(
            "UPDATE relay_command c
             JOIN (SELECT relay_number, MAX(command_id) AS latest_id FROM relay_command
                   WHERE status = 'pending' GROUP BY relay_number) m
               ON c.relay_number = m.relay_number
             SET c.status = 'done', c.message = 'Digantikan perintah yang lebih baru', c.done_at = NOW()
             WHERE c.status = 'pending' AND c.command_id < m.latest_id"
        );

        $rows = $this->db->where('status', 'pending')
            ->order_by('command_id', 'ASC')
            ->limit((int) $limit)
            ->get('relay_command')->result();
        if (empty($rows)) return array();

        $ids = array();
        $commands = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row->command_id;
            $commands[] = array(
                'command_id' => (int) $row->command_id,
                'relay' => (int) $row->relay_number,
                'action' => $row->action,
            );
        }

        $this->db->set('sent_at', 'NOW()', false);
        $this->db->where_in('command_id', $ids);
        $this->db->where('status', 'pending');
        $this->db->update('relay_command', array('status' => 'sent'));

        return $commands;
    }

    public function save_result($command_id, $ok, $message) {
        $this->db->set('done_at', 'NOW()', false);
        $this->db->where('command_id', (int) $command_id);
        $this->db->where_in('status', array('pending', 'sent'));
        return $this->db->update('relay_command', array(
            'status' => $ok ? 'done' : 'error',
            'message' => $message !== '' ? mb_substr($message, 0, 250) : null,
        ));
    }

    // Relay yang dipakai meja aktif (relay_number > 0, tanpa duplikat), urut nomor relay - dipakai
    // Test Lampu di Developer Setting. Meja dengan relay 0 tidak punya lampu.
    public function get_table_relays() {
        $rows = $this->db->select('t.table_id, t.table_number, t.relay_number, c.category_meja_name')
            ->from('table_active t')
            ->join('category_meja c', 'c.category_meja_id = t.table_category', 'left')
            ->where('t.is_active', 1)
            ->order_by('t.relay_number', 'ASC')
            ->get()->result();

        $relays = array();
        foreach ($rows as $row) {
            $relay = (int) $row->relay_number;
            if ($relay <= 0 || isset($relays[$relay])) continue;
            $relays[$relay] = array(
                'relay' => $relay,
                'table_id' => (int) $row->table_id,
                'table_number' => $row->table_number,
                'category_name' => $row->category_meja_name,
            );
        }
        return array_values($relays);
    }

    // Matikan lampu meja Timer yang waktunya sudah habis - sekali per sesi (dilewati kalau sudah ada
    // perintah OFF untuk relay itu yang dibuat setelah jam habisnya). Dipanggil di setiap reader_poll,
    // jadi lampu tetap mati walau aplikasi kasir sempat ditutup saat timer habis - begitu dibuka lagi
    // (bahkan masih di halaman login), lampunya langsung dimatikan. Sesi/status meja TIDAK diubah.
    public function enqueue_expired_timers() {
        $rows = $this->db->query(
            "SELECT t.relay_number FROM table_active t
             WHERE t.is_active = 1 AND t.table_active = 1 AND t.table_mode = 'Timer'
               AND t.table_end_time IS NOT NULL AND t.table_end_time <= NOW() AND t.relay_number > 0
               AND NOT EXISTS (
                 SELECT 1 FROM relay_command c
                 WHERE c.relay_number = t.relay_number AND c.action = 'off'
                   AND c.created_at >= t.table_end_time
               )"
        )->result();

        foreach ($rows as $row) {
            $this->enqueue($row->relay_number, 'off', 'timer_expired');
        }
        return count($rows);
    }

    // Samakan relay fisik semua meja dengan status meja di DB (table_active) - dipakai Reset Lampu,
    // juga setelah Test Lampu supaya meja yang sedang main lampunya hidup lagi.
    public function enqueue_actual_states($source = 'reset') {
        $rows = $this->db->select('relay_number, table_active')
            ->where('is_active', 1)->where('relay_number >', 0)
            ->order_by('relay_number', 'ASC')
            ->get('table_active')->result();

        foreach ($rows as $row) {
            $this->enqueue($row->relay_number, ((int) $row->table_active) === 1 ? 'on' : 'off', $source);
        }
    }
}
