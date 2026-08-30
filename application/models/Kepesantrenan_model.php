<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Kepesantrenan_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        $this->load->dbforge();

        // 1. Tabel Rombel Kepesantrenan
        if (!$this->db->table_exists('pesantren_rombel')) {
            $this->dbforge->add_field([
                'id_pesantren_rombel' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_tahun_pelajaran'  => ['type' => 'INT', 'constraint' => 11],
                'nama_rombel'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'id_ptk_wali'         => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'keterangan'          => ['type' => 'TEXT', 'null' => true],
                'status'              => ['type' => 'ENUM("Aktif", "Arsip", "Nonaktif")', 'default' => 'Aktif'],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_pesantren_rombel', true);
            $this->dbforge->add_key('id_tahun_pelajaran');
            $this->dbforge->create_table('pesantren_rombel', true);
        }

        // 2. Tabel Relasi Siswa di Rombel Kepesantrenan
        if (!$this->db->table_exists('pesantren_rombel_siswa')) {
            $this->dbforge->add_field([
                'id_pesantren_rombel_siswa' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pesantren_rombel'       => ['type' => 'INT', 'constraint' => 11],
                'id_siswa'                  => ['type' => 'INT', 'constraint' => 11],
                'created_at'                => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_pesantren_rombel_siswa', true);
            $this->dbforge->add_key(['id_pesantren_rombel', 'id_siswa']);
            $this->dbforge->create_table('pesantren_rombel_siswa', true);
        }

        // 3. Tabel Log Penutupan Semester Pesantren
        if (!$this->db->table_exists('pesantren_tutup_semester_log')) {
            $this->dbforge->add_field([
                'id_log'             => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_tahun_pelajaran' => ['type' => 'INT', 'constraint' => 11],
                'tahun_pelajaran'    => ['type' => 'VARCHAR', 'constraint' => 50],
                'semester'           => ['type' => 'VARCHAR', 'constraint' => 20],
                'total_rombel'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_santri'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'catatan'            => ['type' => 'TEXT', 'null' => true],
                'closed_by'          => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'closed_by_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'closed_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_log', true);
            $this->dbforge->create_table('pesantren_tutup_semester_log', true);
        }
    }

    public function getActiveTahunPelajaran()
    {
        return $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
    }

    public function getRombelAktifList()
    {
        $ta = $this->getActiveTahunPelajaran();
        if (!$ta) {
            return [];
        }

        $this->db->select('pr.*, tp.tahun_pelajaran, tp.semester, wali.nama_ptk AS nama_wali_kelas, (SELECT COUNT(*) FROM pesantren_rombel_siswa prs JOIN siswa s ON s.id_siswa = prs.id_siswa WHERE prs.id_pesantren_rombel = pr.id_pesantren_rombel) AS jumlah_siswa', false);
        $this->db->from('pesantren_rombel pr');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = pr.id_tahun_pelajaran', 'left');
        $this->db->join('ptk wali', 'wali.id_ptk = pr.id_ptk_wali', 'left');
        $this->db->where('pr.status', 'Aktif');
        $this->db->where('pr.id_tahun_pelajaran', $ta->id_tahun_pelajaran);
        $this->db->order_by('pr.nama_rombel', 'ASC');
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->result() : [];
    }

    public function getAllRombel($status = 'Aktif')
    {
        $this->db->select('pr.*, tp.tahun_pelajaran, tp.semester, tp.status AS status_tahun, wali.nama_ptk AS nama_wali_kelas, (SELECT COUNT(*) FROM pesantren_rombel_siswa prs JOIN siswa s ON s.id_siswa = prs.id_siswa WHERE prs.id_pesantren_rombel = pr.id_pesantren_rombel) AS jumlah_siswa', false);
        $this->db->from('pesantren_rombel pr');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = pr.id_tahun_pelajaran', 'left');
        $this->db->join('ptk wali', 'wali.id_ptk = pr.id_ptk_wali', 'left');
        
        if ($status === 'Aktif') {
            $this->db->where('pr.status', 'Aktif');
        } elseif ($status === 'Arsip') {
            $this->db->where('pr.status', 'Arsip');
        } else {
            $this->db->where('pr.status !=', 'Aktif');
        }

        $this->db->order_by('tp.id_tahun_pelajaran', 'DESC');
        $this->db->order_by('pr.nama_rombel', 'ASC');
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->result() : [];
    }

    public function getRombelDetail($id)
    {
        $this->db->select('pr.*, tp.tahun_pelajaran, tp.semester, tp.status AS status_tahun, wali.nama_ptk AS nama_wali_kelas, wali.telepon AS telepon_wali, wali.email AS email_wali, (SELECT COUNT(*) FROM pesantren_rombel_siswa prs JOIN siswa s ON s.id_siswa = prs.id_siswa WHERE prs.id_pesantren_rombel = pr.id_pesantren_rombel) AS jumlah_siswa', false);
        $this->db->from('pesantren_rombel pr');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = pr.id_tahun_pelajaran', 'left');
        $this->db->join('ptk wali', 'wali.id_ptk = pr.id_ptk_wali', 'left');
        $this->db->where('pr.id_pesantren_rombel', (int) $id);
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->row() : null;
    }

    public function getSiswaInRombel($id_pesantren_rombel)
    {
        $this->db->select('s.*, prs.created_at AS tanggal_masuk_rombel');
        $this->db->from('pesantren_rombel_siswa prs');
        $this->db->join('siswa s', 's.id_siswa = prs.id_siswa');
        $this->db->where('prs.id_pesantren_rombel', (int) $id_pesantren_rombel);
        $this->db->order_by('s.nama_siswa', 'ASC');
        return $this->db->get()->result();
    }

    public function getSelectedSiswaIds($id_pesantren_rombel)
    {
        $rows = $this->db->get_where('pesantren_rombel_siswa', ['id_pesantren_rombel' => (int) $id_pesantren_rombel])->result();
        return array_map(function ($r) {
            return (int) $r->id_siswa;
        }, $rows);
    }

    public function getEnrolledSiswaIdsOtherRombel($id_pesantren_rombel, $id_tahun_pelajaran)
    {
        $this->db->select('prs.id_siswa');
        $this->db->from('pesantren_rombel_siswa prs');
        $this->db->join('pesantren_rombel pr', 'pr.id_pesantren_rombel = prs.id_pesantren_rombel');
        $this->db->where('pr.id_tahun_pelajaran', (int) $id_tahun_pelajaran);
        $this->db->where('pr.status', 'Aktif');
        $this->db->where('pr.id_pesantren_rombel !=', (int) $id_pesantren_rombel);
        $rows = $this->db->get()->result();
        return array_map(function ($r) {
            return (int) $r->id_siswa;
        }, $rows);
    }

    public function saveRosterSiswa($id_pesantren_rombel, $siswa_ids)
    {
        $this->db->trans_start();

        // Hapus roster lama
        $this->db->where('id_pesantren_rombel', (int) $id_pesantren_rombel);
        $this->db->delete('pesantren_rombel_siswa');

        // Masukkan roster baru
        if (!empty($siswa_ids) && is_array($siswa_ids)) {
            $insert_data = [];
            $now = date('Y-m-d H:i:s');
            foreach ($siswa_ids as $id_siswa) {
                $insert_data[] = [
                    'id_pesantren_rombel' => (int) $id_pesantren_rombel,
                    'id_siswa'            => (int) $id_siswa,
                    'created_at'          => $now,
                ];
            }
            if (!empty($insert_data)) {
                $this->db->insert_batch('pesantren_rombel_siswa', $insert_data);
            }
        }

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function tutupSemesterPonpes($id_tahun_pelajaran, $catatan = '')
    {
        $ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['id_tahun_pelajaran' => $id_tahun_pelajaran])->row();
        if (!$ta) {
            return ['status' => false, 'message' => 'Tahun pelajaran tidak ditemukan'];
        }

        // Ambil data rekapitulasi sebelum diarsipkan
        $this->db->where('id_tahun_pelajaran', $id_tahun_pelajaran);
        $this->db->where('status', 'Aktif');
        $rombel_aktif = $this->db->get('pesantren_rombel')->result();
        $total_rombel = count($rombel_aktif);

        $total_santri = 0;
        if (!empty($rombel_aktif)) {
            $rombel_ids = array_map(function($r) { return $r->id_pesantren_rombel; }, $rombel_aktif);
            $this->db->where_in('id_pesantren_rombel', $rombel_ids);
            $total_santri = $this->db->count_all_results('pesantren_rombel_siswa');
        }

        $this->db->trans_start();

        // 1. Ubah status rombel pesantren aktif menjadi Arsip
        $this->db->where('id_tahun_pelajaran', $id_tahun_pelajaran);
        $this->db->where('status', 'Aktif');
        $this->db->update('pesantren_rombel', [
            'status'     => 'Arsip',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // 2. Simpan Log Penutupan Semester Ponpes
        $this->db->insert('pesantren_tutup_semester_log', [
            'id_tahun_pelajaran' => $id_tahun_pelajaran,
            'tahun_pelajaran'    => $ta->tahun_pelajaran,
            'semester'           => $ta->semester,
            'total_rombel'       => $total_rombel,
            'total_santri'       => $total_santri,
            'catatan'            => $catatan,
            'closed_by'          => logged('id'),
            'closed_by_name'     => logged('name'),
            'closed_at'          => date('Y-m-d H:i:s'),
        ]);

        $this->db->trans_complete();

        if ($this->db->trans_status()) {
            return [
                'status'       => true,
                'total_rombel' => $total_rombel,
                'total_santri' => $total_santri,
                'message'      => "Semester Ponpes {$ta->tahun_pelajaran} ({$ta->semester}) berhasil ditutup. Sebanyak {$total_rombel} rombel ({$total_santri} santri) telah diarsipkan."
            ];
        }

        return ['status' => false, 'message' => 'Terjadi kesalahan sistem saat menutup semester ponpes.'];
    }

    public function getRiwayatArsipLog()
    {
        $this->db->order_by('id_log', 'DESC');
        return $this->db->get('pesantren_tutup_semester_log')->result();
    }
}
