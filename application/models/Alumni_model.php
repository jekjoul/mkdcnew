<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alumni_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->dbforge();
    }

    public function ensureAlumniTables()
    {
        $this->load->dbforge();

        // 1. Table alumni
        if (!$this->db->table_exists('alumni')) {
            if ($this->db->table_exists('siswa')) {
                $this->db->query('CREATE TABLE alumni LIKE siswa');
                $this->db->query('ALTER TABLE alumni CHANGE id_siswa id_alumni INT(11) NOT NULL AUTO_INCREMENT');
            } else {
                $this->dbforge->add_field([
                    'id_alumni' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                    'nama_siswa' => ['type' => 'VARCHAR', 'constraint' => 255],
                ]);
                $this->dbforge->add_key('id_alumni', true);
                $this->dbforge->create_table('alumni', true);
            }
        }

        if ($this->db->table_exists('alumni')) {
            if (!$this->db->field_exists('id_alumni', 'alumni') && $this->db->field_exists('id_siswa', 'alumni')) {
                $this->db->query('ALTER TABLE alumni CHANGE id_siswa id_alumni INT(11) NOT NULL AUTO_INCREMENT');
            }

            $alumni_required_columns = [
                'status_alumni' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'tanggal_alumni' => ['type' => 'DATE', 'null' => true],
                'sekolah_terakhir' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'rombel_terakhir' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'id_siswa_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'id_siswa_kembali' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'tanggal_kembali' => ['type' => 'DATE', 'null' => true],
                'created_from_siswa_at' => ['type' => 'TIMESTAMP', 'null' => true],
                'status_validasi' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Moderasi', 'null' => true],
                'keterangan_validasi' => ['type' => 'TEXT', 'null' => true],
                'validated_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'validated_at' => ['type' => 'DATETIME', 'null' => true],
            ];

            foreach ($alumni_required_columns as $col => $def) {
                if (!$this->db->field_exists($col, 'alumni')) {
                    $this->dbforge->add_column('alumni', [$col => $def]);
                }
            }

            // Sync missing columns from siswa to alumni
            if ($this->db->table_exists('siswa')) {
                $siswa_fields = $this->db->list_fields('siswa');
                $alumni_fields = $this->db->list_fields('alumni');
                $missing_fields = array_diff($siswa_fields, $alumni_fields);
                if (!empty($missing_fields)) {
                    foreach ($missing_fields as $field) {
                        if ($field === 'id_siswa') continue;
                        $field_info = $this->db->query("SHOW COLUMNS FROM siswa WHERE Field = " . $this->db->escape($field))->row();
                        if ($field_info) {
                            $type = $field_info->Type;
                            $this->db->query("ALTER TABLE alumni ADD COLUMN `$field` $type NULL");
                        }
                    }
                }
            }
        }

        // 2. Table alumni_foto
        if (!$this->db->table_exists('alumni_foto')) {
            $this->dbforge->add_field([
                'id_foto_alumni' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_alumni' => ['type' => 'INT', 'constraint' => 11],
                'id_foto_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'foto' => ['type' => 'VARCHAR', 'constraint' => 255],
                'label' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            ]);
            $this->dbforge->add_key('id_foto_alumni', true);
            $this->dbforge->add_key('id_alumni');
            $this->dbforge->create_table('alumni_foto', true);
        } else {
            if (!$this->db->field_exists('id_foto_asal', 'alumni_foto')) {
                $this->dbforge->add_column('alumni_foto', [
                    'id_foto_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true]
                ]);
            }
        }

        // 3. Table alumni_dokumen
        if (!$this->db->table_exists('alumni_dokumen')) {
            $this->dbforge->add_field([
                'id_dokumen_alumni' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_alumni' => ['type' => 'INT', 'constraint' => 11],
                'id_dokumen_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'id_jenis_dokumen' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'nomor_dokumen' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'tanggal_dokumen' => ['type' => 'DATE', 'null' => true],
                'berkas' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'keterangan' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
                'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
            ]);
            $this->dbforge->add_key('id_dokumen_alumni', true);
            $this->dbforge->add_key('id_alumni');
            $this->dbforge->create_table('alumni_dokumen', true);
        } else {
            if (!$this->db->field_exists('id_dokumen_asal', 'alumni_dokumen')) {
                $this->dbforge->add_column('alumni_dokumen', [
                    'id_dokumen_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true]
                ]);
            }
        }

        // 4. Table alumni_pembelajaran_siswa
        if (!$this->db->table_exists('alumni_pembelajaran_siswa')) {
            if ($this->db->table_exists('pembelajaran_siswa')) {
                $this->db->query('CREATE TABLE alumni_pembelajaran_siswa LIKE pembelajaran_siswa');
                $this->db->query('ALTER TABLE alumni_pembelajaran_siswa CHANGE id_pembelajaran_siswa id_alumni_pembelajaran_siswa INT(11) NOT NULL AUTO_INCREMENT');
                if ($this->db->field_exists('peserta_didik_id', 'alumni_pembelajaran_siswa')) {
                    $this->db->query('ALTER TABLE alumni_pembelajaran_siswa CHANGE peserta_didik_id id_alumni VARCHAR(100) NOT NULL');
                }
                $this->db->query('ALTER TABLE alumni_pembelajaran_siswa ADD COLUMN id_siswa_asal INT(11) NULL AFTER id_alumni');
            } else {
                $this->dbforge->add_field([
                    'id_alumni_pembelajaran_siswa' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                    'id_pembelajaran' => ['type' => 'INT', 'constraint' => 11],
                    'id_alumni' => ['type' => 'VARCHAR', 'constraint' => 100],
                    'id_siswa_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                ]);
                $this->dbforge->add_key('id_alumni_pembelajaran_siswa', true);
                $this->dbforge->create_table('alumni_pembelajaran_siswa', true);
            }
        } else {
            if (!$this->db->field_exists('id_alumni', 'alumni_pembelajaran_siswa')) {
                if ($this->db->field_exists('peserta_didik_id', 'alumni_pembelajaran_siswa')) {
                    $this->db->query('ALTER TABLE alumni_pembelajaran_siswa CHANGE peserta_didik_id id_alumni VARCHAR(100) NOT NULL');
                } else {
                    $this->dbforge->add_column('alumni_pembelajaran_siswa', [
                        'id_alumni' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true]
                    ]);
                }
            }
            if (!$this->db->field_exists('id_siswa_asal', 'alumni_pembelajaran_siswa')) {
                $this->dbforge->add_column('alumni_pembelajaran_siswa', [
                    'id_siswa_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true]
                ]);
            }
        }

        // 5. Table alumni_nilai_siswa
        if (!$this->db->table_exists('alumni_nilai_siswa')) {
            if ($this->db->table_exists('nilai_siswa')) {
                $this->db->query('CREATE TABLE alumni_nilai_siswa LIKE nilai_siswa');
                $this->db->query('ALTER TABLE alumni_nilai_siswa CHANGE id_nilai_siswa id_alumni_nilai_siswa INT(11) NOT NULL AUTO_INCREMENT');
                if ($this->db->field_exists('id_siswa', 'alumni_nilai_siswa')) {
                    $this->db->query('ALTER TABLE alumni_nilai_siswa CHANGE id_siswa id_alumni INT(11) NOT NULL');
                }
                $this->db->query('ALTER TABLE alumni_nilai_siswa ADD COLUMN id_siswa_asal INT(11) NULL AFTER id_alumni');
            } else {
                $this->dbforge->add_field([
                    'id_alumni_nilai_siswa' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                    'id_alumni' => ['type' => 'INT', 'constraint' => 11],
                    'id_siswa_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                    'id_pembelajaran_mapel' => ['type' => 'INT', 'constraint' => 11],
                ]);
                $this->dbforge->add_key('id_alumni_nilai_siswa', true);
                $this->dbforge->create_table('alumni_nilai_siswa', true);
            }
        } else {
            if (!$this->db->field_exists('id_alumni', 'alumni_nilai_siswa')) {
                if ($this->db->field_exists('id_siswa', 'alumni_nilai_siswa')) {
                    $this->db->query('ALTER TABLE alumni_nilai_siswa CHANGE id_siswa id_alumni INT(11) NOT NULL');
                } else {
                    $this->dbforge->add_column('alumni_nilai_siswa', [
                        'id_alumni' => ['type' => 'INT', 'constraint' => 11, 'null' => true]
                    ]);
                }
            }
            if (!$this->db->field_exists('id_siswa_asal', 'alumni_nilai_siswa')) {
                $this->dbforge->add_column('alumni_nilai_siswa', [
                    'id_siswa_asal' => ['type' => 'INT', 'constraint' => 11, 'null' => true]
                ]);
            }
        }
    }

    public function moveSiswaToAlumni($id_siswa, $status_alumni, $tanggal_alumni = null)
    {
        if (!$tanggal_alumni) $tanggal_alumni = date('Y-m-d');
        $siswa = $this->db->get_where('siswa', ['id_siswa' => $id_siswa])->row_array();
        if (!$siswa) {
            return null;
        }

        $this->ensureAlumniTables();
        $terakhir = $this->getPembelajaranTerakhirUntukAlumni($id_siswa);
        $this->db->trans_start();

        // Check duplicate alumni by NISN, NIK, or id_siswa_asal
        $existing_alumni = null;
        if (!empty($siswa['nisn']) || !empty($siswa['nik'])) {
            $this->db->group_start();
            if (!empty($siswa['nisn'])) {
                $this->db->where('nisn', $siswa['nisn']);
            }
            if (!empty($siswa['nik'])) {
                if (!empty($siswa['nisn'])) {
                    $this->db->or_where('nik', $siswa['nik']);
                } else {
                    $this->db->where('nik', $siswa['nik']);
                }
            }
            $this->db->group_end();
            $existing_alumni = $this->db->get('alumni')->row_array();
        }

        if (!$existing_alumni) {
            $existing_alumni = $this->db->get_where('alumni', ['id_siswa_asal' => $id_siswa])->row_array();
        }

        $alumni_fields = $this->db->list_fields('alumni');

        if ($existing_alumni) {
            $id_alumni = $existing_alumni['id_alumni'];
            $alumni_data = [];
            
            foreach ($alumni_fields as $field) {
                if ($field === 'id_alumni') continue;
                
                $old_val = isset($existing_alumni[$field]) ? $existing_alumni[$field] : null;
                $new_val = isset($siswa[$field]) ? $siswa[$field] : null;
                
                // If old is empty, fill with new
                if (in_array($old_val, [null, '', 0, '0'], true) && !in_array($new_val, [null, '', 0, '0'], true)) {
                    $alumni_data[$field] = $new_val;
                }
            }
            
            $alumni_data['id_siswa_asal'] = $id_siswa;
            $alumni_data['status_alumni'] = $status_alumni;
            $alumni_data['status_keaktifan'] = $status_alumni;
            $alumni_data['status_validasi'] = 'Moderasi';
            $alumni_data['tanggal_alumni'] = $tanggal_alumni;
            if (empty($existing_alumni['sekolah_terakhir'])) {
                $alumni_data['sekolah_terakhir'] = $terakhir['sekolah'] ?: null;
            }
            if (empty($existing_alumni['rombel_terakhir'])) {
                $alumni_data['rombel_terakhir'] = $terakhir['rombel'] ?: ($siswa['rombel'] ?: null);
            }
            
            if (!empty($alumni_data)) {
                $this->db->where('id_alumni', $id_alumni);
                $this->db->update('alumni', $alumni_data);
            }
        } else {
            $alumni_data = [];
            foreach ($siswa as $field => $value) {
                if ($field !== 'id_siswa' && in_array($field, $alumni_fields, true)) {
                    $alumni_data[$field] = $value;
                }
            }
            $alumni_data['id_siswa_asal'] = $id_siswa;
            $alumni_data['status_alumni'] = $status_alumni;
            $alumni_data['status_keaktifan'] = $status_alumni;
            $alumni_data['status_validasi'] = 'Moderasi';
            $alumni_data['tanggal_alumni'] = $tanggal_alumni;
            $alumni_data['sekolah_terakhir'] = $terakhir['sekolah'] ?: null;
            $alumni_data['rombel_terakhir'] = $terakhir['rombel'] ?: ($siswa['rombel'] ?: null);
            
            $this->db->insert('alumni', $alumni_data);
            $id_alumni = $this->db->insert_id();
        }

        if (!$id_alumni) {
            $inserted = $this->db->get_where('alumni', ['id_siswa_asal' => $id_siswa])->row();
            if ($inserted) {
                $id_alumni = $inserted->id_alumni;
            }
        }

        if (!$id_alumni) {
            $this->db->trans_rollback();
            return null;
        }

        // Move foto
        if ($this->db->table_exists('siswa_foto') && $this->db->table_exists('alumni_foto')) {
            $alumni_foto_fields = $this->db->list_fields('alumni_foto');
            foreach ($this->db->get_where('siswa_foto', ['id_siswa' => $id_siswa])->result_array() as $foto) {
                $foto_file = $this->moveUploadedFile('uploads/siswa_foto/' . $foto['foto'], 'uploads/alumni_foto', $id_alumni);
                $foto_insert = [
                    'id_alumni' => $id_alumni,
                    'foto' => $foto_file,
                    'label' => isset($foto['label']) ? $foto['label'] : null,
                    'created_at' => isset($foto['created_at']) ? $foto['created_at'] : date('Y-m-d H:i:s'),
                ];
                if (in_array('id_foto_asal', $alumni_foto_fields, true)) {
                    $foto_insert['id_foto_asal'] = isset($foto['id_foto']) ? $foto['id_foto'] : null;
                }
                $this->db->insert('alumni_foto', $foto_insert);
            }
            $this->db->delete('siswa_foto', ['id_siswa' => $id_siswa]);
        }

        // Move dokumen
        if ($this->db->table_exists('siswa_dokumen') && $this->db->table_exists('alumni_dokumen')) {
            $alumni_dokumen_fields = $this->db->list_fields('alumni_dokumen');
            foreach ($this->db->get_where('siswa_dokumen', ['id_siswa' => $id_siswa])->result_array() as $dokumen) {
                $berkas = $this->moveUploadedFile('uploads/siswa_dokumen/' . $dokumen['berkas'], 'uploads/alumni_dokumen', $id_alumni);
                $dokumen_insert = [
                    'id_alumni' => $id_alumni,
                    'id_jenis_dokumen' => isset($dokumen['id_jenis_dokumen']) ? $dokumen['id_jenis_dokumen'] : null,
                    'nomor_dokumen' => isset($dokumen['nomor_dokumen']) ? $dokumen['nomor_dokumen'] : null,
                    'tanggal_dokumen' => isset($dokumen['tanggal_dokumen']) ? $dokumen['tanggal_dokumen'] : null,
                    'berkas' => $berkas,
                    'keterangan' => isset($dokumen['keterangan']) ? $dokumen['keterangan'] : null,
                    'created_at' => isset($dokumen['created_at']) ? $dokumen['created_at'] : date('Y-m-d H:i:s'),
                    'updated_at' => isset($dokumen['updated_at']) ? $dokumen['updated_at'] : date('Y-m-d H:i:s'),
                ];
                if (in_array('id_dokumen_asal', $alumni_dokumen_fields, true)) {
                    $dokumen_insert['id_dokumen_asal'] = isset($dokumen['id_dokumen']) ? $dokumen['id_dokumen'] : null;
                }
                $this->db->insert('alumni_dokumen', $dokumen_insert);
            }
            $this->db->delete('siswa_dokumen', ['id_siswa' => $id_siswa]);
        }

        // Move pembelajaran_siswa
        if ($this->db->table_exists('pembelajaran_siswa') && $this->db->table_exists('alumni_pembelajaran_siswa')) {
            $alumni_ps_fields = $this->db->list_fields('alumni_pembelajaran_siswa');
            foreach ($this->db->get_where('pembelajaran_siswa', ['peserta_didik_id' => (string) $id_siswa])->result_array() as $pembelajaran) {
                unset($pembelajaran['id_pembelajaran_siswa']);
                unset($pembelajaran['id_alumni_pembelajaran_siswa']);
                $ps_insert = [];
                foreach ($pembelajaran as $f => $v) {
                    if (in_array($f, $alumni_ps_fields, true)) {
                        $ps_insert[$f] = $v;
                    }
                }
                if (in_array('id_alumni', $alumni_ps_fields, true)) {
                    $ps_insert['id_alumni'] = (string) $id_alumni;
                }
                if (in_array('id_siswa_asal', $alumni_ps_fields, true)) {
                    $ps_insert['id_siswa_asal'] = $id_siswa;
                }
                $this->db->insert('alumni_pembelajaran_siswa', $ps_insert);
            }
            $this->db->delete('pembelajaran_siswa', ['peserta_didik_id' => (string) $id_siswa]);
        }

        // Move nilai_siswa
        if ($this->db->table_exists('nilai_siswa') && $this->db->table_exists('alumni_nilai_siswa')) {
            $alumni_nilai_fields = $this->db->list_fields('alumni_nilai_siswa');
            foreach ($this->db->get_where('nilai_siswa', ['id_siswa' => (int) $id_siswa])->result_array() as $nilai) {
                unset($nilai['id_nilai_siswa']);
                unset($nilai['id_alumni_nilai_siswa']);
                $nilai_insert = [];
                foreach ($nilai as $f => $v) {
                    if (in_array($f, $alumni_nilai_fields, true)) {
                        $nilai_insert[$f] = $v;
                    }
                }
                if (in_array('id_alumni', $alumni_nilai_fields, true)) {
                    $nilai_insert['id_alumni'] = $id_alumni;
                }
                if (in_array('id_siswa_asal', $alumni_nilai_fields, true)) {
                    $nilai_insert['id_siswa_asal'] = $id_siswa;
                }
                $this->db->insert('alumni_nilai_siswa', $nilai_insert);
            }
            $this->db->delete('nilai_siswa', ['id_siswa' => (int) $id_siswa]);
        }

        // Bersihkan tabel child lainnya yang berelasi dengan id_siswa agar tidak terjadi foreign key error
        if ($this->db->table_exists('pesantren_rombel_siswa')) {
            $this->db->delete('pesantren_rombel_siswa', ['id_siswa' => (int) $id_siswa]);
        }
        if ($this->db->table_exists('kelas_jauh_siswa')) {
            $this->db->delete('kelas_jauh_siswa', ['id_siswa' => (int) $id_siswa]);
        }
        if ($this->db->table_exists('siswa_rekam_medis')) {
            $this->db->delete('siswa_rekam_medis', ['id_siswa' => (int) $id_siswa]);
        }
        if ($this->db->table_exists('siswa_prestasi')) {
            $this->db->delete('siswa_prestasi', ['id_siswa' => (int) $id_siswa]);
        }

        // Delete from siswa
        $this->db->delete('siswa', ['id_siswa' => $id_siswa]);

        $this->db->trans_complete();
        return $this->db->trans_status() ? $id_alumni : null;
    }

    public function getRombelOptions()
    {
        $options = [];
        if ($this->db->table_exists('pembelajaran')) {
            $this->db->select('DISTINCT(CONCAT(IFNULL(l.nama_lembaga_singkat, l.nama_lembaga), " - ", t.nama_tingkat, " - ", r.nama_rombel)) AS full_rombel');
            $this->db->from('pembelajaran p');
            $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga', 'left');
            $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
            $this->db->join('rombel r', 'r.id_rombel = p.id_rombel', 'left');
            $this->db->where('r.nama_rombel IS NOT NULL', null, false);
            $this->db->order_by('full_rombel', 'ASC');
            $res = $this->db->get()->result();
            foreach ($res as $r) {
                if (!empty($r->full_rombel) && !in_array(trim($r->full_rombel), $options, true)) {
                    $options[] = trim($r->full_rombel);
                }
            }
        }

        if ($this->db->table_exists('rombel')) {
            $rombels = $this->db->get_where('rombel', ['status' => 'Aktif'])->result();
            foreach ($rombels as $r) {
                if (!empty($r->nama_rombel) && !in_array(trim($r->nama_rombel), $options, true)) {
                    $options[] = trim($r->nama_rombel);
                }
            }
        }

        return $options;
    }

    private function getPembelajaranTerakhirUntukAlumni($id_siswa)
    {
        $this->db->select('l.nama_lembaga, t.nama_tingkat, r.nama_rombel');
        $this->db->from('pembelajaran_siswa ps');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = ps.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga', 'left');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel', 'left');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran', 'left');
        $this->db->where('ps.peserta_didik_id', (string) $id_siswa);
        $this->db->order_by('tp.id_tahun_pelajaran', 'DESC');
        $row = $this->db->get()->row();

        if (!$row) {
            return ['sekolah' => '', 'rombel' => ''];
        }

        $rombel = trim((string) $row->nama_tingkat);
        $rombel = $rombel !== '' ? $rombel . ' - ' . $row->nama_rombel : $row->nama_rombel;
        return [
            'sekolah' => $row->nama_lembaga,
            'rombel' => $rombel,
        ];
    }

    private function moveUploadedFile($source_relative_path, $target_relative_dir, $id_alumni)
    {
        $source = FCPATH . $source_relative_path;
        $original = basename($source_relative_path);
        if ($original === '' || !is_file($source)) {
            return $original;
        }

        $target_dir = FCPATH . trim($target_relative_dir, '/\\') . DIRECTORY_SEPARATOR;
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $target_name = 'alumni-' . $id_alumni . '-' . uniqid('', true) . '-' . $original;
        $target = $target_dir . $target_name;
        if (rename($source, $target)) {
            return $target_name;
        }

        return $original;
    }
}
