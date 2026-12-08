<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Perangkat_pembelajaran_model extends MY_Model
{
    private $perangkat_table = 'perangkat_pembelajaran';
    private $agenda_table = 'agenda_pembelajaran';
    private $wordml_field = 'file_prota';
    private $wordml_in_section_f = false;
    private $wordml_is_landscape = false;
    private $wordml_num_instances = [];
    private $wordml_next_num_id = 1;
    private $wordml_soal_p_num_id = 0;
    private $wordml_soal_opt_num_id = 0;
    private $wordml_soal_kunci_broken = false;

    public function ensureTables()
    {
        $this->load->dbforge();

        // Drop old table schemas if necessary to recreate clean new structure
        if ($this->db->table_exists('perangkat_materi_harian')) {
            $this->dbforge->drop_table('perangkat_materi_harian', true);
        }

        if ($this->db->table_exists('perangkat_pembelajaran')) {
            if (!$this->db->field_exists('id_tahun_pelajaran', 'perangkat_pembelajaran')) {
                $this->dbforge->drop_table('perangkat_pembelajaran', true);
            }
        }

        if (!$this->db->table_exists('perangkat_pembelajaran')) {
            $this->dbforge->add_field([
                'id_perangkat' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_tahun_pelajaran' => ['type' => 'INT', 'constraint' => 11],
                'id_tingkat_sekolah' => ['type' => 'INT', 'constraint' => 11],
                'id_mapel' => ['type' => 'INT', 'constraint' => 11],
                'file_cp' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'file_tp' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'file_atp' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'file_modul_ajar' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'file_kisi_sts' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'file_soal_sts' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'file_kisi_sas' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'file_soal_sas' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_perangkat', true);
            $this->dbforge->create_table('perangkat_pembelajaran', true);
        } else {
            if (!$this->db->field_exists('rangkuman_ai', 'perangkat_pembelajaran')) {
                $this->dbforge->add_column('perangkat_pembelajaran', [
                    'rangkuman_ai' => ['type' => 'MEDIUMTEXT', 'null' => true]
                ]);
            }
            // Kolom 8 Berkas Terpadu & Drive File ID
            $new_perangkat_cols = [
                'file_prota' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'prota_drive_file_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'file_cp_atp' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'cp_atp_drive_file_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'file_kktp' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'kktp_drive_file_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'file_promes' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'promes_drive_file_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'file_remedial' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'remedial_drive_file_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            ];
            foreach ($new_perangkat_cols as $c_name => $c_def) {
                if (!$this->db->field_exists($c_name, 'perangkat_pembelajaran')) {
                    $this->dbforge->add_column('perangkat_pembelajaran', [$c_name => $c_def]);
                }
            }
        }

        if (!$this->db->table_exists('agenda_pembelajaran')) {
            $this->dbforge->add_field([
                'id_agenda' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran_mapel' => ['type' => 'INT', 'constraint' => 11],
                'tanggal' => ['type' => 'DATE'],
                'hari' => ['type' => 'VARCHAR', 'constraint' => 20],
                'pertemuan_ke' => ['type' => 'INT', 'constraint' => 11],
                'materi' => ['type' => 'TEXT', 'null' => true],
                'kegiatan' => ['type' => 'TEXT', 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Belum'],
                'catatan' => ['type' => 'TEXT', 'null' => true],
                'jumlah_jam' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'jam_mulai' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
                'jam_selesai' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
                'link_video' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'slide_drive_id' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_agenda', true);
            $this->dbforge->add_key('id_pembelajaran_mapel');
            $this->dbforge->create_table('agenda_pembelajaran', true);
        } else {
            if (!$this->db->field_exists('slide_drive_id', 'agenda_pembelajaran')) {
                $this->dbforge->add_column('agenda_pembelajaran', [
                    'slide_drive_id' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]
                ]);
            }
            if (!$this->db->field_exists('link_video', 'agenda_pembelajaran')) {
                $this->dbforge->add_column('agenda_pembelajaran', [
                    'link_video' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]
                ]);
            }
            if (!$this->db->field_exists('id_modul_ajar', 'agenda_pembelajaran')) {
                $this->dbforge->add_column('agenda_pembelajaran', [
                    'id_modul_ajar' => ['type' => 'INT', 'constraint' => 11, 'null' => true]
                ]);
            }
            if (!$this->db->field_exists('urutan_materi', 'agenda_pembelajaran')) {
                $this->dbforge->add_column('agenda_pembelajaran', [
                    'urutan_materi' => ['type' => 'INT', 'constraint' => 11, 'default' => 1]
                ]);
            }
            if (!$this->db->field_exists('status_kbm', 'agenda_pembelajaran')) {
                $this->dbforge->add_column('agenda_pembelajaran', [
                    'status_kbm' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Terlaksana']
                ]);
            }
        }

        $this->ensureAlokasiWaktuTable();
    }

    /**
     * Pastikan tabel perangkat_alokasi_waktu tersedia beserta kolom relasi Bagian E pada perangkat_pembelajaran_modul_ajar.
     */
    public function ensureAlokasiWaktuTable()
    {
        if (!$this->db->table_exists('perangkat_alokasi_waktu')) {
            $this->load->dbforge();
            $this->dbforge->add_field([
                'id_alokasi'         => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'tahun_pelajaran'    => ['type' => 'VARCHAR', 'constraint' => 30],
                'id_tahun_pelajaran' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'id_tingkat_sekolah' => ['type' => 'INT', 'constraint' => 11],
                'id_mapel'           => ['type' => 'INT', 'constraint' => 11],
                'semester'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Ganjil'],
                'no_urut'            => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'elemen_bab'         => ['type' => 'VARCHAR', 'constraint' => 255],
                'lingkup_tp'         => ['type' => 'TEXT', 'null' => true],
                'alokasi_jp'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_alokasi', true);
            $this->dbforge->add_key('tahun_pelajaran');
            $this->dbforge->add_key('id_tingkat_sekolah');
            $this->dbforge->add_key('id_mapel');
            $this->dbforge->create_table('perangkat_alokasi_waktu', true);
        }

        if ($this->db->table_exists('perangkat_pembelajaran_modul_ajar')) {
            $modul_extra_cols = [
                'id_alokasi' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'semester'   => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'lingkup_tp' => ['type' => 'TEXT', 'null' => true],
                'alokasi_jp' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'no_urut'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            ];
            foreach ($modul_extra_cols as $col_name => $col_def) {
                if (!$this->db->field_exists($col_name, 'perangkat_pembelajaran_modul_ajar')) {
                    $this->load->dbforge();
                    $this->dbforge->add_column('perangkat_pembelajaran_modul_ajar', [$col_name => $col_def]);
                }
            }
        }
    }

    public function getPembelajaranMapel($id_pembelajaran_mapel)
    {
        $this->db->select('pm.*, p.id_tahun_pelajaran, p.id_tingkat_sekolah, p.id_rombel, l.nama_lembaga, l.nama_lembaga_singkat, l.logo, l.alamat, l.kabupaten, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, tp.kurikulum, m.nama_mapel, m.mapel_singkat, ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang, ptk.niy, ptk.nuptk, ks.nama_ptk as nama_kepsek, ks.gelar_depan as kepsek_gelar_depan, ks.gelar_belakang as kepsek_gelar_belakang, ks.niy as kepsek_niy, ks.nuptk as kepsek_nuptk');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->join('ptk ks', 'ks.id_ptk = l.id_ptk_kepsek', 'left');
        $this->db->where('pm.id_pembelajaran_mapel', (int) $id_pembelajaran_mapel);
        $this->db->reconnect();
        $query = $this->db->get();
        if ($query) {
            return $query->row();
        }
        return null;
    }

    public function getPerangkatByMapel($id_pembelajaran_mapel)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return null;

        $perangkat = $this->db->get_where($this->perangkat_table, [
            'id_tahun_pelajaran' => $item->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel
        ])->row();

        // Auto-inherit berkas tahunan jika semester Genap aktif
        if (strtolower((string) $item->semester) === 'genap') {
            $ganjil_tp = $this->db->get_where('pembelajaran_tahun_pelajaran', [
                'tahun_pelajaran' => $item->tahun_pelajaran,
                'semester'        => 'Ganjil'
            ])->row();

            if ($ganjil_tp) {
                $perangkat_ganjil = $this->db->get_where($this->perangkat_table, [
                    'id_tahun_pelajaran' => $ganjil_tp->id_tahun_pelajaran,
                    'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
                    'id_mapel'           => $item->id_mapel
                ])->row();

                if ($perangkat_ganjil) {
                    if (!$perangkat) {
                        $perangkat = new stdClass();
                        $perangkat->id_perangkat = null;
                        $perangkat->id_tahun_pelajaran = $item->id_tahun_pelajaran;
                        $perangkat->id_tingkat_sekolah = $item->id_tingkat_sekolah;
                        $perangkat->id_mapel = $item->id_mapel;
                    }
                    $tahunan_cols = [
                        'file_prota', 'prota_drive_file_id',
                        'file_cp_atp', 'cp_atp_drive_file_id',
                        'file_cp', 'cp_drive_file_id',
                        'file_tp', 'tp_drive_file_id',
                        'file_atp', 'atp_drive_file_id'
                    ];
                    foreach ($tahunan_cols as $tc) {
                        if (empty($perangkat->$tc) && !empty($perangkat_ganjil->$tc)) {
                            $perangkat->$tc = $perangkat_ganjil->$tc;
                            $perangkat->{'inherited_' . $tc} = true;
                        }
                    }
                }
            }
        }

        return $perangkat;
    }

    public function getPerangkatDocTextByMapel($id_pembelajaran_mapel, $docType = 'atp', $semester_target = null)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return '';

        $file_col = 'file_' . $docType;
        $drive_col = $docType . '_drive_file_id';
        $perangkat = null;

        if (!empty($semester_target)) {
            $sem_row = $this->getPerangkatByMapelSemester($id_pembelajaran_mapel, $semester_target);
            if ($sem_row && !empty($sem_row->$file_col)) {
                $perangkat = $sem_row;
            }
        }

        if (!$perangkat || empty($perangkat->$file_col)) {
            $this->db->where('id_tahun_pelajaran', $item->id_tahun_pelajaran);
            $this->db->where('id_tingkat_sekolah', $item->id_tingkat_sekolah);
            $this->db->where('id_mapel', $item->id_mapel);
            $this->db->where("({$file_col} IS NOT NULL AND {$file_col} != '')");
            $this->db->order_by('id_perangkat', 'DESC');
            $perangkat = $this->db->get($this->perangkat_table)->row();
        }

        if (!$perangkat || empty($perangkat->$file_col)) {
            $perangkat = $this->getPerangkatByMapel($id_pembelajaran_mapel);
            if (!$perangkat || empty($perangkat->$file_col)) {
                if (in_array($docType, ['cp', 'atp', 'tp']) && !empty($perangkat->file_cp_atp)) {
                    $file_col = 'file_cp_atp';
                    $drive_col = 'cp_atp_drive_file_id';
                } else {
                    return '';
                }
            }
        }

        $doc_filename = $perangkat->$file_col;
        $doc_drive_id = !empty($perangkat->$drive_col) ? $perangkat->$drive_col : null;

        $doc_path = './uploads/perangkat_pembelajaran/' . $doc_filename;
        $temp_doc = false;
        $is_xlsx = (strpos(strtolower($doc_filename), '.xlsx') !== false || strpos(strtolower($doc_filename), '.xls') !== false);

        $local_valid = (is_file($doc_path) && filesize($doc_path) > 0);

        if (!$local_valid && !empty($doc_drive_id)) {
            $safe_name = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)$doc_filename);
            $doc_path = sys_get_temp_dir() . '/' . $docType . '_agenda_' . time() . '_' . $safe_name;
            $ci =& get_instance();
            $ci->load->library('GoogleDrive_Helper');
            $success = $ci->googledrive_helper->downloadGoogleFile($doc_drive_id, $doc_path, $is_xlsx);
            if ($success && is_file($doc_path) && filesize($doc_path) > 0) {
                $temp_doc = true;
            } else {
                return '';
            }
        } elseif (!$local_valid) {
            return '';
        }

        $extracted_text = '';
        if (is_file($doc_path) && filesize($doc_path) > 0) {
            $ci =& get_instance();
            $ci->load->library('GoogleAI_Helper');
            $extracted_text = $ci->googleai_helper->extractDocxText($doc_path);
            if ($temp_doc && is_file($doc_path)) {
                @unlink($doc_path);
            }
        }

        return $extracted_text;
    }

    /**
     * Ekstrak daftar Tujuan Pembelajaran (TP) dan Materi Pokok dari file PROMES pada semester terkait.
     * Digunakan sebagai sumber materi utama Kisi-kisi dan Naskah Soal (ATS / ASAS).
     *
     * @param int $id_pembelajaran_mapel
     * @param string|null $semester_target
     * @return array ['raw_text' => string, 'tp_items' => array, 'formatted_tp' => string]
     */
    public function getPromesTpContextByMapel($id_pembelajaran_mapel, $semester_target = null)
    {
        $raw = $this->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'promes', $semester_target);
        if (empty(trim((string)$raw))) {
            return ['raw_text' => '', 'tp_items' => [], 'formatted_tp' => ''];
        }

        // Ambil area tabel utama agar tidak tercampur narasi rekap di halaman berikutnya
        $source_block = $raw;
        if (preg_match('/=== TABEL UTAMA DOKUMEN.*?===\s*(.*?)\s*=== AKHIR TABEL UTAMA DOKUMEN ===/s', $raw, $mTbl)) {
            $source_block = $mTbl[1];
        }

        $tp_items = [];
        $tables = preg_split('/---\s*\[TABEL[^\]]*\]\s*---/i', $source_block);
        foreach ($tables as $tbl_chunk) {
            $lines = preg_split("/\r\n|\n|\r/", trim($tbl_chunk));
            $tpColIdx = null;
            $materiColIdx = null;
            $jpColIdx = null;
            $isMatriksTable = false;

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '|') === false) {
                    continue;
                }
                $cells = array_map('trim', explode('|', $line));
                if (count($cells) < 2) {
                    continue;
                }

                // Lewati tabel identitas 3 kolom (Label | : | Nilai)
                if (count($cells) >= 3 && $cells[1] === ':') {
                    continue;
                }

                $line_lower = strtolower($line);
                // Lewati baris tanda tangan, total, maupun nama bulan / angka minggu
                if (strpos($line_lower, 'mengetahui,') !== false || strpos($line_lower, 'kepala sekolah') !== false || strpos($line_lower, 'guru mata pelajaran') !== false) {
                    continue;
                }
                if (preg_match('/^(?:total|jumlah)\b/i', $cells[0]) || strpos($line_lower, 'total jp') !== false || strpos($line_lower, 'jumlah jp') !== false) {
                    continue;
                }

                // Deteksi baris header tabel PROMES untuk menemukan posisi kolom Tujuan Pembelajaran & Materi secara dinamis
                $joined = strtolower(implode(' ', $cells));
                if (strpos($joined, 'tujuan pembelajaran') !== false || (strpos($joined, 'elemen') !== false && (strpos($joined, 'jp') !== false || strpos($joined, 'alokasi') !== false))) {
                    $isMatriksTable = true;
                    foreach ($cells as $idx => $cVal) {
                        $cLow = strtolower($cVal);
                        if (strpos($cLow, 'tujuan') !== false || preg_match('/\btp\b/', $cLow)) {
                            $tpColIdx = $idx;
                        } elseif (strpos($cLow, 'elemen') !== false || strpos($cLow, 'materi') !== false || strpos($cLow, 'bab') !== false || strpos($cLow, 'pokok') !== false) {
                            $materiColIdx = $idx;
                        } elseif (strpos($cLow, 'alokasi') !== false || preg_match('/\bjp\b/', $cLow)) {
                            $jpColIdx = $idx;
                        }
                    }
                    continue;
                }

                // Lewati baris sub-header nomor minggu (1 | 2 | 3 | 4 ...) atau header bulan
                if (preg_match('/^[\d\s\|]+$/', $line) || preg_match('/^(?:juli|agustus|september|oktober|november|desember|januari|februari|maret|april|mei|juni)(?:\s*\|\s*|\s|$)/i', $line_lower)) {
                    continue;
                }

                $effMateriIdx = ($materiColIdx !== null) ? $materiColIdx : 1;
                $effTpIdx = ($tpColIdx !== null) ? $tpColIdx : 2;
                $effJpIdx = ($jpColIdx !== null) ? $jpColIdx : 3;

                $noCell = trim((string)($cells[0] ?? ''));
                $isNumberedRow = (bool)preg_match('/^\d+[\.\)]?$/', $noCell);
                if (!$isNumberedRow && !$isMatriksTable) {
                    continue;
                }

                $tpVal = isset($cells[$effTpIdx]) ? trim($cells[$effTpIdx]) : '';
                $materiVal = isset($cells[$effMateriIdx]) ? trim($cells[$effMateriIdx]) : '';
                $jpVal = isset($cells[$effJpIdx]) ? trim($cells[$effJpIdx]) : '';

                // Fallback jika PROMES hasil unggahan manual hanya 2-3 kolom (No | Materi | TP atau No | TP)
                if ($tpVal === '' && count($cells) === 2 && strlen($materiVal) >= 12) {
                    $tpVal = $materiVal;
                    $materiVal = '';
                }

                if ($tpVal === '' || strlen($tpVal) < 10 || preg_match('/^[\d\s\-\.\,]+$/', $tpVal)) {
                    continue;
                }

                // Bersihkan jp agar hanya angka bila memang kolom JP berisi angka
                $jpClean = preg_match('/\d+/', $jpVal, $jpM) ? $jpM[0] : '';

                $tp_items[] = [
                    'no' => $isNumberedRow ? rtrim($noCell, '.)') : (string)(count($tp_items) + 1),
                    'materi' => $materiVal,
                    'tp' => $tpVal,
                    'jp' => $jpClean
                ];
            }
        }

        $formatted_lines = [];
        foreach ($tp_items as $idxTp => $rowTp) {
            $numLabel = $idxTp + 1;
            $mTxt = ($rowTp['materi'] !== '') ? ('Materi/Elemen: ' . $rowTp['materi'] . ' | ') : '';
            $jpTxt = ($rowTp['jp'] !== '') ? (' (' . $rowTp['jp'] . ' JP)') : '';
            $formatted_lines[] = $numLabel . '. ' . $mTxt . 'Tujuan Pembelajaran: ' . $rowTp['tp'] . $jpTxt;
        }
        $formatted_tp = implode("\n", $formatted_lines);

        $clean_raw = trim(preg_replace('/\s+/', ' ', strip_tags($source_block)));
        if (strlen($clean_raw) > 12000) {
            $clean_raw = substr($clean_raw, 0, 12000);
        }

        return [
            'raw_text' => $clean_raw,
            'tp_items' => $tp_items,
            'formatted_tp' => $formatted_tp
        ];
    }

    public function getAtpTextByMapel($id_pembelajaran_mapel)
    {
        return $this->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'atp');
    }

    public function getCpTextByMapel($id_pembelajaran_mapel)
    {
        $text = $this->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'cp');
        if (!empty(trim($text))) {
            return $text;
        }

        // Fallback: Ambil Capaian Pembelajaran resmi dari master_cp berdasarkan Fase & Mapel
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if ($item && !empty($item->id_tingkat_sekolah)) {
            $master_cp = $this->getMasterCpByTingkatMapel($item->id_tingkat_sekolah, $item->id_mapel, $item->nama_mapel);
            if (!empty($master_cp)) {
                return $master_cp;
            }
        }

        return '';
    }

    public function getMasterCpByTingkatMapel($id_tingkat_sekolah, $id_mapel = null, $nama_mapel = '')
    {
        $this->db->select('mc.elemen, mc.deskripsi_cp, mf.nama_fase');
        $this->db->from('master_cp mc');
        $this->db->join('master_fase mf', 'mf.id_fase = mc.id_fase');
        $this->db->join('master_fase_tingkat mft', 'mft.id_fase = mf.id_fase');
        $this->db->where('mft.id_tingkat_sekolah', (int)$id_tingkat_sekolah);

        if (!empty($id_mapel)) {
            $this->db->where('mc.id_mapel', (int) $id_mapel);
        }
        if (!empty($nama_mapel)) {
            $this->db->where('mc.nama_mapel', trim(preg_replace('/\s+/', ' ', $nama_mapel)));
        }

        $this->db->order_by('mc.id_cp', 'ASC');
        $rows = $this->db->get()->result();

        if (empty($rows)) {
            return '';
        }

        $lines = [];
        $lines[] = "CAPAIAN PEMBELAJARAN RESMI (" . $rows[0]->nama_fase . " - Keputusan Kepala BSKAP No. 046/H/KR/2025):";
        foreach ($rows as $r) {
            $lines[] = "- Elemen " . $r->elemen . ": " . $r->deskripsi_cp;
        }

        return implode("\n\n", $lines);
    }

    public function getFaseByTingkat($id_tingkat_sekolah)
    {
        $this->db->select('mf.*');
        $this->db->from('master_fase mf');
        $this->db->join('master_fase_tingkat mft', 'mft.id_fase = mf.id_fase');
        $this->db->where('mft.id_tingkat_sekolah', (int) $id_tingkat_sekolah);
        return $this->db->get()->row();
    }

    public function getCpListByTingkatMapel($id_tingkat_sekolah, $id_mapel = null, $nama_mapel = '')
    {
        $this->db->select('mc.*, mf.nama_fase, mf.kode_fase, mf.jenjang');
        $this->db->distinct();
        $this->db->from('master_cp mc');
        $this->db->join('master_fase mf', 'mf.id_fase = mc.id_fase');
        $this->db->join('master_fase_tingkat mft', 'mft.id_fase = mf.id_fase');
        $this->db->where('mft.id_tingkat_sekolah', (int) $id_tingkat_sekolah);

        if (!empty($id_mapel)) {
            $this->db->where('mc.id_mapel', (int) $id_mapel);
        }
        $this->db->order_by('mc.id_cp', 'ASC');
        $query = $this->db->get();
        if ($query === false) {
            log_message('error', 'getCpListByTingkatMapel query failed: ' . $this->db->last_query());
            return [];
        }

        $rows = $query->result();
        if (empty($nama_mapel)) {
            return $rows;
        }

        // id_mapel dapat dipakai beberapa mapel; exact-normalize nama cegah AI ikut Informatika.
        $normalize = static function ($value) {
            $value = preg_replace('/\([^)]*\)/', '', (string) $value);
            $value = str_replace(["\xC2\xA0", "\xA0", ','], ' ', $value);
            return strtoupper(trim(preg_replace('/\s+/', ' ', $value)));
        };
        $wanted = $normalize($nama_mapel);
        return array_values(array_filter($rows, function ($row) use ($normalize, $wanted) {
            return $normalize($row->nama_mapel ?? '') === $wanted;
        }));
    }

    public function getPerangkatByMapelSemester($id_pembelajaran_mapel, $target_semester)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return null;

        $tp = $this->db->get_where('pembelajaran_tahun_pelajaran', [
            'tahun_pelajaran' => $item->tahun_pelajaran,
            'semester'        => $target_semester
        ])->row();

        if (!$tp) return null;

        return $this->db->get_where($this->perangkat_table, [
            'id_tahun_pelajaran' => $tp->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel'           => $item->id_mapel
        ])->row();
    }

    public function getTpTextByMapel($id_pembelajaran_mapel)
    {
        return $this->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'tp');
    }

    /**
     * Ekstrak khusus bagian/tabel Tujuan Pembelajaran (TP) untuk sumber materi Modul Ajar.
     * Prioritas: file_tp -> Bagian C. Tujuan Pembelajaran pada file_cp_atp -> Tujuan Pembelajaran dari PROMES Ganjil/Genap.
     * Tidak pernah mengambil narasi/tabel CP murni agar ekstraksi topik Modul Ajar murni bersumber dari TP.
     *
     * @param int $id_pembelajaran_mapel
     * @return string
     */
    public function getTpSectionTextByMapel($id_pembelajaran_mapel)
    {
        $raw = $this->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'tp');
        if (!empty(trim((string) $raw))) {
            $tpTables = [];
            $atpTables = [];

            if (preg_match('/=== TABEL UTAMA DOKUMEN.*?===\s*(.*?)\s*=== AKHIR TABEL UTAMA DOKUMEN ===/s', $raw, $mTbl)) {
                $tables = preg_split('/---\s*\[TABEL[^\]]*\]\s*---/i', $mTbl[1]);
                foreach ($tables as $tblChunk) {
                    $tblChunk = trim($tblChunk);
                    if ($tblChunk === '') continue;

                    $lines = preg_split("/\r\n|\n|\r/", $tblChunk);
                    $headerLine = '';
                    foreach ($lines as $ln) {
                        $lnTrim = trim($ln);
                        if ($lnTrim === '' || strpos($lnTrim, '|') === false) continue;
                        $cells = array_map('trim', explode('|', $lnTrim));
                        // Lewati tabel identitas 3 kolom (Label | : | Nilai)
                        if (count($cells) >= 3 && $cells[1] === ':') {
                            $headerLine = '';
                            break;
                        }
                        $headerLine = strtolower($lnTrim);
                        break;
                    }
                    if ($headerLine === '') continue;

                    $hasTpHeader = (strpos($headerLine, 'tujuan pembelajaran') !== false)
                        || (strpos($headerLine, 'rumusan') !== false && (strpos($headerLine, 'tp') !== false || strpos($headerLine, 'tujuan') !== false))
                        || preg_match('/\btp\b/', $headerLine);

                    if (!$hasTpHeader) {
                        continue;
                    }

                    $isAtpOrKegiatan = (strpos($headerLine, 'kegiatan') !== false || strpos($headerLine, 'asesmen') !== false || strpos($headerLine, 'profil') !== false);
                    if ($isAtpOrKegiatan) {
                        $atpTables[] = $tblChunk;
                    } else {
                        $tpTables[] = $tblChunk;
                    }
                }
            }

            // Ekstrak juga bagian paragraf/narasi khusus C. Tujuan Pembelajaran jika tersedia
            $narrativePart = '';
            $rawAfterTables = preg_replace('/=== TABEL UTAMA DOKUMEN.*?=== AKHIR TABEL UTAMA DOKUMEN ===/s', '', $raw);
            if (preg_match('/(?:^|\n)\s*(?:[A-F]\.\s*)?Tujuan\s+Pembelajaran\b.*?(?=\n\s*(?:[D-F]\.\s*(?:Alur|Alokasi|Glosarium|Profil)|Alur\s+Tujuan\s+Pembelajaran)|\z)/is', (string) $rawAfterTables, $mNar)) {
                $narrativePart = trim($mNar[0]);
            }

            if (!empty($tpTables)) {
                return "=== TUJUAN PEMBELAJARAN (TP) ===\n"
                     . implode("\n\n", $tpTables)
                     . ($narrativePart !== '' ? "\n\n" . $narrativePart : '');
            }
            if (!empty($atpTables)) {
                return "=== TUJUAN PEMBELAJARAN (TP) ===\n"
                     . implode("\n\n", $atpTables)
                     . ($narrativePart !== '' ? "\n\n" . $narrativePart : '');
            }
            if ($narrativePart !== '') {
                return "=== TUJUAN PEMBELAJARAN (TP) ===\n" . $narrativePart;
            }

            // Jika merupakan file_tp tersendiri tanpa header baku, kembalikan teks utuhnya
            $perangkat = $this->getPerangkatByMapel($id_pembelajaran_mapel);
            if ($perangkat && !empty($perangkat->file_tp)) {
                return trim((string) $raw);
            }
        }

        // Fallback: ambil daftar Tujuan Pembelajaran dari file PROMES Semester Ganjil / Genap
        $promesParts = [];
        foreach (['Ganjil', 'Genap'] as $semName) {
            $ctx = $this->getPromesTpContextByMapel($id_pembelajaran_mapel, $semName);
            if (!empty($ctx['formatted_tp'])) {
                $promesParts[] = "Semester {$semName}:\n" . $ctx['formatted_tp'];
            }
        }
        if (!empty($promesParts)) {
            return "=== TUJUAN PEMBELAJARAN (TP) DARI PROMES ===\n" . implode("\n\n", $promesParts);
        }

        return '';
    }

    public function getAgendaByMapel($id_pembelajaran_mapel)
    {
        $this->db->order_by('tanggal', 'ASC');
        return $this->db->get_where($this->agenda_table, ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->result();
    }

    public function getAdminItems($status_tahun = 'Aktif')
    {
        $this->db->select('MIN(pm.id_pembelajaran_mapel) AS id_pembelajaran_mapel, pp.id_perangkat, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, GROUP_CONCAT(DISTINCT r.nama_rombel ORDER BY r.nama_rombel SEPARATOR ", ") AS nama_rombel, tp.tahun_pelajaran, tp.semester, m.nama_mapel, GROUP_CONCAT(DISTINCT ptk.nama_ptk ORDER BY ptk.nama_ptk SEPARATOR ", ") AS nama_ptk, COUNT(ap.id_agenda) AS total_materi, SUM(CASE WHEN ap.status = "Terlaksana" THEN 1 ELSE 0 END) AS diajarkan, pp.file_cp, pp.file_tp, pp.file_atp, pp.file_kktp, pp.file_kisi_sts, pp.file_soal_sts, pp.file_kisi_sas, pp.file_soal_sas, (SELECT COUNT(*) FROM perangkat_pembelajaran_modul_ajar ma WHERE ma.id_tahun_pelajaran = p.id_tahun_pelajaran AND ma.id_tingkat_sekolah = p.id_tingkat_sekolah AND ma.id_mapel = pm.id_mapel) AS total_modul_ajar');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->join($this->perangkat_table . ' pp', 'pp.id_tahun_pelajaran = p.id_tahun_pelajaran AND pp.id_tingkat_sekolah = p.id_tingkat_sekolah AND pp.id_mapel = pm.id_mapel', 'left');
        $this->db->join($this->agenda_table . ' ap', 'ap.id_pembelajaran_mapel = pm.id_pembelajaran_mapel', 'left');
        
        if ($status_tahun === 'Aktif') {
            $this->db->where('tp.status', 'Aktif');
            $this->db->where('p.status', 'Aktif');
        } else {
            $this->db->group_start();
            $this->db->where('tp.status !=', 'Aktif');
            $this->db->or_where('p.status !=', 'Aktif');
            $this->db->group_end();
        }

        $this->db->group_by('p.id_tahun_pelajaran');
        $this->db->group_by('p.id_lembaga');
        $this->db->group_by('p.id_tingkat_sekolah');
        $this->db->group_by('pm.id_mapel');

        $this->db->order_by('tp.id_tahun_pelajaran', 'DESC');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        return $this->db->get()->result();
    }

    public function getGuruItems($id_ptk, $status_tahun = 'Aktif')
    {
        $this->db->select('MIN(pm.id_pembelajaran_mapel) AS id_pembelajaran_mapel, pp.id_perangkat, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, GROUP_CONCAT(DISTINCT r.nama_rombel ORDER BY r.nama_rombel SEPARATOR ", ") AS nama_rombel, tp.tahun_pelajaran, tp.semester, m.nama_mapel, GROUP_CONCAT(DISTINCT ptk.nama_ptk ORDER BY ptk.nama_ptk SEPARATOR ", ") AS nama_ptk, COUNT(ap.id_agenda) AS total_materi, SUM(CASE WHEN ap.status = "Terlaksana" THEN 1 ELSE 0 END) AS diajarkan, pp.file_cp, pp.file_tp, pp.file_atp, pp.file_kktp, pp.file_kisi_sts, pp.file_soal_sts, pp.file_kisi_sas, pp.file_soal_sas, (SELECT COUNT(*) FROM perangkat_pembelajaran_modul_ajar ma WHERE ma.id_tahun_pelajaran = p.id_tahun_pelajaran AND ma.id_tingkat_sekolah = p.id_tingkat_sekolah AND ma.id_mapel = pm.id_mapel) AS total_modul_ajar');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->join($this->perangkat_table . ' pp', 'pp.id_tahun_pelajaran = p.id_tahun_pelajaran AND pp.id_tingkat_sekolah = p.id_tingkat_sekolah AND pp.id_mapel = pm.id_mapel', 'left');
        $this->db->join($this->agenda_table . ' ap', 'ap.id_pembelajaran_mapel = pm.id_pembelajaran_mapel', 'left');
        $this->db->where('pm.id_ptk', (int) $id_ptk);

        if ($status_tahun === 'Aktif') {
            $this->db->where('tp.status', 'Aktif');
            $this->db->where('p.status', 'Aktif');
        } else {
            $this->db->group_start();
            $this->db->where('tp.status !=', 'Aktif');
            $this->db->or_where('p.status !=', 'Aktif');
            $this->db->group_end();
        }

        $this->db->group_by('p.id_tahun_pelajaran');
        $this->db->group_by('p.id_lembaga');
        $this->db->group_by('p.id_tingkat_sekolah');
        $this->db->group_by('pm.id_mapel');

        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        return $this->db->get()->result();
    }

    public function hasScheduleAndEffectiveDays($id_pembelajaran_mapel)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return false;

        $schedule_count = $this->db->get_where('jadwal_pelajaran_item', [
            'id_pembelajaran' => $item->id_pembelajaran,
            'id_mapel' => $item->id_mapel
        ])->num_rows();

        $effective_count = $this->db->where('id_tahun_pelajaran', $item->id_tahun_pelajaran)
            ->where_in('status', ['Efektif', 'Daring', 'Luar Kelas'])
            ->get('pembelajaran_hari_efektif')->num_rows();

        return ($schedule_count > 0 && $effective_count > 0);
    }

    public function generateAgenda($id_pembelajaran_mapel)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return false;

        // Clean existing agenda for this mapel if any
        $this->db->delete($this->agenda_table, ['id_pembelajaran_mapel' => $id_pembelajaran_mapel]);

        // Get class schedules (jadwal pelajaran)
        $schedules = $this->db->get_where('jadwal_pelajaran_item', [
            'id_pembelajaran' => $item->id_pembelajaran,
            'id_mapel' => $item->id_mapel
        ])->result();

        if (empty($schedules)) return false;

        // Group slots by day
        $slots_by_day = [];
        foreach ($schedules as $sched) {
            $day_key = strtolower(trim($sched->hari));
            if (!isset($slots_by_day[$day_key])) {
                $slots_by_day[$day_key] = [];
            }
            $slots_by_day[$day_key][] = (int) $sched->slot_ke;
        }

        $scheduled_days = [];
        foreach ($slots_by_day as $day_key => $slots) {
            sort($slots); // [1, 2, 3] etc
            $min_slot = $slots[0];
            $max_slot = $slots[count($slots) - 1];
            $jumlah_jam = count($slots);

            $day_name_cap = ucfirst($day_key);
            $setting = $this->getJadwalPengaturanPembelajaran($item->id_pembelajaran, $day_name_cap);
            $time_range = $this->calculateSlotTimeRange($setting, $min_slot, $max_slot);

            $scheduled_days[$day_key] = [
                'jumlah_jam'  => $jumlah_jam,
                'jam_mulai'   => $time_range['jam_mulai'],
                'jam_selesai' => $time_range['jam_selesai']
            ];
        }

        // Get active teaching days (hari aktif pembelajaran) - Hanya yang berstatus 'Efektif' saja
        $active_days = $this->db->where('id_tahun_pelajaran', $item->id_tahun_pelajaran)
            ->where('status', 'Efektif')
            ->order_by('tanggal', 'ASC')
            ->get('pembelajaran_hari_efektif')->result();

        if (empty($active_days)) return false;

        $pageNum = 1;
        $now = date('Y-m-d H:i:s');
        
        $day_names = [
            0 => 'minggu', 1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu'
        ];

        // Hitung total pertemuan valid N terlebih dahulu
        $valid_count = 0;
        foreach ($active_days as $ad) {
            $w = (int) date('w', strtotime($ad->tanggal));
            $day_ind = $day_names[$w];
            if (isset($scheduled_days[$day_ind])) {
                $valid_count++;
            }
        }

        // Tentukan indeks Tugas (minimal 3) & Ujian Harian (minimal 2) secara berkala
        $used = [1 => true]; // Indeks 1 sudah dipakai untuk perkenalan
        $target_tugas = [
            max(2, (int)floor($valid_count * 0.25)),
            max(3, (int)floor($valid_count * 0.55)),
            max(4, (int)floor($valid_count * 0.85))
        ];
        $target_uh = [
            max(3, (int)floor($valid_count * 0.40)),
            max(5, (int)floor($valid_count * 0.75))
        ];

        $final_tugas = [];
        foreach ($target_tugas as $t) {
            while (isset($used[$t]) && $t < $valid_count) {
                $t++;
            }
            $used[$t] = true;
            $final_tugas[] = $t;
        }

        $final_uh = [];
        foreach ($target_uh as $u) {
            while (isset($used[$u]) && $u < $valid_count) {
                $u++;
            }
            $used[$u] = true;
            $final_uh[] = $u;
        }

        foreach ($active_days as $ad) {
            $w = (int) date('w', strtotime($ad->tanggal));
            $day_ind = $day_names[$w];
            
            if (isset($scheduled_days[$day_ind])) {
                $sched_info = $scheduled_days[$day_ind];
                $current_pert = $pageNum++;
                
                $materi = '';
                $kegiatan = '';
                
                if ($current_pert === 1) {
                    $materi = 'Perkenalan Guru dan Mata Pelajaran';
                    $kegiatan = 'Perkenalan guru pengampu, kontrak belajar, serta pembahasan materi yang akan dipelajari selama satu semester ini.';
                } else {
                    $tugas_num = array_search($current_pert, $final_tugas);
                    $uh_num = array_search($current_pert, $final_uh);
                    
                    if ($tugas_num !== false) {
                        $materi = 'Pemberian Tugas Mandiri/Kelompok ' . ($tugas_num + 1);
                        $kegiatan = 'Pemberian tugas terstruktur untuk mengukur pemahaman konsep siswa terhadap kompetensi dasar.';
                    } elseif ($uh_num !== false) {
                        $materi = 'Penilaian Harian (PH) / Ujian Harian ' . ($uh_num + 1);
                        $kegiatan = 'Melaksanakan kegiatan Ujian Harian tertulis/praktik secara objektif untuk menilai kompetensi siswa.';
                    }
                }

                $this->db->insert($this->agenda_table, [
                    'id_pembelajaran_mapel' => $id_pembelajaran_mapel,
                    'tanggal' => $ad->tanggal,
                    'hari' => ucfirst($day_ind),
                    'pertemuan_ke' => $current_pert,
                    'materi' => $materi,
                    'kegiatan' => $kegiatan,
                    'status' => 'Belum',
                    'catatan' => '',
                    'jumlah_jam' => $sched_info['jumlah_jam'],
                    'jam_mulai' => $sched_info['jam_mulai'],
                    'jam_selesai' => $sched_info['jam_selesai'],
                    'created_at' => $now,
                    'updated_at' => $now
                ]);
            }
        }

        return $pageNum > 1;
    }

    public function generateAgendaAI($id_pembelajaran_mapel, $ai_data)
    {
        // Aktifkan db_debug agar error database SQL (seperti kolom hilang) langsung memicu error yang terlihat
        $db_debug_original = $this->db->db_debug;
        $this->db->db_debug = true;

        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            $this->db->db_debug = $db_debug_original;
            return false;
        }

        // Clear existing agenda first
        $this->db->delete($this->agenda_table, ['id_pembelajaran_mapel' => $id_pembelajaran_mapel]);

        // Get class schedules (jadwal pelajaran) specifically for this mapel
        $schedules = $this->db->get_where('jadwal_pelajaran_item', [
            'id_pembelajaran' => $item->id_pembelajaran,
            'id_mapel' => $item->id_mapel
        ])->result();

        if (empty($schedules)) return false;

        // Group slots by day
        $slots_by_day = [];
        foreach ($schedules as $sched) {
            $day_key = strtolower(trim($sched->hari));
            if (!isset($slots_by_day[$day_key])) {
                $slots_by_day[$day_key] = [];
            }
            $slots_by_day[$day_key][] = (int) $sched->slot_ke;
        }

        $scheduled_days = [];
        foreach ($slots_by_day as $day_key => $slots) {
            sort($slots);
            $min_slot = $slots[0];
            $max_slot = $slots[count($slots) - 1];
            $jumlah_jam = count($slots);

            $day_name_cap = ucfirst($day_key);
            $setting = $this->getJadwalPengaturanPembelajaran($item->id_pembelajaran, $day_name_cap);
            $time_range = $this->calculateSlotTimeRange($setting, $min_slot, $max_slot);

            $scheduled_days[$day_key] = [
                'jumlah_jam'  => $jumlah_jam,
                'jam_mulai'   => $time_range['jam_mulai'],
                'jam_selesai' => $time_range['jam_selesai']
            ];
        }

        // Hanya yang berstatus 'Efektif' saja
        $active_days = $this->db->where('id_tahun_pelajaran', $item->id_tahun_pelajaran)
            ->where('status', 'Efektif')
            ->order_by('tanggal', 'ASC')
            ->get('pembelajaran_hari_efektif')->result();

        if (empty($active_days)) return false;

        $pageNum = 1;
        $now = date('Y-m-d H:i:s');
        $day_names = [
            0 => 'minggu', 1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu'
        ];

        // Hitung total pertemuan valid N terlebih dahulu
        $valid_count = 0;
        foreach ($active_days as $ad) {
            $w = (int) date('w', strtotime($ad->tanggal));
            $day_ind = $day_names[$w];
            if (isset($scheduled_days[$day_ind])) {
                $valid_count++;
            }
        }

        // Tentukan indeks Tugas (minimal 3) & Ujian Harian (minimal 2) secara berkala
        $used = [1 => true]; // Indeks 1 sudah dipakai untuk perkenalan
        $target_tugas = [
            max(2, (int)floor($valid_count * 0.25)),
            max(3, (int)floor($valid_count * 0.55)),
            max(4, (int)floor($valid_count * 0.85))
        ];
        $target_uh = [
            max(3, (int)floor($valid_count * 0.40)),
            max(5, (int)floor($valid_count * 0.75))
        ];

        $final_tugas = [];
        foreach ($target_tugas as $t) {
            while (isset($used[$t]) && $t < $valid_count) {
                $t++;
            }
            $used[$t] = true;
            $final_tugas[] = $t;
        }

        $final_uh = [];
        foreach ($target_uh as $u) {
            while (isset($used[$u]) && $u < $valid_count) {
                $u++;
            }
            $used[$u] = true;
            $final_uh[] = $u;
        }

        $ai_by_pertemuan = [];
        foreach ($ai_data as $idx => $ai_row) {
            $p_key = isset($ai_row['pertemuan']) ? (int)$ai_row['pertemuan'] : ($idx + 1);
            $ai_by_pertemuan[$p_key] = $ai_row;
        }

        foreach ($active_days as $ad) {
            $w = (int) date('w', strtotime($ad->tanggal));
            $day_ind = $day_names[$w];
            
            if (isset($scheduled_days[$day_ind])) {
                $sched_info = $scheduled_days[$day_ind];
                $current_pert = $pageNum++;
                
                $materi_ai = '';
                $kegiatan_ai = '';
                if (isset($ai_by_pertemuan[$current_pert])) {
                    $materi_ai = isset($ai_by_pertemuan[$current_pert]['materi']) ? $ai_by_pertemuan[$current_pert]['materi'] : '';
                    $kegiatan_ai = isset($ai_by_pertemuan[$current_pert]['kegiatan']) ? $ai_by_pertemuan[$current_pert]['kegiatan'] : '';
                } elseif (isset($ai_data[$current_pert - 1])) {
                    $materi_ai = isset($ai_data[$current_pert - 1]['materi']) ? $ai_data[$current_pert - 1]['materi'] : '';
                    $kegiatan_ai = isset($ai_data[$current_pert - 1]['kegiatan']) ? $ai_data[$current_pert - 1]['kegiatan'] : '';
                }
                
                $tugas_num = array_search($current_pert, $final_tugas);
                $uh_num = array_search($current_pert, $final_uh);
                
                if ($tugas_num !== false) {
                    $materi_ai = '[Tugas Mandiri/Kelompok ' . ($tugas_num + 1) . '] ' . $materi_ai;
                    $kegiatan_ai = 'Pemberian tugas terstruktur. ' . $kegiatan_ai;
                } elseif ($uh_num !== false) {
                    $materi_ai = '[Penilaian Harian ' . ($uh_num + 1) . '] ' . $materi_ai;
                    $kegiatan_ai = 'Melaksanakan Ujian Harian / Penilaian Harian (PH) tertulis. ' . $kegiatan_ai;
                }

                $this->db->insert($this->agenda_table, [
                    'id_pembelajaran_mapel' => $id_pembelajaran_mapel,
                    'tanggal' => $ad->tanggal,
                    'hari' => ucfirst($day_ind),
                    'pertemuan_ke' => $current_pert,
                    'materi' => $materi_ai,
                    'kegiatan' => $kegiatan_ai,
                    'status' => 'Belum',
                    'catatan' => '',
                    'jumlah_jam' => $sched_info['jumlah_jam'],
                    'jam_mulai' => $sched_info['jam_mulai'],
                    'jam_selesai' => $sched_info['jam_selesai'],
                    'created_at' => $now,
                    'updated_at' => $now
                ]);
            }
        }

        $this->db->db_debug = $db_debug_original;
        return $pageNum > 1;
    }

    public function saveBerkas($id_pembelajaran_mapel, $files, $target_semester = null)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return false;

        $target_id_tp = $item->id_tahun_pelajaran;
        if (!empty($target_semester)) {
            $tp = $this->db->get_where('pembelajaran_tahun_pelajaran', [
                'tahun_pelajaran' => $item->tahun_pelajaran,
                'semester'        => $target_semester
            ])->row();
            if ($tp) {
                $target_id_tp = $tp->id_tahun_pelajaran;
            }
        }

        $existing = $this->db->get_where($this->perangkat_table, [
            'id_tahun_pelajaran' => $target_id_tp,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel
        ])->row();

        $data = [];
        foreach ($files as $key => $filename) {
            if ($filename !== null) {
                $data[$key] = $filename;
            }
        }

        if (empty($data)) return false;

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $data['updated_at'] = $now;
            $this->db->where('id_perangkat', $existing->id_perangkat);
            return $this->db->update($this->perangkat_table, $data);
        } else {
            $data['id_tahun_pelajaran'] = $target_id_tp;
            $data['id_tingkat_sekolah'] = $item->id_tingkat_sekolah;
            $data['id_mapel'] = $item->id_mapel;
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
            return $this->db->insert($this->perangkat_table, $data);
        }
    }

    public function saveDriveIds($id_pembelajaran_mapel, $drive_ids, $target_semester = null)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return;

        $target_id_tp = $item->id_tahun_pelajaran;
        if (!empty($target_semester)) {
            $tp = $this->db->get_where('pembelajaran_tahun_pelajaran', [
                'tahun_pelajaran' => $item->tahun_pelajaran,
                'semester'        => $target_semester
            ])->row();
            if ($tp) {
                $target_id_tp = $tp->id_tahun_pelajaran;
            }
        }

        $existing = $this->db->get_where($this->perangkat_table, [
            'id_tahun_pelajaran' => $target_id_tp,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel
        ])->row();

        if ($existing) {
            $this->db->where('id_perangkat', $existing->id_perangkat);
            $this->db->update($this->perangkat_table, $drive_ids);
        }
    }

    public function saveRangkumanAi($id_pembelajaran_mapel, $content)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return false;

        $existing = $this->db->get_where($this->perangkat_table, [
            'id_tahun_pelajaran' => $item->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel
        ])->row();

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $this->db->where('id_perangkat', $existing->id_perangkat);
            return $this->db->update($this->perangkat_table, [
                'rangkuman_ai' => $content,
                'updated_at' => $now
            ]);
        } else {
            return $this->db->insert($this->perangkat_table, [
                'id_tahun_pelajaran' => $item->id_tahun_pelajaran,
                'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
                'id_mapel' => $item->id_mapel,
                'rangkuman_ai' => $content,
                'created_at' => $now,
                'updated_at' => $now
            ]);
        }
    }

    public function getRangkumanAi($id_pembelajaran_mapel)
    {
        $perangkat = $this->getPerangkatByMapel($id_pembelajaran_mapel);
        return ($perangkat && !empty($perangkat->rangkuman_ai)) ? $perangkat->rangkuman_ai : null;
    }

    /**
     * Standarisasi nama file di Google Drive:
     * Format: [kodefile]-[tipe file:CP/ATP/Kisi-kisi]-[mapel]-[tingkat]-[tahunpelajaran].[ext]
     * Contoh: KF8921-CP-Matematika-VII-2026-2027.docx
     */
    public function generateDriveFileName($id_pembelajaran_mapel, $field, $ext = 'docx', $custom_label = null)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);

        // 1. Kode file unik: KF + 5 karakter alfanumerik acak
        $kodefile = 'KF' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 5));

        // 2. Pemetaan jenis/tipe file
        $type_map = [
            'file_prota' => 'Prota',
            'prota' => 'Prota',
            'file_cp_atp' => 'CP-ATP',
            'cp_atp' => 'CP-ATP',
            'file_promes' => 'Promes',
            'promes' => 'Promes',
            'file_remedial' => 'Remedial-Pengayaan',
            'remedial' => 'Remedial-Pengayaan',
            'file_cp' => 'CP',
            'cp' => 'CP',
            'file_tp' => 'TP',
            'tp' => 'TP',
            'file_atp' => 'ATP',
            'atp' => 'ATP',
            'file_kktp' => 'KKTP',
            'kktp' => 'KKTP',
            'file_modul_ajar' => 'Modul-Ajar',
            'modul_ajar' => 'Modul-Ajar',
            'file_modul_rpp' => 'Modul-Ajar',
            'modul' => 'Modul-Ajar',
            'file_kisi_sts' => 'Kisi-kisi-STS',
            'kisi_sts' => 'Kisi-kisi-STS',
            'file_soal_sts' => 'Soal-STS',
            'soal_sts' => 'Soal-STS',
            'file_kisi_sas' => 'Kisi-kisi-ASAS',
            'kisi_sas' => 'Kisi-kisi-ASAS',
            'file_soal_sas' => 'Soal-ASAS',
            'soal_sas' => 'Soal-ASAS',
        ];

        $tipe = isset($type_map[$field]) ? $type_map[$field] : 'Dokumen';
        if ($custom_label && ($tipe === 'Modul-Ajar' || strpos($field, 'modul') !== false)) {
            $clean_label = preg_replace('/[^a-zA-Z0-9]/', '-', trim($custom_label));
            $clean_label = preg_replace('/-+/', '-', $clean_label);
            $clean_label = trim($clean_label, '-');
            if (!empty($clean_label)) {
                $tipe = 'Modul-Ajar-' . substr($clean_label, 0, 30);
            }
        }

        // 3. Nama Mapel
        $mapel = 'Mapel';
        if ($item && !empty($item->nama_mapel)) {
            $mapel = preg_replace('/[^a-zA-Z0-9]/', '-', trim($item->nama_mapel));
            $mapel = preg_replace('/-+/', '-', $mapel);
            $mapel = trim($mapel, '-');
        }

        // 4. Tingkat
        $tingkat = 'Tingkat';
        if ($item && !empty($item->nama_tingkat)) {
            $tingkat = preg_replace('/[^a-zA-Z0-9]/', '-', trim($item->nama_tingkat));
            $tingkat = preg_replace('/-+/', '-', $tingkat);
            $tingkat = trim($tingkat, '-');
        }

        // 5. Tahun Pelajaran (bersihkan karakter garing / menjadi tanda hubung -)
        $tahun = date('Y');
        if ($item && !empty($item->tahun_pelajaran)) {
            $tahun = str_replace('/', '-', trim($item->tahun_pelajaran));
            $tahun = preg_replace('/[^a-zA-Z0-9\-]/', '', $tahun);
            $tahun = trim($tahun, '-');
        }

        $clean_ext = ltrim($ext, '.');
        if (empty($clean_ext)) {
            $clean_ext = 'docx';
        }

        return "{$kodefile}-{$tipe}-{$mapel}-{$tingkat}-{$tahun}.{$clean_ext}";
    }

    public function getTahunPelajaranByMapel($id_pembelajaran_mapel)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if ($item && !empty($item->tahun_pelajaran)) {
            return $item->tahun_pelajaran;
        }
        $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        return $active_ta ? $active_ta->tahun_pelajaran : date('Y');
    }

    public function deleteBerkasFile($id_pembelajaran_mapel, $field, $target_semester = null)
    {
        if (!empty($target_semester)) {
            $existing = $this->getPerangkatByMapelSemester($id_pembelajaran_mapel, $target_semester);
        } else {
            $existing = $this->getPerangkatByMapel($id_pembelajaran_mapel);
        }
        if (!$existing) {
            return false;
        }

        $key_drive = str_replace('file_', '', $field) . '_drive_file_id';

        // 1. Hapus file fisik di Google Drive jika ada
        if (!empty($existing->$key_drive)) {
            $this->load->library('GoogleDrive_Helper');
            $this->googledrive_helper->deleteFile($existing->$key_drive);
        }

        // 2. Bersihkan file lokal peninggalan legacy jika ada
        if (!empty($existing->$field)) {
            $filepath = './uploads/perangkat_pembelajaran/' . $existing->$field;
            if (is_file($filepath)) {
                @unlink($filepath);
            }
        }

        // 3. Update database
        $this->db->where('id_perangkat', $existing->id_perangkat);
        return $this->db->update($this->perangkat_table, [
            $field => null,
            $key_drive => null,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function saveAgenda($id_pembelajaran_mapel, $agenda_post)
    {
        foreach ((array) $agenda_post as $id_agenda => $row) {
            $id_agenda = (int) $id_agenda;
            if (!$id_agenda) continue;

            $this->db->where('id_agenda', $id_agenda);
            $this->db->where('id_pembelajaran_mapel', $id_pembelajaran_mapel);
            $this->db->update($this->agenda_table, [
                'materi' => isset($row['materi']) ? $row['materi'] : '',
                'kegiatan' => isset($row['kegiatan']) ? $row['kegiatan'] : '',
                'status' => isset($row['status']) ? $row['status'] : 'Belum',
                'catatan' => isset($row['catatan']) ? $row['catatan'] : '',
                'jumlah_jam' => isset($row['jumlah_jam']) ? (int)$row['jumlah_jam'] : null,
                'jam_mulai' => isset($row['jam_mulai']) ? $row['jam_mulai'] : null,
                'jam_selesai' => isset($row['jam_selesai']) ? $row['jam_selesai'] : null,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
    }

    public function copyPerangkatFromLastYear($id_tahun_pelajaran, $id_tingkat_sekolah, $id_mapel)
    {
        // Find previous school year
        $prev_year = $this->db->where('id_tahun_pelajaran <', $id_tahun_pelajaran)
            ->order_by('id_tahun_pelajaran', 'DESC')
            ->limit(1)
            ->get('pembelajaran_tahun_pelajaran')->row();
            
        if (!$prev_year) return false;

        $source = $this->db->get_where($this->perangkat_table, [
            'id_tahun_pelajaran' => $prev_year->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $id_tingkat_sekolah,
            'id_mapel' => $id_mapel
        ])->row();

        if (!$source) return false;

        // Copy files and drive IDs
        $fields = ['file_cp', 'file_tp', 'file_atp', 'file_kktp', 'file_modul_ajar', 'file_kisi_sts', 'file_soal_sts', 'file_kisi_sas', 'file_soal_sas'];
        $data = [
            'id_tahun_pelajaran' => $id_tahun_pelajaran,
            'id_tingkat_sekolah' => $id_tingkat_sekolah,
            'id_mapel' => $id_mapel,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        foreach ($fields as $field) {
            $data[$field] = $source->$field;
            $key_drive = str_replace('file_', '', $field) . '_drive_file_id';
            if (isset($source->$key_drive)) {
                $data[$key_drive] = $source->$key_drive;
            }
        }

        $existing = $this->db->get_where($this->perangkat_table, [
            'id_tahun_pelajaran' => $id_tahun_pelajaran,
            'id_tingkat_sekolah' => $id_tingkat_sekolah,
            'id_mapel' => $id_mapel
        ])->row();

        if ($existing) {
            $this->db->where('id_perangkat', $existing->id_perangkat)->update($this->perangkat_table, $data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert($this->perangkat_table, $data);
        }
        return true;
    }

    public function copyAgendaFromSource($target_id_pembelajaran_mapel, $source_id_pembelajaran_mapel)
    {
        // Get target agenda items (must already be generated)
        $target_items = $this->db->get_where($this->agenda_table, ['id_pembelajaran_mapel' => $target_id_pembelajaran_mapel])->result();
        if (empty($target_items)) {
            // Generate it first
            $gen = $this->generateAgenda($target_id_pembelajaran_mapel);
            if (!$gen) return false;
            $target_items = $this->db->get_where($this->agenda_table, ['id_pembelajaran_mapel' => $target_id_pembelajaran_mapel])->result();
        }

        // Get source agenda items
        $source_items = $this->db->get_where($this->agenda_table, ['id_pembelajaran_mapel' => $source_id_pembelajaran_mapel])->result();
        if (empty($source_items)) return false;

        // Map source items by pertemuan_ke
        $source_map = [];
        foreach ($source_items as $s) {
            $source_map[$s->pertemuan_ke] = $s;
        }

        // Update target items
        foreach ($target_items as $t) {
            if (isset($source_map[$t->pertemuan_ke])) {
                $src = $source_map[$t->pertemuan_ke];
                $this->db->where('id_agenda', $t->id_agenda);
                $this->db->update($this->agenda_table, [
                    'materi' => $src->materi,
                    'kegiatan' => $src->kegiatan,
                    'status' => $src->status,
                    'catatan' => $src->catatan,
                    'jumlah_jam' => $src->jumlah_jam,
                    'jam_mulai' => $src->jam_mulai,
                    'jam_selesai' => $src->jam_selesai,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
        return true;
    }

    public function getSourceLastYearAgenda($target_id_pembelajaran_mapel)
    {
        $target = $this->getPembelajaranMapel($target_id_pembelajaran_mapel);
        if (!$target) return null;

        // Find previous school year
        $prev_year = $this->db->where('id_tahun_pelajaran <', $target->id_tahun_pelajaran)
            ->order_by('id_tahun_pelajaran', 'DESC')
            ->limit(1)
            ->get('pembelajaran_tahun_pelajaran')->row();
        if (!$prev_year) return null;

        // Find pembelajaran with same rombel in prev year
        $prev_pemb = $this->db->get_where('pembelajaran', [
            'id_tahun_pelajaran' => $prev_year->id_tahun_pelajaran,
            'id_rombel' => $target->id_rombel
        ])->row();
        if (!$prev_pemb) return null;

        // Find pembelajaran_mapel
        $prev_pm = $this->db->get_where('pembelajaran_mapel', [
            'id_pembelajaran' => $prev_pemb->id_pembelajaran,
            'id_mapel' => $target->id_mapel
        ])->row();

        if ($prev_pm) {
            // Pastikan ada agenda di tahun sebelumnya
            $count = $this->db->get_where($this->agenda_table, ['id_pembelajaran_mapel' => $prev_pm->id_pembelajaran_mapel])->num_rows();
            if ($count > 0) {
                return $prev_pm->id_pembelajaran_mapel;
            }
        }

        return null;
    }

    public function getOtherActiveRombelAgendas($target_id_pembelajaran_mapel)
    {
        $target = $this->getPembelajaranMapel($target_id_pembelajaran_mapel);
        if (!$target) return [];

        $this->db->select('pm.id_pembelajaran_mapel, r.nama_rombel, tp.tahun_pelajaran, tp.semester, COUNT(ap.id_agenda) as total_agenda');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join($this->agenda_table . ' ap', 'ap.id_pembelajaran_mapel = pm.id_pembelajaran_mapel', 'left');
        $this->db->where('p.id_tahun_pelajaran', $target->id_tahun_pelajaran);
        $this->db->where('p.id_tingkat_sekolah', $target->id_tingkat_sekolah);
        $this->db->where('pm.id_mapel', $target->id_mapel);
        $this->db->where('pm.id_pembelajaran_mapel !=', $target_id_pembelajaran_mapel);
        $this->db->group_by('pm.id_pembelajaran_mapel');
        $this->db->having('total_agenda >', 0);
        $this->db->order_by('r.nama_rombel', 'ASC');
        
        return $this->db->get()->result();
    }

    /**
     * Ambil semua rombel (termasuk rombel aktif saat ini) yang mengampu
     * mapel & tingkat yang sama di tahun ajaran yang sama, lengkap dengan
     * statistik agenda masing-masing rombel.
     */
    public function getAllRombelSameMapelTingkat($id_pembelajaran_mapel, $id_ptk = null)
    {
        $target = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$target) return [];

        $this->db->select([
            'pm.id_pembelajaran_mapel',
            'r.nama_rombel',
            'ptk.nama_ptk',
            'COUNT(ap.id_agenda) AS total_agenda',
            'SUM(CASE WHEN ap.status = "Terlaksana" THEN 1 ELSE 0 END) AS terlaksana',
        ]);
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p',                'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('rombel r',                     'r.id_rombel = p.id_rombel');
        $this->db->join('ptk',                          'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->join($this->agenda_table . ' ap',    'ap.id_pembelajaran_mapel = pm.id_pembelajaran_mapel', 'left');
        $this->db->where('p.id_tahun_pelajaran',  $target->id_tahun_pelajaran);
        $this->db->where('p.id_tingkat_sekolah',  $target->id_tingkat_sekolah);
        $this->db->where('pm.id_mapel',            $target->id_mapel);
        if ($id_ptk !== null) {
            $this->db->where('pm.id_ptk', (int) $id_ptk);
        }
        $this->db->group_by('pm.id_pembelajaran_mapel');
        $this->db->order_by('r.nama_rombel', 'ASC');

        return $this->db->get()->result();
    }

    public function getModulAjarByMapel($id_pembelajaran_mapel)
    {
        $this->ensureAlokasiWaktuTable();
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return [];

        $this->db->from('perangkat_pembelajaran_modul_ajar');
        $this->db->where('id_tahun_pelajaran', $item->id_tahun_pelajaran);
        $this->db->where('id_tingkat_sekolah', $item->id_tingkat_sekolah);
        $this->db->where('id_mapel', $item->id_mapel);
        $this->db->order_by("CASE WHEN semester = 'Ganjil' THEN 1 WHEN semester = 'Genap' THEN 2 ELSE 3 END", 'ASC', false);
        $this->db->order_by('COALESCE(no_urut, 9999)', 'ASC', false);
        $this->db->order_by('id_modul', 'ASC');
        return $this->db->get()->result();
    }

    /**
     * Parse seluruh tabel Bagian E. Distribusi Alokasi Waktu dari HTML dokumen CP/ATP.
     *
     * @param string $html
     * @return array
     */
    public function parseDistribusiAlokasiFromHtml($html)
    {
        if (empty(trim((string) $html))) {
            return [];
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?><div id="cpatp-wrap">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        if (!$loaded) {
            return [];
        }

        $container = $dom->getElementById('cpatp-wrap');
        if (!$container) {
            return [];
        }

        $results = [];
        $inSectionE = false;
        $currentSemester = 'Ganjil';
        $sectionETableIdx = 0;

        $isSkippedRow = static function ($elemenTxt, $noTxt) {
            $eLow = strtolower(trim(preg_replace('/\s+/', ' ', (string) $elemenTxt)));
            $nLow = strtolower(trim(preg_replace('/\s+/', ' ', (string) $noTxt)));
            if ($eLow === '' && $nLow === '') return true;
            if (preg_match('/^(?:total|jumlah|subtotal|rekap)/i', $eLow) || preg_match('/^(?:total|jumlah|subtotal)/i', $nLow)) {
                return true;
            }
            if (preg_match('/\b(cadangan|libur|ats|asas|pts|pas|uts|uas|asesmen\s+tengah|asesmen\s+sumatif|ulangan|ujian)\b/i', $eLow)) {
                return true;
            }
            return false;
        };

        $walk = function ($parent) use (&$walk, &$inSectionE, &$currentSemester, &$sectionETableIdx, &$results, $isSkippedRow) {
            foreach ($parent->childNodes as $node) {
                if ($node->nodeType !== XML_ELEMENT_NODE) {
                    continue;
                }
                $tag = strtolower($node->nodeName);
                $txt = trim(preg_replace('/\s+/', ' ', (string) $node->textContent));

                if (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
                    if (preg_match('/^E\.\s*|Distribusi\s+Alokasi\s+Waktu/i', $txt)) {
                        $inSectionE = true;
                        continue;
                    }
                    if ($inSectionE && preg_match('/^(?:F\.\s*|Profil\s+Pelajar|Glosarium|Sumber\s+Pembelajaran|Mengetahui|Lembar\s+Pengesahan)/i', $txt)) {
                        $inSectionE = false;
                        return;
                    }
                }

                if ($inSectionE && in_array($tag, ['h3', 'h4', 'h5', 'p', 'div', 'strong', 'b', 'span'], true)) {
                    $hasTableChild = ($node->getElementsByTagName('table')->length > 0);
                    if (!$hasTableChild) {
                        if (stripos($txt, 'semester genap') !== false || preg_match('/\bgenap\b/i', $txt)) {
                            $currentSemester = 'Genap';
                        } elseif (stripos($txt, 'semester ganjil') !== false || preg_match('/\bganjil\b/i', $txt)) {
                            $currentSemester = 'Ganjil';
                        }
                    }
                }

                if ($inSectionE && $tag === 'table') {
                    $sectionETableIdx++;
                    $tblSemester = $currentSemester;
                    $cap = $node->getElementsByTagName('caption')->item(0);
                    if ($cap) {
                        $capTxt = trim((string) $cap->textContent);
                        if (stripos($capTxt, 'genap') !== false) $tblSemester = 'Genap';
                        elseif (stripos($capTxt, 'ganjil') !== false) $tblSemester = 'Ganjil';
                    } elseif ($sectionETableIdx === 2 && $currentSemester === 'Ganjil') {
                        // Jika tabel ke-2 tidak punya label teks sebelum tabel, otomatis anggap Genap
                        $tblSemester = 'Genap';
                    }

                    $idxNo = 0;
                    $idxElemen = 1;
                    $idxLingkup = 2;
                    $idxJp = 3;
                    $headerDetected = false;
                    $autoNo = 1;

                    foreach ($node->getElementsByTagName('tr') as $tr) {
                        $cells = [];
                        foreach ($tr->childNodes as $ch) {
                            if ($ch->nodeType === XML_ELEMENT_NODE && in_array(strtolower($ch->nodeName), ['th', 'td'], true)) {
                                $cells[] = trim(preg_replace('/\s+/', ' ', (string) $ch->textContent));
                            }
                        }
                        if (count($cells) < 2) {
                            continue;
                        }

                        // Cek jika baris memuat sub-header nama semester
                        if (count($cells) <= 2 || preg_match('/^semester\s+(ganjil|genap)/i', $cells[0])) {
                            $rowJoin = strtolower(implode(' ', $cells));
                            if (strpos($rowJoin, 'semester genap') !== false) {
                                $tblSemester = 'Genap';
                                continue;
                            }
                            if (strpos($rowJoin, 'semester ganjil') !== false) {
                                $tblSemester = 'Ganjil';
                                continue;
                            }
                        }

                        $rowJoin = strtolower(implode(' ', $cells));
                        $isHeaderRow = (
                            !$headerDetected && (
                                strpos($rowJoin, 'elemen') !== false ||
                                strpos($rowJoin, 'materi pokok') !== false ||
                                strpos($rowJoin, 'lingkup') !== false ||
                                strpos($rowJoin, 'alokasi') !== false
                            )
                        );
                        if ($isHeaderRow) {
                            foreach ($cells as $cIdx => $cVal) {
                                $cLow = strtolower($cVal);
                                if ($cLow === 'no' || $cLow === 'no.') {
                                    $idxNo = $cIdx;
                                } elseif (strpos($cLow, 'elemen') !== false || strpos($cLow, 'bab') !== false || strpos($cLow, 'materi') !== false) {
                                    $idxElemen = $cIdx;
                                } elseif (strpos($cLow, 'lingkup') !== false || strpos($cLow, 'tujuan') !== false || strpos($cLow, 'bahasan') !== false || preg_match('/\btp\b/', $cLow)) {
                                    $idxLingkup = $cIdx;
                                } elseif (strpos($cLow, 'alokasi') !== false || preg_match('/\bjp\b/', $cLow) || strpos($cLow, 'waktu') !== false) {
                                    $idxJp = $cIdx;
                                }
                            }
                            $headerDetected = true;
                            continue;
                        }

                        $noVal = isset($cells[$idxNo]) ? $cells[$idxNo] : '';
                        $elemenVal = isset($cells[$idxElemen]) ? $cells[$idxElemen] : '';
                        $lingkupVal = isset($cells[$idxLingkup]) ? $cells[$idxLingkup] : '';
                        $jpVal = isset($cells[$idxJp]) ? $cells[$idxJp] : '';

                        if ($isSkippedRow($elemenVal, $noVal)) {
                            continue;
                        }
                        if ($elemenVal === '' && $lingkupVal === '') {
                            continue;
                        }

                        $noNum = preg_match('/\d+/', $noVal, $mNo) ? (int) $mNo[0] : $autoNo;
                        $jpNum = preg_match('/\d+/', $jpVal, $mJp) ? (int) $mJp[0] : 0;
                        $elemenClean = trim($elemenVal !== '' ? $elemenVal : $lingkupVal);
                        if (function_exists('mb_substr')) {
                            $elemenClean = mb_substr($elemenClean, 0, 250, 'UTF-8');
                        } else {
                            $elemenClean = substr($elemenClean, 0, 250);
                        }

                        $results[] = [
                            'semester'   => $tblSemester,
                            'no_urut'    => $noNum,
                            'elemen_bab' => $elemenClean,
                            'lingkup_tp' => trim($lingkupVal),
                            'alokasi_jp' => $jpNum,
                        ];
                        $autoNo++;
                    }
                    continue;
                }

                if (in_array($tag, ['section', 'article', 'main', 'body', 'div'], true)) {
                    $walk($node);
                }
            }
        };

        $walk($container);
        return $results;
    }

    /**
     * Simpan seluruh baris Bagian E. Distribusi Alokasi Waktu dari HTML CP/ATP ke tabel perangkat_alokasi_waktu.
     *
     * @param int $id_pembelajaran_mapel
     * @param string $html_content
     * @return int Jumlah baris yang tersimpan
     */
    public function saveDistribusiAlokasiFromHtml($id_pembelajaran_mapel, $html_content)
    {
        $this->ensureAlokasiWaktuTable();
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            return 0;
        }

        $rows = $this->parseDistribusiAlokasiFromHtml($html_content);
        if (empty($rows)) {
            return 0;
        }

        $this->db->delete('perangkat_alokasi_waktu', [
            'tahun_pelajaran'    => $item->tahun_pelajaran,
            'id_tingkat_sekolah' => (int) $item->id_tingkat_sekolah,
            'id_mapel'           => (int) $item->id_mapel,
        ]);

        $now = date('Y-m-d H:i:s');
        $count = 0;
        foreach ($rows as $row) {
            $ok = $this->db->insert('perangkat_alokasi_waktu', [
                'tahun_pelajaran'    => $item->tahun_pelajaran,
                'id_tahun_pelajaran' => (int) $item->id_tahun_pelajaran,
                'id_tingkat_sekolah' => (int) $item->id_tingkat_sekolah,
                'id_mapel'           => (int) $item->id_mapel,
                'semester'           => $row['semester'],
                'no_urut'            => (int) $row['no_urut'],
                'elemen_bab'         => $row['elemen_bab'],
                'lingkup_tp'         => $row['lingkup_tp'],
                'alokasi_jp'         => (int) $row['alokasi_jp'],
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            if ($ok) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Backfill tabel perangkat_alokasi_waktu dari berkas CP/ATP yang sudah ada apabila database belum terisi.
     *
     * @param int $id_pembelajaran_mapel
     * @return int
     */
    public function backfillAlokasiWaktuFromCpAtpDoc($id_pembelajaran_mapel)
    {
        $this->ensureAlokasiWaktuTable();
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            return 0;
        }

        $raw = $this->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'cp_atp');
        if (empty(trim((string) $raw))) {
            return 0;
        }

        $alokasiTables = [];
        if (preg_match('/=== TABEL UTAMA DOKUMEN.*?===\s*(.*?)\s*=== AKHIR TABEL UTAMA DOKUMEN ===/s', $raw, $mTbl)) {
            $tables = preg_split('/---\s*\[TABEL[^\]]*\]\s*---/i', $mTbl[1]);
            foreach ($tables as $tblChunk) {
                $tblChunk = trim($tblChunk);
                if ($tblChunk === '') continue;
                $lines = preg_split("/\r\n|\n|\r/", $tblChunk);
                $headerCells = null;
                $dataLines = [];
                foreach ($lines as $ln) {
                    $ln = trim($ln);
                    if ($ln === '' || strpos($ln, '|') === false) continue;
                    $cells = array_map('trim', explode('|', $ln));
                    if (count($cells) >= 3 && $cells[1] === ':') continue;
                    if ($headerCells === null) {
                        $headerCells = $cells;
                    } else {
                        $dataLines[] = $cells;
                    }
                }
                if ($headerCells === null || count($headerCells) < 4 || empty($dataLines)) {
                    continue;
                }
                $hJoin = strtolower(implode(' ', $headerCells));
                $isBagianETable = (
                    (strpos($hJoin, 'elemen') !== false || strpos($hJoin, 'bab') !== false || strpos($hJoin, 'materi') !== false) &&
                    (strpos($hJoin, 'lingkup') !== false || strpos($hJoin, 'tujuan') !== false || strpos($hJoin, 'bahasan') !== false || preg_match('/\btp\b/', $hJoin)) &&
                    (strpos($hJoin, 'alokasi') !== false || preg_match('/\bjp\b/', $hJoin) || strpos($hJoin, 'waktu') !== false) &&
                    strpos($hJoin, 'kegiatan') === false &&
                    strpos($hJoin, 'asesmen') === false &&
                    strpos($hJoin, 'capaian') === false
                );
                if ($isBagianETable) {
                    $alokasiTables[] = ['header' => $headerCells, 'rows' => $dataLines];
                }
            }
        }

        if (empty($alokasiTables)) {
            return 0;
        }

        $parsed = [];
        foreach ($alokasiTables as $tIdx => $tbl) {
            $sem = ($tIdx === 0) ? 'Ganjil' : 'Genap';
            $idxNo = 0; $idxElemen = 1; $idxLingkup = 2; $idxJp = 3;
            foreach ($tbl['header'] as $cIdx => $cVal) {
                $cLow = strtolower($cVal);
                if ($cLow === 'no' || $cLow === 'no.') $idxNo = $cIdx;
                elseif (strpos($cLow, 'elemen') !== false || strpos($cLow, 'bab') !== false || strpos($cLow, 'materi') !== false) $idxElemen = $cIdx;
                elseif (strpos($cLow, 'lingkup') !== false || strpos($cLow, 'tujuan') !== false || strpos($cLow, 'bahasan') !== false || preg_match('/\btp\b/', $cLow)) $idxLingkup = $cIdx;
                elseif (strpos($cLow, 'alokasi') !== false || preg_match('/\bjp\b/', $cLow) || strpos($cLow, 'waktu') !== false) $idxJp = $cIdx;
            }
            $autoNo = 1;
            foreach ($tbl['rows'] as $cells) {
                $noVal = $cells[$idxNo] ?? '';
                $elemenVal = $cells[$idxElemen] ?? '';
                $lingkupVal = $cells[$idxLingkup] ?? '';
                $jpVal = $cells[$idxJp] ?? '';
                $eLow = strtolower(trim($elemenVal));
                if ($eLow === '' || preg_match('/^(?:total|jumlah|subtotal|rekap)/i', $eLow) || preg_match('/\b(cadangan|libur|ats|asas|pts|pas|uts|uas|asesmen\s+tengah|asesmen\s+sumatif|ulangan|ujian)\b/i', $eLow)) {
                    continue;
                }
                $noNum = preg_match('/\d+/', $noVal, $mNo) ? (int) $mNo[0] : $autoNo;
                $jpNum = preg_match('/\d+/', $jpVal, $mJp) ? (int) $mJp[0] : 0;
                $elemenClean = function_exists('mb_substr') ? mb_substr(trim($elemenVal), 0, 250, 'UTF-8') : substr(trim($elemenVal), 0, 250);
                $parsed[] = [
                    'semester'   => $sem,
                    'no_urut'    => $noNum,
                    'elemen_bab' => $elemenClean,
                    'lingkup_tp' => trim($lingkupVal),
                    'alokasi_jp' => $jpNum,
                ];
                $autoNo++;
            }
        }

        if (empty($parsed)) {
            return 0;
        }

        $this->db->delete('perangkat_alokasi_waktu', [
            'tahun_pelajaran'    => $item->tahun_pelajaran,
            'id_tingkat_sekolah' => (int) $item->id_tingkat_sekolah,
            'id_mapel'           => (int) $item->id_mapel,
        ]);

        $now = date('Y-m-d H:i:s');
        $count = 0;
        foreach ($parsed as $row) {
            if ($this->db->insert('perangkat_alokasi_waktu', [
                'tahun_pelajaran'    => $item->tahun_pelajaran,
                'id_tahun_pelajaran' => (int) $item->id_tahun_pelajaran,
                'id_tingkat_sekolah' => (int) $item->id_tingkat_sekolah,
                'id_mapel'           => (int) $item->id_mapel,
                'semester'           => $row['semester'],
                'no_urut'            => (int) $row['no_urut'],
                'elemen_bab'         => $row['elemen_bab'],
                'lingkup_tp'         => $row['lingkup_tp'],
                'alokasi_jp'         => (int) $row['alokasi_jp'],
                'created_at'         => $now,
                'updated_at'         => $now,
            ])) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Ambil seluruh data Bagian E. Distribusi Alokasi Waktu untuk tahun ajaran, tingkat, & mapel terkait.
     */
    public function getAlokasiWaktuByMapel($id_pembelajaran_mapel)
    {
        $this->ensureAlokasiWaktuTable();
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            return [];
        }

        $this->db->from('perangkat_alokasi_waktu');
        $this->db->where('tahun_pelajaran', $item->tahun_pelajaran);
        $this->db->where('id_tingkat_sekolah', (int) $item->id_tingkat_sekolah);
        $this->db->where('id_mapel', (int) $item->id_mapel);
        $this->db->order_by("CASE WHEN semester = 'Ganjil' THEN 1 WHEN semester = 'Genap' THEN 2 ELSE 3 END", 'ASC', false);
        $this->db->order_by('no_urut', 'ASC');
        $this->db->order_by('id_alokasi', 'ASC');
        return $this->db->get()->result();
    }

    /**
     * Ambil daftar pilihan Tujuan Pembelajaran (TP) untuk modal pembuatan Kisi-kisi ATS/ASAS.
     * Prioritas sumber: PROMES semester terkait -> Bagian E (perangkat_alokasi_waktu) -> Daftar Modul Ajar.
     *
     * @param int         $id_pembelajaran_mapel
     * @param string|null $semester_target
     * @return array
     */
    public function getKisiTpOptionsByMapel($id_pembelajaran_mapel, $semester_target = null)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        $raw_sem = !empty($semester_target) ? (string) $semester_target : (!empty($item->semester) ? (string) $item->semester : 'Ganjil');
        if (stripos($raw_sem, 'genap') !== false) {
            $sem_label = 'Genap';
        } elseif (stripos($raw_sem, 'ganjil') !== false) {
            $sem_label = 'Ganjil';
        } else {
            $sem_label = trim($raw_sem) !== '' ? trim($raw_sem) : 'Ganjil';
        }

        // Prioritas 1: File PROMES semester target
        $promes_ctx = $this->getPromesTpContextByMapel($id_pembelajaran_mapel, $sem_label);
        if (!empty($promes_ctx['tp_items'])) {
            return [
                'source' => 'PROMES Semester ' . $sem_label,
                'items'  => array_values($promes_ctx['tp_items']),
            ];
        }

        // Prioritas 2: Tabel Bagian E. Distribusi Alokasi Waktu CP/ATP
        $alokasi_rows = $this->getAlokasiWaktuByMapel($id_pembelajaran_mapel);
        if (!empty($alokasi_rows)) {
            $filtered = [];
            foreach ($alokasi_rows as $r) {
                $r_sem = trim((string) ($r->semester ?? ''));
                if ($r_sem === '' || stripos($r_sem, $sem_label) !== false) {
                    $filtered[] = $r;
                }
            }
            if (empty($filtered)) {
                $filtered = $alokasi_rows;
            }
            $items = [];
            foreach ($filtered as $r) {
                $materi = trim((string) ($r->elemen_bab ?? ''));
                $tp_text = trim((string) ($r->lingkup_tp ?? ''));
                if ($tp_text === '') {
                    $tp_text = $materi;
                }
                if ($tp_text === '') {
                    continue;
                }
                $items[] = [
                    'materi' => $materi,
                    'tp'     => $tp_text,
                    'jp'     => ((int) ($r->alokasi_jp ?? 0) > 0) ? (string) (int) $r->alokasi_jp : '',
                ];
            }
            if (!empty($items)) {
                return [
                    'source' => 'Bagian E CP/ATP (Semester ' . $sem_label . ')',
                    'items'  => $items,
                ];
            }
        }

        // Prioritas 3: Daftar Modul Ajar
        $modul_rows = $this->getModulAjarByMapel($id_pembelajaran_mapel);
        if (!empty($modul_rows)) {
            $filtered_mod = [];
            foreach ($modul_rows as $m) {
                $m_sem = trim((string) ($m->semester ?? ''));
                if ($m_sem === '' || stripos($m_sem, $sem_label) !== false) {
                    $filtered_mod[] = $m;
                }
            }
            if (empty($filtered_mod)) {
                $filtered_mod = $modul_rows;
            }
            $items = [];
            foreach ($filtered_mod as $m) {
                $materi = trim((string) ($m->label ?? ''));
                $tp_text = trim((string) ($m->lingkup_tp ?? ''));
                if ($tp_text === '') {
                    $tp_text = $materi;
                }
                if ($tp_text === '') {
                    continue;
                }
                $items[] = [
                    'materi' => $materi,
                    'tp'     => $tp_text,
                    'jp'     => ((int) ($m->alokasi_jp ?? 0) > 0) ? (string) (int) $m->alokasi_jp : '',
                ];
            }
            if (!empty($items)) {
                return [
                    'source' => 'Daftar Modul Ajar',
                    'items'  => $items,
                ];
            }
        }

        return ['source' => '', 'items' => []];
    }

    /**
     * Parse input checkbox selected_tp[] dari modal konfigurasi kisi-kisi menjadi array tp_items terstruktur.
     *
     * @param mixed $raw_selected_tp
     * @return array
     */
    public function parseSelectedKisiTpInput($raw_selected_tp)
    {
        if (!is_array($raw_selected_tp) || empty($raw_selected_tp)) {
            return [];
        }

        $parsed = [];
        $seen = [];
        foreach ($raw_selected_tp as $val) {
            $val_str = trim((string) $val);
            if ($val_str === '') {
                continue;
            }
            $decoded = json_decode($val_str, true);
            if (is_array($decoded) && isset($decoded['tp'])) {
                $tp = trim((string) $decoded['tp']);
                $materi = trim((string) ($decoded['materi'] ?? ''));
                $jp = trim((string) ($decoded['jp'] ?? ''));
            } else {
                $tp = $val_str;
                $materi = '';
                $jp = '';
            }
            if ($tp === '') {
                continue;
            }
            $sig = strtolower($materi . '|' . $tp);
            if (isset($seen[$sig])) {
                continue;
            }
            $seen[$sig] = true;
            $parsed[] = [
                'materi' => $materi,
                'tp'     => $tp,
                'jp'     => $jp,
            ];
        }

        return $parsed;
    }

    /**
     * Masukkan 1 baris Bagian E (perangkat_alokasi_waktu) sebagai draft Modul Ajar tanpa duplikasi.
     */
    public function saveModulAjarDraftFromAlokasi($id_pembelajaran_mapel, $alokasi_row)
    {
        $this->ensureAlokasiWaktuTable();
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || !$alokasi_row) {
            return false;
        }

        // Cek duplikasi berdasarkan id_alokasi atau (semester + label)
        $this->db->from('perangkat_pembelajaran_modul_ajar');
        $this->db->where('id_tahun_pelajaran', (int) $item->id_tahun_pelajaran);
        $this->db->where('id_tingkat_sekolah', (int) $item->id_tingkat_sekolah);
        $this->db->where('id_mapel', (int) $item->id_mapel);
        $this->db->group_start();
        $this->db->where('id_alokasi', (int) $alokasi_row->id_alokasi);
        $this->db->or_group_start();
        $this->db->where('semester', $alokasi_row->semester);
        $this->db->where('label', $alokasi_row->elemen_bab);
        $this->db->group_end();
        $this->db->group_end();
        if ($this->db->count_all_results() > 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        return $this->db->insert('perangkat_pembelajaran_modul_ajar', [
            'id_tahun_pelajaran' => (int) $item->id_tahun_pelajaran,
            'id_tingkat_sekolah' => (int) $item->id_tingkat_sekolah,
            'id_mapel'           => (int) $item->id_mapel,
            'id_alokasi'         => (int) $alokasi_row->id_alokasi,
            'semester'           => $alokasi_row->semester,
            'no_urut'            => (int) $alokasi_row->no_urut,
            'lingkup_tp'         => $alokasi_row->lingkup_tp,
            'alokasi_jp'         => (int) $alokasi_row->alokasi_jp,
            'nama_file'          => 'Draft Topik (Belum Digenerate)',
            'drive_file_id'      => null,
            'label'              => $alokasi_row->elemen_bab,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
    }

    public function saveModulAjar($id_pembelajaran_mapel, $nama_file, $drive_file_id, $label)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return false;

        $now = date('Y-m-d H:i:s');
        return $this->db->insert('perangkat_pembelajaran_modul_ajar', [
            'id_tahun_pelajaran' => $item->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel,
            'nama_file' => $nama_file,
            'drive_file_id' => $drive_file_id,
            'label' => $label,
            'created_at' => $now,
            'updated_at' => $now
        ]);
    }

    public function saveModulAjarDraft($id_pembelajaran_mapel, $label)
    {
        $item = $this->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) return false;

        $now = date('Y-m-d H:i:s');
        return $this->db->insert('perangkat_pembelajaran_modul_ajar', [
            'id_tahun_pelajaran' => $item->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel,
            'nama_file' => 'Draft Topik (Belum Digenerate)',
            'drive_file_id' => null,
            'label' => $label,
            'created_at' => $now,
            'updated_at' => $now
        ]);
    }

    public function deleteModulAjar($id_modul)
    {
        $row = $this->db->get_where('perangkat_pembelajaran_modul_ajar', ['id_modul' => (int)$id_modul])->row();
        if ($row) {
            // 1. Hapus file fisik di Google Drive jika ada
            if (!empty($row->drive_file_id)) {
                $this->load->library('GoogleDrive_Helper');
                $this->googledrive_helper->deleteFile($row->drive_file_id);
            }

            // 2. Bersihkan file lokal peninggalan legacy jika ada
            if (!empty($row->nama_file)) {
                $filepath = './uploads/perangkat_pembelajaran/' . $row->nama_file;
                if (is_file($filepath)) {
                    @unlink($filepath);
                }
            }

            $this->db->delete('perangkat_pembelajaran_modul_ajar', ['id_modul' => (int)$id_modul]);
            return $row;
        }
        return false;
    }

    /**
     * Get Mapel and Rombel filter options for active year
     */
    public function getGuruMapelRombelFilter($ptk_id = null)
    {
        // Mapel List
        $this->db->select('DISTINCT(m.id_mapel) as id_mapel, m.nama_mapel');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        if ($ptk_id) {
            $this->db->where('pm.id_ptk', (int) $ptk_id);
        }
        $this->db->order_by('m.nama_mapel', 'ASC');
        $mapel_list = $this->db->get()->result();

        // Rombel List
        $this->db->select('DISTINCT(r.id_rombel) as id_rombel, r.nama_rombel, pm.id_mapel');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        if ($ptk_id) {
            $this->db->where('pm.id_ptk', (int) $ptk_id);
        }
        $this->db->order_by('r.nama_rombel', 'ASC');
        $rombel_list = $this->db->get()->result();

        return [
            'mapel_list'  => $mapel_list,
            'rombel_list' => $rombel_list
        ];
    }

    /**
     * Get filtered Agenda Pembelajaran
     */
    public function getAgendaGuruFiltered($ptk_id = null, $id_mapel = null, $id_rombel = null, $status = null)
    {
        $this->db->select('a.*, pm.id_pembelajaran_mapel, r.id_rombel, r.nama_rombel, t.nama_tingkat, t.tingkat_angka, m.id_mapel, m.nama_mapel, tp.tahun_pelajaran, tp.semester, ptk.nama_ptk');
        $this->db->from('agenda_pembelajaran a');
        $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = a.id_pembelajaran_mapel');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');

        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');

        if ($ptk_id) {
            $this->db->where('pm.id_ptk', (int) $ptk_id);
        }
        if ($id_mapel) {
            $this->db->where('m.id_mapel', (int) $id_mapel);
        }
        if ($id_rombel) {
            $this->db->where('r.id_rombel', (int) $id_rombel);
        }
        if ($status) {
            if ($status === 'Terlambat') {
                $today = date('Y-m-d');
                $this->db->where('a.status !=', 'Terlaksana');
                $this->db->where('a.tanggal <', $today);
            } else {
                $this->db->where('a.status', $status);
            }
        }

        $this->db->order_by('a.tanggal', 'ASC');
        $this->db->order_by('a.jam_mulai', 'ASC');
        $this->db->order_by('a.pertemuan_ke', 'ASC');

        return $this->db->get()->result();
    }

    /**
     * Quick toggle status agenda (Belum <-> Terlaksana)
     */
    public function toggleAgendaStatus($id_agenda)
    {
        $row = $this->db->get_where('agenda_pembelajaran', ['id_agenda' => (int) $id_agenda])->row();
        if (!$row) return false;

        $new_status = ($row->status === 'Terlaksana') ? 'Belum' : 'Terlaksana';

        $this->db->where('id_agenda', (int) $id_agenda);
        $this->db->update('agenda_pembelajaran', [
            'status'     => $new_status,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        return $new_status;
    }

    /**
     * Get upcoming / today's Agenda Pembelajaran for specific PTK Guru
     */
    public function getAgendaTerdekatGuru($ptk_id, $limit = 5)
    {
        $today    = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        $this->db->select('a.*, pm.id_pembelajaran_mapel, r.id_rombel, r.nama_rombel, t.nama_tingkat, t.tingkat_angka, m.id_mapel, m.nama_mapel, tp.tahun_pelajaran, tp.semester, ptk.nama_ptk');
        $this->db->from('agenda_pembelajaran a');
        $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = a.id_pembelajaran_mapel');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');

        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        $this->db->where('a.status !=', 'Terlaksana');

        if ($ptk_id) {
            $this->db->where('pm.id_ptk', (int) $ptk_id);
        }

        // Prioritaskan Hari Ini (0), Besok (1), Tanggal Mendatang (2), Tanggal Lalu (3)
        $this->db->order_by("CASE 
            WHEN a.tanggal = '$today' THEN 0 
            WHEN a.tanggal = '$tomorrow' THEN 1 
            WHEN a.tanggal > '$tomorrow' THEN 2 
            ELSE 3 
        END", "ASC", false);
        $this->db->order_by('a.tanggal', 'ASC');
        $this->db->order_by('a.jam_mulai', 'ASC');

        $this->db->limit((int) $limit);

        return $this->db->get()->result();
    }

    /**
     * Get single Agenda Pembelajaran Detail by ID
     */
    public function getAgendaDetail($id_agenda)
    {
        $this->db->select('a.*, pm.id_pembelajaran_mapel, pm.id_ptk, r.id_rombel, r.nama_rombel, t.nama_tingkat, t.tingkat_angka, m.id_mapel, m.nama_mapel, tp.tahun_pelajaran, tp.semester, ptk.nama_ptk');
        $this->db->from('agenda_pembelajaran a');
        $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = a.id_pembelajaran_mapel');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->where('a.id_agenda', (int) $id_agenda);

        $query = $this->db->get();
        if ($query) {
            return $query->row();
        }
        return null;
    }

    /**
     * Update status and catatan for Agenda Pembelajaran
     */
    public function updateAgendaStatusCatatan($id_agenda, $status, $catatan = null, $hambatan = null, $pemecahan = null)
    {
        $data = [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        if ($catatan !== null) {
            $data['catatan'] = $catatan;
        }
        if ($hambatan !== null) {
            $data['hambatan'] = $hambatan;
        }
        if ($pemecahan !== null) {
            $data['pemecahan'] = $pemecahan;
        }

        $this->db->where('id_agenda', (int) $id_agenda);
        return $this->db->update('agenda_pembelajaran', $data);
    }

    public function ensurePresensiAgendaTable()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `presensi_agenda_siswa` (
              `id_presensi_agenda` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              `id_agenda` INT UNSIGNED NOT NULL,
              `id_siswa` INT UNSIGNED NOT NULL,
              `status` ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NULL DEFAULT NULL,
              `catatan` VARCHAR(255) NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY `uk_agenda_siswa` (`id_agenda`, `id_siswa`),
              INDEX `idx_agenda` (`id_agenda`),
              INDEX `idx_siswa` (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    /**
     * Get daftar siswa rombel agenda beserta status presensi
     */
    public function getSiswaAgenda($id_agenda)
    {
        $this->ensurePresensiAgendaTable();

        $agenda = $this->getAgendaDetail($id_agenda);
        if (!$agenda) return [];

        $show_menginduk = (isset($_GET['show_menginduk']) && $_GET['show_menginduk'] == '1');
        $menginduk_ids  = [];
        if (!$show_menginduk && $this->db->table_exists('kelas_jauh_siswa')) {
            $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
            if ($q_kj && $q_kj->num_rows() > 0) {
                $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
            }
        }

        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.jenis_kelamin, pas.status AS status_presensi, pas.catatan AS catatan_presensi');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('pembelajaran_siswa ps', 'ps.id_pembelajaran = p.id_pembelajaran');
        $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
        $this->db->join('presensi_agenda_siswa pas', 'pas.id_agenda = ' . (int)$id_agenda . ' AND pas.id_siswa = s.id_siswa', 'left');
        $this->db->where('pm.id_pembelajaran_mapel', (int)$agenda->id_pembelajaran_mapel);

        if (!empty($menginduk_ids)) {
            $this->db->where_not_in('s.id_siswa', $menginduk_ids);
        }

        $this->db->order_by('s.nama_siswa', 'ASC');

        return $this->db->get()->result();
    }

    /**
     * Simpan status presensi 1 siswa secara realtime (AJAX Auto-save)
     */
    public function saveSinglePresensiSiswa($id_agenda, $id_siswa, $status, $catatan = null)
    {
        $this->ensurePresensiAgendaTable();

        $allowed_status = ['Hadir', 'Izin', 'Sakit', 'Alpa'];
        if (!in_array($status, $allowed_status)) {
            $status = null;
        }

        $data = [
            'id_agenda'  => (int)$id_agenda,
            'id_siswa'   => (int)$id_siswa,
            'status'     => $status,
            'catatan'    => $catatan,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $this->db->replace('presensi_agenda_siswa', $data);

        // --- SINKRONISASI / OVERRIDE OTOMATIS KE PRESENSI SISWA (presensi_override) ---
        $agenda = $this->getAgendaDetail($id_agenda);
        if ($agenda && !empty($agenda->tanggal)) {
            $tanggal = $agenda->tanggal;

            // Pastikan tabel presensi_override sudah dibuat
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

            if ($status === 'Sakit' || $status === 'Izin') {
                $status_override = $status;

                $siswa = $this->db->get_where('siswa', ['id_siswa' => (int)$id_siswa])->row();
                $pin = $siswa ? (string)$siswa->nipd : '';

                $mapel_info = !empty($agenda->nama_mapel) ? ' (' . $agenda->nama_mapel . ')' : '';
                $ket_override = !empty($catatan) 
                    ? $catatan 
                    : ($status_override . $mapel_info);

                $existing = $this->db->get_where('presensi_override', [
                    'tipe_user' => 'siswa',
                    'id_user'   => (int)$id_siswa,
                    'tanggal'   => $tanggal
                ])->row();

                if ($existing) {
                    $this->db->where('id', $existing->id);
                    $this->db->update('presensi_override', [
                        'status'     => $status_override,
                        'keterangan' => $ket_override
                    ]);
                } else {
                    $this->db->insert('presensi_override', [
                        'tipe_user'  => 'siswa',
                        'id_user'    => (int)$id_siswa,
                        'pin'        => $pin,
                        'tanggal'    => $tanggal,
                        'status'     => $status_override,
                        'keterangan' => $ket_override
                    ]);
                }
            } else {
                // Jika status Hadir, Alpa, atau kosong, hapus override (kecuali ada agenda lain pada hari itu yang Sakit/Izin)
                $other_agenda = $this->db->select('pas.status, pas.catatan, m.nama_mapel')
                    ->from('presensi_agenda_siswa pas')
                    ->join('agenda_pembelajaran ap', 'ap.id_agenda = pas.id_agenda')
                    ->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = ap.id_pembelajaran_mapel')
                    ->join('mapel m', 'm.id_mapel = pm.id_mapel', 'left')
                    ->where('ap.tanggal', $tanggal)
                    ->where('pas.id_siswa', (int)$id_siswa)
                    ->where('pas.id_agenda !=', (int)$id_agenda)
                    ->where_in('pas.status', ['Sakit', 'Izin'])
                    ->get()->row();

                if ($other_agenda) {
                    $other_status = $other_agenda->status;
                    $mapel_info   = !empty($other_agenda->nama_mapel) ? ' (' . $other_agenda->nama_mapel . ')' : '';
                    $other_ket    = !empty($other_agenda->catatan) ? $other_agenda->catatan : ($other_status . $mapel_info);

                    $this->db->where([
                        'tipe_user' => 'siswa',
                        'id_user'   => (int)$id_siswa,
                        'tanggal'   => $tanggal
                    ]);
                    $this->db->update('presensi_override', [
                        'status'     => $other_status,
                        'keterangan' => $other_ket
                    ]);
                } else {
                    // Hapus override jika tidak ada ketidakhadiran (Sakit/Izin) di agenda lain pada hari itu
                    $this->db->delete('presensi_override', [
                        'tipe_user' => 'siswa',
                        'id_user'   => (int)$id_siswa,
                        'tanggal'   => $tanggal
                    ]);
                }
            }
        }
    }

    /**
     * Get Rekap Absensi Agenda Per Mapel / Rombel Per Bulan untuk Guru
     */
    public function getRekapAbsensiAgendaGuru($ptk_id, $id_mapel, $id_rombel, $bulan, $tahun)
    {
        $this->ensurePresensiAgendaTable();

        // 1. Ambil daftar pembelajaran_mapel yang diampu oleh PTK/Guru
        $this->db->select('pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        
        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        if ($ptk_id) {
            $this->db->where('pm.id_ptk', (int) $ptk_id);
        }
        if ($id_mapel) {
            $this->db->where('pm.id_mapel', (int) $id_mapel);
        }
        if ($id_rombel) {
            $this->db->where('p.id_rombel', (int) $id_rombel);
        }
        $pm_rows = $this->db->get()->result();

        $pembelajaran_ids = array_unique(array_column($pm_rows, 'id_pembelajaran'));

        // 2. Ambil seluruh daftar siswa yang diampu di Rombel/Pembelajaran tersebut
        $siswa_list = [];
        if (!empty($pembelajaran_ids)) {
            $show_menginduk = (isset($_GET['show_menginduk']) && $_GET['show_menginduk'] == '1');
            $menginduk_ids  = [];
            if (!$show_menginduk && $this->db->table_exists('kelas_jauh_siswa')) {
                $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
                if ($q_kj && $q_kj->num_rows() > 0) {
                    $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
                }
            }

            $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.jenis_kelamin');
            $this->db->from('pembelajaran_siswa ps');
            $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
            $this->db->where_in('ps.id_pembelajaran', $pembelajaran_ids);

            if (!empty($menginduk_ids)) {
                $this->db->where_not_in('s.id_siswa', $menginduk_ids);
            }

            $this->db->group_by('s.id_siswa');
            $this->db->order_by('s.nama_siswa', 'ASC');
            $siswa_list = $this->db->get()->result();
        }

        // 3. Ambil daftar agenda KBM pada mapel, rombel & bulan/tahun terpilih
        $this->db->select('a.id_agenda, a.tanggal, p.id_pembelajaran, pm.id_mapel');
        $this->db->from('agenda_pembelajaran a');
        $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = a.id_pembelajaran_mapel');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        
        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        if ($ptk_id) {
            $this->db->where('pm.id_ptk', (int) $ptk_id);
        }
        if ($id_mapel) {
            $this->db->where('pm.id_mapel', (int) $id_mapel);
        }
        if ($id_rombel) {
            $this->db->where('p.id_rombel', (int) $id_rombel);
        }
        $this->db->where('MONTH(a.tanggal)', (int) $bulan);
        $this->db->where('YEAR(a.tanggal)', (int) $tahun);

        $agendas = $this->db->get()->result();
        $total_pertemuan = count($agendas);
        $agenda_ids = array_column($agendas, 'id_agenda');

        // 4. Hitung akumulasi presensi per siswa (Meskipun belum ada agenda, daftar siswa TETAP TAMPIL!)
        $rekap_siswa = [];
        foreach ($siswa_list as $siswa) {
            $hadir = 0; $izin = 0; $sakit = 0; $alpa = 0;

            if (!empty($agenda_ids)) {
                $this->db->select("
                    SUM(CASE WHEN pas.status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
                    SUM(CASE WHEN pas.status = 'Izin' THEN 1 ELSE 0 END) AS total_izin,
                    SUM(CASE WHEN pas.status = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
                    SUM(CASE WHEN pas.status = 'Alpa' THEN 1 ELSE 0 END) AS total_alpa
                ");
                $this->db->from('presensi_agenda_siswa pas');
                $this->db->where_in('pas.id_agenda', $agenda_ids);
                $this->db->where('pas.id_siswa', (int) $siswa->id_siswa);

                $stat = $this->db->get()->row();
                if ($stat) {
                    $hadir = (int) $stat->total_hadir;
                    $izin  = (int) $stat->total_izin;
                    $sakit = (int) $stat->total_sakit;
                    $alpa  = (int) $stat->total_alpa;
                }
            }

            $persentase = $total_pertemuan > 0 ? round(($hadir / $total_pertemuan) * 100, 1) : 0;

            $rekap_siswa[] = (object) [
                'id_siswa'      => $siswa->id_siswa,
                'nama_siswa'    => $siswa->nama_siswa,
                'nisn'          => $siswa->nisn,
                'nipd'          => $siswa->nipd,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'total_hadir'   => $hadir,
                'total_izin'    => $izin,
                'total_sakit'   => $sakit,
                'total_alpa'    => $alpa,
                'persentase'    => $persentase
            ];
        }

        return [
            'agendas'         => $agendas,
            'total_pertemuan' => $total_pertemuan,
            'rekap_siswa'     => $rekap_siswa
        ];
    }

    /**
     * Konversi tanggal Y-m-d ke Nama Hari Bahasa Indonesia
     */
    public function getNamaHariIndo($tanggal)
    {
        $day = date('N', strtotime($tanggal));
        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];
        return isset($days[$day]) ? $days[$day] : 'Senin';
    }

    /**
     * Menghitung tanggal untuk nama hari target di pekan (minggu) yang sama dengan tanggal acuan
     */
    public function getDateForDayInSameWeek($current_date, $target_day_name)
    {
        $days_map = [
            'senin'  => 1,
            'selasa' => 2,
            'rabu'   => 3,
            'kamis'  => 4,
            'jumat'  => 5,
            'sabtu'  => 6,
            'minggu' => 7
        ];
        $target_key = strtolower(trim($target_day_name));
        if (!isset($days_map[$target_key])) {
            return $current_date;
        }

        $target_iso = $days_map[$target_key];
        $current_ts = strtotime($current_date);
        $current_iso = (int) date('N', $current_ts);

        $diff_days = $target_iso - $current_iso;
        return date('Y-m-d', strtotime("{$diff_days} days", $current_ts));
    }

    /**
     * Update Waktu & Jadwal Agenda (Hari, Tanggal, Jam Mulai, Jam Selesai)
     * Tanpa merubah materi, kegiatan, catatan, atau berkas media.
     */
    public function updateAgendaJadwalWaktu($id_agenda, $tanggal, $jam_mulai = null, $jam_selesai = null)
    {
        $hari = $this->getNamaHariIndo($tanggal);

        $data = [
            'tanggal'    => $tanggal,
            'hari'       => $hari,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($jam_mulai !== null) {
            $data['jam_mulai'] = $jam_mulai;
        }
        if ($jam_selesai !== null) {
            $data['jam_selesai'] = $jam_selesai;
        }

        $this->db->where('id_agenda', (int) $id_agenda);
        return $this->db->update('agenda_pembelajaran', $data);
    }

    /**
     * Get Pengaturan Kerangka Waktu Mingguan untuk suatu pembelajaran dan hari
     */
    public function getJadwalPengaturanPembelajaran($id_pembelajaran, $hari)
    {
        $setting = null;
        if ($this->db->table_exists('jadwal_pelajaran_pengaturan')) {
            $row = $this->db->get_where('jadwal_pelajaran_pengaturan', [
                'id_pembelajaran' => (int) $id_pembelajaran,
                'hari'            => $hari
            ])->row();

            if (!$row) {
                $row = $this->db->get_where('jadwal_pelajaran_pengaturan', [
                    'id_pembelajaran' => 0,
                    'hari'            => $hari
                ])->row();
            }

            if ($row) {
                $setting = [
                    'jam_mulai' => !empty($row->jam_mulai) ? substr($row->jam_mulai, 0, 5) : '07:00',
                    'menit_jp'  => (int) ($row->menit_jp ?: 40),
                    'jumlah_jp' => (int) ($row->jumlah_jp ?: 8),
                    'istirahat' => json_decode($row->istirahat_json ?: '[]', true) ?: []
                ];
            }
        }

        if (!$setting) {
            $setting = [
                'jam_mulai' => '07:00',
                'menit_jp'  => 40,
                'jumlah_jp' => 8,
                'istirahat' => [['name' => 'Istirahat', 'after' => 4, 'duration' => 20]]
            ];
        }

        return $setting;
    }

    /**
     * Hitung Waktu Jam Mulai & Jam Selesai berbasis Slot (Min Slot & Max Slot)
     */
    public function calculateSlotTimeRange($setting, $min_slot, $max_slot)
    {
        $jam_mulai_str = $setting['jam_mulai'];
        $menit_jp      = (int) $setting['menit_jp'];
        
        $breaks = [];
        if (!empty($setting['istirahat']) && is_array($setting['istirahat'])) {
            foreach ($setting['istirahat'] as $b) {
                if (isset($b['after'], $b['duration'])) {
                    $breaks[(int) $b['after']] = (int) $b['duration'];
                }
            }
        }

        $parts = explode(':', $jam_mulai_str);
        $start_minutes = ((int) $parts[0] * 60) + (isset($parts[1]) ? (int) $parts[1] : 0);

        // Calculate start time of min_slot
        $min_start_min = $start_minutes;
        if (isset($breaks[0])) {
            $min_start_min += (int) $breaks[0];
        }
        for ($i = 1; $i < $min_slot; $i++) {
            $min_start_min += $menit_jp;
            if (isset($breaks[$i])) {
                $min_start_min += (int) $breaks[$i];
            }
        }

        // Calculate end time of max_slot
        $max_end_min = $start_minutes;
        if (isset($breaks[0])) {
            $max_end_min += (int) $breaks[0];
        }
        for ($i = 1; $i <= $max_slot; $i++) {
            $max_end_min += $menit_jp;
            if (isset($breaks[$i]) && $i < $max_slot) {
                $max_end_min += (int) $breaks[$i];
            }
        }

        $h_start = sprintf('%02d', floor($min_start_min / 60));
        $m_start = sprintf('%02d', $min_start_min % 60);

        $h_end   = sprintf('%02d', floor($max_end_min / 60));
        $m_end   = sprintf('%02d', $max_end_min % 60);

        return [
            'jam_mulai'   => $h_start . ':' . $m_start,
            'jam_selesai' => $h_end . ':' . $m_end
        ];
    }

    /**
     * Get referensi Jadwal Master KBM secara realtime dari kerangka waktu mingguan
     */
    public function getJadwalMasterPembelajaran($id_pembelajaran_mapel, $hari_spesifik = null)
    {
        $pm = $this->db->get_where('pembelajaran_mapel', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->row();
        if (!$pm) {
            return null;
        }

        if (!$this->db->table_exists('jadwal_pelajaran_item')) {
            return null;
        }

        $this->db->select('hari, MIN(slot_ke) AS min_slot, MAX(slot_ke) AS max_slot');
        $this->db->from('jadwal_pelajaran_item');
        $this->db->where('id_pembelajaran', (int) $pm->id_pembelajaran);
        $this->db->where('id_mapel', (int) $pm->id_mapel);
        if (!empty($hari_spesifik)) {
            $this->db->where('hari', $hari_spesifik);
        }
        $this->db->group_by('hari');

        $row = $this->db->get()->row();
        if (!$row) {
            return null;
        }

        $setting = $this->getJadwalPengaturanPembelajaran($pm->id_pembelajaran, $row->hari);
        $time_range = $this->calculateSlotTimeRange($setting, (int) $row->min_slot, (int) $row->max_slot);

        return (object) [
            'hari'        => $row->hari,
            'jam_mulai'   => $time_range['jam_mulai'],
            'jam_selesai' => $time_range['jam_selesai'],
            'min_slot'    => (int) $row->min_slot,
            'max_slot'    => (int) $row->max_slot
        ];
    }

    /**
     * Sinkronisasi Massal Hari, Tanggal, Jam Masuk & Jam Keluar Seluruh Agenda dengan Jadwal Master KBM
     * Hanya berlaku untuk agenda yang belum terlaksana.
     */
    public function syncAllAgendaWithMasterJadwal($ptk_id = null, $id_mapel = null, $id_rombel = null)
    {
        $this->db->select('a.id_agenda, a.id_pembelajaran_mapel, a.tanggal, a.hari, a.jam_mulai, a.jam_selesai, a.status');
        $this->db->from('agenda_pembelajaran a');
        $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = a.id_pembelajaran_mapel');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        
        $this->db->where('tp.status', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        $this->db->where_not_in('LOWER(TRIM(a.status))', ['terlaksana', 'sudah']); // Jangan sesuaikan agenda yang sudah terlaksana

        if ($ptk_id) {
            $this->db->where('pm.id_ptk', (int) $ptk_id);
        }
        if ($id_mapel) {
            $this->db->where('pm.id_mapel', (int) $id_mapel);
        }
        if ($id_rombel) {
            $this->db->where('p.id_rombel', (int) $id_rombel);
        }

        $agendas = $this->db->get()->result();
        if (empty($agendas)) {
            return 0;
        }

        $count_updated = 0;
        foreach ($agendas as $ag) {
            $master_days = $this->getJadwalMasterHariList($ag->id_pembelajaran_mapel);
            if (empty($master_days)) {
                continue;
            }

            $current_day = $this->getNamaHariIndo($ag->tanggal);
            $master_days_lower = array_map('strtolower', array_map('trim', $master_days));
            $current_day_lower = strtolower(trim($current_day));

            if (in_array($current_day_lower, $master_days_lower, true)) {
                $target_day  = $current_day;
                $new_tanggal = $ag->tanggal;
            } else {
                // Hari bergeser di master, sesuaikan tanggal ke hari master di pekan yang sama
                $target_day  = $master_days[0];
                $new_tanggal = $this->getDateForDayInSameWeek($ag->tanggal, $target_day);
            }

            $master = $this->getJadwalMasterPembelajaran($ag->id_pembelajaran_mapel, $target_day);
            $jam_mulai   = ($master && !empty($master->jam_mulai)) ? $master->jam_mulai : $ag->jam_mulai;
            $jam_selesai = ($master && !empty($master->jam_selesai)) ? $master->jam_selesai : $ag->jam_selesai;

            $this->updateAgendaJadwalWaktu($ag->id_agenda, $new_tanggal, $jam_mulai, $jam_selesai);
            $count_updated++;
        }

        return $count_updated;
    }

    /**
     * Dapatkan daftar hari KBM dari jadwal pelajaran master
     */
    public function getJadwalMasterHariList($id_pembelajaran_mapel)
    {
        $pm = $this->db->get_where('pembelajaran_mapel', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->row();
        if (!$pm || !$this->db->table_exists('jadwal_pelajaran_item')) {
            return [];
        }

        $this->db->distinct();
        $this->db->select('hari');
        $this->db->from('jadwal_pelajaran_item');
        $this->db->where('id_pembelajaran', (int) $pm->id_pembelajaran);
        $this->db->where('id_mapel', (int) $pm->id_mapel);
        $rows = $this->db->get()->result();

        $hari_list = [];
        foreach ($rows as $r) {
            if (!empty($r->hari)) {
                $trimmed = trim($r->hari);
                if (!in_array($trimmed, $hari_list, true)) {
                    $hari_list[] = $trimmed;
                }
            }
        }
        return $hari_list;
    }

    /**
     * Periksa apakah hari, tanggal, atau jam mulai/keluar agenda mengalami ketidaksesuaian dengan jadwal pelajaran master
     */
    public function checkAgendaJadwalMismatch($agenda)
    {
        if (!$agenda || empty($agenda->id_pembelajaran_mapel) || empty($agenda->tanggal)) {
            return ['is_mismatch' => false, 'master_days' => []];
        }

        // Jangan deteksi untuk agenda yang sudah terlaksana
        if (!empty($agenda->status) && in_array(strtolower(trim($agenda->status)), ['terlaksana', 'sudah'], true)) {
            return ['is_mismatch' => false, 'master_days' => []];
        }

        $master_days = $this->getJadwalMasterHariList($agenda->id_pembelajaran_mapel);
        if (empty($master_days)) {
            return ['is_mismatch' => false, 'master_days' => []];
        }

        $days_map = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];
        $day_num = date('N', strtotime($agenda->tanggal));
        $actual_day = isset($days_map[$day_num]) ? $days_map[$day_num] : '';
        $saved_day  = !empty($agenda->hari) ? trim($agenda->hari) : '';

        $master_days_lower = array_map('strtolower', array_map('trim', $master_days));
        $actual_day_lower  = strtolower(trim($actual_day));
        $saved_day_lower   = strtolower(trim($saved_day));

        // 1. Cek Kesesuaian Hari
        $day_not_in_master = !in_array($actual_day_lower, $master_days_lower, true);
        $day_name_mismatch = (!empty($saved_day) && $saved_day_lower !== $actual_day_lower);

        if ($day_not_in_master || $day_name_mismatch) {
            $reason = '';
            if ($day_not_in_master && $day_name_mismatch) {
                $reason = "Hari agenda ($saved_day) & tanggal ($actual_day) tidak sesuai dengan Jadwal Pelajaran Master (" . implode(', ', $master_days) . ")";
            } elseif ($day_not_in_master) {
                $reason = "Hari $actual_day (tanggal " . date('d/m/Y', strtotime($agenda->tanggal)) . ") tidak dijadwalkan pada Jadwal Pelajaran Master (" . implode(', ', $master_days) . ")";
            } else {
                $reason = "Hari tersimpan ($saved_day) tidak cocok dengan hari sebenarnya ($actual_day) pada tanggal " . date('d/m/Y', strtotime($agenda->tanggal));
            }

            return [
                'is_mismatch'   => true,
                'mismatch_type' => 'day',
                'actual_day'    => $actual_day,
                'saved_day'     => $saved_day,
                'master_days'   => $master_days,
                'reason'        => $reason
            ];
        }

        // 2. Cek Kesesuaian Jam Mulai & Jam Selesai dengan Master Jadwal untuk Hari ini
        $master_info = $this->getJadwalMasterPembelajaran($agenda->id_pembelajaran_mapel, $actual_day);
        if ($master_info && (!empty($master_info->jam_mulai) || !empty($master_info->jam_selesai))) {
            $m_jam_mulai   = !empty($master_info->jam_mulai) ? date('H:i', strtotime($master_info->jam_mulai)) : '';
            $m_jam_selesai = !empty($master_info->jam_selesai) ? date('H:i', strtotime($master_info->jam_selesai)) : '';

            $a_jam_mulai   = !empty($agenda->jam_mulai) ? date('H:i', strtotime($agenda->jam_mulai)) : '';
            $a_jam_selesai = !empty($agenda->jam_selesai) ? date('H:i', strtotime($agenda->jam_selesai)) : '';

            $jam_mulai_mismatch   = (!empty($m_jam_mulai) && (empty($a_jam_mulai) || $a_jam_mulai !== $m_jam_mulai));
            $jam_selesai_mismatch = (!empty($m_jam_selesai) && (empty($a_jam_selesai) || $a_jam_selesai !== $m_jam_selesai));

            if ($jam_mulai_mismatch || $jam_selesai_mismatch) {
                $reason_time = "";
                if (empty($a_jam_mulai)) {
                    $reason_time = "Jam masuk KBM belum diatur (Jadwal Master: $m_jam_mulai - $m_jam_selesai WIB)";
                } else {
                    $reason_time = "Jam KBM agenda ($a_jam_mulai - $a_jam_selesai WIB) tidak sama dengan Jadwal Pelajaran Master ($m_jam_mulai - $m_jam_selesai WIB)";
                }

                return [
                    'is_mismatch'        => true,
                    'mismatch_type'      => 'time',
                    'actual_day'         => $actual_day,
                    'saved_day'          => $saved_day,
                    'master_days'        => $master_days,
                    'master_jam_mulai'   => $m_jam_mulai,
                    'master_jam_selesai' => $m_jam_selesai,
                    'agenda_jam_mulai'   => $a_jam_mulai,
                    'agenda_jam_selesai' => $a_jam_selesai,
                    'reason'             => $reason_time
                ];
            }
        }

        return [
            'is_mismatch' => false,
            'master_days' => $master_days,
            'actual_day'  => $actual_day
        ];
    }

    /**
     * Generate HTML Cover Page (Sampul Dokumen Formal) untuk Perangkat Pembelajaran & Modul Ajar
     * ponytail: Word HTML table-based cover with hard page-break. Upgrade to full OpenXML zip if custom vector headers needed.
     *
     * @param object $item Data pembelajaran_mapel
     * @param string $doc_title Judul dokumen (Prota, Promes, dll)
     * @param string $layout 'portrait' | 'landscape'
     * @return string HTML cover page
     */
    /**
     * Dapatkan Fase Kurikulum Merdeka berdasarkan jenjang / tingkat kelas.
     *
     * @param object $item
     * @return string
     */
    public function getFaseKurikulumMerdeka($item)
    {
        $tingkat_angka = !empty($item->tingkat_angka) ? (int)$item->tingkat_angka : (int)preg_replace('/[^0-9]/', '', $item->nama_tingkat ?? '');
        $nama_tingkat = strtoupper($item->nama_tingkat ?? '');
        $nama_lembaga = strtoupper($item->nama_lembaga ?? '');

        if ($tingkat_angka >= 11 && $tingkat_angka <= 12) {
            return 'Fase F';
        } elseif ($tingkat_angka == 10) {
            return 'Fase E';
        } elseif ($tingkat_angka >= 7 && $tingkat_angka <= 9) {
            return 'Fase D';
        } elseif ($tingkat_angka >= 5 && $tingkat_angka <= 6) {
            return 'Fase C';
        } elseif ($tingkat_angka >= 3 && $tingkat_angka <= 4) {
            return 'Fase B';
        } elseif ($tingkat_angka >= 1 && $tingkat_angka <= 2) {
            return 'Fase A';
        } elseif ($tingkat_angka == 0 && (strpos($nama_tingkat, 'TK') !== false || strpos($nama_tingkat, 'PAUD') !== false || strpos($nama_lembaga, 'TK') !== false || strpos($nama_lembaga, 'PAUD') !== false)) {
            return 'Fase Fondasi';
        }

        // Fallback berdasarkan jenjang lembaga
        if (strpos($nama_lembaga, 'SMA') !== false || strpos($nama_lembaga, 'SMK') !== false || strpos($nama_lembaga, 'MA') !== false) {
            return 'Fase E';
        } elseif (strpos($nama_lembaga, 'SMP') !== false || strpos($nama_lembaga, 'MTS') !== false) {
            return 'Fase D';
        } elseif (strpos($nama_lembaga, 'SD') !== false || strpos($nama_lembaga, 'MI') !== false) {
            return 'Fase A';
        } elseif (strpos($nama_lembaga, 'PAUD') !== false || strpos($nama_lembaga, 'TK') !== false) {
            return 'Fase Fondasi';
        }

        return 'Fase D';
    }

    /**
     * Susun data Identitas Modul Ajar langsung dari data pembelajaran dan metadata modul.
     *
     * @param object      $item
     * @param string      $topic
     * @param object|null $modul
     * @return array
     */
    public function buildModulIdentitasData($item, $topic = '', $modul = null)
    {
        $gd = !empty($item->gelar_depan) ? trim((string) $item->gelar_depan) : '';
        $nama = !empty($item->nama_ptk) ? trim((string) $item->nama_ptk) : '';
        $gb = !empty($item->gelar_belakang) ? trim((string) $item->gelar_belakang) : '';
        $penyusun = trim(($gd !== '' ? $gd . ' ' : '') . $nama . ($gb !== '' ? ', ' . $gb : ''));
        if ($penyusun === '') {
            $penyusun = '-';
        }

        $instansi = !empty($item->nama_lembaga) ? trim((string) $item->nama_lembaga) : '-';
        $mata_pelajaran = !empty($item->nama_mapel) ? trim((string) $item->nama_mapel) : '-';
        $fase = $this->getFaseKurikulumMerdeka($item);

        $nama_tingkat_raw = !empty($item->nama_tingkat) ? trim((string) $item->nama_tingkat) : '';
        $tingkat_angka = !empty($item->tingkat_angka) ? (int) $item->tingkat_angka : (int) preg_replace('/[^0-9]/', '', $nama_tingkat_raw);
        $romawi_map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        if ($tingkat_angka >= 1 && $tingkat_angka <= 12) {
            $kelas_display = 'Kelas ' . $romawi_map[$tingkat_angka];
        } elseif ($nama_tingkat_raw !== '') {
            $kelas_display = (stripos($nama_tingkat_raw, 'kelas') === false) ? ('Kelas ' . $nama_tingkat_raw) : $nama_tingkat_raw;
        } else {
            $kelas_display = '-';
        }

        $semester_raw = ($modul && !empty($modul->semester)) ? trim((string) $modul->semester) : (!empty($item->semester) ? trim((string) $item->semester) : '');
        if ($semester_raw !== '' && stripos($semester_raw, 'genap') !== false) {
            $semester_label = 'Genap';
        } elseif ($semester_raw !== '' && stripos($semester_raw, 'ganjil') !== false) {
            $semester_label = 'Ganjil';
        } else {
            $semester_label = ($semester_raw !== '') ? $semester_raw : '-';
        }

        $kelas_semester = ($semester_label !== '-')
            ? ($kelas_display . ' / Semester ' . $semester_label)
            : $kelas_display;

        $tahun_pelajaran = !empty($item->tahun_pelajaran)
            ? trim((string) $item->tahun_pelajaran)
            : (date('Y') . '/' . (date('Y') + 1));

        $alokasi_waktu = ($modul && !empty($modul->alokasi_jp) && (int) $modul->alokasi_jp > 0)
            ? ((int) $modul->alokasi_jp . ' JP')
            : 'Sesuai Alokasi Waktu ATP';

        $materi_pokok = trim((string) $topic);
        if ($materi_pokok === '' && $modul && !empty($modul->label)) {
            $materi_pokok = trim((string) $modul->label);
        }
        if ($materi_pokok === '') {
            $materi_pokok = '-';
        }

        return [
            'penyusun'        => $penyusun,
            'instansi'        => $instansi,
            'mata_pelajaran'  => $mata_pelajaran,
            'fase'            => $fase,
            'kelas'           => $kelas_display,
            'semester'        => $semester_label,
            'kelas_semester'  => $kelas_semester,
            'tahun_pelajaran' => $tahun_pelajaran,
            'materi_pokok'    => $materi_pokok,
            'alokasi_waktu'   => $alokasi_waktu,
        ];
    }

    /**
     * Bangun tabel HTML 3 kolom tanpa border untuk I. IDENTITAS MODUL.
     *
     * @param array $identitas
     * @return string
     */
    public function buildModulIdentitasTableHtml(array $identitas)
    {
        $e = function ($val) {
            return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
        };

        $faseKelasSem = trim(($identitas['fase'] ?? '') . ' / ' . ($identitas['kelas_semester'] ?? ''));
        $rows = [
            ['Penyusun', $identitas['penyusun'] ?? '-', true],
            ['Satuan Pendidikan', $identitas['instansi'] ?? '-', true],
            ['Mata Pelajaran', $identitas['mata_pelajaran'] ?? '-', true],
            ['Fase / Kelas / Semester', $faseKelasSem !== '' ? $faseKelasSem : '-', false],
            ['Tahun Pelajaran', $identitas['tahun_pelajaran'] ?? '-', false],
            ['Materi Pokok', $identitas['materi_pokok'] ?? '-', false],
            ['Alokasi Waktu', $identitas['alokasi_waktu'] ?? '-', false],
        ];

        $html = '<table style="width:100%; border-collapse:collapse; border:none; margin-top:4px; margin-bottom:12px;">';
        foreach ($rows as $r) {
            $valHtml = $r[2] ? '<strong>' . $e($r[1]) . '</strong>' : $e($r[1]);
            $html .= '<tr>'
                . '<td style="width:26%; padding:3px 4px 3px 0; border:none;">' . $e($r[0]) . '</td>'
                . '<td style="width:2%; text-align:right; padding:3px 4px 3px 0; border:none;">:</td>'
                . '<td style="width:72%; padding:3px 0 3px 6px; border:none;">' . $valHtml . '</td>'
                . '</tr>';
        }
        $html .= '</table>';

        return $html;
    }

    /**
     * Pastikan bagian I. IDENTITAS MODUL pada HTML Modul Ajar selalu memakai data pembelajaran resmi.
     *
     * @param string $html
     * @param array  $identitas
     * @return string
     */
    public function enforceModulIdentitasHtml($html, array $identitas)
    {
        $tableHtml = $this->buildModulIdentitasTableHtml($identitas);
        $htmlStr = (string) $html;

        $pattern = '/(<h[1-4][^>]*>\s*(?:I\.\s*)?IDENTITAS\s+MODUL\s*<\/h[1-4]>|<p[^>]*>\s*(?:<strong[^>]*>|<b[^>]*>)?\s*(?:I\.\s*)?IDENTITAS\s+MODUL\s*(?:<\/strong>|<\/b>)?\s*<\/p>)([\s\S]*?)(?=<h[1-4]\b|<p[^>]*>\s*(?:<strong[^>]*>|<b[^>]*>)?\s*(?:II\.|III\.|KOMPONEN\s+INTI))/iu';
        if (preg_match($pattern, $htmlStr)) {
            return preg_replace($pattern, '$1' . "\n" . $tableHtml . "\n", $htmlStr, 1);
        }

        $infoPattern = '/(<h[1-4][^>]*>\s*INFORMASI\s+UMUM\s*<\/h[1-4]>|<p[^>]*>\s*(?:<strong[^>]*>|<b[^>]*>)?\s*INFORMASI\s+UMUM\s*(?:<\/strong>|<\/b>)?\s*<\/p>)/iu';
        if (preg_match($infoPattern, $htmlStr)) {
            return preg_replace($infoPattern, '$1' . "\n<h3>I. IDENTITAS MODUL</h3>\n" . $tableHtml . "\n", $htmlStr, 1);
        }

        return "<h3>I. IDENTITAS MODUL</h3>\n" . $tableHtml . "\n" . $htmlStr;
    }

    public function generateCoverHtml($item, $doc_title = 'Perangkat Pembelajaran', $layout = 'portrait', $field = '')
    {
        if (empty($item)) {
            return '';
        }

        $nama_lembaga = !empty($item->nama_lembaga) ? strtoupper($item->nama_lembaga) : 'SATUAN PENDIDIKAN';
        $alamat_lembaga = !empty($item->alamat) ? $item->alamat : '';
        if (!empty($item->kabupaten) && strpos(strtolower($alamat_lembaga), strtolower($item->kabupaten)) === false) {
            $alamat_lembaga .= ($alamat_lembaga ? ', ' : '') . $item->kabupaten;
        }

        $subject = !empty($item->nama_mapel) ? $item->nama_mapel : 'Mata Pelajaran';
        $tingkat = !empty($item->nama_tingkat) ? $item->nama_tingkat : '';
        $semester = !empty($item->semester) ? $item->semester : 'Ganjil';
        $tahun_pelajaran = !empty($item->tahun_pelajaran) ? $item->tahun_pelajaran : date('Y') . '/' . (date('Y') + 1);
        $kurikulum = !empty($item->kurikulum) ? $item->kurikulum : 'Kurikulum Merdeka';

        // Fase deteksi otomatis
        $fase = $this->getFaseKurikulumMerdeka($item);

        $target_kelas = $tingkat ? ('Kelas ' . $tingkat) : '';
        if ($fase) {
            $target_kelas = $target_kelas ? ($fase . ' / ' . $target_kelas) : $fase;
        }

        // Format nama guru dan gelar
        $gelar_depan = (!empty($item->gelar_depan) && $item->gelar_depan !== '0') ? trim($item->gelar_depan) . ' ' : '';
        $gelar_belakang = (!empty($item->gelar_belakang) && $item->gelar_belakang !== '0') ? ', ' . trim($item->gelar_belakang) : '';
        $nama_guru = $gelar_depan . (!empty($item->nama_ptk) ? $item->nama_ptk : 'Guru Pengampu') . $gelar_belakang;

        // Nomor Identitas (NUPTK / NIY / NIP)
        $nip_val = '';
        if (!empty($item->nuptk) && $item->nuptk !== '0') {
            $nip_val = 'NUPTK. ' . $item->nuptk;
        } elseif (!empty($item->niy) && $item->niy !== '0') {
            $nip_val = 'NIY. ' . $item->niy;
        } elseif (!empty($item->nip) && $item->nip !== '0') {
            $nip_val = 'NIP. ' . $item->nip;
        }

        // Resolusi Logo Lembaga
        $logo_src = '';
        $candidate_logos = [];
        if (!empty($item->logo)) {
            $candidate_logos[] = FCPATH . 'uploads/lembaga/' . $item->logo;
            $candidate_logos[] = FCPATH . 'uploads/logo_lembaga/' . $item->logo;
        }
        $candidate_logos[] = FCPATH . 'uploads/logo_lembaga/logo_smp.png';
        $candidate_logos[] = FCPATH . 'uploads/logo_lembaga/logo_sma.png';
        $candidate_logos[] = FCPATH . 'assets/logo_smp.png';
        $candidate_logos[] = FCPATH . 'assets/images/logo-icon.png';

        foreach ($candidate_logos as $cand_path) {
            if (is_file($cand_path) && filesize($cand_path) > 0 && filesize($cand_path) < 1500000) {
                $ext = strtolower(pathinfo($cand_path, PATHINFO_EXTENSION));
                $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png';
                $logo_src = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($cand_path));
                break;
            }
        }

        $is_prota = ($field === 'file_prota' || stripos($doc_title, 'prota') !== false || stripos($doc_title, 'program tahunan') !== false);
        $prota_bg_path = FCPATH . 'assets/images/cover_prota.png';
        if ($is_prota && is_file($prota_bg_path) && filesize($prota_bg_path) > 0) {
            $prota_bg_b64 = 'data:image/png;base64,' . base64_encode(file_get_contents($prota_bg_path));

            // Konversi angka tingkat ke Romawi
            $roman_map = [
                1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
                7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
            ];
            $tingkat_romawi = $roman_map[$tingkat_angka] ?? strtoupper((string)$tingkat);
            if (empty($tingkat_romawi)) {
                $tingkat_romawi = 'VII';
            }

            $html = '<div class="cover-wrapper cover-prota-wrapper" style="page-break-after: always; mso-break-type: section-break; margin: 0; padding: 0;">'
                  . '<!--[if gte vml 1]>'
                  . '<v:rect id="prota_cover_bg" style="position:absolute;left:0;top:0;width:210mm;height:297mm;z-index:-1" stroked="f">'
                  . '<v:imagedata src="' . $prota_bg_b64 . '" />'
                  . '</v:rect>'
                  . '<![endif]-->'
                  . '<div class="cover-prota-container" style="width: 100%; max-width: 794px; min-height: 1060px; margin: 0 auto; box-sizing: border-box; background: #ffffff url(\'' . $prota_bg_b64 . '\') no-repeat center top; background-size: 100% 100%; font-family: \'Lexend\', \'Segoe UI\', Arial, sans-serif; position: relative;">'
                  . '<table style="width: 100%; height: 1040px; border-collapse: collapse; border: none; margin: 0; padding: 0;">'
                  . '<tr><td style="height: 170px; border: none;">&nbsp;</td></tr>'
                  . '<tr><td style="vertical-align: top; padding-left: 55px; border: none;">'
                  . '<h1 style="font-family: \'Lexend\', \'Arial Black\', Arial, sans-serif; font-size: 32pt; font-weight: 900; color: #10403b; margin: 0; line-height: 1.1; text-transform: uppercase; letter-spacing: 0.5px;">PROGRAM TAHUNAN</h1>'
                  . '<h2 style="font-family: \'Lexend\', \'Arial Black\', Arial, sans-serif; font-size: 30pt; font-weight: 900; color: #10403b; margin: 4px 0 0 0; line-height: 1.1;">(PROTA)</h2>'
                  . '<h3 style="font-family: \'Lexend\', \'Arial Black\', Arial, sans-serif; font-size: 24pt; font-weight: 900; color: #10403b; margin: 18px 0 0 0; line-height: 1.2; text-transform: uppercase;">' . html_escape(strtoupper($subject)) . ' KELAS ' . html_escape($tingkat_romawi) . '</h3>'
                  . '<p style="font-family: Arial, sans-serif; font-size: 14pt; font-weight: bold; color: #22736b; margin: 14px 0 0 0; letter-spacing: 0.5px;">TAHUN PELAJARAN ' . html_escape($tahun_pelajaran) . '</p>'
                  . '</td></tr>'
                  . '<tr><td style="height: 330px; border: none;">&nbsp;</td></tr>'
                  . '<tr><td style="vertical-align: bottom; text-align: right; padding-right: 45px; padding-bottom: 75px; border: none;">'
                  . '<div style="display: inline-block; text-align: right; background-color: #10403b; padding: 12px 22px; border-radius: 6px;">'
                  . '<p style="font-family: Arial, sans-serif; font-size: 18pt; font-weight: bold; color: #ffffff; margin: 0; line-height: 1.2; text-transform: uppercase;">' . html_escape($nama_guru) . '</p>'
                  . ($nip_val ? '<p style="font-family: Arial, sans-serif; font-size: 13pt; color: #ffffff; margin: 4px 0 0 0; font-weight: 500;">' . html_escape($nip_val) . '</p>' : '')
                  . '</div>'
                  . '</td></tr>'
                  . '</table>'
                  . '</div>'
                  . '</div>'
                  . '<br clear="all" style="page-break-before: always; mso-break-type: section-break;" />';

            return $html;
        }

        $is_landscape = ($layout === 'landscape');
        $padding_tb = $is_landscape ? '20px' : '35px';
        $table_width = $is_landscape ? '96%' : '100%';
        $min_height = $is_landscape ? '520px' : '780px';
        $spacer_mid = $is_landscape ? '20px' : '40px';

        $logo_html = '';
        if ($logo_src) {
            $logo_html = '<img src="' . $logo_src . '" alt="Logo Satuan Pendidikan" style="width: 105px; height: 105px; object-fit: contain; margin: 0 auto; display: block;" />';
        } else {
            $logo_html = '<div style="font-size: 38pt; line-height: 1; color: #1f4e78; margin: 0 auto;">&#127891;</div>';
        }

        $nip_html = $nip_val ? '<p style="font-size: 10pt; margin: 3px 0 0 0; color: #444444; font-weight: 500;">' . html_escape($nip_val) . '</p>' : '';
        $alamat_html = $alamat_lembaga ? '<p style="font-size: 9pt; margin: 4px 0 0 0; color: #555555; line-height: 1.4;">' . html_escape($alamat_lembaga) . '</p>' : '';

        $html = '<div class="cover-wrapper" style="page-break-after: always; mso-break-type: section-break;">'
              . '<table style="width: ' . $table_width . '; min-height: ' . $min_height . '; border: 3px double #1f4e78; border-collapse: separate; padding: ' . $padding_tb . ' 20px; font-family: \'Calibri\', Arial, sans-serif; text-align: center; margin: 0 auto; background-color: #ffffff;">'
              . '<tr><td style="border: none; padding: 10px 10px 5px 10px;">'
              . '<p style="font-size: 12pt; font-weight: bold; margin: 0; color: #1f4e78; letter-spacing: 1.5px;">PERANGKAT PEMBELAJARAN</p>'
              . '<p style="font-size: 10pt; font-weight: bold; margin: 3px 0 0 0; color: #555555; letter-spacing: 1px;">' . html_escape(strtoupper($kurikulum)) . '</p>'
              . '<div style="width: 70px; height: 3px; background-color: #1f4e78; margin: 10px auto;"></div>'
              . '<h1 style="font-size: 18pt; font-weight: bold; margin: 12px 0 6px 0; color: #111111; text-transform: uppercase; line-height: 1.3;">' . html_escape($doc_title) . '</h1>'
              . '<h2 style="font-size: 13pt; font-weight: bold; margin: 0; color: #2e74b5; text-transform: uppercase; letter-spacing: 0.5px;">' . html_escape($subject) . '</h2>'
              . '</td></tr>'
              . '<tr><td style="border: none; padding: ' . $spacer_mid . ' 10px;">'
              . $logo_html
              . '</td></tr>'
              . '<tr><td style="border: none; padding: 5px 10px;">'
              . '<table style="width: 360px; margin: 0 auto; border-collapse: collapse; font-size: 10.5pt; border: none;">'
              . '<tr><td style="width: 125px; text-align: right; font-weight: bold; padding: 4px 6px; border: none; color: #333;">FASE / KELAS</td><td style="width: 12px; text-align: center; font-weight: bold; border: none; color: #333;">:</td><td style="text-align: left; padding: 4px 6px; border: none; color: #111; font-weight: 600;">' . html_escape($target_kelas) . '</td></tr>'
              . (!$is_prota ? ('<tr><td style="text-align: right; font-weight: bold; padding: 4px 6px; border: none; color: #333;">SEMESTER</td><td style="text-align: center; font-weight: bold; border: none; color: #333;">:</td><td style="text-align: left; padding: 4px 6px; border: none; color: #111;">' . html_escape(strtoupper($semester)) . '</td></tr>') : '')
              . '<tr><td style="text-align: right; font-weight: bold; padding: 4px 6px; border: none; color: #333;">TAHUN AJARAN</td><td style="text-align: center; font-weight: bold; border: none; color: #333;">:</td><td style="text-align: left; padding: 4px 6px; border: none; color: #111;">' . html_escape($tahun_pelajaran) . '</td></tr>'
              . '</table>'
              . '</td></tr>'
              . '<tr><td style="border: none; padding: ' . $spacer_mid . ' 10px 15px 10px;">'
              . '<p style="font-size: 9.5pt; color: #555555; margin: 0 0 4px 0; text-transform: uppercase; letter-spacing: 0.5px;">Disusun Oleh:</p>'
              . '<p style="font-size: 11.5pt; font-weight: bold; margin: 0; color: #111111; text-decoration: underline;">' . html_escape($nama_guru) . '</p>'
              . $nip_html
              . '</td></tr>'
              . '<tr><td style="border: none; padding: 15px 10px 10px 10px;">'
              . '<p style="font-size: 11.5pt; font-weight: bold; margin: 0; color: #1f4e78; text-transform: uppercase; letter-spacing: 0.8px;">' . html_escape($nama_lembaga) . '</p>'
              . $alamat_html
              . '</td></tr>'
              . '</table>'
              . '</div>'
              . '<br clear="all" style="page-break-before: always; mso-break-type: section-break;" />';

        return $html;
    }

    /**
     * Generate berkas Prota (.docx) berbasis template Google Docs resmi.
     * Mengkloning template DOCX Google Docs (mempertahankan background drawing, font Lexend, dan layout asli),
     * mengganti placeholder identitas cover, lalu menambahkan isi Prota ke halaman 2.
     *
     * ponytail: Konversi HTML AI ke WordML menangani h1-h4, p, table, ul, ol, strong, u, em, br; upgrade ke PHPWord jika butuh nesting kompleks.
     *
     * @param object $item Data pembelajaran mapel
     * @param string $html_content Konten HTML Prota dari AI
     * @param string $output_docx_path Lokasi berkas DOCX keluaran
     * @return bool
     */
    public function generateProtaDocx($item, $html_content, $output_docx_path, $field = 'file_prota', $semester_override = null, $custom_subtitle = null)
    {
        $template_path = FCPATH . 'assets/templates/prota_cover_template.docx';
        $cache_template_path = rtrim(APPPATH . 'cache', '/\\') . '/prota_cover_template.docx';

        if (!is_file($template_path) || filesize($template_path) < 5000) {
            if (is_file($cache_template_path) && filesize($cache_template_path) > 5000) {
                $template_path = $cache_template_path;
            } else {
                // Unduh template otomatis dari Google Docs resmi jika belum tersedia di server
                $tpl_dir = dirname($template_path);
                if (!is_dir($tpl_dir)) {
                    @mkdir($tpl_dir, 0755, true);
                }
                $export_url = 'https://docs.google.com/document/d/1KuBLdGhCJKQzkWeZqpBvoVsCzfssaU6jGYKDTyMpSVc/export?format=docx';
                $ch = curl_init($export_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                $tpl_data = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($http_code === 200 && !empty($tpl_data) && strlen($tpl_data) > 5000) {
                    if (@file_put_contents($template_path, $tpl_data) === false) {
                        // Fallback ke direktori cache / tmp jika assets/templates tidak writable di production
                        if (@file_put_contents($cache_template_path, $tpl_data) !== false) {
                            $template_path = $cache_template_path;
                        } else {
                            $tmp_tpl = rtrim(sys_get_temp_dir(), '/\\') . '/prota_cover_template.docx';
                            if (@file_put_contents($tmp_tpl, $tpl_data) !== false) {
                                $template_path = $tmp_tpl;
                            } else {
                                log_message('error', '[COVER-DOCX] Gagal menyimpan template cover ke assets/templates, cache, maupun tmp.');
                                return false;
                            }
                        }
                    }
                } else {
                    log_message('error', '[COVER-DOCX] Template tidak ditemukan dan unduh Google Docs gagal http=' . $http_code);
                    return false;
                }
            }
        }

        if (!class_exists('ZipArchive')) {
            log_message('error', '[COVER-DOCX] Ekstensi PHP ZipArchive (php-zip) belum aktif di server.');
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($template_path) !== true) {
            log_message('error', '[COVER-DOCX] Gagal membuka template DOCX: ' . $template_path);
            return false;
        }

        $doc_xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (empty($doc_xml)) {
            log_message('error', '[COVER-DOCX] word/document.xml kosong pada template: ' . $template_path);
            return false;
        }

        // 1. Identifikasi variabel identitas cover
        $subject = strtoupper(trim($item->nama_mapel));
        $tingkat_angka = !empty($item->tingkat_angka) ? (int)$item->tingkat_angka : (int)preg_replace('/[^0-9]/', '', $item->nama_tingkat);
        $romawi_map = [7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $tingkat_romawi = isset($romawi_map[$tingkat_angka]) ? $romawi_map[$tingkat_angka] : strtoupper($item->nama_tingkat);

        $fase = $this->getFaseKurikulumMerdeka($item);
        if ($tingkat_angka > 0) {
            $cover_fase_kelas = htmlspecialchars(strtoupper($fase) . ' - KELAS ' . $tingkat_romawi, ENT_XML1, 'UTF-8');
        } else {
            $cover_fase_kelas = htmlspecialchars(strtoupper($fase), ENT_XML1, 'UTF-8');
        }

        $nama_guru = trim(($item->gelar_depan ? $item->gelar_depan . ' ' : '') . $item->nama_ptk . ($item->gelar_belakang ? ', ' . $item->gelar_belakang : ''));
        $nama_guru = strtoupper($nama_guru);

        $nip_val = !empty($item->nip) ? 'NIP. ' . $item->nip : (!empty($item->niy) ? 'NIY. ' . $item->niy : (!empty($item->nuptk) ? 'NUPTK. ' . $item->nuptk : ''));

        $tahun_pelajaran = !empty($item->tahun_pelajaran) ? $item->tahun_pelajaran : date('Y') . '/' . (date('Y') + 1);

        $cover_mapel = htmlspecialchars($subject, ENT_XML1, 'UTF-8');
        $cover_tahun = htmlspecialchars('TAHUN PELAJARAN ' . $tahun_pelajaran, ENT_XML1, 'UTF-8');
        $cover_guru = htmlspecialchars($nama_guru, ENT_XML1, 'UTF-8');
        $cover_nip = htmlspecialchars($nip_val, ENT_XML1, 'UTF-8');

        // Ganti teks placeholder pada XML template cover
        // Mendukung template dengan baris FASE terpisah maupun template lama gabungan
        if (stripos($doc_xml, 'FASE') !== false) {
            $doc_xml = preg_replace('/>\s*INFORMATIKA\s*</u', '>' . $cover_mapel . ' <', $doc_xml, 1);
            $doc_xml = preg_replace('/>\s*FASE\s+[^\<]+</u', '>' . $cover_fase_kelas . '<', $doc_xml, 1);
        } else {
            $doc_xml = preg_replace('/INFORMATIKA\s+KELAS\s+[^\<]+/u', $cover_mapel . ' KELAS ' . $tingkat_romawi, $doc_xml, 1);
        }
        $doc_xml = preg_replace('/TAHUN\s+PELAJARAN\s+[0-9\/]+/u', $cover_tahun, $doc_xml, 1);
        $doc_xml = preg_replace('/INI\s+UNTUK\s+NAMA\s+GURU/u', $cover_guru, $doc_xml, 1);
        $doc_xml = preg_replace('/(?:NIY|NIP|NUPTK)\s*\.\s*[0-9]+/u', $cover_nip ?: '', $doc_xml, 1);

        // 2. Sesuaikan judul & keterangan semester pada Cover template sesuai jenis dokumen
        $semester_val = !empty($semester_override) ? trim((string)$semester_override) : (!empty($item->semester) ? trim((string)$item->semester) : 'Ganjil');
        $semester_upper = strtoupper($semester_val);

        if ($field === 'file_cp_atp') {
            // Wajib XML-escaped (&amp;) agar word/document.xml tetap valid saat diunggah ke Google Drive
            $doc_xml = preg_replace('/PROGRAM\s+TAHUNAN/u', htmlspecialchars('CP, ATP & ALOKASI WAKTU TERPADU', ENT_XML1, 'UTF-8'), $doc_xml, 1);
            $doc_xml = preg_replace('/\(PROTA\)/u', '', $doc_xml, 1);

            // Naikkan posisi Nama Guru & NIY pada cover 1 baris dengan menghapus 1 paragraf spasi kosong tepat di atas Nama Guru
            $cover_dom = new DOMDocument();
            libxml_use_internal_errors(true);
            if ($cover_dom->loadXML($doc_xml)) {
                $xpath = new DOMXPath($cover_dom);
                $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
                $body_ps = $xpath->query('//w:body/w:p');
                for ($pi = 1; $pi < $body_ps->length; $pi++) {
                    $curr_p = $body_ps->item($pi);
                    if (trim($curr_p->textContent) === trim($nama_guru)) {
                        $prev_p = $body_ps->item($pi - 1);
                        if ($prev_p && trim($prev_p->textContent) === '' && strpos($cover_dom->saveXML($prev_p), '<w:drawing') === false) {
                            $prev_p->parentNode->removeChild($prev_p);
                            $doc_xml = $cover_dom->saveXML();
                        }
                        break;
                    }
                }
            }
            libxml_clear_errors();
        } elseif (in_array($field, ['file_promes', 'file_kktp', 'file_remedial', 'file_modul_ajar'], true)) {
            $cover_dom = new DOMDocument();
            libxml_use_internal_errors(true);
            if ($cover_dom->loadXML($doc_xml)) {
                $xpath = new DOMXPath($cover_dom);
                $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

                $updateCoverParagraph = function ($pNode, $newText, $newSz = null) use ($xpath) {
                    $tNodes = $xpath->query('.//w:t', $pNode);
                    if ($tNodes && $tNodes->length > 0) {
                        $firstT = $tNodes->item(0);
                        $firstT->nodeValue = $newText;
                        if ($firstT instanceof DOMElement) {
                            $firstT->setAttribute('xml:space', 'preserve');
                        }
                        for ($k = 1; $k < $tNodes->length; $k++) {
                            $tNodes->item($k)->nodeValue = '';
                        }
                    }
                    if ($newSz !== null) {
                        $szNodes = $xpath->query('.//w:sz | .//w:szCs', $pNode);
                        if ($szNodes) {
                            foreach ($szNodes as $szNode) {
                                if ($szNode instanceof DOMElement) {
                                    $szNode->setAttribute('w:val', (string)$newSz);
                                }
                            }
                        }
                    }
                };

                $modul_sub = '';
                $modul_sub_sz = '36';
                if ($field === 'file_modul_ajar') {
                    $sub_raw = trim((string) $custom_subtitle);
                    $sub_raw = preg_replace('/^(?:modul(?:\s+ajar)?\s*[:\-]\s*)/i', '', $sub_raw);
                    $sub_raw = trim(preg_replace('/\s+/', ' ', $sub_raw));
                    if ($sub_raw === '') {
                        $sub_raw = 'KURIKULUM MERDEKA';
                    }
                    if (strlen($sub_raw) > 95) {
                        $sub_raw = substr($sub_raw, 0, 92) . '...';
                    }
                    $modul_sub = function_exists('mb_strtoupper') ? mb_strtoupper($sub_raw, 'UTF-8') : strtoupper($sub_raw);
                    $modul_sub_sz = (strlen($modul_sub) > 32) ? '32' : '38';
                }

                $body_ps = $xpath->query('//w:body/w:p');
                foreach ($body_ps as $pNode) {
                    $pTxt = trim($pNode->textContent);
                    if (stripos($pTxt, 'PROGRAM TAHUNAN') !== false) {
                        if ($field === 'file_promes') {
                            $updateCoverParagraph($pNode, 'PROGRAM SEMESTER', null);
                        } elseif ($field === 'file_kktp') {
                            $updateCoverParagraph($pNode, 'KRITERIA KETERCAPAIAN', '54');
                        } elseif ($field === 'file_remedial') {
                            $updateCoverParagraph($pNode, 'PROGRAM EVALUASI,', '54');
                        } elseif ($field === 'file_modul_ajar') {
                            $updateCoverParagraph($pNode, 'MODUL AJAR', null);
                        }
                    } elseif (stripos($pTxt, '(PROTA)') !== false) {
                        if ($field === 'file_promes') {
                            $updateCoverParagraph($pNode, '(PROMES)', null);
                        } elseif ($field === 'file_kktp') {
                            $updateCoverParagraph($pNode, 'TUJUAN PEMBELAJARAN (KKTP)', '44');
                        } elseif ($field === 'file_remedial') {
                            $updateCoverParagraph($pNode, 'REMEDIAL & PENGAYAAN', '54');
                        } elseif ($field === 'file_modul_ajar') {
                            $updateCoverParagraph($pNode, $modul_sub, $modul_sub_sz);
                        }
                    } elseif (stripos($pTxt, 'TAHUN PELAJARAN') !== false) {
                        if ($field === 'file_modul_ajar') {
                            $updateCoverParagraph($pNode, 'TAHUN PELAJARAN ' . $tahun_pelajaran, '28');
                        } else {
                            $updateCoverParagraph($pNode, 'SEMESTER ' . $semester_upper . ' - TAHUN PELAJARAN ' . $tahun_pelajaran, '28');
                        }
                    }
                }

                // Jika subjudul modul ajar panjang (> 30 karakter), rapatkan 1 baris spasi kosong di atas Nama Guru agar cover tetap 1 halaman
                if ($field === 'file_modul_ajar' && strlen($modul_sub) > 30) {
                    $body_ps2 = $xpath->query('//w:body/w:p');
                    for ($pi = 1; $pi < $body_ps2->length; $pi++) {
                        $curr_p = $body_ps2->item($pi);
                        if (trim($curr_p->textContent) === trim($nama_guru)) {
                            $prev_p = $body_ps2->item($pi - 1);
                            if ($prev_p && trim($prev_p->textContent) === '' && strpos($cover_dom->saveXML($prev_p), '<w:drawing') === false) {
                                $prev_p->parentNode->removeChild($prev_p);
                            }
                            break;
                        }
                    }
                }

                $doc_xml = $cover_dom->saveXML();
            }
            libxml_clear_errors();
        }

        // Konversi isi dokumen (HTML) menjadi OpenXML WordML
        $converted_body = $this->convertHtmlToWordML($html_content, $field);
        if ($field === 'file_promes') {
            // Cover halaman 1 tetap portrait, halaman 2 dst seluruhnya landscape
            $page2_wordml = $this->buildWordMLSectionBreak('portrait') . $converted_body;
        } else {
            $page2_wordml = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>' . $converted_body;
        }

        // 3. Sisipkan konten halaman 2 sebelum penutup section body (<w:sectPr)
        $sect_pos = strrpos($doc_xml, '<w:sectPr');
        if ($sect_pos !== false) {
            if ($field === 'file_promes') {
                $landscape_sect = '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="720" w:footer="720"/><w:pgNumType w:start="1"/></w:sectPr>';
                $tail = substr($doc_xml, $sect_pos);
                $tail = preg_replace('/<w:sectPr\b[^>]*>.*?<\/w:sectPr>/s', $landscape_sect, $tail, 1);
                $doc_xml = substr($doc_xml, 0, $sect_pos) . $page2_wordml . $tail;
            } else {
                $doc_xml = substr($doc_xml, 0, $sect_pos) . $page2_wordml . substr($doc_xml, $sect_pos);
            }
        } else {
            $doc_xml = str_replace('</w:body>', $page2_wordml . '</w:body>', $doc_xml);
        }

        // Validasi XML sebelum menulis ke arsip DOCX agar tidak ditolak Google Drive (HTTP 400)
        $xml_check = new DOMDocument();
        libxml_use_internal_errors(true);
        $xml_valid = $xml_check->loadXML($doc_xml);
        if (!$xml_valid) {
            $xml_errs = [];
            foreach (libxml_get_errors() as $err) {
                $xml_errs[] = trim($err->message) . ' (line ' . $err->line . ')';
            }
            libxml_clear_errors();
            log_message('error', 'generateProtaDocx invalid XML field=' . $field . ' errors=' . implode('; ', array_slice($xml_errs, 0, 5)));
            return false;
        }
        libxml_clear_errors();

        // 4. Tulis hasil ke berkas output DOCX
        if (!@copy($template_path, $output_docx_path)) {
            log_message('error', '[COVER-DOCX] Gagal menyalin template ke output path: ' . $output_docx_path);
            return false;
        }
        @chmod($output_docx_path, 0666);

        $out_zip = new ZipArchive();
        if ($out_zip->open($output_docx_path) !== true) {
            log_message('error', '[COVER-DOCX] Gagal membuka output DOCX untuk penulisan: ' . $output_docx_path);
            return false;
        }
        $out_zip->addFromString('word/document.xml', $doc_xml);
        $closed = $out_zip->close();
        if (!$closed) {
            log_message('error', '[COVER-DOCX] Gagal menyimpan perubahan ZipArchive pada: ' . $output_docx_path);
            return false;
        }

        return file_exists($output_docx_path) && filesize($output_docx_path) > 1000;
    }

    /**
     * Ambil daftar Master Kop Surat aktif dari tabel surat_kop.
     *
     * @return array
     */
    public function getKopSuratList()
    {
        if (!$this->db->table_exists('surat_kop')) {
            return [];
        }
        $rows = $this->db->where('status', 'Aktif')->order_by('id_kop_surat', 'ASC')->get('surat_kop')->result();
        if (empty($rows)) {
            $rows = $this->db->order_by('id_kop_surat', 'ASC')->get('surat_kop')->result();
        }
        return $rows ?: [];
    }

    /**
     * Ambil ID Kop Surat default yang paling sesuai dengan lembaga terkait.
     *
     * @param int $id_lembaga
     * @return int
     */
    public function getDefaultKopSuratId($id_lembaga = 0)
    {
        if (!$this->db->table_exists('surat_kop')) {
            return 0;
        }
        $id_lembaga = (int) $id_lembaga;
        $kop = null;
        if ($id_lembaga > 0 && $this->db->table_exists('lembaga')) {
            $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
            if ($lembaga) {
                $singkat = strtoupper(trim((string) ($lembaga->nama_lembaga_singkat ?? '')));
                $nama = strtoupper(trim((string) ($lembaga->nama_lembaga ?? '')));
                $whereSql = null;
                if (strpos($singkat, 'SMP') !== false || strpos($nama, 'SMP') !== false) {
                    $whereSql = "(nama_kop LIKE '%SMP%' OR nama_lembaga LIKE '%SMP%')";
                } elseif (strpos($singkat, 'SMA') !== false || strpos($nama, 'SMA') !== false) {
                    $whereSql = "(nama_kop LIKE '%SMA%' OR nama_lembaga LIKE '%SMA%')";
                } elseif (strpos($singkat, 'SMK') !== false || strpos($nama, 'SMK') !== false) {
                    $whereSql = "(nama_kop LIKE '%SMK%' OR nama_lembaga LIKE '%SMK%')";
                } elseif (strpos($singkat, 'PPMK') !== false || strpos($nama, 'PESANTREN') !== false || strpos($nama, 'PONDOK') !== false) {
                    $whereSql = "(nama_kop LIKE '%PESANTREN%' OR nama_lembaga LIKE '%PESANTREN%' OR nama_kop LIKE '%PONDOK%')";
                } else {
                    $whereSql = "(nama_kop LIKE '%YAYASAN%' OR nama_lembaga LIKE '%YAYASAN%')";
                }

                $kop = $this->db->where($whereSql)->where('status', 'Aktif')->order_by('id_kop_surat', 'ASC')->get('surat_kop')->row();
                if (!$kop) {
                    $kop = $this->db->where($whereSql)->order_by('id_kop_surat', 'ASC')->get('surat_kop')->row();
                }
            }
        }
        if (!$kop) {
            $list = $this->getKopSuratList();
            if (!empty($list)) {
                $kop = $list[0];
            }
        }
        return $kop ? (int) $kop->id_kop_surat : 0;
    }

    /**
     * Ambil satu data Master Kop Surat berdasarkan ID.
     *
     * @param int $id_kop_surat
     * @return object|null
     */
    public function getKopSuratById($id_kop_surat)
    {
        $id_kop_surat = (int) $id_kop_surat;
        if ($id_kop_surat <= 0 || !$this->db->table_exists('surat_kop')) {
            return null;
        }
        return $this->db->get_where('surat_kop', ['id_kop_surat' => $id_kop_surat])->row();
    }

    /**
     * Susun HTML judul naskah soal dan tabel detail ujian 6 kolom (titik dua terpisah) di bawah kop surat.
     */
    public function buildSoalHeaderHtml($item, $field, $semester)
    {
        $is_ats = (strpos((string) $field, 'sts') !== false);
        $jenis_upper = $is_ats ? 'ASESMEN TENGAH SEMESTER (ATS)' : 'ASESMEN SUMATIF AKHIR SEMESTER (ASAS)';
        $tahun_pelajaran = !empty($item->tahun_pelajaran) ? htmlspecialchars((string) $item->tahun_pelajaran, ENT_QUOTES, 'UTF-8') : '-';
        $mapel = !empty($item->nama_mapel) ? htmlspecialchars((string) $item->nama_mapel, ENT_QUOTES, 'UTF-8') : '-';
        $tingkat = !empty($item->nama_tingkat) ? htmlspecialchars((string) $item->nama_tingkat, ENT_QUOTES, 'UTF-8') : '-';
        $sem = !empty($semester) ? htmlspecialchars((string) $semester, ENT_QUOTES, 'UTF-8') : (!empty($item->semester) ? htmlspecialchars((string) $item->semester, ENT_QUOTES, 'UTF-8') : '-');

        return '<h2 style="text-align:center;">NASKAH SOAL ' . $jenis_upper . '<br>TAHUN PELAJARAN ' . $tahun_pelajaran . '</h2>'
             . '<table data-role="detail-ujian" style="width:100%; table-layout:fixed; border-collapse:collapse; border:none;">'
             . '<tr>'
             . '<td>Mata Pelajaran</td><td>:</td><td><strong>' . $mapel . '</strong></td>'
             . '<td>Hari, tanggal</td><td>:</td><td>..................................</td>'
             . '</tr>'
             . '<tr>'
             . '<td>Kelas / Semester</td><td>:</td><td>' . $tingkat . ' / ' . $sem . '</td>'
             . '<td>Waktu</td><td>:</td><td>..................................</td>'
             . '</tr>'
             . '</table>';
    }

    /**
     * Sisipkan judul & tabel detail ujian resmi di awal HTML naskah soal serta hapus duplikasi pembuka dari AI bila ada.
     */
    public function prependSoalHeaderHtml($html_content, $item, $field, $semester)
    {
        $header_html = $this->buildSoalHeaderHtml($item, $field, $semester);
        if (empty(trim((string) $html_content))) {
            return $header_html;
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?><div id="soal-wrap">' . $html_content . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        if (!$loaded) {
            return $header_html . "\n" . $html_content;
        }

        $container = $dom->getElementById('soal-wrap');
        if (!$container) {
            return $header_html . "\n" . $html_content;
        }

        // Hapus maksimal 3 blok teratas jika AI terlanjur mengulang judul ujian / tabel identitas ujian
        $checked = 0;
        $toRemove = [];
        foreach ($container->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE && trim($child->textContent) === '') {
                continue;
            }
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                break;
            }
            $tag = strtolower($child->nodeName);
            $txt = preg_replace('/\s+/', ' ', trim($child->textContent));
            $checked++;

            if (in_array($tag, ['h1', 'h2', 'h3'], true) && preg_match('/\b(naskah\s*soal|soal\s*ujian|asesmen|lembar\s*soal|ats|asas|uts|uas|pts|pas)\b/i', $txt) && !preg_match('/^([ab]|bagian|petunjuk)/i', $txt)) {
                $toRemove[] = $child;
            } elseif ($tag === 'table' && stripos($txt, 'mata pelajaran') !== false && (stripos($txt, 'waktu') !== false || stripos($txt, 'hari') !== false || stripos($txt, 'semester') !== false)) {
                $toRemove[] = $child;
            } elseif ($tag === 'p' && preg_match('/^(tahun\s*pelajaran|mata\s*pelajaran|kelas\s*\/?\s*semester|naskah\s*soal)/i', $txt) && strlen($txt) < 120) {
                $toRemove[] = $child;
            } else {
                break;
            }

            if ($checked >= 4) {
                break;
            }
        }

        foreach ($toRemove as $rm) {
            if ($rm->parentNode) {
                $rm->parentNode->removeChild($rm);
            }
        }

        $cleaned = '';
        foreach ($container->childNodes as $child) {
            $cleaned .= $dom->saveHTML($child);
        }

        return $header_html . "\n" . $cleaned;
    }

    /**
     * Siapkan metadata gambar logo kop surat (dimensi EMU proporsional & MIME) untuk disematkan ke arsip DOCX.
     */
    private function prepareKopLogoMedia($filename, $rId, $mediaNameBase, $maxWidthCm = 1.85, $maxHeightCm = 1.85)
    {
        $filename = trim((string) $filename);
        if ($filename === '') {
            return null;
        }
        $baseDir = defined('FCPATH') ? rtrim(FCPATH, '/\\') : '.';
        $fullPath = $baseDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'kop_logo' . DIRECTORY_SEPARATOR . basename($filename);
        if (!is_file($fullPath)) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
        ];
        if (!isset($mimeMap[$ext])) {
            return null;
        }

        $maxW = (int) round($maxWidthCm * 360000);
        $maxH = (int) round($maxHeightCm * 360000);
        $cx = $maxW;
        $cy = $maxH;

        $imgInfo = @getimagesize($fullPath);
        if (!empty($imgInfo[0]) && !empty($imgInfo[1])) {
            $wPx = (float) $imgInfo[0];
            $hPx = (float) $imgInfo[1];
            $scale = min($maxW / $wPx, $maxH / $hPx);
            $cx = max(180000, (int) round($wPx * $scale));
            $cy = max(180000, (int) round($hPx * $scale));
        }

        return [
            'rId'    => $rId,
            'target' => 'media/' . $mediaNameBase . '.' . $ext,
            'ext'    => $ext,
            'mime'   => $mimeMap[$ext],
            'path'   => $fullPath,
            'cx'     => $cx,
            'cy'     => $cy,
        ];
    }

    /**
     * Bangun elemen <w:drawing> gambar inline WordprocessingML untuk logo Kop Surat.
     */
    private function buildWordMLInlineImage($rId, $docPrId, $name, $cx, $cy)
    {
        $safeName = htmlspecialchars((string) $name, ENT_XML1, 'UTF-8');
        $docPrId = (int) $docPrId;
        $cx = (int) $cx;
        $cy = (int) $cy;
        return '<w:r><w:drawing>'
             . '<wp:inline distT="0" distB="0" distL="0" distR="0">'
             . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
             . '<wp:effectExtent l="0" t="0" r="0" b="0"/>'
             . '<wp:docPr id="' . $docPrId . '" name="' . $safeName . '"/>'
             . '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
             . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
             . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
             . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
             . '<pic:nvPicPr><pic:cNvPr id="0" name="' . $safeName . '"/><pic:cNvPicPr/></pic:nvPicPr>'
             . '<pic:blipFill><a:blip r:embed="' . $rId . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
             . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm>'
             . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
             . '</pic:pic>'
             . '</a:graphicData>'
             . '</a:graphic>'
             . '</wp:inline>'
             . '</w:drawing></w:r>';
    }

    /**
     * Konversi data Master Kop Surat (tabel surat_kop) menjadi blok WordML rapi lengkap dengan logo dan garis ganda.
     */
    private function buildKopSuratWordML($kop_surat, &$media_files, $orientation = 'portrait')
    {
        if (empty($kop_surat) || !is_object($kop_surat)) {
            return '';
        }

        $totalDxa = ($orientation === 'landscape') ? 14570 : 9026;
        $layout = !empty($kop_surat->layout_style) ? (string) $kop_surat->layout_style : 'center';
        $isCustomCase = (isset($kop_surat->case_style) && $kop_surat->case_style === 'custom');

        $formatCase = function ($txt) use ($isCustomCase) {
            $txt = trim((string) $txt);
            if ($txt === '') return '';
            if ($isCustomCase) return $txt;
            return function_exists('mb_strtoupper') ? mb_strtoupper($txt, 'UTF-8') : strtoupper($txt);
        };

        $toHalfPt = function ($pt, $defaultPt) {
            $v = (float) $pt;
            if ($v <= 0) $v = (float) $defaultPt;
            // Perkecil ukuran font kop surat menjadi 70% dari ukuran asli (1pt = 2 half-points)
            $scaledHalfPt = (int) round($v * 0.70 * 2);
            return (string) max(10, min(40, $scaledHalfPt));
        };

        $szNaungan  = $toHalfPt($kop_surat->font_size_naungan ?? 0, 11);
        $szNaungan2 = $toHalfPt($kop_surat->font_size_naungan_2 ?? 0, 11);
        $szLembaga  = $toHalfPt($kop_surat->font_size_lembaga ?? 0, 16);
        $szSub      = $toHalfPt($kop_surat->font_size_sub ?? 0, 12);
        $szAlamat   = $toHalfPt($kop_surat->font_size_alamat ?? 0, 9);

        $textAlign = ($layout === 'left_logo') ? 'left' : 'center';
        $mkLine = function ($txt, $sz, $bold = false, $italic = false) use ($textAlign) {
            if ($txt === '') return '';
            $rPr = '<w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>';
            if ($bold) $rPr .= '<w:b/>';
            if ($italic) $rPr .= '<w:i/>';
            $rPr .= '<w:color w:val="000000"/><w:sz w:val="' . $sz . '"/><w:szCs w:val="' . $sz . '"/></w:rPr>';
            return '<w:p><w:pPr><w:jc w:val="' . $textAlign . '"/><w:spacing w:before="0" w:after="10" w:line="210" w:lineRule="auto"/></w:pPr>'
                 . '<w:r>' . $rPr . '<w:t xml:space="preserve">' . htmlspecialchars($txt, ENT_XML1, 'UTF-8') . '</w:t></w:r></w:p>';
        };

        $textParas = '';
        $tNaungan = $formatCase($kop_surat->naungan ?? '');
        $tNaungan2 = $formatCase($kop_surat->naungan_2 ?? '');
        $tLembaga = $formatCase($kop_surat->nama_lembaga ?? '');
        $tSub = $formatCase($kop_surat->sub_nama ?? '');
        $tAlamat = trim((string) ($kop_surat->alamat ?? ''));
        $tKontak = trim((string) ($kop_surat->kontak ?? ''));

        if ($tNaungan !== '')  $textParas .= $mkLine($tNaungan, $szNaungan, true, false);
        if ($tNaungan2 !== '') $textParas .= $mkLine($tNaungan2, $szNaungan2, true, false);
        if ($tLembaga !== '')  $textParas .= $mkLine($tLembaga, $szLembaga, true, false);
        if ($tSub !== '')      $textParas .= $mkLine($tSub, $szSub, true, false);
        if ($tAlamat !== '')   $textParas .= $mkLine($tAlamat, $szAlamat, false, false);
        if ($tKontak !== '')   $textParas .= $mkLine($tKontak, $szAlamat, false, true);

        if ($textParas === '') {
            $textParas = $mkLine($formatCase($kop_surat->nama_kop ?? 'KOP SURAT'), '20', true, false);
        }

        $logoLeft = $this->prepareKopLogoMedia($kop_surat->logo ?? '', 'rId2', 'kop_logo_kiri', 1.55, 1.55);
        $logoRight = ($layout === 'double_logo' && !empty($kop_surat->logo_kanan))
            ? $this->prepareKopLogoMedia($kop_surat->logo_kanan, 'rId3', 'kop_logo_kanan', 1.55, 1.55)
            : null;

        if ($logoLeft) {
            $media_files[] = $logoLeft;
        }
        if ($logoRight) {
            $media_files[] = $logoRight;
        }

        $noBorders = '<w:tblBorders>'
                   . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/>'
                   . '<w:insideH w:val="none"/><w:insideV w:val="none"/>'
                   . '</w:tblBorders>';
        $cellNoBorder = '<w:tcBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/></w:tcBorders>';

        $kopXml = '';
        if ($layout === 'center' && $logoLeft) {
            $drawingL = $this->buildWordMLInlineImage($logoLeft['rId'], 101, 'LogoKopKiri', $logoLeft['cx'], $logoLeft['cy']);
            $kopXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="40"/></w:pPr>' . $drawingL . '</w:p>' . $textParas;
        } elseif ($logoLeft || $logoRight) {
            $logoColW = 1100;
            $tblPr = '<w:tblPr><w:tblW w:w="' . $totalDxa . '" w:type="dxa"/><w:tblLayout w:type="fixed"/>' . $noBorders
                   . '<w:tblCellMar><w:top w:w="20" w:type="dxa"/><w:left w:w="40" w:type="dxa"/><w:bottom w:w="20" w:type="dxa"/><w:right w:w="40" w:type="dxa"/></w:tblCellMar>'
                   . '</w:tblPr>';

            if ($layout === 'left_logo' && !$logoRight) {
                $w1 = $logoColW;
                $w2 = $totalDxa - $w1;
                $tblGrid = '<w:tblGrid><w:gridCol w:w="' . $w1 . '"/><w:gridCol w:w="' . $w2 . '"/></w:tblGrid>';
                $drawingL = $this->buildWordMLInlineImage($logoLeft['rId'], 101, 'LogoKopKiri', $logoLeft['cx'], $logoLeft['cy']);
                $tc1 = '<w:tc><w:tcPr><w:tcW w:w="' . $w1 . '" w:type="dxa"/>' . $cellNoBorder . '<w:vAlign w:val="center"/></w:tcPr>'
                     . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>' . $drawingL . '</w:p></w:tc>';
                $tc2 = '<w:tc><w:tcPr><w:tcW w:w="' . $w2 . '" w:type="dxa"/>' . $cellNoBorder . '<w:vAlign w:val="center"/></w:tcPr>' . $textParas . '</w:tc>';
                $kopXml = '<w:tbl>' . $tblPr . $tblGrid . '<w:tr>' . $tc1 . $tc2 . '</w:tr></w:tbl>';
            } else {
                // 3 kolom: logo kiri, teks tengah, logo kanan (atau sel penyeimbang agar teks tetap tepat di tengah halaman)
                $w1 = $logoColW;
                $w3 = $logoColW;
                $w2 = $totalDxa - $w1 - $w3;
                $tblGrid = '<w:tblGrid><w:gridCol w:w="' . $w1 . '"/><w:gridCol w:w="' . $w2 . '"/><w:gridCol w:w="' . $w3 . '"/></w:tblGrid>';

                $contentL = $logoLeft
                    ? ('<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>' . $this->buildWordMLInlineImage($logoLeft['rId'], 101, 'LogoKopKiri', $logoLeft['cx'], $logoLeft['cy']) . '</w:p>')
                    : '<w:p><w:pPr><w:spacing w:after="0"/></w:pPr></w:p>';
                $contentR = $logoRight
                    ? ('<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>' . $this->buildWordMLInlineImage($logoRight['rId'], 102, 'LogoKopKanan', $logoRight['cx'], $logoRight['cy']) . '</w:p>')
                    : '<w:p><w:pPr><w:spacing w:after="0"/></w:pPr></w:p>';

                $tc1 = '<w:tc><w:tcPr><w:tcW w:w="' . $w1 . '" w:type="dxa"/>' . $cellNoBorder . '<w:vAlign w:val="center"/></w:tcPr>' . $contentL . '</w:tc>';
                $tc2 = '<w:tc><w:tcPr><w:tcW w:w="' . $w2 . '" w:type="dxa"/>' . $cellNoBorder . '<w:vAlign w:val="center"/></w:tcPr>' . $textParas . '</w:tc>';
                $tc3 = '<w:tc><w:tcPr><w:tcW w:w="' . $w3 . '" w:type="dxa"/>' . $cellNoBorder . '<w:vAlign w:val="center"/></w:tcPr>' . $contentR . '</w:tc>';
                $kopXml = '<w:tbl>' . $tblPr . $tblGrid . '<w:tr>' . $tc1 . $tc2 . $tc3 . '</w:tr></w:tbl>';
            }
        } else {
            $kopXml = $textParas;
        }

        // Garis ganda hitam pemisah kop surat
        $kopXml .= '<w:p><w:pPr><w:pBdr><w:bottom w:val="double" w:sz="12" w:space="4" w:color="000000"/></w:pBdr><w:spacing w:before="20" w:after="140"/></w:pPr></w:p>';
        return $kopXml;
    }

    /**
     * Generate berkas DOCX murni (tanpa cover) dengan lebar kolom tabel fixed, orientasi halaman terstruktur, serta opsional Kop Surat.
     * Digunakan untuk dokumen tanpa cover seperti Kisi-kisi (Landscape) dan Naskah Soal (Portrait + Kop Surat).
     *
     * @param string $html_content Konten HTML dari AI
     * @param string $output_docx_path Path berkas DOCX keluaran
     * @param string $field Field dokumen (misal: file_kisi_sts, file_kisi_sas, file_soal_sts, file_soal_sas)
     * @param string $orientation 'landscape' atau 'portrait'
     * @param object|null $kop_surat Baris dari tabel surat_kop (opsional)
     * @return bool
     */
    public function generatePlainDocx($html_content, $output_docx_path, $field = 'file_kisi_sts', $orientation = 'landscape', $kop_surat = null)
    {
        if (!class_exists('ZipArchive')) {
            log_message('error', '[PLAIN-DOCX] Ekstensi PHP ZipArchive (php-zip) belum aktif di server.');
            return false;
        }

        $body_wordml = $this->convertHtmlToWordML($html_content, $field);
        if (empty(trim($body_wordml))) {
            return false;
        }

        $numbering_xml = $this->buildWordMLNumberingXml();
        if ($numbering_xml !== '') {
            $num_check = new DOMDocument();
            libxml_use_internal_errors(true);
            $num_valid = $num_check->loadXML($numbering_xml);
            if (!$num_valid) {
                $num_errs = [];
                foreach (libxml_get_errors() as $err) {
                    $num_errs[] = trim($err->message) . ' (line ' . $err->line . ')';
                }
                libxml_clear_errors();
                log_message('error', 'generatePlainDocx invalid numbering XML field=' . $field . ' errors=' . implode('; ', array_slice($num_errs, 0, 5)));
                return false;
            }
            libxml_clear_errors();
        }

        $media_files = [];
        $kop_wordml = '';
        if (!empty($kop_surat) && is_object($kop_surat)) {
            $kop_wordml = $this->buildKopSuratWordML($kop_surat, $media_files, $orientation);
        }
        $full_body_wordml = $kop_wordml . $body_wordml;

        $is_soal_field = in_array($field, ['file_soal_sts', 'file_soal_sas'], true);
        if ($orientation === 'landscape') {
            $sect_pr = '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="720" w:footer="720"/></w:sectPr>';
        } elseif ($is_soal_field) {
            // Margin atas sedikit lebih rapat agar kop surat resmi dan tabel detail ujian tampil proporsional
            $sect_pr = '<w:sectPr><w:pgSz w:w="11906" w:h="16838" w:orient="portrait"/><w:pgMar w:top="900" w:right="1440" w:bottom="1134" w:left="1440" w:header="720" w:footer="720"/></w:sectPr>';
        } else {
            $sect_pr = '<w:sectPr><w:pgSz w:w="11906" w:h="16838" w:orient="portrait"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="720" w:footer="720"/></w:sectPr>';
        }

        $doc_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                 . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
                 . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
                 . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
                 . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
                 . ' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
                 . '<w:body>' . $full_body_wordml . $sect_pr . '</w:body>'
                 . '</w:document>';

        $xml_check = new DOMDocument();
        libxml_use_internal_errors(true);
        $xml_valid = $xml_check->loadXML($doc_xml);
        if (!$xml_valid) {
            $xml_errs = [];
            foreach (libxml_get_errors() as $err) {
                $xml_errs[] = trim($err->message) . ' (line ' . $err->line . ')';
            }
            libxml_clear_errors();
            log_message('error', 'generatePlainDocx invalid XML field=' . $field . ' errors=' . implode('; ', array_slice($xml_errs, 0, 5)));
            return false;
        }
        libxml_clear_errors();

        $extraContentTypes = '';
        $addedExts = [];
        $extraDocRels = '';
        if ($numbering_xml !== '') {
            $extraContentTypes .= '<Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>';
            $extraDocRels .= '<Relationship Id="rIdNum" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/numbering" Target="numbering.xml"/>';
        }
        foreach ($media_files as $mf) {
            if (!isset($addedExts[$mf['ext']])) {
                $extraContentTypes .= '<Default Extension="' . $mf['ext'] . '" ContentType="' . $mf['mime'] . '"/>';
                $addedExts[$mf['ext']] = true;
            }
            $extraDocRels .= '<Relationship Id="' . $mf['rId'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . $mf['target'] . '"/>';
        }

        $content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                       . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                       . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                       . '<Default Extension="xml" ContentType="application/xml"/>'
                       . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                       . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
                       . $extraContentTypes
                       . '</Types>';

        $root_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                   . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                   . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
                   . '</Relationships>';

        $doc_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                  . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                  . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                  . $extraDocRels
                  . '</Relationships>';

        $styles_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
                    . '<w:docDefaults><w:rPrDefault><w:rPr>'
                    . '<w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
                    . '<w:sz w:val="22"/><w:szCs w:val="22"/>'
                    . '</w:rPr></w:rPrDefault></w:docDefaults>'
                    . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
                    . '<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/></w:style>'
                    . '</w:styles>';

        $zip = new ZipArchive();
        if ($zip->open($output_docx_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            log_message('error', '[PLAIN-DOCX] Gagal membuat output DOCX: ' . $output_docx_path);
            return false;
        }
        $zip->addFromString('[Content_Types].xml', $content_types);
        $zip->addFromString('_rels/.rels', $root_rels);
        $zip->addFromString('word/_rels/document.xml.rels', $doc_rels);
        $zip->addFromString('word/styles.xml', $styles_xml);
        if ($numbering_xml !== '') {
            $zip->addFromString('word/numbering.xml', $numbering_xml);
        }
        $zip->addFromString('word/document.xml', $doc_xml);
        foreach ($media_files as $mf) {
            if (!empty($mf['path']) && is_file($mf['path'])) {
                $zip->addFile($mf['path'], 'word/' . $mf['target']);
            }
        }
        $closed = $zip->close();
        if (!$closed) {
            log_message('error', '[PLAIN-DOCX] Gagal menyimpan arsip DOCX: ' . $output_docx_path);
            return false;
        }
        @chmod($output_docx_path, 0666);

        return file_exists($output_docx_path) && filesize($output_docx_path) > 500;
    }

    /**
     * Alokasikan ID instance numbering unik untuk OOXML word/numbering.xml.
     */
    private function allocateWordMLNumId($abstractNumId = 0)
    {
        $numId = $this->wordml_next_num_id++;
        $this->wordml_num_instances[] = [
            'numId'         => $numId,
            'abstractNumId' => (int) $abstractNumId,
        ];
        return $numId;
    }

    /**
     * Bangun XML word/numbering.xml OOXML dengan abstractNum soal (1., 2.) dan opsi PG (A., B., C.).
     */
    private function buildWordMLNumberingXml()
    {
        if (empty($this->wordml_num_instances)) {
            return '';
        }

        $abs0 = '<w:abstractNum w:abstractNumId="0">'
              . '<w:multiLevelType w:val="singleLevel"/>'
              . '<w:lvl w:ilvl="0">'
              . '<w:start w:val="1"/>'
              . '<w:numFmt w:val="decimal"/>'
              . '<w:lvlText w:val="%1."/>'
              . '<w:lvlJc w:val="left"/>'
              . '<w:pPr><w:tabs><w:tab w:val="num" w:pos="450"/></w:tabs><w:ind w:left="450" w:hanging="450"/></w:pPr>'
              . '<w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr>'
              . '</w:lvl>'
              . '</w:abstractNum>';

        $abs1 = '<w:abstractNum w:abstractNumId="1">'
              . '<w:multiLevelType w:val="singleLevel"/>'
              . '<w:lvl w:ilvl="0">'
              . '<w:start w:val="1"/>'
              . '<w:numFmt w:val="upperLetter"/>'
              . '<w:lvlText w:val="%1."/>'
              . '<w:lvlJc w:val="left"/>'
              . '<w:pPr><w:tabs><w:tab w:val="num" w:pos="810"/></w:tabs><w:ind w:left="810" w:hanging="360"/></w:pPr>'
              . '<w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr>'
              . '</w:lvl>'
              . '</w:abstractNum>';

        $numsXml = '';
        foreach ($this->wordml_num_instances as $inst) {
            $nId = (int) $inst['numId'];
            $aId = (int) $inst['abstractNumId'];
            $numsXml .= '<w:num w:numId="' . $nId . '">'
                      . '<w:abstractNumId w:val="' . $aId . '"/>'
                      . '<w:lvlOverride w:ilvl="0"><w:startOverride w:val="1"/></w:lvlOverride>'
                      . '</w:num>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
             . $abs0 . $abs1 . $numsXml
             . '</w:numbering>';
    }

    /**
     * Konversi potongan HTML sederhana ke OpenXML WordprocessingML.
     *
     * @param string $html
     * @return string
     */
    public function convertHtmlToWordML($html, $field = 'file_prota')
    {
        if (empty(trim($html))) return '';

        $isFullLandscape = in_array($field, ['file_promes', 'file_kisi_sts', 'file_kisi_sas'], true);
        $this->wordml_field = $field;
        $this->wordml_in_section_f = false;
        $this->wordml_is_landscape = $isFullLandscape;
        $this->wordml_num_instances = [];
        $this->wordml_next_num_id = 1;
        $this->wordml_soal_p_num_id = 0;
        $this->wordml_soal_opt_num_id = 0;
        $this->wordml_soal_kunci_broken = false;

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xml = '';
        $container = $dom->getElementsByTagName('div')->item(0);
        if (!$container) return '';

        foreach ($container->childNodes as $node) {
            $xml .= $this->renderWordMLNode($node);
        }

        if ($this->wordml_is_landscape && !$isFullLandscape) {
            $xml .= $this->buildWordMLSectionBreak('landscape');
            $this->wordml_is_landscape = false;
        }
        return $xml;
    }

    /**
     * Bangun paragraf section break WordML (untuk transisi portrait <-> landscape).
     */
    private function buildWordMLSectionBreak($prevOrientation = 'portrait')
    {
        if ($prevOrientation === 'landscape') {
            return '<w:p><w:pPr><w:sectPr><w:type w:val="nextPage"/><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="720" w:footer="720"/></w:sectPr></w:pPr></w:p>';
        }
        return '<w:p><w:pPr><w:sectPr><w:type w:val="nextPage"/><w:pgSz w:w="11906" w:h="16838" w:orient="portrait"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="720" w:footer="720"/></w:sectPr></w:pPr></w:p>';
    }

    /**
     * Render sebuah DOMNode HTML ke string OpenXML WordprocessingML.
     */
    private function renderWordMLNode($node)
    {
        $isCpAtp = ($this->wordml_field === 'file_cp_atp');
        $isKisiDoc = in_array($this->wordml_field, ['file_kisi_sts', 'file_kisi_sas'], true);
        $isSoalDoc = in_array($this->wordml_field, ['file_soal_sts', 'file_soal_sas'], true);
        $isModernDoc = in_array($this->wordml_field, ['file_cp_atp', 'file_promes', 'file_kktp', 'file_remedial', 'file_modul_ajar'], true);

        if ($node->nodeType === XML_TEXT_NODE) {
            $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', trim($node->textContent));
            if ($text === '') return '';
            $jcXml = $isModernDoc ? '<w:jc w:val="both"/><w:spacing w:after="120" w:line="260" w:lineRule="auto"/>' : '<w:spacing w:after="100"/>';
            return '<w:p><w:pPr>' . $jcXml . '</w:pPr><w:r><w:rPr><w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr><w:t xml:space="preserve">' . htmlspecialchars($text, ENT_XML1, 'UTF-8') . '</w:t></w:r></w:p>';
        }

        $tag = strtolower($node->nodeName);

        if (in_array($tag, ['section', 'article', 'main', 'body', 'header', 'footer'])) {
            $inner = '';
            foreach ($node->childNodes as $child) {
                $inner .= $this->renderWordMLNode($child);
            }
            return $inner;
        }

        if (in_array($tag, ['h1', 'h2', 'h3', 'h4'])) {
            $prefixBreak = '';
            $hText = trim($node->textContent);
            if ($this->wordml_field === 'file_cp_atp') {
                // Bagian C, D, dan E masing-masing dimulai di halaman landscape tersendiri
                if (preg_match('/^[CDE]\.\s*/i', $hText)) {
                    $prefixBreak = $this->buildWordMLSectionBreak($this->wordml_is_landscape ? 'landscape' : 'portrait');
                    $this->wordml_is_landscape = true;
                    $this->wordml_in_section_f = false;
                } elseif ((preg_match('/^F\.\s*/i', $hText) || stripos($hText, 'pengesahan') !== false || stripos($hText, 'tanda tangan') !== false) && $this->wordml_is_landscape) {
                    // Bagian F dan Lembar Pengesahan kembali ke orientasi portrait
                    $prefixBreak = $this->buildWordMLSectionBreak('landscape');
                    $this->wordml_is_landscape = false;
                }

                if (preg_match('/^F\.\s*/i', $hText) || stripos($hText, 'profil pelajar') !== false || stripos($hText, 'glosarium') !== false || stripos($hText, 'sumber pembelajaran') !== false) {
                    $this->wordml_in_section_f = true;
                } elseif (preg_match('/^[A-E]\.\s*/i', $hText)) {
                    $this->wordml_in_section_f = false;
                }
            } elseif ($this->wordml_field === 'file_kktp') {
                // Bagian C (Tabel KKTP) di halaman landscape tersendiri; Bagian D & Pengesahan kembali ke portrait
                if (preg_match('/^C\.\s*/i', $hText)) {
                    $prefixBreak = $this->buildWordMLSectionBreak($this->wordml_is_landscape ? 'landscape' : 'portrait');
                    $this->wordml_is_landscape = true;
                    $this->wordml_in_section_f = false;
                } elseif ((preg_match('/^D\.\s*/i', $hText) || stripos($hText, 'pengesahan') !== false || stripos($hText, 'tanda tangan') !== false) && $this->wordml_is_landscape) {
                    $prefixBreak = $this->buildWordMLSectionBreak('landscape');
                    $this->wordml_is_landscape = false;
                }

                if (preg_match('/^D\.\s*/i', $hText)) {
                    $this->wordml_in_section_f = true;
                } elseif (preg_match('/^[A-C]\.\s*/i', $hText)) {
                    $this->wordml_in_section_f = false;
                }
            } elseif ($this->wordml_field === 'file_remedial') {
                // Bagian B (Remedial) & Bagian C (Pengayaan) di halaman landscape tersendiri; Bagian D kembali portrait
                if (preg_match('/^[BC]\.\s*/i', $hText)) {
                    $prefixBreak = $this->buildWordMLSectionBreak($this->wordml_is_landscape ? 'landscape' : 'portrait');
                    $this->wordml_is_landscape = true;
                    $this->wordml_in_section_f = false;
                } elseif ((preg_match('/^D\.\s*/i', $hText) || stripos($hText, 'pengesahan') !== false || stripos($hText, 'tanda tangan') !== false) && $this->wordml_is_landscape) {
                    $prefixBreak = $this->buildWordMLSectionBreak('landscape');
                    $this->wordml_is_landscape = false;
                }

                if (preg_match('/^D\.\s*/i', $hText)) {
                    $this->wordml_in_section_f = true;
                } elseif (preg_match('/^[A-C]\.\s*/i', $hText)) {
                    $this->wordml_in_section_f = false;
                }
            } elseif ($this->wordml_field === 'file_promes') {
                if (preg_match('/^B\.\s*/i', $hText)) {
                    // Poin B Promes (Keterangan & Rekap Minggu Efektif + Pengesahan) dimulai di halaman tersendiri
                    $prefixBreak = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                    $this->wordml_in_section_f = true;
                } elseif (preg_match('/^A\.\s*/i', $hText)) {
                    $this->wordml_in_section_f = false;
                }
            }

            $align = ($isModernDoc && !$isKisiDoc) ? 'left' : 'center';
            $sz = '28';
            $color = '10403B';
            if ($tag === 'h1') { $sz = '32'; }
            elseif ($tag === 'h2') { $sz = '28'; }
            elseif ($tag === 'h3') { $sz = '24'; $color = '22736B'; $align = 'left'; }
            elseif ($tag === 'h4') { $sz = '22'; $color = ($isModernDoc && $this->wordml_in_section_f) ? '10403B' : '333333'; $align = 'left'; }

            if ($isSoalDoc) {
                $this->wordml_soal_p_num_id = 0;
                $this->wordml_soal_opt_num_id = 0;
                if (!$this->wordml_soal_kunci_broken && preg_match('/kunci\s*jawaban|pedoman\s*penskoran|rubrik\s*penilaian/i', $hText)) {
                    // Kunci Jawaban & Pedoman Penskoran selalu ditempatkan pada halaman tersendiri
                    $prefixBreak = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                    $this->wordml_soal_kunci_broken = true;
                }
                $color = '000000';
                if ($tag === 'h1' || $tag === 'h2') {
                    $sz = '24';
                    $align = 'center';
                } else {
                    $sz = '22';
                    $align = 'left';
                }
            }

            $style = $node->hasAttributes() && $node->getAttribute('style') ? $node->getAttribute('style') : '';
            if (preg_match('/text-align\s*:\s*left/i', $style)) $align = 'left';
            elseif (preg_match('/text-align\s*:\s*center/i', $style)) $align = ($isModernDoc && !$isKisiDoc) ? 'left' : 'center';
            elseif (preg_match('/text-align\s*:\s*right/i', $style)) $align = 'right';

            if ($isSoalDoc) {
                $spacingXml = ($tag === 'h1' || $tag === 'h2')
                    ? '<w:spacing w:before="80" w:after="120" w:line="240" w:lineRule="auto"/>'
                    : '<w:spacing w:before="160" w:after="80" w:line="240" w:lineRule="auto"/>';
            } else {
                $spacingXml = ($tag === 'h4' && $isModernDoc && $this->wordml_in_section_f)
                    ? '<w:spacing w:before="180" w:after="80"/>'
                    : ($isModernDoc ? '<w:spacing w:before="280" w:after="140"/>' : '<w:spacing w:before="200" w:after="120"/>');
            }
            $runs = $this->renderInlineToWordML($node, ['b' => true, 'sz' => $sz, 'color' => $color]);
            return $prefixBreak . '<w:p><w:pPr><w:jc w:val="' . $align . '"/>' . $spacingXml . '</w:pPr>' . $runs . '</w:p>';
        }

        if (in_array($tag, ['p', 'div'])) {
            if ($tag === 'div') {
                $hasBlockChild = false;
                foreach ($node->childNodes as $ch) {
                    if ($ch->nodeType === XML_ELEMENT_NODE && in_array(strtolower($ch->nodeName), ['h1', 'h2', 'h3', 'h4', 'p', 'div', 'table', 'ul', 'ol', 'section', 'article', 'main'])) {
                        $hasBlockChild = true;
                        break;
                    }
                }
                if ($hasBlockChild) {
                    $inner = '';
                    foreach ($node->childNodes as $ch) {
                        $inner .= $this->renderWordMLNode($ch);
                    }
                    return $inner;
                }
            }
            $align = $isModernDoc ? 'both' : 'left';
            $style = $node->hasAttributes() && $node->getAttribute('style') ? $node->getAttribute('style') : '';
            if (preg_match('/text-align\s*:\s*center/i', $style)) $align = 'center';
            elseif (preg_match('/text-align\s*:\s*right/i', $style)) $align = 'right';
            elseif (preg_match('/text-align\s*:\s*justify/i', $style)) $align = 'both';
            elseif (preg_match('/text-align\s*:\s*left/i', $style)) $align = $isModernDoc ? 'both' : 'left';

            if ($isSoalDoc) {
                $rawPText = trim((string) $node->textContent);
                if ($rawPText === '') return '';

                $prefixBreak = '';
                if (!$this->wordml_soal_kunci_broken && strlen($rawPText) <= 95 && preg_match('/^(?:[A-Z]\.\s*)?(?:kunci\s*jawaban|pedoman\s*penskoran|rubrik\s*penilaian)/i', $rawPText)) {
                    $prefixBreak = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
                    $this->wordml_soal_kunci_broken = true;
                    $this->wordml_soal_p_num_id = 0;
                    $this->wordml_soal_opt_num_id = 0;
                }

                // Jika AI menulis butir soal / opsi sebagai <p>1. ...</p> atau <p>A. ...</p>, ubah menjadi native Word numbering
                if (preg_match('/^[A-E][\.\)]\s+/u', $rawPText)) {
                    if ($this->wordml_soal_opt_num_id <= 0) {
                        $this->wordml_soal_opt_num_id = $this->allocateWordMLNumId(1);
                    }
                    $this->stripLeadingListMarker($node, '/^\s*[A-E][\.\)]\s+/u');
                    $runs = $this->renderInlineToWordML($node, ['sz' => '22', 'color' => '222222']);
                    if (empty(trim($runs))) return '';
                    return $prefixBreak . '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="' . $this->wordml_soal_opt_num_id . '"/></w:numPr><w:spacing w:after="35" w:line="240" w:lineRule="auto"/><w:jc w:val="left"/></w:pPr>' . $runs . '</w:p>';
                }
                if (preg_match('/^\d+[\.\)]\s+/u', $rawPText)) {
                    if ($this->wordml_soal_p_num_id <= 0) {
                        $this->wordml_soal_p_num_id = $this->allocateWordMLNumId(0);
                    }
                    $this->wordml_soal_opt_num_id = 0;
                    $this->stripLeadingListMarker($node, '/^\s*\d+[\.\)]\s+/u');
                    $runs = $this->renderInlineToWordML($node, ['sz' => '22', 'color' => '222222']);
                    if (empty(trim($runs))) return '';
                    return $prefixBreak . '<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="' . $this->wordml_soal_p_num_id . '"/></w:numPr><w:spacing w:before="80" w:after="40" w:line="240" w:lineRule="auto"/><w:jc w:val="both"/></w:pPr>' . $runs . '</w:p>';
                }

                $this->wordml_soal_opt_num_id = 0;
                $runs = $this->renderInlineToWordML($node, ['sz' => '22', 'color' => '222222']);
                if (empty(trim($runs))) return '';
                return $prefixBreak . '<w:p><w:pPr><w:jc w:val="' . $align . '"/><w:spacing w:after="80" w:line="240" w:lineRule="auto"/></w:pPr>' . $runs . '</w:p>';
            }

            if ($this->wordml_field === 'file_modul_ajar') {
                $rawModText = trim((string) $node->textContent);
                if ($rawModText !== '' && preg_match('/^\s*(\d+[\.\)]|[a-z][\.\)]|[•●○▪\-])\s+/u', $rawModText, $mMod) && !preg_match('/^\s*(?:I|II|III|IV|V|VI|VII|VIII|IX|X)[\.\s]/', $rawModText)) {
                    $markerTxt = trim($mMod[1]);
                    if ($markerTxt === '-' || $markerTxt === '●' || $markerTxt === '○' || $markerTxt === '▪') {
                        $markerTxt = '•';
                    }
                    $this->stripLeadingListMarker($node, '/^\s*(?:\d+[\.\)]|[a-z][\.\)]|[•●○▪\-])\s+/u');
                    $runs = $this->renderInlineToWordML($node, ['sz' => '22', 'color' => '222222']);
                    if (!empty(trim($runs))) {
                        $bulletRPr = '<w:b/><w:sz w:val="22"/><w:szCs w:val="22"/><w:color w:val="222222"/>';
                        return '<w:p><w:pPr><w:tabs><w:tab w:val="left" w:pos="540"/></w:tabs><w:spacing w:after="70" w:line="250" w:lineRule="auto"/><w:ind w:left="540" w:hanging="320"/><w:jc w:val="' . $align . '"/></w:pPr>'
                             . '<w:r><w:rPr>' . $bulletRPr . '</w:rPr><w:t>' . htmlspecialchars($markerTxt, ENT_XML1, 'UTF-8') . '</w:t></w:r>'
                             . '<w:r><w:tab/></w:r>' . $runs . '</w:p>';
                    }
                }
            }

            $runs = $this->renderInlineToWordML($node, ['sz' => '22', 'color' => '222222']);
            if (empty(trim($runs))) return '';
            $pSpacing = $isModernDoc ? '<w:spacing w:after="120" w:line="260" w:lineRule="auto"/>' : '<w:spacing w:after="100" w:line="240" w:lineRule="auto"/>';
            return '<w:p><w:pPr><w:jc w:val="' . $align . '"/>' . $pSpacing . '</w:pPr>' . $runs . '</w:p>';
        }

        if ($tag === 'table') {
            $style = $node->hasAttributes() && $node->getAttribute('style') ? $node->getAttribute('style') : '';
            $borderAttr = $node->hasAttributes() && $node->getAttribute('border') ? $node->getAttribute('border') : '';
            $hasBorders = ($borderAttr !== '0' && strpos($style, 'border: none') === false && strpos($style, 'border:none') === false);

            // Lebar area cetak A4 template: Portrait 9026 dxa, Landscape 14570 dxa (16838 - 1134 - 1134)
            $tableTotalDxa = $this->wordml_is_landscape ? 14570 : 9026;

            // Kumpulkan semua baris & sel terlebih dahulu agar tblGrid dan vMerge dapat dibangun akurat untuk Google Docs & Word
            $parsedRows = [];
            $maxCols = 0;
            $isIdentitasTable = false;
            $isTandaTanganTable = false;
            $isDistribusiProtaTable = false;
            $activeRowspans = [];

            foreach ($node->getElementsByTagName('tr') as $tr) {
                $rowCells = [];
                $colCursorCheck = 0;
                $newActiveRowspans = [];
                foreach ($activeRowspans as $k => $rem) {
                    if ($rem > 1) {
                        $newActiveRowspans[$k] = $rem - 1;
                    }
                }

                foreach ($tr->childNodes as $child) {
                    if ($child->nodeType === XML_ELEMENT_NODE) {
                        $n = strtolower($child->nodeName);
                        if ($n === 'td' || $n === 'th') {
                            while (isset($activeRowspans[$colCursorCheck]) && $activeRowspans[$colCursorCheck] > 0) {
                                $colCursorCheck++;
                            }
                            $cs = ($child->hasAttributes() && $child->getAttribute('colspan')) ? max(1, (int)$child->getAttribute('colspan')) : 1;
                            $rs = ($child->hasAttributes() && $child->getAttribute('rowspan')) ? max(1, (int)$child->getAttribute('rowspan')) : 1;
                            $rowCells[] = ['node' => $child, 'colspan' => $cs, 'rowspan' => $rs];
                            if ($rs > 1) {
                                for ($k = 0; $k < $cs; $k++) {
                                    $newActiveRowspans[$colCursorCheck + $k] = $rs - 1;
                                }
                            }
                            $colCursorCheck += $cs;
                        }
                    }
                }
                $activeRowspans = $newActiveRowspans;
                if (empty($rowCells)) {
                    continue;
                }
                if ($colCursorCheck > $maxCols) {
                    $maxCols = $colCursorCheck;
                }
                if (count($rowCells) === 3 && trim($rowCells[1]['node']->textContent) === ':') {
                    $isIdentitasTable = true;
                }
                if (count($rowCells) === 2 && !$hasBorders) {
                    $isTandaTanganTable = true;
                }
                if (count($rowCells) === 5 && $hasBorders) {
                    $h0 = strtolower(trim($rowCells[0]['node']->textContent));
                    $h4 = strtolower(trim($rowCells[4]['node']->textContent));
                    if ($h0 === 'no' && strpos($h4, 'semester') !== false) {
                        $isDistribusiProtaTable = true;
                    }
                }
                $parsedRows[] = $rowCells;
            }

            if (empty($parsedRows) || $maxCols <= 0) {
                return '';
            }

            // Fallback tabel 5 kolom PROTA hanya jika memang sedang merender file_prota
            if ($this->wordml_field === 'file_prota' && $maxCols === 5 && $hasBorders && !$isDistribusiProtaTable) {
                $isDistribusiProtaTable = true;
            }

            $isPromesMatrix = ($this->wordml_field === 'file_promes' && $hasBorders && $maxCols >= 10);
            $isKisiTable = ($isKisiDoc && $hasBorders && ($maxCols === 9 || $maxCols === 10));
            $dataRole = $node->hasAttributes() ? (string) $node->getAttribute('data-role') : '';
            $isDetailUjianTable = ($maxCols === 6 && !$hasBorders && (
                $dataRole === 'detail-ujian' ||
                (count($parsedRows[0]) === 6 && trim($parsedRows[0][1]['node']->textContent) === ':' && trim($parsedRows[0][4]['node']->textContent) === ':')
            ));

            // Baca teks header baris pertama jika jumlah kolom cocok
            $headerTexts = [];
            if (count($parsedRows[0]) === $maxCols) {
                foreach ($parsedRows[0] as $rc) {
                    $headerTexts[] = strtolower(trim(preg_replace('/\s+/', ' ', $rc['node']->textContent)));
                }
            }

            $centeredCols = [];
            $tightCols = [];
            $gridCols = [];

            if ($isDetailUjianTable && $maxCols === 6) {
                // Tabel Detail Ujian 6 kolom Portrait (total 9026 dxa): Mapel | : | Nilai | Hari/Waktu | : | Nilai
                $gridCols = [1750, 180, 2750, 1500, 180, 2666];
            } elseif ($isIdentitasTable && $maxCols === 3) {
                // Identitas adaptif portrait vs landscape: label ramping, titik dua rata kanan, nilai lebar
                if ($this->wordml_field === 'file_modul_ajar' && !$this->wordml_is_landscape) {
                    $gridCols = [2350, 180, 6496];
                } else {
                    $gridCols = $this->wordml_is_landscape ? [2477, 220, 11873] : [1895, 180, 6951];
                }
            } elseif ($isTandaTanganTable && $maxCols === 2) {
                // Tanda Tangan adaptif portrait (62%|38%) vs landscape (65%|35%) agar tanggal sejajar 1 baris
                $gridCols = $this->wordml_is_landscape ? [9470, 5100] : [5596, 3430];
            } elseif ($isKisiTable) {
                if ($maxCols === 9) {
                    // Kisi-kisi 9 kolom Landscape (14570 dxa): No(3%), TP(20%), Materi(15%), Kelas(8%), Indikator(23%), Dimensi(10%), Bentuk(9%), No.Soal(8%), Skor(4%)
                    $gridCols = [437, 2914, 2186, 1166, 3351, 1457, 1311, 1166, 582];
                    $centeredCols = [0, 3, 5, 6, 7, 8];
                    $tightCols = [0 => 15, 8 => 15];
                } else {
                    // Fallback Kisi-kisi 10 kolom Landscape (14570 dxa) jika Level Kognitif & Dimensi terpisah
                    $gridCols = [437, 2650, 2000, 1050, 3050, 1250, 1250, 1200, 1100, 583];
                    $centeredCols = [0, 3, 5, 6, 7, 8, 9];
                    $tightCols = [0 => 15, 9 => 15];
                }
            } elseif ($isDistribusiProtaTable && $maxCols === 5) {
                // Distribusi Alokasi Waktu PROTA: No (4%), Elemen (31%), CP (51%), Alokasi Waktu (7%), Semester (7%)
                $gridCols = [361, 2798, 4603, 632, 632];
                $centeredCols = [0, 3, 4];
                $tightCols = [0 => 20, 3 => 30, 4 => 30];
            } elseif ($isPromesMatrix) {
                // Matriks PROMES landscape: No (400), Elemen/Bab (2000), TP (3570+sisa), JP (560), sisanya dibagi rata per minggu
                $weekCount = max(1, $maxCols - 4);
                $fixedMeta = 400 + 2000 + 3570 + 560;
                $remWeeks = max($weekCount * 220, $tableTotalDxa - $fixedMeta);
                $weekW = (int)floor($remWeeks / $weekCount);
                $leftover = $tableTotalDxa - ($fixedMeta + ($weekW * $weekCount));
                $gridCols = [400, 2000, 3570 + $leftover, 560];
                $centeredCols = [0, 3];
                $tightCols = [0 => 15, 3 => 15];
                for ($wc = 4; $wc < $maxCols; $wc++) {
                    $gridCols[] = $weekW;
                    $centeredCols[] = $wc;
                    $tightCols[$wc] = 10;
                }
            } else {
                $matchedSpecialCpAtp = false;

                if (!empty($headerTexts) && $hasBorders) {
                    $joinedHeaders = implode(' ', $headerTexts);
                    $hasElemen = (strpos($joinedHeaders, 'elemen') !== false);
                    $hasTujuan = (strpos($joinedHeaders, 'tujuan') !== false || strpos($joinedHeaders, 'rumusan') !== false || preg_match('/\btp\b/', $joinedHeaders));
                    $hasKegiatanOrAsesmen = (strpos($joinedHeaders, 'kegiatan') !== false || strpos($joinedHeaders, 'asesmen') !== false);
                    $hasCapaian = (strpos($joinedHeaders, 'capaian') !== false || strpos($joinedHeaders, 'deskripsi') !== false);
                    $hasNo = ($headerTexts[0] === 'no' || $headerTexts[0] === 'no.');
                    $hasAlokasi = (strpos($joinedHeaders, 'alokasi') !== false || preg_match('/\bjp\b/', $joinedHeaders) || strpos($joinedHeaders, 'waktu') !== false);

                    // Bagian B: CP Fase & Elemen Terkait (2 atau 3 kolom)
                    if ($hasElemen && $hasCapaian && !$hasTujuan && !$hasKegiatanOrAsesmen && ($maxCols === 2 || $maxCols === 3)) {
                        if ($maxCols === 2) {
                            $gridCols = [2166, 6860]; // 24% | 76%
                        } else {
                            $gridCols = [361, 1986, 6679]; // 4% | 22% | 74%
                            $centeredCols = [0];
                            $tightCols = [0 => 20];
                        }
                        $matchedSpecialCpAtp = true;
                    }
                    // Bagian C: Tujuan Pembelajaran (No kecil, Elemen tetap, Lingkup Materi diperbesar sedikit, Rumusan TP diperbesar)
                    elseif ($hasElemen && $hasTujuan && !$hasKegiatanOrAsesmen && ($maxCols === 4 || $maxCols === 5)) {
                        if ($this->wordml_is_landscape) {
                            if ($maxCols === 5) {
                                $gridCols = [480, 2185, 3351, 3205, 5349]; // total 14570 dxa
                            } else {
                                $gridCols = [480, 2623, 4371, 7096]; // total 14570 dxa
                            }
                        } else {
                            if ($maxCols === 5) {
                                $gridCols = [361, 1354, 2076, 1986, 3249]; // 4% | 15% | 23% | 22% | 36%
                            } else {
                                $gridCols = [361, 1625, 2708, 4332]; // 4% | 18% | 30% | 48%
                            }
                        }
                        $centeredCols = [0];
                        $tightCols = [0 => 20];
                        $matchedSpecialCpAtp = true;
                    }
                    // Tabel ber-header No / Alokasi / JP (ATP, Distribusi JP, KKTP, Program Remedial & Pengayaan)
                    elseif ($hasNo || $hasAlokasi) {
                        $fixedWidths = [];
                        $flexWeights = [];
                        $fixedSum = 0;
                        $noW = $this->wordml_is_landscape ? 480 : 390;
                        $alokW = $this->wordml_is_landscape ? 850 : 620;
                        $semW = $this->wordml_is_landscape ? 950 : 620;
                        $scoreW = $this->wordml_is_landscape ? 850 : 620;
                        $ketW = $this->wordml_is_landscape ? 1100 : 800;
                        $alokPad = $this->wordml_is_landscape ? 25 : 20;

                        foreach ($headerTexts as $idx => $ht) {
                            if ($ht === 'no' || $ht === 'no.') {
                                $fixedWidths[$idx] = $noW; // pas 3 karakter
                                $centeredCols[] = $idx;
                                $tightCols[$idx] = 20;
                                $fixedSum += $noW;
                            } elseif (strpos($ht, 'alokasi') !== false || preg_match('/\bjp\b/', $ht) || strpos($ht, 'waktu') !== false) {
                                $fixedWidths[$idx] = $alokW; // Alokasi Waktu / JP diperkecil
                                $centeredCols[] = $idx;
                                $tightCols[$idx] = $alokPad;
                                $fixedSum += $alokW;
                            } elseif (strpos($ht, 'semester') !== false) {
                                $fixedWidths[$idx] = $semW;
                                $centeredCols[] = $idx;
                                $tightCols[$idx] = $alokPad;
                                $fixedSum += $semW;
                            } elseif (strpos($ht, 'nilai sebelum') !== false || strpos($ht, 'nilai sesudah') !== false || strpos($ht, 'nilai awal') !== false || strpos($ht, 'nilai akhir') !== false || preg_match('/\bskor\b/', $ht)) {
                                $fixedWidths[$idx] = $scoreW;
                                $centeredCols[] = $idx;
                                $tightCols[$idx] = 20;
                                $fixedSum += $scoreW;
                            } elseif (strpos($ht, 'keterangan') !== false || strpos($ht, 'status') !== false || preg_match('/\btuntas\b/', $ht)) {
                                $fixedWidths[$idx] = $ketW;
                                $centeredCols[] = $idx;
                                $tightCols[$idx] = 25;
                                $fixedSum += $ketW;
                            } else {
                                if (strpos($ht, 'indikator') !== false || strpos($ht, 'tindak lanjut') !== false || strpos($ht, 'bimbingan') !== false || strpos($ht, 'pengayaan') !== false || strpos($ht, 'rumusan') !== false || strpos($ht, 'tujuan') !== false || preg_match('/\btp\b/', $ht) || strpos($ht, 'kegiatan') !== false || strpos($ht, 'deskripsi') !== false || strpos($ht, 'capaian') !== false) {
                                    $flexWeights[$idx] = 1.35;
                                } elseif (strpos($ht, 'interval') !== false || strpos($ht, 'kategori') !== false || strpos($ht, 'predikat') !== false || strpos($ht, 'elemen') !== false) {
                                    $flexWeights[$idx] = 0.85;
                                } else {
                                    $flexWeights[$idx] = 1.0;
                                }
                            }
                        }

                        $remainingDxa = max(400, $tableTotalDxa - $fixedSum);
                        $weightSum = array_sum($flexWeights);
                        $flexIndices = array_keys($flexWeights);
                        $lastFlexIdx = !empty($flexIndices) ? end($flexIndices) : null;
                        $flexAcc = 0;

                        for ($c = 0; $c < $maxCols; $c++) {
                            if (isset($fixedWidths[$c])) {
                                $gridCols[$c] = $fixedWidths[$c];
                            } else {
                                if ($c === $lastFlexIdx) {
                                    $gridCols[$c] = max(300, $remainingDxa - $flexAcc);
                                } else {
                                    $w = ($weightSum > 0) ? (int)round(($flexWeights[$c] / $weightSum) * $remainingDxa) : (int)floor($remainingDxa / max(1, count($flexIndices)));
                                    $gridCols[$c] = max(300, $w);
                                    $flexAcc += $gridCols[$c];
                                }
                            }
                        }
                        $matchedSpecialCpAtp = true;
                    }
                }

                if (!$matchedSpecialCpAtp) {
                    // Deteksi lebar % dari baris pertama yang penuh, atau bagi rata
                    $pcts = [];
                    foreach ($parsedRows as $rCells) {
                        if (count($rCells) === $maxCols) {
                            foreach ($rCells as $idx => $rc) {
                                $cNode = $rc['node'];
                                $csStyle = $cNode->hasAttributes() && $cNode->getAttribute('style') ? $cNode->getAttribute('style') : '';
                                $wPct = 0;
                                if ($cNode->hasAttributes() && $cNode->getAttribute('width') && strpos($cNode->getAttribute('width'), '%') !== false) {
                                    $wPct = (float)str_replace('%', '', $cNode->getAttribute('width'));
                                } elseif (preg_match('/width\s*:\s*(\d+(?:\.\d+)?)\s*%/i', $csStyle, $wm)) {
                                    $wPct = (float)$wm[1];
                                }
                                if ($wPct > 0) {
                                    $pcts[$idx] = $wPct;
                                }
                            }
                            break;
                        }
                    }
                    if (count($pcts) === $maxCols && array_sum($pcts) > 0) {
                        $sumPct = array_sum($pcts);
                        $acc = 0;
                        for ($c = 0; $c < $maxCols; $c++) {
                            if ($c === $maxCols - 1) {
                                $gridCols[$c] = max(200, $tableTotalDxa - $acc);
                            } else {
                                $w = (int)round(($pcts[$c] / $sumPct) * $tableTotalDxa);
                                $gridCols[$c] = max(200, $w);
                                $acc += $gridCols[$c];
                            }
                        }
                    } else {
                        $perCol = (int)floor($tableTotalDxa / $maxCols);
                        for ($c = 0; $c < $maxCols; $c++) {
                            $gridCols[$c] = ($c === $maxCols - 1) ? ($tableTotalDxa - ($perCol * ($maxCols - 1))) : $perCol;
                        }
                    }
                }
            }

            $tblPr = '<w:tblPr>'
                   . '<w:tblW w:w="' . $tableTotalDxa . '" w:type="dxa"/>'
                   . '<w:tblLayout w:type="fixed"/>';
            if ($hasBorders) {
                $tblPr .= '<w:tblBorders>'
                        . '<w:top w:val="single" w:sz="4" w:space="0" w:color="A6A6A6"/>'
                        . '<w:left w:val="single" w:sz="4" w:space="0" w:color="A6A6A6"/>'
                        . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="A6A6A6"/>'
                        . '<w:right w:val="single" w:sz="4" w:space="0" w:color="A6A6A6"/>'
                        . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
                        . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
                        . '</w:tblBorders>'
                        . '<w:tblCellMar>'
                        . '<w:top w:w="50" w:type="dxa"/><w:left w:w="70" w:type="dxa"/>'
                        . '<w:bottom w:w="50" w:type="dxa"/><w:right w:w="70" w:type="dxa"/>'
                        . '</w:tblCellMar>';
            } elseif ($isDetailUjianTable) {
                $tblPr .= '<w:tblBorders>'
                        . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="single" w:sz="6" w:space="0" w:color="333333"/><w:right w:val="none"/>'
                        . '<w:insideH w:val="none"/><w:insideV w:val="none"/>'
                        . '</w:tblBorders>'
                        . '<w:tblCellMar>'
                        . '<w:top w:w="40" w:type="dxa"/><w:left w:w="0" w:type="dxa"/>'
                        . '<w:bottom w:w="45" w:type="dxa"/><w:right w:w="0" w:type="dxa"/>'
                        . '</w:tblCellMar>';
            } else {
                $marTB = ($isIdentitasTable && ($isModernDoc || $isKisiDoc)) ? '55' : '30';
                $tblPr .= '<w:tblBorders>'
                        . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/>'
                        . '<w:insideH w:val="none"/><w:insideV w:val="none"/>'
                        . '</w:tblBorders>'
                        . '<w:tblCellMar>'
                        . '<w:top w:w="' . $marTB . '" w:type="dxa"/><w:left w:w="0" w:type="dxa"/>'
                        . '<w:bottom w:w="' . $marTB . '" w:type="dxa"/><w:right w:w="0" w:type="dxa"/>'
                        . '</w:tblCellMar>';
            }
            $tblPr .= '</w:tblPr>';

            $tblGrid = '<w:tblGrid>';
            foreach ($gridCols as $gcW) {
                $tblGrid .= '<w:gridCol w:w="' . (int)$gcW . '"/>';
            }
            $tblGrid .= '</w:tblGrid>';

            // Helper sel lanjutan vMerge untuk sel yang memiliki rowspan > 1 dari baris sebelumnya
            $emitVMergeCont = function ($colPos, $meta) use (&$gridCols, $tableTotalDxa, $hasBorders, $tightCols) {
                $span = $meta['colspan'];
                $dxa = 0;
                for ($k = 0; $k < $span; $k++) {
                    if (isset($gridCols[$colPos + $k])) {
                        $dxa += $gridCols[$colPos + $k];
                    }
                }
                if ($dxa <= 0) {
                    $dxa = (int)round($tableTotalDxa / max(1, count($gridCols)));
                }
                $mTcPr = '<w:tcPr><w:tcW w:w="' . $dxa . '" w:type="dxa"/>';
                if ($span > 1) {
                    $mTcPr .= '<w:gridSpan w:val="' . $span . '"/>';
                }
                $mTcPr .= '<w:vMerge/>';
                if (!$hasBorders || !empty($meta['noBorder'])) {
                    $mTcPr .= '<w:tcBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/></w:tcBorders>';
                }
                if (!empty($meta['shdFill'])) {
                    $mTcPr .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $meta['shdFill'] . '"/>';
                }
                if ($span === 1 && isset($tightCols[$colPos])) {
                    $m = (int)$tightCols[$colPos];
                    $mTcPr .= '<w:tcMar><w:left w:w="' . $m . '" w:type="dxa"/><w:right w:w="' . $m . '" w:type="dxa"/></w:tcMar>';
                }
                $mTcPr .= '<w:vAlign w:val="top"/></w:tcPr>';
                return '<w:tc>' . $mTcPr . '<w:p><w:pPr><w:spacing w:after="0" w:line="240" w:lineRule="auto"/></w:pPr></w:p></w:tc>';
            };

            $rowsXml = '';
            $vMergeTracker = [];
            foreach ($parsedRows as $rowCells) {
                $numCols = count($rowCells);
                $isIdentitasRow = ($isIdentitasTable && $numCols === 3);
                $trPr = '';
                if ($isTandaTanganTable) {
                    $allEmpty = true;
                    foreach ($rowCells as $rc) {
                        $cellTxt = trim(str_replace(["\xc2\xa0", '&nbsp;'], ' ', $rc['node']->textContent));
                        if ($cellTxt !== '') {
                            $allEmpty = false;
                            break;
                        }
                    }
                    // Beri tinggi seragam untuk baris spasi tanda tangan agar nama & NIY sejajar horizontal
                    if ($allEmpty) {
                        $trPr = '<w:trPr><w:trHeight w:val="1050" w:hRule="atLeast"/></w:trPr>';
                    }
                }
                $rowsXml .= '<w:tr>' . $trPr;
                $colCursor = 0;

                foreach ($rowCells as $cellIdx => $rc) {
                    while (isset($vMergeTracker[$colCursor]) && $vMergeTracker[$colCursor]['rem'] > 0) {
                        $meta = $vMergeTracker[$colCursor];
                        $rowsXml .= $emitVMergeCont($colCursor, $meta);
                        $span = $meta['colspan'];
                        for ($k = 0; $k < $span; $k++) {
                            if ($vMergeTracker[$colCursor + $k]['rem'] > 1) {
                                $vMergeTracker[$colCursor + $k]['rem']--;
                            } else {
                                unset($vMergeTracker[$colCursor + $k]);
                            }
                        }
                        $colCursor += $span;
                    }

                    $cell = $rc['node'];
                    $colspanVal = $rc['colspan'];
                    $rowspanVal = isset($rc['rowspan']) ? $rc['rowspan'] : 1;
                    $cTag = strtolower($cell->nodeName);
                    $cStyle = $cell->hasAttributes() && $cell->getAttribute('style') ? $cell->getAttribute('style') : '';
                    $isTh = ($cTag === 'th');

                    // Hitung lebar dxa persis berdasarkan grid kolom yang di-span
                    $tcDxa = 0;
                    for ($k = 0; $k < $colspanVal; $k++) {
                        if (isset($gridCols[$colCursor + $k])) {
                            $tcDxa += $gridCols[$colCursor + $k];
                        }
                    }
                    if ($tcDxa <= 0) {
                        $tcDxa = (int)round($tableTotalDxa / max(1, $numCols));
                    }

                    $noBorderCell = (!$hasBorders || strpos($cStyle, 'border: none') !== false || strpos($cStyle, 'border:none') !== false);
                    $shdFill = '';
                    if (preg_match('/background(?:-color)?\s*:\s*#([0-9a-fA-F]{3,6})/i', $cStyle, $bgM)) {
                        $hex = strtoupper($bgM[1]);
                        if (strlen($hex) === 3) {
                            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
                        }
                        $shdFill = $hex;
                    } elseif ($isTh || strpos($cStyle, 'background') !== false) {
                        $shdFill = 'F2F4F7';
                    }

                    // Susun elemen <w:tcPr> sesuai urutan standar OOXML (tcW, gridSpan, vMerge, tcBorders, shd, tcMar, vAlign)
                    $tcPr = '<w:tcPr>';
                    $tcPr .= '<w:tcW w:w="' . $tcDxa . '" w:type="dxa"/>';
                    if ($colspanVal > 1) {
                        $tcPr .= '<w:gridSpan w:val="' . $colspanVal . '"/>';
                    }
                    if ($rowspanVal > 1) {
                        $tcPr .= '<w:vMerge w:val="restart"/>';
                        for ($k = 0; $k < $colspanVal; $k++) {
                            $vMergeTracker[$colCursor + $k] = [
                                'rem' => $rowspanVal - 1,
                                'colspan' => ($k === 0) ? $colspanVal : 1,
                                'shdFill' => $shdFill,
                                'noBorder' => $noBorderCell
                            ];
                        }
                    }
                    if ($noBorderCell && !$isDetailUjianTable) {
                        $tcPr .= '<w:tcBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/></w:tcBorders>';
                    }
                    if ($shdFill !== '') {
                        $tcPr .= '<w:shd w:val="clear" w:color="auto" w:fill="' . $shdFill . '"/>';
                    }

                    // Margin sel presisi untuk kolom ramping & tabel detail ujian 6 kolom
                    if ($isDetailUjianTable && $numCols === 6) {
                        if ($cellIdx === 1 || $cellIdx === 4) {
                            $tcPr .= '<w:tcMar><w:left w:w="0" w:type="dxa"/><w:right w:w="40" w:type="dxa"/></w:tcMar>';
                        } elseif ($cellIdx === 2 || $cellIdx === 5) {
                            $tcPr .= '<w:tcMar><w:left w:w="60" w:type="dxa"/><w:right w:w="40" w:type="dxa"/></w:tcMar>';
                        } elseif ($cellIdx === 3) {
                            $tcPr .= '<w:tcMar><w:left w:w="160" w:type="dxa"/><w:right w:w="0" w:type="dxa"/></w:tcMar>';
                        }
                    } elseif ($isIdentitasRow && $cellIdx === 1) {
                        $tcPr .= '<w:tcMar><w:left w:w="0" w:type="dxa"/><w:right w:w="40" w:type="dxa"/></w:tcMar>';
                    } elseif ($isIdentitasRow && $cellIdx === 2) {
                        $tcPr .= '<w:tcMar><w:left w:w="60" w:type="dxa"/><w:right w:w="0" w:type="dxa"/></w:tcMar>';
                    } elseif ($colspanVal === 1 && isset($tightCols[$colCursor])) {
                        $m = (int)$tightCols[$colCursor];
                        $tcPr .= '<w:tcMar><w:left w:w="' . $m . '" w:type="dxa"/><w:right w:w="' . $m . '" w:type="dxa"/></w:tcMar>';
                    }

                    $tcPr .= '<w:vAlign w:val="top"/>';
                    $tcPr .= '</w:tcPr>';

                    $hasExplicitCenter = preg_match('/text-align\s*:\s*center/i', $cStyle);
                    $hasExplicitRight = preg_match('/text-align\s*:\s*right/i', $cStyle);
                    $hasExplicitJustify = preg_match('/text-align\s*:\s*justify/i', $cStyle);

                    $align = $isTh ? 'center' : 'left';
                    if ($hasExplicitCenter) $align = 'center';
                    elseif ($hasExplicitRight) $align = 'right';
                    elseif ($hasExplicitJustify) $align = 'both';

                    // Terapkan perataan khusus kolom Detail Ujian, Identitas, kolom sempit/sedang (center), atau konten deskriptif dokumen modern & kisi-kisi
                    if ($isDetailUjianTable && $numCols === 6) {
                        $align = ($cellIdx === 1 || $cellIdx === 4) ? 'right' : 'left';
                    } elseif ($isIdentitasRow && $cellIdx === 1) {
                        $align = 'right';
                    } elseif ($isIdentitasRow) {
                        $align = 'left';
                    } elseif ($isTandaTanganTable) {
                        $align = 'left';
                    } elseif ($isPromesMatrix && $colCursor >= 4) {
                        $align = 'center';
                    } elseif ($colspanVal === 1 && in_array($colCursor, $centeredCols, true)) {
                        $align = 'center';
                    } elseif (($isModernDoc || $isKisiTable) && !$isTh && !$hasExplicitCenter && !$hasExplicitRight) {
                        $align = 'both';
                    }

                    if ($isDetailUjianTable) {
                        $fontSz = '22'; // 11pt
                    } elseif ($isPromesMatrix) {
                        $fontSz = ($colCursor >= 4) ? '16' : '19';
                    } elseif ($isKisiTable) {
                        $fontSz = '20'; // 10pt agar tabel 9 kolom kisi-kisi landscape proporsional & lega
                    } elseif ($isModernDoc || $isTandaTanganTable || ($isKisiDoc && $isIdentitasTable)) {
                        $fontSz = '22'; // 11pt untuk seluruh konten dokumen modern, identitas & tanda tangan
                    } elseif ($maxCols >= 6) {
                        $fontSz = '17';
                    } elseif ($isDistribusiProtaTable || $maxCols === 5) {
                        $fontSz = $isTh ? '18' : '19';
                    } else {
                        $fontSz = $isTh ? '20' : '19';
                    }
                    $cellAfterSpace = $isTandaTanganTable ? '20' : ($isPromesMatrix ? '20' : '40');
                    $cellContentXml = $this->renderTableCellContentToWordML($cell, $isTh, $fontSz, $align, $cellAfterSpace);
                    $rowsXml .= '<w:tc>' . $tcPr . $cellContentXml . '</w:tc>';
                    $colCursor += $colspanVal;
                }

                // Tutup kolom vMerge tersisa di akhir baris jika ada rowspan di sisi kanan
                while (isset($vMergeTracker[$colCursor]) && $vMergeTracker[$colCursor]['rem'] > 0) {
                    $meta = $vMergeTracker[$colCursor];
                    $rowsXml .= $emitVMergeCont($colCursor, $meta);
                    $span = $meta['colspan'];
                    for ($k = 0; $k < $span; $k++) {
                        if ($vMergeTracker[$colCursor + $k]['rem'] > 1) {
                            $vMergeTracker[$colCursor + $k]['rem']--;
                        } else {
                            unset($vMergeTracker[$colCursor + $k]);
                        }
                    }
                    $colCursor += $span;
                }

                $rowsXml .= '</w:tr>';
            }

            if ($rowsXml === '') {
                return '';
            }
            $prefixTableSpace = $isTandaTanganTable ? '<w:p><w:pPr><w:spacing w:before="240" w:after="120"/></w:pPr></w:p>' : '';
            $afterTableSpace = $isDetailUjianTable ? '180' : (($isIdentitasTable && ($isModernDoc || $isKisiDoc)) ? '200' : '120');
            return $prefixTableSpace . '<w:tbl>' . $tblPr . $tblGrid . $rowsXml . '</w:tbl><w:p><w:pPr><w:spacing w:after="' . $afterTableSpace . '"/></w:pPr></w:p>';
        }

        if (in_array($tag, ['ul', 'ol'])) {
            return $this->renderWordMLList($node, 0);
        }

        return '';
    }

    /**
     * Render isi sel tabel WordML termasuk daftar poin (ul/ol) dan paragraf jamak agar rata dan valid secara OOXML.
     */
    private function renderTableCellContentToWordML($cell, $isTh, $fontSz, $align, $cellAfterSpace)
    {
        $hasBlockChild = false;
        foreach ($cell->childNodes as $ch) {
            if ($ch->nodeType === XML_ELEMENT_NODE && in_array(strtolower($ch->nodeName), ['ul', 'ol', 'p', 'div'], true)) {
                $hasBlockChild = true;
                break;
            }
        }

        if (!$hasBlockChild) {
            $runs = $this->renderInlineToWordML($cell, ['b' => $isTh, 'sz' => $fontSz]);
            if (empty(trim($runs))) {
                $runs = '<w:r><w:t></w:t></w:r>';
            }
            return '<w:p><w:pPr><w:spacing w:after="' . $cellAfterSpace . '" w:line="240" w:lineRule="auto"/><w:jc w:val="' . $align . '"/></w:pPr>' . $runs . '</w:p>';
        }

        $out = '';
        $inlineRuns = '';
        $flushInline = function () use (&$out, &$inlineRuns, $align, $cellAfterSpace) {
            if (trim($inlineRuns) !== '') {
                $out .= '<w:p><w:pPr><w:spacing w:after="' . $cellAfterSpace . '" w:line="240" w:lineRule="auto"/><w:jc w:val="' . $align . '"/></w:pPr>' . $inlineRuns . '</w:p>';
            }
            $inlineRuns = '';
        };

        $baseInherit = ['b' => $isTh, 'sz' => $fontSz];
        foreach ($cell->childNodes as $ch) {
            if ($ch->nodeType === XML_TEXT_NODE) {
                $t = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $ch->textContent);
                if ($inlineRuns === '' && trim($t) === '') {
                    continue;
                }
                if ($t !== '') {
                    $rPr = '<w:rPr>' . ($isTh ? '<w:b/>' : '') . '<w:sz w:val="' . $fontSz . '"/><w:szCs w:val="' . $fontSz . '"/></w:rPr>';
                    $inlineRuns .= '<w:r>' . $rPr . '<w:t xml:space="preserve">' . htmlspecialchars($t, ENT_XML1, 'UTF-8') . '</w:t></w:r>';
                }
                continue;
            }
            if ($ch->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $cTag = strtolower($ch->nodeName);
            if ($cTag === 'ul' || $cTag === 'ol') {
                $flushInline();
                $out .= $this->renderWordMLList($ch, 0, true, $fontSz);
            } elseif ($cTag === 'p' || $cTag === 'div') {
                $flushInline();
                $nestedBlock = false;
                foreach ($ch->childNodes as $sub) {
                    if ($sub->nodeType === XML_ELEMENT_NODE && in_array(strtolower($sub->nodeName), ['ul', 'ol', 'p', 'div'], true)) {
                        $nestedBlock = true;
                        break;
                    }
                }
                if ($nestedBlock) {
                    $out .= $this->renderTableCellContentToWordML($ch, $isTh, $fontSz, $align, $cellAfterSpace);
                } else {
                    $pRuns = $this->renderInlineToWordML($ch, $baseInherit);
                    if (trim($pRuns) !== '') {
                        $out .= '<w:p><w:pPr><w:spacing w:after="' . $cellAfterSpace . '" w:line="240" w:lineRule="auto"/><w:jc w:val="' . $align . '"/></w:pPr>' . $pRuns . '</w:p>';
                    }
                }
            } elseif ($cTag === 'br') {
                $inlineRuns .= '<w:r><w:br/></w:r>';
            } else {
                $newInherit = $baseInherit;
                if ($cTag === 'strong' || $cTag === 'b') $newInherit['b'] = true;
                if ($cTag === 'em' || $cTag === 'i') $newInherit['i'] = true;
                if ($cTag === 'u') $newInherit['u'] = true;
                $inlineRuns .= $this->renderInlineToWordML($ch, $newInherit);
            }
        }
        $flushInline();

        if (trim($out) === '') {
            $out = '<w:p><w:pPr><w:spacing w:after="' . $cellAfterSpace . '" w:line="240" w:lineRule="auto"/><w:jc w:val="' . $align . '"/></w:pPr><w:r><w:t></w:t></w:r></w:p>';
        }

        return $out;
    }

    /**
     * Pangkas prefix nomor/huruf ganda pada text node pertama di dalam <li> jika AI terlanjur menuliskannya.
     */
    private function stripLeadingListMarker(&$liNode, $pattern)
    {
        foreach ($liNode->childNodes as $ch) {
            if ($ch->nodeType === XML_TEXT_NODE) {
                if (trim($ch->textContent) === '') {
                    continue;
                }
                $ch->textContent = preg_replace($pattern, '', $ch->textContent, 1);
                return;
            }
            if ($ch->nodeType === XML_ELEMENT_NODE) {
                $t = strtolower($ch->nodeName);
                if ($t === 'p' || $t === 'span' || $t === 'strong' || $t === 'b' || $t === 'div') {
                    $this->stripLeadingListMarker($ch, $pattern);
                }
                return;
            }
        }
    }

    /**
     * Render list HTML (ul/ol) menjadi paragraf WordML dengan hanging indent, tab stop presisi, dan dukungan nested list.
     */
    private function renderWordMLList($listNode, $depth = 0, $inTableCell = false, $cellFontSz = '22')
    {
        $isModernDoc = in_array($this->wordml_field, ['file_cp_atp', 'file_promes', 'file_kktp', 'file_remedial', 'file_modul_ajar'], true);
        $isSoalDoc = in_array($this->wordml_field, ['file_soal_sts', 'file_soal_sas'], true);
        $tag = strtolower($listNode->nodeName);
        $typeAttr = $listNode->hasAttributes() ? trim((string) $listNode->getAttribute('type')) : '';
        $styleAttr = $listNode->hasAttributes() ? (string) $listNode->getAttribute('style') : '';

        $isUpperAlpha = ($typeAttr === 'A')
            || (stripos($styleAttr, 'upper-alpha') !== false)
            || ($isSoalDoc && ($depth > 0 || $tag === 'ul'));
        $useNumbered = $isUpperAlpha || ($tag === 'ol') || ($isModernDoc && $this->wordml_in_section_f) || $isSoalDoc;
        $isLowerAlpha = !$isUpperAlpha && (($typeAttr === 'a') || (stripos($styleAttr, 'lower-alpha') !== false) || ($useNumbered && $depth > 0));

        if ($isSoalDoc) {
            if ($depth === 0) {
                $this->wordml_soal_p_num_id = 0;
            }
            $this->wordml_soal_opt_num_id = 0;

            $listNumId = $this->allocateWordMLNumId($isUpperAlpha ? 1 : 0);
            $spXml = $isUpperAlpha
                ? '<w:spacing w:after="35" w:line="240" w:lineRule="auto"/>'
                : '<w:spacing w:before="80" w:after="40" w:line="240" w:lineRule="auto"/>';
            $jcVal = $isUpperAlpha ? 'left' : 'both';

            $xml = '';
            foreach ($listNode->childNodes as $li) {
                if ($li->nodeType !== XML_ELEMENT_NODE || strtolower($li->nodeName) !== 'li') {
                    continue;
                }
                if ($isUpperAlpha) {
                    $this->stripLeadingListMarker($li, '/^\s*[A-E][\.\)]\s+/u');
                } else {
                    $this->stripLeadingListMarker($li, '/^\s*\d+[\.\)]\s+/u');
                }
                $runs = $this->renderInlineToWordML($li, ['sz' => '22', 'color' => '222222']);
                if (trim($runs) !== '') {
                    $xml .= '<w:p><w:pPr>'
                          . '<w:numPr><w:ilvl w:val="0"/><w:numId w:val="' . $listNumId . '"/></w:numPr>'
                          . $spXml
                          . '<w:jc w:val="' . $jcVal . '"/>'
                          . '</w:pPr>' . $runs . '</w:p>';
                }

                foreach ($li->childNodes as $sub) {
                    if ($sub->nodeType === XML_ELEMENT_NODE && in_array(strtolower($sub->nodeName), ['ul', 'ol'])) {
                        $xml .= $this->renderWordMLList($sub, $depth + 1);
                    }
                }
            }
            return $xml;
        }

        $sz = $inTableCell ? $cellFontSz : '22';
        if ($inTableCell) {
            $leftInd = ($depth > 0) ? 620 : 340;
            $hangingInd = 240;
            $spXml = '<w:spacing w:after="40" w:line="240" w:lineRule="auto"/>';
        } else {
            $leftInd = ($depth === 0) ? 540 : (($depth === 1) ? 900 : 1260);
            $hangingInd = 320;
            $spXml = $isModernDoc ? '<w:spacing w:after="70" w:line="250" w:lineRule="auto"/>' : '<w:spacing w:after="60"/>';
        }
        $jcXml = $isModernDoc ? '<w:jc w:val="both"/>' : '';

        $xml = '';
        $num = 1;
        foreach ($listNode->childNodes as $li) {
            if ($li->nodeType !== XML_ELEMENT_NODE || strtolower($li->nodeName) !== 'li') {
                continue;
            }

            if ($isUpperAlpha || $useNumbered) {
                $this->stripLeadingListMarker($li, '/^\s*(?:\d+|[a-zA-Z])[\.\)]\s+/u');
            } else {
                $this->stripLeadingListMarker($li, '/^\s*[•●○▪▫■□–—\-]\s+/u');
            }

            if ($isUpperAlpha) {
                $marker = chr(65 + (($num - 1) % 26)) . '.';
                $num++;
            } elseif ($useNumbered) {
                $marker = $isLowerAlpha ? (chr(97 + (($num - 1) % 26)) . '.') : ($num . '.');
                $num++;
            } else {
                $marker = '•';
            }

            $runs = $this->renderInlineToWordML($li, ['sz' => $sz]);
            if (trim($runs) !== '') {
                $bulletRPr = '<w:b/><w:sz w:val="' . $sz . '"/><w:szCs w:val="' . $sz . '"/>';
                $pPr = '<w:tabs><w:tab w:val="left" w:pos="' . $leftInd . '"/></w:tabs>'
                     . $spXml
                     . '<w:ind w:left="' . $leftInd . '" w:hanging="' . $hangingInd . '"/>'
                     . $jcXml;
                $xml .= '<w:p><w:pPr>' . $pPr . '</w:pPr>'
                      . '<w:r><w:rPr>' . $bulletRPr . '</w:rPr><w:t>' . htmlspecialchars($marker, ENT_XML1, 'UTF-8') . '</w:t></w:r>'
                      . '<w:r><w:tab/></w:r>' . $runs . '</w:p>';
            }

            foreach ($li->childNodes as $sub) {
                if ($sub->nodeType === XML_ELEMENT_NODE && in_array(strtolower($sub->nodeName), ['ul', 'ol'])) {
                    $xml .= $this->renderWordMLList($sub, $depth + 1, $inTableCell, $cellFontSz);
                }
            }
        }
        return $xml;
    }

    /**
     * Render inline children (text, formatting tags) ke WordML runs.
     */
    private function renderInlineToWordML($node, $inherit = [])
    {
        $runs = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $t = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $child->textContent);
                if ($t === '') continue;

                $rPr = '<w:rPr>';
                if (!empty($inherit['b'])) $rPr .= '<w:b/>';
                if (!empty($inherit['i'])) $rPr .= '<w:i/>';
                if (!empty($inherit['color'])) $rPr .= '<w:color w:val="' . $inherit['color'] . '"/>';
                if (!empty($inherit['sz'])) $rPr .= '<w:sz w:val="' . $inherit['sz'] . '"/><w:szCs w:val="' . $inherit['sz'] . '"/>';
                if (!empty($inherit['u'])) $rPr .= '<w:u w:val="single"/>';
                $rPr .= '</w:rPr>';

                $runs .= '<w:r>' . $rPr . '<w:t xml:space="preserve">' . htmlspecialchars($t, ENT_XML1, 'UTF-8') . '</w:t></w:r>';
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                $cTag = strtolower($child->nodeName);
                $newInherit = $inherit;

                // Nested list dirender terpisah oleh renderWordMLList agar tidak terduplikasi/menyatu ke parent item
                if ($cTag === 'ul' || $cTag === 'ol') {
                    continue;
                }
                if ($cTag === 'br') {
                    $runs .= '<w:r><w:br/></w:r>';
                    continue;
                }
                if (($cTag === 'p' || $cTag === 'div') && trim($runs) !== '') {
                    $runs .= '<w:r><w:br/></w:r>';
                }
                if ($cTag === 'strong' || $cTag === 'b') $newInherit['b'] = true;
                if ($cTag === 'em' || $cTag === 'i') $newInherit['i'] = true;
                if ($cTag === 'u') $newInherit['u'] = true;

                $runs .= $this->renderInlineToWordML($child, $newInherit);
            }
        }
        return $runs;
    }
}
