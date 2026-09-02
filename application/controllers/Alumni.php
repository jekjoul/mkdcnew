<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Alumni extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureAlumniTables();
    }

    public function index()
    {
        ifPermissions('alumni_list');
        $this->page_data['page']->title = 'Alumni';
        $this->page_data['page']->titleUrl = 'alumni';
        $this->page_data['page']->subtitle = 'Data Alumni';
        $this->page_data['page']->subtitleUrl = 'alumni';
        $this->page_data['page']->icon = 'solar:archive-linear';

        $this->db->order_by('nama_siswa', 'ASC');
        $this->page_data['alumni'] = $this->db->get('alumni')->result();
        $this->load->view('alumni/list', $this->page_data);
    }

    public function detail($id = null)
    {
        if (!$id) {
            redirect('alumni');
        }

        $row = $this->db->get_where('alumni', ['id_alumni' => $id])->row();
        if (!$row) {
            show_404();
        }

        $this->page_data['page']->title = 'Alumni';
        $this->page_data['page']->titleUrl = 'alumni';
        $this->page_data['page']->subtitle = $row->nama_siswa;
        $this->page_data['page']->subtitleUrl = 'alumni/detail/' . $id;
        $this->page_data['page']->icon = 'solar:archive-linear';
        $this->page_data['row'] = $row;
        $this->page_data['foto'] = $this->db->get_where('alumni_foto', ['id_alumni' => $id])->result();
        $this->db->order_by('nama_jenis_dokumen', 'ASC');
        $this->page_data['jenis_dokumen'] = $this->db->get_where('master_jenis_dokumen_siswa', ['status' => 'Aktif'])->result();

        $this->db->select('alumni_dokumen.*, master_jenis_dokumen_siswa.nama_jenis_dokumen');
        $this->db->from('alumni_dokumen');
        $this->db->join('master_jenis_dokumen_siswa', 'master_jenis_dokumen_siswa.id_jenis_dokumen = alumni_dokumen.id_jenis_dokumen', 'left');
        $this->db->where('alumni_dokumen.id_alumni', $id);
        $this->db->order_by('master_jenis_dokumen_siswa.nama_jenis_dokumen', 'ASC');
        $this->page_data['dokumen'] = $this->db->get()->result();

        $this->page_data['riwayat_pembelajaran'] = $this->getRiwayatPembelajaran($id, isset($row->id_siswa_asal) ? $row->id_siswa_asal : null);

        $this->load->view('alumni/detail', $this->page_data);
    }

    public function kembalikan($id_alumni)
    {
        postAllowed();
        $alumni = $this->db->get_where('alumni', ['id_alumni' => (int) $id_alumni])->row_array();
        if (!$alumni) {
            show_404();
        }

        if (!empty($alumni['id_siswa_kembali'])) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Alumni ini sudah pernah dikembalikan menjadi siswa.');
            redirect('siswa/detail/' . $alumni['id_siswa_kembali']);
            return;
        }

        $existing = $this->findExistingActiveSiswa($alumni);
        if ($existing) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Siswa aktif dengan NISN/NIK yang sama sudah ada: ' . $existing->nama_siswa);
            redirect('siswa/detail/' . $existing->id_siswa);
            return;
        }

        $id_siswa = $this->restoreAlumniToSiswa($alumni);
        if ($id_siswa) {
            $this->activity_model->add(logged('name') . ' Mengembalikan alumni menjadi siswa: ' . $alumni['nama_siswa'], logged('id'));
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Alumni berhasil dikembalikan menjadi siswa aktif.');
            redirect('siswa/detail/' . $id_siswa);
            return;
        }

        $this->session->set_flashdata('alert-type', 'danger');
        $this->session->set_flashdata('alert', 'Gagal mengembalikan alumni menjadi siswa.');
        redirect('alumni/detail/' . $id_alumni);
    }

    public function dokumenSimpan($id_alumni)
    {
        postAllowed();
        $alumni = $this->db->get_where('alumni', ['id_alumni' => $id_alumni])->row();
        if (!$alumni) {
            show_404();
        }

        $upload = $this->uploadDokumen($id_alumni);
        if (!$upload['status']) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', $upload['message']);
            redirect('alumni/detail/' . $id_alumni);
        }

        $data = $this->dokumenData($id_alumni);
        $data['berkas'] = $upload['file_name'];
        $this->db->insert('alumni_dokumen', $data);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Dokumen Alumni Berhasil Ditambahkan');
        redirect('alumni/detail/' . $id_alumni);
    }

    public function dokumenUpdate($id_dokumen)
    {
        postAllowed();
        $dokumen = $this->db->get_where('alumni_dokumen', ['id_dokumen_alumni' => $id_dokumen])->row();
        if (!$dokumen) {
            show_404();
        }

        $data = $this->dokumenData($dokumen->id_alumni);
        if (!empty($_FILES['berkas']['name'])) {
            $upload = $this->uploadDokumen($dokumen->id_alumni);
            if (!$upload['status']) {
                $this->session->set_flashdata('alert-type', 'warning');
                $this->session->set_flashdata('alert', $upload['message']);
                redirect('alumni/detail/' . $dokumen->id_alumni);
            }
            $data['berkas'] = $upload['file_name'];
        }

        $this->db->where('id_dokumen_alumni', $id_dokumen);
        if ($this->db->update('alumni_dokumen', $data) && !empty($data['berkas'])) {
            $this->hapusFile('uploads/alumni_dokumen/' . $dokumen->berkas);
        }
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Dokumen Alumni Berhasil Diperbarui');
        redirect('alumni/detail/' . $dokumen->id_alumni);
    }

    public function jenisDokumenSimpan()
    {
        postAllowed();
        $nama = trim((string) post('nama_jenis_dokumen'));
        if ($nama === '') {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => false, 'message' => 'Nama jenis dokumen wajib diisi']));
            return;
        }
        $existing = $this->db->get_where('master_jenis_dokumen_siswa', ['nama_jenis_dokumen' => $nama])->row();
        if ($existing) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => true, 'id' => $existing->id_jenis_dokumen, 'nama' => $existing->nama_jenis_dokumen]));
            return;
        }
        $this->db->insert('master_jenis_dokumen_siswa', ['nama_jenis_dokumen' => $nama, 'status' => 'Aktif']);
        $this->output->set_content_type('application/json')->set_output(json_encode(['status' => true, 'id' => $this->db->insert_id(), 'nama' => $nama]));
    }

    public function validasi_ajax($id = null)
    {
        if (!$id) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => false, 'message' => 'ID Alumni tidak valid']));
            return;
        }

        $row = $this->db->get_where('alumni', ['id_alumni' => (int) $id])->row();
        if (!$row) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => false, 'message' => 'Data Alumni tidak ditemukan']));
            return;
        }

        // Ambil foto alumni jika ada
        $foto = $this->db->get_where('alumni_foto', ['id_alumni' => (int) $id])->row();
        $foto_url = assets_url('images/user-grid/siswa.jpg');
        if ($foto && !empty($foto->foto)) {
            $path1 = 'uploads/alumni_foto/' . $foto->foto;
            $path2 = 'uploads/siswa_foto/' . $foto->foto;
            if (is_file(FCPATH . $path1)) {
                $foto_url = base_url($path1);
            } elseif (is_file(FCPATH . $path2)) {
                $foto_url = base_url($path2);
            }
        }

        $this->load->model('Alumni_model');
        $rombel_options = $this->Alumni_model->getRombelOptions();

        $data = [
            'status' => true,
            'alumni' => [
                'id_alumni' => $row->id_alumni,
                'nama_siswa' => $row->nama_siswa,
                'nisn' => $row->nisn ?: '-',
                'nipd' => $row->nipd ?: '-',
                'nik' => $row->nik ?: '-',
                'jenis_kelamin' => $row->jenis_kelamin ?: '-',
                'tempat_lahir' => $row->tempat_lahir ?: '-',
                'tanggal_lahir' => !empty($row->tanggal_lahir) ? tanggal_indo($row->tanggal_lahir) : '-',
                'sekolah_terakhir' => $row->sekolah_terakhir ?: ($row->sekolah_asal ?: '-'),
                'rombel_terakhir' => $row->rombel_terakhir ?: ($row->rombel ?: ''),
                'status_alumni' => $row->status_alumni ?: ($row->status_keaktifan ?: 'Lulus'),
                'tanggal_alumni' => !empty($row->tanggal_alumni) ? $row->tanggal_alumni : date('Y-m-d'),
                'status_validasi' => (isset($row->status_validasi) && $row->status_validasi) ? $row->status_validasi : 'Moderasi',
                'keterangan_validasi' => isset($row->keterangan_validasi) ? $row->keterangan_validasi : '',
                'foto_url' => $foto_url,
            ],
            'rombel_options' => $rombel_options,
            'status_options' => ['Lulus', 'Mutasi', 'Mengundurkan Diri', 'Dikeluarkan', 'Meninggal Dunia', 'Pindah']
        ];

        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    public function proses_validasi($id = null)
    {
        postAllowed();
        if (!$id) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => false, 'message' => 'ID Alumni tidak valid']));
            return;
        }

        $alumni = $this->db->get_where('alumni', ['id_alumni' => (int) $id])->row();
        if (!$alumni) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => false, 'message' => 'Data Alumni tidak ditemukan']));
            return;
        }

        $rombel_terakhir = trim((string) post('rombel_terakhir'));
        $tanggal_alumni = post('tanggal_alumni') ?: date('Y-m-d');
        $status_alumni = post('status_alumni') ?: 'Lulus';
        $keterangan_validasi = trim((string) post('keterangan_validasi'));

        $update_data = [
            'rombel_terakhir' => $rombel_terakhir,
            'tanggal_alumni' => $tanggal_alumni,
            'status_alumni' => $status_alumni,
            'status_keaktifan' => $status_alumni,
            'status_validasi' => 'Valid',
            'keterangan_validasi' => $keterangan_validasi,
            'validated_by' => logged('id'),
            'validated_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->where('id_alumni', (int) $id);
        $res = $this->db->update('alumni', $update_data);

        if ($res) {
            $this->activity_model->add(logged('name') . ' Memvalidasi alumni: ' . $alumni->nama_siswa . ' (Status: ' . $status_alumni . ')', logged('id'));
            
            if ($this->input->is_ajax_request()) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => true,
                    'message' => 'Alumni ' . $alumni->nama_siswa . ' berhasil divalidasi!'
                ]));
                return;
            }

            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Alumni ' . $alumni->nama_siswa . ' Berhasil Divalidasi');
            redirect('alumni');
        } else {
            if ($this->input->is_ajax_request()) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => false,
                    'message' => 'Gagal memvalidasi data alumni.'
                ]));
                return;
            }

            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal memvalidasi data alumni.');
            redirect('alumni');
        }
    }

    public function edit($id = null)
    {
        if (!$id) {
            redirect('alumni');
        }

        $row = $this->db->get_where('alumni', ['id_alumni' => (int) $id])->row();
        if (!$row) {
            show_404();
        }

        $this->page_data['page']->title = 'Alumni';
        $this->page_data['page']->titleUrl = 'alumni';
        $this->page_data['page']->subtitle = 'Edit Alumni: ' . $row->nama_siswa;
        $this->page_data['page']->subtitleUrl = 'alumni/edit/' . $id;
        $this->page_data['page']->icon = 'solar:archive-linear';
        $this->page_data['row'] = $row;
        
        $this->load->model('Alumni_model');
        $this->page_data['rombel_options'] = $this->Alumni_model->getRombelOptions();
        $this->page_data['lembaga_list'] = $this->db->order_by('nama_lembaga', 'ASC')->get('lembaga')->result();
        
        $this->load->view('alumni/edit', $this->page_data);
    }

    public function update($id = null)
    {
        postAllowed();
        if (!$id) {
            redirect('alumni');
        }

        $alumni = $this->db->get_where('alumni', ['id_alumni' => (int) $id])->row();
        if (!$alumni) {
            show_404();
        }

        $alumni_fields = $this->db->list_fields('alumni');
        $data = [];
        $posted = $this->input->post(null, true);

        foreach ($posted as $key => $val) {
            if (in_array($key, $alumni_fields, true) && $key !== 'id_alumni') {
                $data[$key] = $val !== '' ? $val : null;
            }
        }

        if (isset($data['status_alumni']) && !empty($data['status_alumni'])) {
            $data['status_keaktifan'] = $data['status_alumni'];
        }

        $this->db->where('id_alumni', (int) $id);
        $this->db->update('alumni', $data);

        $this->activity_model->add(logged('name') . ' Memperbarui data alumni: ' . $alumni->nama_siswa, logged('id'));
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Data Alumni Berhasil Diperbarui');
        redirect('alumni/detail/' . $id);
    }

    private function ensureAlumniTables()
    {
        $this->load->model('Alumni_model');
        $this->Alumni_model->ensureAlumniTables();
    }

    private function dokumenData($id_alumni)
    {
        return [
            'id_alumni' => $id_alumni,
            'id_jenis_dokumen' => post('id_jenis_dokumen'),
            'nomor_dokumen' => post('nomor_dokumen') ?: null,
            'tanggal_dokumen' => post('tanggal_dokumen') ?: null,
            'keterangan' => post('keterangan') ?: null,
        ];
    }

    private function uploadDokumen($id_alumni)
    {
        if (empty($_FILES['berkas']['name'])) {
            return ['status' => false, 'message' => 'Berkas dokumen wajib diunggah'];
        }
        $path = './uploads/alumni_dokumen/';
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
        $this->load->library('upload');
        $this->upload->initialize([
            'upload_path' => $path,
            'allowed_types' => 'pdf|jpg|jpeg|png',
            'max_size' => 5120,
            'file_name' => 'alumni-' . $id_alumni . '-' . time(),
            'overwrite' => false,
        ]);
        if (!$this->upload->do_upload('berkas')) {
            return ['status' => false, 'message' => strip_tags($this->upload->display_errors())];
        }
        $data = $this->upload->data();
        return ['status' => true, 'file_name' => $data['file_name']];
    }

    private function hapusFile($relative_path)
    {
        $path = FCPATH . $relative_path;
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function findExistingActiveSiswa($alumni)
    {
        if (empty($alumni['nisn']) && empty($alumni['nik'])) {
            return null;
        }

        $this->db->group_start();
        if (!empty($alumni['nisn'])) {
            $this->db->or_where('nisn', $alumni['nisn']);
        }
        if (!empty($alumni['nik'])) {
            $this->db->or_where('nik', $alumni['nik']);
        }
        $this->db->group_end();
        $this->db->where('status_keaktifan', 'Aktif');
        return $this->db->get('siswa')->row();
    }

    private function restoreAlumniToSiswa($alumni)
    {
        $siswa_fields = $this->db->list_fields('siswa');
        $siswa_data = [];
        $skip = [
            'id_alumni',
            'id_siswa_asal',
            'status_alumni',
            'tanggal_alumni',
            'sekolah_terakhir',
            'rombel_terakhir',
            'created_from_siswa_at',
            'id_siswa_kembali',
            'tanggal_kembali',
        ];

        foreach ($alumni as $field => $value) {
            if (!in_array($field, $skip, true) && in_array($field, $siswa_fields, true)) {
                $siswa_data[$field] = $value;
            }
        }

        $tanggal_kembali = post('tanggal_kembali') ?: date('Y-m-d');
        $siswa_data['status_keaktifan'] = 'Aktif';
        $siswa_data['status_pendaftaran'] = post('status_pendaftaran') ?: 'Kembali';
        if (empty($siswa_data['tanggal_pendaftaran']) || $siswa_data['tanggal_pendaftaran'] === '0000-00-00') {
            $siswa_data['tanggal_pendaftaran'] = $tanggal_kembali;
        }
        $siswa_data['rombel'] = null;
        $siswa_data['nipd'] = post('nipd') !== false ? post('nipd') : (isset($alumni['nipd']) ? $alumni['nipd'] : null);
        if (in_array('id_alumni_asal', $siswa_fields, true)) {
            $siswa_data['id_alumni_asal'] = (int) $alumni['id_alumni'];
        }
        if (in_array('tanggal_kembali', $siswa_fields, true)) {
            $siswa_data['tanggal_kembali'] = $tanggal_kembali;
        }

        $this->db->trans_start();
        $this->db->insert('siswa', $siswa_data);
        $id_siswa = $this->db->insert_id();

        foreach ($this->db->get_where('alumni_foto', ['id_alumni' => (int) $alumni['id_alumni']])->result_array() as $foto) {
            $file = $this->copyAlumniFile('uploads/alumni_foto/' . $foto['foto'], 'uploads/siswa_foto', 'siswa-' . $id_siswa . '-kembali');
            if ($file) {
                $this->db->insert('siswa_foto', [
                    'id_siswa' => $id_siswa,
                    'foto' => $file,
                    'label' => $foto['label'] ?: 'Foto Kembali',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        foreach ($this->db->get_where('alumni_dokumen', ['id_alumni' => (int) $alumni['id_alumni']])->result_array() as $dokumen) {
            $file = !empty($dokumen['berkas']) ? $this->copyAlumniFile('uploads/alumni_dokumen/' . $dokumen['berkas'], 'uploads/siswa_dokumen', 'siswa-' . $id_siswa . '-kembali') : null;
            if (!$file) {
                continue;
            }
            $this->db->insert('siswa_dokumen', [
                'id_siswa' => $id_siswa,
                'id_jenis_dokumen' => (int) $dokumen['id_jenis_dokumen'],
                'nomor_dokumen' => $dokumen['nomor_dokumen'],
                'tanggal_dokumen' => $dokumen['tanggal_dokumen'],
                'berkas' => $file,
                'keterangan' => $dokumen['keterangan'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        foreach ($this->db->get_where('alumni_pembelajaran_siswa', ['id_alumni' => (string) $alumni['id_alumni']])->result_array() as $pembelajaran) {
            unset($pembelajaran['id_alumni_pembelajaran_siswa']);
            $pembelajaran['peserta_didik_id'] = (string) $id_siswa;
            unset($pembelajaran['id_alumni']);
            unset($pembelajaran['id_siswa_asal']);
            $this->db->insert('pembelajaran_siswa', $pembelajaran);
        }

        foreach ($this->db->get_where('alumni_nilai_siswa', ['id_alumni' => (int) $alumni['id_alumni']])->result_array() as $nilai) {
            unset($nilai['id_alumni_nilai_siswa']);
            $nilai['id_siswa'] = (int) $id_siswa;
            unset($nilai['id_alumni']);
            unset($nilai['id_siswa_asal']);
            $this->db->insert('nilai_siswa', $nilai);
        }

        $this->db->delete('alumni_foto', ['id_alumni' => (int) $alumni['id_alumni']]);
        $this->db->delete('alumni_dokumen', ['id_alumni' => (int) $alumni['id_alumni']]);
        $this->db->delete('alumni_pembelajaran_siswa', ['id_alumni' => (string) $alumni['id_alumni']]);
        $this->db->delete('alumni_nilai_siswa', ['id_alumni' => (int) $alumni['id_alumni']]);
        $this->db->delete('alumni', ['id_alumni' => (int) $alumni['id_alumni']]);

        $this->db->trans_complete();
        return $this->db->trans_status() ? $id_siswa : null;
    }

    private function copyAlumniFile($relative_source, $target_dir, $prefix)
    {
        $source = FCPATH . $relative_source;
        if (!is_file($source)) {
            $fallback = str_replace(['uploads/alumni_foto/', 'uploads/alumni_dokumen/'], ['uploads/siswa_foto/', 'uploads/siswa_dokumen/'], $relative_source);
            $source = FCPATH . $fallback;
            if (!is_file($source)) {
                return null;
            }
        }

        $target_path = FCPATH . trim($target_dir, '/\\') . '/';
        if (!is_dir($target_path)) {
            mkdir($target_path, 0777, true);
        }

        $extension = pathinfo($source, PATHINFO_EXTENSION);
        $file_name = $prefix . '-' . uniqid() . ($extension ? '.' . $extension : '');
        return copy($source, $target_path . $file_name) ? $file_name : null;
    }

    public function getRiwayatPembelajaran($id_alumni, $id_siswa_asal = null)
    {
        $id_alumni = (int) $id_alumni;
        $id_siswa_asal = (int) $id_siswa_asal;

        $pembelajaran_ids = [];

        // 1. Dari alumni_pembelajaran_siswa
        if ($this->db->table_exists('alumni_pembelajaran_siswa')) {
            $this->db->select('id_pembelajaran');
            $this->db->group_start();
            $this->db->where('id_alumni', (string) $id_alumni);
            if ($id_siswa_asal > 0) {
                $this->db->or_where('id_siswa_asal', $id_siswa_asal);
            }
            $this->db->group_end();
            foreach ($this->db->get('alumni_pembelajaran_siswa')->result() as $r) {
                if (!empty($r->id_pembelajaran)) {
                    $pembelajaran_ids[] = (int) $r->id_pembelajaran;
                }
            }
        }

        // 2. Dari pembelajaran_siswa
        if ($this->db->table_exists('pembelajaran_siswa')) {
            $this->db->select('id_pembelajaran');
            $this->db->group_start();
            $this->db->where('peserta_didik_id', (string) $id_alumni);
            if ($id_siswa_asal > 0) {
                $this->db->or_where('peserta_didik_id', (string) $id_siswa_asal);
            }
            $this->db->group_end();
            foreach ($this->db->get('pembelajaran_siswa')->result() as $r) {
                if (!empty($r->id_pembelajaran)) {
                    $pembelajaran_ids[] = (int) $r->id_pembelajaran;
                }
            }
        }

        // 3. Dari alumni_nilai_siswa
        if ($this->db->table_exists('alumni_nilai_siswa') && $this->db->table_exists('pembelajaran_mapel')) {
            $this->db->select('pm.id_pembelajaran');
            $this->db->from('alumni_nilai_siswa ans');
            $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = ans.id_pembelajaran_mapel');
            $this->db->group_start();
            $this->db->where('ans.id_alumni', $id_alumni);
            if ($id_siswa_asal > 0) {
                $this->db->or_where('ans.id_siswa_asal', $id_siswa_asal);
            }
            $this->db->group_end();
            foreach ($this->db->get()->result() as $r) {
                if (!empty($r->id_pembelajaran)) {
                    $pembelajaran_ids[] = (int) $r->id_pembelajaran;
                }
            }
        }

        // 4. Dari nilai_siswa
        if ($this->db->table_exists('nilai_siswa') && $this->db->table_exists('pembelajaran_mapel')) {
            $this->db->select('pm.id_pembelajaran');
            $this->db->from('nilai_siswa ns');
            $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = ns.id_pembelajaran_mapel');
            $this->db->group_start();
            $this->db->where('ns.id_siswa', $id_alumni);
            if ($id_siswa_asal > 0) {
                $this->db->or_where('ns.id_siswa', $id_siswa_asal);
            }
            $this->db->group_end();
            foreach ($this->db->get()->result() as $r) {
                if (!empty($r->id_pembelajaran)) {
                    $pembelajaran_ids[] = (int) $r->id_pembelajaran;
                }
            }
        }

        $pembelajaran_ids = array_unique($pembelajaran_ids);
        if (empty($pembelajaran_ids)) {
            return [];
        }

        $this->db->select('p.id_pembelajaran, p.id_lembaga, p.id_tahun_pelajaran, p.id_tingkat_sekolah, p.id_rombel,
                           l.nama_lembaga, l.nama_lembaga_singkat,
                           tp.tahun_pelajaran, tp.semester,
                           t.nama_tingkat, r.nama_rombel,
                           ptk.nama_ptk as wali_kelas');
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga', 'left');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran', 'left');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel', 'left');
        $this->db->join('ptk', 'ptk.id_ptk = p.id_ptk_wali', 'left');
        $this->db->where_in('p.id_pembelajaran', $pembelajaran_ids);
        $this->db->order_by('tp.id_tahun_pelajaran', 'DESC');
        $this->db->order_by('p.id_pembelajaran', 'DESC');
        return $this->db->get()->result();
    }

    public function getRekamDidikDetail($id_alumni, $id_pembelajaran, $id_siswa_asal = null)
    {
        $id_alumni = (int) $id_alumni;
        $id_pembelajaran = (int) $id_pembelajaran;
        $id_siswa_asal = (int) $id_siswa_asal;

        // 1. Info Pembelajaran
        $this->db->select('p.*, l.nama_lembaga, l.nama_lembaga_singkat, tp.tahun_pelajaran, tp.semester, t.nama_tingkat, r.nama_rombel, ptk.nama_ptk as wali_kelas');
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga', 'left');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran', 'left');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel', 'left');
        $this->db->join('ptk', 'ptk.id_ptk = p.id_ptk_wali', 'left');
        $this->db->where('p.id_pembelajaran', $id_pembelajaran);
        $pembelajaran = $this->db->get()->row();

        if (!$pembelajaran) {
            return null;
        }

        // 2. Daftar Nilai Mapel
        $this->db->select('pm.id_pembelajaran_mapel, m.nama_mapel, m.mapel_singkat, ptk.nama_ptk as guru_pengampu,
                           ans.nilai_harian as ans_harian, ans.nilai_psts as ans_psts, ans.nilai_psas as ans_psas, ans.nilai_rapor as ans_rapor,
                           ns.nilai_harian as ns_harian, ns.nilai_psts as ns_psts, ns.nilai_psas as ns_psas, ns.nilai_rapor as ns_rapor');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel', 'left');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        
        $join_ans = 'ans.id_pembelajaran_mapel = pm.id_pembelajaran_mapel AND (ans.id_alumni = ' . $id_alumni;
        if ($id_siswa_asal > 0) {
            $join_ans .= ' OR ans.id_siswa_asal = ' . $id_siswa_asal;
        }
        $join_ans .= ')';
        $this->db->join('alumni_nilai_siswa ans', $join_ans, 'left');

        $join_ns = 'ns.id_pembelajaran_mapel = pm.id_pembelajaran_mapel AND (ns.id_siswa = ' . $id_alumni;
        if ($id_siswa_asal > 0) {
            $join_ns .= ' OR ns.id_siswa = ' . $id_siswa_asal;
        }
        $join_ns .= ')';
        $this->db->join('nilai_siswa ns', $join_ns, 'left');

        $this->db->where('pm.id_pembelajaran', $id_pembelajaran);
        $this->db->order_by('m.nama_mapel', 'ASC');
        $raw_nilai = $this->db->get()->result();

        $nilai_list = [];
        foreach ($raw_nilai as $n) {
            $harian = $n->ans_harian !== null ? $n->ans_harian : $n->ns_harian;
            $psts   = $n->ans_psts !== null ? $n->ans_psts : $n->ns_psts;
            $psas   = $n->ans_psas !== null ? $n->ans_psas : $n->ns_psas;
            $rapor  = $n->ans_rapor !== null ? $n->ans_rapor : $n->ns_rapor;

            $nilai_list[] = [
                'id_pembelajaran_mapel' => $n->id_pembelajaran_mapel,
                'nama_mapel'            => $n->nama_mapel ?: '-',
                'mapel_singkat'         => $n->mapel_singkat ?: '-',
                'guru_pengampu'         => $n->guru_pengampu ?: '-',
                'nilai_harian'          => $harian !== null && $harian !== '' ? $harian : '-',
                'nilai_psts'            => $psts !== null && $psts !== '' ? $psts : '-',
                'nilai_psas'            => $psas !== null && $psas !== '' ? $psas : '-',
                'nilai_rapor'           => $rapor !== null && $rapor !== '' ? $rapor : '-',
            ];
        }

        // 3. Catatan Pelanggaran Kedisiplinan
        $pelanggaran_list = [];
        if ($this->db->table_exists('kedisiplinan_pelanggaran_siswa')) {
            $this->db->select('kp.*, kk.nama_pelanggaran, kk.bobot_poin');
            $this->db->from('kedisiplinan_pelanggaran_siswa kp');
            $this->db->join('kedisiplinan_kategori_pelanggaran kk', 'kk.id_kategori = kp.id_kategori', 'left');
            $this->db->group_start();
            $this->db->where('kp.id_siswa', $id_alumni);
            if ($id_siswa_asal > 0) {
                $this->db->or_where('kp.id_siswa', $id_siswa_asal);
            }
            $this->db->group_end();
            $this->db->order_by('kp.tanggal_pelanggaran', 'DESC');
            $raw_pelanggaran = $this->db->get()->result();

            foreach ($raw_pelanggaran as $p) {
                $pelanggaran_list[] = [
                    'id_pelanggaran_siswa' => $p->id_pelanggaran_siswa,
                    'tanggal'              => $p->tanggal_pelanggaran,
                    'nama_pelanggaran'     => $p->nama_pelanggaran ?: ($p->catatan ?: 'Pelanggaran Kedisiplinan'),
                    'bobot_poin'           => $p->bobot_poin ?: 0,
                    'catatan'              => $p->catatan ?: '-',
                    'tindak_lanjut'        => $p->tindak_lanjut ?: '-',
                    'pelapor'              => isset($p->pelapor) ? $p->pelapor : '-',
                ];
            }
        }

        // 4. Presensi / Kehadiran Siswa
        $hadir = 0; $izin = 0; $sakit = 0; $alpa = 0;
        if ($this->db->table_exists('presensi_agenda_siswa') && $this->db->table_exists('agenda_pembelajaran')) {
            $this->db->select('pas.status, COUNT(*) as total');
            $this->db->from('presensi_agenda_siswa pas');
            $this->db->join('agenda_pembelajaran ap', 'ap.id_agenda = pas.id_agenda');
            $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = ap.id_pembelajaran_mapel');
            $this->db->where('pm.id_pembelajaran', $id_pembelajaran);
            $this->db->group_start();
            $this->db->where('pas.id_siswa', $id_alumni);
            if ($id_siswa_asal > 0) {
                $this->db->or_where('pas.id_siswa', $id_siswa_asal);
            }
            $this->db->group_end();
            $this->db->group_by('pas.status');
            $rows_presensi = $this->db->get()->result();

            foreach ($rows_presensi as $rp) {
                $st = strtolower(trim((string)$rp->status));
                if ($st === 'hadir') $hadir += (int)$rp->total;
                elseif ($st === 'izin') $izin += (int)$rp->total;
                elseif ($st === 'sakit') $sakit += (int)$rp->total;
                elseif ($st === 'alpa' || $st === 'tanpa keterangan') $alpa += (int)$rp->total;
            }
        }

        if (($hadir + $izin + $sakit + $alpa) === 0 && $this->db->table_exists('presensi_override')) {
            $this->db->select('status, COUNT(*) as total');
            $this->db->from('presensi_override');
            $this->db->group_start();
            $this->db->where('id_user', $id_alumni);
            if ($id_siswa_asal > 0) {
                $this->db->or_where('id_user', $id_siswa_asal);
            }
            $this->db->group_end();
            $this->db->where('tipe_user', 'siswa');
            $this->db->group_by('status');
            $rows_ov = $this->db->get()->result();

            foreach ($rows_ov as $rp) {
                $st = strtolower(trim((string)$rp->status));
                if ($st === 'hadir') $hadir += (int)$rp->total;
                elseif ($st === 'izin') $izin += (int)$rp->total;
                elseif ($st === 'sakit') $sakit += (int)$rp->total;
                elseif ($st === 'alpa' || $st === 'tanpa keterangan') $alpa += (int)$rp->total;
            }
        }

        $total_presensi = $hadir + $izin + $sakit + $alpa;
        $persentase_hadir = $total_presensi > 0 ? round(($hadir / $total_presensi) * 100, 1) : 100;

        return [
            'pembelajaran' => $pembelajaran,
            'nilai' => $nilai_list,
            'pelanggaran' => $pelanggaran_list,
            'presensi' => [
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpa' => $alpa,
                'total' => $total_presensi,
                'persentase' => $persentase_hadir . '%',
            ],
        ];
    }

    public function rekam_didik_detail_ajax($id_alumni, $id_pembelajaran)
    {
        $alumni = $this->db->get_where('alumni', ['id_alumni' => (int) $id_alumni])->row();
        if (!$alumni) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => false, 'message' => 'Alumni tidak ditemukan']));
            return;
        }

        $data = $this->getRekamDidikDetail($id_alumni, $id_pembelajaran, isset($alumni->id_siswa_asal) ? $alumni->id_siswa_asal : null);
        if (!$data) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status' => false, 'message' => 'Data rekam didik pembelajaran tidak ditemukan']));
            return;
        }

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => true,
            'data'   => $data,
        ]));
    }
}
