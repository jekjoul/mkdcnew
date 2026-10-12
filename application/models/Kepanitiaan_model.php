<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Kepanitiaan_model extends MY_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        $this->load->dbforge();

        // 1. Tabel Kepanitiaan Utama
        if (!$this->db->table_exists('kepanitiaan')) {
            $this->dbforge->add_field([
                'id_kepanitiaan' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true
                ],
                'id_tahun_pelajaran' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'id_lembaga' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'null' => true
                ],
                'nama_kepanitiaan' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255
                ],
                'kategori' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50,
                    'default' => 'umum' // 'ujian', 'kokurikuler', 'ekstrakurikuler', 'umum'
                ],
                'sub_jenis_ujian' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50,
                    'null' => true // 'sts', 'sas', 'asesmen_madrasah', 'anbk', 'lainnya'
                ],
                'deskripsi' => [
                    'type' => 'TEXT',
                    'null' => true
                ],
                'tanggal_mulai' => [
                    'type' => 'DATE',
                    'null' => true
                ],
                'tanggal_selesai' => [
                    'type' => 'DATE',
                    'null' => true
                ],
                'id_surat_keluar' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'null' => true
                ],
                'no_sk_manual' => [
                    'type' => 'VARCHAR',
                    'constraint' => 150,
                    'null' => true
                ],
                'file_sk_manual' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true
                ],
                'status' => [
                    'type' => 'VARCHAR',
                    'constraint' => 20,
                    'default' => 'Berjalan' // 'Draft', 'Berjalan', 'Selesai'
                ],
                'created_by' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'null' => true
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
            ]);
            $this->dbforge->add_key('id_kepanitiaan', true);
            $this->dbforge->add_key('id_tahun_pelajaran');
            $this->dbforge->create_table('kepanitiaan', true);
        }

        // 2. Tabel Anggota Kepanitiaan
        if (!$this->db->table_exists('kepanitiaan_anggota')) {
            $this->dbforge->add_field([
                'id_kepanitiaan_anggota' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true
                ],
                'id_kepanitiaan' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'id_ptk' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'jabatan' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'default' => 'Anggota'
                ],
                'keterangan' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
            ]);
            $this->dbforge->add_key('id_kepanitiaan_anggota', true);
            $this->dbforge->add_key('id_kepanitiaan');
            $this->dbforge->add_key('id_ptk');
            $this->dbforge->create_table('kepanitiaan_anggota', true);
        }

        // 3. Tabel Relasi Kegiatan (Kokurikuler / Ekstrakurikuler)
        if (!$this->db->table_exists('kepanitiaan_kegiatan_relasi')) {
            $this->dbforge->add_field([
                'id_relasi' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true
                ],
                'id_kepanitiaan' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'tipe_kegiatan' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50 // 'kokurikuler', 'ekstrakurikuler'
                ],
                'id_kegiatan' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
            ]);
            $this->dbforge->add_key('id_relasi', true);
            $this->dbforge->add_key('id_kepanitiaan');
            $this->dbforge->create_table('kepanitiaan_kegiatan_relasi', true);
        }

        // 4. Tabel Master Jenis Instrumen Dokumen
        if (!$this->db->table_exists('kepanitiaan_jenis_dokumen')) {
            $this->dbforge->add_field([
                'id_jenis_dokumen' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true
                ],
                'nama_jenis_dokumen' => [
                    'type' => 'VARCHAR',
                    'constraint' => 150
                ],
                'is_custom' => [
                    'type' => 'TINYINT',
                    'constraint' => 1,
                    'default' => 0
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
            ]);
            $this->dbforge->add_key('id_jenis_dokumen', true);
            $this->dbforge->create_table('kepanitiaan_jenis_dokumen', true);

            // Seed default jenis dokumen
            $default_docs = [
                'SK Kepanitiaan',
                'Panduan & Juknis Kegiatan',
                'Jadwal Pelaksanaan Kegiatan',
                'Tata Tertib',
                'Daftar Hadir Panitia',
                'Daftar Hadir Peserta / Pengawas',
                'Berita Acara Kegiatan',
                'Dokumentasi Foto & Video Kegiatan',
                'Notulen Rapat Koordinasi',
                'Laporan Pertanggungjawaban (LPJ)'
            ];
            foreach ($default_docs as $doc) {
                $this->db->insert('kepanitiaan_jenis_dokumen', [
                    'nama_jenis_dokumen' => $doc,
                    'is_custom' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }

        // 5. Tabel Dokumen / Berkas Pemenuhan Instrumen
        if (!$this->db->table_exists('kepanitiaan_dokumen')) {
            $this->dbforge->add_field([
                'id_kepanitiaan_dokumen' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true
                ],
                'id_kepanitiaan' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'id_jenis_dokumen' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'nama_dokumen' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255
                ],
                'file_dokumen' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255
                ],
                'keterangan' => [
                    'type' => 'TEXT',
                    'null' => true
                ],
                'uploaded_by' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'null' => true
                ],
                'uploaded_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
            ]);
            $this->dbforge->add_key('id_kepanitiaan_dokumen', true);
            $this->dbforge->add_key('id_kepanitiaan');
            $this->dbforge->create_table('kepanitiaan_dokumen', true);
        }

        // 6. Tabel Target Instrumen Dokumen yang Wajib Diunggah
        if (!$this->db->table_exists('kepanitiaan_target_dokumen')) {
            $this->dbforge->add_field([
                'id_target' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true
                ],
                'id_kepanitiaan' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'id_jenis_dokumen' => [
                    'type' => 'INT',
                    'constraint' => 11
                ],
                'urutan' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'default' => 0
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true
                ],
            ]);
            $this->dbforge->add_key('id_target', true);
            $this->dbforge->add_key('id_kepanitiaan');
            $this->dbforge->create_table('kepanitiaan_target_dokumen', true);
        } else {
            if (!$this->db->field_exists('urutan', 'kepanitiaan_target_dokumen')) {
                $this->load->dbforge();
                $this->dbforge->add_column('kepanitiaan_target_dokumen', [
                    'urutan' => [
                        'type' => 'INT',
                        'constraint' => 11,
                        'default' => 0,
                        'after' => 'id_jenis_dokumen'
                    ]
                ]);
            }
        }
    }

    public function get_all($filters = [])
    {
        $this->db->select('k.*, tp.tahun_pelajaran, tp.semester, tp.status as tp_status, l.nama_lembaga, l.nama_lembaga_singkat,
            sk.nomor_surat as sk_nomor_surat, sk.perihal as sk_perihal, sk.tanggal_surat as sk_tanggal, sk.file_dokumen_basah as sk_file,
            (SELECT COUNT(*) FROM kepanitiaan_anggota ka WHERE ka.id_kepanitiaan = k.id_kepanitiaan) as total_anggota,
            (SELECT p_ketua.nama_ptk FROM kepanitiaan_anggota ka_ketua JOIN ptk p_ketua ON p_ketua.id_ptk = ka_ketua.id_ptk WHERE ka_ketua.id_kepanitiaan = k.id_kepanitiaan AND (LOWER(ka_ketua.jabatan) LIKE "%ketua%" OR ka_ketua.jabatan = "Ketua") ORDER BY ka_ketua.id_kepanitiaan_anggota ASC LIMIT 1) as nama_ketua,
            (SELECT COUNT(*) FROM kepanitiaan_dokumen kd WHERE kd.id_kepanitiaan = k.id_kepanitiaan) as total_dokumen,
            (SELECT COUNT(*) FROM kepanitiaan_target_dokumen ktd WHERE ktd.id_kepanitiaan = k.id_kepanitiaan) as total_target,
            (SELECT COUNT(DISTINCT kd.id_jenis_dokumen) FROM kepanitiaan_dokumen kd 
                JOIN kepanitiaan_target_dokumen ktd ON ktd.id_kepanitiaan = kd.id_kepanitiaan AND ktd.id_jenis_dokumen = kd.id_jenis_dokumen 
                WHERE kd.id_kepanitiaan = k.id_kepanitiaan) as target_terpenuhi');
        $this->db->from('kepanitiaan k');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = k.id_tahun_pelajaran', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = k.id_lembaga', 'left');
        $this->db->join('surat_keluar sk', 'sk.id_surat_keluar = k.id_surat_keluar', 'left');

        if (!empty($filters['id_ptk'])) {
            $this->db->join('kepanitiaan_anggota ka_filter', 'ka_filter.id_kepanitiaan = k.id_kepanitiaan');
            $this->db->where('ka_filter.id_ptk', (int) $filters['id_ptk']);
            $this->db->select('ka_filter.jabatan as jabatan_saya, ka_filter.keterangan as keterangan_saya');
        }

        if (!empty($filters['kategori'])) {
            $this->db->where('k.kategori', $filters['kategori']);
        }
        if (!empty($filters['id_tahun_pelajaran'])) {
            $this->db->where('k.id_tahun_pelajaran', $filters['id_tahun_pelajaran']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('k.status', $filters['status']);
        }

        // Sorting dari yang terbaru ke terlama berdasarkan tahun pelajaran, tanggal, dan ID
        $this->db->order_by('tp.id_tahun_pelajaran', 'DESC');
        $this->db->order_by('k.tanggal_mulai', 'DESC');
        $this->db->order_by('k.id_kepanitiaan', 'DESC');
        $rows = $this->db->get()->result();

        $today = date('Y-m-d');

        // Otomatis sinkronisasi di DB: jika tanggal_selesai sudah lewat dan bukan Draft, set status Selesai
        $this->db->where('tanggal_selesai <', $today);
        $this->db->where('tanggal_selesai IS NOT NULL', null, false);
        $this->db->where('tanggal_selesai !=', '0000-00-00');
        $this->db->where('LOWER(status) !=', 'draft');
        $this->db->where('LOWER(status) !=', 'selesai');
        $this->db->update('kepanitiaan', ['status' => 'Selesai']);

        foreach ($rows as $r) {
            $total_t = (int) $r->total_target;
            $terpenuhi = (int) $r->target_terpenuhi;
            if ($total_t > 0) {
                $r->persen_dokumen = round(($terpenuhi / $total_t) * 100);
            } else {
                $r->persen_dokumen = ((int)$r->total_dokumen > 0) ? 100 : 0;
            }

            // Status keaktifan kepanitiaan berdasarkan tahun pelajaran:
            // Jika tahun pelajaran yang sedang aktif maka statusnya tetap AKTIF (Kepanitiaan Aktif)
            $r->is_aktif_tp = (strcasecmp((string)$r->tp_status, 'Aktif') === 0);
            $r->status_keaktifan = $r->is_aktif_tp ? 'Aktif' : 'Tidak Aktif';

            // Aturan Waktu: Jika tanggal kepanitiaan sudah melewati akhir waktunya,
            // status pelaksanaan kepanitiaan menjadi 'Selesai',
            // namun jika masih di semester yang sama (is_aktif_tp == true), status kepanitiaan TETAP AKTIF di tab aktif.
            $is_lewat_waktu = (!empty($r->tanggal_selesai) && $r->tanggal_selesai !== '0000-00-00' && $r->tanggal_selesai < $today);
            if ($is_lewat_waktu && strcasecmp((string)$r->status, 'Draft') !== 0) {
                $r->status = 'Selesai';
            }
        }

        return $rows;
    }

    public function get_target_dokumen_ids($id_kepanitiaan)
    {
        $this->db->order_by('urutan', 'ASC');
        $this->db->order_by('id_target', 'ASC');
        $rows = $this->db->get_where('kepanitiaan_target_dokumen', ['id_kepanitiaan' => (int) $id_kepanitiaan])->result();
        return array_map(function($r) {
            return (int) $r->id_jenis_dokumen;
        }, $rows);
    }

    public function get_target_dokumen_status($id_kepanitiaan)
    {
        $id_kepanitiaan = (int) $id_kepanitiaan;
        
        $this->db->select('jd.id_jenis_dokumen, jd.nama_jenis_dokumen, ktd.urutan,
            (SELECT COUNT(*) FROM kepanitiaan_dokumen kd WHERE kd.id_kepanitiaan = ' . $id_kepanitiaan . ' AND kd.id_jenis_dokumen = jd.id_jenis_dokumen) as total_file,
            (SELECT kd2.file_dokumen FROM kepanitiaan_dokumen kd2 WHERE kd2.id_kepanitiaan = ' . $id_kepanitiaan . ' AND kd2.id_jenis_dokumen = jd.id_jenis_dokumen ORDER BY kd2.id_kepanitiaan_dokumen DESC LIMIT 1) as latest_file,
            (SELECT kd3.nama_dokumen FROM kepanitiaan_dokumen kd3 WHERE kd3.id_kepanitiaan = ' . $id_kepanitiaan . ' AND kd3.id_jenis_dokumen = jd.id_jenis_dokumen ORDER BY kd3.id_kepanitiaan_dokumen DESC LIMIT 1) as latest_file_name,
            (SELECT kd4.uploaded_at FROM kepanitiaan_dokumen kd4 WHERE kd4.id_kepanitiaan = ' . $id_kepanitiaan . ' AND kd4.id_jenis_dokumen = jd.id_jenis_dokumen ORDER BY kd4.id_kepanitiaan_dokumen DESC LIMIT 1) as latest_uploaded_at');
        $this->db->from('kepanitiaan_target_dokumen ktd');
        $this->db->join('kepanitiaan_jenis_dokumen jd', 'jd.id_jenis_dokumen = ktd.id_jenis_dokumen');
        $this->db->where('ktd.id_kepanitiaan', $id_kepanitiaan);
        $this->db->order_by('ktd.urutan', 'ASC');
        $this->db->order_by('jd.nama_jenis_dokumen', 'ASC');
        
        $rows = $this->db->get()->result();
        foreach ($rows as $r) {
            $r->is_uploaded = ((int)$r->total_file > 0);
        }
        return $rows;
    }

    public function simpan_target_dokumen($id_kepanitiaan, $target_ids = [])
    {
        $id_kepanitiaan = (int) $id_kepanitiaan;
        $this->db->delete('kepanitiaan_target_dokumen', ['id_kepanitiaan' => $id_kepanitiaan]);

        if (!empty($target_ids) && is_array($target_ids)) {
            $batch = [];
            $urutan = 1;
            foreach ($target_ids as $jid) {
                $batch[] = [
                    'id_kepanitiaan' => $id_kepanitiaan,
                    'id_jenis_dokumen' => (int) $jid,
                    'urutan' => $urutan++,
                    'created_at' => date('Y-m-d H:i:s')
                ];
            }
            if (!empty($batch)) {
                $this->db->insert_batch('kepanitiaan_target_dokumen', $batch);
            }
        }
    }

    public function get_by_id($id)
    {
        $this->db->select('k.*, tp.tahun_pelajaran, tp.semester, tp.status as tp_status, tp.kurikulum, l.nama_lembaga, l.nama_lembaga_singkat,
            sk.nomor_surat as sk_nomor_surat, sk.perihal as sk_perihal, sk.tanggal_surat as sk_tanggal, sk.file_dokumen_basah as sk_file, sk.tipe_ttd as sk_tipe_ttd');
        $this->db->from('kepanitiaan k');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = k.id_tahun_pelajaran', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = k.id_lembaga', 'left');
        $this->db->join('surat_keluar sk', 'sk.id_surat_keluar = k.id_surat_keluar', 'left');
        $this->db->where('k.id_kepanitiaan', (int) $id);
        $row = $this->db->get()->row();

        if ($row) {
            $row->is_aktif_tp = (strcasecmp((string)$row->tp_status, 'Aktif') === 0);
            $row->status_keaktifan = $row->is_aktif_tp ? 'Aktif' : 'Tidak Aktif';

            $today = date('Y-m-d');
            $is_lewat_waktu = (!empty($row->tanggal_selesai) && $row->tanggal_selesai !== '0000-00-00' && $row->tanggal_selesai < $today);
            if ($is_lewat_waktu && strcasecmp((string)$row->status, 'Draft') !== 0) {
                $row->status = 'Selesai';
            }
        }

        return $row;
    }

    public function get_anggota($id_kepanitiaan)
    {
        $this->db->select('ka.*, p.nama_ptk, p.gelar_depan, p.gelar_belakang, p.niy, p.nik, p.foto, p.telepon');
        $this->db->from('kepanitiaan_anggota ka');
        $this->db->join('ptk p', 'p.id_ptk = ka.id_ptk');
        $this->db->where('ka.id_kepanitiaan', (int) $id_kepanitiaan);
        $this->db->order_by("FIELD(ka.jabatan, 'Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Seksi Acara', 'Seksi Naskah & Soal', 'Seksi Perlengkapan', 'Seksi Konsumsi', 'Pengawas Ruang', 'Proktor', 'Teknisi', 'Anggota')");
        $this->db->order_by('p.nama_ptk', 'ASC');
        return $this->db->get()->result();
    }

    public function get_kegiatan_relasi($id_kepanitiaan)
    {
        $relasi = $this->db->get_where('kepanitiaan_kegiatan_relasi', ['id_kepanitiaan' => (int) $id_kepanitiaan])->result();
        $items = [];
        foreach ($relasi as $r) {
            if ($r->tipe_kegiatan === 'kokurikuler') {
                $koku = $this->db->select('k.*, tp.tahun_pelajaran, tp.semester, pj.nama_ptk as nama_penanggung_jawab')
                    ->from('kokurikuler k')
                    ->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = k.id_tahun_pelajaran', 'left')
                    ->join('ptk pj', 'pj.id_ptk = k.id_ptk_penanggung_jawab', 'left')
                    ->where('k.id_kokurikuler', $r->id_kegiatan)
                    ->get()->row();
                if ($koku) {
                    $koku->tipe_label = 'Kokurikuler (Projek / P5)';
                    $koku->tipe_relasi = 'kokurikuler';
                    $koku->id_relasi = $r->id_relasi;
                    $items[] = $koku;
                }
            } elseif ($r->tipe_kegiatan === 'ekstrakurikuler') {
                $ekskul = $this->db->select('e.*, tp.tahun_pelajaran, tp.semester')
                    ->from('ekstrakurikuler e')
                    ->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = e.id_tahun_pelajaran', 'left')
                    ->where('e.id_ekskul', $r->id_kegiatan)
                    ->get()->row();
                if ($ekskul) {
                    $ekskul->tipe_label = 'Ekstrakurikuler';
                    $ekskul->tipe_relasi = 'ekstrakurikuler';
                    $ekskul->id_relasi = $r->id_relasi;
                    $items[] = $ekskul;
                }
            }
        }
        return $items;
    }

    public function get_dokumen($id_kepanitiaan)
    {
        $this->db->select('kd.*, jd.nama_jenis_dokumen, u.name as nama_pengunggah');
        $this->db->from('kepanitiaan_dokumen kd');
        $this->db->join('kepanitiaan_jenis_dokumen jd', 'jd.id_jenis_dokumen = kd.id_jenis_dokumen', 'left');
        $this->db->join('users u', 'u.id = kd.uploaded_by', 'left');
        $this->db->where('kd.id_kepanitiaan', (int) $id_kepanitiaan);
        $this->db->order_by('kd.id_kepanitiaan_dokumen', 'DESC');
        return $this->db->get()->result();
    }

    public function get_jenis_dokumen_list()
    {
        return $this->db->order_by('nama_jenis_dokumen', 'ASC')->get('kepanitiaan_jenis_dokumen')->result();
    }

    /**
     * Integrasi Cerdas Instrumen Kisi-Kisi & Soal Ujian
     * Mengambil data pemenuhan berkas dari perangkat_pembelajaran langsung berdasarkan TP dan jenis ujian
     * Dapat difilter berdasarkan lembaga naungan (misal SMP: VII, VIII, IX atau SMA: X, XI, XII)
     */
    public function get_instrumen_ujian($id_tahun_pelajaran, $sub_jenis_ujian = 'sts', $id_lembaga = null)
    {
        $this->db->select('pm.id_pembelajaran_mapel, pm.id_ptk, pm.id_mapel, p.id_tahun_pelajaran, p.id_tingkat_sekolah, p.id_rombel,
            ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang, ptk.telepon,
            m.nama_mapel, m.mapel_singkat,
            r.nama_rombel, t.nama_tingkat, t.tingkat_angka,
            l.id_lembaga, l.nama_lembaga, l.nama_lembaga_singkat,
            pp.id_perangkat, pp.file_kisi_sts, pp.kisi_sts_drive_file_id, pp.file_soal_sts, pp.soal_sts_drive_file_id, pp.file_kisi_sas, pp.kisi_sas_drive_file_id, pp.file_soal_sas, pp.soal_sas_drive_file_id');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('perangkat_pembelajaran pp', 'pp.id_tahun_pelajaran = p.id_tahun_pelajaran AND pp.id_tingkat_sekolah = p.id_tingkat_sekolah AND pp.id_mapel = pm.id_mapel', 'left');
        $this->db->where('p.id_tahun_pelajaran', (int) $id_tahun_pelajaran);
        $this->db->where('p.status', 'Aktif');

        if (!empty($id_lembaga)) {
            $this->db->where('p.id_lembaga', (int) $id_lembaga);
        }

        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');

        $query = $this->db->get();
        $rows = $query->result();

        // Tambahkan status kelengkapan sesuai sub_jenis_ujian
        foreach ($rows as $row) {
            if ($sub_jenis_ujian === 'sas') {
                $row->file_kisi = $row->file_kisi_sas;
                $row->file_soal = $row->file_soal_sas;
                $row->kisi_drive_file_id = $row->kisi_sas_drive_file_id;
                $row->soal_drive_file_id = $row->soal_sas_drive_file_id;
            } else {
                // Default ke sts
                $row->file_kisi = $row->file_kisi_sts;
                $row->file_soal = $row->file_soal_sts;
                $row->kisi_drive_file_id = $row->kisi_sts_drive_file_id;
                $row->soal_drive_file_id = $row->soal_sts_drive_file_id;
            }
            $row->has_kisi = !empty($row->file_kisi) || !empty($row->kisi_drive_file_id);
            $row->has_soal = !empty($row->file_soal) || !empty($row->soal_drive_file_id);
            $row->is_lengkap = ($row->has_kisi && $row->has_soal);
        }

        return $rows;
    }

    /**
     * Mengambil riwayat komprehensif Tugas Tambahan, Kepanitiaan, Pembina, dan Wali Kelas untuk seorang PTK
     */
    public function get_riwayat_tugas_ptk($id_ptk)
    {
        $items = [];
        $id_ptk = (int) $id_ptk;

        // Helper untuk menghitung nilai pengurutan tahun pelajaran / periode (terbaru bernilai lebih besar)
        $parse_sort_key = function($tp_str = '', $semester_str = '', $date_ref = '') {
            $year = 0;
            $sem = 1;

            if (!empty($tp_str)) {
                if (preg_match('/(20\d{2})/', $tp_str, $matches)) {
                    $year = (int)$matches[1];
                }
            }

            if (!empty($semester_str)) {
                if (stripos($semester_str, 'genap') !== false) {
                    $sem = 2;
                } elseif (stripos($semester_str, 'ganjil') !== false) {
                    $sem = 1;
                }
            } elseif (!empty($tp_str)) {
                if (stripos($tp_str, 'genap') !== false) {
                    $sem = 2;
                }
            }

            if ($year === 0 && !empty($date_ref) && $date_ref !== '-' && strtotime($date_ref)) {
                $y = (int)date('Y', strtotime($date_ref));
                $m = (int)date('n', strtotime($date_ref));
                if ($m >= 7) {
                    $year = $y;
                    $sem = 1;
                } else {
                    $year = $y - 1;
                    $sem = 2;
                }
            }

            return ($year * 10) + $sem;
        };

        // 1. Tugas Tambahan Struktural / Non-Struktural (tugas_tambahan_ptk)
        if ($this->db->table_exists('tugas_tambahan_ptk')) {
            $this->db->select('t.*, m.nama as nama_tugas, m.jenis as jenis_tugas');
            $this->db->from('tugas_tambahan_ptk t');
            $this->db->join('master_tugas_tambahan m', 'm.id = t.id_tugas_tambahan');
            $this->db->where('t.id_ptk', $id_ptk);
            $tt_rows = $this->db->get()->result();

            foreach ($tt_rows as $tt) {
                $periode = '';
                if (!empty($tt->tmt)) {
                    $periode = date('d/m/Y', strtotime($tt->tmt));
                    if (!empty($tt->tst)) {
                        $periode .= ' s/d ' . date('d/m/Y', strtotime($tt->tst));
                    } else {
                        $periode .= ' s/d Sekarang';
                    }
                }

                $items[] = (object) [
                    'kategori' => 'Tugas Tambahan Struktural',
                    'badge_class' => 'bg-primary-100 text-primary-600',
                    'icon' => 'solar:user-id-linear',
                    'jabatan' => $tt->nama_tugas,
                    'nama_kegiatan' => 'Penugasan: ' . $tt->nama_tugas . (!empty($tt->jenis_tugas) ? ' (' . $tt->jenis_tugas . ')' : ''),
                    'tahun_pelajaran' => $periode ?: '-',
                    'nomor_sk' => $tt->no_sk ?: '-',
                    'tanggal_sk' => $tt->tgl_sk ? date('d-m-Y', strtotime($tt->tgl_sk)) : '-',
                    'file_sk' => null,
                    'link_url' => url('tugas_tambahan_ptk'),
                    'detail_text' => 'Lihat di Master Tugas Tambahan',
                    'sort_key' => $parse_sort_key($periode, '', !empty($tt->tmt) ? $tt->tmt : $tt->tgl_sk)
                ];
            }
        }

        // 2. Kepanitiaan Kegiatan (kepanitiaan_anggota join kepanitiaan)
        if ($this->db->table_exists('kepanitiaan_anggota') && $this->db->table_exists('kepanitiaan')) {
            $this->db->select('ka.*, k.nama_kepanitiaan, k.kategori as kategori_panitia, k.status as status_panitia,
                k.tanggal_mulai, k.tanggal_selesai, k.no_sk_manual, k.file_sk_manual, k.id_surat_keluar,
                tp.tahun_pelajaran, tp.semester,
                sk.nomor_surat as sk_nomor_surat, sk.tanggal_surat as sk_tanggal, sk.file_dokumen_basah as sk_file');
            $this->db->from('kepanitiaan_anggota ka');
            $this->db->join('kepanitiaan k', 'k.id_kepanitiaan = ka.id_kepanitiaan');
            $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = k.id_tahun_pelajaran', 'left');
            $this->db->join('surat_keluar sk', 'sk.id_surat_keluar = k.id_surat_keluar', 'left');
            $this->db->where('ka.id_ptk', $id_ptk);
            $panitia_rows = $this->db->get()->result();

            foreach ($panitia_rows as $pnt) {
                $no_sk = !empty($pnt->sk_nomor_surat) ? $pnt->sk_nomor_surat : (!empty($pnt->no_sk_manual) ? $pnt->no_sk_manual : '-');
                $tgl_sk = !empty($pnt->sk_tanggal) ? date('d-m-Y', strtotime($pnt->sk_tanggal)) : '-';
                $file_sk = null;

                if (!empty($pnt->sk_file)) {
                    $file_sk = url('uploads/dokumen_basah/' . $pnt->sk_file);
                } elseif (!empty($pnt->file_sk_manual)) {
                    $file_sk = url('uploads/kepanitiaan_sk/' . $pnt->file_sk_manual);
                }

                $badge = 'bg-info-100 text-info-600';
                if ($pnt->kategori_panitia === 'ujian') {
                    $badge = 'bg-purple-100 text-purple-600';
                } elseif ($pnt->kategori_panitia === 'kokurikuler') {
                    $badge = 'bg-success-100 text-success-600';
                } elseif ($pnt->kategori_panitia === 'ekstrakurikuler') {
                    $badge = 'bg-warning-100 text-warning-600';
                }

                $tp_str = (!empty($pnt->tahun_pelajaran)) ? $pnt->tahun_pelajaran . ' (' . ($pnt->semester ?: '-') . ')' : '-';

                $items[] = (object) [
                    'kategori' => 'Kepanitiaan (' . ucfirst($pnt->kategori_panitia) . ')',
                    'badge_class' => $badge,
                    'icon' => 'solar:users-group-two-rounded-linear',
                    'jabatan' => $pnt->jabatan ?: 'Anggota',
                    'nama_kegiatan' => $pnt->nama_kepanitiaan,
                    'tahun_pelajaran' => $tp_str,
                    'nomor_sk' => $no_sk,
                    'tanggal_sk' => $tgl_sk,
                    'file_sk' => $file_sk,
                    'link_url' => url('kepanitiaan/detail/' . $pnt->id_kepanitiaan),
                    'detail_text' => 'Buka Detail Kepanitiaan',
                    'sort_key' => $parse_sort_key($pnt->tahun_pelajaran, $pnt->semester, $pnt->tanggal_mulai)
                ];
            }
        }

        // 3. Pembina / Penanggung Jawab Kokurikuler
        if ($this->db->table_exists('kokurikuler')) {
            $this->db->select('k.*, tp.tahun_pelajaran, tp.semester');
            $this->db->from('kokurikuler k');
            $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = k.id_tahun_pelajaran', 'left');
            $koku_rows = $this->db->get()->result();

            foreach ($koku_rows as $koku) {
                $is_pj = ((int)$koku->id_ptk_penanggung_jawab === $id_ptk);
                $is_pembimbing = false;
                if (!empty($koku->id_ptk_pembimbing)) {
                    $pemb_arr = json_decode($koku->id_ptk_pembimbing, true);
                    if (is_array($pemb_arr) && in_array($id_ptk, $pemb_arr, true)) {
                        $is_pembimbing = true;
                    }
                }

                if ($is_pj || $is_pembimbing) {
                    $jab = $is_pj ? 'Penanggung Jawab' : 'Guru Pembimbing';
                    $tp_str = (!empty($koku->tahun_pelajaran)) ? $koku->tahun_pelajaran . ' (' . ($koku->semester ?: '-') . ')' : '-';

                    $items[] = (object) [
                        'kategori' => 'Kokurikuler (P5)',
                        'badge_class' => 'bg-emerald-100 text-emerald-600',
                        'icon' => 'solar:medal-ribbons-star-bold',
                        'jabatan' => $jab,
                        'nama_kegiatan' => $koku->nama_kokurikuler,
                        'tahun_pelajaran' => $tp_str,
                        'nomor_sk' => '-',
                        'tanggal_sk' => '-',
                        'file_sk' => null,
                        'link_url' => url('kokurikuler/detail/' . $koku->id_kokurikuler),
                        'detail_text' => 'Buka Projek Kokurikuler',
                        'sort_key' => $parse_sort_key($koku->tahun_pelajaran, $koku->semester, '')
                    ];
                }
            }
        }

        // 4. Pembina Ekstrakurikuler
        if ($this->db->table_exists('ekstrakurikuler')) {
            $this->db->select('e.*, tp.tahun_pelajaran, tp.semester');
            $this->db->from('ekstrakurikuler e');
            $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = e.id_tahun_pelajaran', 'left');
            $ekskul_rows = $this->db->get()->result();

            foreach ($ekskul_rows as $eks) {
                $is_pembina = false;
                if (!empty($eks->id_ptk_pembina)) {
                    if ((int)$eks->id_ptk_pembina === $id_ptk) {
                        $is_pembina = true;
                    } else {
                        $pemb_arr = json_decode($eks->id_ptk_pembina, true);
                        if (is_array($pemb_arr) && in_array($id_ptk, $pemb_arr, true)) {
                            $is_pembina = true;
                        }
                    }
                }

                if ($is_pembina) {
                    $tp_str = (!empty($eks->tahun_pelajaran)) ? $eks->tahun_pelajaran . ' (' . ($eks->semester ?: '-') . ')' : '-';

                    $items[] = (object) [
                        'kategori' => 'Ekstrakurikuler',
                        'badge_class' => 'bg-warning-100 text-warning-700',
                        'icon' => 'solar:dialog-linear',
                        'jabatan' => 'Pembina Ekskul',
                        'nama_kegiatan' => $eks->nama_ekskul,
                        'tahun_pelajaran' => $tp_str,
                        'nomor_sk' => '-',
                        'tanggal_sk' => '-',
                        'file_sk' => null,
                        'link_url' => url('ekstrakurikuler/detail/' . $eks->id_ekskul),
                        'detail_text' => 'Buka Detail Ekskul',
                        'sort_key' => $parse_sort_key($eks->tahun_pelajaran, $eks->semester, '')
                    ];
                }
            }
        }

        // 5. Wali Kelas (pembelajaran)
        if ($this->db->table_exists('pembelajaran')) {
            $this->db->select('p.*, tp.tahun_pelajaran, tp.semester, r.nama_rombel, t.nama_tingkat');
            $this->db->from('pembelajaran p');
            $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran', 'left');
            $this->db->join('rombel r', 'r.id_rombel = p.id_rombel', 'left');
            $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
            $this->db->where('p.id_ptk_wali', $id_ptk);
            $wali_rows = $this->db->get()->result();

            foreach ($wali_rows as $wl) {
                $tp_str = (!empty($wl->tahun_pelajaran)) ? $wl->tahun_pelajaran . ' (' . ($wl->semester ?: '-') . ')' : '-';

                $items[] = (object) [
                    'kategori' => 'Wali Kelas',
                    'badge_class' => 'bg-cyan-100 text-cyan-700',
                    'icon' => 'solar:diploma-verified-bold',
                    'jabatan' => 'Wali Kelas',
                    'nama_kegiatan' => 'Kelas ' . ($wl->nama_tingkat ?: '') . ' - ' . ($wl->nama_rombel ?: ''),
                    'tahun_pelajaran' => $tp_str,
                    'nomor_sk' => '-',
                    'tanggal_sk' => '-',
                    'file_sk' => null,
                    'link_url' => url('pembelajaran/view/' . $wl->id_pembelajaran),
                    'detail_text' => 'Buka Rombel',
                    'sort_key' => $parse_sort_key($wl->tahun_pelajaran, $wl->semester, '')
                ];
            }
        }

        // Urutkan berdasarkan tahun pelajaran / periode terbaru ke terlama (DESC)
        if (!empty($items)) {
            usort($items, function($a, $b) {
                $keyA = isset($a->sort_key) ? (int)$a->sort_key : 0;
                $keyB = isset($b->sort_key) ? (int)$b->sort_key : 0;
                if ($keyA === $keyB) {
                    return strcmp($a->nama_kegiatan, $b->nama_kegiatan);
                }
                return ($keyA < $keyB) ? 1 : -1;
            });
        }

        return $items;
    }

    /**
     * Mengambil rekapitulasi nilai asesmen per mata pelajaran untuk tahun pelajaran kepanitiaan
     * Persentase keterisian HANYA menghitung nilai ATS (nilai_psts) sesuai instruksi.
     */
    public function get_rekap_nilai_asesmen($id_tahun_pelajaran, $sub_jenis_ujian = 'sts', $id_lembaga = null)
    {
        $id_tahun_pelajaran = (int) $id_tahun_pelajaran;

        $this->db->select("pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel, pm.id_ptk,
            m.nama_mapel,
            r.nama_rombel,
            t.nama_tingkat, t.tingkat_angka,
            l.id_lembaga, l.nama_lembaga, l.nama_lembaga_singkat,
            ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang,
            COUNT(DISTINCT ps.peserta_didik_id) as total_siswa,
            COUNT(DISTINCT CASE WHEN ns.nilai_psts IS NOT NULL AND TRIM(ns.nilai_psts) != '' THEN ns.id_siswa END) as terisi_ats,
            COUNT(DISTINCT CASE WHEN ns.nilai_psas IS NOT NULL AND TRIM(ns.nilai_psas) != '' THEN ns.id_siswa END) as terisi_sas,
            AVG(CASE WHEN ns.nilai_psts IS NOT NULL AND TRIM(ns.nilai_psts) != '' THEN CAST(ns.nilai_psts AS DECIMAL(5,2)) END) as avg_ats,
            AVG(CASE WHEN ns.nilai_psas IS NOT NULL AND TRIM(ns.nilai_psas) != '' THEN CAST(ns.nilai_psas AS DECIMAL(5,2)) END) as avg_sas,
            AVG(CASE WHEN ns.nilai_harian IS NOT NULL AND TRIM(ns.nilai_harian) != '' THEN CAST(ns.nilai_harian AS DECIMAL(5,2)) END) as avg_harian");
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->join('pembelajaran_siswa ps', 'ps.id_pembelajaran = p.id_pembelajaran', 'left');
        $this->db->join('nilai_siswa ns', 'ns.id_pembelajaran_mapel = pm.id_pembelajaran_mapel AND ns.id_siswa = ps.peserta_didik_id', 'left');
        $this->db->where('p.id_tahun_pelajaran', $id_tahun_pelajaran);
        $this->db->where('p.status', 'Aktif');

        if (!empty($id_lembaga)) {
            $this->db->where('p.id_lembaga', (int) $id_lembaga);
        }

        $this->db->group_by('pm.id_pembelajaran_mapel');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');

        $rows = $this->db->get()->result();

        $total_target_siswa = 0;
        $total_terisi_ats = 0;
        $total_terisi_sas = 0;

        foreach ($rows as $row) {
            $tot = (int) $row->total_siswa;
            $ats = (int) $row->terisi_ats;
            $sas = (int) $row->terisi_sas;

            $total_target_siswa += $tot;
            $total_terisi_ats += $ats;
            $total_terisi_sas += $sas;

            // Persentase HANYA menghitung nilai ATS
            $row->persen_keterisian_ats = ($tot > 0) ? round(($ats / $tot) * 100, 1) : 0;
            $row->persen_keterisian_sas = ($tot > 0) ? round(($sas / $tot) * 100, 1) : 0;
            $row->avg_ats_format = ($row->avg_ats !== null) ? number_format((float)$row->avg_ats, 2) : '-';
            $row->avg_sas_format = ($row->avg_sas !== null) ? number_format((float)$row->avg_sas, 2) : '-';
            $row->avg_harian_format = ($row->avg_harian !== null) ? number_format((float)$row->avg_harian, 2) : '-';

            // Nama lengkap guru
            $gelar_dpn = !empty($row->gelar_depan) ? trim($row->gelar_depan) . ' ' : '';
            $gelar_blk = !empty($row->gelar_belakang) ? ', ' . trim($row->gelar_belakang) : '';
            $row->nama_guru_lengkap = $row->nama_ptk ? ($gelar_dpn . $row->nama_ptk . $gelar_blk) : 'Belum Ditentukan';
        }

        $persen_keterisian_overall_ats = ($total_target_siswa > 0) ? round(($total_terisi_ats / $total_target_siswa) * 100, 1) : 0;
        $persen_keterisian_overall_sas = ($total_target_siswa > 0) ? round(($total_terisi_sas / $total_target_siswa) * 100, 1) : 0;

        return [
            'summary' => [
                'total_mapel' => count($rows),
                'total_target_siswa' => $total_target_siswa,
                'total_terisi_ats' => $total_terisi_ats,
                'total_belum_ats' => max(0, $total_target_siswa - $total_terisi_ats),
                'persen_keterisian_ats' => $persen_keterisian_overall_ats,
                'total_terisi_sas' => $total_terisi_sas,
                'total_belum_sas' => max(0, $total_target_siswa - $total_terisi_sas),
                'persen_keterisian_sas' => $persen_keterisian_overall_sas,
            ],
            'mapel_list' => $rows
        ];
    }

    /**
     * Mengambil rincian nilai seluruh siswa pada satu mapel pembelajaran tertentu
     * Menampilkan: Nilai Harian (Tugas), Nilai UH, Rata-rata Nilai Harian, dan Nilai ATS
     */
    public function get_detail_nilai_siswa_mapel($id_pembelajaran_mapel, $sub_jenis_ujian = 'sts')
    {
        $id_pembelajaran_mapel = (int) $id_pembelajaran_mapel;

        // Ambil info mapel dan kelas
        $info = $this->db->select('pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel, pm.id_ptk,
            m.nama_mapel, r.nama_rombel, t.nama_tingkat, l.nama_lembaga, l.nama_lembaga_singkat,
            ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang')
            ->from('pembelajaran_mapel pm')
            ->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran')
            ->join('mapel m', 'm.id_mapel = pm.id_mapel')
            ->join('rombel r', 'r.id_rombel = p.id_rombel')
            ->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah')
            ->join('lembaga l', 'l.id_lembaga = p.id_lembaga')
            ->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left')
            ->where('pm.id_pembelajaran_mapel', $id_pembelajaran_mapel)
            ->get()->row();

        if (!$info) {
            return null;
        }

        $gelar_dpn = !empty($info->gelar_depan) ? trim($info->gelar_depan) . ' ' : '';
        $gelar_blk = !empty($info->gelar_belakang) ? ', ' . trim($info->gelar_belakang) : '';
        $info->nama_guru_lengkap = $info->nama_ptk ? ($gelar_dpn . $info->nama_ptk . $gelar_blk) : 'Belum Ditentukan';

        // Ambil seluruh siswa di rombel pembelajaran tersebut
        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.jenis_kelamin,
            ns.nilai_harian, ns.nilai_psts, ns.nilai_psas, ns.nilai_rapor, ns.extra_tugas, ns.extra_uh');
        $this->db->from('pembelajaran_siswa ps');
        $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
        $this->db->join('nilai_siswa ns', 'ns.id_pembelajaran_mapel = ' . $id_pembelajaran_mapel . ' AND ns.id_siswa = s.id_siswa', 'left');
        $this->db->where('ps.id_pembelajaran', $info->id_pembelajaran);
        $this->db->where('s.status_keaktifan', 'Aktif');
        $this->db->order_by('s.nama_siswa', 'ASC');

        $siswa_rows = $this->db->get()->result();

        $terisi_ats = 0;
        $sum_ats = 0;
        $count_ats = 0;
        $sum_harian = 0;
        $count_harian = 0;

        foreach ($siswa_rows as $s) {
            $tugas_arr = !empty($s->extra_tugas) ? json_decode($s->extra_tugas, true) : [];
            $uh_arr = !empty($s->extra_uh) ? json_decode($s->extra_uh, true) : [];

            // Rata-rata tugas
            $valid_tugas = is_array($tugas_arr) ? array_filter($tugas_arr, function($v) { return $v !== null && $v !== ''; }) : [];
            $avg_tugas = count($valid_tugas) > 0 ? (array_sum($valid_tugas) / count($valid_tugas)) : null;

            // Rata-rata UH
            $valid_uh = is_array($uh_arr) ? array_filter($uh_arr, function($v) { return $v !== null && $v !== ''; }) : [];
            $avg_uh = count($valid_uh) > 0 ? (array_sum($valid_uh) / count($valid_uh)) : null;

            // Rata-rata Harian
            $harian = null;
            if ($s->nilai_harian !== null && $s->nilai_harian !== '') {
                $harian = (float)$s->nilai_harian;
            } elseif ($avg_tugas !== null && $avg_uh !== null) {
                $harian = ($avg_tugas + $avg_uh) / 2;
            } elseif ($avg_tugas !== null) {
                $harian = $avg_tugas;
            } elseif ($avg_uh !== null) {
                $harian = $avg_uh;
            }

            // Keterisian ATS
            $has_ats = ($s->nilai_psts !== null && trim((string)$s->nilai_psts) !== '');
            if ($has_ats) {
                $terisi_ats++;
                $sum_ats += (float)$s->nilai_psts;
                $count_ats++;
            }

            if ($harian !== null) {
                $sum_harian += $harian;
                $count_harian++;
            }

            $s->avg_tugas_format = ($avg_tugas !== null) ? number_format($avg_tugas, 2) : '-';
            $s->avg_uh_format = ($avg_uh !== null) ? number_format($avg_uh, 2) : '-';
            $s->harian_format = ($harian !== null) ? number_format($harian, 2) : '-';
            $s->ats_format = $has_ats ? number_format((float)$s->nilai_psts, 2) : '-';
            $s->has_ats = $has_ats;
            $s->tugas_detail = is_array($tugas_arr) ? array_values($tugas_arr) : [];
            $s->uh_detail = is_array($uh_arr) ? array_values($uh_arr) : [];
        }

        $total_siswa = count($siswa_rows);
        $persen_ats = ($total_siswa > 0) ? round(($terisi_ats / $total_siswa) * 100, 1) : 0;
        $avg_ats_kelas = ($count_ats > 0) ? round($sum_ats / $count_ats, 2) : null;
        $avg_harian_kelas = ($count_harian > 0) ? round($sum_harian / $count_harian, 2) : null;

        return [
            'info' => $info,
            'summary' => [
                'total_siswa' => $total_siswa,
                'terisi_ats' => $terisi_ats,
                'belum_ats' => max(0, $total_siswa - $terisi_ats),
                'persen_ats' => $persen_ats,
                'avg_ats_kelas' => $avg_ats_kelas !== null ? number_format($avg_ats_kelas, 2) : '-',
                'avg_harian_kelas' => $avg_harian_kelas !== null ? number_format($avg_harian_kelas, 2) : '-'
            ],
            'siswa_list' => $siswa_rows
        ];
    }
}
