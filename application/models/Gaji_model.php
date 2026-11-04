<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Gaji_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // =========================================================================
    // 1. PENGATURAN TARIF GLOBAL
    // =========================================================================
    public function get_pengaturan()
    {
        $defaults = [
            // Tarif Global / Default
            'rate_jam_hadir'           => 5000,
            'rate_jam_titip_guru'      => 2500,
            'rate_jam_titip_pengganti' => 2500,
            'rate_jam_inval_penuh'     => 5000,

            // Tingkat SMP (Default: Rp 5.000/jam)
            'rate_jam_hadir_smp'           => 5000,
            'rate_jam_titip_guru_smp'      => 2500,
            'rate_jam_titip_pengganti_smp' => 2500,
            'rate_jam_inval_penuh_smp'     => 5000,

            // Tingkat SMA (Default: Rp 7.000/jam)
            'rate_jam_hadir_sma'           => 7000,
            'rate_jam_titip_guru_sma'      => 3500,
            'rate_jam_titip_pengganti_sma' => 3500,
            'rate_jam_inval_penuh_sma'     => 7000,

            // Tingkat Pondok Pesantren (Default: Rp 5.000/jam)
            'rate_jam_hadir_ponpes'           => 5000,
            'rate_jam_titip_guru_ponpes'      => 2500,
            'rate_jam_titip_pengganti_ponpes' => 2500,
            'rate_jam_inval_penuh_ponpes'     => 5000,

            // Transport, Piket & Literasi
            'rate_transport_default'       => 10000,
            'rate_literasi_default'        => 7000,
            'rate_literasi_pagi_default'   => 7000,
            'rate_literasi_siang_default'  => 7000,
            'rate_piket_default'           => 7000,

            // Rekening Utama Sumber Payroll (Transfer Bank)
            'rekening_utama_bank'          => 'Bank BJB',
            'rekening_utama_nomor'         => '',
            'rekening_utama_nama'          => 'Yayasan Miftahul Khoer El-Istohary',
            'id_kode_surat_payroll'        => 6,
        ];

        $string_keys = ['rekening_utama_bank', 'rekening_utama_nomor', 'rekening_utama_nama'];
        $query = $this->db->get('gaji_pengaturan');
        if ($query && $query->num_rows() > 0) {
            foreach ($query->result() as $row) {
                if (in_array($row->key_name, $string_keys)) {
                    $defaults[$row->key_name] = (string)$row->value;
                } else {
                    $defaults[$row->key_name] = is_numeric($row->value) ? (float)$row->value : (string)$row->value;
                }
            }
        }
        return $defaults;
    }

    public function resolve_kode_lembaga($id_lembaga)
    {
        $id = (int)$id_lembaga;
        if ($id === 2) return 'sma';
        if ($id === 3) return 'ponpes';
        if ($id === 1) return 'smp';

        $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id])->row();
        if ($lembaga) {
            $bp = strtoupper($lembaga->bentuk_pendidikan . ' ' . $lembaga->nama_lembaga);
            if (strpos($bp, 'SMA') !== false || strpos($bp, 'SMK') !== false || strpos($bp, 'MA') !== false) {
                return 'sma';
            }
            if (strpos($bp, 'PONPES') !== false || strpos($bp, 'PESANTREN') !== false) {
                return 'ponpes';
            }
        }
        return 'smp';
    }

    public function get_rate_kbm_by_lembaga($id_lembaga, $tarif = null)
    {
        if (!$tarif) {
            $tarif = $this->get_pengaturan();
        }
        $kode = $this->resolve_kode_lembaga($id_lembaga);

        $default_hadir = ($kode === 'sma') ? 7000 : 5000;
        $hadir = isset($tarif['rate_jam_hadir_' . $kode]) ? (float)$tarif['rate_jam_hadir_' . $kode] : $default_hadir;

        $titip_guru = isset($tarif['rate_jam_titip_guru_' . $kode]) ? (float)$tarif['rate_jam_titip_guru_' . $kode] : ($hadir / 2);
        $titip_pengganti = isset($tarif['rate_jam_titip_pengganti_' . $kode]) ? (float)$tarif['rate_jam_titip_pengganti_' . $kode] : ($hadir / 2);
        $inval = isset($tarif['rate_jam_inval_penuh_' . $kode]) ? (float)$tarif['rate_jam_inval_penuh_' . $kode] : $hadir;

        return [
            'kode'                     => $kode,
            'rate_jam_hadir'           => $hadir,
            'rate_jam_titip_guru'      => $titip_guru,
            'rate_jam_titip_pengganti' => $titip_pengganti,
            'rate_jam_inval_penuh'     => $inval
        ];
    }

    public function get_id_lembaga_by_pembelajaran($id_pembelajaran)
    {
        static $cache = [];
        $id_pembelajaran = (int)$id_pembelajaran;
        if (isset($cache[$id_pembelajaran])) {
            return $cache[$id_pembelajaran];
        }

        $row = $this->db->select('id_lembaga')->get_where('pembelajaran', ['id_pembelajaran' => $id_pembelajaran])->row();
        $id_lembaga = $row ? (int)$row->id_lembaga : 1;
        $cache[$id_pembelajaran] = $id_lembaga;
        return $id_lembaga;
    }

    public function init_kbm_breakdown_structure($tarif = null)
    {
        if (!$tarif) {
            $tarif = $this->get_pengaturan();
        }
        return [
            'smp' => [
                'kode'                  => 'smp',
                'nama'                  => 'SMP',
                'nama_singkat'          => 'SMP',
                'nama_lengkap'          => 'SMP Miftahul Khoer',
                'total_jam'             => 0,
                'total_honor'           => 0,
                'jam_hadir'             => 0,
                'honor_hadir'           => 0,
                'rate_hadir'            => (float)($tarif['rate_jam_hadir_smp'] ?? 5000),
                'jam_titip_asli'        => 0,
                'honor_titip_asli'      => 0,
                'rate_titip_asli'       => (float)($tarif['rate_jam_titip_guru_smp'] ?? 2500),
                'jam_pengganti_titip'   => 0,
                'honor_pengganti_titip' => 0,
                'rate_pengganti_titip'  => (float)($tarif['rate_jam_titip_pengganti_smp'] ?? 2500),
                'jam_pengganti_penuh'   => 0,
                'honor_pengganti_penuh' => 0,
                'rate_pengganti_penuh'  => (float)($tarif['rate_jam_inval_penuh_smp'] ?? 5000),
            ],
            'sma' => [
                'kode'                  => 'sma',
                'nama'                  => 'SMA',
                'nama_singkat'          => 'SMA',
                'nama_lengkap'          => 'SMA Miftahul Khoer',
                'total_jam'             => 0,
                'total_honor'           => 0,
                'jam_hadir'             => 0,
                'honor_hadir'           => 0,
                'rate_hadir'            => (float)($tarif['rate_jam_hadir_sma'] ?? 7000),
                'jam_titip_asli'        => 0,
                'honor_titip_asli'      => 0,
                'rate_titip_asli'       => (float)($tarif['rate_jam_titip_guru_sma'] ?? 3500),
                'jam_pengganti_titip'   => 0,
                'honor_pengganti_titip' => 0,
                'rate_pengganti_titip'  => (float)($tarif['rate_jam_titip_pengganti_sma'] ?? 3500),
                'jam_pengganti_penuh'   => 0,
                'honor_pengganti_penuh' => 0,
                'rate_pengganti_penuh'  => (float)($tarif['rate_jam_inval_penuh_sma'] ?? 7000),
            ],
            'ponpes' => [
                'kode'                  => 'ponpes',
                'nama'                  => 'Ponpes',
                'nama_singkat'          => 'Ponpes',
                'nama_lengkap'          => 'Pondok Pesantren Miftahul Khoer',
                'total_jam'             => 0,
                'total_honor'           => 0,
                'jam_hadir'             => 0,
                'honor_hadir'           => 0,
                'rate_hadir'            => (float)($tarif['rate_jam_hadir_ponpes'] ?? 5000),
                'jam_titip_asli'        => 0,
                'honor_titip_asli'      => 0,
                'rate_titip_asli'       => (float)($tarif['rate_jam_titip_guru_ponpes'] ?? 2500),
                'jam_pengganti_titip'   => 0,
                'honor_pengganti_titip' => 0,
                'rate_pengganti_titip'  => (float)($tarif['rate_jam_titip_pengganti_ponpes'] ?? 2500),
                'jam_pengganti_penuh'   => 0,
                'honor_pengganti_penuh' => 0,
                'rate_pengganti_penuh'  => (float)($tarif['rate_jam_inval_penuh_ponpes'] ?? 5000),
            ]
        ];
    }

    public function build_kbm_components($breakdown)
    {
        $components = [];
        if (empty($breakdown)) return $components;

        $order = ['smp', 'sma', 'ponpes'];
        foreach ($order as $kode) {
            if (!isset($breakdown[$kode])) continue;
            $lem = $breakdown[$kode];
            $nama_lem = $lem['nama_singkat'] ?? strtoupper($kode);

            // 1. Honor KBM - {LEMBAGA} (Hadir normal)
            if (!empty($lem['jam_hadir']) && (int)$lem['jam_hadir'] > 0 && (float)$lem['honor_hadir'] > 0) {
                $components[] = [
                    'kode_lembaga' => $kode,
                    'lembaga'      => $nama_lem,
                    'tipe'         => 'hadir',
                    'label'        => "Honor KBM - {$nama_lem}",
                    'volume'       => "{$lem['jam_hadir']} JP",
                    'jam'          => (int)$lem['jam_hadir'],
                    'rate'         => (float)$lem['rate_hadir'],
                    'honor'        => (float)$lem['honor_hadir'],
                ];
            }

            // 2. Honor KBM - {LEMBAGA} (Inval) (Pengganti penuh 100%)
            if (!empty($lem['jam_pengganti_penuh']) && (int)$lem['jam_pengganti_penuh'] > 0 && (float)$lem['honor_pengganti_penuh'] > 0) {
                $components[] = [
                    'kode_lembaga' => $kode,
                    'lembaga'      => $nama_lem,
                    'tipe'         => 'inval',
                    'label'        => "Honor KBM - {$nama_lem} (Inval)",
                    'volume'       => "{$lem['jam_pengganti_penuh']} JP",
                    'jam'          => (int)$lem['jam_pengganti_penuh'],
                    'rate'         => (float)$lem['rate_pengganti_penuh'],
                    'honor'        => (float)$lem['honor_pengganti_penuh'],
                ];
            }

            // 3. Honor KBM - {LEMBAGA} (Tugas) (Titip tugas 50%, baik titip asli maupun pengganti titip)
            $jam_tugas = (int)($lem['jam_titip_asli'] ?? 0) + (int)($lem['jam_pengganti_titip'] ?? 0);
            $honor_tugas = (float)($lem['honor_titip_asli'] ?? 0) + (float)($lem['honor_pengganti_titip'] ?? 0);
            $rate_tugas = (float)($lem['rate_titip_asli'] ?? ($lem['rate_pengganti_titip'] ?? 0));
            if ($jam_tugas > 0 && $honor_tugas > 0) {
                $components[] = [
                    'kode_lembaga' => $kode,
                    'lembaga'      => $nama_lem,
                    'tipe'         => 'tugas',
                    'label'        => "Honor KBM - {$nama_lem} (Tugas)",
                    'volume'       => "{$jam_tugas} JP",
                    'jam'          => $jam_tugas,
                    'rate'         => $rate_tugas,
                    'honor'        => $honor_tugas,
                ];
            }
        }

        return $components;
    }

    public function save_pengaturan($data)
    {
        $string_keys = ['rekening_utama_bank', 'rekening_utama_nomor', 'rekening_utama_nama'];
        foreach ($data as $key => $val) {
            if (in_array($key, $string_keys)) {
                $val_clean = trim((string)$val);
            } else {
                $val_clean = preg_replace('/[^0-9.]/', '', (string)$val);
            }
            $check = $this->db->get_where('gaji_pengaturan', ['key_name' => $key])->row();
            if ($check) {
                $this->db->where('key_name', $key)->update('gaji_pengaturan', ['value' => $val_clean]);
            } else {
                $this->db->insert('gaji_pengaturan', ['key_name' => $key, 'value' => $val_clean]);
            }
        }
        return true;
    }

    // =========================================================================
    // 2. MASTER TUNJANGAN
    // =========================================================================
    public function get_master_tunjangan($kategori = null)
    {
        if ($kategori) {
            $this->db->where('kategori', $kategori);
        }
        $this->db->order_by('kategori', 'ASC');
        $this->db->order_by('nama_tunjangan', 'ASC');
        return $this->db->get('gaji_master_tunjangan')->result();
    }

    public function get_master_tunjangan_by_id($id)
    {
        return $this->db->get_where('gaji_master_tunjangan', ['id' => (int)$id])->row();
    }

    public function save_master_tunjangan($data, $id = null)
    {
        if ($id) {
            $this->db->where('id', (int)$id)->update('gaji_master_tunjangan', $data);
            return $id;
        } else {
            $this->db->insert('gaji_master_tunjangan', $data);
            return $this->db->insert_id();
        }
    }

    public function delete_master_tunjangan($id)
    {
        return $this->db->where('id', (int)$id)->delete('gaji_master_tunjangan');
    }

    // =========================================================================
    // 3. TEMPLATE PTK (GURU & PEGAWAI TAS)
    // =========================================================================
    public function get_all_ptk_active($order_by_penugasan = true)
    {
        $this->db->select('p.id_ptk, p.nama_ptk, p.gelar_depan, p.gelar_belakang, p.niy, p.nuptk, p.penugasan, p.status_pegawai, s.rate_transport, s.gaji_pokok, s.nomor_rekening, s.nama_bank, s.atas_nama');
        $this->db->from('ptk p');
        $this->db->join('gaji_ptk_setting s', 's.id_ptk = p.id_ptk', 'left');
        $this->db->where('p.status_keaktifan', 'Aktif');
        if ($order_by_penugasan) {
            $this->db->order_by("FIELD(p.penugasan, 'Guru', 'Guru & TAS', 'TAS', 'Kepala Sekolah')", '', false);
        }
        $this->db->order_by('p.nama_ptk', 'ASC');
        $ptks = $this->db->get()->result();

        // Ambil juga rincian tunjangan rutin untuk masing-masing ptk
        foreach ($ptks as &$ptk) {
            $ptk->tunjangan_rutin = $this->get_tunjangan_rutin_by_ptk($ptk->id_ptk);
            $total_tunj = 0;
            foreach ($ptk->tunjangan_rutin as $tr) {
                $total_tunj += (float)$tr->nominal;
            }
            $ptk->total_tunjangan_rutin = $total_tunj;
        }
        return $ptks;
    }

    public function get_ptk_by_id($id_ptk)
    {
        $this->db->select('p.*, s.rate_transport, s.gaji_pokok, s.nomor_rekening, s.nama_bank, s.atas_nama');
        $this->db->from('ptk p');
        $this->db->join('gaji_ptk_setting s', 's.id_ptk = p.id_ptk', 'left');
        $this->db->where('p.id_ptk', (int)$id_ptk);
        $ptk = $this->db->get()->row();
        if ($ptk) {
            $ptk->tunjangan_rutin = $this->get_tunjangan_rutin_by_ptk($ptk->id_ptk);
        }
        return $ptk;
    }

    public function save_ptk_setting($id_ptk, $data_setting)
    {
        $check = $this->db->get_where('gaji_ptk_setting', ['id_ptk' => (int)$id_ptk])->row();
        if ($check) {
            $this->db->where('id_ptk', (int)$id_ptk)->update('gaji_ptk_setting', $data_setting);
        } else {
            $data_setting['id_ptk'] = (int)$id_ptk;
            $this->db->insert('gaji_ptk_setting', $data_setting);
        }
        return true;
    }

    public function get_tunjangan_rutin_by_ptk($id_ptk)
    {
        return $this->db->get_where('gaji_ptk_tunjangan_rutin', ['id_ptk' => (int)$id_ptk])->result();
    }

    public function save_tunjangan_rutin_ptk($id_ptk, $items)
    {
        $this->db->where('id_ptk', (int)$id_ptk)->delete('gaji_ptk_tunjangan_rutin');
        if (!empty($items)) {
            $insert_batch = [];
            foreach ($items as $item) {
                $nom = (float)preg_replace('/[^0-9.]/', '', (string)($item['nominal'] ?? 0));
                if ($nom > 0 && !empty($item['nama_tunjangan'])) {
                    $insert_batch[] = [
                        'id_ptk'         => (int)$id_ptk,
                        'id_tunjangan'   => !empty($item['id_tunjangan']) ? (int)$item['id_tunjangan'] : null,
                        'nama_tunjangan' => trim($item['nama_tunjangan']),
                        'nominal'        => $nom,
                        'keterangan'     => $item['keterangan'] ?? null,
                    ];
                }
            }
            if (!empty($insert_batch)) {
                $this->db->insert_batch('gaji_ptk_tunjangan_rutin', $insert_batch);
            }
        }
        return true;
    }

    // =========================================================================
    // 4. CEKLIS MANUAL HARIAN KBM (JADWAL & PEMBELAJARAN)
    // =========================================================================
    public function get_nama_hari_indonesia($date_string)
    {
        $day_number = date('N', strtotime($date_string));
        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];
        return $days[$day_number] ?? 'Senin';
    }

    /**
     * Memastikan kolom id_ptk tersedia di tabel jadwal_pelajaran_item
     * agar riwayat pengampu di Jadwal Lama tetap terjaga meskipun mapel/guru diganti.
     */
    private function ensure_jadwal_item_ptk_column()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        if ($this->db->table_exists('jadwal_pelajaran_item') && !$this->db->field_exists('id_ptk', 'jadwal_pelajaran_item')) {
            $this->db->query("ALTER TABLE `jadwal_pelajaran_item` ADD COLUMN `id_ptk` INT(11) DEFAULT NULL AFTER `id_mapel`");
            $this->db->query("
                UPDATE jadwal_pelajaran_item j
                INNER JOIN jadwal_pelajaran_header h ON h.id_jadwal_header = j.id_jadwal_header
                INNER JOIN pembelajaran_mapel pm ON pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel
                SET j.id_ptk = CASE
                    WHEN h.status = 'Nonaktif' AND pm.status_takeover = 'Ya' AND pm.id_ptk_pemilik IS NOT NULL AND pm.id_ptk_pemilik > 0
                        THEN pm.id_ptk_pemilik
                    ELSE pm.id_ptk
                END
                WHERE j.id_ptk IS NULL
            ");
        }
    }

    /**
     * Mengambil versi header jadwal pelajaran yang berlaku efektif pada suatu tanggal.
     * Aturan:
     * - Mulai dari tanggal_mulai_efektif jadwal baru, ceklis mengambil data dari jadwal baru.
     * - Tanggal sebelum tanggal_mulai_efektif jadwal baru tetap menggunakan jadwal lama (versi sebelumnya).
     */
    public function get_header_jadwal_by_date($tanggal)
    {
        $this->ensure_jadwal_item_ptk_column();

        $tp_aktif = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $id_tp = $tp_aktif ? (int)$tp_aktif->id_tahun_pelajaran : 0;

        // 1. Cari header resmi (Aktif / Nonaktif) yang sudah mulai berlaku pada atau sebelum $tanggal
        //    dan memiliki isi slot jadwal. Diurutkan dari tanggal_mulai_efektif terbaru (step-function),
        //    sehingga:
        //    - Jika $tanggal >= tanggal_mulai_efektif Jadwal Baru -> otomatis memilih Jadwal Baru.
        //    - Jika $tanggal < tanggal_mulai_efektif Jadwal Baru -> otomatis memilih Jadwal Lama (tanpa celah tanggal).
        $this->db->select('h.*');
        $this->db->from('jadwal_pelajaran_header h');
        if ($id_tp > 0) {
            $this->db->where('h.id_tahun_pelajaran', $id_tp);
        }
        $this->db->where_in('h.status', ['Aktif', 'Nonaktif']);
        $this->db->where('h.tanggal_mulai_efektif <=', $tanggal);
        $this->db->where('EXISTS (SELECT 1 FROM jadwal_pelajaran_item j WHERE j.id_jadwal_header = h.id_jadwal_header)', null, false);
        $this->db->order_by('h.tanggal_mulai_efektif', 'DESC');
        $this->db->order_by("CASE WHEN h.status = 'Aktif' THEN 1 ELSE 2 END", 'ASC', false);
        $this->db->order_by('h.id_jadwal_header', 'DESC');
        $header = $this->db->get()->row();

        if ($header) {
            return $header;
        }

        // 2. Jika tanggal berada sebelum jadwal pertama mulai berlaku, gunakan jadwal paling awal di tahun aktif
        $this->db->select('h.*');
        $this->db->from('jadwal_pelajaran_header h');
        if ($id_tp > 0) {
            $this->db->where('h.id_tahun_pelajaran', $id_tp);
        }
        $this->db->where_in('h.status', ['Aktif', 'Nonaktif']);
        $this->db->where('EXISTS (SELECT 1 FROM jadwal_pelajaran_item j WHERE j.id_jadwal_header = h.id_jadwal_header)', null, false);
        $this->db->order_by('h.tanggal_mulai_efektif', 'ASC');
        $this->db->order_by('h.id_jadwal_header', 'ASC');
        $header = $this->db->get()->row();
        if ($header) {
            return $header;
        }

        // 3. Fallback: Jadwal berstatus Aktif
        return $this->get_header_jadwal_aktif();
    }

    public function get_header_jadwal_aktif()
    {
        $this->ensure_jadwal_item_ptk_column();

        $tp_aktif = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $id_tp = $tp_aktif ? (int)$tp_aktif->id_tahun_pelajaran : 0;

        $this->db->from('jadwal_pelajaran_header');
        if ($id_tp > 0) {
            $this->db->where('id_tahun_pelajaran', $id_tp);
        }
        $this->db->where('status', 'Aktif');
        $this->db->order_by('tanggal_mulai_efektif', 'DESC');
        $this->db->order_by('id_jadwal_header', 'DESC');
        $header = $this->db->get()->row();

        if (!$header) {
            $this->db->from('jadwal_pelajaran_header');
            if ($id_tp > 0) {
                $this->db->where('id_tahun_pelajaran', $id_tp);
            }
            $this->db->order_by("FIELD(status, 'Aktif', 'Nonaktif', 'Draft')", '', false);
            $this->db->order_by('tanggal_mulai_efektif', 'DESC');
            $this->db->order_by('id_jadwal_header', 'DESC');
            $header = $this->db->get()->row();
        }
        return $header;
    }

    public function get_jadwal_kbm_by_date($tanggal, $id_pembelajaran = null)
    {
        $this->ensure_jadwal_item_ptk_column();
        $hari = $this->get_nama_hari_indonesia($tanggal);

        // 1. Cari Header Jadwal yang BERLAKU EFEKTIF pada tanggal tersebut
        // Tanggal sebelum tanggal efektif jadwal baru menggunakan jadwal lama;
        // mulai tanggal efektif jadwal baru menggunakan jadwal baru.
        $header = $this->get_header_jadwal_by_date($tanggal);
        $id_header = $header ? (int)$header->id_jadwal_header : 0;

        // Cek apakah tanggal ini menggunakan versi jadwal historis (Jadwal Lama) sebelum jadwal aktif terbaru
        $header_aktif = $this->get_header_jadwal_aktif();
        $is_tanggal_lampau_dari_jadwal_aktif = false;
        if ($header_aktif && $header && (int)$header->id_jadwal_header !== (int)$header_aktif->id_jadwal_header) {
            if ($header->status !== 'Aktif' || (!empty($header_aktif->tanggal_mulai_efektif) && $tanggal < $header_aktif->tanggal_mulai_efektif)) {
                $is_tanggal_lampau_dari_jadwal_aktif = true;
            }
        }

        // Penentuan Guru Pengampu pada slot jadwal:
        // - Untuk Jadwal Lama (Nonaktif / sebelum tanggal efektif jadwal baru): prioritaskan snapshot historis j.id_ptk
        //   (atau pm.id_ptk_pemilik jika pernah di-takeover), sehingga Jadwal Lama tidak ikut berubah.
        // - Untuk Jadwal Baru (Aktif mulai tanggal efektif): prioritaskan guru pengampu terbaru di pm.id_ptk,
        //   dengan fallback ke j.id_ptk.
        $ptk_expr = $is_tanggal_lampau_dari_jadwal_aktif
            ? 'COALESCE(NULLIF(j.id_ptk, 0), NULLIF(pm.id_ptk_pemilik, 0), pm.id_ptk)'
            : 'COALESCE(NULLIF(pm.id_ptk, 0), NULLIF(j.id_ptk, 0), pm.id_ptk_pemilik)';

        // 2. Tarik semua slot jadwal di hari tersebut (filter rombel jika ada)
        $this->db->select("j.id_jadwal, j.id_jadwal_header, j.id_pembelajaran, j.hari, j.slot_ke, j.id_mapel,
                           m.nama_mapel, m.mapel_singkat as kode_mapel,
                           {$ptk_expr} as id_ptk_pemilik,
                           p.nama_ptk as nama_ptk_asli, p.penugasan as penugasan_asli,
                           r.nama_rombel, t.nama_tingkat,
                           pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan", false);
        $this->db->from('jadwal_pelajaran_item j');
        $this->db->join('mapel m', 'm.id_mapel = j.id_mapel', 'left');
        $this->db->join('pembelajaran_mapel pm', '(pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel)', 'left');
        $this->db->join('ptk p', "p.id_ptk = {$ptk_expr}", 'left', false);
        $this->db->join('pembelajaran pb', 'pb.id_pembelajaran = j.id_pembelajaran', 'inner');
        $this->db->join('lembaga l', 'l.id_lembaga = pb.id_lembaga', 'left');
        $this->db->join('rombel r', "r.id_rombel = pb.id_rombel AND r.status = 'Aktif'", 'inner');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = pb.id_tingkat_sekolah', 'left');
        $this->db->where('pb.status', 'Aktif');
        $this->db->where('j.id_jadwal_header', $id_header);
        $this->db->where('j.hari', $hari);
        if ($id_pembelajaran > 0) {
            $this->db->where('j.id_pembelajaran', (int)$id_pembelajaran);
            $this->db->order_by('j.slot_ke', 'ASC');
        } else {
            $this->db->order_by('r.nama_rombel', 'ASC');
            $this->db->order_by('j.slot_ke', 'ASC');
        }
        $jadwal_items = $this->db->get()->result();

        // 3. Tarik data ceklis yang sudah tersimpan untuk tanggal ini lengkap dengan PTK dan Mapel historisnya
        $this->db->select('c.*, 
                           p_asli.nama_ptk as nama_ptk_asli, p_asli.penugasan as penugasan_asli,
                           p_pengganti.nama_ptk as nama_ptk_pengganti, p_pengganti.penugasan as penugasan_pengganti,
                           m.nama_mapel, m.mapel_singkat as kode_mapel,
                           pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan,
                           r.nama_rombel, t.nama_tingkat');
        $this->db->from('gaji_ceklis_harian_kbm c');
        $this->db->join('ptk p_asli', 'p_asli.id_ptk = c.id_ptk_asli', 'left');
        $this->db->join('ptk p_pengganti', 'p_pengganti.id_ptk = c.id_ptk_pengganti', 'left');
        $this->db->join('mapel m', 'm.id_mapel = c.id_mapel', 'left');
        $this->db->join('pembelajaran pb', 'pb.id_pembelajaran = c.id_pembelajaran', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = pb.id_lembaga', 'left');
        $this->db->join('rombel r', 'r.id_rombel = pb.id_rombel', 'left');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = pb.id_tingkat_sekolah', 'left');
        $this->db->where('c.tanggal', $tanggal);
        if ($id_pembelajaran > 0) {
            $this->db->where('c.id_pembelajaran', (int)$id_pembelajaran);
        }
        $saved_ceklis = $this->db->get()->result();

        $saved_by_id_jadwal = [];
        $saved_by_slot      = [];
        foreach ($saved_ceklis as $sc) {
            if ($sc->id_jadwal) {
                $saved_by_id_jadwal[(int)$sc->id_jadwal] = $sc;
            }
            $slot_key = (int)$sc->id_pembelajaran . '_' . (int)$sc->slot_ke;
            $saved_by_slot[$slot_key] = $sc;
        }

        // 4. Merge data jadwal dengan data ceklis tersimpan
        $result = [];
        $tarif = $this->get_pengaturan();

        foreach ($jadwal_items as $item) {
            if ((int)$item->id_mapel <= 0) continue; // lewati hanya jika slot benar-benar kosong tanpa mapel

            $rate_kbm = $this->get_rate_kbm_by_lembaga($item->id_lembaga, $tarif);

            // Cek apakah slot ini sudah pernah disimpan/dihitung di ceklis (prioritaskan kunci rombel + slot_ke)
            $saved = null;
            $slot_key = (int)$item->id_pembelajaran . '_' . (int)$item->slot_ke;
            if (isset($saved_by_slot[$slot_key])) {
                $saved = $saved_by_slot[$slot_key];
            } elseif (isset($saved_by_id_jadwal[(int)$item->id_jadwal])) {
                $saved = $saved_by_id_jadwal[(int)$item->id_jadwal];
            }

            $row = new stdClass();
            $row->id_jadwal        = $item->id_jadwal;
            $row->id_jadwal_header = $item->id_jadwal_header;
            $row->id_pembelajaran  = $item->id_pembelajaran;
            $row->id_lembaga       = (int)$item->id_lembaga;
            $row->nama_lembaga     = $item->nama_lembaga_singkat ?: ($item->bentuk_pendidikan ?: 'SMP');
            $row->rate_kbm         = $rate_kbm;
            $row->hari             = $item->hari;
            $row->tanggal          = $tanggal;
            $row->slot_ke          = $item->slot_ke;
            $row->nama_rombel      = $item->nama_rombel ?: '-';
            $row->nama_tingkat     = $item->nama_tingkat ?: '';
            $row->jumlah_jam       = 1; // 1 slot = 1 JP

            if ($saved) {
                $saved->is_processed = true; // tandai agar tidak diduplikasi
                $row->is_saved       = true;
                
                // DATA HISTORIS KBM YANG SUDAH TERISI/TERHITUNG DARI DATABASE (TIDAK BOLEH BERUBAH)
                $row->id_ptk_asli    = (int)$saved->id_ptk_asli;
                $row->nama_ptk_asli  = $saved->nama_ptk_asli ?: ($item->nama_ptk_asli ?: 'Belum Diatur');
                $row->penugasan_asli = $saved->penugasan_asli ?: $item->penugasan_asli;
                $row->id_mapel       = (int)$saved->id_mapel;
                $row->nama_mapel     = $saved->nama_mapel ?: $item->nama_mapel;
                $row->kode_mapel     = $saved->kode_mapel ?: ($item->kode_mapel ?: $row->nama_mapel);

                $row->status_kehadiran    = $saved->status_kehadiran;
                $row->id_ptk_pengganti    = $saved->id_ptk_pengganti ? (int)$saved->id_ptk_pengganti : null;
                $row->nama_ptk_pengganti  = $saved->nama_ptk_pengganti;
                $row->penugasan_pengganti = $saved->penugasan_pengganti;
                $row->honor_ptk_asli      = (float)$saved->honor_ptk_asli;
                $row->honor_ptk_pengganti = (float)$saved->honor_ptk_pengganti;
                $row->catatan             = $saved->catatan;

                // Petakan status tampilan
                if ($saved->status_kehadiran === 'Hadir') {
                    $row->status_format = 'FULL';
                    $row->id_ptk_masuk  = (int)$saved->id_ptk_asli;
                } elseif ($saved->status_kehadiran === 'Titip_Tugas') {
                    $row->status_format = 'TUGAS';
                    $row->id_ptk_masuk  = $saved->id_ptk_pengganti ? (int)$saved->id_ptk_pengganti : (int)$saved->id_ptk_asli;
                } elseif ($saved->status_kehadiran === 'Diganti_Penuh') {
                    $row->status_format = 'INVAL';
                    $row->id_ptk_masuk  = $saved->id_ptk_pengganti ? (int)$saved->id_ptk_pengganti : (int)$saved->id_ptk_asli;
                } elseif ($saved->status_kehadiran === 'Libur') {
                    $row->status_format = 'LIBUR';
                    $row->id_ptk_masuk  = (int)$saved->id_ptk_asli;
                } else {
                    $row->status_format = 'KOSONG';
                    $row->id_ptk_masuk  = (int)$saved->id_ptk_asli;
                }

                // Cek Perbedaan dengan Jadwal: Hanya dicek jika BUKAN tanggal lampau yang terkunci
                $diff_reasons = [];
                if (!$is_tanggal_lampau_dari_jadwal_aktif) {
                    if ((int)$item->id_ptk_pemilik > 0 && (int)$saved->id_ptk_asli !== (int)$item->id_ptk_pemilik) {
                        $diff_reasons[] = 'Pengampu di jadwal baru: ' . ($item->nama_ptk_asli ?: 'Lainnya');
                    }
                    if ((int)$item->id_mapel > 0 && (int)$saved->id_mapel !== (int)$item->id_mapel) {
                        $diff_reasons[] = 'Mapel di jadwal baru: ' . ($item->kode_mapel ?: 'Lainnya');
                    }
                }

                $row->has_difference    = !empty($diff_reasons);
                $row->diff_text         = implode(' | ', $diff_reasons);
                $row->is_locked_history = $is_tanggal_lampau_dari_jadwal_aktif;
                $row->active_ptk_id     = (int)$item->id_ptk_pemilik;
                $row->active_ptk_nama   = $item->nama_ptk_asli;
                $row->active_mapel_id   = (int)$item->id_mapel;
                $row->active_mapel_nama = $item->nama_mapel;
            } else {
                // BELUM DIHITUNG / BELUM DISIMPAN: Ambil dari jadwal yang berlaku efektif pada tanggal tersebut
                $row->is_saved         = false;
                $row->id_ptk_asli      = (int)$item->id_ptk_pemilik;
                $row->nama_ptk_asli    = $item->nama_ptk_asli ?: 'Belum Diatur';
                $row->penugasan_asli   = $item->penugasan_asli;
                $row->id_mapel         = (int)$item->id_mapel;
                $row->nama_mapel       = $item->nama_mapel ?: 'Mata Pelajaran #' . $item->id_mapel;
                $row->kode_mapel       = $item->kode_mapel ?: $row->nama_mapel;

                $row->status_kehadiran    = 'Hadir';
                $row->status_format       = 'FULL';
                $row->id_ptk_masuk        = (int)$item->id_ptk_pemilik;
                $row->id_ptk_pengganti    = null;
                $row->nama_ptk_pengganti  = null;
                $row->penugasan_pengganti = null;
                $row->honor_ptk_asli      = (float)$rate_kbm['rate_jam_hadir'];
                $row->honor_ptk_pengganti = 0;
                $row->catatan             = '';
                $row->has_difference      = false;
                $row->diff_text           = '';
                $row->active_ptk_id       = (int)$item->id_ptk_pemilik;
                $row->active_ptk_nama     = $item->nama_ptk_asli;
                $row->active_mapel_id     = (int)$item->id_mapel;
                $row->active_mapel_nama   = $item->nama_mapel;
            }

            $result[] = $row;
        }

        // Sertakan juga slot yang sudah pernah disimpan/dihitung tapi slotnya tidak ada di jadwal pada tanggal ini
        foreach ($saved_ceklis as $sc) {
            if (!empty($sc->is_processed)) continue;

            $rate_kbm = $this->get_rate_kbm_by_lembaga($sc->id_lembaga, $tarif);

            $row = new stdClass();
            $row->id_jadwal        = $sc->id_jadwal;
            $row->id_jadwal_header = $id_header;
            $row->id_pembelajaran  = $sc->id_pembelajaran;
            $row->id_lembaga       = (int)$sc->id_lembaga;
            $row->nama_lembaga     = $sc->nama_lembaga_singkat ?: ($sc->bentuk_pendidikan ?: 'SMP');
            $row->rate_kbm         = $rate_kbm;
            $row->hari             = $hari;
            $row->tanggal          = $tanggal;
            $row->slot_ke          = $sc->slot_ke;
            $row->nama_rombel      = $sc->nama_rombel ?: '-';
            $row->nama_tingkat     = $sc->nama_tingkat ?: '';
            $row->jumlah_jam       = $sc->jumlah_jam ?: 1;

            $row->is_saved         = true;
            $row->id_ptk_asli      = (int)$sc->id_ptk_asli;
            $row->nama_ptk_asli    = $sc->nama_ptk_asli ?: 'Belum Diatur';
            $row->penugasan_asli   = $sc->penugasan_asli;
            $row->id_mapel         = (int)$sc->id_mapel;
            $row->nama_mapel       = $sc->nama_mapel ?: 'Mata Pelajaran #' . $sc->id_mapel;
            $row->kode_mapel       = $sc->kode_mapel ?: $row->nama_mapel;

            $row->status_kehadiran    = $sc->status_kehadiran;
            $row->id_ptk_pengganti    = $sc->id_ptk_pengganti ? (int)$sc->id_ptk_pengganti : null;
            $row->nama_ptk_pengganti  = $sc->nama_ptk_pengganti;
            $row->penugasan_pengganti = $sc->penugasan_pengganti;
            $row->honor_ptk_asli      = (float)$sc->honor_ptk_asli;
            $row->honor_ptk_pengganti = (float)$sc->honor_ptk_pengganti;
            $row->catatan             = $sc->catatan;

            if ($sc->status_kehadiran === 'Hadir') {
                $row->status_format = 'FULL';
                $row->id_ptk_masuk  = (int)$sc->id_ptk_asli;
            } elseif ($sc->status_kehadiran === 'Titip_Tugas') {
                $row->status_format = 'TUGAS';
                $row->id_ptk_masuk  = $sc->id_ptk_pengganti ? (int)$sc->id_ptk_pengganti : (int)$sc->id_ptk_asli;
            } elseif ($sc->status_kehadiran === 'Diganti_Penuh') {
                $row->status_format = 'INVAL';
                $row->id_ptk_masuk  = $sc->id_ptk_pengganti ? (int)$sc->id_ptk_pengganti : (int)$sc->id_ptk_asli;
            } elseif ($sc->status_kehadiran === 'Libur') {
                $row->status_format = 'LIBUR';
                $row->id_ptk_masuk  = (int)$sc->id_ptk_asli;
            } else {
                $row->status_format = 'KOSONG';
                $row->id_ptk_masuk  = (int)$sc->id_ptk_asli;
            }

            $row->has_difference    = true;
            $row->diff_text         = 'Slot ini telah dihapus dari Jadwal Aktif';
            $row->active_ptk_id     = null;
            $row->active_ptk_nama   = '-';
            $row->active_mapel_id   = null;
            $row->active_mapel_nama = '-';

            $result[] = $row;
        }

        if (!empty($result)) {
            usort($result, function ($a, $b) {
                $cmp = strcmp((string)$a->nama_rombel, (string)$b->nama_rombel);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ((int)$a->slot_ke) <=> ((int)$b->slot_ke);
            });
        }

        return $result;
    }

    public function sync_ceklis_with_active_jadwal($tanggal, $id_pembelajaran = 0)
    {
        // Aturan: Slot yang SUDAH DIHITUNG (tersimpan di gaji_ceklis_harian_kbm) TIDAK BOLEH BERUBAH ATAU DIHAPUS.
        // Fungsi ini memastikan penyesuaian jadwal aktif selesai dieksekusi untuk slot yang belum dihitung.
        return true;
    }

    public function save_ceklis_kbm_batch($tanggal, $rows, $user_id = null)
    {
        $tarif = $this->get_pengaturan();

        foreach ($rows as $r) {
            $id_jadwal        = !empty($r['id_jadwal']) ? (int)$r['id_jadwal'] : null;
            $id_pembelajaran  = !empty($r['id_pembelajaran']) ? (int)$r['id_pembelajaran'] : null;
            $id_mapel         = !empty($r['id_mapel']) ? (int)$r['id_mapel'] : null;
            $slot_ke          = !empty($r['slot_ke']) ? (int)$r['slot_ke'] : 1;
            $jumlah_jam       = !empty($r['jumlah_jam']) ? (int)$r['jumlah_jam'] : 1;
            $id_ptk_asli      = (int)($r['id_ptk_asli'] ?? 0);
            $id_ptk_masuk     = !empty($r['id_ptk_masuk']) ? (int)$r['id_ptk_masuk'] : $id_ptk_asli;
            $status           = $r['status'] ?? ($r['status_kehadiran'] ?? 'FULL');
            $catatan          = $r['catatan'] ?? null;

            if ($id_ptk_asli <= 0 && $id_ptk_masuk > 0) {
                $id_ptk_asli = $id_ptk_masuk;
            }
            if ($id_ptk_asli <= 0) continue;

            $id_lembaga       = $this->get_id_lembaga_by_pembelajaran($id_pembelajaran);
            $rate_kbm         = $this->get_rate_kbm_by_lembaga($id_lembaga, $tarif);

            // Hitung Honor Otomatis berdasarkan Status & Guru Masuk sesuai tarif lembaga
            $status_db        = 'Hadir';
            $id_ptk_pengganti = null;
            $honor_asli       = 0;
            $honor_pengganti  = 0;

            if ($status === 'FULL' || $status === 'Hadir') {
                if ($id_ptk_masuk > 0 && $id_ptk_masuk != $id_ptk_asli) {
                    $status_db        = 'Diganti_Penuh';
                    $id_ptk_pengganti = $id_ptk_masuk;
                    $honor_asli       = 0;
                    $honor_pengganti  = $rate_kbm['rate_jam_hadir'] * $jumlah_jam;
                } else {
                    $status_db        = 'Hadir';
                    $id_ptk_pengganti = null;
                    $honor_asli       = $rate_kbm['rate_jam_hadir'] * $jumlah_jam;
                    $honor_pengganti  = 0;
                }
            } elseif ($status === 'TUGAS' || $status === 'Titip_Tugas') {
                $status_db        = 'Titip_Tugas';
                $id_ptk_pengganti = ($id_ptk_masuk > 0 && $id_ptk_masuk != $id_ptk_asli) ? $id_ptk_masuk : null;
                $honor_asli       = $rate_kbm['rate_jam_titip_guru'] * $jumlah_jam;
                $honor_pengganti  = $id_ptk_pengganti ? ($rate_kbm['rate_jam_titip_pengganti'] * $jumlah_jam) : 0;
            } elseif ($status === 'INVAL' || $status === 'Diganti_Penuh') {
                $status_db        = 'Diganti_Penuh';
                $id_ptk_pengganti = ($id_ptk_masuk > 0) ? $id_ptk_masuk : null;
                $honor_asli       = 0;
                $honor_pengganti  = $rate_kbm['rate_jam_inval_penuh'] * $jumlah_jam;
            } elseif ($status === 'LIBUR' || $status === 'Libur') {
                $status_db        = 'Libur';
                $id_ptk_pengganti = null;
                $honor_asli       = 0;
                $honor_pengganti  = 0;
            } else {
                // KOSONG / Tidak_Hadir
                $status_db        = 'Tidak_Hadir';
                $id_ptk_pengganti = null;
                $honor_asli       = 0;
                $honor_pengganti  = 0;
            }

            $payload = [
                'tanggal'             => $tanggal,
                'id_jadwal'           => $id_jadwal,
                'id_pembelajaran'     => $id_pembelajaran,
                'id_mapel'            => $id_mapel,
                'slot_ke'             => $slot_ke,
                'jumlah_jam'          => $jumlah_jam,
                'id_ptk_asli'         => $id_ptk_asli,
                'status_kehadiran'    => $status_db,
                'id_ptk_pengganti'    => $id_ptk_pengganti,
                'honor_ptk_asli'      => $honor_asli,
                'honor_ptk_pengganti' => $honor_pengganti,
            ];

            // Cek apakah sudah ada (kunci unik: tanggal + id_pembelajaran + slot_ke)
            $where = ['tanggal' => $tanggal];
            if ($id_pembelajaran > 0 && $slot_ke > 0) {
                $where['id_pembelajaran'] = $id_pembelajaran;
                $where['slot_ke']         = $slot_ke;
            } elseif ($id_jadwal) {
                $where['id_jadwal'] = $id_jadwal;
            } else {
                $where['id_ptk_asli'] = $id_ptk_asli;
                $where['slot_ke']     = $slot_ke;
            }

            $existing = $this->db->get_where('gaji_ceklis_harian_kbm', $where)->row();
            if ($existing) {
                $this->db->where('id', $existing->id)->update('gaji_ceklis_harian_kbm', $payload);
            } else {
                $this->db->insert('gaji_ceklis_harian_kbm', $payload);
            }
        }

        return true;
    }

    // =========================================================================
    // 4B. MATRIKS MINGGUAN CEKLIS KBM PER ROMBEL (SESUAI FORMAT TABEL EXCEL/BUKU KBM)
    // =========================================================================
    public function get_all_rombel_pembelajaran($tanggal = null)
    {
        if (!empty($tanggal)) {
            $header = $this->get_header_jadwal_by_date($tanggal);
        } else {
            $header = $this->get_header_jadwal_aktif();
        }
        $id_header = $header ? (int)$header->id_jadwal_header : 1;

        $this->db->select('pb.id_pembelajaran, pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan, r.id_rombel, r.nama_rombel, t.nama_tingkat, COUNT(j.id_jadwal) as total_slot');
        $this->db->from('pembelajaran pb');
        $this->db->join('pembelajaran_tahun_pelajaran ptp', "ptp.id_tahun_pelajaran = pb.id_tahun_pelajaran AND ptp.status = 'Aktif'", 'inner');
        $this->db->join('lembaga l', 'l.id_lembaga = pb.id_lembaga', 'left');
        $this->db->join('rombel r', "r.id_rombel = pb.id_rombel AND r.status = 'Aktif'", 'inner');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = pb.id_tingkat_sekolah', 'left');
        $this->db->join('jadwal_pelajaran_item j', 'j.id_pembelajaran = pb.id_pembelajaran AND j.id_jadwal_header = ' . (int)$id_header, 'left');
        $this->db->where('pb.status', 'Aktif');
        $this->db->group_by('pb.id_pembelajaran, pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan, r.id_rombel, r.nama_rombel, t.nama_tingkat, t.tingkat_angka');
        $this->db->order_by('pb.id_lembaga', 'ASC');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        return $this->db->get()->result();
    }

    public function get_default_tanggal_minggu($bulan, $tahun)
    {
        // Cari hari Senin pertama di bulan tersebut
        $bulan_pad = str_pad($bulan, 2, '0', STR_PAD_LEFT);
        $first_day = strtotime("$tahun-$bulan_pad-01");
        
        // Cari Senin pertama (jika tgl 1 bukan Senin, cari Senin terdekat)
        $day_of_week = date('N', $first_day); // 1 = Senin, ..., 7 = Minggu
        if ($day_of_week == 1) {
            $senin_1 = $first_day;
        } else {
            // Ambil Senin di minggu pertama tersebut
            $senin_1 = strtotime('next monday', $first_day);
            // Jika Senin berikutnya sudah minggu ke-2, mundur ke Senin awal pekan tgl 1
            if (date('j', $senin_1) > 7) {
                $senin_1 = strtotime('previous monday', $first_day);
            }
        }

        $dates = [];
        for ($w = 1; $w <= 5; $w++) {
            $offset = ($w - 1) * 7;
            $dates[$w] = date('Y-m-d', strtotime("+$offset days", $senin_1));
        }
        return $dates;
    }

    public function get_kbm_matrix_by_rombel($id_pembelajaran, $tanggal_awal_minggu_list)
    {
        $this->ensure_jadwal_item_ptk_column();

        // Cari tanggal referensi dari minggu terbaru yang tersedia untuk kerangka dasar slot,
        // namun setiap tanggal pada minggu 1..5 tetap dievaluasi terhadap jadwal yang efektif di tanggal tersebut.
        $ref_date = date('Y-m-d');
        foreach ($tanggal_awal_minggu_list as $senin) {
            if (!empty($senin)) {
                $ref_date = $senin;
            }
        }
        $header_aktif = $this->get_header_jadwal_aktif();
        $header_ref   = $this->get_header_jadwal_by_date($ref_date);
        $id_header    = $header_ref ? (int)$header_ref->id_jadwal_header : ($header_aktif ? (int)$header_aktif->id_jadwal_header : 1);

        // 1. Kumpulkan seluruh tanggal yang dihitung dari 5 minggu
        $day_offset = [
            'Senin'  => 0,
            'Selasa' => 1,
            'Rabu'   => 2,
            'Kamis'  => 3,
            'Jumat'  => 4,
            'Sabtu'  => 5,
            'Minggu' => 6
        ];

        $all_dates = [];
        $headers_needed = [$id_header => true];
        foreach ($tanggal_awal_minggu_list as $w => $senin_date) {
            if (!$senin_date) continue;
            foreach ($day_offset as $hari_name => $offset) {
                $tgl = date('Y-m-d', strtotime("+$offset days", strtotime($senin_date)));
                $all_dates[$w][$hari_name] = $tgl;
                $h_tgl = $this->get_header_jadwal_by_date($tgl);
                if ($h_tgl) {
                    $headers_needed[(int)$h_tgl->id_jadwal_header] = true;
                }
            }
        }

        // 2. Tarik slot dari semua versi header jadwal yang terlibat di rentang 5 minggu tersebut
        $slots_by_header = [];
        $all_slot_keys   = [];
        foreach (array_keys($headers_needed) as $hid) {
            $is_hist = ($header_aktif && (int)$hid !== (int)$header_aktif->id_jadwal_header);
            $ptk_expr = $is_hist
                ? 'COALESCE(NULLIF(j.id_ptk, 0), NULLIF(pm.id_ptk_pemilik, 0), pm.id_ptk)'
                : 'COALESCE(NULLIF(pm.id_ptk, 0), NULLIF(j.id_ptk, 0), pm.id_ptk_pemilik)';

            $this->db->select("j.id_jadwal, j.id_jadwal_header, j.id_pembelajaran, j.hari, j.slot_ke, j.id_mapel,
                               m.nama_mapel, m.mapel_singkat,
                               {$ptk_expr} as id_ptk_asli, p.nama_ptk as nama_ptk_asli, p.penugasan as penugasan_asli", false);
            $this->db->from('jadwal_pelajaran_item j');
            $this->db->join('mapel m', 'm.id_mapel = j.id_mapel', 'left');
            $this->db->join('pembelajaran_mapel pm', '(pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel)', 'left');
            $this->db->join('ptk p', "p.id_ptk = {$ptk_expr}", 'left', false);
            $this->db->where('j.id_pembelajaran', (int)$id_pembelajaran);
            $this->db->where('j.id_jadwal_header', (int)$hid);
            $this->db->order_by("FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')", '', false);
            $this->db->order_by('j.slot_ke', 'ASC');
            $rows_h = $this->db->get()->result();

            foreach ($rows_h as $rh) {
                $skey = $rh->hari . '_' . (int)$rh->slot_ke;
                $slots_by_header[(int)$hid][$skey] = $rh;
                if (!isset($all_slot_keys[$skey]) || (int)$hid === (int)$id_header) {
                    $all_slot_keys[$skey] = $rh;
                }
            }
        }

        $slots = array_values($all_slot_keys);

        // 3. Tarik data ceklis tersimpan untuk tanggal-tanggal tersebut di rombel ini
        $flat_dates = [];
        foreach ($all_dates as $w => $haris) {
            foreach ($haris as $h => $tgl) {
                $flat_dates[] = "'$tgl'";
            }
        }
        $saved_map = [];
        if (!empty($flat_dates)) {
            $dates_in = implode(',', array_unique($flat_dates));
            $sql_saved = "
                SELECT c.*, p_pengganti.nama_ptk as nama_pengganti, p_asli.nama_ptk as nama_asli
                FROM gaji_ceklis_harian_kbm c
                LEFT JOIN ptk p_pengganti ON p_pengganti.id_ptk = c.id_ptk_pengganti
                LEFT JOIN ptk p_asli ON p_asli.id_ptk = c.id_ptk_asli
                WHERE c.id_pembelajaran = ? AND c.tanggal IN ($dates_in)
            ";
            $saved_rows = $this->db->query($sql_saved, [(int)$id_pembelajaran])->result();
            foreach ($saved_rows as $sr) {
                // Key: tanggal_slot_ke
                $key = $sr->tanggal . '_' . $sr->slot_ke;
                $saved_map[$key] = $sr;
            }
        }

        // 4. Susun matriks hasil per slot KBM
        $matrix = [];
        foreach ($slots as $slot) {
            $skey = $slot->hari . '_' . (int)$slot->slot_ke;
            $item = new stdClass();
            $item->id_jadwal      = $slot->id_jadwal;
            $item->hari           = $slot->hari;
            $item->slot_ke        = $slot->slot_ke;
            $item->id_mapel       = $slot->id_mapel;
            $item->nama_mapel     = $slot->nama_mapel;
            $item->mapel_singkat  = $slot->mapel_singkat ?: $slot->nama_mapel;
            $item->id_ptk_asli    = (int)$slot->id_ptk_asli;
            $item->nama_ptk_asli  = $slot->nama_ptk_asli ?: 'Belum Diatur';
            $item->penugasan_asli = $slot->penugasan_asli;

            $item->minggu = [];
            for ($w = 1; $w <= 5; $w++) {
                $tgl = $all_dates[$w][$slot->hari] ?? null;
                $key = $tgl ? ($tgl . '_' . $slot->slot_ke) : null;

                $col = new stdClass();
                $col->tanggal = $tgl;

                if ($key && isset($saved_map[$key])) {
                    $saved = $saved_map[$key];
                    $col->is_saved = true;
                    // Petakan status internal ke format tampilan (FULL / TUGAS / INVAL / KOSONG / LIBUR)
                    if ($saved->status_kehadiran === 'Hadir') {
                        $col->status = 'FULL';
                        $col->id_ptk_masuk = $saved->id_ptk_asli;
                    } elseif ($saved->status_kehadiran === 'Titip_Tugas') {
                        $col->status = 'TUGAS';
                        $col->id_ptk_masuk = $saved->id_ptk_pengganti ?: $saved->id_ptk_asli;
                    } elseif ($saved->status_kehadiran === 'Diganti_Penuh') {
                        $col->status = 'INVAL';
                        $col->id_ptk_masuk = $saved->id_ptk_pengganti ?: $saved->id_ptk_asli;
                    } elseif ($saved->status_kehadiran === 'Libur') {
                        $col->status = 'LIBUR';
                        $col->id_ptk_masuk = $saved->id_ptk_asli;
                    } else {
                        $col->status = 'KOSONG';
                        $col->id_ptk_masuk = $saved->id_ptk_asli;
                    }
                } else {
                    $col->is_saved = false;
                    $col->status = 'FULL'; // Default FULL
                    $slot_for_date = $slot;
                    if ($tgl) {
                        $h_for_date = $this->get_header_jadwal_by_date($tgl);
                        if ($h_for_date && isset($slots_by_header[(int)$h_for_date->id_jadwal_header][$skey])) {
                            $slot_for_date = $slots_by_header[(int)$h_for_date->id_jadwal_header][$skey];
                        }
                    }
                    $col->id_ptk_masuk = (int)$slot_for_date->id_ptk_asli;
                }

                $item->minggu[$w] = $col;
            }

            $matrix[] = $item;
        }

        return $matrix;
    }

    public function save_kbm_matrix_batch($id_pembelajaran, $matrix_post, $user_id = null)
    {
        $tarif = $this->get_pengaturan();
        $id_lembaga = $this->get_id_lembaga_by_pembelajaran($id_pembelajaran);
        $rate_kbm   = $this->get_rate_kbm_by_lembaga($id_lembaga, $tarif);

        foreach ($matrix_post as $row) {
            $id_jadwal   = (int)($row['id_jadwal'] ?? 0);
            $id_mapel    = (int)($row['id_mapel'] ?? 0);
            $slot_ke     = (int)($row['slot_ke'] ?? 1);
            $id_ptk_asli = (int)($row['id_ptk_asli'] ?? 0);

            if ($id_ptk_asli <= 0) continue;

            // Iterasi tiap minggu (1 s/d 5)
            for ($w = 1; $w <= 5; $w++) {
                if (!isset($row['m'][$w])) continue;
                $col_data = $row['m'][$w];

                $tanggal      = $col_data['tanggal'] ?? null;
                $id_ptk_masuk = (int)($col_data['id_ptk_masuk'] ?? 0);
                $status       = $col_data['status'] ?? 'FULL';

                if (!$tanggal || $tanggal === '0000-00-00') continue;

                // Hitung honor dan tentukan status database
                $status_db        = 'Hadir';
                $id_ptk_pengganti = null;
                $honor_asli       = 0;
                $honor_pengganti  = 0;

                if ($status === 'FULL') {
                    if ($id_ptk_masuk > 0 && $id_ptk_masuk != $id_ptk_asli) {
                        // Digantikan penuh oleh orang lain
                        $status_db        = 'Diganti_Penuh';
                        $id_ptk_pengganti = $id_ptk_masuk;
                        $honor_asli       = 0;
                        $honor_pengganti  = (float)$rate_kbm['rate_jam_hadir'];
                    } else {
                        // Hadir oleh guru asli
                        $status_db        = 'Hadir';
                        $id_ptk_pengganti = null;
                        $honor_asli       = (float)$rate_kbm['rate_jam_hadir'];
                        $honor_pengganti  = 0;
                    }
                } elseif ($status === 'TUGAS') {
                    // Titip tugas: porsi bagi 2
                    $status_db        = 'Titip_Tugas';
                    $id_ptk_pengganti = ($id_ptk_masuk > 0 && $id_ptk_masuk != $id_ptk_asli) ? $id_ptk_masuk : null;
                    $honor_asli       = (float)$rate_kbm['rate_jam_titip_guru'];
                    $honor_pengganti  = $id_ptk_pengganti ? (float)$rate_kbm['rate_jam_titip_pengganti'] : 0;
                } elseif ($status === 'INVAL') {
                    // Diganti penuh (Inval)
                    $status_db        = 'Diganti_Penuh';
                    $id_ptk_pengganti = ($id_ptk_masuk > 0) ? $id_ptk_masuk : null;
                    $honor_asli       = 0;
                    $honor_pengganti  = (float)$rate_kbm['rate_jam_inval_penuh'];
                } elseif ($status === 'LIBUR') {
                    $status_db        = 'Libur';
                    $id_ptk_pengganti = null;
                    $honor_asli       = 0;
                    $honor_pengganti  = 0;
                } else {
                    // KOSONG
                    $status_db        = 'Tidak_Hadir';
                    $id_ptk_pengganti = null;
                    $honor_asli       = 0;
                    $honor_pengganti  = 0;
                }

                $payload = [
                    'tanggal'             => $tanggal,
                    'id_jadwal'           => $id_jadwal,
                    'id_pembelajaran'     => (int)$id_pembelajaran,
                    'id_mapel'            => $id_mapel,
                    'slot_ke'             => $slot_ke,
                    'jumlah_jam'          => 1,
                    'id_ptk_asli'         => $id_ptk_asli,
                    'status_kehadiran'    => $status_db,
                    'id_ptk_pengganti'    => $id_ptk_pengganti,
                    'honor_ptk_asli'      => $honor_asli,
                    'honor_ptk_pengganti' => $honor_pengganti,
                    'catatan'             => 'Matriks Mingguan (' . $status . ')',
                    'created_by'          => $user_id
                ];

                $where = [
                    'tanggal'         => $tanggal,
                    'id_pembelajaran' => (int)$id_pembelajaran,
                    'slot_ke'         => $slot_ke
                ];
                if ($id_jadwal > 0) {
                    $where['id_jadwal'] = $id_jadwal;
                }

                $existing = $this->db->get_where('gaji_ceklis_harian_kbm', $where)->row();
                if ($existing) {
                    $this->db->where('id', $existing->id)->update('gaji_ceklis_harian_kbm', $payload);
                } else {
                    $this->db->insert('gaji_ceklis_harian_kbm', $payload);
                }
            }
        }

        return true;
    }

    // =========================================================================
    // 5. KEHADIRAN FINGERPRINT (TRANSPORT) & LITERASI HARIAN
    // =========================================================================
    public function get_fingerprint_attendance_by_date($tanggal)
    {
        // 1. Ambil data scan di presensi_harian
        $sql_scan = "
            SELECT ptk.id_ptk, ptk.niy, MIN(ph.jam_scan) as jam_masuk, MAX(ph.jam_scan) as jam_keluar, COUNT(ph.id_presensi) as total_tap
            FROM ptk
            JOIN presensi_harian ph ON (ph.tipe_user = 'ptk' AND (ph.id_user = ptk.id_ptk OR ph.pin = ptk.niy))
            WHERE ph.tanggal = ?
            GROUP BY ptk.id_ptk
        ";
        $scans = $this->db->query($sql_scan, [$tanggal])->result();

        $hadir_fingerprint = [];
        foreach ($scans as $s) {
            $hadir_fingerprint[$s->id_ptk] = [
                'jam_masuk'  => $s->jam_masuk,
                'jam_keluar' => $s->jam_keluar,
                'total_tap'  => $s->total_tap,
                'sumber'     => 'Fingerprint'
            ];
        }

        // 2. Ambil juga dari presensi_override jika status = 'Hadir'
        $sql_override = "
            SELECT ptk.id_ptk, po.keterangan
            FROM ptk
            JOIN presensi_override po ON (po.tipe_user = 'ptk' AND (po.id_user = ptk.id_ptk OR po.pin = ptk.niy))
            WHERE po.tanggal = ? AND po.status = 'Hadir'
        ";
        $overrides = $this->db->query($sql_override, [$tanggal])->result();
        foreach ($overrides as $ov) {
            if (!isset($hadir_fingerprint[$ov->id_ptk])) {
                $hadir_fingerprint[$ov->id_ptk] = [
                    'jam_masuk'  => 'Override',
                    'jam_keluar' => 'Override',
                    'total_tap'  => 1,
                    'sumber'     => 'Override (' . ($ov->keterangan ?: 'Manual') . ')'
                ];
            }
        }

        return $hadir_fingerprint;
    }

    public function get_ceklis_kehadiran_by_date($tanggal)
    {
        $all_ptk = $this->get_all_ptk_active();
        $fingerprint_data = $this->get_fingerprint_attendance_by_date($tanggal);

        // Ambil data ceklis tersimpan
        $saved = $this->db->get_where('gaji_ceklis_harian_kehadiran', ['tanggal' => $tanggal])->result();
        $saved_map = [];
        foreach ($saved as $s) {
            $saved_map[$s->id_ptk] = $s;
        }

        $list = [];
        foreach ($all_ptk as $p) {
            $item = new stdClass();
            $item->id_ptk        = $p->id_ptk;
            $item->nama_ptk      = $p->nama_ptk;
            $item->niy           = $p->niy;
            $item->penugasan     = $p->penugasan;
            $item->status_pegawai= $p->status_pegawai;
            $item->has_fingerprint = isset($fingerprint_data[$p->id_ptk]);
            $item->info_fingerprint = $fingerprint_data[$p->id_ptk] ?? null;

            if (isset($saved_map[$p->id_ptk])) {
                $item->is_saved            = true;
                $item->hadir_transport     = (int)$saved_map[$p->id_ptk]->hadir_transport;
                $item->hadir_piket         = (int)($saved_map[$p->id_ptk]->hadir_piket ?? 0);
                $item->hadir_literasi_pagi = (int)($saved_map[$p->id_ptk]->hadir_literasi_pagi ?? 0);
                $item->hadir_literasi_siang= (int)($saved_map[$p->id_ptk]->hadir_literasi_siang ?? 0);
                $item->hadir_literasi      = (int)($saved_map[$p->id_ptk]->hadir_literasi ?? ($item->hadir_literasi_pagi || $item->hadir_literasi_siang ? 1 : 0));
                // Fallback jika data tersimpan lama hanya punya hadir_literasi = 1 tapi pagi & siang 0
                if ($item->hadir_literasi == 1 && $item->hadir_literasi_pagi == 0 && $item->hadir_literasi_siang == 0) {
                    $item->hadir_literasi_pagi = 1;
                }
                $item->catatan             = $saved_map[$p->id_ptk]->catatan;
            } else {
                $item->is_saved            = false;
                // Otomatis centang transport jika ada fingerprint
                $item->hadir_transport     = $item->has_fingerprint ? 1 : 0;
                $item->hadir_piket         = 0;
                $item->hadir_literasi_pagi = 0;
                $item->hadir_literasi_siang= 0;
                $item->hadir_literasi      = 0;
                $item->catatan             = '';
            }

            $list[] = $item;
        }

        return $list;
    }

    public function save_ceklis_kehadiran_batch($tanggal, $data_rows)
    {
        foreach ($data_rows as $row) {
            $id_ptk         = (int)($row['id_ptk'] ?? 0);
            $transport      = !empty($row['hadir_transport']) ? 1 : 0;
            $piket          = !empty($row['hadir_piket']) ? 1 : 0;
            $literasi_pagi  = !empty($row['hadir_literasi_pagi']) ? 1 : 0;
            $literasi_siang = !empty($row['hadir_literasi_siang']) ? 1 : 0;
            $literasi       = ($literasi_pagi || $literasi_siang || !empty($row['hadir_literasi'])) ? 1 : 0;
            $catatan        = $row['catatan'] ?? null;

            if ($id_ptk <= 0) continue;

            $payload = [
                'tanggal'             => $tanggal,
                'id_ptk'              => $id_ptk,
                'hadir_transport'     => $transport,
                'hadir_piket'         => $piket,
                'hadir_literasi_pagi' => $literasi_pagi,
                'hadir_literasi_siang'=> $literasi_siang,
                'hadir_literasi'      => $literasi,
                'catatan'             => $catatan
            ];

            $check = $this->db->get_where('gaji_ceklis_harian_kehadiran', [
                'tanggal' => $tanggal,
                'id_ptk'  => $id_ptk
            ])->row();

            if ($check) {
                $this->db->where('id', $check->id)->update('gaji_ceklis_harian_kehadiran', $payload);
            } else {
                $this->db->insert('gaji_ceklis_harian_kehadiran', $payload);
            }
        }
        return true;
    }

    // =========================================================================
    // 6. LAPORAN REALTIME UNTUK GURU / PEGAWAI (TRANSPARANSI MANDIRI)
    // =========================================================================
    public function get_realtime_ptk($id_ptk, $bulan, $tahun, $custom_start = null, $custom_end = null)
    {
        $id_ptk = (int)$id_ptk;
        $bulan  = str_pad($bulan, 2, '0', STR_PAD_LEFT);
        $start_date = $custom_start ?: "$tahun-$bulan-01";
        $end_date   = $custom_end ?: date('Y-m-t', strtotime($start_date));

        $ptk = $this->get_ptk_by_id($id_ptk);
        if (!$ptk) return null;

        $tarif = $this->get_pengaturan();
        $rate_transport = ($ptk->rate_transport !== null && (float)$ptk->rate_transport > 0)
                          ? (float)$ptk->rate_transport
                          : (float)$tarif['rate_transport_default'];
        $rate_literasi_pagi  = (float)($tarif['rate_literasi_pagi_default'] ?? 7000);
        $rate_literasi_siang = (float)($tarif['rate_literasi_siang_default'] ?? 7000);
        $rate_literasi       = (float)($tarif['rate_literasi_default'] ?? 7000);
        $rate_piket          = (float)($tarif['rate_piket_default'] ?? 7000);

        // 1. Tarik log KBM di mana PTK sebagai Guru Asli
        $this->db->select('c.*, m.nama_mapel, r.nama_rombel, pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan, p_pengganti.nama_ptk as nama_pengganti, p_pengganti.penugasan as penugasan_pengganti');
        $this->db->from('gaji_ceklis_harian_kbm c');
        $this->db->join('mapel m', 'm.id_mapel = c.id_mapel', 'left');
        $this->db->join('pembelajaran pb', 'pb.id_pembelajaran = c.id_pembelajaran', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = pb.id_lembaga', 'left');
        $this->db->join('rombel r', 'r.id_rombel = pb.id_rombel', 'left');
        $this->db->join('ptk p_pengganti', 'p_pengganti.id_ptk = c.id_ptk_pengganti', 'left');
        $this->db->where('c.id_ptk_asli', $id_ptk);
        $this->db->where("c.tanggal BETWEEN '$start_date' AND '$end_date'");
        $this->db->order_by('c.tanggal', 'ASC');
        $this->db->order_by('c.slot_ke', 'ASC');
        $kbm_asli = $this->db->get()->result();

        // 2. Tarik log KBM di mana PTK sebagai Pengganti (baik Guru maupun TAS)
        $this->db->select('c.*, m.nama_mapel, r.nama_rombel, pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan, p_asli.nama_ptk as nama_guru_asli');
        $this->db->from('gaji_ceklis_harian_kbm c');
        $this->db->join('mapel m', 'm.id_mapel = c.id_mapel', 'left');
        $this->db->join('pembelajaran pb', 'pb.id_pembelajaran = c.id_pembelajaran', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = pb.id_lembaga', 'left');
        $this->db->join('rombel r', 'r.id_rombel = pb.id_rombel', 'left');
        $this->db->join('ptk p_asli', 'p_asli.id_ptk = c.id_ptk_asli', 'left');
        $this->db->where('c.id_ptk_pengganti', $id_ptk);
        $this->db->where("c.tanggal BETWEEN '$start_date' AND '$end_date'");
        $this->db->order_by('c.tanggal', 'ASC');
        $this->db->order_by('c.slot_ke', 'ASC');
        $kbm_pengganti = $this->db->get()->result();

        // 3. Tarik Kehadiran Transport Langsung Dari Database Presensi Guru (presensi_harian & presensi_override)
        $clean_niy = trim((string)$ptk->niy);
        $niy_cond = ($clean_niy !== '' && $clean_niy !== '-') ? "OR ph.pin = " . $this->db->escape($clean_niy) : "";

        $sql_presensi = "
            SELECT ph.tanggal, MIN(ph.jam_scan) as jam_masuk, MAX(ph.jam_scan) as jam_keluar, COUNT(ph.id_presensi) as total_tap
            FROM presensi_harian ph
            WHERE ph.tipe_user = 'ptk'
              AND (ph.id_user = ? {$niy_cond})
              AND ph.tanggal BETWEEN ? AND ?
            GROUP BY ph.tanggal
        ";
        $scans = $this->db->query($sql_presensi, [$id_ptk, $start_date, $end_date])->result();

        $kehadiran_map = [];
        foreach ($scans as $sc) {
            $item = new stdClass();
            $item->tanggal              = $sc->tanggal;
            $item->hadir_transport      = 1;
            $item->hadir_piket          = 0;
            $item->hadir_literasi_pagi  = 0;
            $item->hadir_literasi_siang = 0;
            $item->hadir_literasi       = 0;
            $item->catatan              = 'Fingerprint: ' . $sc->jam_masuk . ($sc->jam_keluar != $sc->jam_masuk ? ' s/d ' . $sc->jam_keluar : '') . ' (' . $sc->total_tap . ' tap)';
            $kehadiran_map[$sc->tanggal] = $item;
        }

        // 3b. Periksa jika ada override presensi pada tanggal tersebut
        $this->db->from('presensi_override');
        $this->db->where('tipe_user', 'ptk');
        $this->db->where('id_user', $id_ptk);
        $this->db->where("tanggal BETWEEN '$start_date' AND '$end_date'");
        $overrides = $this->db->get()->result();

        foreach ($overrides as $ov) {
            if ($ov->status === 'Hadir') {
                if (!isset($kehadiran_map[$ov->tanggal])) {
                    $item = new stdClass();
                    $item->tanggal              = $ov->tanggal;
                    $item->hadir_transport      = 1;
                    $item->hadir_piket          = 0;
                    $item->hadir_literasi_pagi  = 0;
                    $item->hadir_literasi_siang = 0;
                    $item->hadir_literasi       = 0;
                    $item->catatan              = 'Dispensasi Hadir: ' . $ov->keterangan;
                    $kehadiran_map[$ov->tanggal] = $item;
                }
            } else {
                // Jika status Sakit, Izin, atau Alfa, jangan hitung hadir transport
                unset($kehadiran_map[$ov->tanggal]);
            }
        }

        // 4. Tarik Ceklis Piket & Literasi (dari gaji_ceklis_harian_kehadiran)
        $this->db->from('gaji_ceklis_harian_kehadiran');
        $this->db->where('id_ptk', $id_ptk);
        $this->db->where("tanggal BETWEEN '$start_date' AND '$end_date'");
        $ceklis_kehadiran_rows = $this->db->get()->result();

        foreach ($ceklis_kehadiran_rows as $ck) {
            $lp  = (int)($ck->hadir_literasi_pagi ?? 0);
            $ls  = (int)($ck->hadir_literasi_siang ?? 0);
            $lit = (int)($ck->hadir_literasi ?? ($lp || $ls ? 1 : 0));
            if ($lit == 1 && $lp == 0 && $ls == 0) {
                $lp = 1; // Fallback data lama
            }

            if (isset($kehadiran_map[$ck->tanggal])) {
                $kehadiran_map[$ck->tanggal]->hadir_piket          = (int)($ck->hadir_piket ?? 0);
                $kehadiran_map[$ck->tanggal]->hadir_literasi_pagi  = $lp;
                $kehadiran_map[$ck->tanggal]->hadir_literasi_siang = $ls;
                $kehadiran_map[$ck->tanggal]->hadir_literasi       = $lit;
                if (!empty($ck->catatan)) {
                    $kehadiran_map[$ck->tanggal]->catatan .= ' | ' . $ck->catatan;
                }
            } else {
                if ($lit == 1 || (!empty($ck->hadir_piket) && $ck->hadir_piket == 1)) {
                    $item = new stdClass();
                    $item->tanggal              = $ck->tanggal;
                    $item->hadir_transport      = 0;
                    $item->hadir_piket          = (int)($ck->hadir_piket ?? 0);
                    $item->hadir_literasi_pagi  = $lp;
                    $item->hadir_literasi_siang = $ls;
                    $item->hadir_literasi       = $lit;
                    $item->catatan              = $ck->catatan ?: ($item->hadir_piket ? 'Piket' : 'Literasi');
                    $kehadiran_map[$ck->tanggal] = $item;
                }
            }
        }

        // Agregasi Ringkasan Total & Per Lembaga
        $tot_jam_hadir            = 0;
        $honor_jam_hadir          = 0;
        $tot_jam_titip_asli       = 0;
        $honor_jam_titip_asli     = 0;
        $tot_jam_pengganti_titip  = 0;
        $honor_pengganti_titip    = 0;
        $tot_jam_pengganti_penuh  = 0;
        $honor_pengganti_penuh    = 0;

        $kbm_per_lembaga = $this->init_kbm_breakdown_structure($tarif);

        foreach ($kbm_asli as $ka) {
            $kode = $this->resolve_kode_lembaga($ka->id_lembaga);
            if (!isset($kbm_per_lembaga[$kode])) $kode = 'smp';

            if ($ka->status_kehadiran === 'Hadir') {
                $tot_jam_hadir   += (int)$ka->jumlah_jam;
                $honor_jam_hadir += (float)$ka->honor_ptk_asli;

                $kbm_per_lembaga[$kode]['jam_hadir']   += (int)$ka->jumlah_jam;
                $kbm_per_lembaga[$kode]['honor_hadir'] += (float)$ka->honor_ptk_asli;
                $kbm_per_lembaga[$kode]['total_jam']   += (int)$ka->jumlah_jam;
                $kbm_per_lembaga[$kode]['total_honor'] += (float)$ka->honor_ptk_asli;
            } elseif ($ka->status_kehadiran === 'Titip_Tugas') {
                $tot_jam_titip_asli   += (int)$ka->jumlah_jam;
                $honor_jam_titip_asli += (float)$ka->honor_ptk_asli;

                $kbm_per_lembaga[$kode]['jam_titip_asli']   += (int)$ka->jumlah_jam;
                $kbm_per_lembaga[$kode]['honor_titip_asli'] += (float)$ka->honor_ptk_asli;
                $kbm_per_lembaga[$kode]['total_jam']        += (int)$ka->jumlah_jam;
                $kbm_per_lembaga[$kode]['total_honor']      += (float)$ka->honor_ptk_asli;
            }
        }

        foreach ($kbm_pengganti as $kp) {
            $kode = $this->resolve_kode_lembaga($kp->id_lembaga);
            if (!isset($kbm_per_lembaga[$kode])) $kode = 'smp';

            if ($kp->status_kehadiran === 'Titip_Tugas') {
                $tot_jam_pengganti_titip += (int)$kp->jumlah_jam;
                $honor_pengganti_titip   += (float)$kp->honor_ptk_pengganti;

                $kbm_per_lembaga[$kode]['jam_pengganti_titip']   += (int)$kp->jumlah_jam;
                $kbm_per_lembaga[$kode]['honor_pengganti_titip'] += (float)$kp->honor_ptk_pengganti;
                $kbm_per_lembaga[$kode]['total_jam']             += (int)$kp->jumlah_jam;
                $kbm_per_lembaga[$kode]['total_honor']           += (float)$kp->honor_ptk_pengganti;
            } elseif ($kp->status_kehadiran === 'Diganti_Penuh') {
                $tot_jam_pengganti_penuh += (int)$kp->jumlah_jam;
                $honor_pengganti_penuh   += (float)$kp->honor_ptk_pengganti;

                $kbm_per_lembaga[$kode]['jam_pengganti_penuh']   += (int)$kp->jumlah_jam;
                $kbm_per_lembaga[$kode]['honor_pengganti_penuh'] += (float)$kp->honor_ptk_pengganti;
                $kbm_per_lembaga[$kode]['total_jam']             += (int)$kp->jumlah_jam;
                $kbm_per_lembaga[$kode]['total_honor']           += (float)$kp->honor_ptk_pengganti;
            }
        }

        $tot_hari_transport     = 0;
        $tot_hari_piket         = 0;
        $tot_hari_literasi_pagi = 0;
        $tot_hari_literasi_siang= 0;
        $tot_hari_literasi      = 0;
        foreach ($kehadiran_map as $kr) {
            if ($kr->hadir_transport == 1) $tot_hari_transport++;
            if (!empty($kr->hadir_piket) && $kr->hadir_piket == 1) $tot_hari_piket++;
            if (!empty($kr->hadir_literasi_pagi) && $kr->hadir_literasi_pagi == 1) $tot_hari_literasi_pagi++;
            if (!empty($kr->hadir_literasi_siang) && $kr->hadir_literasi_siang == 1) $tot_hari_literasi_siang++;
            if (!empty($kr->hadir_literasi) && $kr->hadir_literasi == 1) $tot_hari_literasi++;
        }

        if ($tot_hari_literasi < ($tot_hari_literasi_pagi + $tot_hari_literasi_siang)) {
            $tot_hari_literasi = $tot_hari_literasi_pagi + $tot_hari_literasi_siang;
        }

        $honor_transport     = $tot_hari_transport * $rate_transport;
        $honor_piket         = $tot_hari_piket * $rate_piket;
        $honor_literasi_pagi = $tot_hari_literasi_pagi * $rate_literasi_pagi;
        $honor_literasi_siang= $tot_hari_literasi_siang * $rate_literasi_siang;
        $honor_literasi      = $honor_literasi_pagi + $honor_literasi_siang;

        $gaji_pokok = (float)$ptk->gaji_pokok;

        $tot_tunjangan_rutin = 0;
        foreach ($ptk->tunjangan_rutin as $tr) {
            $tot_tunjangan_rutin += (float)$tr->nominal;
        }

        $estimasi_total = $gaji_pokok + $honor_jam_hadir + $honor_jam_titip_asli + $honor_pengganti_titip + $honor_pengganti_penuh + $honor_transport + $honor_piket + $honor_literasi + $tot_tunjangan_rutin;

        $kbm_components = $this->build_kbm_components($kbm_per_lembaga);

        return [
            'ptk'                     => $ptk,
            'bulan'                   => $bulan,
            'tahun'                   => $tahun,
            'start_date'              => $start_date,
            'end_date'                => $end_date,
            'rate_transport'          => $rate_transport,
            'rate_piket'              => $rate_piket,
            'rate_literasi'           => $rate_literasi,
            'rate_literasi_pagi'      => $rate_literasi_pagi,
            'rate_literasi_siang'     => $rate_literasi_siang,
            'tarif_global'            => $tarif,
            'tot_jam_hadir'           => $tot_jam_hadir,
            'honor_jam_hadir'         => $honor_jam_hadir,
            'tot_jam_titip_asli'      => $tot_jam_titip_asli,
            'honor_jam_titip_asli'    => $honor_jam_titip_asli,
            'tot_jam_pengganti_titip' => $tot_jam_pengganti_titip,
            'honor_pengganti_titip'   => $honor_pengganti_titip,
            'tot_jam_pengganti_penuh' => $tot_jam_pengganti_penuh,
            'honor_pengganti_penuh'   => $honor_pengganti_penuh,
            'tot_hari_transport'      => $tot_hari_transport,
            'honor_transport'         => $honor_transport,
            'tot_hari_piket'          => $tot_hari_piket,
            'honor_piket'             => $honor_piket,
            'tot_hari_literasi_pagi'  => $tot_hari_literasi_pagi,
            'honor_literasi_pagi'     => $honor_literasi_pagi,
            'tot_hari_literasi_siang' => $tot_hari_literasi_siang,
            'honor_literasi_siang'    => $honor_literasi_siang,
            'tot_hari_literasi'       => $tot_hari_literasi,
            'honor_literasi'          => $honor_literasi,
            'gaji_pokok'              => $gaji_pokok,
            'tunjangan_rutin'         => $ptk->tunjangan_rutin,
            'tot_tunjangan_rutin'     => $tot_tunjangan_rutin,
            'estimasi_total'          => $estimasi_total,
            'kbm_asli'                => $kbm_asli,
            'kbm_pengganti'           => $kbm_pengganti,
            'kehadiran_map'           => $kehadiran_map,
            'kbm_per_lembaga'         => $kbm_per_lembaga,
            'kbm_components'          => $kbm_components,
            'last_update_kbm'         => $this->get_last_update_kbm_ptk($id_ptk, $start_date, $end_date)
        ];
    }

    /**
     * Mengambil waktu terakhir data pembelajaran guru diinput/diupdate oleh admin penggajian
     * dari tabel gaji_ceklis_harian_kbm
     */
    public function get_last_update_kbm_ptk($id_ptk, $start_date = null, $end_date = null)
    {
        $id_ptk = (int)$id_ptk;
        if ($id_ptk <= 0) return null;

        // 1. Coba cari di rentang tanggal periode yang dipilih
        if (!empty($start_date) && !empty($end_date)) {
            $row_periode = $this->db->select_max('updated_at', 'last_update')
                                    ->where("(id_ptk_asli = {$id_ptk} OR id_ptk_pengganti = {$id_ptk})")
                                    ->where("tanggal BETWEEN '{$start_date}' AND '{$end_date}'")
                                    ->get('gaji_ceklis_harian_kbm')
                                    ->row();
            if (!empty($row_periode) && !empty($row_periode->last_update)) {
                return $row_periode->last_update;
            }
        }

        // 2. Fallback: Ambil data pembelajaran terakhir guru tersebut secara keseluruhan
        $row_all = $this->db->select_max('updated_at', 'last_update')
                            ->where("(id_ptk_asli = {$id_ptk} OR id_ptk_pengganti = {$id_ptk})")
                            ->get('gaji_ceklis_harian_kbm')
                            ->row();

        return (!empty($row_all) && !empty($row_all->last_update)) ? $row_all->last_update : null;
    }

    // =========================================================================
    // 7. PERIODE PENGGAJIAN BULANAN & KALKULASI SLIP GAJI
    // =========================================================================
    public function get_all_periode()
    {
        $this->db->select('p.*, 
            COUNT(s.id_slip) AS total_penerima,
            COALESCE(SUM(CASE WHEN s.metode_pembayaran = "Transfer" THEN 1 ELSE 0 END), 0) AS total_transfer,
            COALESCE(SUM(CASE WHEN s.metode_pembayaran = "Tunai" OR s.metode_pembayaran IS NULL THEN 1 ELSE 0 END), 0) AS total_tunai,
            COALESCE(SUM(CASE WHEN s.metode_pembayaran = "Transfer" THEN s.gaji_bersih ELSE 0 END), 0) AS nominal_transfer,
            COALESCE(SUM(CASE WHEN s.metode_pembayaran = "Tunai" OR s.metode_pembayaran IS NULL THEN s.gaji_bersih ELSE 0 END), 0) AS nominal_tunai,
            COALESCE(SUM(s.gaji_bersih), 0) AS total_pengeluaran_calc');
        $this->db->from('gaji_periode p');
        $this->db->join('gaji_slip s', 's.id_periode = p.id_periode AND s.gaji_bersih > 0', 'left');
        $this->db->group_by('p.id_periode');
        $this->db->order_by('p.tahun', 'DESC');
        $this->db->order_by('p.bulan', 'DESC');
        $result = $this->db->get()->result();

        foreach ($result as $row) {
            if (isset($row->total_pengeluaran_calc) && (float)$row->total_pengeluaran !== (float)$row->total_pengeluaran_calc) {
                $row->total_pengeluaran = (float)$row->total_pengeluaran_calc;
            }
        }

        return $result;
    }

    public function get_periode_by_id($id_periode)
    {
        return $this->db->get_where('gaji_periode', ['id_periode' => (int)$id_periode])->row();
    }

    public function create_periode($nama_periode, $bulan, $tahun, $tgl_mulai, $tgl_selesai, $keterangan = '')
    {
        $payload = [
            'nama_periode'    => $nama_periode,
            'bulan'           => (int)$bulan,
            'tahun'           => (int)$tahun,
            'tanggal_mulai'   => $tgl_mulai,
            'tanggal_selesai' => $tgl_selesai,
            'status'          => 'Draft',
            'keterangan'      => $keterangan
        ];
        $this->db->insert('gaji_periode', $payload);
        return $this->db->insert_id();
    }

    public function get_kode_surat_slip_gaji()
    {
        $set = $this->db->get_where('gaji_pengaturan', ['key_name' => 'id_kode_surat_slip'])->row();
        if ($set && (int)$set->value > 0) {
            $kode = $this->db->get_where('surat_kode', ['id_kode_surat' => (int)$set->value])->row();
            if ($kode) return $kode;
        }

        $this->db->like('nama_jenis', 'Slip Gaji');
        $kode = $this->db->get('surat_kode')->row();
        if ($kode) return $kode;

        $this->db->like('nama_jenis', 'Gaji');
        $kode = $this->db->get('surat_kode')->row();
        if ($kode) return $kode;

        $kode = $this->db->get_where('surat_kode', ['id_kode_surat' => 6])->row();
        if ($kode) return $kode;

        $kode = $this->db->get_where('surat_kode', ['id_lembaga' => 4])->row();
        if ($kode) return $kode;

        return $this->db->get('surat_kode')->row();
    }

    public function get_kode_surat_payroll()
    {
        $pengaturan = $this->get_pengaturan();
        $id_kode_surat = (int)($pengaturan['id_kode_surat_payroll'] ?? 6);
        if ($id_kode_surat > 0) {
            $kode = $this->db->get_where('surat_kode', ['id_kode_surat' => $id_kode_surat])->row();
            if ($kode) return $kode;
        }

        $kode = $this->db->get_where('surat_kode', ['id_kode_surat' => 6])->row();
        if ($kode) return $kode;

        $kode = $this->db->get_where('surat_kode', ['kode_jenis' => '421.3', 'id_lembaga' => 1])->row();
        if ($kode) return $kode;

        return (object)[
            'id_kode_surat' => 6,
            'id_lembaga'    => 1,
            'kode_jenis'    => '421.3',
            'nama_jenis'    => 'Permohonan Pemindahbukuan Payroll',
            'kode_lembaga'  => 'SMP-MK',
            'lokasi'        => 'TU',
            'format_nomor'  => '{kode_jenis}/{nomor}-{kode_lembaga}/{lokasi}/{bulan}/{tahun}'
        ];
    }

    public function format_nomor_surat_kode($kode, $nomor_urut, $tahun, $tanggal = null)
    {
        $nomor = str_pad((int)$nomor_urut, 3, '0', STR_PAD_LEFT);
        $format = !empty($kode->format_nomor) ? $kode->format_nomor : '{kode_jenis}.{nomor}/{kode_lembaga}/{bulan_romawi}/{tahun}';

        $romawi = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        $time = $tanggal ? strtotime($tanggal) : time();
        $bulan_num = (int)date('n', $time);
        $bulan_romawi = $romawi[$bulan_num] ?? 'I';
        $bulan_angka = str_pad($bulan_num, 2, '0', STR_PAD_LEFT);

        return str_replace(
            ['{kode_jenis}', '{nomor}', '{kode_lembaga}', '{lokasi}', '{bulan_romawi}', '{romawi}', '{bulan}', '{tahun}'],
            [$kode->kode_jenis, $nomor, $kode->kode_lembaga, $kode->lokasi, $bulan_romawi, $bulan_romawi, $bulan_angka, $tahun],
            $format
        );
    }

    public function generate_nomor_slip_dan_surat_keluar($id_periode, $tgl_bayar = null)
    {
        $id_periode = (int)$id_periode;
        $periode = $this->get_periode_by_id($id_periode);
        if (!$periode) return false;

        $tanggal_surat = !empty($tgl_bayar) ? $tgl_bayar : (!empty($periode->tanggal_pembayaran) ? $periode->tanggal_pembayaran : date('Y-m-d'));
        $tahun = (int)date('Y', strtotime($tanggal_surat));

        $kode_surat = $this->get_kode_surat_slip_gaji();
        if (!$kode_surat) return false;

        $id_kode_surat = (int)$kode_surat->id_kode_surat;

        // Ambil surat keluar lama dari periode ini jika ada untuk mencegah nomor urut loncat
        $existing_surat_ids = [];
        $existing_slips = $this->db->get_where('gaji_slip', ['id_periode' => $id_periode])->result();
        foreach ($existing_slips as $es) {
            if (!empty($es->id_surat_keluar)) {
                $existing_surat_ids[] = (int)$es->id_surat_keluar;
            }
        }

        // Cari nomor urut berikutnya dari tabel surat_keluar
        $this->db->select_max('nomor_urut', 'max_nomor');
        $this->db->where('id_kode_surat', $id_kode_surat);
        $this->db->where('YEAR(tanggal_surat) = ' . $tahun, null, false);
        if (!empty($existing_surat_ids)) {
            $this->db->where_not_in('id_surat_keluar', $existing_surat_ids);
        }
        $row_max = $this->db->get('surat_keluar')->row();
        $nomor_urut = ((int)($row_max ? $row_max->max_nomor : 0)) + 1;

        // Ambil semua slip aktif periode ini (gaji_bersih > 0)
        $this->db->select('s.*, p.nama_ptk, p.gelar_depan, p.gelar_belakang, p.penugasan, p.niy, p.nuptk');
        $this->db->from('gaji_slip s');
        $this->db->join('ptk p', 'p.id_ptk = s.id_ptk');
        $this->db->where('s.id_periode', $id_periode);
        $this->db->where('s.gaji_bersih >', 0);
        $this->db->order_by("FIELD(p.penugasan, 'Guru', 'Guru & TAS', 'TAS', 'Kepala Sekolah')", '', false);
        $this->db->order_by('p.nama_ptk', 'ASC');
        $slips = $this->db->get()->result();

        // Data penandatangan yayasan
        $kop = $this->get_kop_yayasan();
        $penandatangan_nama = !empty($kop->nama_ketua) ? $kop->nama_ketua : 'Ketua Yayasan';
        $penandatangan_jabatan = 'Ketua Yayasan';

        foreach ($slips as $s) {
            $ptk_nama_lengkap = trim(($s->gelar_depan ? $s->gelar_depan . ' ' : '') . $s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : ''));

            // Format nomor surat resmi sesuai setting kode surat slip gaji
            $nomor_surat = $this->format_nomor_surat_kode($kode_surat, $nomor_urut, $tahun, $tanggal_surat);

            $surat_payload = [
                'id_lembaga'           => (int)$kode_surat->id_lembaga,
                'id_kode_surat'        => $id_kode_surat,
                'metode_pembuatan'     => 'Otomatis',
                'jenis_template'       => 'slip_gaji',
                'tanggal_surat'        => $tanggal_surat,
                'nomor_urut'           => $nomor_urut,
                'nomor_surat'          => $nomor_surat,
                'tujuan_surat'         => $ptk_nama_lengkap,
                'perihal'              => 'Slip Gaji Periode ' . $periode->nama_periode . ' - ' . $s->nama_ptk,
                'isi_surat'            => 'Penerimaan Slip Gaji Periode ' . $periode->nama_periode . ' atas nama ' . $ptk_nama_lengkap . ' dengan total gaji bersih Rp ' . number_format((float)$s->gaji_bersih, 0, ',', '.'),
                'keterangan'           => 'Diterbitkan otomatis dari Finalisasi Penggajian Periode ' . $periode->nama_periode . ' (Slip ID #' . $s->id_slip . ')',
                'penandatangan_nama'   => $penandatangan_nama,
                'penandatangan_jabatan'=> $penandatangan_jabatan,
                'tipe_ttd'             => 'digital',
                'status'               => 'Disetujui',
                'token_validasi'       => bin2hex(random_bytes(16)),
            ];

            if (!empty($s->id_surat_keluar)) {
                $check_sk = $this->db->get_where('surat_keluar', ['id_surat_keluar' => (int)$s->id_surat_keluar])->row();
                if ($check_sk) {
                    $this->db->where('id_surat_keluar', (int)$s->id_surat_keluar)->update('surat_keluar', $surat_payload);
                    $id_surat_keluar = (int)$s->id_surat_keluar;
                } else {
                    $surat_payload['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('surat_keluar', $surat_payload);
                    $id_surat_keluar = $this->db->insert_id();
                }
            } else {
                $surat_payload['created_at'] = date('Y-m-d H:i:s');
                $this->db->insert('surat_keluar', $surat_payload);
                $id_surat_keluar = $this->db->insert_id();
            }

            // Update nomor_slip dan id_surat_keluar pada gaji_slip
            $this->db->where('id_slip', (int)$s->id_slip)->update('gaji_slip', [
                'nomor_slip'      => $nomor_surat,
                'id_surat_keluar' => $id_surat_keluar,
                'updated_at'      => date('Y-m-d H:i:s')
            ]);

            $nomor_urut++;
        }

        return true;
    }

    public function generate_surat_permohonan_pemindahbukuan($id_periode, $tgl_bayar = null)
    {
        $id_periode = (int)$id_periode;
        $periode = $this->get_periode_by_id($id_periode);
        if (!$periode) return false;

        $tanggal_surat = !empty($tgl_bayar) ? $tgl_bayar : (!empty($periode->tanggal_pembayaran) ? $periode->tanggal_pembayaran : date('Y-m-d'));
        $tahun = (int)date('Y', strtotime($tanggal_surat));

        $kode_surat = $this->get_kode_surat_payroll();
        $id_kode_surat = (int)$kode_surat->id_kode_surat;

        // Cari nomor urut berikutnya dari tabel surat_keluar
        $this->db->select_max('nomor_urut', 'max_nomor');
        $this->db->where('id_kode_surat', $id_kode_surat);
        $this->db->where('YEAR(tanggal_surat) = ' . $tahun, null, false);
        if (!empty($periode->id_surat_keluar)) {
            $this->db->where('id_surat_keluar !=', (int)$periode->id_surat_keluar);
        }
        $row_max = $this->db->get('surat_keluar')->row();
        $nomor_urut = ((int)($row_max ? $row_max->max_nomor : 0)) + 1;

        $nomor_surat = $this->format_nomor_surat_kode($kode_surat, $nomor_urut, $tahun, $tanggal_surat);

        // Pejabat penandatangan
        $kepsek    = $this->db->query("SELECT * FROM ptk WHERE penugasan = 'Kepala Sekolah' OR id_ptk = 12 LIMIT 1")->row();
        $bendahara = $this->db->query("SELECT * FROM ptk WHERE nama_ptk LIKE '%Baehaqi%' OR id_ptk = 7 LIMIT 1")->row();
        $kepsek_nama = $kepsek ? trim(($kepsek->gelar_depan ? $kepsek->gelar_depan . ' ' : '') . $kepsek->nama_ptk . ($kepsek->gelar_belakang ? ', ' . $kepsek->gelar_belakang : '')) : 'Dr. SITI JULAEHA, M.Pd.';

        $slips_transfer = $this->db->get_where('gaji_slip', ['id_periode' => $id_periode, 'metode_pembayaran' => 'Transfer'])->result();
        $total_tf = 0;
        foreach ($slips_transfer as $st) {
            $total_tf += (float)$st->gaji_bersih;
        }
        $count_tf = count($slips_transfer);

        $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $nama_bulan = $bulan_indo[(int)$periode->bulan] ?? date('F', mktime(0, 0, 0, $periode->bulan, 10));

        $surat_payload = [
            'id_lembaga'           => (int)$kode_surat->id_lembaga,
            'id_kode_surat'        => $id_kode_surat,
            'id_kop_surat'         => 1,
            'metode_pembuatan'     => 'Otomatis',
            'jenis_template'       => 'payroll_pemindahbukuan',
            'tanggal_surat'        => $tanggal_surat,
            'nomor_urut'           => $nomor_urut,
            'nomor_surat'          => $nomor_surat,
            'tujuan_surat'         => 'Pimpinan Bank BJB Cabang Ciamis',
            'perihal'              => 'Permohonan Pemindahbukuan untuk Pembayaran Honor Pegawai Tetap Yayasan Bulan ' . $nama_bulan . ' ' . $periode->tahun,
            'isi_surat'            => 'Permohonan pemindahbukuan rekening payroll gaji/honor guru dan pegawai periode ' . $periode->nama_periode . ' (' . $count_tf . ' orang transfer) dengan total nominal Rp ' . number_format($total_tf, 0, ',', '.'),
            'keterangan'           => 'Diterbitkan otomatis dari Finalisasi Penggajian Periode ' . $periode->nama_periode . ' (Periode ID #' . $id_periode . ')',
            'penandatangan_nama'   => $kepsek_nama,
            'penandatangan_jabatan'=> 'Kepala SMP Miftahul Khoer',
            'tipe_ttd'             => 'manual',
            'status'               => 'Disetujui',
            'token_validasi'       => bin2hex(random_bytes(16)),
        ];

        $id_surat_keluar = null;
        if (!empty($periode->id_surat_keluar)) {
            $check = $this->db->get_where('surat_keluar', ['id_surat_keluar' => (int)$periode->id_surat_keluar])->row();
            if ($check) {
                $this->db->where('id_surat_keluar', (int)$periode->id_surat_keluar)->update('surat_keluar', $surat_payload);
                $id_surat_keluar = (int)$periode->id_surat_keluar;
            }
        }

        if (!$id_surat_keluar) {
            $surat_payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('surat_keluar', $surat_payload);
            $id_surat_keluar = $this->db->insert_id();
        }

        // Simpan data penandatangan di surat_keluar_penandatangan
        $this->db->delete('surat_keluar_penandatangan', ['id_surat_keluar' => $id_surat_keluar]);
        if ($kepsek) {
            $this->db->insert('surat_keluar_penandatangan', [
                'id_surat_keluar' => $id_surat_keluar,
                'id_ptk'          => (int)$kepsek->id_ptk,
                'jabatan'         => 'Kepala Sekolah'
            ]);
        }
        if ($bendahara) {
            $this->db->insert('surat_keluar_penandatangan', [
                'id_surat_keluar' => $id_surat_keluar,
                'id_ptk'          => (int)$bendahara->id_ptk,
                'jabatan'         => 'Bendahara Pengeluaran'
            ]);
        }

        // Update gaji_periode
        $this->db->where('id_periode', $id_periode)->update('gaji_periode', [
            'id_surat_keluar' => $id_surat_keluar,
            'nomor_surat'    => $nomor_surat,
            'updated_at'      => date('Y-m-d H:i:s')
        ]);

        return true;
    }

    public function hapus_surat_keluar_periode($id_periode)
    {
        $id_periode = (int)$id_periode;
        $periode = $this->get_periode_by_id($id_periode);

        // Hapus surat permohonan pemindahbukuan jika ada
        if ($periode && !empty($periode->id_surat_keluar)) {
            $this->db->where('id_surat_keluar', (int)$periode->id_surat_keluar)->delete('surat_keluar');
            $this->db->delete('surat_keluar_penandatangan', ['id_surat_keluar' => (int)$periode->id_surat_keluar]);
            $this->db->where('id_periode', $id_periode)->update('gaji_periode', [
                'id_surat_keluar' => null,
                'nomor_surat'    => null
            ]);
        }

        $slips = $this->db->get_where('gaji_slip', ['id_periode' => $id_periode])->result();
        $surat_ids = [];
        foreach ($slips as $s) {
            if (!empty($s->id_surat_keluar)) {
                $surat_ids[] = (int)$s->id_surat_keluar;
            }
        }

        if (!empty($surat_ids)) {
            $this->db->where_in('id_surat_keluar', $surat_ids)->delete('surat_keluar');
        }

        $nomor_urut = 1;
        foreach ($slips as $s) {
            $draft_no = sprintf('DRAFT/%04d%02d/%03d', $periode->tahun, $periode->bulan, $nomor_urut++);
            $this->db->where('id_slip', $s->id_slip)->update('gaji_slip', [
                'nomor_slip'      => $draft_no,
                'id_surat_keluar' => null
            ]);
        }
        return true;
    }

    public function update_status_periode($id_periode, $status, $tgl_bayar = null)
    {
        $payload = [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        if ($tgl_bayar) {
            $payload['tanggal_pembayaran'] = $tgl_bayar;
        }
        $this->db->where('id_periode', (int)$id_periode)->update('gaji_periode', $payload);

        // Update status slip
        $slip_status = 'Draft';
        if ($status === 'Final') $slip_status = 'Pending';
        if ($status === 'Dibayarkan') $slip_status = 'Dibayar';

        $this->db->where('id_periode', (int)$id_periode)->update('gaji_slip', ['status_pembayaran' => $slip_status]);

        // Generate nomor slip resmi dan registrasikan ke surat_keluar saat Final / Dibayarkan
        if ($status === 'Final' || $status === 'Dibayarkan') {
            $this->generate_nomor_slip_dan_surat_keluar($id_periode, $tgl_bayar);
            $this->generate_surat_permohonan_pemindahbukuan($id_periode, $tgl_bayar);
        } elseif ($status === 'Draft') {
            $this->hapus_surat_keluar_periode($id_periode);
        }

        return true;
    }

    public function kalkulasi_periode($id_periode)
    {
        $periode = $this->get_periode_by_id($id_periode);
        if (!$periode) return false;

        $start_date = $periode->tanggal_mulai;
        $end_date   = $periode->tanggal_selesai;

        $all_ptk = $this->get_all_ptk_active();
        $tarif = $this->get_pengaturan();

        $total_semua_gaji = 0;
        $nomor_urut = 1;

        foreach ($all_ptk as $ptk) {
            $id_ptk = (int)$ptk->id_ptk;

            // Ambil rincian realtime (menghitung presensi langsung dari database presensi guru sesuai rentang tanggal periode)
            $rt = $this->get_realtime_ptk($id_ptk, $periode->bulan, $periode->tahun, $periode->tanggal_mulai, $periode->tanggal_selesai);

            // Cek apakah slip sudah ada
            $existing_slip = $this->db->get_where('gaji_slip', [
                'id_periode' => (int)$id_periode,
                'id_ptk'     => $id_ptk
            ])->row();

            // Hitung tunjangan insidental yang sudah ada jika sebelumnya diinput
            $tot_tunjangan_insidental = 0;
            $tot_potongan = 0;
            if ($existing_slip) {
                $details = $this->db->get_where('gaji_slip_detail', ['id_slip' => $existing_slip->id_slip])->result();
                foreach ($details as $d) {
                    if ($d->jenis === 'Tunjangan_Insidental') {
                        $tot_tunjangan_insidental += (float)$d->nominal;
                    } elseif ($d->jenis === 'Potongan') {
                        $tot_potongan += (float)$d->nominal;
                    }
                }
            }

            $gaji_bersih = $rt['estimasi_total'] + $tot_tunjangan_insidental - $tot_potongan;

            // Jika gaji <= 0, tidak dihitung dan tidak dibuatkan slip gaji (untuk menghemat kertas dan file)
            if ($gaji_bersih <= 0) {
                if ($existing_slip) {
                    $this->db->where('id_slip', $existing_slip->id_slip)->delete('gaji_slip_detail');
                    $this->db->where('id_slip', $existing_slip->id_slip)->delete('gaji_slip');
                }
                continue;
            }

            $total_semua_gaji += $gaji_bersih;

            // Penomoran resmi surat keluar digenerate saat finalisasi
            if ($existing_slip && !empty($existing_slip->nomor_slip) && ($periode->status === 'Final' || $periode->status === 'Dibayarkan') && strpos($existing_slip->nomor_slip, 'DRAFT') === false) {
                $nomor_slip = $existing_slip->nomor_slip;
            } else {
                $nomor_slip = ($periode->status === 'Final' || $periode->status === 'Dibayarkan')
                    ? sprintf('SLIP/%04d%02d/%03d', $periode->tahun, $periode->bulan, $nomor_urut++)
                    : sprintf('DRAFT/%04d%02d/%03d', $periode->tahun, $periode->bulan, $nomor_urut++);
            }

            $slip_payload = [
                'id_periode'                => (int)$id_periode,
                'id_ptk'                    => $id_ptk,
                'nomor_slip'                => $nomor_slip,
                'gaji_pokok'                => $rt['gaji_pokok'],
                'total_jam_hadir'           => $rt['tot_jam_hadir'],
                'honor_jam_hadir'           => $rt['honor_jam_hadir'],
                'total_jam_titip_asli'      => $rt['tot_jam_titip_asli'],
                'honor_jam_titip_asli'      => $rt['honor_jam_titip_asli'],
                'total_jam_pengganti_titip' => $rt['tot_jam_pengganti_titip'],
                'honor_jam_pengganti_titip' => $rt['honor_pengganti_titip'],
                'total_jam_pengganti_penuh' => $rt['tot_jam_pengganti_penuh'],
                'honor_jam_pengganti_penuh' => $rt['honor_pengganti_penuh'],
                'total_hari_transport'      => $rt['tot_hari_transport'],
                'rate_transport'            => $rt['rate_transport'],
                'honor_transport'           => $rt['honor_transport'],
                'total_hari_piket'          => $rt['tot_hari_piket'],
                'rate_piket'                => $rt['rate_piket'],
                'honor_piket'               => $rt['honor_piket'],
                'total_hari_literasi_pagi'  => $rt['tot_hari_literasi_pagi'],
                'rate_literasi_pagi'        => $rt['rate_literasi_pagi'],
                'honor_literasi_pagi'       => $rt['honor_literasi_pagi'],
                'total_hari_literasi_siang' => $rt['tot_hari_literasi_siang'],
                'rate_literasi_siang'       => $rt['rate_literasi_siang'],
                'honor_literasi_siang'      => $rt['honor_literasi_siang'],
                'total_hari_literasi'       => $rt['tot_hari_literasi'],
                'rate_literasi'             => $rt['rate_literasi'],
                'honor_literasi'            => $rt['honor_literasi'],
                'total_tunjangan_rutin'     => $rt['tot_tunjangan_rutin'],
                'total_tunjangan_insidental'=> $tot_tunjangan_insidental,
                'total_potongan'            => $tot_potongan,
                'gaji_bersih'               => $gaji_bersih,
                'status_pembayaran'         => ($periode->status === 'Dibayarkan') ? 'Dibayar' : (($periode->status === 'Final') ? 'Pending' : 'Draft'),
                'metode_pembayaran'         => !empty($ptk->nomor_rekening) ? 'Transfer' : 'Tunai',
                'updated_at'                => date('Y-m-d H:i:s')
            ];

            if ($existing_slip) {
                $this->db->where('id_slip', $existing_slip->id_slip)->update('gaji_slip', $slip_payload);
                $id_slip = $existing_slip->id_slip;
                // Bersihkan detail tunjangan rutin lama agar sinkron terbaru, pertahankan insidental & potongan
                $this->db->where('id_slip', $id_slip)->where('jenis', 'Tunjangan_Rutin')->delete('gaji_slip_detail');
            } else {
                $this->db->insert('gaji_slip', $slip_payload);
                $id_slip = $this->db->insert_id();
            }

            // Masukkan item rincian tunjangan rutin
            foreach ($rt['tunjangan_rutin'] as $tr) {
                $this->db->insert('gaji_slip_detail', [
                    'id_slip'    => $id_slip,
                    'jenis'      => 'Tunjangan_Rutin',
                    'nama_item'  => $tr->nama_tunjangan,
                    'nominal'    => $tr->nominal,
                    'keterangan' => $tr->keterangan
                ]);
            }
        }

        // Update total pengeluaran periode & timestamp updated_at
        $this->db->where('id_periode', (int)$id_periode)->update('gaji_periode', [
            'total_pengeluaran' => $total_semua_gaji,
            'updated_at'        => date('Y-m-d H:i:s')
        ]);

        return true;
    }

    public function get_kbm_breakdown_by_ptk_dates($id_ptk, $start_date, $end_date)
    {
        $id_ptk = (int)$id_ptk;
        $tarif = $this->get_pengaturan();
        $breakdown = $this->init_kbm_breakdown_structure($tarif);

        // KBM Asli
        $this->db->select('c.*, pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan');
        $this->db->from('gaji_ceklis_harian_kbm c');
        $this->db->join('pembelajaran pb', 'pb.id_pembelajaran = c.id_pembelajaran', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = pb.id_lembaga', 'left');
        $this->db->where('c.id_ptk_asli', $id_ptk);
        $this->db->where("c.tanggal BETWEEN '$start_date' AND '$end_date'");
        $kbm_asli = $this->db->get()->result();

        foreach ($kbm_asli as $ka) {
            $kode = $this->resolve_kode_lembaga($ka->id_lembaga);
            if (!isset($breakdown[$kode])) $kode = 'smp';

            if ($ka->status_kehadiran === 'Hadir') {
                $breakdown[$kode]['jam_hadir']   += (int)$ka->jumlah_jam;
                $breakdown[$kode]['honor_hadir'] += (float)$ka->honor_ptk_asli;
                $breakdown[$kode]['total_jam']   += (int)$ka->jumlah_jam;
                $breakdown[$kode]['total_honor'] += (float)$ka->honor_ptk_asli;
            } elseif ($ka->status_kehadiran === 'Titip_Tugas') {
                $breakdown[$kode]['jam_titip_asli']   += (int)$ka->jumlah_jam;
                $breakdown[$kode]['honor_titip_asli'] += (float)$ka->honor_ptk_asli;
                $breakdown[$kode]['total_jam']        += (int)$ka->jumlah_jam;
                $breakdown[$kode]['total_honor']      += (float)$ka->honor_ptk_asli;
            }
        }

        // KBM Pengganti
        $this->db->select('c.*, pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan');
        $this->db->from('gaji_ceklis_harian_kbm c');
        $this->db->join('pembelajaran pb', 'pb.id_pembelajaran = c.id_pembelajaran', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = pb.id_lembaga', 'left');
        $this->db->where('c.id_ptk_pengganti', $id_ptk);
        $this->db->where("c.tanggal BETWEEN '$start_date' AND '$end_date'");
        $kbm_pengganti = $this->db->get()->result();

        foreach ($kbm_pengganti as $kp) {
            $kode = $this->resolve_kode_lembaga($kp->id_lembaga);
            if (!isset($breakdown[$kode])) $kode = 'smp';

            if ($kp->status_kehadiran === 'Titip_Tugas') {
                $breakdown[$kode]['jam_pengganti_titip']   += (int)$kp->jumlah_jam;
                $breakdown[$kode]['honor_pengganti_titip'] += (float)$kp->honor_ptk_pengganti;
                $breakdown[$kode]['total_jam']             += (int)$kp->jumlah_jam;
                $breakdown[$kode]['total_honor']           += (float)$kp->honor_ptk_pengganti;
            } elseif ($kp->status_kehadiran === 'Diganti_Penuh') {
                $breakdown[$kode]['jam_pengganti_penuh']   += (int)$kp->jumlah_jam;
                $breakdown[$kode]['honor_pengganti_penuh'] += (float)$kp->honor_ptk_pengganti;
                $breakdown[$kode]['total_jam']             += (int)$kp->jumlah_jam;
                $breakdown[$kode]['total_honor']           += (float)$kp->honor_ptk_pengganti;
            }
        }

        $components = $this->build_kbm_components($breakdown);
        return [
            'breakdown'  => $breakdown,
            'components' => $components
        ];
    }

    public function get_kbm_breakdown_batch_by_periode($id_periode)
    {
        $periode = $this->get_periode_by_id($id_periode);
        if (!$periode) return [];

        $tarif = $this->get_pengaturan();
        $start_date = $periode->tanggal_mulai;
        $end_date   = $periode->tanggal_selesai;

        $sql = "
            SELECT c.*, pb.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan
            FROM gaji_ceklis_harian_kbm c
            LEFT JOIN pembelajaran pb ON pb.id_pembelajaran = c.id_pembelajaran
            LEFT JOIN lembaga l ON l.id_lembaga = pb.id_lembaga
            WHERE c.tanggal BETWEEN ? AND ?
        ";
        $rows = $this->db->query($sql, [$start_date, $end_date])->result();

        $ptk_breakdowns = [];

        foreach ($rows as $r) {
            $kode = $this->resolve_kode_lembaga($r->id_lembaga);

            // 1. Catat untuk Guru Asli
            $id_asli = (int)$r->id_ptk_asli;
            if ($id_asli > 0) {
                if (!isset($ptk_breakdowns[$id_asli])) {
                    $ptk_breakdowns[$id_asli] = $this->init_kbm_breakdown_structure($tarif);
                }
                $target_kode = isset($ptk_breakdowns[$id_asli][$kode]) ? $kode : 'smp';

                if ($r->status_kehadiran === 'Hadir') {
                    $ptk_breakdowns[$id_asli][$target_kode]['jam_hadir']   += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_asli][$target_kode]['honor_hadir'] += (float)$r->honor_ptk_asli;
                    $ptk_breakdowns[$id_asli][$target_kode]['total_jam']   += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_asli][$target_kode]['total_honor'] += (float)$r->honor_ptk_asli;
                } elseif ($r->status_kehadiran === 'Titip_Tugas') {
                    $ptk_breakdowns[$id_asli][$target_kode]['jam_titip_asli']   += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_asli][$target_kode]['honor_titip_asli'] += (float)$r->honor_ptk_asli;
                    $ptk_breakdowns[$id_asli][$target_kode]['total_jam']        += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_asli][$target_kode]['total_honor']      += (float)$r->honor_ptk_asli;
                }
            }

            // 2. Catat untuk Guru Pengganti
            $id_pengganti = (int)$r->id_ptk_pengganti;
            if ($id_pengganti > 0) {
                if (!isset($ptk_breakdowns[$id_pengganti])) {
                    $ptk_breakdowns[$id_pengganti] = $this->init_kbm_breakdown_structure($tarif);
                }
                $target_kode = isset($ptk_breakdowns[$id_pengganti][$kode]) ? $kode : 'smp';

                if ($r->status_kehadiran === 'Titip_Tugas') {
                    $ptk_breakdowns[$id_pengganti][$target_kode]['jam_pengganti_titip']   += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_pengganti][$target_kode]['honor_pengganti_titip'] += (float)$r->honor_ptk_pengganti;
                    $ptk_breakdowns[$id_pengganti][$target_kode]['total_jam']             += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_pengganti][$target_kode]['total_honor']           += (float)$r->honor_ptk_pengganti;
                } elseif ($r->status_kehadiran === 'Diganti_Penuh') {
                    $ptk_breakdowns[$id_pengganti][$target_kode]['jam_pengganti_penuh']   += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_pengganti][$target_kode]['honor_pengganti_penuh'] += (float)$r->honor_ptk_pengganti;
                    $ptk_breakdowns[$id_pengganti][$target_kode]['total_jam']             += (int)$r->jumlah_jam;
                    $ptk_breakdowns[$id_pengganti][$target_kode]['total_honor']           += (float)$r->honor_ptk_pengganti;
                }
            }
        }

        // Susun komponen
        $result = [];
        foreach ($ptk_breakdowns as $id_ptk => $bd) {
            $result[$id_ptk] = [
                'breakdown'  => $bd,
                'components' => $this->build_kbm_components($bd)
            ];
        }

        return $result;
    }

    public function get_slip_list_by_periode($id_periode)
    {
        $this->db->select('s.*, p.nama_ptk, p.gelar_depan, p.gelar_belakang, p.niy, p.nuptk, p.penugasan, p.status_pegawai, st.nomor_rekening, st.nama_bank, st.atas_nama');
        $this->db->from('gaji_slip s');
        $this->db->join('ptk p', 'p.id_ptk = s.id_ptk');
        $this->db->join('gaji_ptk_setting st', 'st.id_ptk = s.id_ptk', 'left');
        $this->db->where('s.id_periode', (int)$id_periode);
        $this->db->where('s.gaji_bersih >', 0);
        $this->db->order_by("FIELD(p.penugasan, 'Guru', 'Guru & TAS', 'TAS', 'Kepala Sekolah')", '', false);
        $this->db->order_by('p.nama_ptk', 'ASC');
        $slips = $this->db->get()->result();

        if (!empty($slips)) {
            $slip_ids = array_map(function($item) {
                return (int)$item->id_slip;
            }, $slips);

            $this->db->where_in('id_slip', $slip_ids);
            $this->db->order_by('id', 'ASC');
            $all_details = $this->db->get('gaji_slip_detail')->result();

            $details_by_slip = [];
            foreach ($all_details as $d) {
                $details_by_slip[$d->id_slip][] = $d;
            }

            $batch_kbm = $this->get_kbm_breakdown_batch_by_periode($id_periode);

            foreach ($slips as $s) {
                $s->details = $details_by_slip[$s->id_slip] ?? [];
                $s->kbm_per_lembaga = $batch_kbm[$s->id_ptk]['breakdown'] ?? [];
                $s->kbm_components  = $batch_kbm[$s->id_ptk]['components'] ?? [];
            }
        }

        return $slips;
    }

    public function get_slip_by_id($id_slip)
    {
        $this->db->select('s.*, p.nama_ptk, p.gelar_depan, p.gelar_belakang, p.niy, p.nuptk, p.penugasan, p.status_pegawai, p.alamat, p.telepon,
                           st.nomor_rekening, st.nama_bank, st.atas_nama,
                           pr.nama_periode, pr.bulan, pr.tahun, pr.tanggal_mulai, pr.tanggal_selesai, pr.tanggal_pembayaran, pr.status as status_periode');
        $this->db->from('gaji_slip s');
        $this->db->join('ptk p', 'p.id_ptk = s.id_ptk');
        $this->db->join('gaji_ptk_setting st', 'st.id_ptk = s.id_ptk', 'left');
        $this->db->join('gaji_periode pr', 'pr.id_periode = s.id_periode');
        $this->db->where('s.id_slip', (int)$id_slip);
        $slip = $this->db->get()->row();
        if ($slip) {
            $slip->details = $this->db->get_where('gaji_slip_detail', ['id_slip' => $slip->id_slip])->result();
            $kbm_data = $this->get_kbm_breakdown_by_ptk_dates($slip->id_ptk, $slip->tanggal_mulai, $slip->tanggal_selesai);
            $slip->kbm_per_lembaga = $kbm_data['breakdown'];
            $slip->kbm_components  = $kbm_data['components'];
        }
        return $slip;
    }

    public function get_slip_by_ptk_and_periode($id_ptk, $id_periode)
    {
        $slip = $this->db->get_where('gaji_slip', [
            'id_periode' => (int)$id_periode,
            'id_ptk'     => (int)$id_ptk
        ])->row();

        if ($slip) {
            return $this->get_slip_by_id($slip->id_slip);
        }
        return null;
    }

    public function get_all_slip_ptk($id_ptk)
    {
        $this->db->select('s.*, pr.nama_periode, pr.bulan, pr.tahun, pr.tanggal_mulai, pr.tanggal_selesai, pr.status as status_periode');
        $this->db->from('gaji_slip s');
        $this->db->join('gaji_periode pr', 'pr.id_periode = s.id_periode');
        $this->db->where('s.id_ptk', (int)$id_ptk);
        $this->db->order_by('pr.tahun', 'DESC');
        $this->db->order_by('pr.bulan', 'DESC');
        return $this->db->get()->result();
    }

    public function add_slip_detail_item($id_slip, $jenis, $nama_item, $nominal, $keterangan = '')
    {
        $payload = [
            'id_slip'    => (int)$id_slip,
            'jenis'      => $jenis,
            'nama_item'  => $nama_item,
            'nominal'    => $this->clean_nominal($nominal),
            'keterangan' => $keterangan
        ];
        $this->db->insert('gaji_slip_detail', $payload);
        $this->recalculate_single_slip($id_slip);
        return true;
    }

    public function delete_slip_detail_item($id_detail)
    {
        $item = $this->db->get_where('gaji_slip_detail', ['id' => (int)$id_detail])->row();
        if ($item) {
            $id_slip = $item->id_slip;
            $this->db->where('id', (int)$id_detail)->delete('gaji_slip_detail');
            $this->recalculate_single_slip($id_slip);
            return true;
        }
        return false;
    }

    public function recalculate_single_slip($id_slip)
    {
        $slip = $this->db->get_where('gaji_slip', ['id_slip' => (int)$id_slip])->row();
        if (!$slip) return false;

        $details = $this->db->get_where('gaji_slip_detail', ['id_slip' => (int)$id_slip])->result();
        $tot_insidental = 0;
        $tot_potongan   = 0;
        $tot_rutin      = 0;

        foreach ($details as $d) {
            if ($d->jenis === 'Tunjangan_Insidental') {
                $tot_insidental += (float)$d->nominal;
            } elseif ($d->jenis === 'Potongan') {
                $tot_potongan += (float)$d->nominal;
            } elseif ($d->jenis === 'Tunjangan_Rutin') {
                $tot_rutin += (float)$d->nominal;
            }
        }

        $pendapatan_kbm = (float)$slip->honor_jam_hadir + (float)$slip->honor_jam_titip_asli + (float)$slip->honor_jam_pengganti_titip + (float)$slip->honor_jam_pengganti_penuh;
        $honor_literasi = (!empty($slip->total_hari_literasi_pagi) || !empty($slip->total_hari_literasi_siang))
            ? ((float)($slip->honor_literasi_pagi ?? 0) + (float)($slip->honor_literasi_siang ?? 0))
            : (float)($slip->honor_literasi ?? 0);
        $pendapatan_kehadiran = (float)$slip->honor_transport + (float)($slip->honor_piket ?? 0) + $honor_literasi;
        $gaji_pokok = (float)$slip->gaji_pokok;

        $gaji_bersih = $gaji_pokok + $pendapatan_kbm + $pendapatan_kehadiran + $tot_rutin + $tot_insidental - $tot_potongan;

        $this->db->where('id_slip', (int)$id_slip)->update('gaji_slip', [
            'total_tunjangan_rutin'      => $tot_rutin,
            'total_tunjangan_insidental' => $tot_insidental,
            'total_potongan'             => $tot_potongan,
            'gaji_bersih'                => $gaji_bersih,
            'updated_at'                 => date('Y-m-d H:i:s')
        ]);

        // Update total periode
        $this->recalculate_periode_total($slip->id_periode);

        return true;
    }

    public function recalculate_periode_total($id_periode)
    {
        $id_periode = (int)$id_periode;
        $sum = $this->db->select_sum('gaji_bersih')
                        ->where('id_periode', $id_periode)
                        ->get('gaji_slip')
                        ->row();

        $total = ($sum && $sum->gaji_bersih !== null) ? (float)$sum->gaji_bersih : 0.00;

        $this->db->where('id_periode', $id_periode)->update('gaji_periode', [
            'total_pengeluaran' => $total,
            'updated_at'        => date('Y-m-d H:i:s')
        ]);

        return $total;
    }

    public function update_piket_slip($id_slip, $total_hari_piket)
    {
        $slip = $this->db->get_where('gaji_slip', ['id_slip' => (int)$id_slip])->row();
        if (!$slip) return false;

        $tot_hari = max(0, (int)$total_hari_piket);
        $rate_piket = (float)($slip->rate_piket ?? 0);
        if ($rate_piket <= 0) {
            $tarif = $this->get_pengaturan();
            $rate_piket = (float)($tarif->rate_piket_default ?? 7000);
        }
        $honor_piket = $tot_hari * $rate_piket;

        $this->db->where('id_slip', (int)$id_slip)->update('gaji_slip', [
            'total_hari_piket' => $tot_hari,
            'rate_piket'       => $rate_piket,
            'honor_piket'      => $honor_piket,
            'updated_at'       => date('Y-m-d H:i:s')
        ]);

        $this->recalculate_single_slip($id_slip);
        return true;
    }

    public function update_literasi_slip($id_slip, $total_hari_literasi_pagi, $total_hari_literasi_siang = null)
    {
        $slip = $this->db->get_where('gaji_slip', ['id_slip' => (int)$id_slip])->row();
        if (!$slip) return false;

        $tarif = $this->get_pengaturan();

        if ($total_hari_literasi_siang === null) {
            $tot_pagi  = max(0, (int)$total_hari_literasi_pagi);
            $tot_siang = 0;
        } else {
            $tot_pagi  = max(0, (int)$total_hari_literasi_pagi);
            $tot_siang = max(0, (int)$total_hari_literasi_siang);
        }

        $rate_pagi  = (float)($slip->rate_literasi_pagi ?? 0);
        $rate_siang = (float)($slip->rate_literasi_siang ?? 0);

        if ($rate_pagi <= 0) {
            $rate_pagi = (float)($tarif['rate_literasi_pagi_default'] ?? 7000);
        }
        if ($rate_siang <= 0) {
            $rate_siang = (float)($tarif['rate_literasi_siang_default'] ?? 7000);
        }

        $honor_pagi            = $tot_pagi * $rate_pagi;
        $honor_siang           = $tot_siang * $rate_siang;
        $tot_literasi          = $tot_pagi + $tot_siang;
        $honor_literasi        = $honor_pagi + $honor_siang;
        $rate_literasi_default = (float)($tarif['rate_literasi_default'] ?? 7000);

        $this->db->where('id_slip', (int)$id_slip)->update('gaji_slip', [
            'total_hari_literasi_pagi'  => $tot_pagi,
            'rate_literasi_pagi'        => $rate_pagi,
            'honor_literasi_pagi'       => $honor_pagi,
            'total_hari_literasi_siang' => $tot_siang,
            'rate_literasi_siang'       => $rate_siang,
            'honor_literasi_siang'      => $honor_siang,
            'total_hari_literasi'       => $tot_literasi,
            'rate_literasi'             => $rate_literasi_default,
            'honor_literasi'            => $honor_literasi,
            'updated_at'                => date('Y-m-d H:i:s')
        ]);

        $this->recalculate_single_slip($id_slip);
        return true;
    }

    // =========================================================================
    // HELPER TERBILANG RUPIAH
    // =========================================================================
    public function terbilang($angka)
    {
        $angka = abs((float)$angka);
        $baca = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
            'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'
        ];
        $terbilang = '';

        if ($angka < 12) {
            $terbilang = ' ' . $baca[(int)$angka];
        } elseif ($angka < 20) {
            $terbilang = $this->terbilang($angka - 10) . ' Belas';
        } elseif ($angka < 100) {
            $terbilang = $this->terbilang($angka / 10) . ' Puluh' . $this->terbilang($angka % 10);
        } elseif ($angka < 200) {
            $terbilang = ' Seratus' . $this->terbilang($angka - 100);
        } elseif ($angka < 1000) {
            $terbilang = $this->terbilang($angka / 100) . ' Ratus' . $this->terbilang($angka % 100);
        } elseif ($angka < 2000) {
            $terbilang = ' Seribu' . $this->terbilang($angka - 1000);
        } elseif ($angka < 1000000) {
            $terbilang = $this->terbilang($angka / 1000) . ' Ribu' . $this->terbilang($angka % 1000);
        } elseif ($angka < 1000000000) {
            $terbilang = $this->terbilang($angka / 1000000) . ' Juta' . $this->terbilang($angka % 1000000);
        } elseif ($angka < 1000000000000) {
            $terbilang = $this->terbilang($angka / 1000000000) . ' Miliar' . $this->terbilang(fmod($angka, 1000000000));
        } elseif ($angka < 1000000000000000) {
            $terbilang = $this->terbilang($angka / 1000000000000) . ' Triliun' . $this->terbilang(fmod($angka, 1000000000000));
        }

        return trim($terbilang);
    }

    /**
     * Ambil kop surat khusus SMP Miftahul Khoer yang telah disetting
     */
    public function get_kop_smp()
    {
        $kop = $this->db->query("SELECT * FROM surat_kop WHERE (nama_kop LIKE '%smp%' OR nama_lembaga LIKE '%smp%') AND status = 'Aktif' ORDER BY id_kop_surat ASC LIMIT 1")->row();
        if (!$kop) {
            $kop = $this->db->query("SELECT * FROM surat_kop WHERE (nama_kop LIKE '%smp%' OR nama_lembaga LIKE '%smp%') ORDER BY id_kop_surat ASC LIMIT 1")->row();
        }
        if (!$kop) {
            $kop = $this->get_kop_yayasan();
        }
        return $kop;
    }

    /**
     * Ambil kop surat khusus Yayasan yang telah disetting
     */
    public function get_kop_yayasan()
    {
        // 1. Cari kop surat dengan nama / naungan / nama lembaga terkait Yayasan yang berstatus Aktif
        $kop = $this->db->query("SELECT * FROM surat_kop WHERE (nama_kop LIKE '%yayasan%' OR naungan LIKE '%yayasan%' OR nama_lembaga LIKE '%yayasan%') AND status = 'Aktif' ORDER BY id_kop_surat ASC LIMIT 1")->row();
        
        // 2. Jika tidak ada yang berstatus aktif, cari kop yayasan apa saja
        if (!$kop) {
            $kop = $this->db->query("SELECT * FROM surat_kop WHERE (nama_kop LIKE '%yayasan%' OR naungan LIKE '%yayasan%' OR nama_lembaga LIKE '%yayasan%') ORDER BY id_kop_surat ASC LIMIT 1")->row();
        }

        // 3. Fallback ke kop surat aktif pertama
        if (!$kop) {
            $kop = $this->db->get_where('surat_kop', ['status' => 'Aktif'])->row();
        }

        // 4. Fallback ke row pertama surat_kop
        if (!$kop) {
            $kop = $this->db->get('surat_kop')->row();
        }

        return $kop;
    }

    /**
     * Ambil nama kota dari lembaga Yayasan untuk penanggalan tanda tangan slip
     * Contoh: "Kab. Ciamis"
     */
    public function get_kota_yayasan()
    {
        // 1. Cek dari tabel lembaga untuk jenis Yayasan atau nama mengandung Yayasan
        $lembaga = $this->db->query("SELECT * FROM lembaga WHERE jenis_lembaga = 'Yayasan' OR nama_lembaga LIKE '%yayasan%' LIMIT 1")->row();
        if ($lembaga && !empty($lembaga->kabupaten)) {
            $raw_kab = trim($lembaga->kabupaten);
            if (stripos($raw_kab, 'KAB.') === 0) {
                return 'Kab. ' . ucwords(strtolower(trim(substr($raw_kab, 4))));
            } elseif (stripos($raw_kab, 'KABUPATEN') === 0) {
                return 'Kab. ' . ucwords(strtolower(trim(substr($raw_kab, 9))));
            } elseif (stripos($raw_kab, 'KOTA') === 0) {
                return 'Kota ' . ucwords(strtolower(trim(substr($raw_kab, 4))));
            } else {
                return 'Kab. ' . ucwords(strtolower($raw_kab));
            }
        }

        // 2. Fallback: Cek dari teks alamat pada kop surat yayasan
        $kop = $this->get_kop_yayasan();
        if ($kop && !empty($kop->alamat)) {
            if (preg_match('/(?:Kabupaten|Kab\.)\s+([A-Za-z\s]+?)(?:Provinsi|Prov\.|\d{5}|$)/i', $kop->alamat, $matches)) {
                return 'Kab. ' . ucwords(strtolower(trim($matches[1])));
            }
        }

        // 3. Fallback: Cek row pertama tabel lembaga apa saja jika ada
        $lembaga_any = $this->db->get('lembaga')->row();
        if ($lembaga_any && !empty($lembaga_any->kabupaten)) {
            $raw_kab = trim($lembaga_any->kabupaten);
            if (stripos($raw_kab, 'KAB.') === 0) {
                return 'Kab. ' . ucwords(strtolower(trim(substr($raw_kab, 4))));
            } elseif (stripos($raw_kab, 'KABUPATEN') === 0) {
                return 'Kab. ' . ucwords(strtolower(trim(substr($raw_kab, 9))));
            } elseif (stripos($raw_kab, 'KOTA') === 0) {
                return 'Kota ' . ucwords(strtolower(trim(substr($raw_kab, 4))));
            } else {
                return 'Kab. ' . ucwords(strtolower($raw_kab));
            }
        }

        return 'Kab. Ciamis';
    }

    /**
     * Parse and sanitize nominal input without limits.
     * Supports raw numbers, string formatted rupiah (e.g. 10.000.000 or 25,000,000),
     * and handles tens/hundreds of millions safely.
     */
    public function clean_nominal($value)
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        $str = trim((string)$value);
        if ($str === '') return 0.0;

        $clean = preg_replace('/[^\d.,]/', '', $str);
        if ($clean === '') return 0.0;

        if (strpos($clean, '.') !== false && strpos($clean, ',') !== false) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (strpos($clean, '.') !== false) {
            if (substr_count($clean, '.') > 1) {
                $clean = str_replace('.', '', $clean);
            } else {
                $parts = explode('.', $clean);
                if (isset($parts[1]) && strlen($parts[1]) === 3) {
                    $clean = str_replace('.', '', $clean);
                }
            }
        } elseif (strpos($clean, ',') !== false) {
            if (substr_count($clean, ',') > 1) {
                $clean = str_replace(',', '', $clean);
            } else {
                $parts = explode(',', $clean);
                if (isset($parts[1]) && strlen($parts[1]) === 3) {
                    $clean = str_replace(',', '', $clean);
                } else {
                    $clean = str_replace(',', '.', $clean);
                }
            }
        }

        return (float)$clean;
    }

    /**
     * Ensure a slip record exists for a PTK in a given period.
     * If not found, creates an initial slip record with calculated realtime data
     * so that additional allowances can be attached and tracked properly.
     */
    public function ensure_slip_exists($id_periode, $id_ptk)
    {
        $existing = $this->db->get_where('gaji_slip', [
            'id_periode' => (int)$id_periode,
            'id_ptk'     => (int)$id_ptk
        ])->row();

        if ($existing) {
            return (int)$existing->id_slip;
        }

        $periode = $this->get_periode_by_id($id_periode);
        if (!$periode) return false;

        $ptk = $this->get_ptk_by_id($id_ptk);
        if (!$ptk) return false;

        // Ambil rincian realtime (KBM, transport, piket, literasi, tunjangan rutin)
        $rt = $this->get_realtime_ptk($id_ptk, $periode->bulan, $periode->tahun, $periode->tanggal_mulai, $periode->tanggal_selesai);

        // Hitung nomor urut slip pada periode ini
        $count = $this->db->where('id_periode', (int)$id_periode)->count_all_results('gaji_slip');
        $nomor_urut = $count + 1;
        $nomor_slip = ($periode->status === 'Final' || $periode->status === 'Dibayarkan')
            ? sprintf('SLIP/%04d%02d/%03d', $periode->tahun, $periode->bulan, $nomor_urut)
            : sprintf('DRAFT/%04d%02d/%03d', $periode->tahun, $periode->bulan, $nomor_urut);

        $metode = (!empty($ptk->nomor_rekening)) ? 'Transfer' : 'Tunai';

        $slip_payload = [
            'id_periode'                => (int)$id_periode,
            'id_ptk'                    => (int)$id_ptk,
            'nomor_slip'                => $nomor_slip,
            'gaji_pokok'                => $rt['gaji_pokok'] ?? 0,
            'total_jam_hadir'           => $rt['tot_jam_hadir'] ?? 0,
            'honor_jam_hadir'           => $rt['honor_jam_hadir'] ?? 0,
            'total_jam_titip_asli'      => $rt['tot_jam_titip_asli'] ?? 0,
            'honor_jam_titip_asli'      => $rt['honor_jam_titip_asli'] ?? 0,
            'total_jam_pengganti_titip' => $rt['tot_jam_pengganti_titip'] ?? 0,
            'honor_jam_pengganti_titip' => $rt['honor_pengganti_titip'] ?? 0,
            'total_jam_pengganti_penuh' => $rt['tot_jam_pengganti_penuh'] ?? 0,
            'honor_jam_pengganti_penuh' => $rt['honor_pengganti_penuh'] ?? 0,
            'total_hari_transport'      => $rt['tot_hari_transport'] ?? 0,
            'rate_transport'            => $rt['rate_transport'] ?? 0,
            'honor_transport'           => $rt['honor_transport'] ?? 0,
            'total_hari_piket'          => $rt['tot_hari_piket'] ?? 0,
            'rate_piket'                => $rt['rate_piket'] ?? 0,
            'honor_piket'               => $rt['honor_piket'] ?? 0,
            'total_hari_literasi_pagi'  => $rt['tot_hari_literasi_pagi'] ?? 0,
            'rate_literasi_pagi'        => $rt['rate_literasi_pagi'] ?? 0,
            'honor_literasi_pagi'       => $rt['honor_literasi_pagi'] ?? 0,
            'total_hari_literasi_siang' => $rt['tot_hari_literasi_siang'] ?? 0,
            'rate_literasi_siang'       => $rt['rate_literasi_siang'] ?? 0,
            'honor_literasi_siang'      => $rt['honor_literasi_siang'] ?? 0,
            'total_hari_literasi'       => $rt['tot_hari_literasi'] ?? 0,
            'rate_literasi'             => $rt['rate_literasi'] ?? 0,
            'honor_literasi'            => $rt['honor_literasi'] ?? 0,
            'total_tunjangan_rutin'     => $rt['tot_tunjangan_rutin'] ?? 0,
            'total_tunjangan_insidental'=> 0,
            'total_potongan'            => 0,
            'gaji_bersih'               => $rt['estimasi_total'] ?? 0,
            'status_pembayaran'         => ($periode->status === 'Dibayarkan') ? 'Dibayar' : (($periode->status === 'Final') ? 'Pending' : 'Draft'),
            'metode_pembayaran'         => $metode,
            'updated_at'                => date('Y-m-d H:i:s')
        ];

        $this->db->insert('gaji_slip', $slip_payload);
        $new_id_slip = (int)$this->db->insert_id();

        if (!empty($rt['tunjangan_rutin'])) {
            foreach ($rt['tunjangan_rutin'] as $tr) {
                $this->db->insert('gaji_slip_detail', [
                    'id_slip'    => $new_id_slip,
                    'jenis'      => 'Tunjangan_Rutin',
                    'nama_item'  => $tr->nama_tunjangan,
                    'nominal'    => $tr->nominal,
                    'keterangan' => $tr->keterangan
                ]);
            }
        }

        $this->recalculate_periode_total($id_periode);

        return $new_id_slip;
    }
}
