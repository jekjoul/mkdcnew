<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Nilai_siswa_model extends MY_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Format nama dan gelar PTK secara standar dan rapi
     */
    public function formatNamaGelar($ptk)
    {
        if (!$ptk) return 'Belum Ditentukan';
        $raw_nama = is_object($ptk) ? trim((string)($ptk->nama_ptk ?? '')) : (is_array($ptk) ? trim((string)($ptk['nama_ptk'] ?? '')) : (string)$ptk);
        if (empty($raw_nama)) return 'Belum Ditentukan';

        $gd = is_object($ptk) ? trim((string)($ptk->gelar_depan ?? '')) : (is_array($ptk) ? trim((string)($ptk['gelar_depan'] ?? '')) : '');
        $gb = is_object($ptk) ? trim((string)($ptk->gelar_belakang ?? '')) : (is_array($ptk) ? trim((string)($ptk['gelar_belakang'] ?? '')) : '');

        if ($gd === '0' || $gd === '-') $gd = '';
        if ($gb === '0' || $gb === '-') $gb = '';

        $nama_only = $raw_nama;
        $extra_gb = '';
        if (strpos($raw_nama, ',') !== false) {
            $parts = explode(',', $raw_nama, 2);
            $nama_only = trim($parts[0]);
            $extra_gb = trim($parts[1]);
        }

        $res = !empty($gd) ? ($gd . ' ' . $nama_only) : $nama_only;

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

    /**
     * Bersihkan nomor telepon untuk link WhatsApp (wa.me)
     */
    public function formatWaLink($telepon, $pesan = '')
    {
        $tel = preg_replace('/[^0-9]/', '', (string)$telepon);
        if (empty($tel)) return '';
        if (substr($tel, 0, 1) === '0') {
            $tel = '62' . substr($tel, 1);
        } elseif (substr($tel, 0, 2) !== '62') {
            $tel = '62' . $tel;
        }
        $url = 'https://wa.me/' . $tel;
        if (!empty($pesan)) {
            $url .= '?text=' . rawurlencode($pesan);
        }
        return $url;
    }

    /**
     * Hitung detail progres kelengkapan nilai Rapor Tengah Semester (PTS/STS) untuk 1 Rombel
     */
    public function getProgressRaporPTSByPembelajaran($id_pembelajaran)
    {
        $id_pembelajaran = (int) $id_pembelajaran;

        // 1. Data Pembelajaran & Rombel
        $pembelajaran = $this->db->select('p.*, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, w.nama_ptk AS nama_wali_kelas, w.gelar_depan AS gelar_depan_wali, w.gelar_belakang AS gelar_belakang_wali, w.telepon AS telepon_wali')
            ->from('pembelajaran p')
            ->join('lembaga l', 'l.id_lembaga = p.id_lembaga')
            ->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah')
            ->join('rombel r', 'r.id_rombel = p.id_rombel')
            ->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran')
            ->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left')
            ->where('p.id_pembelajaran', $id_pembelajaran)
            ->get()->row();

        if (!$pembelajaran) {
            return null;
        }

        $pembelajaran->nama_wali_lengkap = $this->formatNamaGelar((object)[
            'nama_ptk' => $pembelajaran->nama_wali_kelas,
            'gelar_depan' => $pembelajaran->gelar_depan_wali,
            'gelar_belakang' => $pembelajaran->gelar_belakang_wali
        ]);

        // 2. Daftar Siswa Rombel (hanya siswa aktif & reguler non-menginduk)
        $menginduk_ids = [];
        if ($this->db->table_exists('kelas_jauh_siswa')) {
            $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
            if ($q_kj && $q_kj->num_rows() > 0) {
                $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
            }
        }

        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.jenis_kelamin');
        $this->db->from('pembelajaran_siswa ps');
        $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
        $this->db->where('ps.id_pembelajaran', $id_pembelajaran);
        $this->db->where('s.status_keaktifan', 'Aktif');
        if (!empty($menginduk_ids)) {
            $this->db->where_not_in('s.id_siswa', $menginduk_ids);
        }
        $this->db->order_by('s.nama_siswa', 'ASC');
        $siswa_list = $this->db->get()->result();

        $total_siswa = count($siswa_list);

        // 3. Daftar Mata Pelajaran Rombel (Hanya yang dicetak di Rapor PTS)
        $mapel_list = $this->db->select('pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel, pm.id_ptk, pm.jumlah_jam, m.nama_mapel, m.mapel_singkat, m.urutan, ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang, ptk.telepon')
            ->from('pembelajaran_mapel pm')
            ->join('mapel m', 'm.id_mapel = pm.id_mapel')
            ->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left')
            ->where('pm.id_pembelajaran', $id_pembelajaran)
            ->where('COALESCE(pm.cetak_rapor_pts, 1) =', 1)
            ->where('COALESCE(m.cetak_rapor_pts, 1) =', 1)
            ->order_by('m.urutan', 'ASC')
            ->order_by('m.nama_mapel', 'ASC')
            ->get()->result();

        $total_mapel = count($mapel_list);
        $pm_ids = array_column($mapel_list, 'id_pembelajaran_mapel');

        // 4. Tarik Seluruh Nilai (Formatif & PTS)
        $nilai_map = [];
        if (!empty($pm_ids)) {
            $rows_nilai = $this->db->select('id_pembelajaran_mapel, id_siswa, nilai_harian, nilai_psts')
                ->where_in('id_pembelajaran_mapel', $pm_ids)
                ->get('nilai_siswa')->result();

            foreach ($rows_nilai as $rn) {
                $id_pm = (int) $rn->id_pembelajaran_mapel;
                $id_s  = (int) $rn->id_siswa;
                $has_formatif = ($rn->nilai_harian !== null && trim((string)$rn->nilai_harian) !== '');
                $has_psts     = ($rn->nilai_psts !== null && trim((string)$rn->nilai_psts) !== '');

                $nilai_map[$id_pm][$id_s] = [
                    'formatif' => $has_formatif,
                    'psts'     => $has_psts,
                    'val_formatif' => $rn->nilai_harian,
                    'val_psts'     => $rn->nilai_psts,
                ];
            }
        }

        // 5. Tarik Seluruh Capaian Kompetensi Rapor PTS
        $capaian_map = [];
        if (!empty($pm_ids)) {
            $rows_cap = $this->db->select('id_pembelajaran_mapel, id_siswa, capaian_kompetensi')
                ->where('id_pembelajaran', $id_pembelajaran)
                ->where("capaian_kompetensi IS NOT NULL AND TRIM(capaian_kompetensi) != ''")
                ->get('rapor_pts_capaian')->result();

            foreach ($rows_cap as $rc) {
                $capaian_map[(int)$rc->id_pembelajaran_mapel][(int)$rc->id_siswa] = true;
            }
        }

        // 6. Tarik Data Catatan & Absensi Wali Kelas
        $catatan_wali_map = [];
        $rows_cw = $this->db->select('id_siswa, sakit, izin, alpa, catatan_wali_kelas')
            ->where('id_pembelajaran', $id_pembelajaran)
            ->get('rapor_pts_siswa')->result();

        foreach ($rows_cw as $rcw) {
            $catatan_wali_map[(int)$rcw->id_siswa] = [
                'has_catatan' => !empty(trim((string)$rcw->catatan_wali_kelas)),
                'catatan'     => $rcw->catatan_wali_kelas,
                'sakit'       => (int) $rcw->sakit,
                'izin'        => (int) $rcw->izin,
                'alpa'        => (int) $rcw->alpa,
                'has_absensi' => ((int)$rcw->sakit > 0 || (int)$rcw->izin > 0 || (int)$rcw->alpa > 0),
            ];
        }

        // 7. Hitung Kelengkapan per Mata Pelajaran
        $rekap_mapel = [];
        $mapel_lengkap_count = 0;
        $mapel_proses_count = 0;
        $mapel_belum_count = 0;
        $sum_persen_mapel = 0;

        foreach ($mapel_list as $m) {
            $id_pm = (int) $m->id_pembelajaran_mapel;
            $cnt_formatif = 0;
            $cnt_psts = 0;
            $cnt_capaian = 0;
            $cnt_lengkap = 0;

            foreach ($siswa_list as $s) {
                $id_s = (int) $s->id_siswa;
                $has_f = !empty($nilai_map[$id_pm][$id_s]['formatif']);
                $has_p = !empty($nilai_map[$id_pm][$id_s]['psts']);
                $has_c = !empty($capaian_map[$id_pm][$id_s]);

                if ($has_f) $cnt_formatif++;
                if ($has_p) $cnt_psts++;
                if ($has_c) $cnt_capaian++;
                if ($has_f && $has_p && $has_c) {
                    $cnt_lengkap++;
                }
            }

            $persen_formatif = ($total_siswa > 0) ? round(($cnt_formatif / $total_siswa) * 100, 1) : 0;
            $persen_psts     = ($total_siswa > 0) ? round(($cnt_psts / $total_siswa) * 100, 1) : 0;
            $persen_capaian  = ($total_siswa > 0) ? round(($cnt_capaian / $total_siswa) * 100, 1) : 0;
            $persen_lengkap  = ($total_siswa > 0) ? round(($cnt_lengkap / $total_siswa) * 100, 1) : 0;

            // Rata-rata komprehensif keterisian 3 komponen rapor PTS
            $persen_overall  = ($total_siswa > 0) ? round((($cnt_formatif + $cnt_psts + $cnt_capaian) / (3 * $total_siswa)) * 100, 1) : 0;

            if ($cnt_lengkap >= $total_siswa && $total_siswa > 0) {
                $status_mapel = 'Lengkap';
                $mapel_lengkap_count++;
            } elseif ($cnt_formatif == 0 && $cnt_psts == 0 && $cnt_capaian == 0) {
                $status_mapel = 'Belum';
                $mapel_belum_count++;
            } else {
                $status_mapel = 'Proses';
                $mapel_proses_count++;
            }

            $sum_persen_mapel += $persen_overall;

            $nama_guru = $this->formatNamaGelar((object)[
                'nama_ptk' => $m->nama_ptk,
                'gelar_depan' => $m->gelar_depan,
                'gelar_belakang' => $m->gelar_belakang
            ]);

            $wa_pesan = "Assalamu'alaikum Wr. Wb. Bapak/Ibu {$nama_guru}, mengingatkan untuk pengisian Nilai Rapor Tengah Semester (PTS) mata pelajaran {$m->nama_mapel} untuk kelas {$pembelajaran->nama_rombel}. Saat ini kelengkapan pengisian mencapai {$persen_overall}%. Terima kasih.";
            $wa_link = !empty($m->telepon) ? $this->formatWaLink($m->telepon, $wa_pesan) : '';

            $rekap_mapel[] = (object) [
                'id_pembelajaran_mapel' => $id_pm,
                'id_mapel'              => $m->id_mapel,
                'nama_mapel'            => $m->nama_mapel,
                'mapel_singkat'         => $m->mapel_singkat,
                'nama_guru'             => $nama_guru,
                'telepon'               => $m->telepon,
                'wa_link'               => $wa_link,
                'total_siswa'           => $total_siswa,
                'terisi_formatif'       => $cnt_formatif,
                'persen_formatif'       => $persen_formatif,
                'terisi_psts'           => $cnt_psts,
                'persen_psts'           => $persen_psts,
                'terisi_capaian'        => $cnt_capaian,
                'persen_capaian'        => $persen_capaian,
                'terisi_lengkap'        => $cnt_lengkap,
                'persen_lengkap'        => $persen_lengkap,
                'persen_overall'        => $persen_overall,
                'status'                => $status_mapel,
            ];
        }

        // 8. Hitung Kelengkapan per Siswa
        $rekap_siswa = [];
        $siswa_siap_cetak_count = 0;
        $total_catatan_wali = 0;

        foreach ($siswa_list as $s) {
            $id_s = (int) $s->id_siswa;
            $cnt_mapel_lengkap_siswa = 0;
            $cnt_mapel_ada_nilai = 0;

            foreach ($mapel_list as $m) {
                $id_pm = (int) $m->id_pembelajaran_mapel;
                $has_f = !empty($nilai_map[$id_pm][$id_s]['formatif']);
                $has_p = !empty($nilai_map[$id_pm][$id_s]['psts']);
                $has_c = !empty($capaian_map[$id_pm][$id_s]);

                if ($has_f && $has_p && $has_c) {
                    $cnt_mapel_lengkap_siswa++;
                }
                if ($has_f || $has_p || $has_c) {
                    $cnt_mapel_ada_nilai++;
                }
            }

            $info_wali = isset($catatan_wali_map[$id_s]) ? $catatan_wali_map[$id_s] : [
                'has_catatan' => false,
                'catatan' => '',
                'sakit' => 0,
                'izin' => 0,
                'alpa' => 0,
                'has_absensi' => false,
            ];

            if ($info_wali['has_catatan']) {
                $total_catatan_wali++;
            }

            $persen_siswa = ($total_mapel > 0) ? round(($cnt_mapel_lengkap_siswa / $total_mapel) * 100, 1) : 0;
            $is_siap_cetak = ($cnt_mapel_lengkap_siswa >= $total_mapel && $total_mapel > 0 && $info_wali['has_catatan']);

            if ($is_siap_cetak) {
                $siswa_siap_cetak_count++;
            }

            $rekap_siswa[] = (object) [
                'id_siswa'            => $id_s,
                'nama_siswa'          => $s->nama_siswa,
                'nisn'                => $s->nisn,
                'nipd'                => $s->nipd,
                'jenis_kelamin'       => $s->jenis_kelamin,
                'mapel_lengkap_count' => $cnt_mapel_lengkap_siswa,
                'total_mapel'         => $total_mapel,
                'persen_siswa'        => $persen_siswa,
                'has_catatan_wali'    => $info_wali['has_catatan'],
                'catatan_wali'        => $info_wali['catatan'],
                'sakit'               => $info_wali['sakit'],
                'izin'                => $info_wali['izin'],
                'alpa'                => $info_wali['alpa'],
                'is_siap_cetak'       => $is_siap_cetak,
            ];
        }

        $avg_persen_rombel = ($total_mapel > 0) ? round($sum_persen_mapel / $total_mapel, 1) : 0;
        $persen_catatan_wali = ($total_siswa > 0) ? round(($total_catatan_wali / $total_siswa) * 100, 1) : 0;
        $persen_siap_cetak = ($total_siswa > 0) ? round(($siswa_siap_cetak_count / $total_siswa) * 100, 1) : 0;

        return [
            'pembelajaran' => $pembelajaran,
            'summary' => [
                'total_siswa'            => $total_siswa,
                'total_mapel'            => $total_mapel,
                'mapel_lengkap_count'    => $mapel_lengkap_count,
                'mapel_proses_count'     => $mapel_proses_count,
                'mapel_belum_count'      => $mapel_belum_count,
                'avg_persen_rombel'      => $avg_persen_rombel,
                'siswa_siap_cetak_count' => $siswa_siap_cetak_count,
                'persen_siap_cetak'      => $persen_siap_cetak,
                'total_catatan_wali'     => $total_catatan_wali,
                'persen_catatan_wali'    => $persen_catatan_wali,
            ],
            'rekap_mapel' => $rekap_mapel,
            'rekap_siswa' => $rekap_siswa,
        ];
    }

    /**
     * Hitung rekapitulasi persentase pengisian Rapor PTS untuk SELURUH Rombel
     * Digunakan untuk Admin / Waka Kurikulum / Kepala Sekolah
     */
    public function getRekapSemuaRombelPTS($id_tahun_pelajaran = null, $id_lembaga = null)
    {
        $this->db->select('p.id_pembelajaran, p.id_lembaga, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, w.nama_ptk AS nama_wali_kelas, w.gelar_depan AS gelar_depan_wali, w.gelar_belakang AS gelar_belakang_wali, w.telepon AS telepon_wali, COUNT(DISTINCT ps.peserta_didik_id) AS total_siswa');
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left');
        $this->db->join('pembelajaran_siswa ps', 'ps.id_pembelajaran = p.id_pembelajaran', 'left');

        if (!empty($id_tahun_pelajaran)) {
            $this->db->where('p.id_tahun_pelajaran', (int)$id_tahun_pelajaran);
        } else {
            $this->db->where('tp.status', 'Aktif');
        }

        if (!empty($id_lembaga)) {
            $this->db->where('p.id_lembaga', (int)$id_lembaga);
        }

        $this->db->group_by('p.id_pembelajaran');
        $this->db->order_by('l.id_lembaga', 'ASC');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $rombel_list = $this->db->get()->result();

        $rekap_rombel = [];
        $total_sekolah_siswa = 0;
        $total_sekolah_mapel = 0;
        $sum_overall_persen = 0;
        $rombel_lengkap_count = 0;

        foreach ($rombel_list as $row) {
            $id_pemb = (int) $row->id_pembelajaran;
            $tot_siswa = (int) $row->total_siswa;
            $total_sekolah_siswa += $tot_siswa;

            // Hitung total mapel (hanya yang dicetak di rapor PTS)
            $cnt_mapel = $this->db->from('pembelajaran_mapel pm')
                ->join('mapel m', 'm.id_mapel = pm.id_mapel')
                ->where('pm.id_pembelajaran', $id_pemb)
                ->where('COALESCE(pm.cetak_rapor_pts, 1) =', 1)
                ->where('COALESCE(m.cetak_rapor_pts, 1) =', 1)
                ->count_all_results();
            $total_sekolah_mapel += $cnt_mapel;

            // Ambil PM ids (hanya yang dicetak di rapor PTS)
            $pm_rows = $this->db->select('pm.id_pembelajaran_mapel')
                ->from('pembelajaran_mapel pm')
                ->join('mapel m', 'm.id_mapel = pm.id_mapel')
                ->where('pm.id_pembelajaran', $id_pemb)
                ->where('COALESCE(pm.cetak_rapor_pts, 1) =', 1)
                ->where('COALESCE(m.cetak_rapor_pts, 1) =', 1)
                ->get()->result();
            $pm_ids = array_column($pm_rows, 'id_pembelajaran_mapel');

            $terisi_formatif = 0;
            $terisi_psts = 0;
            $terisi_capaian = 0;

            if (!empty($pm_ids) && $tot_siswa > 0) {
                // Formatif
                $qf = $this->db->select('COUNT(id_nilai_siswa) as cnt')
                    ->where_in('id_pembelajaran_mapel', $pm_ids)
                    ->where("nilai_harian IS NOT NULL AND TRIM(nilai_harian) != ''")
                    ->get('nilai_siswa')->row();
                $terisi_formatif = $qf ? (int)$qf->cnt : 0;

                // PTS
                $qp = $this->db->select('COUNT(id_nilai_siswa) as cnt')
                    ->where_in('id_pembelajaran_mapel', $pm_ids)
                    ->where("nilai_psts IS NOT NULL AND TRIM(nilai_psts) != ''")
                    ->get('nilai_siswa')->row();
                $terisi_psts = $qp ? (int)$qp->cnt : 0;

                // Capaian (hanya mapel yang dicetak di PTS)
                $qc = $this->db->select('COUNT(id_rapor_capaian) as cnt')
                    ->where('id_pembelajaran', $id_pemb)
                    ->where_in('id_pembelajaran_mapel', $pm_ids)
                    ->where("capaian_kompetensi IS NOT NULL AND TRIM(capaian_kompetensi) != ''")
                    ->get('rapor_pts_capaian')->row();
                $terisi_capaian = $qc ? (int)$qc->cnt : 0;
            }

            $total_target_poin = 3 * $cnt_mapel * $tot_siswa;
            $total_terisi_poin = $terisi_formatif + $terisi_psts + $terisi_capaian;
            $persen_rombel = ($total_target_poin > 0) ? round(($total_terisi_poin / $total_target_poin) * 100, 1) : 0;

            $sum_overall_persen += $persen_rombel;

            $is_lengkap = ($persen_rombel >= 100);
            if ($is_lengkap) {
                $rombel_lengkap_count++;
            }

            $nama_wali = $this->formatNamaGelar((object)[
                'nama_ptk' => $row->nama_wali_kelas,
                'gelar_depan' => $row->gelar_depan_wali,
                'gelar_belakang' => $row->gelar_belakang_wali
            ]);

            $rekap_rombel[] = (object) [
                'id_pembelajaran'     => $id_pemb,
                'id_lembaga'          => $row->id_lembaga,
                'nama_lembaga'        => $row->nama_lembaga,
                'nama_lembaga_singkat'=> $row->nama_lembaga_singkat,
                'nama_tingkat'        => $row->nama_tingkat,
                'nama_rombel'         => $row->nama_rombel,
                'nama_wali'           => $nama_wali,
                'telepon_wali'        => $row->telepon_wali,
                'total_siswa'         => $tot_siswa,
                'total_mapel'         => $cnt_mapel,
                'persen_rombel'       => $persen_rombel,
                'is_lengkap'          => $is_lengkap,
            ];
        }

        $total_rombel = count($rekap_rombel);
        $avg_persen_sekolah = ($total_rombel > 0) ? round($sum_overall_persen / $total_rombel, 1) : 0;

        return [
            'summary' => [
                'total_rombel'         => $total_rombel,
                'total_sekolah_siswa'  => $total_sekolah_siswa,
                'total_sekolah_mapel'  => $total_sekolah_mapel,
                'avg_persen_sekolah'   => $avg_persen_sekolah,
                'rombel_lengkap_count' => $rombel_lengkap_count,
                'rombel_proses_count'  => max(0, $total_rombel - $rombel_lengkap_count),
            ],
            'rekap_rombel' => $rekap_rombel
        ];
    }
}
