<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Presensi extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        ifPermissions('menu_presensi');
        $this->load->database();
    }

    // =========================================================================
    // HELPER: Agregasi raw data presensi menjadi status ringkasan per hari
    // Return: array keyed by id_user => [ 'YYYY-MM-DD' => { status, keterangan, jam_dhuha, jam_dzuhur } ]
    // =========================================================================
    private function _aggregasi_presensi($tipe_user, $user_list, $year, $month)
    {
        if (empty($user_list)) return ['by_id' => [], 'by_pin' => []];

        $id_user_list = [];
        $pin_list     = [];

        foreach ($user_list as $s) {
            $user_id = 0;
            if ($tipe_user === 'ptk') {
                if (isset($s->id_ptk)) $user_id = intval($s->id_ptk);
                if (!empty($s->niy))   $pin_list[] = "'" . $this->db->escape_str($s->niy) . "'";
            } else {
                if (isset($s->id_siswa)) $user_id = intval($s->id_siswa);
                if (!empty($s->nipd))    $pin_list[] = "'" . $this->db->escape_str($s->nipd) . "'";
            }

            if ($user_id > 0) {
                $id_user_list[] = $user_id;
            }
        }

        $id_user_list = array_unique($id_user_list);
        $pin_list     = array_unique($pin_list);

        $where_cond = [];
        $where_cond[] = "tipe_user = " . $this->db->escape($tipe_user);
        if (!empty($pin_list)) {
            $where_cond[] = "pin IN (" . implode(',', $pin_list) . ")";
        } else {
            $where_cond[] = "1=0";
        }

        $where_sql = "(" . implode(" AND ", $where_cond) . ")";

        if ($tipe_user === 'ptk') {
            // Ketentuan Presensi Guru: Cukup 1 kali atau lebih tap dalam 1 hari = 'Hadir' (keterangan NULL)
            $sql = "
                SELECT
                    id_user,
                    pin,
                    tanggal,
                    MIN(jam_scan) AS jam_dhuha,
                    MAX(jam_scan) AS jam_dzuhur,
                    'Hadir' AS status,
                    NULL AS keterangan,
                    COUNT(*) AS total_tap
                FROM presensi_harian
                WHERE {$where_sql}
                  AND YEAR(tanggal)  = ?
                  AND MONTH(tanggal) = ?
                GROUP BY id_user, pin, tanggal
            ";
            $result = $this->db->query($sql, [$year, $month])->result();
        } else {
            // Ketentuan Presensi Siswa: Dhuha vs Dzuhur
            $sql = "
                SELECT
                    id_user,
                    pin,
                    tanggal,
                    MIN(CASE WHEN sesi = 'dhuha'  THEN jam_scan END) AS jam_dhuha,
                    MIN(CASE WHEN sesi = 'dzuhur' THEN jam_scan END) AS jam_dzuhur,
                    CASE
                        WHEN MAX(CASE WHEN sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1
                         AND MAX(CASE WHEN sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1
                            THEN 'Hadir'
                        WHEN MAX(CASE WHEN sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1
                            THEN 'Hadir'
                        WHEN MAX(CASE WHEN sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1
                            THEN 'Hadir'
                        ELSE 'Hadir'
                    END AS status,
                    CASE
                        WHEN MAX(CASE WHEN sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1
                         AND MAX(CASE WHEN sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1
                            THEN NULL
                        WHEN MAX(CASE WHEN sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1
                            THEN 'Hanya Dhuha'
                        WHEN MAX(CASE WHEN sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1
                            THEN 'Hanya Dzuhur'
                        ELSE NULL
                    END AS keterangan,
                    COUNT(*) AS total_tap
                FROM presensi_harian
                WHERE {$where_sql}
                  AND YEAR(tanggal)  = ?
                  AND MONTH(tanggal) = ?
                GROUP BY id_user, pin, tanggal
            ";
            $result = $this->db->query($sql, [$year, $month])->result();
        }

        $matrix_by_id  = [];
        $matrix_by_pin = [];

        foreach ($result as $row) {
            if ($row->id_user > 0) {
                $matrix_by_id[$row->id_user][$row->tanggal] = $row;
            }
            if (!empty($row->pin)) {
                $pin_val = (string)$row->pin;
                $matrix_by_pin[$pin_val][$row->tanggal] = $row;
                $matrix_by_pin[ltrim($pin_val, '0')][$row->tanggal] = $row;
                $matrix_by_pin[(string)intval($pin_val)][$row->tanggal] = $row;
            }
        }

        // Ambil dan gabungkan data dari presensi_override agar status manual (Sakit, Izin, Alfa) ter-render dengan benar
        if ($this->db->table_exists('presensi_override')) {
            $this->db->where('tipe_user', $tipe_user);
            if (!empty($id_user_list)) {
                $this->db->where_in('id_user', $id_user_list);
            }
            $this->db->where('YEAR(tanggal)', $year);
            $this->db->where('MONTH(tanggal)', $month);
            $overrides = $this->db->get('presensi_override')->result();
            
            foreach ($overrides as $ov) {
                if (isset($matrix_by_id[$ov->id_user][$ov->tanggal])) {
                    $matrix_by_id[$ov->id_user][$ov->tanggal]->status = $ov->status;
                    $matrix_by_id[$ov->id_user][$ov->tanggal]->keterangan = $ov->keterangan;
                } else {
                    $row = new stdClass();
                    $row->id_user = $ov->id_user;
                    $row->pin = $ov->pin;
                    $row->tanggal = $ov->tanggal;
                    $row->status = $ov->status;
                    $row->keterangan = $ov->keterangan;
                    $row->jam_dhuha = null;
                    $row->jam_dzuhur = null;
                    $matrix_by_id[$ov->id_user][$ov->tanggal] = $row;
                }
                
                if (!empty($ov->pin)) {
                    $pin_val = (string)$ov->pin;
                    
                    $pins_to_update = [
                        $pin_val,
                        ltrim($pin_val, '0') === '' ? '0' : ltrim($pin_val, '0'),
                        (string)intval($pin_val)
                    ];
                    
                    foreach ($pins_to_update as $p_val) {
                        if (isset($matrix_by_pin[$p_val][$ov->tanggal])) {
                            $matrix_by_pin[$p_val][$ov->tanggal]->status = $ov->status;
                            $matrix_by_pin[$p_val][$ov->tanggal]->keterangan = $ov->keterangan;
                        } else {
                            $row = new stdClass();
                            $row->id_user = $ov->id_user;
                            $row->pin = $ov->pin;
                            $row->tanggal = $ov->tanggal;
                            $row->status = $ov->status;
                            $row->keterangan = $ov->keterangan;
                            $row->jam_dhuha = null;
                            $row->jam_dzuhur = null;
                            $matrix_by_pin[$p_val][$ov->tanggal] = $row;
                        }
                    }
                }
            }
        }

        return [
            'by_id'  => $matrix_by_id,
            'by_pin' => $matrix_by_pin
        ];
    }

    // =========================================================================
    // HELPER: Ambil presensi harian hari ini (join aggregasi)
    // =========================================================================
    private function _presensi_hari_ini($tipe_user, $tanggal, $join_table, $join_key, $join_name_col, $join_extra_col = null)
    {
        $extra_select = $join_extra_col ? ", u.{$join_extra_col}" : '';

        if ($tipe_user === 'ptk') {
            $join_cond = "p.pin IS NOT NULL AND p.pin != '' AND (u.niy = p.pin OR ltrim(u.niy, '0') = ltrim(p.pin, '0'))";
        } else {
            $join_cond = "p.pin IS NOT NULL AND p.pin != '' AND (u.nipd = p.pin OR ltrim(u.nipd, '0') = ltrim(p.pin, '0'))";
        }

        $sql = "
            SELECT
                p.id_user,
                p.pin,
                p.tanggal,
                u.{$join_name_col}{$extra_select},
                MIN(CASE WHEN p.sesi = 'dhuha'  THEN p.jam_scan END) AS jam_dhuha,
                MIN(CASE WHEN p.sesi = 'dzuhur' THEN p.jam_scan END) AS jam_dzuhur,
                COUNT(p.id_presensi) AS total_tap,
                CASE
                    WHEN MAX(CASE WHEN p.sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1
                     AND MAX(CASE WHEN p.sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1 THEN 'Hadir'
                    WHEN MAX(CASE WHEN p.sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1   THEN 'Hadir'
                    WHEN MAX(CASE WHEN p.sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1   THEN 'Hadir'
                    ELSE 'Hadir'
                END AS status,
                CASE
                    WHEN MAX(CASE WHEN p.sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1
                     AND MAX(CASE WHEN p.sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1 THEN NULL
                    WHEN MAX(CASE WHEN p.sesi = 'dhuha'  THEN 1 ELSE 0 END) = 1   THEN 'Hanya Dhuha'
                    WHEN MAX(CASE WHEN p.sesi = 'dzuhur' THEN 1 ELSE 0 END) = 1   THEN 'Hanya Dzuhur'
                    ELSE NULL
                END AS keterangan
            FROM presensi_harian p
            JOIN {$join_table} u ON ({$join_cond})
            WHERE p.tanggal = ?
              AND p.tipe_user = ?
            GROUP BY u.{$join_key}, p.tanggal
            ORDER BY jam_dhuha ASC
        ";

        return $this->db->query($sql, [$tanggal, $tipe_user])->result();
    }

    // =========================================================================
    // HELPER: Ambil daftar bulan dari absensi_tanggal + pastikan bulan berjalan
    // selalu tampil meskipun belum ada data di absensi_tanggal
    // =========================================================================
    private function _get_bulan_list()
    {
        $rows = [];

        // Hanya query jika tabel absensi_tanggal sudah ada
        if ($this->db->table_exists('absensi_tanggal')) {
            $query = $this->db
                ->select("DISTINCT(DATE_FORMAT(tanggal_absensi, '%Y-%m')) as bulan_tahun")
                ->from('absensi_tanggal')
                ->order_by('bulan_tahun', 'DESC')
                ->get();
            if ($query !== false) {
                $rows = $query->result();
            }
        }

        $bulan_berjalan = date('Y-m'); // contoh: '2026-07'

        // Cek apakah bulan berjalan sudah ada di list
        $sudah_ada = false;
        foreach ($rows as $b) {
            if ($b->bulan_tahun === $bulan_berjalan) {
                $sudah_ada = true;
                break;
            }
        }

        // Jika belum ada, sisipkan di urutan pertama (paling atas)
        if (!$sudah_ada) {
            $obj = new stdClass();
            $obj->bulan_tahun = $bulan_berjalan;
            array_unshift($rows, $obj);
        }

        return $rows;
    }

    // =========================================================================
    // HELPER: Ambil daftar bulan berdasarkan Tahun Pelajaran & Semester Aktif
    // Semester 1: Juli [tahun_awal] s.d. Desember [tahun_awal]
    // Semester 2: Januari [tahun_akhir] s.d. Juni [tahun_akhir]
    // =========================================================================
    private function _get_bulan_list_aktif()
    {
        $ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        if (!$ta) {
            $ta = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->row();
        }

        if (!$ta) {
            $curr_y = date('Y');
            $ta = (object)[
                'tahun_pelajaran' => $curr_y . '/' . ($curr_y + 1),
                'semester'        => 'Semester 1'
            ];
        }

        preg_match_all('/\d{4}/', (string)$ta->tahun_pelajaran, $matches);
        $tahun_awal  = isset($matches[0][0]) ? (int)$matches[0][0] : (int)date('Y');
        $tahun_akhir = isset($matches[0][1]) ? (int)$matches[0][1] : $tahun_awal + 1;

        $sem_str = strtolower((string)$ta->semester);
        $is_semester_2 = (strpos($sem_str, '2') !== false || strpos($sem_str, 'genap') !== false);

        $b_names = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
            '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];

        $bulan_list = [];

        if ($is_semester_2) {
            // Semester 2: Januari - Juni (Tahun Kedua)
            $months = ['01', '02', '03', '04', '05', '06'];
            foreach ($months as $m) {
                $ym = sprintf('%04d-%s', $tahun_akhir, $m);
                $bulan_list[] = (object)[
                    'bulan_tahun' => $ym,
                    'nama_bulan'  => $b_names[$m] . ' ' . $tahun_akhir
                ];
            }
        } else {
            // Semester 1: Juli - Desember (Tahun Awal)
            $months = ['07', '08', '09', '10', '11', '12'];
            foreach ($months as $m) {
                $ym = sprintf('%04d-%s', $tahun_awal, $m);
                $bulan_list[] = (object)[
                    'bulan_tahun' => $ym,
                    'nama_bulan'  => $b_names[$m] . ' ' . $tahun_awal
                ];
            }
        }

        return [
            'bulan_list' => $bulan_list,
            'ta_active'  => $ta
        ];
    }

    // =========================================================================
    // Halaman Rekap Presensi Siswa (Grid Rombel Bulanan)
    // =========================================================================
    public function siswa()
    {
        $this->page_data['page']->title       = 'Presensi Siswa';
        $this->page_data['page']->titleUrl    = 'presensi/siswa';
        $this->page_data['page']->subtitle    = 'Rekap Presensi Siswa';
        $this->page_data['page']->subtitleUrl = 'presensi/siswa';
        $this->page_data['page']->icon        = 'solar:users-group-two-rounded-linear';

        // --- Rekap Bulanan Grid ---
        $rombel_list = $this->db
            ->select('DISTINCT(rombel) as rombel')
            ->from('siswa')
            ->where('rombel !=', '')
            ->order_by('rombel', 'ASC')
            ->get()->result();
        $this->page_data['rombel_list'] = $rombel_list;

        // Ambil daftar bulan berdasarkan Tahun Pelajaran & Semester Aktif
        $ta_data = $this->_get_bulan_list_aktif();
        $bulan_list = $ta_data['bulan_list'];
        $this->page_data['bulan_list'] = $bulan_list;
        $this->page_data['ta_active']  = $ta_data['ta_active'];

        $selected_rombel = $this->input->get('rombel');
        $selected_month  = $this->input->get('bulan_tahun'); // format: Y-m

        // Default ke rombel pertama jika belum ada yang dipilih
        if (empty($selected_rombel) && !empty($rombel_list)) {
            $selected_rombel = $rombel_list[0]->rombel;
        }

        // Default ke bulan berjalan jika ada di list, atau bulan pertama dari list
        if (empty($selected_month) && !empty($bulan_list)) {
            $current_ym = date('Y-m');
            $found_curr = false;
            foreach ($bulan_list as $bl) {
                if ($bl->bulan_tahun === $current_ym) {
                    $selected_month = $current_ym;
                    $found_curr = true;
                    break;
                }
            }
            if (!$found_curr) {
                $selected_month = $bulan_list[0]->bulan_tahun;
            }
        }

        if ($selected_rombel && $selected_month) {
            $year  = substr($selected_month, 0, 4);
            $month = substr($selected_month, 5, 2);

            // Daftar tanggal efektif bulan ini
            $tanggal_list = [];

            // 1. Cek dari pembelajaran_hari_efektif
            if ($this->db->table_exists('pembelajaran_hari_efektif')) {
                $this->db->where('YEAR(tanggal)', $year);
                $this->db->where('MONTH(tanggal)', $month);
                $this->db->order_by('tanggal', 'ASC');
                $q = $this->db->get('pembelajaran_hari_efektif');
                if ($q && $q->num_rows() > 0) {
                    foreach ($q->result() as $r) {
                        $obj = new stdClass();
                        $obj->tanggal_absensi = $r->tanggal;
                        $obj->status          = $r->status;
                        $obj->keterangan      = $r->keterangan;
                        $tanggal_list[] = $obj;
                    }
                }
            }

            // 2. Cek dari absensi_tanggal jika masih kosong
            if (empty($tanggal_list) && $this->db->table_exists('absensi_tanggal')) {
                $this->db->where('YEAR(tanggal_absensi)', $year);
                $this->db->where('MONTH(tanggal_absensi)', $month);
                $this->db->order_by('tanggal_absensi', 'ASC');
                $q = $this->db->get('absensi_tanggal');
                if ($q && $q->num_rows() > 0) {
                    $tanggal_list = $q->result();
                }
            }

            // 3. Fallback jika kedua tabel di atas belum di-generate untuk bulan terpilih:
            if (empty($tanggal_list)) {
                $total_days = date('t', strtotime("{$year}-{$month}-01"));
                for ($d = 1; $d <= $total_days; $d++) {
                    $date_str = sprintf('%04d-%02d-%02d', $year, $month, $d);
                    $day_of_week = date('N', strtotime($date_str)); // 7 = Minggu
                    
                    $obj = new stdClass();
                    $obj->tanggal_absensi = $date_str;
                    $obj->status          = ($day_of_week == 7) ? 'Libur' : 'Efektif';
                    $obj->keterangan      = ($day_of_week == 7) ? 'Hari Minggu' : '';
                    $tanggal_list[] = $obj;
                }
            }
            $this->page_data['tanggal_list'] = $tanggal_list;

            // Daftar siswa di rombel terpilih
            $show_menginduk = $this->input->get('show_menginduk') == '1';
            $menginduk_ids  = [];
            if (!$show_menginduk && $this->db->table_exists('kelas_jauh_siswa')) {
                $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
                if ($q_kj && $q_kj->num_rows() > 0) {
                    $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
                }
            }

            $this->db->where('rombel', $selected_rombel);
            if (!empty($menginduk_ids)) {
                $this->db->where_not_in('id_siswa', $menginduk_ids);
            }

            $this->db->order_by('nama_siswa', 'ASC');
            $siswa_list = $this->db->get('siswa')->result();
            $this->page_data['siswa_list']     = $siswa_list;
            $this->page_data['show_menginduk'] = $show_menginduk;

            // Agregasi presensi raw → matrix
            $agg_res = $this->_aggregasi_presensi('siswa', $siswa_list, $year, $month);
            $this->page_data['presensi_matrix']        = $agg_res['by_id'];
            $this->page_data['presensi_matrix_by_pin'] = $agg_res['by_pin'];

            $this->page_data['selected_rombel'] = $selected_rombel;
            $this->page_data['selected_month']  = $selected_month;
        }

        $this->page_data['lembaga_list'] = $this->db->order_by('nama_lembaga', 'ASC')->get('lembaga')->result();

        $this->load->view('presensi/v_siswa', $this->page_data);
    }

    // =========================================================================
    // Download / Ekspor PDF Presensi Seluruh Rombel Per Lembaga (Tanpa Kop & TTD)
    // =========================================================================
    public function download_lembaga_pdf()
    {
        $id_lembaga     = (int) $this->input->get('id_lembaga');
        $selected_month = $this->input->get('bulan_tahun');
        $show_menginduk = $this->input->get('show_menginduk') == '1';

        if (!$id_lembaga || empty($selected_month)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Harap pilih Lembaga dan Bulan terlebih dahulu.');
            redirect('presensi/siswa');
            return;
        }

        $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
        if (!$lembaga) {
            show_404();
        }

        $year  = substr($selected_month, 0, 4);
        $month = substr($selected_month, 5, 2);

        // Format nama bulan
        $b_names = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
            '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $nama_bulan_str = isset($b_names[$month]) ? ($b_names[$month] . ' ' . $year) : $selected_month;
        $judul_bulan = 'BULAN ' . strtoupper($nama_bulan_str);

        // 1. Ambil daftar tanggal efektif/hari libur pada bulan terpilih
        $tanggal_list = [];
        if ($this->db->table_exists('pembelajaran_hari_efektif')) {
            $this->db->where('YEAR(tanggal)', $year);
            $this->db->where('MONTH(tanggal)', $month);
            $this->db->order_by('tanggal', 'ASC');
            $q = $this->db->get('pembelajaran_hari_efektif');
            if ($q && $q->num_rows() > 0) {
                foreach ($q->result() as $r) {
                    $obj = new stdClass();
                    $obj->tanggal_absensi = $r->tanggal;
                    $obj->status          = $r->status;
                    $obj->keterangan      = $r->keterangan;
                    $tanggal_list[] = $obj;
                }
            }
        }
        if (empty($tanggal_list) && $this->db->table_exists('absensi_tanggal')) {
            $this->db->where('YEAR(tanggal_absensi)', $year);
            $this->db->where('MONTH(tanggal_absensi)', $month);
            $this->db->order_by('tanggal_absensi', 'ASC');
            $q = $this->db->get('absensi_tanggal');
            if ($q && $q->num_rows() > 0) {
                $tanggal_list = $q->result();
            }
        }
        if (empty($tanggal_list)) {
            $total_days = date('t', strtotime("{$year}-{$month}-01"));
            for ($d = 1; $d <= $total_days; $d++) {
                $date_str = sprintf('%04d-%02d-%02d', $year, $month, $d);
                $day_of_week = date('N', strtotime($date_str));
                
                $obj = new stdClass();
                $obj->tanggal_absensi = $date_str;
                $obj->status          = ($day_of_week == 7) ? 'Libur' : 'Efektif';
                $obj->keterangan      = ($day_of_week == 7) ? 'Hari Minggu' : '';
                $tanggal_list[] = $obj;
            }
        }

        // 2. Ambil seluruh pembelajaran / rombel aktif pada lembaga tersebut
        $this->db->select('p.id_pembelajaran, t.nama_tingkat, t.tingkat_angka, r.id_rombel, r.nama_rombel, tp.tahun_pelajaran, tp.semester');
        $this->db->from('pembelajaran p');
        $this->db->join('master_tingkat_sekolah t', 'p.id_tingkat_sekolah = t.id_tingkat_sekolah');
        $this->db->join('rombel r', 'p.id_rombel = r.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'p.id_tahun_pelajaran = tp.id_tahun_pelajaran');
        $this->db->where('p.id_lembaga', $id_lembaga);
        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $pembelajaran_list = $this->db->get()->result();

        $menginduk_ids = [];
        if (!$show_menginduk && $this->db->table_exists('kelas_jauh_siswa')) {
            $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
            if ($q_kj && $q_kj->num_rows() > 0) {
                $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
            }
        }

        $rekap_rombel_data = [];

        foreach ($pembelajaran_list as $pemb) {
            // Ambil daftar siswa
            $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.jenis_kelamin, s.rombel');
            $this->db->from('pembelajaran_siswa ps');
            $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
            $this->db->where('ps.id_pembelajaran', $pemb->id_pembelajaran);
            $this->db->where('s.status_keaktifan', 'Aktif');
            if (!empty($menginduk_ids)) {
                $this->db->where_not_in('s.id_siswa', $menginduk_ids);
            }
            $this->db->order_by('s.nama_siswa', 'ASC');
            $siswa_list = $this->db->get()->result();

            // Fallback: jika pembelajaran_siswa belum dimapping, cari via siswa.rombel
            if (empty($siswa_list)) {
                $rombel_candidates = [
                    $pemb->nama_rombel,
                    $pemb->nama_tingkat . ' - ' . $pemb->nama_rombel,
                    $pemb->nama_tingkat . ' ' . $pemb->nama_rombel
                ];
                $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.jenis_kelamin, s.rombel');
                $this->db->from('siswa s');
                $this->db->where_in('s.rombel', $rombel_candidates);
                $this->db->where('s.status_keaktifan', 'Aktif');
                if (!empty($menginduk_ids)) {
                    $this->db->where_not_in('s.id_siswa', $menginduk_ids);
                }
                $this->db->order_by('s.nama_siswa', 'ASC');
                $siswa_list = $this->db->get()->result();
            }

            if (empty($siswa_list)) {
                continue;
            }

            // Agregasi presensi siswa
            $agg = $this->_aggregasi_presensi('siswa', $siswa_list, $year, $month);

            // Format Judul Rombel
            $raw_rombel = $pemb->nama_tingkat . ' - ' . $pemb->nama_rombel;
            $rombel_upper = strtoupper(trim($raw_rombel));
            if (strpos($rombel_upper, 'KELAS') === 0) {
                $judul_rombel = "PRESENSI SISWA " . $rombel_upper;
            } else {
                $judul_rombel = "PRESENSI SISWA KELAS " . $rombel_upper;
            }

            $rekap_rombel_data[] = [
                'pembelajaran'           => $pemb,
                'judul_rombel'           => $judul_rombel,
                'siswa_list'             => $siswa_list,
                'presensi_matrix'        => $agg['by_id'],
                'presensi_matrix_by_pin' => $agg['by_pin'],
            ];
        }

        if (empty($rekap_rombel_data)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Tidak ditemukan data siswa aktif pada lembaga ' . html_escape($lembaga->nama_lembaga) . ' untuk periode ini.');
            redirect('presensi/siswa');
            return;
        }

        $pdf_data = [
            'lembaga'           => $lembaga,
            'selected_month'    => $selected_month,
            'judul_bulan'       => $judul_bulan,
            'tanggal_list'      => $tanggal_list,
            'rekap_rombel_data' => $rekap_rombel_data,
        ];

        $html = $this->load->view('presensi/v_siswa_lembaga_pdf', $pdf_data, true);

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $clean_lembaga_name = preg_replace('/[^A-Za-z0-9_\-]/', '_', $lembaga->nama_lembaga_singkat ?: $lembaga->nama_lembaga);
        $filename = 'Presensi_' . $clean_lembaga_name . '_' . $selected_month . '.pdf';
        $dompdf->stream($filename, ["Attachment" => 1]);
    }

    // =========================================================================
    // Halaman Rekap Presensi PTK (Grid Bulanan)
    // =========================================================================
    public function guru()
    {
        $this->page_data['page']->title       = 'Presensi PTK';
        $this->page_data['page']->titleUrl    = 'presensi/guru';
        $this->page_data['page']->subtitle    = 'Rekap Presensi PTK (Guru & Staf)';
        $this->page_data['page']->subtitleUrl = 'presensi/guru';
        $this->page_data['page']->icon        = 'icon-park-outline:user-business';

        // Ambil daftar bulan berdasarkan Tahun Pelajaran & Semester Aktif
        $ta_data = $this->_get_bulan_list_aktif();
        $bulan_list = $ta_data['bulan_list'];
        $this->page_data['bulan_list'] = $bulan_list;
        $this->page_data['ta_active']  = $ta_data['ta_active'];

        $selected_month = $this->input->get('bulan_tahun');

        // Default ke bulan berjalan jika ada di list, atau bulan pertama dari list
        if (empty($selected_month) && !empty($bulan_list)) {
            $current_ym = date('Y-m');
            $found_curr = false;
            foreach ($bulan_list as $bl) {
                if ($bl->bulan_tahun === $current_ym) {
                    $selected_month = $current_ym;
                    $found_curr = true;
                    break;
                }
            }
            if (!$found_curr) {
                $selected_month = $bulan_list[0]->bulan_tahun;
            }
        }

        if ($selected_month) {
            $year  = substr($selected_month, 0, 4);
            $month = substr($selected_month, 5, 2);

            // Daftar tanggal efektif bulan ini
            $tanggal_list = [];

            if ($this->db->table_exists('pembelajaran_hari_efektif')) {
                $this->db->where('YEAR(tanggal)', $year);
                $this->db->where('MONTH(tanggal)', $month);
                $this->db->order_by('tanggal', 'ASC');
                $q = $this->db->get('pembelajaran_hari_efektif');
                if ($q && $q->num_rows() > 0) {
                    foreach ($q->result() as $r) {
                        $obj = new stdClass();
                        $obj->tanggal_absensi = $r->tanggal;
                        $obj->status          = $r->status;
                        $obj->keterangan      = $r->keterangan;
                        $tanggal_list[] = $obj;
                    }
                }
            }

            if (empty($tanggal_list) && $this->db->table_exists('absensi_tanggal')) {
                $this->db->where('YEAR(tanggal_absensi)', $year);
                $this->db->where('MONTH(tanggal_absensi)', $month);
                $this->db->order_by('tanggal_absensi', 'ASC');
                $q = $this->db->get('absensi_tanggal');
                if ($q && $q->num_rows() > 0) {
                    $tanggal_list = $q->result();
                }
            }

            if (empty($tanggal_list)) {
                $total_days = date('t', strtotime("{$year}-{$month}-01"));
                for ($d = 1; $d <= $total_days; $d++) {
                    $date_str = sprintf('%04d-%02d-%02d', $year, $month, $d);
                    $day_of_week = date('N', strtotime($date_str));
                    
                    $obj = new stdClass();
                    $obj->tanggal_absensi = $date_str;
                    $obj->status          = ($day_of_week == 7) ? 'Libur' : 'Efektif';
                    $obj->keterangan      = ($day_of_week == 7) ? 'Hari Minggu' : '';
                    $tanggal_list[] = $obj;
                }
            }
            $this->page_data['tanggal_list'] = $tanggal_list;

            $this->db->where('status_keaktifan', 'Aktif');
            $this->db->order_by('nama_ptk', 'ASC');
            $guru_list = $this->db->get('ptk')->result();
            $this->page_data['guru_list'] = $guru_list;

            $agg_res = $this->_aggregasi_presensi('ptk', $guru_list, $year, $month);
            $this->page_data['presensi_matrix']        = $agg_res['by_id'];
            $this->page_data['presensi_matrix_by_pin'] = $agg_res['by_pin'];

            $this->page_data['selected_month'] = $selected_month;
        }

        $this->load->view('presensi/v_guru', $this->page_data);
    }

    // =========================================================================
    // PRESENSI PIKET
    // =========================================================================
    public function piket()
    {
        $this->_kegiatan_handler('piket');
    }

    // =========================================================================
    // PRESENSI LITERASI DHUHA (PAGI)
    // =========================================================================
    public function literasi_dhuha()
    {
        $this->_kegiatan_handler('literasi_dhuha');
    }

    // =========================================================================
    // PRESENSI LITERASI DZUHUR (SIANG)
    // =========================================================================
    public function literasi_dzuhur()
    {
        $this->_kegiatan_handler('literasi_dzuhur');
    }

    // =========================================================================
    // Handler Bersama untuk Presensi Kegiatan PTK (Piket, Literasi Dhuha, Dzuhur)
    // =========================================================================
    private function _kegiatan_handler($jenis)
    {
        $perm_code = 'presensi_' . $jenis;
        if (!hasPermissions($perm_code) && !hasPermissions('menu_presensi')) {
            redirect('dashboard');
            return;
        }

        $meta = [
            'piket' => [
                'title'       => 'Presensi Piket',
                'sub_title'   => 'Rekap Presensi Petugas Piket PTK',
                'icon'        => 'solar:shield-user-bold',
                'titleUrl'    => 'presensi/piket',
                'print_title' => 'REKAPITULASI PRESENSI PETUGAS PIKET',
                'field_hadir' => 'hadir_piket',
                'field_status'=> 'status_piket',
                'field_ket'   => 'keterangan_piket',
            ],
            'literasi_dhuha' => [
                'title'       => 'Presensi Literasi Dhuha',
                'sub_title'   => 'Rekap Presensi Literasi Dhuha (Pagi) PTK',
                'icon'        => 'solar:book-bookmark-bold',
                'titleUrl'    => 'presensi/literasi_dhuha',
                'print_title' => 'REKAPITULASI PRESENSI LITERASI DHUHA',
                'field_hadir' => 'hadir_literasi_pagi',
                'field_status'=> 'status_literasi_pagi',
                'field_ket'   => 'keterangan_literasi_pagi',
            ],
            'literasi_dzuhur' => [
                'title'       => 'Presensi Literasi Dzuhur',
                'sub_title'   => 'Rekap Presensi Literasi Dzuhur (Siang) PTK',
                'icon'        => 'solar:book-2-bold',
                'titleUrl'    => 'presensi/literasi_dzuhur',
                'print_title' => 'REKAPITULASI PRESENSI LITERASI DZUHUR',
                'field_hadir' => 'hadir_literasi_siang',
                'field_status'=> 'status_literasi_siang',
                'field_ket'   => 'keterangan_literasi_siang',
            ],
        ];

        if (!isset($meta[$jenis])) {
            show_404();
            return;
        }

        $cfg = $meta[$jenis];
        $this->page_data['page']->title       = $cfg['title'];
        $this->page_data['page']->titleUrl    = $cfg['titleUrl'];
        $this->page_data['page']->subtitle    = $cfg['sub_title'];
        $this->page_data['page']->subtitleUrl = $cfg['titleUrl'];
        $this->page_data['page']->icon        = $cfg['icon'];
        $this->page_data['jenis_kegiatan']    = $jenis;
        $this->page_data['cfg_kegiatan']      = $cfg;

        // Ambil daftar bulan pada tahun pelajaran yang aktif
        $ta_data = $this->_get_bulan_list_aktif();
        $this->page_data['bulan_list'] = $ta_data['bulan_list'];
        $this->page_data['ta_active']  = $ta_data['ta_active'];

        // Ambil filter bulan_tahun dari GET
        $selected_month = trim((string)$this->input->get('bulan_tahun'));

        // Default: bulan berjalan jika ada di daftar, atau elemen pertama bulan_list
        if (empty($selected_month)) {
            $cur_ym = date('Y-m');
            foreach ($ta_data['bulan_list'] as $bl) {
                if ($bl->bulan_tahun === $cur_ym) {
                    $selected_month = $cur_ym;
                    break;
                }
            }
            if (empty($selected_month) && !empty($ta_data['bulan_list'])) {
                $selected_month = $ta_data['bulan_list'][0]->bulan_tahun;
            }
        }

        $this->page_data['guru_list']       = [];
        $this->page_data['tanggal_list']    = [];
        $this->page_data['presensi_matrix'] = [];
        $this->page_data['judul_bulan']     = '';
        $this->page_data['selected_month']  = $selected_month;

        if (!empty($selected_month) && preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
            $year  = substr($selected_month, 0, 4);
            $month = substr($selected_month, 5, 2);

            $b_names = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                '05' => 'Mei',     '06' => 'Juni',     '07' => 'Juli',  '08' => 'Agustus',
                '09' => 'September','10' => 'Oktober',  '11' => 'November','12' => 'Desember'
            ];
            $this->page_data['judul_bulan'] = 'Bulan ' . ($b_names[$month] ?? $month) . ' ' . $year;

            // Ambil daftar tanggal & status hari efektif dari database
            $tanggal_list = $this->_get_tanggal_list_bulan($year, $month);
            $this->page_data['tanggal_list'] = $tanggal_list;

            // Ambil semua PTK yang statusnya Aktif
            $this->db->where('status_keaktifan', 'Aktif');
            $this->db->order_by('nama_ptk', 'ASC');
            $guru_list = $this->db->get('ptk')->result();
            $this->page_data['guru_list'] = $guru_list;

            // Agregasi presensi kegiatan dari gaji_ceklis_harian_kehadiran
            $f_hadir  = $cfg['field_hadir'];
            $f_status = $cfg['field_status'];
            $f_ket    = $cfg['field_ket'];

            $this->db->select("id, id_ptk, tanggal, {$f_hadir} AS is_hadir, {$f_status} AS status_keg, {$f_ket} AS ket_keg, catatan");
            $this->db->where('YEAR(tanggal)', $year);
            $this->db->where('MONTH(tanggal)', $month);
            $recs = $this->db->get('gaji_ceklis_harian_kehadiran')->result();

            $matrix = [];
            foreach ($recs as $r) {
                $pid = (int)$r->id_ptk;
                $tgl = $r->tanggal;
                $is_h = (int)($r->is_hadir ?? 0);
                $st   = $r->status_keg;
                $kt   = $r->ket_keg ?: $r->catatan;

                // Bila status kosong tapi hadir == 1, anggap 'Hadir'
                if (empty($st) && $is_h === 1) {
                    $st = 'Hadir';
                }

                if (!empty($st) || $is_h === 1) {
                    $matrix[$pid][$tgl] = (object)[
                        'status'     => $st ?: 'Hadir',
                        'keterangan' => $kt,
                        'is_hadir'   => $is_h,
                    ];
                }
            }
            $this->page_data['presensi_matrix'] = $matrix;
        }

        $this->load->view('presensi/v_kegiatan', $this->page_data);
    }

    // =========================================================================
    // Simpan Presensi Kegiatan Manual (Piket, Literasi Dhuha, Literasi Dzuhur)
    // =========================================================================
    public function simpan_kegiatan_manual()
    {
        $is_ajax = $this->input->is_ajax_request() || $this->input->post('is_ajax') == '1';

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            if (!hasPermissions('menu_presensi') && !hasPermissions('presensi_piket') && !hasPermissions('presensi_literasi_dhuha') && !hasPermissions('presensi_literasi_dzuhur')) {
                echo json_encode([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk mengubah data presensi kegiatan.'
                ]);
                return;
            }
        } else {
            ifPermissions('menu_presensi');
        }

        $jenis      = trim((string)$this->input->post('jenis'));
        $id_ptk     = intval($this->input->post('id_ptk'));
        $tanggal    = trim((string)$this->input->post('tanggal'));
        $status     = trim((string)$this->input->post('status'));
        $keterangan = trim((string)$this->input->post('keterangan'));

        $allowed_jenis  = ['piket', 'literasi_dhuha', 'literasi_dzuhur'];
        $allowed_status = ['Hadir', 'Sakit', 'Izin', 'Alfa'];

        if (!in_array($jenis, $allowed_jenis, true) || $id_ptk <= 0 || empty($tanggal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !in_array($status, $allowed_status, true)) {
            $err_msg = 'Parameter tidak lengkap atau format data tidak valid.';
            if ($is_ajax) {
                echo json_encode(['status' => false, 'message' => $err_msg]);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $err_msg);
            redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/' . $jenis);
            return;
        }

        $ptk = $this->db->get_where('ptk', ['id_ptk' => $id_ptk])->row();
        if (!$ptk) {
            echo json_encode(['status' => false, 'message' => 'Data PTK tidak ditemukan.']);
            return;
        }

        $existing = $this->db->get_where('gaji_ceklis_harian_kehadiran', [
            'id_ptk'  => $id_ptk,
            'tanggal' => $tanggal,
        ])->row();

        $is_hadir = ($status === 'Hadir') ? 1 : 0;
        $now = date('Y-m-d H:i:s');

        if ($existing) {
            $update_data = [
                'updated_at' => $now,
            ];
            if ($jenis === 'piket') {
                $update_data['hadir_piket']      = $is_hadir;
                $update_data['status_piket']     = $status;
                $update_data['keterangan_piket'] = $keterangan ?: null;
            } elseif ($jenis === 'literasi_dhuha') {
                $update_data['hadir_literasi_pagi']      = $is_hadir;
                $update_data['status_literasi_pagi']     = $status;
                $update_data['keterangan_literasi_pagi'] = $keterangan ?: null;
                $update_data['hadir_literasi']           = ($is_hadir == 1 || !empty($existing->hadir_literasi_siang)) ? 1 : 0;
            } elseif ($jenis === 'literasi_dzuhur') {
                $update_data['hadir_literasi_siang']      = $is_hadir;
                $update_data['status_literasi_siang']     = $status;
                $update_data['keterangan_literasi_siang'] = $keterangan ?: null;
                $update_data['hadir_literasi']            = ($is_hadir == 1 || !empty($existing->hadir_literasi_pagi)) ? 1 : 0;
            }

            $this->db->where('id', $existing->id);
            $this->db->update('gaji_ceklis_harian_kehadiran', $update_data);
        } else {
            $insert_data = [
                'id_ptk'                   => $id_ptk,
                'tanggal'                  => $tanggal,
                'hadir_transport'          => 0,
                'hadir_literasi'           => 0,
                'hadir_piket'              => 0,
                'status_piket'             => null,
                'keterangan_piket'         => null,
                'hadir_literasi_pagi'      => 0,
                'status_literasi_pagi'     => null,
                'keterangan_literasi_pagi' => null,
                'hadir_literasi_siang'     => 0,
                'status_literasi_siang'    => null,
                'keterangan_literasi_siang'=> null,
                'updated_at'               => $now,
            ];
            if ($jenis === 'piket') {
                $insert_data['hadir_piket']      = $is_hadir;
                $insert_data['status_piket']     = $status;
                $insert_data['keterangan_piket'] = $keterangan ?: null;
            } elseif ($jenis === 'literasi_dhuha') {
                $insert_data['hadir_literasi_pagi']      = $is_hadir;
                $insert_data['status_literasi_pagi']     = $status;
                $insert_data['keterangan_literasi_pagi'] = $keterangan ?: null;
                $insert_data['hadir_literasi']           = $is_hadir;
            } elseif ($jenis === 'literasi_dzuhur') {
                $insert_data['hadir_literasi_siang']      = $is_hadir;
                $insert_data['status_literasi_siang']     = $status;
                $insert_data['keterangan_literasi_siang'] = $keterangan ?: null;
                $insert_data['hadir_literasi']            = $is_hadir;
            }

            $this->db->insert('gaji_ceklis_harian_kehadiran', $insert_data);
        }

        $jenis_label = [
            'piket'           => 'Piket',
            'literasi_dhuha'  => 'Literasi Dhuha',
            'literasi_dzuhur' => 'Literasi Dzuhur',
        ][$jenis] ?? 'Kegiatan';

        $msg = "Presensi {$jenis_label} untuk {$ptk->nama_ptk} tanggal " . date('d-m-Y', strtotime($tanggal)) . " berhasil disimpan ({$status}).";

        if ($is_ajax) {
            echo json_encode([
                'status'  => true,
                'message' => $msg,
                'data'    => [
                    'id_ptk'     => $id_ptk,
                    'tanggal'    => $tanggal,
                    'status'     => $status,
                    'keterangan' => $keterangan,
                ]
            ]);
            return;
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', $msg);
        redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/' . $jenis);
    }

    // =========================================================================
    // Hapus Presensi Kegiatan Manual (Piket, Literasi Dhuha, Literasi Dzuhur)
    // =========================================================================
    public function hapus_kegiatan_manual()
    {
        $is_ajax = $this->input->is_ajax_request() || $this->input->post('is_ajax') == '1';

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            if (!hasPermissions('menu_presensi') && !hasPermissions('presensi_piket') && !hasPermissions('presensi_literasi_dhuha') && !hasPermissions('presensi_literasi_dzuhur')) {
                echo json_encode([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus data presensi kegiatan.'
                ]);
                return;
            }
        } else {
            ifPermissions('menu_presensi');
        }

        $jenis   = trim((string)$this->input->post('jenis'));
        $id_ptk  = intval($this->input->post('id_ptk'));
        $tanggal = trim((string)$this->input->post('tanggal'));

        $allowed_jenis = ['piket', 'literasi_dhuha', 'literasi_dzuhur'];

        if (!in_array($jenis, $allowed_jenis, true) || $id_ptk <= 0 || empty($tanggal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $err_msg = 'Tanggal, jenis kegiatan, atau ID PTK presensi tidak valid.';
            if ($is_ajax) {
                echo json_encode(['status' => false, 'message' => $err_msg]);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $err_msg);
            redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/' . $jenis);
            return;
        }

        $ptk = $this->db->get_where('ptk', ['id_ptk' => $id_ptk])->row();
        $nama_ptk = $ptk ? $ptk->nama_ptk : 'PTK';

        $existing = $this->db->get_where('gaji_ceklis_harian_kehadiran', [
            'id_ptk'  => $id_ptk,
            'tanggal' => $tanggal,
        ])->row();

        if ($existing) {
            $now = date('Y-m-d H:i:s');
            $update_data = [
                'updated_at' => $now,
            ];
            if ($jenis === 'piket') {
                $update_data['hadir_piket']      = 0;
                $update_data['status_piket']     = null;
                $update_data['keterangan_piket'] = null;
            } elseif ($jenis === 'literasi_dhuha') {
                $update_data['hadir_literasi_pagi']      = 0;
                $update_data['status_literasi_pagi']     = null;
                $update_data['keterangan_literasi_pagi'] = null;
                $update_data['hadir_literasi']           = (!empty($existing->hadir_literasi_siang) ? 1 : 0);
            } elseif ($jenis === 'literasi_dzuhur') {
                $update_data['hadir_literasi_siang']      = 0;
                $update_data['status_literasi_siang']     = null;
                $update_data['keterangan_literasi_siang'] = null;
                $update_data['hadir_literasi']            = (!empty($existing->hadir_literasi_pagi) ? 1 : 0);
            }

            $this->db->where('id', $existing->id);
            $this->db->update('gaji_ceklis_harian_kehadiran', $update_data);
        }

        $jenis_label = [
            'piket'           => 'Piket',
            'literasi_dhuha'  => 'Literasi Dhuha',
            'literasi_dzuhur' => 'Literasi Dzuhur',
        ][$jenis] ?? 'Kegiatan';

        $msg = "Presensi {$jenis_label} untuk {$nama_ptk} tanggal " . date('d-m-Y', strtotime($tanggal)) . " berhasil dihapus.";

        if ($is_ajax) {
            echo json_encode([
                'status'  => true,
                'message' => $msg
            ]);
            return;
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', $msg);
        redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/' . $jenis);
    }

    // =========================================================================
    // Export Excel Kegiatan (Piket, Literasi Dhuha, Literasi Dzuhur)
    // =========================================================================
    public function export_excel_piket()
    {
        $this->export_excel_kegiatan('piket');
    }

    public function export_excel_literasi_dhuha()
    {
        $this->export_excel_kegiatan('literasi_dhuha');
    }

    public function export_excel_literasi_dzuhur()
    {
        $this->export_excel_kegiatan('literasi_dzuhur');
    }

    public function export_excel_kegiatan($jenis = 'piket')
    {
        $meta = [
            'piket' => [
                'title'       => 'Presensi Piket',
                'judul'       => 'DETAIL PRESENSI PETUGAS PIKET PTK',
                'field_hadir' => 'hadir_piket',
                'field_status'=> 'status_piket',
                'field_ket'   => 'keterangan_piket',
                'filename'    => 'Presensi_Piket_PTK',
            ],
            'literasi_dhuha' => [
                'title'       => 'Presensi Literasi Dhuha',
                'judul'       => 'DETAIL PRESENSI LITERASI DHUHA PTK',
                'field_hadir' => 'hadir_literasi_pagi',
                'field_status'=> 'status_literasi_pagi',
                'field_ket'   => 'keterangan_literasi_pagi',
                'filename'    => 'Presensi_Literasi_Dhuha_PTK',
            ],
            'literasi_dzuhur' => [
                'title'       => 'Presensi Literasi Dzuhur',
                'judul'       => 'DETAIL PRESENSI LITERASI DZUHUR PTK',
                'field_hadir' => 'hadir_literasi_siang',
                'field_status'=> 'status_literasi_siang',
                'field_ket'   => 'keterangan_literasi_siang',
                'filename'    => 'Presensi_Literasi_Dzuhur_PTK',
            ],
        ];

        if (!isset($meta[$jenis])) {
            show_404();
            return;
        }

        $cfg = $meta[$jenis];

        if (!hasPermissions('presensi_' . $jenis) && !hasPermissions('menu_presensi')) {
            redirect('dashboard');
            return;
        }

        $selected_month = trim((string)$this->input->get('bulan_tahun'));
        if (empty($selected_month) || !preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Pilih Bulan terlebih dahulu sebelum mengekspor Excel.');
            redirect('presensi/' . $jenis);
            return;
        }

        require_once APPPATH . 'libraries/SimpleXLSXGen.php';

        $year  = substr($selected_month, 0, 4);
        $month = substr($selected_month, 5, 2);

        $b_names = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
            '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $nama_bulan_str = ($b_names[$month] ?? $month) . ' ' . $year;
        $judul_bulan = 'BULAN ' . strtoupper($nama_bulan_str);

        $tanggal_list = $this->_get_tanggal_list_bulan($year, $month);

        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->order_by('nama_ptk', 'ASC');
        $guru_list = $this->db->get('ptk')->result();

        $f_hadir  = $cfg['field_hadir'];
        $f_status = $cfg['field_status'];
        $f_ket    = $cfg['field_ket'];

        $this->db->select("id, id_ptk, tanggal, {$f_hadir} AS is_hadir, {$f_status} AS status_keg, {$f_ket} AS ket_keg, catatan");
        $this->db->where('YEAR(tanggal)', $year);
        $this->db->where('MONTH(tanggal)', $month);
        $recs = $this->db->get('gaji_ceklis_harian_kehadiran')->result();

        $matrix = [];
        foreach ($recs as $r) {
            $pid = (int)$r->id_ptk;
            $tgl = $r->tanggal;
            $is_h = (int)($r->is_hadir ?? 0);
            $st   = $r->status_keg;
            $kt   = $r->ket_keg ?: $r->catatan;

            if (empty($st) && $is_h === 1) {
                $st = 'Hadir';
            }

            if (!empty($st) || $is_h === 1) {
                $matrix[$pid][$tgl] = (object)[
                    'status'     => $st ?: 'Hadir',
                    'keterangan' => $kt,
                    'is_hadir'   => $is_h,
                ];
            }
        }

        $th_style  = '<style bgcolor="#1E293B" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>';
        $th_end    = '</center></b></style>';
        $td_c      = '<style border="thin #CBD5E1"><center>';
        $td_l      = '<style border="thin #CBD5E1"><left>';
        $td_end    = '</style>';

        // Sheet 1: Detail Presensi Harian
        $detail_rows = [];
        $detail_rows[] = ['<style font-size="13"><b><left>' . $cfg['judul'] . '</left></b></style>'];
        $detail_rows[] = ['<style font-size="11"><b><left>' . $judul_bulan . '</left></b></style>'];
        $detail_rows[] = [];

        $header_detail = [
            $th_style . 'No' . $th_end,
            $th_style . 'Nama PTK (Guru & Staf)' . $th_end,
            $th_style . 'NIY' . $th_end,
        ];
        foreach ($tanggal_list as $t) {
            $ts_hdr = strtotime($t->tanggal_absensi);
            $d_str  = date('d', $ts_hdr);
            $dow    = (int)date('w', $ts_hdr);
            $is_lib = (isset($t->status) && $t->status === 'Libur');
            if ($dow === 0) {
                $header_detail[] = '<style bgcolor="#B91C1C" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } elseif ($dow === 6) {
                $header_detail[] = '<style bgcolor="#1E3A8A" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } elseif ($is_lib) {
                $header_detail[] = '<style bgcolor="#64748B" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } else {
                $header_detail[] = $th_style . $d_str . $th_end;
            }
        }
        $header_detail[] = '<style bgcolor="#15803D" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>HADIR</center></b></style>';
        $header_detail[] = '<style bgcolor="#D97706" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>S</center></b></style>';
        $header_detail[] = '<style bgcolor="#2563EB" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>I</center></b></style>';
        $header_detail[] = '<style bgcolor="#DC2626" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>A</center></b></style>';
        $detail_rows[] = $header_detail;

        $no_d = 1;
        $rekap_data = [];
        foreach ($guru_list as $g) {
            $pid = (int)$g->id_ptk;
            $h_c = 0; $s_c = 0; $i_c = 0; $a_c = 0;
            $row_d = [
                $td_c . $no_d++ . $td_end,
                $td_l . html_escape($g->nama_ptk) . $td_end,
                $td_c . (!empty($g->niy) ? $g->niy : '-') . $td_end,
            ];

            foreach ($tanggal_list as $t) {
                $tgl = $t->tanggal_absensi;
                $po  = $matrix[$pid][$tgl] ?? null;
                $is_lib = (isset($t->status) && $t->status === 'Libur');

                if ($po) {
                    $st = $po->status;
                    if ($st === 'Hadir') {
                        $row_d[] = '<style bgcolor="#DCFCE7" color="#166534" border="thin #CBD5E1"><b><center>H</center></b></style>';
                        $h_c++;
                    } elseif ($st === 'Sakit') {
                        $row_d[] = '<style bgcolor="#FEF9C3" color="#854D0E" border="thin #CBD5E1"><b><center>S</center></b></style>';
                        $s_c++;
                    } elseif ($st === 'Izin') {
                        $row_d[] = '<style bgcolor="#DBEAFE" color="#1E40AF" border="thin #CBD5E1"><b><center>I</center></b></style>';
                        $i_c++;
                    } elseif ($st === 'Alfa') {
                        $row_d[] = '<style bgcolor="#FEE2E2" color="#991B1B" border="thin #CBD5E1"><b><center>A</center></b></style>';
                        $a_c++;
                    } else {
                        $row_d[] = $td_c . '-' . $td_end;
                    }
                } elseif ($is_lib) {
                    $row_d[] = '<style bgcolor="#F1F5F9" color="#94A3B8" border="thin #CBD5E1"><center>L</center></style>';
                } else {
                    $row_d[] = $td_c . '-' . $td_end;
                }
            }

            $row_d[] = '<style bgcolor="#F0FDF4" color="#166534" border="thin #CBD5E1"><b><center>' . $h_c . '</center></b></style>';
            $row_d[] = '<style bgcolor="#FEFCE8" color="#854D0E" border="thin #CBD5E1"><b><center>' . $s_c . '</center></b></style>';
            $row_d[] = '<style bgcolor="#EFF6FF" color="#1E40AF" border="thin #CBD5E1"><b><center>' . $i_c . '</center></b></style>';
            $row_d[] = '<style bgcolor="#FEF2F2" color="#991B1B" border="thin #CBD5E1"><b><center>' . $a_c . '</center></b></style>';

            $detail_rows[] = $row_d;
            $rekap_data[] = [
                'nama' => $g->nama_ptk,
                'niy'  => !empty($g->niy) ? $g->niy : '-',
                'h'    => $h_c,
                's'    => $s_c,
                'i'    => $i_c,
                'a'    => $a_c,
            ];
        }

        // Sheet 2: Rekapitulasi
        $rekap_rows = [];
        $rekap_rows[] = ['<style font-size="13"><b><left>REKAPITULASI ' . $cfg['judul'] . '</left></b></style>'];
        $rekap_rows[] = ['<style font-size="11"><b><left>' . $judul_bulan . '</left></b></style>'];
        $rekap_rows[] = [];
        $rekap_rows[] = [
            $th_style . 'No' . $th_end,
            $th_style . 'Nama PTK (Guru & Staf)' . $th_end,
            $th_style . 'NIY' . $th_end,
            '<style bgcolor="#15803D" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>TOTAL HADIR</center></b></style>',
            '<style bgcolor="#D97706" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>SAKIT (S)</center></b></style>',
            '<style bgcolor="#2563EB" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>IZIN (I)</center></b></style>',
            '<style bgcolor="#DC2626" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>ALFA (A)</center></b></style>',
        ];

        $no_r = 1;
        $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0;
        foreach ($rekap_data as $rd) {
            $tot_h += $rd['h'];
            $tot_s += $rd['s'];
            $tot_i += $rd['i'];
            $tot_a += $rd['a'];
            $rekap_rows[] = [
                $td_c . $no_r++ . $td_end,
                $td_l . html_escape($rd['nama']) . $td_end,
                $td_c . $rd['niy'] . $td_end,
                '<style bgcolor="#F0FDF4" color="#166534" border="thin #CBD5E1"><b><center>' . $rd['h'] . '</center></b></style>',
                '<style bgcolor="#FEFCE8" color="#854D0E" border="thin #CBD5E1"><b><center>' . $rd['s'] . '</center></b></style>',
                '<style bgcolor="#EFF6FF" color="#1E40AF" border="thin #CBD5E1"><b><center>' . $rd['i'] . '</center></b></style>',
                '<style bgcolor="#FEF2F2" color="#991B1B" border="thin #CBD5E1"><b><center>' . $rd['a'] . '</center></b></style>',
            ];
        }

        $rekap_rows[] = [
            '<style bgcolor="#E2E8F0" border="thin #94A3B8"><b><center></center></b></style>',
            '<style bgcolor="#E2E8F0" border="thin #94A3B8"><b><center>TOTAL KESELURUHAN</center></b></style>',
            '<style bgcolor="#E2E8F0" border="thin #94A3B8"><b><center></center></b></style>',
            '<style bgcolor="#DCFCE7" color="#166534" border="thin #94A3B8" height="22"><b><center>' . $tot_h . '</center></b></style>',
            '<style bgcolor="#FEF9C3" color="#854D0E" border="thin #94A3B8" height="22"><b><center>' . $tot_s . '</center></b></style>',
            '<style bgcolor="#DBEAFE" color="#1E40AF" border="thin #94A3B8" height="22"><b><center>' . $tot_i . '</center></b></style>',
            '<style bgcolor="#FEE2E2" color="#991B1B" border="thin #94A3B8" height="22"><b><center>' . $tot_a . '</center></b></style>',
        ];

        $xlsx = \Shuchkin\SimpleXLSXGen::fromArray($detail_rows, 'Detail ' . $cfg['title']);
        $xlsx->addSheet($rekap_rows, 'Rekapitulasi');
        $filename = $cfg['filename'] . '_' . $selected_month . '.xlsx';
        $xlsx->downloadAs($filename);
    }

    // =========================================================================
    // Simpan / Sunting Presensi Manual (Override oleh admin)
    // Menyimpan sesi 'manual' dengan status Hadir / Sakit / Izin / Alfa
    // Mendukung request AJAX (tanpa refresh halaman) maupun form submit biasa
    // =========================================================================
    public function simpan_manual()
    {
        $is_ajax = $this->input->is_ajax_request() || $this->input->post('is_ajax') == '1';

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            if (!hasPermissions('menu_presensi')) {
                echo json_encode([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk mengubah data presensi.'
                ]);
                return;
            }
        } else {
            ifPermissions('menu_presensi');
        }

        $tipe_user  = trim((string)$this->input->post('tipe_user'));
        $id_user    = intval($this->input->post('id_user'));
        $tanggal    = trim((string)$this->input->post('tanggal'));
        $status     = trim((string)$this->input->post('status'));
        $keterangan = trim((string)$this->input->post('keterangan'));

        // Validasi input dasar
        if (!in_array($tipe_user, ['siswa', 'ptk'], true) || $id_user <= 0 || empty($tanggal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !in_array($status, ['Hadir', 'Sakit', 'Izin', 'Alfa'], true)) {
            $err_msg = 'Parameter tidak lengkap atau format data tidak valid (Tipe User, ID User, Tanggal, atau Status Kehadiran).';
            if ($is_ajax) {
                echo json_encode([
                    'status'  => false,
                    'message' => $err_msg
                ]);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $err_msg);
            redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/siswa');
            return;
        }

        // Cari pin & daftar pin user (Gunakan NIPD untuk siswa dan NIY untuk PTK)
        $pin = '';
        $pin_list = [];
        $nama_user = '';

        if ($tipe_user === 'siswa') {
            $user_obj = $this->db->get_where('siswa', ['id_siswa' => $id_user])->row();
            if (!$user_obj) {
                $err_msg = 'Data siswa (ID #' . $id_user . ') tidak ditemukan di database.';
                if ($is_ajax) {
                    echo json_encode(['status' => false, 'message' => $err_msg]);
                    return;
                }
                $this->session->set_flashdata('alert-type', 'danger');
                $this->session->set_flashdata('alert', $err_msg);
                redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/siswa');
                return;
            }
            $nama_user = (string)($user_obj->nama_siswa ?? '');
            $pin = (string)($user_obj->nipd ?: ($user_obj->pin_fingerprint ?: ''));
            if (!empty($user_obj->nipd))            $pin_list[] = (string)$user_obj->nipd;
            if (!empty($user_obj->pin_fingerprint)) $pin_list[] = (string)$user_obj->pin_fingerprint;
        } else {
            $user_obj = $this->db->get_where('ptk', ['id_ptk' => $id_user])->row();
            if (!$user_obj) {
                $err_msg = 'Data PTK/Guru (ID #' . $id_user . ') tidak ditemukan di database.';
                if ($is_ajax) {
                    echo json_encode(['status' => false, 'message' => $err_msg]);
                    return;
                }
                $this->session->set_flashdata('alert-type', 'danger');
                $this->session->set_flashdata('alert', $err_msg);
                redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/guru');
                return;
            }
            $nama_user = (string)($user_obj->nama_ptk ?? '');
            $pin = (string)($user_obj->niy ?: ($user_obj->pin_fingerprint ?: ''));
            if (!empty($user_obj->niy))             $pin_list[] = (string)$user_obj->niy;
            if (!empty($user_obj->pin_fingerprint)) $pin_list[] = (string)$user_obj->pin_fingerprint;
        }

        $pin_list = array_unique($pin_list);

        $prev_debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        try {
            // Hapus raw tap di tanggal tersebut (baik berdasarkan id_user maupun pin)
            $this->db->where('tipe_user', $tipe_user);
            $this->db->where('tanggal', $tanggal);
            $this->db->group_start();
            $this->db->where('id_user', $id_user);
            if (!empty($pin_list)) {
                $this->db->or_where_in('pin', $pin_list);
            }
            $this->db->group_end();
            $del_ok = $this->db->delete('presensi_harian');

            if ($del_ok === false) {
                $db_err = $this->db->error();
                throw new \Exception(!empty($db_err['message']) ? $db_err['message'] : 'Gagal membersihkan data presensi harian sebelumnya.');
            }

            if ($status === 'Hadir') {
                // Jika admin menandai Hadir manual: insert 1 baris sesi 'dhuha' dan 1 baris 'dzuhur' jam default
                $ins1 = $this->db->insert('presensi_harian', [
                    'tipe_user' => $tipe_user,
                    'id_user'   => $id_user,
                    'pin'       => $pin,
                    'tanggal'   => $tanggal,
                    'jam_scan'  => '07:00:00',
                    'sesi'      => 'dhuha'
                ]);
                if (!$ins1) {
                    $db_err = $this->db->error();
                    throw new \Exception(!empty($db_err['message']) ? $db_err['message'] : 'Gagal menyimpan presensi sesi Dhuha.');
                }

                $ins2 = $this->db->insert('presensi_harian', [
                    'tipe_user' => $tipe_user,
                    'id_user'   => $id_user,
                    'pin'       => $pin,
                    'tanggal'   => $tanggal,
                    'jam_scan'  => '12:00:00',
                    'sesi'      => 'dzuhur'
                ]);
                if (!$ins2) {
                    $db_err = $this->db->error();
                    throw new \Exception(!empty($db_err['message']) ? $db_err['message'] : 'Gagal menyimpan presensi sesi Dzuhur.');
                }
            } else {
                // Status Sakit / Izin / Alfa: simpan 1 baris sesi 'other' sebagai penanda override manual
                $ins_other = $this->db->insert('presensi_harian', [
                    'tipe_user' => $tipe_user,
                    'id_user'   => $id_user,
                    'pin'       => $pin,
                    'tanggal'   => $tanggal,
                    'jam_scan'  => '00:00:00',
                    'sesi'      => 'other',
                ]);
                if (!$ins_other) {
                    $db_err = $this->db->error();
                    throw new \Exception(!empty($db_err['message']) ? $db_err['message'] : 'Gagal menyimpan status presensi manual.');
                }
            }

            // Simpan override ke tabel presensi_override
            $ov_ok = $this->_simpan_override($tipe_user, $id_user, $tanggal, $status, $keterangan, $pin);
            if (!$ov_ok) {
                $db_err = $this->db->error();
                throw new \Exception(!empty($db_err['message']) ? $db_err['message'] : 'Gagal menyimpan data ke tabel presensi_override.');
            }
        } catch (\Throwable $e) {
            $this->db->db_debug = $prev_debug;
            $err_msg = 'Gagal menyimpan presensi: ' . $e->getMessage();
            if ($is_ajax) {
                echo json_encode([
                    'status'  => false,
                    'message' => $err_msg
                ]);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $err_msg);
            redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/' . ($tipe_user === 'ptk' ? 'guru' : 'siswa'));
            return;
        }

        $this->db->db_debug = $prev_debug;

        $this->activity_model->add(logged('name') . ' Mengubah presensi manual (' . strtoupper($tipe_user) . ' ID #' . $id_user . ') Tanggal: ' . $tanggal . ' Status: ' . $status, logged('id'));

        $tgl_fmt = date('d-m-Y', strtotime($tanggal));
        $success_msg = 'Presensi ' . ($nama_user ? $nama_user . ' ' : '') . 'tanggal ' . $tgl_fmt . ' berhasil disimpan (' . $status . ').';

        if ($is_ajax) {
            echo json_encode([
                'status'  => true,
                'message' => $success_msg,
                'data'    => [
                    'tipe_user'  => $tipe_user,
                    'id_user'    => $id_user,
                    'tanggal'    => $tanggal,
                    'status'     => $status,
                    'keterangan' => $keterangan,
                    'jam_dhuha'  => ($status === 'Hadir') ? '07:00:00' : null,
                    'jam_dzuhur' => ($status === 'Hadir') ? '12:00:00' : null
                ]
            ]);
            return;
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', $success_msg);

        $rombel      = $this->input->post('rombel');
        $bulan_tahun = $this->input->post('bulan_tahun');

        $redirect_url = 'presensi/' . ($tipe_user === 'ptk' ? 'guru' : 'siswa');
        $params = [];
        if (!empty($rombel))      $params['rombel'] = $rombel;
        if (!empty($bulan_tahun)) $params['bulan_tahun'] = $bulan_tahun;
        if (!empty($params))      $redirect_url .= '?' . http_build_query($params);

        redirect($redirect_url);
    }

    // =========================================================================
    // Hapus Presensi Manual (Hapus Log Kehadiran per Hari/Tanggal)
    // =========================================================================
    public function hapus_manual()
    {
        $is_ajax = $this->input->is_ajax_request() || $this->input->post('is_ajax') == '1';

        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            if (!hasPermissions('menu_presensi')) {
                echo json_encode([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus data presensi.'
                ]);
                return;
            }
        } else {
            ifPermissions('menu_presensi');
        }

        $tipe_user   = trim((string)$this->input->post('tipe_user'));
        $id_user     = intval($this->input->post('id_user'));
        $tanggal     = trim((string)$this->input->post('tanggal'));
        $rombel      = $this->input->post('rombel');
        $bulan_tahun = $this->input->post('bulan_tahun');

        if (empty($tanggal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $id_user <= 0) {
            $err_msg = 'Tanggal atau ID User presensi tidak valid.';
            if ($is_ajax) {
                echo json_encode([
                    'status'  => false,
                    'message' => $err_msg
                ]);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $err_msg);
            redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/' . ($tipe_user === 'ptk' ? 'guru' : 'siswa'));
            return;
        }

        // Ambil data PIN/NIY/NIPD user untuk pembersihan presensi_harian secara menyeluruh
        $pin_list = [];
        $nama_user = '';
        if ($tipe_user === 'ptk') {
            $ptk = $this->db->get_where('ptk', ['id_ptk' => $id_user])->row();
            if ($ptk) {
                $nama_user = (string)($ptk->nama_ptk ?? '');
                if (!empty($ptk->niy))             $pin_list[] = $ptk->niy;
                if (!empty($ptk->pin_fingerprint)) $pin_list[] = $ptk->pin_fingerprint;
                if (!empty($ptk->nik))             $pin_list[] = $ptk->nik;
            }
        } else {
            $siswa = $this->db->get_where('siswa', ['id_siswa' => $id_user])->row();
            if ($siswa) {
                $nama_user = (string)($siswa->nama_siswa ?? '');
                if (!empty($siswa->nipd))            $pin_list[] = $siswa->nipd;
                if (!empty($siswa->pin_fingerprint)) $pin_list[] = $siswa->pin_fingerprint;
                if (!empty($siswa->nisn))            $pin_list[] = $siswa->nisn;
            }
        }

        $prev_debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        try {
            // Hapus berdasarkan id_user ATAU pin
            $this->db->group_start();
            $this->db->where('id_user', $id_user);
            if (!empty($pin_list)) {
                $this->db->or_where_in('pin', $pin_list);
            }
            $this->db->group_end();
            $this->db->where('tanggal', $tanggal);
            $del1 = $this->db->delete('presensi_harian');
            if ($del1 === false) {
                $db_err = $this->db->error();
                throw new \Exception(!empty($db_err['message']) ? $db_err['message'] : 'Gagal menghapus data dari presensi_harian.');
            }

            // Hapus juga override manualnya
            if ($this->db->table_exists('presensi_override')) {
                $this->db->where(['tipe_user' => $tipe_user, 'id_user' => $id_user, 'tanggal' => $tanggal]);
                $del2 = $this->db->delete('presensi_override');
                if ($del2 === false) {
                    $db_err = $this->db->error();
                    throw new \Exception(!empty($db_err['message']) ? $db_err['message'] : 'Gagal menghapus data dari presensi_override.');
                }
            }
        } catch (\Throwable $e) {
            $this->db->db_debug = $prev_debug;
            $err_msg = 'Gagal menghapus presensi: ' . $e->getMessage();
            if ($is_ajax) {
                echo json_encode([
                    'status'  => false,
                    'message' => $err_msg
                ]);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $err_msg);
            redirect($_SERVER['HTTP_REFERER'] ?? 'presensi/' . ($tipe_user === 'ptk' ? 'guru' : 'siswa'));
            return;
        }

        $this->db->db_debug = $prev_debug;

        $success_msg = 'Berhasil menghapus data presensi ' . ($nama_user ? $nama_user . ' ' : '') . 'tanggal ' . date('d-m-Y', strtotime($tanggal)) . '.';

        if ($is_ajax) {
            echo json_encode([
                'status'  => true,
                'message' => $success_msg,
                'data'    => [
                    'tipe_user' => $tipe_user,
                    'id_user'   => $id_user,
                    'tanggal'   => $tanggal
                ]
            ]);
            return;
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', $success_msg);

        $redirect_url = 'presensi/' . ($tipe_user === 'ptk' ? 'guru' : 'siswa');
        $params = [];
        if (!empty($rombel))      $params['rombel'] = $rombel;
        if (!empty($bulan_tahun)) $params['bulan_tahun'] = $bulan_tahun;
        if (!empty($params))      $redirect_url .= '?' . http_build_query($params);

        redirect($redirect_url);
    }

    /**
     * Simpan/Update override presensi manual ke tabel presensi_override.
     * Tabel ini dibuat otomatis jika belum ada.
     */
    private function _simpan_override($tipe_user, $id_user, $tanggal, $status, $keterangan, $pin)
    {
        // Buat tabel jika belum ada
        if (!$this->db->table_exists('presensi_override')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `presensi_override` (
                    `id`         INT(11) NOT NULL AUTO_INCREMENT,
                    `tipe_user`  ENUM('siswa','ptk') NOT NULL,
                    `id_user`    INT(11) NOT NULL,
                    `pin`        VARCHAR(100) NOT NULL DEFAULT '',
                    `tanggal`    DATE NOT NULL,
                    `status`     VARCHAR(20) NOT NULL DEFAULT 'Hadir',
                    `keterangan` TEXT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `idx_override_user_tgl` (`tipe_user`, `id_user`, `tanggal`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        }

        $existing = $this->db->get_where('presensi_override', [
            'tipe_user' => $tipe_user,
            'id_user'   => $id_user,
            'tanggal'   => $tanggal
        ])->row();

        if ($existing) {
            $this->db->where('id', $existing->id);
            return $this->db->update('presensi_override', [
                'status'     => $status,
                'keterangan' => $keterangan
            ]);
        } else {
            return $this->db->insert('presensi_override', [
                'tipe_user'  => $tipe_user,
                'id_user'    => $id_user,
                'pin'        => (string)$pin,
                'tanggal'    => $tanggal,
                'status'     => $status,
                'keterangan' => $keterangan
            ]);
        }
    }

    /**
     * Menu Tampilan Data User & Sidik Jari Mesin Fingerprint
     */
    public function user_fingerprint()
    {
        $this->page_data['page']->title       = 'Data User Mesin & Sidik Jari';
        $this->page_data['page']->titleUrl    = 'presensi/user_fingerprint';
        $this->page_data['page']->subtitle    = 'Daftar Pengguna Mesin & Template Sidik Jari Tersimpan';
        $this->page_data['page']->subtitleUrl = 'presensi/user_fingerprint';
        $this->page_data['page']->icon        = 'solar:fingerprint-linear';

        $this->load->model('Fingerprint_bridge_model', 'bridge_model');
        $this->bridge_model->ensureTables();

        // 1. Data User & Template dari Mesin
        $machine_users = $this->db->order_by('id', 'DESC')->get('presensi_machine_users')->result();
        $machine_users_by_pin = [];
        foreach ($machine_users as $m) {
            $raw_m_pin   = trim((string)$m->pin);
            $clean_m_pin = ltrim($raw_m_pin, '0');
            if ($clean_m_pin === '') $clean_m_pin = '0';

            $machine_users_by_pin[$raw_m_pin]   = $m;
            $machine_users_by_pin[$clean_m_pin] = $m;
        }

        $templates = $this->db->get('presensi_machine_templates')->result();
        $templates_by_pin = [];
        foreach ($templates as $t) {
            $raw_t_pin   = trim((string)$t->pin);
            $clean_t_pin = ltrim($raw_t_pin, '0');
            if ($clean_t_pin === '') $clean_t_pin = '0';

            $templates_by_pin[$raw_t_pin][]   = $t;
            if ($raw_t_pin !== $clean_t_pin) {
                $templates_by_pin[$clean_t_pin][] = $t;
            }
        }

        // 2. Data Siswa Aktif (PIN = NIPD atau pin_fingerprint)
        $all_siswa = $this->db->select('s.id_siswa, s.nipd, s.pin_fingerprint, s.nama_siswa, s.rombel as raw_rombel, r.nama_rombel, t.nama_tingkat')
                              ->from('siswa s')
                              ->join('pembelajaran_siswa ps', 's.id_siswa = ps.peserta_didik_id AND ps.id_pembelajaran IN (
                                  SELECT p_active.id_pembelajaran 
                                  FROM pembelajaran p_active 
                                  JOIN pembelajaran_tahun_pelajaran tp_active ON tp_active.id_tahun_pelajaran = p_active.id_tahun_pelajaran
                                  WHERE tp_active.status = "Aktif"
                              )', 'left', FALSE)
                              ->join('pembelajaran p', 'p.id_pembelajaran = ps.id_pembelajaran', 'left')
                              ->join('rombel r', 'r.id_rombel = p.id_rombel', 'left')
                              ->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left')
                              ->where('s.status_keaktifan', 'Aktif')
                              ->group_by('s.id_siswa')
                              ->order_by('s.nama_siswa', 'ASC')
                              ->get()->result();

        // 3. Data PTK / Guru Aktif (PIN = NIY atau pin_fingerprint)
        $all_ptk = $this->db->select('id_ptk, niy, pin_fingerprint, nama_ptk')
                            ->from('ptk')
                            ->where('status_keaktifan', 'Aktif')
                            ->order_by('nama_ptk', 'ASC')
                            ->get()->result();

        $merged_users   = [];
        $processed_pins = [];

        // Process Active Siswa
        foreach ($all_siswa as $s) {
            $pin_raw   = !empty($s->pin_fingerprint) ? trim((string)$s->pin_fingerprint) : trim((string)$s->nipd);
            if (empty($pin_raw)) continue;

            $pin_clean = ltrim($pin_raw, '0');
            if ($pin_clean === '') $pin_clean = '0';

            $m = $machine_users_by_pin[$pin_raw] ?? $machine_users_by_pin[$pin_clean] ?? null;
            $processed_pins[$pin_raw]   = true;
            $processed_pins[$pin_clean] = true;

            // Formulasi Nama Rombel & Tingkat
            $rombel_tingkat = '-';
            if (!empty($s->nama_rombel) && !empty($s->nama_tingkat)) {
                if (stripos($s->nama_rombel, $s->nama_tingkat) !== false) {
                    $rombel_tingkat = $s->nama_rombel;
                } else {
                    $rombel_tingkat = $s->nama_tingkat . ' - ' . $s->nama_rombel;
                }
            } elseif (!empty($s->nama_rombel)) {
                $rombel_tingkat = $s->nama_rombel;
            } elseif (!empty($s->raw_rombel)) {
                $rombel_tingkat = $s->raw_rombel;
            }

            $merged_users[] = (object)[
                'pin'               => $pin_raw,
                'nama'              => $s->nama_siswa,
                'nama_mesin'        => $m ? $m->nama : null,
                'tipe_user'         => 'Siswa',
                'rombel_tingkat'    => $rombel_tingkat,
                'ref_id'            => $s->id_siswa,
                'in_server'         => true,
                'in_machine'        => ($m !== null),
                'status_registrasi' => ($m !== null) ? 'Terdaftar di Server & Mesin' : 'Belum Teregistrasi ke Mesin',
                'password'          => $m ? $m->password : '',
                'rfid'              => $m ? $m->rfid : '',
                'privilege'         => $m ? $m->privilege : 0,
                'updated_at'        => $m ? $m->updated_at : null
            ];
        }

        // Process Active PTK
        foreach ($all_ptk as $p) {
            $pin_raw   = !empty($p->pin_fingerprint) ? trim((string)$p->pin_fingerprint) : trim((string)$p->niy);
            if (empty($pin_raw)) continue;

            $pin_clean = ltrim($pin_raw, '0');
            if ($pin_clean === '') $pin_clean = '0';

            $m = $machine_users_by_pin[$pin_raw] ?? $machine_users_by_pin[$pin_clean] ?? null;
            $processed_pins[$pin_raw]   = true;
            $processed_pins[$pin_clean] = true;

            $merged_users[] = (object)[
                'pin'               => $pin_raw,
                'nama'              => $p->nama_ptk,
                'nama_mesin'        => $m ? $m->nama : null,
                'tipe_user'         => 'PTK / Guru',
                'rombel_tingkat'    => 'PTK',
                'ref_id'            => $p->id_ptk,
                'in_server'         => true,
                'in_machine'        => ($m !== null),
                'status_registrasi' => ($m !== null) ? 'Terdaftar di Server & Mesin' : 'Belum Teregistrasi ke Mesin',
                'password'          => $m ? $m->password : '',
                'rfid'              => $m ? $m->rfid : '',
                'privilege'         => $m ? $m->privilege : 0,
                'updated_at'        => $m ? $m->updated_at : null
            ];
        }

        // Process Machine Users Saja (Tidak Terdaftar di Siswa/PTK Aktif)
        foreach ($machine_users as $m) {
            $pin_raw   = trim((string)$m->pin);
            $pin_clean = ltrim($pin_raw, '0');
            if ($pin_clean === '') $pin_clean = '0';

            if (empty($pin_raw) || isset($processed_pins[$pin_raw]) || isset($processed_pins[$pin_clean])) continue;

            $merged_users[] = (object)[
                'pin'               => $m->pin,
                'nama'              => $m->nama,
                'nama_mesin'        => $m->nama,
                'tipe_user'         => 'User Mesin Saja',
                'rombel_tingkat'    => 'Mesin Saja',
                'ref_id'            => null,
                'in_server'         => false,
                'in_machine'        => true,
                'status_registrasi' => 'Hanya Ada di Mesin',
                'password'          => $m->password,
                'rfid'              => $m->rfid,
                'privilege'         => $m->privilege,
                'updated_at'        => $m->updated_at
            ];
        }

        $this->page_data['users']            = $merged_users;
        $this->page_data['machine_users']    = $machine_users;
        $this->page_data['templates_by_pin'] = $templates_by_pin;

        $this->load->view('presensi/v_user_fingerprint', $this->page_data);
    }

    /**
     * Aksi Masal: Mengisi otomatis kolom presensi kosong siswa dalam rentang tanggal tertentu
     */
    public function override_masal()
    {
        ifPermissions('menu_presensi');
        postAllowed();

        $rombel       = $this->input->post('rombel');
        $start_date   = $this->input->post('start_date');
        $end_date     = $this->input->post('end_date');
        $status       = $this->input->post('status'); // Hadir, Tanpa Keterangan, Sakit, Izin
        $bulan_tahun  = $this->input->post('bulan_tahun');

        if (empty($rombel) || empty($start_date) || empty($end_date) || empty($status)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Semua form input aksi masal wajib diisi.');
            redirect('presensi/siswa?rombel=' . urlencode($rombel) . '&bulan_tahun=' . urlencode($bulan_tahun));
            return;
        }

        // Ambil daftar siswa di rombel tersebut
        $siswa_list = $this->db->get_where('siswa', ['rombel' => $rombel, 'status_keaktifan' => 'Aktif'])->result();
        if (empty($siswa_list)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Tidak ditemukan siswa aktif di rombel terpilih.');
            redirect('presensi/siswa?rombel=' . urlencode($rombel) . '&bulan_tahun=' . urlencode($bulan_tahun));
            return;
        }

        // Ambil hari libur dalam rentang tanggal
        $holidays = [];
        if ($this->db->table_exists('pembelajaran_hari_efektif')) {
            $q_libur = $this->db->select('tanggal')
                ->where('tanggal >=', $start_date)
                ->where('tanggal <=', $end_date)
                ->where('status', 'Libur')
                ->get('pembelajaran_hari_efektif')
                ->result();
            foreach ($q_libur as $l) {
                $holidays[$l->tanggal] = true;
            }
        }
        if ($this->db->table_exists('absensi_tanggal')) {
            $q_libur2 = $this->db->select('tanggal_absensi')
                ->where('tanggal_absensi >=', $start_date)
                ->where('tanggal_absensi <=', $end_date)
                ->where('status', 'Libur')
                ->get('absensi_tanggal')
                ->result();
            foreach ($q_libur2 as $l) {
                $holidays[$l->tanggal_absensi] = true;
            }
        }

        // Terjemahkan opsi status "Tanpa Keterangan" menjadi "Alfa" di database
        $db_status = ($status === 'Tanpa Keterangan') ? 'Alfa' : $status;

        // Ambil data presensi yang sudah ada (baik raw maupun override) untuk menghindari menimpa data yang sudah terisi
        // Query presensi_harian
        $existing_harian = [];
        $q_harian = $this->db->select('id_user, pin, tanggal')
            ->where('tanggal >=', $start_date)
            ->where('tanggal <=', $end_date)
            ->where('tipe_user', 'siswa')
            ->get('presensi_harian')
            ->result();
        foreach ($q_harian as $eh) {
            $existing_harian[$eh->id_user][$eh->tanggal] = true;
            if (!empty($eh->pin)) {
                $existing_harian[(string)$eh->pin][$eh->tanggal] = true;
            }
        }

        // Query presensi_override
        $existing_override = [];
        if ($this->db->table_exists('presensi_override')) {
            $q_override = $this->db->select('id_user, pin, tanggal')
                ->where('tanggal >=', $start_date)
                ->where('tanggal <=', $end_date)
                ->where('tipe_user', 'siswa')
                ->get('presensi_override')
                ->result();
            foreach ($q_override as $eo) {
                $existing_override[$eo->id_user][$eo->tanggal] = true;
                if (!empty($eo->pin)) {
                    $existing_override[(string)$eo->pin][$eo->tanggal] = true;
                }
            }
        }

        $inserted_count = 0;

        // Mulai perulangan proses per siswa dan per tanggal
        foreach ($siswa_list as $s) {
            $id_user = intval($s->id_siswa);
            $pin = !empty($s->pin_fingerprint) ? intval($s->pin_fingerprint) : (!empty($s->nipd) ? intval($s->nipd) : 0);

            $curr = strtotime($start_date);
            $last = strtotime($end_date);

            while ($curr <= $last) {
                $tgl = date('Y-m-d', $curr);
                $day_of_week = date('N', $curr);

                // Lewati hari Minggu atau hari Libur nasional/sekolah
                if ($day_of_week == 7 || isset($holidays[$tgl])) {
                    $curr = strtotime("+1 day", $curr);
                    continue;
                }

                // Cek apakah sudah terisi di presensi_harian atau presensi_override
                $is_filled = false;
                if (isset($existing_harian[$id_user][$tgl]) || isset($existing_override[$id_user][$tgl])) {
                    $is_filled = true;
                } elseif ($pin > 0 && (isset($existing_harian[(string)$pin][$tgl]) || isset($existing_override[(string)$pin][$tgl]))) {
                    $is_filled = true;
                }

                // Jika kolom/sel masih kosong, lakukan override masal
                if (!$is_filled) {
                    if ($db_status === 'Hadir') {
                        // Insert raw dhuha & dzuhur
                        $this->db->insert('presensi_harian', [
                            'tipe_user' => 'siswa',
                            'id_user'   => $id_user,
                            'pin'       => $pin,
                            'tanggal'   => $tgl,
                            'jam_scan'  => '07:00:00',
                            'sesi'      => 'dhuha'
                        ]);
                        $this->db->insert('presensi_harian', [
                            'tipe_user' => 'siswa',
                            'id_user'   => $id_user,
                            'pin'       => $pin,
                            'tanggal'   => $tgl,
                            'jam_scan'  => '12:00:00',
                            'sesi'      => 'dzuhur'
                        ]);
                    } else {
                        // Insert raw other
                        $this->db->insert('presensi_harian', [
                            'tipe_user' => 'siswa',
                            'id_user'   => $id_user,
                            'pin'       => $pin,
                            'tanggal'   => $tgl,
                            'jam_scan'  => '00:00:00',
                            'sesi'      => 'other'
                        ]);
                    }

                    // Simpan data override ke tabel presensi_override
                    $this->_simpan_override('siswa', $id_user, $tgl, $db_status, 'Aksi masal auto-override', $pin);
                    $inserted_count++;
                }

                $curr = strtotime("+1 day", $curr);
            }
        }

        $this->activity_model->add(logged('name') . ' Melakukan override presensi masal Rombel ' . $rombel . ' dari ' . $start_date . ' s/d ' . $end_date . ' dengan status ' . $status, logged('id'));

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Aksi masal selesai. Berhasil mengisi ' . $inserted_count . ' data presensi yang kosong.');

        redirect('presensi/siswa?rombel=' . urlencode($rombel) . '&bulan_tahun=' . urlencode($bulan_tahun));
    }

    // =========================================================================
    // HELPER: Ambil daftar tanggal efektif & libur untuk 1 bulan (YYYY, MM)
    // =========================================================================
    private function _get_tanggal_list_bulan($year, $month)
    {
        $tanggal_list = [];

        if ($this->db->table_exists('pembelajaran_hari_efektif')) {
            $this->db->where('YEAR(tanggal)', $year);
            $this->db->where('MONTH(tanggal)', $month);
            $this->db->order_by('tanggal', 'ASC');
            $q = $this->db->get('pembelajaran_hari_efektif');
            if ($q && $q->num_rows() > 0) {
                foreach ($q->result() as $r) {
                    $obj = new stdClass();
                    $obj->tanggal_absensi = $r->tanggal;
                    $obj->status          = $r->status;
                    $obj->keterangan      = $r->keterangan;
                    $tanggal_list[] = $obj;
                }
            }
        }

        if (empty($tanggal_list) && $this->db->table_exists('absensi_tanggal')) {
            $this->db->where('YEAR(tanggal_absensi)', $year);
            $this->db->where('MONTH(tanggal_absensi)', $month);
            $this->db->order_by('tanggal_absensi', 'ASC');
            $q = $this->db->get('absensi_tanggal');
            if ($q && $q->num_rows() > 0) {
                $tanggal_list = $q->result();
            }
        }

        if (empty($tanggal_list)) {
            $total_days = date('t', strtotime("{$year}-{$month}-01"));
            for ($d = 1; $d <= $total_days; $d++) {
                $date_str = sprintf('%04d-%02d-%02d', $year, $month, $d);
                $day_of_week = date('N', strtotime($date_str));

                $obj = new stdClass();
                $obj->tanggal_absensi = $date_str;
                $obj->status          = ($day_of_week == 7) ? 'Libur' : 'Efektif';
                $obj->keterangan      = ($day_of_week == 7) ? 'Hari Minggu' : '';
                $tanggal_list[] = $obj;
            }
        }

        return $tanggal_list;
    }

    // =========================================================================
    // Export Native Excel (.xlsx) Presensi Siswa per Rombel & Bulan
    // =========================================================================
    public function export_excel_siswa()
    {
        ifPermissions('menu_presensi');

        $selected_rombel = trim((string)$this->input->get('rombel'));
        $selected_month  = trim((string)$this->input->get('bulan_tahun'));
        $show_menginduk  = $this->input->get('show_menginduk') == '1';

        if (empty($selected_rombel) || empty($selected_month) || !preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Pilih Rombel dan Bulan terlebih dahulu sebelum mengekspor Excel.');
            redirect('presensi/siswa');
            return;
        }

        require_once APPPATH . 'libraries/SimpleXLSXGen.php';

        $year  = substr($selected_month, 0, 4);
        $month = substr($selected_month, 5, 2);

        $b_names = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
            '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $nama_bulan_str = ($b_names[$month] ?? $month) . ' ' . $year;

        $rombel_upper = strtoupper($selected_rombel);
        $judul_rombel = (strpos($rombel_upper, 'KELAS') === 0)
            ? 'PRESENSI SISWA ' . $rombel_upper
            : 'PRESENSI SISWA KELAS ' . $rombel_upper;
        $judul_bulan = 'BULAN ' . strtoupper($nama_bulan_str);

        $tanggal_list = $this->_get_tanggal_list_bulan($year, $month);

        $menginduk_ids = [];
        if (!$show_menginduk && $this->db->table_exists('kelas_jauh_siswa')) {
            $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
            if ($q_kj && $q_kj->num_rows() > 0) {
                $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
            }
        }

        $this->db->where('rombel', $selected_rombel);
        if (!empty($menginduk_ids)) {
            $this->db->where_not_in('id_siswa', $menginduk_ids);
        }
        $this->db->order_by('nama_siswa', 'ASC');
        $siswa_list = $this->db->get('siswa')->result();

        $agg_res = $this->_aggregasi_presensi('siswa', $siswa_list, $year, $month);
        $presensi_matrix        = $agg_res['by_id'];
        $presensi_matrix_by_pin = $agg_res['by_pin'];

        $th_style  = '<style bgcolor="#1E293B" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>';
        $th_end    = '</center></b></style>';
        $td_c      = '<style border="thin #CBD5E1"><center>';
        $td_l      = '<style border="thin #CBD5E1"><left>';
        $td_end    = '</style>';

        $rows = [];
        $rows[] = ['<style font-size="13"><b><left>' . $judul_rombel . '</left></b></style>'];
        $rows[] = ['<style font-size="11"><b><left>' . $judul_bulan . '</left></b></style>'];
        $rows[] = [];

        $header = [
            $th_style . 'No' . $th_end,
            $th_style . 'Nama Siswa' . $th_end,
            $th_style . 'NIPD' . $th_end,
        ];
        foreach ($tanggal_list as $t) {
            $ts_hdr = strtotime($t->tanggal_absensi);
            $d_str  = date('d', $ts_hdr);
            $dow    = (int)date('w', $ts_hdr);
            $is_lib = (isset($t->status) && $t->status === 'Libur');
            if ($dow === 0) {
                $header[] = '<style bgcolor="#B91C1C" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } elseif ($dow === 6) {
                $header[] = '<style bgcolor="#D97706" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } elseif ($is_lib) {
                $header[] = '<style bgcolor="#64748B" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } else {
                $header[] = $th_style . $d_str . $th_end;
            }
        }
        $header[] = '<style bgcolor="#15803D" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>H</center></b></style>';
        $header[] = '<style bgcolor="#B45309" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>S</center></b></style>';
        $header[] = '<style bgcolor="#0369A1" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>I</center></b></style>';
        $header[] = '<style bgcolor="#B91C1C" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>A</center></b></style>';
        $rows[] = $header;

        $no = 1;
        foreach ($siswa_list as $s) {
            $h_c = 0; $s_c = 0; $i_c = 0; $a_c = 0;
            $row = [
                $td_c . ($no++) . '</center>' . $td_end,
                $td_l . $s->nama_siswa . '</left>' . $td_end,
                $td_c . ($s->nipd ? '<raw>' . $s->nipd . '</raw>' : '-') . '</center>' . $td_end,
            ];

            foreach ($tanggal_list as $t) {
                $tgl = $t->tanggal_absensi;
                $dow_cell = (int)date('w', strtotime($tgl));
                $is_libur = (isset($t->status) && $t->status === 'Libur');

                $po = $presensi_matrix[$s->id_siswa][$tgl] ?? null;
                if (!$po && !empty($s->nipd) && isset($presensi_matrix_by_pin[(string)$s->nipd][$tgl])) {
                    $po = $presensi_matrix_by_pin[(string)$s->nipd][$tgl];
                }
                if (!$po && !empty($s->pin_fingerprint) && isset($presensi_matrix_by_pin[(string)$s->pin_fingerprint][$tgl])) {
                    $po = $presensi_matrix_by_pin[(string)$s->pin_fingerprint][$tgl];
                }

                if ($po) {
                    if ($po->keterangan === 'Hanya Dhuha') {
                        $row[] = '<style bgcolor="#CFE2FF" color="#084298" border="thin #CBD5E1"><b><center>D</center></b></style>';
                        $h_c++;
                    } elseif ($po->keterangan === 'Hanya Dzuhur') {
                        $row[] = '<style bgcolor="#FFF3CD" color="#664D03" border="thin #CBD5E1"><b><center>Z</center></b></style>';
                        $h_c++;
                    } elseif ($po->status === 'Hadir') {
                        $row[] = '<style bgcolor="#D4EDDA" color="#155724" border="thin #CBD5E1"><b><center>H</center></b></style>';
                        $h_c++;
                    } elseif ($po->status === 'Sakit') {
                        $row[] = '<style bgcolor="#FFF3CD" color="#856404" border="thin #CBD5E1"><b><center>S</center></b></style>';
                        $s_c++;
                    } elseif ($po->status === 'Izin') {
                        $row[] = '<style bgcolor="#D1ECF1" color="#0C5460" border="thin #CBD5E1"><b><center>I</center></b></style>';
                        $i_c++;
                    } elseif ($po->status === 'Alfa') {
                        $row[] = '<style bgcolor="#F8D7DA" color="#721C24" border="thin #CBD5E1"><b><center>A</center></b></style>';
                        $a_c++;
                    } else {
                        $row[] = '<style bgcolor="#D4EDDA" color="#155724" border="thin #CBD5E1"><b><center>H</center></b></style>';
                        $h_c++;
                    }
                } elseif ($dow_cell === 0) {
                    $row[] = '<style bgcolor="#FEE2E2" color="#B91C1C" border="thin #CBD5E1"><center>L</center></style>';
                } elseif ($dow_cell === 6) {
                    $row[] = '<style bgcolor="#FEF3C7" color="#B45309" border="thin #CBD5E1"><center>' . ($is_libur ? 'L' : '-') . '</center></style>';
                } elseif ($is_libur) {
                    $row[] = '<style bgcolor="#E9ECEF" color="#6C757D" border="thin #CBD5E1"><center>L</center></style>';
                } else {
                    $row[] = $td_c . '-' . '</center>' . $td_end;
                }
            }

            $row[] = '<style bgcolor="#F0FDF4" color="#15803D" border="thin #CBD5E1"><b><center>' . $h_c . '</center></b></style>';
            $row[] = '<style bgcolor="#FEFCE8" color="#854D0E" border="thin #CBD5E1"><b><center>' . $s_c . '</center></b></style>';
            $row[] = '<style bgcolor="#F0F9FF" color="#075985" border="thin #CBD5E1"><b><center>' . $i_c . '</center></b></style>';
            $row[] = '<style bgcolor="#FEF2F2" color="#991B1B" border="thin #CBD5E1"><b><center>' . $a_c . '</center></b></style>';

            $rows[] = $row;
        }

        $rows[] = [];
        $rows[] = ['<style font-size="9"><i><left>Keterangan: H = Hadir Lengkap | D = Hanya Dhuha | Z = Hanya Dzuhur | S = Sakit | I = Izin | A = Alfa | L = Libur</left></i></style>'];

        $xlsx = \Shuchkin\SimpleXLSXGen::fromArray($rows, 'Presensi Siswa');
        $xlsx->setColWidth(1, 5);
        $xlsx->setColWidth(2, 32);
        $xlsx->setColWidth(3, 14);
        $total_tgl = count($tanggal_list);
        for ($c = 4; $c < 4 + $total_tgl; $c++) {
            $xlsx->setColWidth($c, 4);
        }
        for ($c = 4 + $total_tgl; $c < 8 + $total_tgl; $c++) {
            $xlsx->setColWidth($c, 6);
        }

        $clean_rombel = preg_replace('/[^A-Za-z0-9_\-]/', '_', $selected_rombel);
        $filename = 'Rekap_Presensi_Siswa_' . $clean_rombel . '_' . $selected_month . '.xlsx';
        $xlsx->downloadAs($filename);
        exit;
    }

    // =========================================================================
    // Export Native Excel (.xlsx) Presensi PTK (Guru & Staf) per Bulan
    // Berisi 2 Sheet: Sheet 1 Detail Harian (1-31), Sheet 2 Rekap Penggajian
    // =========================================================================
    public function export_excel_guru()
    {
        ifPermissions('menu_presensi');

        $selected_month = trim((string)$this->input->get('bulan_tahun'));
        if (empty($selected_month) || !preg_match('/^\d{4}-\d{2}$/', $selected_month)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Pilih Bulan terlebih dahulu sebelum mengekspor Excel.');
            redirect('presensi/guru');
            return;
        }

        require_once APPPATH . 'libraries/SimpleXLSXGen.php';

        $year  = substr($selected_month, 0, 4);
        $month = substr($selected_month, 5, 2);

        $b_names = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
            '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $nama_bulan_str = ($b_names[$month] ?? $month) . ' ' . $year;
        $judul_bulan = 'BULAN ' . strtoupper($nama_bulan_str);

        $tanggal_list = $this->_get_tanggal_list_bulan($year, $month);

        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->order_by('nama_ptk', 'ASC');
        $guru_list = $this->db->get('ptk')->result();

        $agg_res = $this->_aggregasi_presensi('ptk', $guru_list, $year, $month);
        $presensi_matrix        = $agg_res['by_id'];
        $presensi_matrix_by_pin = $agg_res['by_pin'];

        $th_style  = '<style bgcolor="#1E293B" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>';
        $th_end    = '</center></b></style>';
        $td_c      = '<style border="thin #CBD5E1"><center>';
        $td_l      = '<style border="thin #CBD5E1"><left>';
        $td_end    = '</style>';

        // Sheet 1: Detail Presensi Harian
        $detail_rows = [];
        $detail_rows[] = ['<style font-size="13"><b><left>DETAIL PRESENSI GURU & STAF</left></b></style>'];
        $detail_rows[] = ['<style font-size="11"><b><left>' . $judul_bulan . '</left></b></style>'];
        $detail_rows[] = [];

        $header_detail = [
            $th_style . 'No' . $th_end,
            $th_style . 'Nama PTK (Guru & Staf)' . $th_end,
            $th_style . 'NIY' . $th_end,
        ];
        foreach ($tanggal_list as $t) {
            $ts_hdr = strtotime($t->tanggal_absensi);
            $d_str  = date('d', $ts_hdr);
            $dow    = (int)date('w', $ts_hdr);
            $is_lib = (isset($t->status) && $t->status === 'Libur');
            if ($dow === 0) {
                $header_detail[] = '<style bgcolor="#B91C1C" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } elseif ($dow === 6) {
                $header_detail[] = '<style bgcolor="#D97706" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } elseif ($is_lib) {
                $header_detail[] = '<style bgcolor="#64748B" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>' . $d_str . '</center></b></style>';
            } else {
                $header_detail[] = $th_style . $d_str . $th_end;
            }
        }
        $header_detail[] = '<style bgcolor="#15803D" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>JML HADIR</center></b></style>';
        $header_detail[] = '<style bgcolor="#B45309" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>S</center></b></style>';
        $header_detail[] = '<style bgcolor="#0369A1" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>I</center></b></style>';
        $header_detail[] = '<style bgcolor="#B91C1C" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>A</center></b></style>';
        $detail_rows[] = $header_detail;

        // Sheet 2: Rekap Presensi Ringkas (Arsip Penggajian)
        $rekap_rows = [];
        $rekap_rows[] = ['<style font-size="13"><b><left>REKAPITULASI PRESENSI GURU & STAF</left></b></style>'];
        $rekap_rows[] = ['<style font-size="11"><b><left>' . $judul_bulan . '</left></b></style>'];
        $rekap_rows[] = [];
        $rekap_rows[] = [
            $th_style . 'No' . $th_end,
            $th_style . 'Nama PTK (Guru & Staf)' . $th_end,
            $th_style . 'NIY' . $th_end,
            '<style bgcolor="#15803D" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>Jumlah Hadir</center></b></style>',
            '<style bgcolor="#B45309" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>Sakit</center></b></style>',
            '<style bgcolor="#0369A1" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>Izin</center></b></style>',
            '<style bgcolor="#B91C1C" color="#FFFFFF" border="thin #94A3B8" height="22"><b><center>Alfa</center></b></style>',
        ];

        $no = 1;
        $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0;

        foreach ($guru_list as $g) {
            $h_c = 0; $s_c = 0; $i_c = 0; $a_c = 0;
            $curr_no = $no++;

            $row_d = [
                $td_c . $curr_no . '</center>' . $td_end,
                $td_l . $g->nama_ptk . '</left>' . $td_end,
                $td_c . ($g->niy ? '<raw>' . $g->niy . '</raw>' : '-') . '</center>' . $td_end,
            ];

            foreach ($tanggal_list as $t) {
                $tgl = $t->tanggal_absensi;
                $dow_cell = (int)date('w', strtotime($tgl));
                $is_lib = (isset($t->status) && $t->status === 'Libur');

                $po = $presensi_matrix[$g->id_ptk][$tgl]
                    ?? ($presensi_matrix_by_pin[(string)$g->niy][$tgl]
                        ?? ($presensi_matrix_by_pin[(string)$g->pin_fingerprint][$tgl] ?? null));

                if ($po) {
                    if ($po->keterangan === 'Hanya Dhuha') {
                        $row_d[] = '<style bgcolor="#CFE2FF" color="#084298" border="thin #CBD5E1"><b><center>D</center></b></style>';
                        $h_c++;
                    } elseif ($po->keterangan === 'Hanya Dzuhur') {
                        $row_d[] = '<style bgcolor="#FFF3CD" color="#664D03" border="thin #CBD5E1"><b><center>Z</center></b></style>';
                        $h_c++;
                    } elseif ($po->status === 'Hadir') {
                        $row_d[] = '<style bgcolor="#D4EDDA" color="#155724" border="thin #CBD5E1"><b><center>H</center></b></style>';
                        $h_c++;
                    } elseif ($po->status === 'Sakit') {
                        $row_d[] = '<style bgcolor="#FFF3CD" color="#856404" border="thin #CBD5E1"><b><center>S</center></b></style>';
                        $s_c++;
                    } elseif ($po->status === 'Izin') {
                        $row_d[] = '<style bgcolor="#D1ECF1" color="#0C5460" border="thin #CBD5E1"><b><center>I</center></b></style>';
                        $i_c++;
                    } elseif ($po->status === 'Alfa') {
                        $row_d[] = '<style bgcolor="#F8D7DA" color="#721C24" border="thin #CBD5E1"><b><center>A</center></b></style>';
                        $a_c++;
                    } else {
                        $row_d[] = '<style bgcolor="#D4EDDA" color="#155724" border="thin #CBD5E1"><b><center>H</center></b></style>';
                        $h_c++;
                    }
                } elseif ($dow_cell === 0) {
                    $row_d[] = '<style bgcolor="#FEE2E2" color="#B91C1C" border="thin #CBD5E1"><center>L</center></style>';
                } elseif ($dow_cell === 6) {
                    $row_d[] = '<style bgcolor="#FEF3C7" color="#B45309" border="thin #CBD5E1"><center>' . ($is_lib ? 'L' : '-') . '</center></style>';
                } elseif ($is_lib) {
                    $row_d[] = '<style bgcolor="#E9ECEF" color="#6C757D" border="thin #CBD5E1"><center>L</center></style>';
                } else {
                    $row_d[] = $td_c . '-' . '</center>' . $td_end;
                }
            }

            $row_d[] = '<style bgcolor="#DCFCE7" color="#15803D" border="thin #16A34A" font-size="11"><b><center>' . $h_c . '</center></b></style>';
            $row_d[] = '<style bgcolor="#FEFCE8" color="#854D0E" border="thin #CBD5E1"><b><center>' . $s_c . '</center></b></style>';
            $row_d[] = '<style bgcolor="#F0F9FF" color="#075985" border="thin #CBD5E1"><b><center>' . $i_c . '</center></b></style>';
            $row_d[] = '<style bgcolor="#FEF2F2" color="#991B1B" border="thin #CBD5E1"><b><center>' . $a_c . '</center></b></style>';

            $detail_rows[] = $row_d;

            $rekap_rows[] = [
                $td_c . $curr_no . '</center>' . $td_end,
                $td_l . $g->nama_ptk . '</left>' . $td_end,
                $td_c . ($g->niy ? '<raw>' . $g->niy . '</raw>' : '-') . '</center>' . $td_end,
                '<style bgcolor="#DCFCE7" color="#15803D" border="thin #16A34A" font-size="11"><b><center>' . $h_c . '</center></b></style>',
                $td_c . $s_c . '</center>' . $td_end,
                $td_c . $i_c . '</center>' . $td_end,
                $td_c . $a_c . '</center>' . $td_end,
            ];

            $tot_h += $h_c;
            $tot_s += $s_c;
            $tot_i += $i_c;
            $tot_a += $a_c;
        }

        $detail_rows[] = [];
        $detail_rows[] = ['<style font-size="9"><i><left>Keterangan: H = Hadir Lengkap | D = Hanya Dhuha | Z = Hanya Dzuhur | S = Sakit | I = Izin | A = Alfa | L = Libur</left></i></style>'];

        $rekap_rows[] = [
            '<style bgcolor="#E2E8F0" border="thin #64748B"></style>',
            '<style bgcolor="#E2E8F0" border="thin #64748B"><b><right>Total Keseluruhan :</right></b></style>',
            '<style bgcolor="#E2E8F0" border="thin #64748B"></style>',
            '<style bgcolor="#DCFCE7" color="#15803D" border="thin #16A34A" font-size="11"><b><center>' . $tot_h . '</center></b></style>',
            '<style bgcolor="#E2E8F0" border="thin #64748B"><b><center>' . $tot_s . '</center></b></style>',
            '<style bgcolor="#E2E8F0" border="thin #64748B"><b><center>' . $tot_i . '</center></b></style>',
            '<style bgcolor="#E2E8F0" border="thin #64748B"><b><center>' . $tot_a . '</center></b></style>',
        ];

        $xlsx = \Shuchkin\SimpleXLSXGen::fromArray($detail_rows, 'Detail Presensi PTK');
        $xlsx->setColWidth(1, 5);
        $xlsx->setColWidth(2, 34);
        $xlsx->setColWidth(3, 14);
        $total_tgl = count($tanggal_list);
        for ($c = 4; $c < 4 + $total_tgl; $c++) {
            $xlsx->setColWidth($c, 4);
        }
        $xlsx->setColWidth(4 + $total_tgl, 12);
        for ($c = 5 + $total_tgl; $c < 8 + $total_tgl; $c++) {
            $xlsx->setColWidth($c, 6);
        }

        $xlsx->addSheet($rekap_rows, 'Rekap Presensi PTK');
        $xlsx->setColWidth(1, 6);
        $xlsx->setColWidth(2, 36);
        $xlsx->setColWidth(3, 16);
        $xlsx->setColWidth(4, 15);
        $xlsx->setColWidth(5, 10);
        $xlsx->setColWidth(6, 10);
        $xlsx->setColWidth(7, 10);

        $filename = 'Rekap_Presensi_PTK_' . $selected_month . '.xlsx';
        $xlsx->downloadAs($filename);
        exit;
    }
}

