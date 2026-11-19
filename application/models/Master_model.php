<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Master_model extends MY_Model
{
    public $jenis_ruangan = 'master_jenis_ruangan';
    public $jenis_sarana = 'master_jenis_sarana';
    public $lembaga = 'lembaga';
    public $mapel = 'mapel';
    public $tingkat_sekolah = 'master_tingkat_sekolah';

    public function getAllLembaga($include_yayasan = false)
    {
        if (!$include_yayasan) {
            $this->db->where("TRIM(UPPER(nama_lembaga_singkat)) !=", "YAYASAN");
        }
        $query = $this->db->get($this->lembaga);
        return $query ? $query->result() : [];
    }

    public function getDetailLembaga($id)
    {
        $query = $this->db->get_where($this->lembaga, ['id_lembaga' => $id]);
        return $query ? $query->row() : null;
    }

    public function getMapel()
    {
        $this->db->order_by('urutan', 'ASC');
        $query = $this->db->get($this->mapel);
        return $query ? $query->result() : [];
    }

    public function getDetailMapel($id)
    {
        $query = $this->db->get_where($this->mapel, ['id_mapel' => $id]);
        return $query ? $query->row() : null;
    }

    public function getTingkatSekolah()
    {
        $query = $this->db->get($this->tingkat_sekolah);
        return $query ? $query->result() : [];
    }

    public function getDetailTingkatSekolah($id)
    {
        $query = $this->db->get_where($this->tingkat_sekolah, ['id_tingkat_sekolah' => $id]);
        return $query ? $query->row() : null;
    }

    public function getJenisRuangan()
    {
        $this->db->select('*');
        $this->db->from($this->jenis_ruangan);
        $query = $this->db->get();
        return $query->result();
    }

    public function getDetailJenisRuangan($id)
    {
        $this->db->select('*');
        $this->db->from($this->jenis_ruangan);
        $this->db->where('id_jenis_ruangan', $id);
        $query = $this->db->get();
        return $query ? $query->row() : null;
    }

    public function getJenisRuanganAktif()
    {
        $this->db->select('*');
        $this->db->from($this->jenis_ruangan);
        $this->db->where('status', 'Aktif');
        $query = $this->db->get();
        return $query ? $query->result() : [];
    }

    public function jenisRuanganExist($id)
    {
        $this->db->where('id_jenis_ruangan', $id);
        $count = $this->db->count_all_results('sarpras_ruangan');
        return $count;
    }

    public function jenisRuanganNamaExist($nama)
    {
        $this->db->where('nama_jenis_ruangan', $nama);
        $count = $this->db->count_all_results($this->jenis_ruangan);
        return $count;
    }

    public function getJenisSarana()
    {
        $this->db->select('*');
        $this->db->from($this->jenis_sarana);
        $query = $this->db->get();
        return $query->result();
    }

    public function getDetailJenisSarana($id)
    {
        $this->db->select('*');
        $this->db->from($this->jenis_sarana);
        $this->db->where('id_jenis_sarana', $id);
        $query = $this->db->get();
        return $query ? $query->row() : null;
    }

    public function getJenisSaranaAktif()
    {
        $this->db->select('*');
        $this->db->from($this->jenis_sarana);
        $this->db->where('status', 'Aktif');
        $query = $this->db->get();
        return $query ? $query->result() : [];
    }

    public function jenisSaranaExist($id)
    {
        $this->db->where('id_jenis_sarana', $id);
        $count = $this->db->count_all_results('sarpras_sarana');
        return $count;
    }

    public function jenisSaranaNamaExist($nama)
    {
        $this->db->where('nama_jenis_sarana', $nama);
        $count = $this->db->count_all_results($this->jenis_sarana);
        return $count;
    }

    public function ensureMapelPanduanColumns()
    {
        if (!$this->db->field_exists('file_panduan', 'mapel')) {
            $this->db->query("ALTER TABLE `mapel` ADD COLUMN `file_panduan` VARCHAR(255) NULL DEFAULT NULL AFTER `status`");
        }
    }

    public function getPanduanMapelText($id_mapel)
    {
        $mapel = $this->getDetailMapel($id_mapel);
        if (!$mapel || empty($mapel->file_panduan)) {
            return '';
        }

        $file_path = './uploads/mapel_panduan/' . $mapel->file_panduan;
        if (!is_file($file_path)) {
            return '';
        }

        $ext = strtolower(pathinfo($mapel->file_panduan, PATHINFO_EXTENSION));
        if ($ext === 'docx') {
            $ci =& get_instance();
            $ci->load->library('GoogleAI_Helper');
            $text = $ci->googleai_helper->extractDocxText($file_path);
            if (function_exists('mb_convert_encoding')) {
                return mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, ASCII');
            }
            return $text;
        } elseif ($ext === 'txt') {
            $text = @file_get_contents($file_path) ?: '';
            if (function_exists('mb_convert_encoding')) {
                return mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, ASCII');
            }
            return $text;
        }

        return '(Berkas berformat .' . strtoupper($ext) . '. Pratinjau teks langsung tidak tersedia untuk tipe berkas ini. Silakan unduh berkas untuk membaca selengkapnya).';
    }

    public function getMasterFase()
    {
        $this->db->order_by('urutan', 'ASC');
        return $this->db->get('master_fase')->result();
    }

    public function getFaseWithTingkat()
    {
        $this->db->select('mf.*, GROUP_CONCAT(mts.nama_tingkat ORDER BY mts.tingkat_angka SEPARATOR ", ") AS daftar_tingkat, GROUP_CONCAT(mts.id_tingkat_sekolah ORDER BY mts.tingkat_angka SEPARATOR ",") AS tingkat_ids');
        $this->db->from('master_fase mf');
        $this->db->join('master_fase_tingkat mft', 'mft.id_fase = mf.id_fase', 'left');
        $this->db->join('master_tingkat_sekolah mts', 'mts.id_tingkat_sekolah = mft.id_tingkat_sekolah', 'left');
        $this->db->group_by('mf.id_fase');
        $this->db->order_by('mf.urutan', 'ASC');
        return $this->db->get()->result();
    }

    public function updateFaseTingkat($id_fase, $tingkat_ids = [])
    {
        $this->db->where('id_fase', (int)$id_fase);
        $this->db->delete('master_fase_tingkat');

        if (!empty($tingkat_ids)) {
            $batch = [];
            foreach ($tingkat_ids as $id_tingkat) {
                if (!empty($id_tingkat)) {
                    $batch[] = [
                        'id_fase' => (int)$id_fase,
                        'id_tingkat_sekolah' => (int)$id_tingkat
                    ];
                }
            }
            if (!empty($batch)) {
                $this->db->insert_batch('master_fase_tingkat', $batch);
            }
        }
        return true;
    }

    public function getMasterCpList($filter = [])
    {
        $this->db->select('mc.*, mf.nama_fase, mf.jenjang, m.nama_mapel AS mapel_sistem');
        $this->db->from('master_cp mc');
        $this->db->join('master_fase mf', 'mf.id_fase = mc.id_fase', 'left');
        $this->db->join('mapel m', 'm.id_mapel = mc.id_mapel', 'left');

        if (!empty($filter['kode_fase'])) {
            $this->db->where('mc.kode_fase', $filter['kode_fase']);
        }
        if (!empty($filter['id_mapel'])) {
            $this->db->where('mc.id_mapel', (int)$filter['id_mapel']);
        }
        if (!empty($filter['search'])) {
            $this->db->group_start();
            $this->db->like('mc.nama_mapel', $filter['search']);
            $this->db->or_like('mc.elemen', $filter['search']);
            $this->db->or_like('mc.deskripsi_cp', $filter['search']);
            $this->db->group_end();
        }

        $this->db->order_by('mc.id_fase', 'ASC');
        $this->db->order_by('mc.nama_mapel', 'ASC');
        $this->db->order_by('mc.id_cp', 'ASC');
        return $this->db->get()->result();
    }

    public function getMasterCpDetail($id_cp)
    {
        $this->db->select('mc.*, mf.nama_fase, mf.jenjang, m.nama_mapel AS mapel_sistem');
        $this->db->from('master_cp mc');
        $this->db->join('master_fase mf', 'mf.id_fase = mc.id_fase', 'left');
        $this->db->join('mapel m', 'm.id_mapel = mc.id_mapel', 'left');
        $this->db->where('mc.id_cp', (int)$id_cp);
        return $this->db->get()->row();
    }

    public function saveMasterCp($data, $id_cp = null)
    {
        if ($id_cp) {
            $this->db->where('id_cp', (int)$id_cp);
            return $this->db->update('master_cp', $data);
        } else {
            return $this->db->insert('master_cp', $data);
        }
    }

    public function deleteMasterCp($id_cp)
    {
        $this->db->where('id_cp', (int)$id_cp);
        return $this->db->delete('master_cp');
    }
}
