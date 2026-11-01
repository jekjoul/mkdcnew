<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Kepanitiaan extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('kepanitiaan_model');
        $this->ensurePermissions();
    }

    private function ensurePermissions()
    {
        // 1. Daftarkan Menu Utama Kepanitiaan
        $menu_code = 'menu_kepanitiaan';
        $menu_exists = $this->db->get_where('permissions', ['code' => $menu_code])->row();
        if (!$menu_exists) {
            $parent = $this->db->get_where('permissions', ['code' => 'group_pembelajaran'])->row();
            $parent_id = $parent ? $parent->id : NULL;

            $this->db->insert('permissions', [
                'code' => $menu_code,
                'title' => 'Kepanitiaan Kegiatan',
                'parent_id' => $parent_id,
                'level' => 2
            ]);
            $menu_id = $this->db->insert_id();

            $this->db->insert('role_permissions', ['role' => 1, 'permission' => $menu_code]);
            $this->db->insert('role_permissions', ['role' => 3, 'permission' => $menu_code]);
        } else {
            $menu_id = $menu_exists->id;
        }

        // 2. Daftarkan Sub Permissions
        $sub_permissions = [
            'kepanitiaan_list' => 'Melihat Daftar Kepanitiaan',
            'kepanitiaan_add' => 'Menambah Kepanitiaan',
            'kepanitiaan_edit' => 'Mengubah Kepanitiaan',
            'kepanitiaan_delete' => 'Menghapus Kepanitiaan',
            'kepanitiaan_view' => 'Melihat Detail & Instrumen Kepanitiaan'
        ];

        foreach ($sub_permissions as $code => $title) {
            $exists = $this->db->get_where('permissions', ['code' => $code])->num_rows();
            if ($exists == 0) {
                $this->db->insert('permissions', [
                    'code' => $code,
                    'title' => $title,
                    'parent_id' => $menu_id,
                    'level' => 3
                ]);
                $this->db->insert('role_permissions', ['role' => 1, 'permission' => $code]);
                $this->db->insert('role_permissions', ['role' => 3, 'permission' => $code]);
            }
        }
    }

    private function getCurrentUserContext()
    {
        $userId = logged('id');
        $user = $this->db->get_where('users', ['id' => $userId])->row();
        $ptk_id = $user ? (int) $user->id_ptk : 0;
        if (!$ptk_id && $user && !empty($user->email)) {
            $ptk_tmp = $this->db->where('LOWER(email)', strtolower($user->email))->get('ptk')->row();
            if ($ptk_tmp) $ptk_id = (int) $ptk_tmp->id_ptk;
        }

        $user_roles = [];
        if ($this->db->table_exists('user_roles')) {
            $ur_res = $this->db->get_where('user_roles', ['user_id' => $userId])->result();
            if ($ur_res) {
                foreach ($ur_res as $ur) {
                    $r_row = $this->db->get_where('roles', ['id' => $ur->role_id])->row();
                    if ($r_row) {
                        $user_roles[] = strtolower((string) $r_row->title);
                    }
                }
            }
        }
        $current_role_id = logged('role');
        if ($current_role_id) {
            $r_row = $this->db->get_where('roles', ['id' => $current_role_id])->row();
            if ($r_row) {
                $user_roles[] = strtolower((string) $r_row->title);
            }
        }

        // Deteksi Admin / Hak Akses Pengelola:
        // 1. User ID 1 atau username 'admin' / 'administrator' / 'superadmin'
        // 2. Role title mengandung admin, administrator, superadmin
        // 3. Role ID 1 (Admin default)
        // 4. Memiliki permission kepanitiaan_add / edit / delete atau menu_kepanitiaan
        $is_admin = ($userId == 1) || 
                    ($user && in_array(strtolower((string)$user->username), ['admin', 'administrator', 'superadmin'], true)) ||
                    in_array('admin', $user_roles, true) || 
                    in_array('administrator', $user_roles, true) || 
                    in_array('superadmin', $user_roles, true) || 
                    $current_role_id == 1 || 
                    hasPermissions('kepanitiaan_add') || 
                    hasPermissions('kepanitiaan_edit') || 
                    hasPermissions('kepanitiaan_delete') ||
                    hasPermissions('menu_kepanitiaan');

        return [
            'userId' => $userId,
            'ptk_id' => $ptk_id,
            'is_admin' => $is_admin,
            'user' => $user
        ];
    }

    public function index()
    {
        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = 'kepanitiaan';
        $this->page_data['page']->subtitle = 'Kepanitiaan Kegiatan & Asesmen';
        $this->page_data['page']->subtitleUrl = 'kepanitiaan';
        $this->page_data['page']->icon = 'solar:users-group-two-rounded-linear';

        $ctx = $this->getCurrentUserContext();
        $is_admin = $ctx['is_admin'];
        $ptk_id = $ctx['ptk_id'];

        $kategori = $this->input->get('kategori');
        $id_tp = $this->input->get('id_tahun_pelajaran');
        $status = $this->input->get('status');

        $filters = [];
        if (!empty($kategori)) $filters['kategori'] = $kategori;
        if (!empty($id_tp)) $filters['id_tahun_pelajaran'] = $id_tp;
        if (!empty($status)) $filters['status'] = $status;

        // Jika bukan admin (misal akun Guru / TAS):
        // List HANYA menampilkan kepanitiaan di mana PTK tersebut terdaftar
        if (!$is_admin) {
            $filters['id_ptk'] = $ptk_id;
        }

        $all_kepanitiaan = $this->kepanitiaan_model->get_all($filters);

        // Pisahkan menjadi Kepanitiaan Aktif dan Arsip Kepanitiaan berdasarkan status tahun pelajaran
        $kepanitiaan_aktif = [];
        $kepanitiaan_arsip = [];
        foreach ($all_kepanitiaan as $k) {
            if (!empty($k->is_aktif_tp)) {
                $kepanitiaan_aktif[] = $k;
            } else {
                $kepanitiaan_arsip[] = $k;
            }
        }

        $this->page_data['kepanitiaan'] = $all_kepanitiaan;
        $this->page_data['kepanitiaan_aktif'] = $kepanitiaan_aktif;
        $this->page_data['kepanitiaan_arsip'] = $kepanitiaan_arsip;
        $this->page_data['is_admin'] = $is_admin;
        $this->page_data['my_ptk_id'] = $ptk_id;
        $this->page_data['tp_list'] = $this->db->order_by('status', 'ASC')->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $this->page_data['selected_kategori'] = $kategori;
        $this->page_data['selected_tp'] = $id_tp;
        $this->page_data['selected_status'] = $status;

        $this->load->view('kepanitiaan/index', $this->page_data);
    }

    public function tambah()
    {
        $ctx = $this->getCurrentUserContext();
        if (!$ctx['is_admin'] && !hasPermissions('kepanitiaan_add')) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Anda tidak memiliki hak akses untuk menambah kepanitiaan.');
            redirect('kepanitiaan');
            return;
        }

        $this->page_data['page']->title = 'Kepanitiaan';
        $this->page_data['page']->titleUrl = 'kepanitiaan';
        $this->page_data['page']->subtitle = 'Tambah Kepanitiaan Baru';
        $this->page_data['page']->subtitleUrl = 'kepanitiaan/tambah';
        $this->page_data['page']->icon = 'solar:users-group-two-rounded-linear';

        $this->page_data['row'] = null;
        $this->page_data['tp_list'] = $this->db->order_by('status', 'ASC')->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $this->page_data['tp_aktif'] = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $this->page_data['lembaga_list'] = $this->db->order_by('nama_lembaga', 'ASC')->get('lembaga')->result();
        $this->page_data['kokurikuler_list'] = $this->db->order_by('nama_kokurikuler', 'ASC')->get('kokurikuler')->result();
        $this->page_data['ekskul_list'] = $this->db->order_by('nama_ekskul', 'ASC')->get('ekstrakurikuler')->result();
        $this->page_data['selected_kegiatan'] = [];
        $this->page_data['jenis_dokumen_list'] = $this->kepanitiaan_model->get_jenis_dokumen_list();
        $this->page_data['selected_target_dokumen'] = [];

        $this->load->view('kepanitiaan/form', $this->page_data);
    }

    public function edit($id)
    {
        $ctx = $this->getCurrentUserContext();
        if (!$ctx['is_admin'] && !hasPermissions('kepanitiaan_edit')) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Anda tidak memiliki hak akses untuk mengedit kepanitiaan.');
            redirect('kepanitiaan');
            return;
        }

        $row = $this->kepanitiaan_model->get_by_id($id);
        if (!$row) {
            show_404();
        }

        $this->page_data['page']->title = 'Kepanitiaan';
        $this->page_data['page']->titleUrl = 'kepanitiaan';
        $this->page_data['page']->subtitle = 'Edit Kepanitiaan: ' . $row->nama_kepanitiaan;
        $this->page_data['page']->subtitleUrl = 'kepanitiaan/edit/' . $id;
        $this->page_data['page']->icon = 'solar:users-group-two-rounded-linear';

        $this->page_data['row'] = $row;
        $this->page_data['tp_list'] = $this->db->order_by('status', 'ASC')->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $this->page_data['tp_aktif'] = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $this->page_data['lembaga_list'] = $this->db->order_by('nama_lembaga', 'ASC')->get('lembaga')->result();
        $this->page_data['kokurikuler_list'] = $this->db->order_by('nama_kokurikuler', 'ASC')->get('kokurikuler')->result();
        $this->page_data['ekskul_list'] = $this->db->order_by('nama_ekskul', 'ASC')->get('ekstrakurikuler')->result();

        // Selected kegiatan
        $relasi = $this->db->get_where('kepanitiaan_kegiatan_relasi', ['id_kepanitiaan' => $id])->result();
        $selected_kegiatan = [];
        foreach ($relasi as $r) {
            $selected_kegiatan[] = $r->tipe_kegiatan . '_' . $r->id_kegiatan;
        }
        $this->page_data['selected_kegiatan'] = $selected_kegiatan;

        // Target dokumen yang harus diupload
        $raw_jenis = $this->kepanitiaan_model->get_jenis_dokumen_list();
        $selected_targets = $this->kepanitiaan_model->get_target_dokumen_ids($id);
        $this->page_data['selected_target_dokumen'] = $selected_targets;

        if (!empty($selected_targets)) {
            $ordered_list = [];
            $map = [];
            foreach ($raw_jenis as $j) {
                $map[$j->id_jenis_dokumen] = $j;
            }
            foreach ($selected_targets as $sid) {
                if (isset($map[$sid])) {
                    $ordered_list[] = $map[$sid];
                    unset($map[$sid]);
                }
            }
            foreach ($map as $j) {
                $ordered_list[] = $j;
            }
            $this->page_data['jenis_dokumen_list'] = $ordered_list;
        } else {
            $this->page_data['jenis_dokumen_list'] = $raw_jenis;
        }

        $this->load->view('kepanitiaan/form', $this->page_data);
    }

    public function simpan()
    {
        postAllowed();
        $ctx = $this->getCurrentUserContext();
        if (!$ctx['is_admin'] && !hasPermissions('kepanitiaan_add') && !hasPermissions('kepanitiaan_edit')) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Anda tidak memiliki hak akses untuk menyimpan kepanitiaan.');
            redirect('kepanitiaan');
            return;
        }

        $id = (int) post('id_kepanitiaan');
        $nama_kepanitiaan = trim(post('nama_kepanitiaan'));
        $kategori = post('kategori');
        $id_tahun_pelajaran = (int) post('id_tahun_pelajaran');

        if (empty($nama_kepanitiaan) || empty($id_tahun_pelajaran)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Nama Kepanitiaan dan Tahun Pelajaran wajib diisi!');
            redirect($id > 0 ? 'kepanitiaan/edit/' . $id : 'kepanitiaan/tambah');
            return;
        }

        $id_surat_keluar = post('id_surat_keluar') ? (int) post('id_surat_keluar') : null;
        $no_sk_manual = post('no_sk_manual') ?: null;
        $sub_jenis_ujian = ($kategori === 'ujian') ? post('sub_jenis_ujian') : null;

        $data = [
            'id_tahun_pelajaran' => $id_tahun_pelajaran,
            'id_lembaga' => post('id_lembaga') ? (int) post('id_lembaga') : null,
            'nama_kepanitiaan' => $nama_kepanitiaan,
            'kategori' => $kategori,
            'sub_jenis_ujian' => $sub_jenis_ujian,
            'deskripsi' => post('deskripsi') ?: null,
            'tanggal_mulai' => post('tanggal_mulai') ?: null,
            'tanggal_selesai' => post('tanggal_selesai') ?: null,
            'status' => post('status') ?: 'Berjalan',
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($id > 0) {
            $this->db->where('id_kepanitiaan', $id)->update('kepanitiaan', $data);
            $kepanitiaan_id = $id;
            $this->activity_model->add(logged('name') . " mengubah kepanitiaan: $nama_kepanitiaan");
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Data Kepanitiaan berhasil diperbarui');
        } else {
            $data['created_by'] = logged('id');
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('kepanitiaan', $data);
            $kepanitiaan_id = $this->db->insert_id();
            $this->activity_model->add(logged('name') . " menambahkan kepanitiaan baru: $nama_kepanitiaan");
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Kepanitiaan berhasil ditambahkan');
        }

        // Simpan relasi kegiatan kokurikuler & ekstrakurikuler
        $this->db->delete('kepanitiaan_kegiatan_relasi', ['id_kepanitiaan' => $kepanitiaan_id]);
        $kegiatan_inputs = post('kegiatan_terkait');
        if (!empty($kegiatan_inputs) && is_array($kegiatan_inputs)) {
            foreach ($kegiatan_inputs as $keg) {
                $parts = explode('_', $keg, 2);
                if (count($parts) === 2) {
                    $tipe = $parts[0];
                    $id_keg = (int) $parts[1];
                    $this->db->insert('kepanitiaan_kegiatan_relasi', [
                        'id_kepanitiaan' => $kepanitiaan_id,
                        'tipe_kegiatan' => $tipe,
                        'id_kegiatan' => $id_keg,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }
        }

        // Simpan target instrumen dokumen yang harus diunggah
        $target_dokumen = post('target_dokumen');
        $this->kepanitiaan_model->simpan_target_dokumen($kepanitiaan_id, $target_dokumen);

        redirect('kepanitiaan/detail/' . $kepanitiaan_id);
    }

    public function detail($id)
    {
        $ctx = $this->getCurrentUserContext();
        $is_admin = $ctx['is_admin'];
        $ptk_id = $ctx['ptk_id'];

        $row = $this->kepanitiaan_model->get_by_id($id);
        if (!$row) {
            show_404();
        }

        // Jika bukan admin, pastikan guru/TAS ini terdaftar sebagai anggota di kepanitiaan ini
        if (!$is_admin) {
            $is_member = false;
            if ($ptk_id > 0) {
                $is_member = ($this->db->where('id_kepanitiaan', $id)->where('id_ptk', $ptk_id)->count_all_results('kepanitiaan_anggota') > 0);
            }
            if (!$is_member && !hasPermissions('kepanitiaan_view')) {
                $this->session->set_flashdata('alert-type', 'danger');
                $this->session->set_flashdata('alert', 'Anda tidak terdaftar dalam kepanitiaan ini.');
                redirect('kepanitiaan');
                return;
            }
        }

        $this->page_data['page']->title = 'Kepanitiaan';
        $this->page_data['page']->titleUrl = 'kepanitiaan';
        $this->page_data['page']->subtitle = $row->nama_kepanitiaan;
        $this->page_data['page']->subtitleUrl = 'kepanitiaan/detail/' . $id;
        $this->page_data['page']->icon = 'solar:users-group-two-rounded-linear';

        $this->page_data['row'] = $row;
        $this->page_data['is_admin'] = $is_admin;
        $this->page_data['my_ptk_id'] = $ptk_id;
        $this->page_data['anggota'] = $this->kepanitiaan_model->get_anggota($id);
        $this->page_data['kegiatan_relasi'] = $this->kepanitiaan_model->get_kegiatan_relasi($id);
        $this->page_data['dokumen_list'] = $this->kepanitiaan_model->get_dokumen($id);
        $this->page_data['jenis_dokumen_list'] = $this->kepanitiaan_model->get_jenis_dokumen_list();
        $this->page_data['target_dokumen_status'] = $this->kepanitiaan_model->get_target_dokumen_status($id);
        $this->page_data['ptk_list'] = $this->db->where('status_keaktifan', 'Aktif')->order_by('nama_ptk', 'ASC')->get('ptk')->result();

        // Ambil daftar surat keluar untuk pilihan SK di Tab SK
        $this->page_data['sk_list'] = $this->db->select('id_surat_keluar, nomor_surat, perihal, tanggal_surat, file_dokumen_basah')
            ->from('surat_keluar')
            ->order_by('id_surat_keluar', 'DESC')
            ->limit(100)
            ->get()->result();

        // Jika kepanitiaan ujian: Ambil data integrasi kisi-kisi dan soal dari modul perangkat_pembelajaran
        if ($row->kategori === 'ujian') {
            $sub = $row->sub_jenis_ujian ?: 'sts';

            // Filter lembaga naungan: utamakan dari relasi kepanitiaan, atau filter GET jika ada
            $id_lembaga_ujian = $this->input->get('lembaga_ujian');
            if ($id_lembaga_ujian === null || $id_lembaga_ujian === '') {
                $id_lembaga_ujian = !empty($row->id_lembaga) ? (int)$row->id_lembaga : null;
            } else {
                $id_lembaga_ujian = ($id_lembaga_ujian === 'all') ? null : (int)$id_lembaga_ujian;
            }

            // Fallback deteksi jika id_lembaga belum diset tapi di nama ada kata SMP / SMA
            if (empty($id_lembaga_ujian)) {
                if (stripos($row->nama_kepanitiaan, 'SMP') !== false) {
                    $id_lembaga_ujian = 1;
                } elseif (stripos($row->nama_kepanitiaan, 'SMA') !== false) {
                    $id_lembaga_ujian = 2;
                }
            }

            $this->page_data['id_lembaga_filter'] = $id_lembaga_ujian;
            $this->page_data['instrumen_ujian'] = $this->kepanitiaan_model->get_instrumen_ujian($row->id_tahun_pelajaran, $sub, $id_lembaga_ujian);
            $this->page_data['rekap_nilai'] = $this->kepanitiaan_model->get_rekap_nilai_asesmen($row->id_tahun_pelajaran, $sub, $id_lembaga_ujian);
            $this->page_data['lembaga_list'] = $this->db->where_in('id_lembaga', [1, 2])->order_by('id_lembaga', 'ASC')->get('lembaga')->result();
        } else {
            $this->page_data['instrumen_ujian'] = [];
            $this->page_data['rekap_nilai'] = [
                'summary' => [
                    'total_mapel' => 0,
                    'total_target_siswa' => 0,
                    'total_terisi_ats' => 0,
                    'total_belum_ats' => 0,
                    'persen_keterisian_ats' => 0,
                    'total_terisi_sas' => 0,
                    'total_belum_sas' => 0,
                    'persen_keterisian_sas' => 0
                ],
                'mapel_list' => []
            ];
            $this->page_data['id_lembaga_filter'] = null;
            $this->page_data['lembaga_list'] = [];
        }

        $this->load->view('kepanitiaan/detail', $this->page_data);
    }

    /**
     * Endpoint AJAX untuk memuat modal rincian nilai siswa per mata pelajaran
     */
    public function ajax_detail_nilai_mapel($id_pembelajaran_mapel)
    {
        $id_pembelajaran_mapel = (int) $id_pembelajaran_mapel;
        if ($id_pembelajaran_mapel <= 0) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'ID Pembelajaran Mapel tidak valid'
            ]));
            return;
        }

        $sub = $this->input->get('sub') ?: 'sts';
        $data = $this->kepanitiaan_model->get_detail_nilai_siswa_mapel($id_pembelajaran_mapel, $sub);

        if (!$data) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => false,
                'message' => 'Data pembelajaran mapel tidak ditemukan'
            ]));
            return;
        }

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => true,
            'data' => $data
        ]));
    }

    public function simpan_sk()
    {
        postAllowed();
        $id = (int) post('id_kepanitiaan');
        $sk_mode = post('sk_mode');

        if ($id <= 0) {
            redirect('kepanitiaan');
            return;
        }

        $data = [
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($sk_mode === 'surat') {
            $id_surat_keluar = post('id_surat_keluar') ? (int) post('id_surat_keluar') : null;
            $data['id_surat_keluar'] = $id_surat_keluar;
            $data['no_sk_manual'] = null;
        } else {
            $data['id_surat_keluar'] = null;
            $data['no_sk_manual'] = post('no_sk_manual') ?: null;

            if (!empty($_FILES['file_sk_manual']['name'])) {
                $upload_path = FCPATH . 'uploads/kepanitiaan_sk/';
                if (!is_dir($upload_path)) {
                    @mkdir($upload_path, 0755, true);
                }

                $config['upload_path'] = $upload_path;
                $config['allowed_types'] = 'pdf|jpg|jpeg|png';
                $config['max_size'] = 10240; // 10MB
                $config['file_name'] = 'sk_panitia_' . $id . '_' . time() . '_' . rand(100, 999);

                $this->load->library('upload', $config);
                $this->upload->initialize($config);

                if ($this->upload->do_upload('file_sk_manual')) {
                    $upload_data = $this->upload->data();
                    $data['file_sk_manual'] = $upload_data['file_name'];
                } else {
                    $this->session->set_flashdata('alert-type', 'danger');
                    $this->session->set_flashdata('alert', $this->upload->display_errors('', ''));
                    redirect('kepanitiaan/detail/' . $id . '#tab-sk');
                    return;
                }
            }
        }

        $this->db->where('id_kepanitiaan', $id)->update('kepanitiaan', $data);
        $this->activity_model->add(logged('name') . " memperbarui SK Kepanitiaan ID: $id");
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'SK Penugasan Kepanitiaan berhasil disimpan');
        redirect('kepanitiaan/detail/' . $id . '#tab-sk');
    }

    public function hapus_sk($id)
    {
        $row = $this->kepanitiaan_model->get_by_id($id);
        if ($row) {
            if (!empty($row->file_sk_manual)) {
                $f = FCPATH . 'uploads/kepanitiaan_sk/' . $row->file_sk_manual;
                if (file_exists($f)) @unlink($f);
            }
            $this->db->where('id_kepanitiaan', $id)->update('kepanitiaan', [
                'id_surat_keluar' => null,
                'no_sk_manual' => null,
                'file_sk_manual' => null
            ]);
            $this->activity_model->add(logged('name') . " menghapus SK Kepanitiaan: {$row->nama_kepanitiaan}");
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'SK Penugasan berhasil dihapus');
        }
        redirect('kepanitiaan/detail/' . $id . '#tab-sk');
    }

    public function tambah_anggota()
    {
        postAllowed();
        $id_kepanitiaan = (int) post('id_kepanitiaan');
        $id_ptk = (int) post('id_ptk');
        $jabatan = trim(post('jabatan'));
        $keterangan = trim(post('keterangan'));

        if (empty($id_kepanitiaan) || empty($id_ptk) || empty($jabatan)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Harap pilih PTK dan tentukan jabatannya!');
            redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-anggota');
            return;
        }

        // Cek duplikasi
        $exists = $this->db->get_where('kepanitiaan_anggota', [
            'id_kepanitiaan' => $id_kepanitiaan,
            'id_ptk' => $id_ptk
        ])->row();

        if ($exists) {
            $this->db->where('id_kepanitiaan_anggota', $exists->id_kepanitiaan_anggota)->update('kepanitiaan_anggota', [
                'jabatan' => $jabatan,
                'keterangan' => $keterangan
            ]);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Jabatan anggota berhasil diperbarui');
        } else {
            $this->db->insert('kepanitiaan_anggota', [
                'id_kepanitiaan' => $id_kepanitiaan,
                'id_ptk' => $id_ptk,
                'jabatan' => $jabatan,
                'keterangan' => $keterangan,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            if (function_exists('push_notif_ptk')) {
                $kp_row = $this->db->get_where('kepanitiaan', ['id_kepanitiaan' => $id_kepanitiaan])->row();
                $nama_kp = $kp_row ? $kp_row->nama_kepanitiaan : ('Kepanitiaan #' . $id_kepanitiaan);
                push_notif_ptk($id_ptk, [
                    'kategori' => 'umum',
                    'tipe'     => 'kepanitiaan',
                    'judul'    => 'Penugasan Kepanitiaan: ' . $nama_kp,
                    'pesan'    => 'Anda telah ditambahkan sebagai ' . $jabatan . ' dalam ' . $nama_kp . '.',
                    'tautan'   => 'kepanitiaan/detail/' . $id_kepanitiaan,
                    'icon'     => 'solar:users-group-two-rounded-bold',
                    'warna'    => 'primary',
                    'ref_id'   => 'panitia_' . $id_kepanitiaan . '_ptk_' . $id_ptk,
                ]);
            }
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Anggota panitia berhasil ditambahkan');
        }

        redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-anggota');
    }

    public function hapus_anggota($id_anggota)
    {
        $anggota = $this->db->get_where('kepanitiaan_anggota', ['id_kepanitiaan_anggota' => (int) $id_anggota])->row();
        if ($anggota) {
            $id_kepanitiaan = $anggota->id_kepanitiaan;
            $this->db->delete('kepanitiaan_anggota', ['id_kepanitiaan_anggota' => $id_anggota]);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Anggota panitia berhasil dihapus');
            redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-anggota');
            return;
        }
        redirect('kepanitiaan');
    }

    public function upload_dokumen()
    {
        postAllowed();
        $id_kepanitiaan = (int) post('id_kepanitiaan');
        $id_jenis_dokumen = (int) post('id_jenis_dokumen');
        $nama_dokumen = trim(post('nama_dokumen'));
        $keterangan = trim(post('keterangan'));

        if (empty($id_kepanitiaan) || empty($id_jenis_dokumen) || empty($nama_dokumen)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Harap isi jenis dokumen dan nama dokumen!');
            redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-dokumen');
            return;
        }

        if (empty($_FILES['file_dokumen']['name'])) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Harap pilih file dokumen untuk diunggah!');
            redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-dokumen');
            return;
        }

        $upload_path = FCPATH . 'uploads/kepanitiaan_dokumen/';
        if (!is_dir($upload_path)) {
            @mkdir($upload_path, 0755, true);
        }

        $config['upload_path'] = $upload_path;
        $config['allowed_types'] = 'pdf|doc|docx|xls|xlsx|ppt|pptx|jpg|jpeg|png|zip|rar';
        $config['max_size'] = 15360; // 15MB
        $config['file_name'] = 'dok_' . $id_kepanitiaan . '_' . time() . '_' . rand(100, 999);

        $this->load->library('upload', $config);
        $this->upload->initialize($config);

        if (!$this->upload->do_upload('file_dokumen')) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->upload->display_errors('', ''));
            redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-dokumen');
            return;
        }

        $upload_data = $this->upload->data();
        $this->db->insert('kepanitiaan_dokumen', [
            'id_kepanitiaan' => $id_kepanitiaan,
            'id_jenis_dokumen' => $id_jenis_dokumen,
            'nama_dokumen' => $nama_dokumen,
            'file_dokumen' => $upload_data['file_name'],
            'keterangan' => $keterangan,
            'uploaded_by' => logged('id'),
            'uploaded_at' => date('Y-m-d H:i:s')
        ]);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Dokumen instrumen berhasil diunggah');
        redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-dokumen');
    }

    public function hapus_dokumen($id_dokumen)
    {
        $dokumen = $this->db->get_where('kepanitiaan_dokumen', ['id_kepanitiaan_dokumen' => (int) $id_dokumen])->row();
        if ($dokumen) {
            $id_kepanitiaan = $dokumen->id_kepanitiaan;
            $file_path = FCPATH . 'uploads/kepanitiaan_dokumen/' . $dokumen->file_dokumen;
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
            $this->db->delete('kepanitiaan_dokumen', ['id_kepanitiaan_dokumen' => $id_dokumen]);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Dokumen berhasil dihapus');
            redirect('kepanitiaan/detail/' . $id_kepanitiaan . '#tab-dokumen');
            return;
        }
        redirect('kepanitiaan');
    }

    /**
     * Tambah jenis dokumen baru secara dinamis via AJAX
     */
    public function ajax_tambah_jenis_dokumen()
    {
        $nama = trim($this->input->post('nama_jenis_dokumen'));
        if (empty($nama)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama jenis dokumen tidak boleh kosong']);
            return;
        }

        // Cek duplikasi
        $exist = $this->db->where('LOWER(nama_jenis_dokumen)', strtolower($nama))->get('kepanitiaan_jenis_dokumen')->row();
        if ($exist) {
            echo json_encode([
                'status' => 'success',
                'id' => $exist->id_jenis_dokumen,
                'nama' => $exist->nama_jenis_dokumen,
                'message' => 'Jenis dokumen sudah ada'
            ]);
            return;
        }

        $this->db->insert('kepanitiaan_jenis_dokumen', [
            'nama_jenis_dokumen' => $nama,
            'is_custom' => 1,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $new_id = $this->db->insert_id();

        echo json_encode([
            'status' => 'success',
            'id' => $new_id,
            'nama' => $nama,
            'message' => 'Jenis dokumen baru berhasil ditambahkan'
        ]);
    }

    public function hapus($id)
    {
        $ctx = $this->getCurrentUserContext();
        if (!$ctx['is_admin'] && !hasPermissions('kepanitiaan_delete')) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Anda tidak memiliki hak akses untuk menghapus kepanitiaan.');
            redirect('kepanitiaan');
            return;
        }

        $row = $this->kepanitiaan_model->get_by_id($id);
        if ($row) {
            // Hapus file-file dokumen terkait
            $docs = $this->db->get_where('kepanitiaan_dokumen', ['id_kepanitiaan' => $id])->result();
            foreach ($docs as $d) {
                $f = FCPATH . 'uploads/kepanitiaan_dokumen/' . $d->file_dokumen;
                if (file_exists($f)) @unlink($f);
            }
            if (!empty($row->file_sk_manual)) {
                $sk_file = FCPATH . 'uploads/kepanitiaan_sk/' . $row->file_sk_manual;
                if (file_exists($sk_file)) @unlink($sk_file);
            }

            $this->db->delete('kepanitiaan_dokumen', ['id_kepanitiaan' => $id]);
            $this->db->delete('kepanitiaan_anggota', ['id_kepanitiaan' => $id]);
            $this->db->delete('kepanitiaan_kegiatan_relasi', ['id_kepanitiaan' => $id]);
            $this->db->delete('kepanitiaan', ['id_kepanitiaan' => $id]);

            $this->activity_model->add(logged('name') . " menghapus kepanitiaan: {$row->nama_kepanitiaan}");
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Kepanitiaan berhasil dihapus');
        }
        redirect('kepanitiaan');
    }
}
