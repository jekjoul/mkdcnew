<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Nilai_siswa extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
        $this->ensureDefaultSetting();
    }

    public function index()
    {
        ifPermissions('nilai_siswa_list');
        $this->loadNilaiList('Aktif');
    }

    public function nonaktif()
    {
        $this->loadNilaiList('Nonaktif');
    }

    private function loadNilaiList($status_tahun)
    {
        $is_nonaktif = $status_tahun !== 'Aktif';
        $this->page_data['page']->title = 'Nilai Siswa';
        $this->page_data['page']->titleUrl = $is_nonaktif ? 'nilai_siswa/nonaktif' : 'nilai_siswa';
        $this->page_data['page']->subtitle = $is_nonaktif ? 'Data Nilai Tidak Aktif' : 'Daftar Nilai';
        $this->page_data['page']->subtitleUrl = $is_nonaktif ? 'nilai_siswa/nonaktif' : 'nilai_siswa';
        $this->page_data['page']->icon = 'solar:clipboard-list-linear';

        $this->page_data['default_setting'] = $this->getSetting(0);
        $this->page_data['items'] = $this->getPembelajaranMapel($status_tahun);
        $this->page_data['is_nonaktif'] = $is_nonaktif;

        $this->load->view('nilai_siswa/list', $this->page_data);
    }

    public function input($id_pembelajaran_mapel)
    {
        $item = $this->getPembelajaranMapelDetail($id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        $this->page_data['page']->title = 'Nilai Siswa';
        $this->page_data['page']->titleUrl = 'nilai_siswa';
        $this->page_data['page']->subtitle = 'Input Nilai';
        $this->page_data['page']->subtitleUrl = 'nilai_siswa/input/' . $id_pembelajaran_mapel;
        $this->page_data['page']->icon = 'solar:clipboard-list-linear';

        $this->page_data['item'] = $item;
        $this->page_data['setting'] = $this->getSetting((int) $id_pembelajaran_mapel);
        $this->page_data['siswa'] = $this->getSiswaPembelajaran($item->id_pembelajaran);
        $this->page_data['nilai'] = $this->getNilaiMapel((int) $id_pembelajaran_mapel);

        $this->load->view('nilai_siswa/input', $this->page_data);
    }

    public function simpan_nilai($id_pembelajaran_mapel)
    {
        postAllowed();

        $item = $this->getPembelajaranMapelDetail($id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        // 1. Simpan Label Kolom jika ada post labels_tugas & labels_uh
        $labels_tugas = $this->input->post('labels_tugas');
        $labels_uh = $this->input->post('labels_uh');
        $labels_data = [
            'labels_tugas' => is_array($labels_tugas) ? json_encode(array_values($labels_tugas)) : null,
            'labels_uh' => is_array($labels_uh) ? json_encode(array_values($labels_uh)) : null,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $existing_setting = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->row();
        if ($existing_setting) {
            $this->db->where('id_pengaturan_nilai', $existing_setting->id_pengaturan_nilai);
            $this->db->update('nilai_siswa_pengaturan', $labels_data);
        } else {
            // Salin bobot persen dari default jika setting khusus mapel belum ada
            $default_setting = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => 0])->row();
            $labels_data['id_pembelajaran_mapel'] = (int) $id_pembelajaran_mapel;
            $labels_data['persen_harian'] = $default_setting ? $default_setting->persen_harian : 40;
            $labels_data['persen_psts'] = $default_setting ? $default_setting->persen_psts : 30;
            $labels_data['persen_psas'] = $default_setting ? $default_setting->persen_psas : 30;
            $labels_data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('nilai_siswa_pengaturan', $labels_data);
        }

        // Tarik ulang setting terbaru untuk menghitung rapor
        $setting = $this->getSetting((int) $id_pembelajaran_mapel);

        // 2. Simpan Nilai Harian Siswa
        $rows = $this->input->post('nilai');
        if (is_array($rows)) {
            foreach ($rows as $id_siswa => $row) {
                $id_siswa = (int) $id_siswa;
                if ($id_siswa <= 0 || !$this->isSiswaInPembelajaran($item->id_pembelajaran, $id_siswa)) {
                    continue;
                }

                $nilai_harian = $this->normalizeNilai(isset($row['harian']) ? $row['harian'] : null);
                $nilai_psts = $this->normalizeNilai(isset($row['psts']) ? $row['psts'] : null);
                $nilai_psas = $this->normalizeNilai(isset($row['psas']) ? $row['psas'] : null);
                
                // Normalisasi array dinamis extra
                $extra_tugas = isset($row['extra_tugas']) && is_array($row['extra_tugas']) ? array_map([$this, 'normalizeNilai'], $row['extra_tugas']) : null;
                $extra_uh = isset($row['extra_uh']) && is_array($row['extra_uh']) ? array_map([$this, 'normalizeNilai'], $row['extra_uh']) : null;

                $nilai_rapor = $this->hitungRapor($nilai_harian, $nilai_psts, $nilai_psas, $setting);

                $data = [
                    'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                    'id_siswa' => $id_siswa,
                    'nilai_harian' => $nilai_harian,
                    'nilai_psts' => $nilai_psts,
                    'nilai_psas' => $nilai_psas,
                    'nilai_rapor' => $nilai_rapor,
                    'extra_tugas' => $extra_tugas ? json_encode(array_values($extra_tugas)) : null,
                    'extra_uh' => $extra_uh ? json_encode(array_values($extra_uh)) : null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $existing = $this->db->get_where('nilai_siswa', [
                    'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                    'id_siswa' => $id_siswa,
                ])->row();

                if ($existing) {
                    $this->db->where('id_nilai_siswa', $existing->id_nilai_siswa);
                    $this->db->update('nilai_siswa', $data);
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('nilai_siswa', $data);
                }

                // Sinkronisasi otomatis ke Rapor PTS Capaian jika belum ada deskripsi
                if ($nilai_harian !== null || $nilai_psts !== null) {
                    $capaian_exist = $this->db->get_where('rapor_pts_capaian', [
                        'id_pembelajaran' => (int) $item->id_pembelajaran,
                        'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                        'id_siswa' => $id_siswa
                    ])->row();

                    if (!$capaian_exist || empty(trim((string)$capaian_exist->capaian_kompetensi))) {
                        $nilai_akhir_pts = $this->hitungNilaiAkhirPTS($nilai_harian, $nilai_psts, $setting);
                        $rekomendasi_narasi = $this->generateDeskripsiCapaianDefault($item->nama_mapel, $nilai_akhir_pts);
                        if (!empty($rekomendasi_narasi)) {
                            $cap_data = [
                                'id_pembelajaran' => (int) $item->id_pembelajaran,
                                'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                                'id_siswa' => $id_siswa,
                                'capaian_kompetensi' => $rekomendasi_narasi,
                                'updated_at' => date('Y-m-d H:i:s'),
                            ];
                            if ($capaian_exist) {
                                $this->db->where('id_rapor_capaian', $capaian_exist->id_rapor_capaian);
                                $this->db->update('rapor_pts_capaian', $cap_data);
                            } else {
                                $cap_data['created_at'] = date('Y-m-d H:i:s');
                                $this->db->insert('rapor_pts_capaian', $cap_data);
                            }
                        }
                    }
                }
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Nilai siswa berhasil disimpan');
        redirect('nilai_siswa/input/' . $id_pembelajaran_mapel);
    }

    public function setting($id_pembelajaran_mapel = 0)
    {
        $id_pembelajaran_mapel = (int) $id_pembelajaran_mapel;
        $item = null;
        if ($id_pembelajaran_mapel > 0) {
            $item = $this->getPembelajaranMapelDetail($id_pembelajaran_mapel);
            if (!$item) {
                show_404();
            }
        }

        $this->page_data['page']->title = 'Nilai Siswa';
        $this->page_data['page']->titleUrl = 'nilai_siswa';
        $this->page_data['page']->subtitle = $id_pembelajaran_mapel > 0 ? 'Setting Persentase Mapel' : 'Setting Persentase Default';
        $this->page_data['page']->subtitleUrl = 'nilai_siswa/setting/' . $id_pembelajaran_mapel;
        $this->page_data['page']->icon = 'solar:settings-linear';

        $this->page_data['item'] = $item;
        $this->page_data['setting'] = $this->getSetting($id_pembelajaran_mapel, false);
        $this->page_data['default_setting'] = $this->getSetting(0);
        $this->page_data['id_pembelajaran_mapel'] = $id_pembelajaran_mapel;

        $this->load->view('nilai_siswa/setting', $this->page_data);
    }

    public function simpan_setting($id_pembelajaran_mapel = 0)
    {
        postAllowed();

        $id_pembelajaran_mapel = (int) $id_pembelajaran_mapel;
        if ($id_pembelajaran_mapel > 0 && !$this->getPembelajaranMapelDetail($id_pembelajaran_mapel)) {
            show_404();
        }

        $harian = $this->normalizePersen(post('persen_harian'));
        $psts = $this->normalizePersen(post('persen_psts'));
        $psas = $this->normalizePersen(post('persen_psas'));
        $total = round($harian + $psts + $psas, 2);

        if ($total != 100.0) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Total persentase harus 100%. Total saat ini: ' . $total . '%.');
            redirect('nilai_siswa/setting/' . $id_pembelajaran_mapel);
            return;
        }

        $data = [
            'id_pembelajaran_mapel' => $id_pembelajaran_mapel,
            'persen_harian' => $harian,
            'persen_psts' => $psts,
            'persen_psas' => $psas,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $existing = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => $id_pembelajaran_mapel])->row();
        if ($existing) {
            $this->db->where('id_pengaturan_nilai', $existing->id_pengaturan_nilai);
            $this->db->update('nilai_siswa_pengaturan', $data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('nilai_siswa_pengaturan', $data);
        }

        $this->refreshRaporBySetting($id_pembelajaran_mapel);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Setting persentase nilai berhasil disimpan');
        redirect($id_pembelajaran_mapel > 0 ? 'nilai_siswa/input/' . $id_pembelajaran_mapel : 'nilai_siswa');
    }

    private function getPembelajaranMapel($status_tahun = 'Aktif')
    {
        $select = 'pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel, pm.id_ptk, p.id_tahun_pelajaran, l.nama_lembaga, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, m.nama_mapel, m.mapel_singkat, ptk.nama_ptk, np.id_pengaturan_nilai,
            (
                SELECT COUNT(DISTINCT ps1.peserta_didik_id)
                FROM pembelajaran_siswa ps1
                JOIN siswa s1 ON s1.id_siswa = ps1.peserta_didik_id
                LEFT JOIN kelas_jauh_siswa kjs1 ON kjs1.id_siswa = ps1.peserta_didik_id
                WHERE ps1.id_pembelajaran = pm.id_pembelajaran
                  AND s1.status_keaktifan = "Aktif"
                  AND kjs1.id_siswa IS NULL
            ) AS jumlah_siswa,
            (
                SELECT COUNT(DISTINCT ns1.id_siswa)
                FROM nilai_siswa ns1
                JOIN pembelajaran_siswa ps2 ON ps2.id_pembelajaran = pm.id_pembelajaran AND ps2.peserta_didik_id = ns1.id_siswa
                JOIN siswa s2 ON s2.id_siswa = ns1.id_siswa
                LEFT JOIN kelas_jauh_siswa kjs2 ON kjs2.id_siswa = ns1.id_siswa
                WHERE ns1.id_pembelajaran_mapel = pm.id_pembelajaran_mapel
                  AND s2.status_keaktifan = "Aktif"
                  AND kjs2.id_siswa IS NULL
                  AND (ns1.nilai_harian IS NOT NULL OR ns1.nilai_psts IS NOT NULL OR ns1.nilai_rapor IS NOT NULL)
            ) AS jumlah_dinilai';

        $this->db->select($select, false);
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->join('nilai_siswa_pengaturan np', 'np.id_pembelajaran_mapel = pm.id_pembelajaran_mapel', 'left');
        if ($status_tahun === 'Aktif') {
            $this->db->where('tp.status', 'Aktif');
        } else {
            $this->db->where('tp.status !=', 'Aktif');
        }
        $this->db->order_by('tp.id_tahun_pelajaran', 'DESC');
        $this->db->order_by('CAST(t.tingkat_angka AS UNSIGNED)', 'ASC');
        $this->db->order_by('l.nama_lembaga', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        return $this->db->get()->result();
    }

    private function getPembelajaranMapelDetail($id_pembelajaran_mapel)
    {
        $this->db->select('pm.*, p.id_tahun_pelajaran, l.nama_lembaga, t.nama_tingkat, r.nama_rombel, tp.tahun_pelajaran, tp.semester, m.nama_mapel, m.mapel_singkat, ptk.nama_ptk');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->where('pm.id_pembelajaran_mapel', (int) $id_pembelajaran_mapel);
        return $this->db->get()->row();
    }

    private function getSiswaPembelajaran($id_pembelajaran)
    {
        $show_menginduk = ($this->input->get('show_menginduk') == '1');
        $menginduk_ids  = [];
        if (!$show_menginduk && $this->db->table_exists('kelas_jauh_siswa')) {
            $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
            if ($q_kj && $q_kj->num_rows() > 0) {
                $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
            }
        }

        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd');
        $this->db->from('pembelajaran_siswa ps');
        $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
        $this->db->where('ps.id_pembelajaran', (int) $id_pembelajaran);
        $this->db->where('s.status_keaktifan', 'Aktif');

        if (!empty($menginduk_ids)) {
            $this->db->where_not_in('s.id_siswa', $menginduk_ids);
        }

        $this->db->order_by('s.nama_siswa', 'ASC');
        return $this->db->get()->result();
    }

    private function getNilaiMapel($id_pembelajaran_mapel)
    {
        $rows = $this->db->get_where('nilai_siswa', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->result();
        $nilai = [];
        foreach ($rows as $row) {
            $nilai[(int) $row->id_siswa] = $row;
        }

        return $nilai;
    }

    private function getSetting($id_pembelajaran_mapel, $fallback = true)
    {
        $row = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->row();
        if ($row || !$fallback || (int) $id_pembelajaran_mapel === 0) {
            return $row;
        }

        return $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => 0])->row();
    }

    private function ensureDefaultSetting()
    {
        if (!$this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => 0])->row()) {
            $this->db->insert('nilai_siswa_pengaturan', [
                'id_pembelajaran_mapel' => 0,
                'persen_harian' => 40,
                'persen_psts' => 30,
                'persen_psas' => 30,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function normalizeNilai($value)
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $value = (float) str_replace(',', '.', (string) $value);
        if ($value < 0) {
            return 0;
        }
        if ($value > 100) {
            return 100;
        }

        return $value;
    }

    private function normalizePersen($value)
    {
        $value = (float) str_replace(',', '.', (string) $value);
        return $value < 0 ? 0 : $value;
    }

    private function hitungRapor($nilai_harian, $nilai_psts, $nilai_psas, $setting)
    {
        if (!$setting) {
            return 0;
        }

        $harian = $nilai_harian !== null && $nilai_harian !== '' ? (float) $nilai_harian : 0;
        $psts   = $nilai_psts !== null && $nilai_psts !== '' ? (float) $nilai_psts : 0;
        $psas   = $nilai_psas !== null && $nilai_psas !== '' ? (float) $nilai_psas : 0;

        $total = ($harian * (float) $setting->persen_harian) / 100
               + ($psts * (float) $setting->persen_psts) / 100
               + ($psas * (float) $setting->persen_psas) / 100;

        return round($total, 2);
    }

    private function isSiswaInPembelajaran($id_pembelajaran, $id_siswa)
    {
        return $this->db->get_where('pembelajaran_siswa', [
            'id_pembelajaran' => (int) $id_pembelajaran,
            'peserta_didik_id' => (string) $id_siswa,
        ])->row() ? true : false;
    }

    private function refreshRaporBySetting($id_pembelajaran_mapel)
    {
        if ($id_pembelajaran_mapel > 0) {
            $ids = [$id_pembelajaran_mapel];
        } else {
            $rows = $this->db->get('pembelajaran_mapel')->result();
            $ids = array_map(function ($row) {
                return (int) $row->id_pembelajaran_mapel;
            }, $rows);
        }

        foreach ($ids as $id) {
            $setting = $this->getSetting($id);
            $rows = $this->db->get_where('nilai_siswa', ['id_pembelajaran_mapel' => $id])->result();
            foreach ($rows as $row) {
                $this->db->where('id_nilai_siswa', $row->id_nilai_siswa);
                $this->db->update('nilai_siswa', [
                    'nilai_rapor' => $this->hitungRapor($row->nilai_harian, $row->nilai_psts, $row->nilai_psas, $setting),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function ensureTables()
    {
        $this->load->dbforge();

        if (!$this->db->table_exists('nilai_siswa_pengaturan')) {
            $this->dbforge->add_field([
                'id_pengaturan_nilai' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran_mapel' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'persen_harian' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 40],
                'persen_psts' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 30],
                'persen_psas' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 30],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_pengaturan_nilai', true);
            $this->dbforge->add_key('id_pembelajaran_mapel');
            $this->dbforge->create_table('nilai_siswa_pengaturan', true);
        }

        // Add dynamically defined columns for assignments/exams structure to nilai_siswa_pengaturan
        if (!$this->db->field_exists('labels_tugas', 'nilai_siswa_pengaturan')) {
            $this->dbforge->add_column('nilai_siswa_pengaturan', [
                'labels_tugas' => ['type' => 'TEXT', 'null' => true],
                'labels_uh' => ['type' => 'TEXT', 'null' => true],
            ]);
        }

        if (!$this->db->table_exists('nilai_siswa')) {
            $this->dbforge->add_field([
                'id_nilai_siswa' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran_mapel' => ['type' => 'INT', 'constraint' => 11],
                'id_siswa' => ['type' => 'INT', 'constraint' => 11],
                'nilai_harian' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'nilai_psts' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'nilai_psas' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'nilai_rapor' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_nilai_siswa', true);
            $this->dbforge->add_key('id_pembelajaran_mapel');
            $this->dbforge->add_key('id_siswa');
            $this->dbforge->create_table('nilai_siswa', true);
        }

        // Add dynamic value storage columns for assignment & exam scores to nilai_siswa
        if (!$this->db->field_exists('extra_tugas', 'nilai_siswa')) {
            $this->dbforge->add_column('nilai_siswa', [
                'extra_tugas' => ['type' => 'TEXT', 'null' => true],
                'extra_uh' => ['type' => 'TEXT', 'null' => true],
            ]);
        }

        // Tabel Setting Rapor PTS per Pembelajaran (Tanggal Cetak, Tempat Terbit)
        if (!$this->db->table_exists('rapor_pts_setting')) {
            $this->dbforge->add_field([
                'id_rapor_setting' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran' => ['type' => 'INT', 'constraint' => 11],
                'tempat_terbit' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Ciamis'],
                'tanggal_rapor' => ['type' => 'DATE', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_rapor_setting', true);
            $this->dbforge->add_key('id_pembelajaran');
            $this->dbforge->create_table('rapor_pts_setting', true);
        }

        // Tabel Catatan & Ketidakhadiran Manual Siswa
        if (!$this->db->table_exists('rapor_pts_siswa')) {
            $this->dbforge->add_field([
                'id_rapor_pts_siswa' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran' => ['type' => 'INT', 'constraint' => 11],
                'id_siswa' => ['type' => 'INT', 'constraint' => 11],
                'sakit' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'izin' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'alpa' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'catatan_wali_kelas' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_rapor_pts_siswa', true);
            $this->dbforge->add_key(['id_pembelajaran', 'id_siswa']);
            $this->dbforge->create_table('rapor_pts_siswa', true);
        }

        // Tabel Catatan Manual Capaian Kompetensi Mapel Siswa
        if (!$this->db->table_exists('rapor_pts_capaian')) {
            $this->dbforge->add_field([
                'id_rapor_capaian' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran' => ['type' => 'INT', 'constraint' => 11],
                'id_pembelajaran_mapel' => ['type' => 'INT', 'constraint' => 11],
                'id_siswa' => ['type' => 'INT', 'constraint' => 11],
                'capaian_kompetensi' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_rapor_capaian', true);
            $this->dbforge->add_key(['id_pembelajaran', 'id_pembelajaran_mapel', 'id_siswa']);
            $this->dbforge->create_table('rapor_pts_capaian', true);
        }

        // Kolom cetak_rapor_pts di tabel mapel & pembelajaran_mapel
        if (!$this->db->field_exists('cetak_rapor_pts', 'mapel')) {
            $this->dbforge->add_column('mapel', [
                'cetak_rapor_pts' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1]
            ]);
        }
        if (!$this->db->field_exists('cetak_rapor_pts', 'pembelajaran_mapel')) {
            $this->dbforge->add_column('pembelajaran_mapel', [
                'cetak_rapor_pts' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1]
            ]);
        }

        // Kolom sakelar cetak tanda tangan digital dan stempel di rapor_pts_setting
        if (!$this->db->field_exists('pakai_ttd', 'rapor_pts_setting')) {
            $this->dbforge->add_column('rapor_pts_setting', [
                'pakai_ttd' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1]
            ]);
        }
        if (!$this->db->field_exists('pakai_stempel', 'rapor_pts_setting')) {
            $this->dbforge->add_column('rapor_pts_setting', [
                'pakai_stempel' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1]
            ]);
        }

        // Kolom ttd_digital pada PTK
        if (!$this->db->field_exists('ttd_digital', 'ptk')) {
            $this->dbforge->add_column('ptk', [
                'ttd_digital' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]
            ]);
        }

        // Kolom stempel pada lembaga
        if (!$this->db->field_exists('stempel', 'lembaga')) {
            $this->dbforge->add_column('lembaga', [
                'stempel' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]
            ]);
        }
    }

    // ==========================================
    // FITUR PENCETAKAN RAPOR TENGAH SEMESTER (PTS/STS)
    // ==========================================

    public function rapor_tengah_semester($id_pembelajaran = null)
    {
        ifPermissions('nilai_siswa_list');

        $daftar_pembelajaran = $this->getPembelajaranListAktif();
        if (empty($id_pembelajaran) && !empty($daftar_pembelajaran)) {
            $id_pembelajaran = $daftar_pembelajaran[0]->id_pembelajaran;
        }

        $pembelajaran_selected = null;
        $siswa_list = [];
        $setting_rapor = null;
        $mapel_list = [];
        $rekap_input = [];

        if (!empty($id_pembelajaran)) {
            $pembelajaran_selected = $this->getPembelajaranFullDetail($id_pembelajaran);
            if ($pembelajaran_selected) {
                $siswa_list = $this->getSiswaPembelajaran($id_pembelajaran);
                $mapel_list = $this->getMapelPembelajaran($id_pembelajaran);
                $setting_rapor = $this->getSettingRaporPTS($id_pembelajaran, $pembelajaran_selected->kabupaten);

                // Rekap status pengisian per siswa
                foreach ($siswa_list as $s) {
                    $row_catatan = $this->db->get_where('rapor_pts_siswa', [
                        'id_pembelajaran' => (int) $id_pembelajaran,
                        'id_siswa' => (int) $s->id_siswa
                    ])->row();

                    $cnt_capaian = $this->db->from('rapor_pts_capaian rpc')
                        ->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = rpc.id_pembelajaran_mapel')
                        ->join('mapel m', 'm.id_mapel = pm.id_mapel')
                        ->where([
                            'rpc.id_pembelajaran' => (int) $id_pembelajaran,
                            'rpc.id_siswa' => (int) $s->id_siswa,
                        ])
                        ->where('COALESCE(pm.cetak_rapor_pts, 1) =', 1)
                        ->where('COALESCE(m.cetak_rapor_pts, 1) =', 1)
                        ->where("rpc.capaian_kompetensi IS NOT NULL AND TRIM(rpc.capaian_kompetensi) != ''")
                        ->count_all_results();

                    $rekap_input[$s->id_siswa] = [
                        'sakit' => $row_catatan ? $row_catatan->sakit : 0,
                        'izin'  => $row_catatan ? $row_catatan->izin : 0,
                        'alpa'  => $row_catatan ? $row_catatan->alpa : 0,
                        'catatan_wali' => $row_catatan ? $row_catatan->catatan_wali_kelas : '',
                        'jml_capaian_terisi' => $cnt_capaian,
                    ];
                }
            }
        }

        $this->page_data['page']->title = 'Nilai Siswa';
        $this->page_data['page']->titleUrl = 'nilai_siswa';
        $this->page_data['page']->subtitle = 'Rapor Tengah Semester (PTS/STS)';
        $this->page_data['page']->subtitleUrl = 'nilai_siswa/rapor_tengah_semester/' . $id_pembelajaran;
        $this->page_data['page']->icon = 'solar:printer-bold';

        $this->page_data['daftar_pembelajaran'] = $daftar_pembelajaran;
        $this->page_data['id_pembelajaran']     = $id_pembelajaran;
        $this->page_data['pembelajaran']        = $pembelajaran_selected;
        $this->page_data['siswa_list']           = $siswa_list;
        $this->page_data['mapel_list']           = $mapel_list;
        $this->page_data['setting_rapor']        = $setting_rapor;
        $this->page_data['rekap_input']          = $rekap_input;

        $this->load->view('nilai_siswa/rapor_tengah_semester', $this->page_data);
    }

    public function persentase_rapor_pts($id_pembelajaran = null)
    {
        ifPermissions('nilai_siswa_list');

        $this->load->model('Nilai_siswa_model', 'nilai_model');
        $daftar_pembelajaran = $this->getPembelajaranListAktif();

        $this->page_data['page']->title = 'Nilai Siswa';
        $this->page_data['page']->titleUrl = 'nilai_siswa';
        $this->page_data['page']->subtitle = 'Persentase Pengisian Nilai Rapor PTS';
        $this->page_data['page']->subtitleUrl = 'nilai_siswa/persentase_rapor_pts' . ($id_pembelajaran ? '/' . $id_pembelajaran : '');
        $this->page_data['page']->icon = 'solar:chart-2-bold';

        $this->page_data['daftar_pembelajaran'] = $daftar_pembelajaran;
        $this->page_data['id_pembelajaran'] = $id_pembelajaran;

        if (!empty($id_pembelajaran) && $id_pembelajaran !== 'all') {
            $progress = $this->nilai_model->getProgressRaporPTSByPembelajaran((int)$id_pembelajaran);
            if (!$progress) {
                show_404();
            }
            $this->page_data['mode'] = 'detail_rombel';
            $this->page_data['pembelajaran'] = $progress['pembelajaran'];
            $this->page_data['summary'] = $progress['summary'];
            $this->page_data['rekap_mapel'] = $progress['rekap_mapel'];
            $this->page_data['rekap_siswa'] = $progress['rekap_siswa'];
        } else {
            // Mode Semua Rombel
            $id_lembaga_filter = $this->input->get('id_lembaga');
            $rekap_semua = $this->nilai_model->getRekapSemuaRombelPTS(null, $id_lembaga_filter);
            $this->page_data['mode'] = 'semua_rombel';
            $this->page_data['summary'] = $rekap_semua['summary'];
            $this->page_data['rekap_rombel'] = $rekap_semua['rekap_rombel'];
            $this->page_data['id_lembaga_filter'] = $id_lembaga_filter;
            $this->page_data['lembaga_list'] = $this->db->get('lembaga')->result();
        }

        $this->load->view('nilai_siswa/persentase_rapor_pts', $this->page_data);
    }

    public function simpan_setting_rapor($id_pembelajaran)
    {
        postAllowed();
        $this->ensureTables();
        $id_pembelajaran = (int) $id_pembelajaran;
        $tempat_terbit = trim($this->input->post('tempat_terbit'));
        $tanggal_rapor = $this->input->post('tanggal_rapor');
        $pakai_ttd     = $this->input->post('pakai_ttd') !== null ? (int)$this->input->post('pakai_ttd') : 1;
        $pakai_stempel = $this->input->post('pakai_stempel') !== null ? (int)$this->input->post('pakai_stempel') : 1;

        if (empty($tempat_terbit)) {
            $tempat_terbit = 'Ciamis';
        }
        if (empty($tanggal_rapor)) {
            $tanggal_rapor = date('Y-m-d');
        }

        $data = [
            'id_pembelajaran' => $id_pembelajaran,
            'tempat_terbit'   => $tempat_terbit,
            'tanggal_rapor'   => $tanggal_rapor,
            'pakai_ttd'       => $pakai_ttd,
            'pakai_stempel'   => $pakai_stempel,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $existing = $this->db->get_where('rapor_pts_setting', ['id_pembelajaran' => $id_pembelajaran])->row();
        if ($existing) {
            $this->db->where('id_rapor_setting', $existing->id_rapor_setting);
            $this->db->update('rapor_pts_setting', $data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('rapor_pts_setting', $data);
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Pengaturan tanggal cetak, format tanda tangan, dan titimangsa berhasil disimpan');
        redirect('nilai_siswa/rapor_tengah_semester/' . $id_pembelajaran);
    }

    // ==========================================
    // PENGATURAN CEKLIS MAPEL RAPOR PTS (GLOBAL & PER ROMBEL)
    // ==========================================

    private function ensureRaporPTSTablesExist()
    {
        $this->ensureTables();
    }

    public function setting_mapel_rapor_pts($id_pembelajaran = 0)
    {
        ifPermissions('nilai_siswa_list');
        $this->ensureTables();

        $daftar_pembelajaran = $this->getPembelajaranListAktif();
        $id_pembelajaran = (int) $id_pembelajaran;

        // 1. Data Global Mapel
        $mapel_global = $this->db->select('id_mapel, nama_mapel, mapel_singkat, status, urutan, COALESCE(cetak_rapor_pts, 1) as cetak_rapor_pts')
            ->from('mapel')
            ->order_by('urutan', 'ASC')
            ->order_by('nama_mapel', 'ASC')
            ->get()->result();

        // 2. Data Rombel Spesifik jika dipilih
        $pembelajaran_selected = null;
        $mapel_rombel = [];
        if ($id_pembelajaran > 0) {
            foreach ($daftar_pembelajaran as $p) {
                if ($p->id_pembelajaran == $id_pembelajaran) {
                    $pembelajaran_selected = $p;
                    break;
                }
            }

            if (!$pembelajaran_selected) {
                $pembelajaran_selected = $this->getPembelajaranFullDetail($id_pembelajaran);
            }

            $mapel_rombel = $this->db->select('pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel, m.nama_mapel, m.mapel_singkat, m.urutan, ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang, COALESCE(pm.cetak_rapor_pts, 1) as cetak_rapor_pts_pm, COALESCE(m.cetak_rapor_pts, 1) as cetak_rapor_pts_m')
                ->from('pembelajaran_mapel pm')
                ->join('mapel m', 'm.id_mapel = pm.id_mapel')
                ->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left')
                ->where('pm.id_pembelajaran', $id_pembelajaran)
                ->order_by('m.urutan', 'ASC')
                ->order_by('m.nama_mapel', 'ASC')
                ->get()->result();
        }

        $this->page_data = [
            'daftar_pembelajaran'   => $daftar_pembelajaran,
            'id_pembelajaran'       => $id_pembelajaran,
            'pembelajaran_selected' => $pembelajaran_selected,
            'mapel_global'          => $mapel_global,
            'mapel_rombel'          => $mapel_rombel,
        ];

        $this->load->view('nilai_siswa/setting_mapel_rapor_pts', $this->page_data);
    }

    public function simpan_setting_mapel_rapor_pts()
    {
        ifPermissions('nilai_siswa_list');
        postAllowed();
        $this->ensureTables();

        $scope = $this->input->post('scope');

        if ($scope === 'rombel') {
            $id_pembelajaran = (int) $this->input->post('id_pembelajaran');
            if ($id_pembelajaran <= 0) {
                $this->session->set_flashdata('alert-type', 'danger');
                $this->session->set_flashdata('alert', 'Rombel tidak valid.');
                redirect('nilai_siswa/setting_mapel_rapor_pts');
                return;
            }

            $mapel_pilih = $this->input->post('mapel_pts');
            if (!is_array($mapel_pilih)) {
                $mapel_pilih = [];
            }
            $mapel_pilih = array_filter(array_map('intval', $mapel_pilih));

            // Set semua mapel di rombel ini jadi 0
            $this->db->where('id_pembelajaran', $id_pembelajaran)
                ->update('pembelajaran_mapel', ['cetak_rapor_pts' => 0]);

            // Set yang diceklis jadi 1
            if (!empty($mapel_pilih)) {
                $this->db->where('id_pembelajaran', $id_pembelajaran)
                    ->where_in('id_mapel', $mapel_pilih)
                    ->update('pembelajaran_mapel', ['cetak_rapor_pts' => 1]);
            }

            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Pengaturan ceklis mata pelajaran Rapor PTS untuk rombel berhasil disimpan.');
            redirect('nilai_siswa/setting_mapel_rapor_pts/' . $id_pembelajaran);
            return;
        }

        // Scope: Global (Mata Pelajaran Master)
        $mapel_pilih = $this->input->post('mapel_pts');
        if (!is_array($mapel_pilih)) {
            $mapel_pilih = [];
        }
        $mapel_pilih = array_filter(array_map('intval', $mapel_pilih));

        // Set semua mapel global jadi 0
        $this->db->update('mapel', ['cetak_rapor_pts' => 0]);

        // Set yang diceklis jadi 1
        if (!empty($mapel_pilih)) {
            $this->db->where_in('id_mapel', $mapel_pilih)
                ->update('mapel', ['cetak_rapor_pts' => 1]);
        }

        // Terapkan dan sinkronkan juga ke semua data pembelajaran_mapel
        $this->db->query("
            UPDATE pembelajaran_mapel pm
            JOIN mapel m ON m.id_mapel = pm.id_mapel
            SET pm.cetak_rapor_pts = m.cetak_rapor_pts
        ");

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Pengaturan ceklis mata pelajaran Rapor PTS (Global) berhasil disimpan dan diterapkan ke seluruh kelas.');
        redirect('nilai_siswa/setting_mapel_rapor_pts');
    }

    public function reset_setting_mapel_rapor_pts($id_pembelajaran)
    {
        ifPermissions('nilai_siswa_list');
        $this->ensureTables();

        $id_pembelajaran = (int) $id_pembelajaran;
        if ($id_pembelajaran > 0) {
            $this->db->query("
                UPDATE pembelajaran_mapel pm
                JOIN mapel m ON m.id_mapel = pm.id_mapel
                SET pm.cetak_rapor_pts = m.cetak_rapor_pts
                WHERE pm.id_pembelajaran = " . (int)$id_pembelajaran . "
            ");
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Pengaturan ceklis mapel rombel berhasil direset mengikuti pengaturan global.');
            redirect('nilai_siswa/setting_mapel_rapor_pts/' . $id_pembelajaran);
        } else {
            redirect('nilai_siswa/setting_mapel_rapor_pts');
        }
    }

    // ==========================================
    // PENGATURAN TANDA TANGAN & STEMPEL DIGITAL
    // ==========================================

    public function setting_ttd_stempel($id_lembaga = null)
    {
        ifPermissions('nilai_siswa_list');
        $this->ensureTables();

        $daftar_lembaga = $this->db->get('lembaga')->result();
        $id_lembaga = (int) $id_lembaga;
        if (empty($id_lembaga) && !empty($daftar_lembaga)) {
            $id_lembaga = (int) $daftar_lembaga[0]->id_lembaga;
        }

        $lembaga_selected = null;
        foreach ($daftar_lembaga as $l) {
            if ($l->id_lembaga == $id_lembaga) {
                $lembaga_selected = $l;
                break;
            }
        }
        if (!$lembaga_selected && !empty($daftar_lembaga)) {
            $lembaga_selected = $daftar_lembaga[0];
            $id_lembaga = (int) $lembaga_selected->id_lembaga;
        }

        // Cari Kepala Sekolah lembaga ini
        $kepsek = null;
        if (!empty($lembaga_selected)) {
            if (!empty($lembaga_selected->id_ptk_kepsek) && is_numeric($lembaga_selected->id_ptk_kepsek)) {
                $kepsek = $this->db->get_where('ptk', ['id_ptk' => (int)$lembaga_selected->id_ptk_kepsek])->row();
            }
            if (!$kepsek) {
                $kepsek = $this->db->get_where('ptk', ['penugasan' => 'Kepala Sekolah', 'status_keaktifan' => 'Aktif'])->row();
            }
        }

        // Daftar Wali Kelas dari rombel aktif di lembaga ini
        $wali_kelas_list = [];
        if (!empty($id_lembaga)) {
            $q_wali = $this->db->select('p.id_pembelajaran, r.nama_rombel, t.nama_tingkat, tp.tahun_pelajaran, tp.semester, ptk.id_ptk, ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang, ptk.niy, ptk.nik, ptk.ttd_digital, rps.pakai_ttd, rps.pakai_stempel')
                ->from('pembelajaran p')
                ->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left')
                ->join('rombel r', 'r.id_rombel = p.id_rombel', 'left')
                ->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran', 'left')
                ->join('ptk', 'ptk.id_ptk = p.id_ptk_wali', 'left')
                ->join('rapor_pts_setting rps', 'rps.id_pembelajaran = p.id_pembelajaran', 'left')
                ->where('p.id_lembaga', $id_lembaga)
                ->where('p.status', 'Aktif')
                ->where('tp.status', 'Aktif')
                ->order_by('CAST(t.tingkat_angka AS UNSIGNED)', 'ASC')
                ->order_by('r.nama_rombel', 'ASC')
                ->get();
            $wali_kelas_list = ($q_wali && is_object($q_wali)) ? $q_wali->result() : [];
        }

        // Setting default global dari id_pembelajaran = 0
        $global_setting = $this->db->get_where('rapor_pts_setting', ['id_pembelajaran' => 0])->row();
        if (!$global_setting) {
            $global_setting = (object)[
                'pakai_ttd' => 1,
                'pakai_stempel' => 1,
            ];
        }

        $this->page_data = [
            'daftar_lembaga'   => $daftar_lembaga,
            'id_lembaga'       => $id_lembaga,
            'lembaga_selected' => $lembaga_selected,
            'kepsek'           => $kepsek,
            'wali_kelas_list'  => $wali_kelas_list,
            'global_setting'   => $global_setting,
        ];

        $this->load->view('nilai_siswa/setting_ttd_stempel', $this->page_data);
    }

    public function simpan_stempel_lembaga()
    {
        ifPermissions('nilai_siswa_list');
        postAllowed();
        $this->ensureTables();

        $id_lembaga = (int) $this->input->post('id_lembaga');
        if (empty($id_lembaga)) {
            redirect('nilai_siswa/setting_ttd_stempel');
        }

        if (!empty($_FILES['stempel']['name'])) {
            $upload_path = FCPATH . 'uploads/stempel/';
            if (!is_dir($upload_path)) {
                mkdir($upload_path, 0777, true);
            }

            $config = [
                'upload_path'   => $upload_path,
                'allowed_types' => 'png|jpg|jpeg|webp',
                'max_size'      => 3072, // 3MB
                'file_name'     => 'stempel_' . $id_lembaga . '_' . time(),
                'overwrite'     => true,
            ];

            $this->load->library('upload');
            $this->upload->initialize($config);

            if ($this->upload->do_upload('stempel')) {
                $upload_data = $this->upload->data();
                $file_stempel = $upload_data['file_name'];

                $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
                if ($lembaga && !empty($lembaga->stempel) && $lembaga->stempel !== $file_stempel) {
                    $old_file = $upload_path . $lembaga->stempel;
                    if (file_exists($old_file)) {
                        @unlink($old_file);
                    }
                }

                $this->db->where('id_lembaga', $id_lembaga)->update('lembaga', ['stempel' => $file_stempel]);
                $this->session->set_flashdata('alert-type', 'success');
                $this->session->set_flashdata('alert', 'Stempel resmi lembaga berhasil diunggah.');
            } else {
                $this->session->set_flashdata('alert-type', 'danger');
                $this->session->set_flashdata('alert', 'Gagal mengunggah stempel: ' . strip_tags($this->upload->display_errors()));
            }
        }

        redirect('nilai_siswa/setting_ttd_stempel/' . $id_lembaga);
    }

    public function hapus_stempel_lembaga($id_lembaga)
    {
        ifPermissions('nilai_siswa_list');
        $id_lembaga = (int) $id_lembaga;
        $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
        if ($lembaga && !empty($lembaga->stempel)) {
            $file = FCPATH . 'uploads/stempel/' . $lembaga->stempel;
            if (file_exists($file)) {
                @unlink($file);
            }
            $this->db->where('id_lembaga', $id_lembaga)->update('lembaga', ['stempel' => null]);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Stempel lembaga berhasil dihapus.');
        }
        redirect('nilai_siswa/setting_ttd_stempel/' . $id_lembaga);
    }

    public function simpan_ttd_ptk()
    {
        ifPermissions('nilai_siswa_list');
        postAllowed();
        $this->ensureTables();

        $id_ptk = (int) $this->input->post('id_ptk');
        $id_lembaga_redirect = (int) $this->input->post('id_lembaga_redirect');

        if (empty($id_ptk)) {
            redirect('nilai_siswa/setting_ttd_stempel');
        }

        if (!empty($_FILES['ttd_digital']['name'])) {
            $upload_path = FCPATH . 'uploads/ttd/';
            if (!is_dir($upload_path)) {
                mkdir($upload_path, 0777, true);
            }

            $config = [
                'upload_path'   => $upload_path,
                'allowed_types' => 'png|jpg|jpeg|webp',
                'max_size'      => 2048, // 2MB
                'file_name'     => 'ttd_' . $id_ptk . '_' . time(),
                'overwrite'     => true,
            ];

            $this->load->library('upload');
            $this->upload->initialize($config);

            if ($this->upload->do_upload('ttd_digital')) {
                $upload_data = $this->upload->data();
                $file_ttd = $upload_data['file_name'];

                $ptk = $this->db->get_where('ptk', ['id_ptk' => $id_ptk])->row();
                if ($ptk && !empty($ptk->ttd_digital) && $ptk->ttd_digital !== $file_ttd) {
                    $old_file = $upload_path . $ptk->ttd_digital;
                    if (file_exists($old_file)) {
                        @unlink($old_file);
                    }
                }

                $this->db->where('id_ptk', $id_ptk)->update('ptk', ['ttd_digital' => $file_ttd]);
                $this->session->set_flashdata('alert-type', 'success');
                $this->session->set_flashdata('alert', 'Tanda tangan digital berhasil diunggah.');
            } else {
                $this->session->set_flashdata('alert-type', 'danger');
                $this->session->set_flashdata('alert', 'Gagal mengunggah tanda tangan: ' . strip_tags($this->upload->display_errors()));
            }
        }

        redirect('nilai_siswa/setting_ttd_stempel/' . $id_lembaga_redirect);
    }

    public function hapus_ttd_ptk($id_ptk, $id_lembaga_redirect = 0)
    {
        ifPermissions('nilai_siswa_list');
        $id_ptk = (int) $id_ptk;
        $ptk = $this->db->get_where('ptk', ['id_ptk' => $id_ptk])->row();
        if ($ptk && !empty($ptk->ttd_digital)) {
            $file = FCPATH . 'uploads/ttd/' . $ptk->ttd_digital;
            if (file_exists($file)) {
                @unlink($file);
            }
            $this->db->where('id_ptk', $id_ptk)->update('ptk', ['ttd_digital' => null]);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Tanda tangan digital berhasil dihapus.');
        }
        redirect('nilai_siswa/setting_ttd_stempel/' . (int)$id_lembaga_redirect);
    }

    public function simpan_setting_mode_ttd()
    {
        ifPermissions('nilai_siswa_list');
        postAllowed();
        $this->ensureTables();

        $id_lembaga = (int) $this->input->post('id_lembaga');
        $pakai_ttd = $this->input->post('pakai_ttd') ? 1 : 0;
        $pakai_stempel = $this->input->post('pakai_stempel') ? 1 : 0;
        $terapkan_semua = (int) $this->input->post('terapkan_semua');

        // Simpan setting global di id_pembelajaran = 0
        $global = $this->db->get_where('rapor_pts_setting', ['id_pembelajaran' => 0])->row();
        $data_global = [
            'id_pembelajaran' => 0,
            'tempat_terbit'   => 'Ciamis',
            'tanggal_rapor'   => date('Y-m-d'),
            'pakai_ttd'       => $pakai_ttd,
            'pakai_stempel'   => $pakai_stempel,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];
        if ($global) {
            $this->db->where('id_rapor_setting', $global->id_rapor_setting)->update('rapor_pts_setting', $data_global);
        } else {
            $data_global['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('rapor_pts_setting', $data_global);
        }

        // Jika terapkan_semua aktif, update seluruh rombel pada lembaga ini
        if ($terapkan_semua === 1 && !empty($id_lembaga)) {
            $pemb_list = $this->db->select('id_pembelajaran')->where('id_lembaga', $id_lembaga)->get('pembelajaran')->result();
            foreach ($pemb_list as $pb) {
                $pid = (int) $pb->id_pembelajaran;
                $ex = $this->db->get_where('rapor_pts_setting', ['id_pembelajaran' => $pid])->row();
                if ($ex) {
                    $this->db->where('id_rapor_setting', $ex->id_rapor_setting)->update('rapor_pts_setting', [
                        'pakai_ttd'     => $pakai_ttd,
                        'pakai_stempel' => $pakai_stempel,
                        'updated_at'    => date('Y-m-d H:i:s'),
                    ]);
                } else {
                    $this->db->insert('rapor_pts_setting', [
                        'id_pembelajaran' => $pid,
                        'tempat_terbit'   => 'Ciamis',
                        'tanggal_rapor'   => date('Y-m-d'),
                        'pakai_ttd'       => $pakai_ttd,
                        'pakai_stempel'   => $pakai_stempel,
                        'created_at'      => date('Y-m-d H:i:s'),
                        'updated_at'      => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Pengaturan mode tanda tangan dan stempel digital berhasil disimpan.');
        redirect('nilai_siswa/setting_ttd_stempel/' . $id_lembaga);
    }

    public function input_rapor_siswa($id_pembelajaran, $id_siswa)
    {
        ifPermissions('nilai_siswa_list');
        $id_pembelajaran = (int) $id_pembelajaran;
        $id_siswa = (int) $id_siswa;

        $pembelajaran = $this->getPembelajaranFullDetail($id_pembelajaran);
        $siswa = $this->db->get_where('siswa', ['id_siswa' => $id_siswa])->row();
        if (!$pembelajaran || !$siswa) {
            show_404();
        }

        $mapel_list = $this->getMapelPembelajaran($id_pembelajaran);

        // Ambil data nilai per mapel untuk siswa ini
        $nilai_mapel = [];
        foreach ($mapel_list as $m) {
            $ns = $this->db->get_where('nilai_siswa', [
                'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                'id_siswa' => $id_siswa,
            ])->row();

            // Capaian manual jika sudah tersimpan
            $capaian = $this->db->get_where('rapor_pts_capaian', [
                'id_pembelajaran' => $id_pembelajaran,
                'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                'id_siswa' => $id_siswa,
            ])->row();

            $setting_mapel = $this->getSetting((int) $m->id_pembelajaran_mapel);
            $nilai_formatif = $ns ? $ns->nilai_harian : null;
            $nilai_psts = $ns ? $ns->nilai_psts : null;
            $nilai_akhir = $this->hitungNilaiAkhirPTS($nilai_formatif, $nilai_psts, $setting_mapel);

            $default_capaian = $this->generateDeskripsiCapaianDefault($m->nama_mapel, $nilai_akhir);

            $nilai_mapel[] = [
                'id_pembelajaran_mapel' => $m->id_pembelajaran_mapel,
                'nama_mapel' => $m->nama_mapel,
                'mapel_singkat' => $m->mapel_singkat,
                'nama_guru' => $m->nama_ptk ?: '-',
                'formatif' => $nilai_formatif,
                'psts' => $nilai_psts,
                'nilai_akhir' => $nilai_akhir,
                'capaian_kompetensi' => ($capaian && $capaian->capaian_kompetensi !== null) ? $capaian->capaian_kompetensi : '',
                'rekomendasi_capaian' => $default_capaian,
            ];
        }

        // Ambil catatan & ketidakhadiran siswa
        $catatan_siswa = $this->db->get_where('rapor_pts_siswa', [
            'id_pembelajaran' => $id_pembelajaran,
            'id_siswa' => $id_siswa,
        ])->row();

        // Default deskripsi karakter jika masih kosong
        $default_catatan_wali = 'Ananda menunjukkan kedisiplinan dan rasa tanggung jawab yang tinggi di kelas. Prestasi belajar menunjukkan perkembangan positif, pertahankan motivasi belajar serta keaktifan untuk persiapan menghadapi penilaian akhir semester.';

        $this->page_data['page']->title = 'Nilai Siswa';
        $this->page_data['page']->titleUrl = 'nilai_siswa';
        $this->page_data['page']->subtitle = 'Input Capaian & Absensi Rapor PTS';
        $this->page_data['page']->subtitleUrl = 'nilai_siswa/input_rapor_siswa/' . $id_pembelajaran . '/' . $id_siswa;
        $this->page_data['page']->icon = 'solar:pen-bold';

        $this->page_data['pembelajaran']   = $pembelajaran;
        $this->page_data['siswa']          = $siswa;
        $this->page_data['nilai_mapel']    = $nilai_mapel;
        $this->page_data['catatan_siswa']  = $catatan_siswa;
        $this->page_data['default_catatan_wali'] = $default_catatan_wali;

        $this->load->view('nilai_siswa/input_rapor_siswa', $this->page_data);
    }

    public function simpan_rapor_siswa($id_pembelajaran, $id_siswa)
    {
        postAllowed();
        $id_pembelajaran = (int) $id_pembelajaran;
        $id_siswa = (int) $id_siswa;

        // 1. Simpan Catatan Wali Kelas dan Ketidakhadiran
        $sakit = (int) $this->input->post('sakit');
        $izin  = (int) $this->input->post('izin');
        $alpa  = (int) $this->input->post('alpa');
        $catatan_wali = trim((string) $this->input->post('catatan_wali_kelas'));

        $data_siswa = [
            'id_pembelajaran' => $id_pembelajaran,
            'id_siswa' => $id_siswa,
            'sakit' => max(0, $sakit),
            'izin' => max(0, $izin),
            'alpa' => max(0, $alpa),
            'catatan_wali_kelas' => $catatan_wali,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $existing_cat = $this->db->get_where('rapor_pts_siswa', [
            'id_pembelajaran' => $id_pembelajaran,
            'id_siswa' => $id_siswa,
        ])->row();

        if ($existing_cat) {
            $this->db->where('id_rapor_pts_siswa', $existing_cat->id_rapor_pts_siswa);
            $this->db->update('rapor_pts_siswa', $data_siswa);
        } else {
            $data_siswa['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('rapor_pts_siswa', $data_siswa);
        }

        // 2. Simpan Deskripsi Capaian Kompetensi Mapel
        $capaian_inputs = $this->input->post('capaian');
        if (is_array($capaian_inputs)) {
            foreach ($capaian_inputs as $id_pembelajaran_mapel => $deskripsi) {
                $id_pm = (int) $id_pembelajaran_mapel;
                $deskripsi = trim((string) $deskripsi);

                $data_cap = [
                    'id_pembelajaran' => $id_pembelajaran,
                    'id_pembelajaran_mapel' => $id_pm,
                    'id_siswa' => $id_siswa,
                    'capaian_kompetensi' => $deskripsi,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $existing_cap = $this->db->get_where('rapor_pts_capaian', [
                    'id_pembelajaran' => $id_pembelajaran,
                    'id_pembelajaran_mapel' => $id_pm,
                    'id_siswa' => $id_siswa,
                ])->row();

                if ($existing_cap) {
                    $this->db->where('id_rapor_capaian', $existing_cap->id_rapor_capaian);
                    $this->db->update('rapor_pts_capaian', $data_cap);
                } else {
                    $data_cap['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('rapor_pts_capaian', $data_cap);
                }
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Capaian kompetensi dan ketidakhadiran siswa berhasil disimpan');
        redirect('nilai_siswa/rapor_tengah_semester/' . $id_pembelajaran);
    }

    public function cetak_rapor_pts($id_pembelajaran, $id_siswa = null)
    {
        ifPermissions('nilai_siswa_list');
        $id_pembelajaran = (int) $id_pembelajaran;
        $pembelajaran = $this->getPembelajaranFullDetail($id_pembelajaran);
        if (!$pembelajaran) {
            show_404();
        }

        // Jika cetak untuk 1 siswa, pastikan id_pembelajaran tepat sesuai rombel tempat siswa terdaftar
        if (!empty($id_siswa) && $id_siswa !== 'all') {
            $siswa_id = (int) $id_siswa;
            $in_pem = $this->db->get_where('pembelajaran_siswa', [
                'id_pembelajaran' => $id_pembelajaran,
                'peserta_didik_id' => $siswa_id
            ])->row();

            if (!$in_pem) {
                $actual_pem = $this->db->select('p.id_pembelajaran')
                    ->from('pembelajaran_siswa ps')
                    ->join('pembelajaran p', 'p.id_pembelajaran = ps.id_pembelajaran')
                    ->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran')
                    ->where('ps.peserta_didik_id', $siswa_id)
                    ->where('tp.status', 'Aktif')
                    ->order_by('p.id_pembelajaran', 'DESC')
                    ->get()->row();
                if ($actual_pem) {
                    $id_pembelajaran = (int) $actual_pem->id_pembelajaran;
                    $pembelajaran = $this->getPembelajaranFullDetail($id_pembelajaran);
                }
            }
        }

        // Kop Surat resmi sesuai lembaga
        $kop_surat = $this->getKopSuratLembaga($pembelajaran->id_lembaga);

        // Setting Rapor (Titimangsa & Tanggal)
        $setting_rapor = $this->getSettingRaporPTS($id_pembelajaran, $pembelajaran->kabupaten);

        // Wali Kelas (Nama bergelar dan NIY)
        $wali_ptk = null;
        if (!empty($pembelajaran->id_ptk_wali)) {
            $wali_ptk = $this->db->get_where('ptk', ['id_ptk' => (int) $pembelajaran->id_ptk_wali])->row();
        }

        // Kepala Sekolah (Nama bergelar dan NIY)
        $kepsek_ptk = null;
        if (!empty($pembelajaran->id_ptk_kepsek)) {
            $kepsek_ptk = $this->db->get_where('ptk', ['id_ptk' => (int) $pembelajaran->id_ptk_kepsek])->row();
        }

        // Fase Kurikulum Merdeka
        $fase = $this->getFaseKurikulum($pembelajaran->nama_tingkat, $pembelajaran->tingkat_angka);

        // Ambil Siswa yang akan dicetak (Satu siswa atau seluruh siswa kelas)
        if (!empty($id_siswa) && $id_siswa !== 'all') {
            $sq = $this->db->select('s.*')
                ->from('siswa s')
                ->join('pembelajaran_siswa ps', 'ps.peserta_didik_id = s.id_siswa')
                ->where('ps.id_pembelajaran', $id_pembelajaran)
                ->where('s.id_siswa', (int) $id_siswa)
                ->get();
            $siswa_query = ($sq && is_object($sq)) ? $sq->result() : [];
        } else {
            $sq = $this->db->select('s.*')
                ->from('siswa s')
                ->join('pembelajaran_siswa ps', 'ps.peserta_didik_id = s.id_siswa')
                ->where('ps.id_pembelajaran', $id_pembelajaran)
                ->order_by('s.nama_siswa', 'ASC')
                ->get();
            $siswa_query = ($sq && is_object($sq)) ? $sq->result() : [];
        }

        if (empty($siswa_query)) {
            show_404();
        }

        $mapel_list = $this->getMapelPembelajaran($id_pembelajaran);

        // Siapkan data cetak lengkap per siswa
        $rapor_data = [];
        foreach ($siswa_query as $s) {
            $siswa_id = (int) $s->id_siswa;

            // 1. Capaian Mata Pelajaran (Tabel A)
            $mapel_scores = [];
            foreach ($mapel_list as $m) {
                $ns = $this->db->get_where('nilai_siswa', [
                    'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                    'id_siswa' => $siswa_id,
                ])->row();

                $cap = $this->db->get_where('rapor_pts_capaian', [
                    'id_pembelajaran' => $id_pembelajaran,
                    'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                    'id_siswa' => $siswa_id,
                ])->row();

                $setting_mapel = $this->getSetting((int) $m->id_pembelajaran_mapel);
                $formatif = $ns ? $ns->nilai_harian : null;
                $psts = $ns ? $ns->nilai_psts : null;
                $nilai_akhir = $this->hitungNilaiAkhirPTS($formatif, $psts, $setting_mapel);

                $deskripsi = ($cap && !empty($cap->capaian_kompetensi)) 
                    ? $cap->capaian_kompetensi 
                    : $this->generateDeskripsiCapaianDefault($m->nama_mapel, $nilai_akhir);

                $mapel_scores[] = [
                    'nama_mapel' => $m->nama_mapel,
                    'mapel_singkat' => $m->mapel_singkat,
                    'formatif' => ($formatif !== null) ? round((float)$formatif) : '-',
                    'psts' => ($psts !== null) ? round((float)$psts) : '-',
                    'nilai_akhir' => ($nilai_akhir !== null) ? round((float)$nilai_akhir) : '-',
                    'capaian_kompetensi' => $deskripsi,
                ];
            }

            // 2. Ekstrakurikuler Siswa (Tabel B) - Hanya yang terdaftar sebagai anggota ekskul
            $ekskul_rows = [];
            if ($this->db->table_exists('ekstrakurikuler_siswa') && $this->db->table_exists('ekstrakurikuler')) {
                $ekskul_query = $this->db->select('e.nama_ekskul, es.nilai, es.catatan')
                    ->from('ekstrakurikuler_siswa es')
                    ->join('ekstrakurikuler e', 'e.id_ekskul = es.id_ekskul')
                    ->where('es.id_siswa', $siswa_id);
                if (!empty($pembelajaran->id_tahun_pelajaran)) {
                    $ekskul_query->group_start()
                        ->where('e.id_tahun_pelajaran', (int) $pembelajaran->id_tahun_pelajaran)
                        ->or_where('e.id_tahun_pelajaran IS NULL', null, false)
                        ->or_where('e.id_tahun_pelajaran', 0)
                        ->group_end();
                }
                $ekskul_rows = $ekskul_query->get()->result();
            }

            // 3. Catatan & Ketidakhadiran (Tabel C & D)
            $cat_row = $this->db->get_where('rapor_pts_siswa', [
                'id_pembelajaran' => $id_pembelajaran,
                'id_siswa' => $siswa_id,
            ])->row();

            $sakit = $cat_row ? (int) $cat_row->sakit : 0;
            $izin  = $cat_row ? (int) $cat_row->izin : 0;
            $alpa  = $cat_row ? (int) $cat_row->alpa : 0;
            $catatan_wali = ($cat_row && !empty($cat_row->catatan_wali_kelas))
                ? $cat_row->catatan_wali_kelas
                : 'Ananda menunjukkan kedisiplinan dan rasa tanggung jawab yang tinggi di kelas. Prestasi belajar menunjukkan perkembangan positif, pertahankan fokus belajar serta keaktifan berorganisasi untuk persiapan menghadapi penilaian akhir semester.';

            $rapor_data[] = [
                'siswa' => $s,
                'mapel_scores' => $mapel_scores,
                'ekskul' => $ekskul_rows,
                'absensi' => [
                    'sakit' => $sakit,
                    'izin' => $izin,
                    'alpa' => $alpa,
                ],
                'catatan_wali' => $catatan_wali,
            ];
        }

        // Format nama & NIY Kepala Sekolah & Wali Kelas
        $nama_kepsek = $this->formatNamaGelar($kepsek_ptk);
        $niy_kepsek  = $this->formatNiy($kepsek_ptk);
        $nama_wali   = $this->formatNamaGelar($wali_ptk);
        $niy_wali    = $this->formatNiy($wali_ptk);

        // Format tanggal titimangsa Indonesia
        $tgl_indo = $this->formatTanggalIndo($setting_rapor->tanggal_rapor);

        // Ambil data stempel lembaga & tanda tangan digital
        $lembaga_obj = !empty($pembelajaran->id_lembaga) ? $this->db->get_where('lembaga', ['id_lembaga' => (int)$pembelajaran->id_lembaga])->row() : null;

        $pakai_ttd = isset($_GET['pakai_ttd']) ? (int)$_GET['pakai_ttd'] : (isset($setting_rapor->pakai_ttd) ? (int)$setting_rapor->pakai_ttd : 1);
        $pakai_stempel = isset($_GET['pakai_stempel']) ? (int)$_GET['pakai_stempel'] : (isset($setting_rapor->pakai_stempel) ? (int)$setting_rapor->pakai_stempel : 1);

        $file_ttd_kepsek = (!empty($kepsek_ptk) && !empty($kepsek_ptk->ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $kepsek_ptk->ttd_digital)) ? $kepsek_ptk->ttd_digital : null;
        $file_ttd_wali = (!empty($wali_ptk) && !empty($wali_ptk->ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $wali_ptk->ttd_digital)) ? $wali_ptk->ttd_digital : null;
        $file_stempel = (!empty($lembaga_obj) && !empty($lembaga_obj->stempel) && file_exists(FCPATH . 'uploads/stempel/' . $lembaga_obj->stempel)) ? $lembaga_obj->stempel : null;

        $this->page_data['pembelajaran']  = $pembelajaran;
        $this->page_data['kop_surat']     = $kop_surat;
        $this->page_data['setting_rapor'] = $setting_rapor;
        $this->page_data['fase']          = $fase;
        $this->page_data['nama_kepsek']   = $nama_kepsek;
        $this->page_data['niy_kepsek']    = $niy_kepsek;
        $this->page_data['nama_wali']     = $nama_wali;
        $this->page_data['niy_wali']      = $niy_wali;
        $this->page_data['tanggal_rapor_indo'] = $tgl_indo;
        $this->page_data['rapor_data']    = $rapor_data;
        $this->page_data['is_batch']      = empty($id_siswa) || $id_siswa === 'all';
        $this->page_data['pakai_ttd']       = $pakai_ttd;
        $this->page_data['pakai_stempel']   = $pakai_stempel;
        $this->page_data['file_ttd_kepsek'] = $file_ttd_kepsek;
        $this->page_data['file_ttd_wali']   = $file_ttd_wali;
        $this->page_data['file_stempel']    = $file_stempel;

        $this->load->view('nilai_siswa/cetak_rapor_pts', $this->page_data);
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    private function getPembelajaranListAktif()
    {
        $select = 'p.id_pembelajaran, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, w.nama_ptk AS nama_wali_kelas,
            (
                SELECT COUNT(DISTINCT ps.peserta_didik_id)
                FROM pembelajaran_siswa ps
                JOIN siswa s ON s.id_siswa = ps.peserta_didik_id
                LEFT JOIN kelas_jauh_siswa kjs ON kjs.id_siswa = ps.peserta_didik_id
                WHERE ps.id_pembelajaran = p.id_pembelajaran
                  AND s.status_keaktifan = "Aktif"
                  AND kjs.id_siswa IS NULL
            ) AS jumlah_siswa';
        $this->db->select($select, false);
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left');
        $this->db->where('tp.status', 'Aktif');
        $this->db->order_by('l.nama_lembaga', 'ASC');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->result() : [];
    }

    private function getPembelajaranFullDetail($id_pembelajaran)
    {
        $this->db->select('p.*, l.nama_lembaga, l.nama_lembaga_singkat, l.id_ptk_kepsek, l.kabupaten, l.alamat AS alamat_lembaga, l.telepon AS telepon_lembaga, l.email AS email_lembaga, l.logo AS logo_lembaga, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, w.nama_ptk AS nama_wali_kelas, w.niy AS niy_wali_kelas');
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left');
        $this->db->where('p.id_pembelajaran', (int) $id_pembelajaran);
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->row() : null;
    }

    private function getMapelPembelajaran($id_pembelajaran, $only_pts = true)
    {
        $this->db->select('pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel, pm.jumlah_jam, m.nama_mapel, m.mapel_singkat, m.urutan, ptk.nama_ptk, COALESCE(pm.cetak_rapor_pts, 1) as pm_cetak_rapor_pts, COALESCE(m.cetak_rapor_pts, 1) as m_cetak_rapor_pts');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->where('pm.id_pembelajaran', (int) $id_pembelajaran);
        if ($only_pts) {
            $this->db->where('COALESCE(pm.cetak_rapor_pts, 1) =', 1);
            $this->db->where('COALESCE(m.cetak_rapor_pts, 1) =', 1);
        }
        $this->db->order_by('m.urutan', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->result() : [];
    }

    private function getSettingRaporPTS($id_pembelajaran, $default_kota = 'Ciamis')
    {
        $row = $this->db->get_where('rapor_pts_setting', ['id_pembelajaran' => (int) $id_pembelajaran])->row();
        if ($row) {
            if (!isset($row->pakai_ttd)) {
                $row->pakai_ttd = 1;
            }
            if (!isset($row->pakai_stempel)) {
                $row->pakai_stempel = 1;
            }
            return $row;
        }

        $clean_kota = trim((string) preg_replace('/^(KAB\.|KABUPATEN|KOTA)\s+/i', '', (string)$default_kota));
        if (empty($clean_kota)) {
            $clean_kota = 'Ciamis';
        }

        $def = (object) [
            'id_rapor_setting' => 0,
            'id_pembelajaran' => (int) $id_pembelajaran,
            'tempat_terbit' => ucwords(strtolower($clean_kota)),
            'tanggal_rapor' => date('Y-m-d'),
            'pakai_ttd' => 1,
            'pakai_stempel' => 1,
        ];
        return $def;
    }

    private function getKopSuratLembaga($id_lembaga)
    {
        $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => (int) $id_lembaga])->row();
        $kop = null;
        if ($lembaga) {
            $singkat = strtoupper(trim((string)($lembaga->nama_lembaga_singkat ?? '')));
            $nama    = strtoupper(trim((string)($lembaga->nama_lembaga ?? '')));

            if (strpos($singkat, 'SMP') !== false || strpos($nama, 'SMP') !== false) {
                $kop = $this->db->where("nama_kop LIKE '%SMP%' OR nama_lembaga LIKE '%SMP%'")->get('surat_kop')->row();
            } elseif (strpos($singkat, 'SMA') !== false || strpos($nama, 'SMA') !== false) {
                $kop = $this->db->where("nama_kop LIKE '%SMA%' OR nama_lembaga LIKE '%SMA%'")->get('surat_kop')->row();
            } elseif (strpos($singkat, 'PPMK') !== false || strpos($nama, 'PESANTREN') !== false || strpos($nama, 'PONDOK') !== false) {
                $kop = $this->db->where("nama_kop LIKE '%PESANTREN%' OR nama_lembaga LIKE '%PESANTREN%' OR nama_kop LIKE '%PONDOK%'")->get('surat_kop')->row();
            } else {
                $kop = $this->db->where("nama_kop LIKE '%YAYASAN%' OR nama_lembaga LIKE '%YAYASAN%'")->get('surat_kop')->row();
            }
        }
        if (!$kop) {
            $kop = $this->db->order_by('id_kop_surat', 'ASC')->get('surat_kop')->row();
        }
        return $kop;
    }

    private function formatNamaGelar($ptk)
    {
        if (!$ptk) return '________________________';
        $raw_nama = trim((string)($ptk->nama_ptk ?? ''));
        $gd = trim((string)($ptk->gelar_depan ?? ''));
        $gb = trim((string)($ptk->gelar_belakang ?? ''));

        if ($gd === '0' || $gd === '-') $gd = '';
        if ($gb === '0' || $gb === '-') $gb = '';

        // Jika dalam nama_ptk terdapat gelar setelah koma, pisahkan
        $nama_only = $raw_nama;
        $extra_gb = '';
        if (strpos($raw_nama, ',') !== false) {
            $parts = explode(',', $raw_nama, 2);
            $nama_only = trim($parts[0]);
            $extra_gb = trim($parts[1]);
        }

        // Nama PTK dijadikan KAPITAL (hanya namanya saja, tidak dengan gelarnya)
        $nama_kapital = mb_strtoupper($nama_only, 'UTF-8');

        // Gabungkan gelar depan + nama
        $res = !empty($gd) ? ($gd . ' ' . $nama_kapital) : $nama_kapital;

        // Gabungkan gelar belakang
        $all_gb = [];
        if (!empty($extra_gb)) {
            $all_gb[] = $extra_gb;
        }
        if (!empty($gb)) {
            $all_gb[] = $gb;
        }

        if (!empty($all_gb)) {
            $res .= ', ' . implode(', ', $all_gb);
        }

        return $res;
    }

    private function formatNiy($ptk)
    {
        if (!$ptk) return '-';
        $niy = trim((string)($ptk->niy ?? ''));
        if (!empty($niy) && $niy !== '-' && $niy !== '0') {
            return $niy;
        }
        $nuptk = trim((string)($ptk->nuptk ?? ''));
        if (!empty($nuptk) && $nuptk !== '-' && $nuptk !== '0') {
            return $nuptk;
        }
        return '-';
    }

    private function getFaseKurikulum($tingkat_nama, $tingkat_angka = null)
    {
        $str = strtoupper(trim((string)$tingkat_nama . ' ' . (string)$tingkat_angka));
        if (strpos($str, 'VII') !== false || strpos($str, 'VIII') !== false || strpos($str, 'IX') !== false || in_array($tingkat_angka, [7, 8, 9])) {
            return 'Fase D';
        }
        if (strpos($str, 'X') !== false || $tingkat_angka == 10) {
            return 'Fase E';
        }
        if (strpos($str, 'XI') !== false || strpos($str, 'XII') !== false || in_array($tingkat_angka, [11, 12])) {
            return 'Fase F';
        }
        if (in_array($tingkat_angka, [1, 2])) return 'Fase A';
        if (in_array($tingkat_angka, [3, 4])) return 'Fase B';
        if (in_array($tingkat_angka, [5, 6])) return 'Fase C';
        return 'Fase D';
    }

    private function hitungNilaiAkhirPTS($nilai_harian, $nilai_psts, $setting)
    {
        if ($nilai_harian === null && $nilai_psts === null) {
            return null;
        }
        if ($nilai_harian !== null && $nilai_psts === null) {
            return round((float)$nilai_harian);
        }
        if ($nilai_harian === null && $nilai_psts !== null) {
            return round((float)$nilai_psts);
        }

        $persen_h = $setting ? (float)$setting->persen_harian : 40;
        $persen_p = $setting ? (float)$setting->persen_psts : 30;
        $total_persen = $persen_h + $persen_p;

        if ($total_persen > 0) {
            $bobot = (((float)$nilai_harian * $persen_h) + ((float)$nilai_psts * $persen_p)) / $total_persen;
            return round($bobot);
        }

        return round(((float)$nilai_harian + (float)$nilai_psts) / 2);
    }

    private function generateDeskripsiCapaianDefault($nama_mapel, $nilai_akhir)
    {
        if ($nilai_akhir === null || $nilai_akhir === '' || $nilai_akhir === '-') {
            return 'Mengikuti kegiatan pembelajaran ' . $nama_mapel . ' dengan cukup baik.';
        }
        $na = (float)$nilai_akhir;
        if ($na >= 85) {
            return 'Sangat baik dalam penguasaan seluruh materi pembelajaran ' . $nama_mapel . ' dan menunjukkan pemahaman konsep yang mendalam.';
        } elseif ($na >= 75) {
            return 'Mampu memahami materi pembelajaran ' . $nama_mapel . ' dengan baik, perlu sedikit penguatan pada latihan terapan.';
        } elseif ($na >= 65) {
            return 'Cukup menguasai materi pokok pembelajaran ' . $nama_mapel . ', disarankan meningkatkan frekuensi latihan mandiri.';
        } else {
            return 'Perlu bimbingan dan pendampingan berkelanjutan dalam menguasai konsep dasar materi ' . $nama_mapel . '.';
        }
    }

    private function formatTanggalIndo($tanggal)
    {
        if (empty($tanggal) || $tanggal === '0000-00-00') {
            $tanggal = date('Y-m-d');
        }
        $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $time = strtotime($tanggal);
        return date('j', $time) . ' ' . $bulan_indo[(int)date('n', $time)] . ' ' . date('Y', $time);
    }
}

