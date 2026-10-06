<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Kepala_sekolah_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Ambil statistik kontroling guru
     * 1. Kelengkapan Berkas Pembelajaran (CP, TP, ATP, KKTP, Modul Ajar, Kisi/Soal STS, Kisi/Soal SAS)
     * 2. Pemenuhan Berkas Kepanitiaan (Guru terdaftar panitia & upload dokumen panitia)
     * 3. Kelengkapan Data Profil Guru (NIP/NIY, NUPTK, Email, HP, Alamat, Dokumen KTP/KK/Akta/Ijazah)
     */
    public function getKontrolingGuru($id_lembaga = null, $id_ta = null)
    {
        if (!$id_ta) {
            $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
            $id_ta = $active_ta ? $active_ta->id_tahun_pelajaran : 0;
        }

        // Ambil PTK yang ada di pembelajaran_mapel TA ini (guru yang mengajar)
        $sql_guru = "
            SELECT DISTINCT pm.id_ptk
            FROM pembelajaran_mapel pm
            JOIN pembelajaran p ON p.id_pembelajaran = pm.id_pembelajaran
            WHERE p.id_tahun_pelajaran = " . (int)$id_ta . "
              AND p.status = 'Aktif'
        ";
        if ($id_lembaga) {
            $sql_guru .= " AND p.id_lembaga = " . (int)$id_lembaga;
        }
        $ptk_pembelajaran = $this->db->query($sql_guru)->result();
        $ptk_ids_pembelajaran = array_map(function($r) { return (int)$r->id_ptk; }, $ptk_pembelajaran);

        // Ambil PTK TAS aktif yang belum termasuk di atas (tetap dikontrol)
        $this->db->select('id_ptk');
        $this->db->from('ptk');
        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->where_in('penugasan', ['TAS', 'Tenaga Administrasi Sekolah']);
        if (!empty($ptk_ids_pembelajaran)) {
            $this->db->where_not_in('id_ptk', $ptk_ids_pembelajaran);
        }
        $ptk_tas = $this->db->get()->result();
        $ptk_ids_tas = array_map(function($r) { return (int)$r->id_ptk; }, $ptk_tas);

        // Gabungkan: PTK di pembelajaran + PTK TAS
        $ptk_ids_all = array_unique(array_merge($ptk_ids_pembelajaran, $ptk_ids_tas));
        if (empty($ptk_ids_all)) {
            return [];
        }

        // Ambil detail PTK beserta role
        $this->db->select('
            p.id_ptk, 
            p.nama_ptk AS nama, 
            p.nik, 
            p.niy, 
            p.nuptk, 
            p.email, 
            p.telepon AS hp, 
            p.alamat AS alamat_jalan, 
            p.foto,
            p.penugasan,
            MAX(r.title) AS role_title,
            MAX(u.role) AS role_id
        ');
        $this->db->from('ptk p');
        $this->db->join('users u', 'u.id_ptk = p.id_ptk', 'left');
        $this->db->join('roles r', 'r.id = u.role', 'left');
        $this->db->where_in('p.id_ptk', $ptk_ids_all);
        $this->db->group_by('p.id_ptk');
        $ptk_list = $this->db->get()->result();

        $result = [];
        foreach ($ptk_list as $ptk) {
            // Cek apakah status rolenya adalah Guru
            $is_guru = true;
            if (!empty($ptk->penugasan)) {
                if (in_array(trim($ptk->penugasan), ['TAS', 'Tenaga Administrasi Sekolah', 'Kepala Sekolah'])) {
                    $is_guru = false;
                } elseif (stripos($ptk->penugasan, 'Guru') === false) {
                    $is_guru = false;
                }
            }
            if (!empty($ptk->role_title)) {
                if (in_array(trim($ptk->role_title), ['Tenaga Administrasi Sekolah', 'Kepala Sekolah', 'Admin'])) {
                    $is_guru = false;
                } elseif (stripos($ptk->role_title, 'Guru') === false) {
                    $is_guru = false;
                }
            }

            // 1. Berkas Kepanitiaan
            $this->db->select('k.id_kepanitiaan, k.nama_kepanitiaan, ka.jabatan');
            $this->db->from('kepanitiaan_anggota ka');
            $this->db->join('kepanitiaan k', 'k.id_kepanitiaan = ka.id_kepanitiaan');
            $this->db->where('ka.id_ptk', $ptk->id_ptk);
            $this->db->where('k.id_tahun_pelajaran', $id_ta);
            $panitia_list = $this->db->get()->result();

            $total_panitia = count($panitia_list);
            $dokumen_panitia_count = 0;
            foreach ($panitia_list as $pan) {
                $doc_check = $this->db->get_where('kepanitiaan_dokumen', ['id_kepanitiaan' => $pan->id_kepanitiaan])->num_rows();
                if ($doc_check > 0) $dokumen_panitia_count++;
            }
            $persen_kepanitiaan = $total_panitia > 0 ? round(($dokumen_panitia_count / $total_panitia) * 100, 1) : 100; // Jika tidak panitia dianggap N/A (100%)

            // 2. Kelengkapan Profil
            $fields_profil = ['nik', 'niy', 'email', 'hp', 'alamat_jalan'];
            $profil_terisi = 0;
            foreach ($fields_profil as $f) {
                if (!empty($ptk->$f)) $profil_terisi++;
            }
            // Dokumen pribadi PTK (KTP=1, KK=2, Akta=3, Ijazah=5)
            $dok_ptk = $this->db->select('id_jenis_dokumen')->get_where('ptk_dokumen_pribadi', ['id_ptk' => $ptk->id_ptk])->result();
            $dok_ids = array_map(function($d) { return $d->id_jenis_dokumen; }, $dok_ptk);
            $wajib_dok_ptk = [1, 2, 3]; // KTP, KK, Akta
            foreach ($wajib_dok_ptk as $wd) {
                if (in_array($wd, $dok_ids)) $profil_terisi++;
            }
            $total_profil_item = count($fields_profil) + count($wajib_dok_ptk);
            $persen_profil = round(($profil_terisi / $total_profil_item) * 100, 1);

            // 3. Perangkat Pembelajaran & Total Kepatuhan
            if ($is_guru) {
                // Ambil daftar mapel & tingkat yang diampu PTK di TA aktif
                $this->db->select('
                    p.id_tingkat_sekolah,
                    p.id_lembaga,
                    pm.id_mapel,
                    MIN(pm.id_pembelajaran_mapel) AS id_pembelajaran_mapel,
                    m.nama_mapel,
                    t.nama_tingkat,
                    pp.file_cp, pp.cp_drive_file_id,
                    pp.file_tp, pp.tp_drive_file_id,
                    pp.file_atp, pp.atp_drive_file_id,
                    pp.file_kktp, pp.kktp_drive_file_id,
                    pp.file_kisi_sts, pp.kisi_sts_drive_file_id,
                    pp.file_soal_sts, pp.soal_sts_drive_file_id,
                    pp.file_kisi_sas, pp.kisi_sas_drive_file_id,
                    pp.file_soal_sas, pp.soal_sas_drive_file_id,
                    (SELECT COUNT(*) FROM perangkat_pembelajaran_modul_ajar ma WHERE ma.id_tahun_pelajaran = p.id_tahun_pelajaran AND ma.id_tingkat_sekolah = p.id_tingkat_sekolah AND ma.id_mapel = pm.id_mapel) AS total_modul_ajar,
                    (SELECT COUNT(*) FROM agenda_pembelajaran ap JOIN pembelajaran_mapel pm2 ON pm2.id_pembelajaran_mapel = ap.id_pembelajaran_mapel JOIN pembelajaran p2 ON p2.id_pembelajaran = pm2.id_pembelajaran WHERE pm2.id_ptk = pm.id_ptk AND p2.id_tahun_pelajaran = p.id_tahun_pelajaran AND p2.id_tingkat_sekolah = p.id_tingkat_sekolah AND pm2.id_mapel = pm.id_mapel) AS total_agenda
                ');
                $this->db->from('pembelajaran_mapel pm');
                $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
                $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
                $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
                $this->db->join('perangkat_pembelajaran pp', 'pp.id_tahun_pelajaran = p.id_tahun_pelajaran AND pp.id_tingkat_sekolah = p.id_tingkat_sekolah AND pp.id_mapel = pm.id_mapel', 'left');
                $this->db->where('pm.id_ptk', $ptk->id_ptk);
                $this->db->where('p.id_tahun_pelajaran', $id_ta);
                $this->db->where('p.status', 'Aktif');
                if ($id_lembaga) {
                    $this->db->where('p.id_lembaga', $id_lembaga);
                }
                $this->db->group_by('p.id_tahun_pelajaran');
                $this->db->group_by('p.id_lembaga');
                $this->db->group_by('p.id_tingkat_sekolah');
                $this->db->group_by('pm.id_mapel');
                $mapel_diampu = $this->db->get()->result();

                $total_mapel = count($mapel_diampu);
                if ($id_lembaga && $total_mapel == 0) {
                    continue;
                }

                $total_persen_mapel = 0;
                foreach ($mapel_diampu as $row) {
                    $item_percent = 0;
                    if (!empty($row->file_cp) || !empty($row->cp_drive_file_id)) $item_percent += 10;
                    if (!empty($row->file_tp) || !empty($row->tp_drive_file_id)) $item_percent += 10;
                    if (!empty($row->file_atp) || !empty($row->atp_drive_file_id)) $item_percent += 10;
                    if (!empty($row->file_kktp) || !empty($row->kktp_drive_file_id)) $item_percent += 10;
                    if (!empty($row->file_kisi_sts) || !empty($row->kisi_sts_drive_file_id)) $item_percent += 10;
                    if (!empty($row->file_soal_sts) || !empty($row->soal_sts_drive_file_id)) $item_percent += 10;
                    if (!empty($row->file_kisi_sas) || !empty($row->kisi_sas_drive_file_id)) $item_percent += 10;
                    if (!empty($row->file_soal_sas) || !empty($row->soal_sas_drive_file_id)) $item_percent += 10;
                    if (!empty($row->total_modul_ajar) && $row->total_modul_ajar > 0) $item_percent += 10;
                    if (!empty($row->total_agenda) && $row->total_agenda > 0) $item_percent += 10;
                    $total_persen_mapel += $item_percent;
                }

                $persen_pembelajaran = $total_mapel > 0 ? round($total_persen_mapel / $total_mapel, 1) : 0;
                $skor_total = round(($persen_pembelajaran + $persen_kepanitiaan + $persen_profil) / 3, 1);
            } else {
                // Bukan Guru: Tidak wajib mengunggah perangkat pembelajaran, jangan hitung dalam persentase
                $total_mapel = 0;
                $persen_pembelajaran = null;
                // Hanya hitung rata-rata Kepanitiaan + Profil (dibagi 2)
                $skor_total = round(($persen_kepanitiaan + $persen_profil) / 2, 1);
            }

            $result[] = (object) [
                'id_ptk' => $ptk->id_ptk,
                'nama' => $ptk->nama,
                'niy' => $ptk->niy,
                'penugasan' => $ptk->penugasan,
                'role_title' => $ptk->role_title,
                'is_guru' => $is_guru,
                'total_mapel' => $total_mapel,
                'persen_pembelajaran' => $persen_pembelajaran,
                'total_panitia' => $total_panitia,
                'persen_kepanitiaan' => $persen_kepanitiaan,
                'persen_profil' => $persen_profil,
                'skor_total' => $skor_total
            ];
        }

        // Sort dari skor terendah untuk prioritas kontroling
        usort($result, function($a, $b) {
            return $a->skor_total <=> $b->skor_total;
        });

        return $result;
    }

    /**
     * Ambil grafik persentase kehadiran siswa (30 hari efektif terakhir, libur dikecualikan)
     */
    public function getGrafikKehadiranSiswa($id_lembaga = null)
    {
        $join_lembaga = "";
        if ($id_lembaga) {
            $join_lembaga = "
                JOIN pembelajaran_siswa ps ON ps.peserta_didik_id = ph.id_user
                JOIN pembelajaran p ON p.id_pembelajaran = ps.id_pembelajaran AND p.id_lembaga = " . (int)$id_lembaga . "
            ";
        }

        $sql = "
            SELECT * FROM (
                SELECT ph.tanggal,
                       COUNT(DISTINCT CASE WHEN ph.sesi = 'dhuha' THEN ph.id_user END) as dhuha_hadir,
                       COUNT(DISTINCT CASE WHEN ph.sesi = 'dzuhur' THEN ph.id_user END) as dzuhur_hadir,
                       COUNT(DISTINCT ph.id_user) as total_hadir
                FROM presensi_harian ph
                LEFT JOIN pembelajaran_hari_efektif he ON he.tanggal = ph.tanggal
                {$join_lembaga}
                WHERE ph.tipe_user = 'siswa'
                  AND (he.status IS NULL OR he.status != 'Libur')
                  AND DAYOFWEEK(ph.tanggal) NOT IN (1, 7)
                GROUP BY ph.tanggal
                ORDER BY ph.tanggal DESC
                LIMIT 30
            ) t ORDER BY t.tanggal ASC
        ";
        return $this->db->query($sql)->result();
    }

    /**
     * Ambil grafik kehadiran Guru dan Tenaga Administrasi Sekolah (TAS) pada hari efektif
     */
    public function getGrafikKehadiranPTK($id_lembaga = null)
    {
        $join_lembaga = "";
        $where_lembaga = "";
        if ($id_lembaga) {
            $join_lembaga = "LEFT JOIN pembelajaran_mapel pm ON pm.id_ptk = p.id_ptk LEFT JOIN pembelajaran pb ON pb.id_pembelajaran = pm.id_pembelajaran";
            $where_lembaga = "AND (pb.id_lembaga = " . (int)$id_lembaga . " OR p.penugasan IN ('TAS', 'Tenaga Administrasi Sekolah'))";
        }

        $sql = "
            SELECT * FROM (
                SELECT ph.tanggal,
                       COUNT(DISTINCT CASE WHEN p.penugasan LIKE '%Guru%' THEN ph.id_user END) as guru_hadir,
                       COUNT(DISTINCT CASE WHEN (p.penugasan = 'TAS' OR p.penugasan = 'Tenaga Administrasi Sekolah') AND p.penugasan NOT LIKE '%Guru%' THEN ph.id_user END) as tas_hadir,
                       COUNT(DISTINCT ph.id_user) as total_ptk_hadir
                FROM presensi_harian ph
                JOIN ptk p ON p.id_ptk = ph.id_user
                LEFT JOIN pembelajaran_hari_efektif he ON he.tanggal = ph.tanggal
                {$join_lembaga}
                WHERE ph.tipe_user = 'ptk'
                  AND (he.status IS NULL OR he.status != 'Libur')
                  AND DAYOFWEEK(ph.tanggal) NOT IN (1, 7)
                {$where_lembaga}
                GROUP BY ph.tanggal
                ORDER BY ph.tanggal DESC
                LIMIT 30
            ) t ORDER BY t.tanggal ASC
        ";
        return $this->db->query($sql)->result();
    }

    /**
     * Ambil grafik pelanggaran siswa per kategori (khusus hari efektif)
     */
    public function getGrafikPelanggaranSiswa($id_lembaga = null, $id_ta = null)
    {
        $join_pembelajaran = "";
        $where = [];
        if ($id_lembaga || $id_ta) {
            $join_pembelajaran = "
                LEFT JOIN pembelajaran_siswa ps ON ps.peserta_didik_id = kp.id_siswa
                LEFT JOIN pembelajaran p ON p.id_pembelajaran = ps.id_pembelajaran
            ";
            if ($id_lembaga) {
                $where[] = "p.id_lembaga = " . (int)$id_lembaga;
            }
            if ($id_ta) {
                $where[] = "p.id_tahun_pelajaran = " . (int)$id_ta;
            }
        }
        $where[] = "(he.status IS NULL OR he.status != 'Libur')";
        $where[] = "(kp.tanggal_pelanggaran IS NULL OR DAYOFWEEK(kp.tanggal_pelanggaran) NOT IN (1, 7))";
        $where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        $sql = "
            SELECT kat.id_kategori, kat.nama_pelanggaran, kat.bobot_poin,
                   COUNT(kp.id_pelanggaran_siswa) as total_kasus,
                   COALESCE(SUM(CASE WHEN kp.id_pelanggaran_siswa IS NOT NULL THEN kat.bobot_poin ELSE 0 END), 0) as total_poin
            FROM kedisiplinan_pelanggaran_kategori kat
            LEFT JOIN kedisiplinan_pelanggaran_siswa kp ON kp.id_kategori = kat.id_kategori
            LEFT JOIN pembelajaran_hari_efektif he ON he.tanggal = kp.tanggal_pelanggaran
            {$join_pembelajaran}
            {$where_clause}
            GROUP BY kat.id_kategori
            ORDER BY total_kasus DESC, kat.bobot_poin DESC
        ";
        return $this->db->query($sql)->result();
    }

    /**
     * Ambil agregasi keterpenuhan 10 komponen berkas perangkat pembelajaran
     */
    public function getGrafikIndikatorPerangkat($id_lembaga = null, $id_ta = null)
    {
        if (!$id_ta) {
            $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
            $id_ta = $active_ta ? $active_ta->id_tahun_pelajaran : 0;
        }

        $where_lembaga = $id_lembaga ? "AND p.id_lembaga = " . (int)$id_lembaga : "";

        $sql = "
            SELECT 
                COUNT(DISTINCT CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel)) AS total_tingkat_mapel,
                COUNT(DISTINCT CASE WHEN (pp.file_cp != '' AND pp.file_cp IS NOT NULL) OR (pp.cp_drive_file_id != '' AND pp.cp_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS cp_count,
                COUNT(DISTINCT CASE WHEN (pp.file_tp != '' AND pp.file_tp IS NOT NULL) OR (pp.tp_drive_file_id != '' AND pp.tp_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS tp_count,
                COUNT(DISTINCT CASE WHEN (pp.file_atp != '' AND pp.file_atp IS NOT NULL) OR (pp.atp_drive_file_id != '' AND pp.atp_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS atp_count,
                COUNT(DISTINCT CASE WHEN (pp.file_kktp != '' AND pp.file_kktp IS NOT NULL) OR (pp.kktp_drive_file_id != '' AND pp.kktp_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS kktp_count,
                COUNT(DISTINCT CASE WHEN (pp.file_kisi_sts != '' AND pp.file_kisi_sts IS NOT NULL) OR (pp.kisi_sts_drive_file_id != '' AND pp.kisi_sts_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS kisi_sts_count,
                COUNT(DISTINCT CASE WHEN (pp.file_soal_sts != '' AND pp.file_soal_sts IS NOT NULL) OR (pp.soal_sts_drive_file_id != '' AND pp.soal_sts_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS soal_sts_count,
                COUNT(DISTINCT CASE WHEN (pp.file_kisi_sas != '' AND pp.file_kisi_sas IS NOT NULL) OR (pp.kisi_sas_drive_file_id != '' AND pp.kisi_sas_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS kisi_sas_count,
                COUNT(DISTINCT CASE WHEN (pp.file_soal_sas != '' AND pp.file_soal_sas IS NOT NULL) OR (pp.soal_sas_drive_file_id != '' AND pp.soal_sas_drive_file_id IS NOT NULL) THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS soal_sas_count,
                COUNT(DISTINCT CASE WHEN (SELECT COUNT(*) FROM perangkat_pembelajaran_modul_ajar ma WHERE ma.id_tahun_pelajaran = p.id_tahun_pelajaran AND ma.id_tingkat_sekolah = p.id_tingkat_sekolah AND ma.id_mapel = pm.id_mapel) > 0 THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS modul_count,
                COUNT(DISTINCT CASE WHEN (SELECT COUNT(*) FROM agenda_pembelajaran ap JOIN pembelajaran_mapel pm2 ON pm2.id_pembelajaran_mapel = ap.id_pembelajaran_mapel JOIN pembelajaran p2 ON p2.id_pembelajaran = pm2.id_pembelajaran WHERE p2.id_tahun_pelajaran = p.id_tahun_pelajaran AND p2.id_tingkat_sekolah = p.id_tingkat_sekolah AND pm2.id_mapel = pm.id_mapel) > 0 THEN CONCAT(p.id_tingkat_sekolah, '-', pm.id_mapel) END) AS agenda_count
            FROM pembelajaran_mapel pm
            JOIN pembelajaran p ON p.id_pembelajaran = pm.id_pembelajaran
            LEFT JOIN perangkat_pembelajaran pp ON pp.id_tahun_pelajaran = p.id_tahun_pelajaran AND pp.id_tingkat_sekolah = p.id_tingkat_sekolah AND pp.id_mapel = pm.id_mapel
            WHERE p.id_tahun_pelajaran = " . (int)$id_ta . " 
              AND p.status = 'Aktif'
              {$where_lembaga}
        ";
        return $this->db->query($sql)->row();
    }

    /**
     * Ambil daftar kenakalan/pelanggaran siswa terbaru
     */
    public function getKedisiplinanSiswa($limit = 20, $id_lembaga = null)
    {
        $this->db->select('kp.id_pelanggaran_siswa, kp.tanggal_pelanggaran, kp.catatan, kp.tindak_lanjut, s.nama_siswa, s.nisn, r.nama_rombel, l.nama_lembaga_singkat, kat.nama_pelanggaran AS nama_kategori, kat.bobot_poin AS poin');
        $this->db->from('kedisiplinan_pelanggaran_siswa kp');
        $this->db->join('siswa s', 's.id_siswa = kp.id_siswa');
        $this->db->join('pembelajaran_siswa ps', 'ps.peserta_didik_id = s.id_siswa', 'left');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = ps.id_pembelajaran', 'left');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel', 'left');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga', 'left');
        $this->db->join('kedisiplinan_pelanggaran_kategori kat', 'kat.id_kategori = kp.id_kategori', 'left');
        $this->db->join('pembelajaran_hari_efektif he', 'he.tanggal = kp.tanggal_pelanggaran', 'left');
        $this->db->where("(he.status IS NULL OR he.status != 'Libur')");
        $this->db->where("(kp.tanggal_pelanggaran IS NULL OR DAYOFWEEK(kp.tanggal_pelanggaran) NOT IN (1, 7))");
        if ($id_lembaga) {
            $this->db->where('p.id_lembaga', $id_lembaga);
        }
        $this->db->group_by('kp.id_pelanggaran_siswa');
        $this->db->order_by('kp.tanggal_pelanggaran', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    /**
     * Ambil tren kenaikan/penurunan nilai siswa per mapel & rombel
     */
    public function getTrenNilaiSiswa($id_lembaga = null, $id_ta = null)
    {
        if (!$id_ta) {
            $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
            $id_ta = $active_ta ? $active_ta->id_tahun_pelajaran : 0;
        }
        $sql = "
            SELECT m.nama_mapel, r.nama_rombel, l.nama_lembaga_singkat,
                   AVG(ns.nilai_harian) as avg_harian,
                   AVG(ns.nilai_psts) as avg_sts,
                   AVG(ns.nilai_psas) as avg_sas,
                   AVG(ns.nilai_rapor) as avg_rapor,
                   COUNT(DISTINCT ns.id_siswa) as jumlah_siswa
            FROM nilai_siswa ns
            JOIN pembelajaran_mapel pm ON pm.id_pembelajaran_mapel = ns.id_pembelajaran_mapel
            JOIN mapel m ON m.id_mapel = pm.id_mapel
            JOIN pembelajaran p ON p.id_pembelajaran = pm.id_pembelajaran
            JOIN rombel r ON r.id_rombel = p.id_rombel
            JOIN lembaga l ON l.id_lembaga = p.id_lembaga
            WHERE p.id_tahun_pelajaran = " . (int)$id_ta . "
            " . ($id_lembaga ? " AND l.id_lembaga = " . (int)$id_lembaga : "") . "
            GROUP BY pm.id_pembelajaran_mapel
            ORDER BY avg_rapor DESC
            LIMIT 15
        ";
        return $this->db->query($sql)->result();
    }

    /**
     * Ambil kelengkapan data berkas siswa (KK, Akta, KTP Ortu, Ijazah SD/SMP)
     */
    public function getKontrolingDokumenSiswa($id_lembaga = null, $limit = 50, $id_ta = null)
    {
        if (!$id_ta) {
            $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
            $id_ta = $active_ta ? $active_ta->id_tahun_pelajaran : 0;
        }

        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nik, r.nama_rombel, l.nama_lembaga_singkat, l.id_lembaga, l.nama_lembaga');
        $this->db->from('siswa s');
        $this->db->join('pembelajaran_siswa ps', 'ps.peserta_didik_id = s.id_siswa');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = ps.id_pembelajaran');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->where('p.id_tahun_pelajaran', $id_ta);
        $this->db->where('p.status', 'Aktif');
        if ($id_lembaga) {
            $this->db->where('p.id_lembaga', $id_lembaga);
        }
        $this->db->group_by('s.id_siswa');
        if ($limit) {
            $this->db->limit($limit);
        }
        $siswa_list = $this->db->get()->result();

        $result = [];
        foreach ($siswa_list as $sw) {
            // Ambil berkas dokumen siswa
            $docs = $this->db->select('id_jenis_dokumen')->get_where('siswa_dokumen', ['id_siswa' => $sw->id_siswa])->result();
            $doc_ids = array_map(function($d) { return (int)$d->id_jenis_dokumen; }, $docs);

            $has_kk = in_array(2, $doc_ids, true);
            $has_akta = in_array(3, $doc_ids, true);
            $has_ktp_ortu = in_array(1, $doc_ids, true) || in_array(7, $doc_ids, true) || in_array(8, $doc_ids, true);

            $is_sma = (strpos(strtoupper($sw->nama_lembaga), 'SMA') !== false || strpos(strtoupper($sw->nama_lembaga_singkat), 'SMA') !== false);
            $has_ijazah_sd = in_array(9, $doc_ids, true);
            $has_ijazah_smp = in_array(6, $doc_ids, true);

            $ijazah_valid = $is_sma ? $has_ijazah_smp : $has_ijazah_sd;

            $items_wajib = 4;
            $items_lengkap = ($has_kk ? 1 : 0) + ($has_akta ? 1 : 0) + ($has_ktp_ortu ? 1 : 0) + ($ijazah_valid ? 1 : 0);
            $persen = round(($items_lengkap / $items_wajib) * 100, 1);

            $result[] = (object) [
                'id_siswa' => $sw->id_siswa,
                'nama_siswa' => $sw->nama_siswa,
                'nisn' => $sw->nisn,
                'nama_rombel' => $sw->nama_rombel,
                'nama_lembaga' => $sw->nama_lembaga_singkat,
                'has_kk' => $has_kk,
                'has_akta' => $has_akta,
                'has_ktp_ortu' => $has_ktp_ortu,
                'has_ijazah_sd' => $has_ijazah_sd,
                'has_ijazah_smp' => $has_ijazah_smp,
                'is_sma' => $is_sma,
                'ijazah_valid' => $ijazah_valid,
                'persen_lengkap' => $persen
            ];
        }

        // Sort siswa dengan berkas ter-incomplet duluan
        usort($result, function($a, $b) {
            return $a->persen_lengkap <=> $b->persen_lengkap;
        });

        return $result;
    }
}
