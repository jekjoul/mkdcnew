<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Surat extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function index()
    {
        ifPermissions('surat_list');
        redirect('surat/keluar');
    }

    public function masuk()
    {
        $this->setPage('Surat Masuk', 'surat/masuk', 'solar:inbox-in-linear');
        $this->db->order_by('tanggal_surat', 'DESC');
        $this->db->order_by('id_surat_masuk', 'DESC');
        $this->page_data['surat'] = $this->db->get('surat_masuk')->result();
        $this->load->view('surat/masuk_list', $this->page_data);
    }

    public function masuk_tambah()
    {
        $this->setPage('Tambah Surat Masuk', 'surat/masuk_tambah', 'solar:inbox-in-linear');
        $this->page_data['row'] = null;
        $this->load->view('surat/masuk_form', $this->page_data);
    }

    public function masuk_edit($id)
    {
        $this->setPage('Edit Surat Masuk', 'surat/masuk_edit/' . $id, 'solar:inbox-in-linear');
        $this->page_data['row'] = $this->db->get_where('surat_masuk', ['id_surat_masuk' => $id])->row();
        if (!$this->page_data['row']) {
            show_404();
        }
        $this->load->view('surat/masuk_form', $this->page_data);
    }

    public function masuk_simpan()
    {
        postAllowed();
        $id = (int) post('id_surat_masuk');
        $data = [
            'tujuan_surat' => post('tujuan_surat'),
            'pengirim' => post('pengirim'),
            'tanggal_surat' => post('tanggal_surat'),
            'nomor_surat' => post('nomor_surat') ?: null,
            'perihal' => post('perihal') ?: null,
            'status_disposisi' => post('status_disposisi'),
            'catatan_disposisi' => post('catatan_disposisi') ?: null,
        ];

        if ($id > 0) {
            $this->db->where('id_surat_masuk', $id);
            $this->db->update('surat_masuk', $data);
        } else {
            $this->db->insert('surat_masuk', $data);
            $id = $this->db->insert_id();
        }

        $upload = $this->uploadFile('scan_surat', 'surat_masuk', 'surat-masuk-' . $id);
        if ($upload === false) {
            redirect($id > 0 ? 'surat/masuk_edit/' . $id : 'surat/masuk_tambah');
            return;
        }
        if ($upload !== null) {
            $this->db->where('id_surat_masuk', $id);
            $this->db->update('surat_masuk', ['scan_file' => $upload]);
        }

        if (function_exists('push_notif_role')) {
            push_notif_role(['Kepala Sekolah', 'Admin', 'Tenaga Administrasi Sekolah'], [
                'kategori' => 'umum',
                'tipe'     => 'surat',
                'judul'    => 'Surat Masuk: ' . ($data['perihal'] ?: $data['pengirim']),
                'pesan'    => 'Surat masuk dari ' . $data['pengirim'] . ' untuk tujuan ' . $data['tujuan_surat'] . ' (Status: ' . $data['status_disposisi'] . ').',
                'tautan'   => 'surat/masuk',
                'icon'     => 'solar:letter-bold',
                'warna'    => 'primary',
                'ref_id'   => 'surat_masuk_' . (int)$id,
            ], (int)logged('id'));
        }

        $this->flashSuccess('Surat masuk berhasil disimpan');
        redirect('surat/masuk');
    }

    public function masuk_hapus($id)
    {
        ifPermissions('surat_list');
        $row = $this->db->get_where('surat_masuk', ['id_surat_masuk' => $id])->row();
        if ($row) {
            if (!empty($row->scan_file) && file_exists(FCPATH . 'uploads/surat_masuk/' . $row->scan_file)) {
                @unlink(FCPATH . 'uploads/surat_masuk/' . $row->scan_file);
            }
            $this->db->where('id_surat_masuk', $id);
            $this->db->delete('surat_masuk');
            $this->flashSuccess('Surat masuk berhasil dihapus');
        }
        redirect('surat/masuk');
    }

    public function kode()
    {
        $this->setPage('Kode Surat', 'surat/kode', 'solar:hashtag-linear');
        $this->db->select('sk.*, l.nama_lembaga');
        $this->db->from('surat_kode sk');
        $this->db->join('lembaga l', 'l.id_lembaga = sk.id_lembaga', 'left');
        $this->db->order_by('l.nama_lembaga', 'ASC');
        $this->db->order_by('sk.kode_jenis', 'ASC');
        $this->page_data['kode'] = $this->db->get()->result();
        $this->load->view('surat/kode_list', $this->page_data);
    }

    public function kode_tambah()
    {
        $this->setPage('Tambah Kode Surat', 'surat/kode_tambah', 'solar:hashtag-linear');
        $this->setKodeOptions();
        $this->page_data['row'] = null;
        $this->load->view('surat/kode_form', $this->page_data);
    }

    public function kode_edit($id)
    {
        $this->setPage('Edit Kode Surat', 'surat/kode_edit/' . $id, 'solar:hashtag-linear');
        $this->setKodeOptions();
        $this->page_data['row'] = $this->db->get_where('surat_kode', ['id_kode_surat' => $id])->row();
        if (!$this->page_data['row']) {
            show_404();
        }
        $this->load->view('surat/kode_form', $this->page_data);
    }

    public function kode_simpan()
    {
        postAllowed();
        $id = (int) post('id_kode_surat');
        $data = [
            'id_lembaga' => post('id_lembaga'),
            'kode_jenis' => post('kode_jenis'),
            'nama_jenis' => post('nama_jenis'),
            'kode_lembaga' => post('kode_lembaga'),
            'lokasi' => post('lokasi') ?: 'PANJALU',
            'format_nomor' => post('format_nomor'),
            'status' => post('status') ?: 'Aktif',
        ];

        if ($id > 0) {
            $this->db->where('id_kode_surat', $id);
            $this->db->update('surat_kode', $data);
        } else {
            $this->db->insert('surat_kode', $data);
        }

        $this->flashSuccess('Kode surat berhasil disimpan');
        redirect('surat/kode');
    }

    public function kode_hapus($id = null)
    {
        if (empty($id)) {
            $id = (int) post('id_kode_surat');
        } else {
            $id = (int) $id;
        }

        if ($id <= 0) {
            $this->flashDanger('ID Kode Surat tidak valid');
            redirect('surat/kode');
            return;
        }

        $row = $this->db->get_where('surat_kode', ['id_kode_surat' => $id])->row();
        if (!$row) {
            $this->flashDanger('Kode Surat tidak ditemukan');
            redirect('surat/kode');
            return;
        }

        // Check 1: Cek apakah kode surat digunakan di tabel surat_keluar
        $cnt_keluar = $this->db->where('id_kode_surat', $id)->count_all_results('surat_keluar');

        // Check 2: Cek apakah kode surat digunakan di tabel surat_template
        $cnt_template = $this->db->where('id_kode_surat', $id)->count_all_results('surat_template');

        if ($cnt_keluar > 0 || $cnt_template > 0) {
            $reasons = [];
            if ($cnt_keluar > 0) {
                $reasons[] = "{$cnt_keluar} dokumen Surat Keluar";
            }
            if ($cnt_template > 0) {
                $reasons[] = "{$cnt_template} Template Surat";
            }
            $msg = 'Kode Surat <strong>' . htmlspecialchars($row->kode_jenis . ' - ' . $row->nama_jenis) . '</strong> tidak dapat dihapus karena masih digunakan oleh ' . implode(' dan ', $reasons) . '.';
            $this->flashDanger($msg);
            redirect('surat/kode');
            return;
        }

        // Hapus dari database jika aman (tidak digunakan di manapun)
        $this->db->where('id_kode_surat', $id);
        $this->db->delete('surat_kode');

        $this->activity_model->add(logged('name') . ' menghapus Kode Surat: ' . $row->kode_jenis . ' (' . $row->nama_jenis . ')', logged('id'));
        $this->flashSuccess('Kode Surat <strong>' . htmlspecialchars($row->kode_jenis . ' - ' . $row->nama_jenis) . '</strong> berhasil dihapus.');
        redirect('surat/kode');
    }

    public function template()
    {
        $this->init_db();
        $this->setPage('Template Surat', 'surat/template', 'solar:document-text-linear');
        $this->db->select('st.*, sk.kode_jenis, sk.nama_jenis');
        $this->db->from('surat_template st');
        $this->db->join('surat_kode sk', 'sk.id_kode_surat = st.id_kode_surat', 'left');
        $this->db->order_by('st.kategori', 'ASC');
        $this->db->order_by('st.nama_template', 'ASC');
        $templates = $this->db->get()->result();

        foreach ($templates as $tmpl) {
            $tmpl->allowed_lembaga = $this->db->select('l.*')
                ->from('surat_template_lembaga stl')
                ->join('lembaga l', 'l.id_lembaga = stl.id_lembaga')
                ->where('stl.id_template_surat', $tmpl->id_template_surat)
                ->order_by('l.nama_lembaga', 'ASC')
                ->get()->result();
        }

        $this->page_data['template'] = $templates;
        $this->load->view('surat/template_list', $this->page_data);
    }

    public function template_tambah()
    {
        $this->init_db();
        $this->setPage('Tambah Template Surat', 'surat/template_tambah', 'solar:document-text-linear');
        $this->setTemplateOptions();
        $this->db->order_by('nama_lembaga', 'ASC');
        $this->page_data['lembaga_list'] = $this->db->get('lembaga')->result();
        $this->page_data['selected_lembaga_ids'] = [];
        $this->page_data['row'] = null;
        $this->load->view('surat/template_form', $this->page_data);
    }

    public function template_edit($id)
    {
        $this->init_db();
        $this->setPage('Edit Template Surat', 'surat/template_edit/' . $id, 'solar:document-text-linear');
        $this->setTemplateOptions();
        $this->db->order_by('nama_lembaga', 'ASC');
        $this->page_data['lembaga_list'] = $this->db->get('lembaga')->result();
        $this->page_data['row'] = $this->db->get_where('surat_template', ['id_template_surat' => $id])->row();
        if (!$this->page_data['row']) {
            show_404();
        }

        $allowed = $this->db->get_where('surat_template_lembaga', ['id_template_surat' => $id])->result();
        $selected_ids = array_map(function($a) { return (int)$a->id_lembaga; }, $allowed);
        
        if (empty($selected_ids) && !empty($this->page_data['row']->id_lembaga)) {
            $selected_ids = [(int)$this->page_data['row']->id_lembaga];
        }

        $this->page_data['selected_lembaga_ids'] = $selected_ids;
        $this->load->view('surat/template_form', $this->page_data);
    }

    public function template_simpan()
    {
        postAllowed();
        $id = (int) post('id_template_surat');
        $lembaga_ids = post('id_lembaga');
        if (!is_array($lembaga_ids)) {
            $lembaga_ids = [];
        }
        $lembaga_ids = array_values(array_unique(array_filter(array_map('intval', $lembaga_ids))));
        $single_id_lembaga = (count($lembaga_ids) === 1) ? $lembaga_ids[0] : null;

        $data = [
            'id_lembaga' => $single_id_lembaga,
            'id_kode_surat' => post('id_kode_surat') ?: null,
            'nama_template' => post('nama_template'),
            'kategori' => post('kategori') ?: 'Kesiswaan',
            'deskripsi' => post('deskripsi') ?: null,
            'icon' => post('icon') ?: 'solar:document-bold-duotone',
            'target_url' => post('target_url') ?: null,
            'perihal_default' => post('perihal_default') ?: null,
            'isi_template' => post('isi_template') ?: null,
            'status' => post('status') ?: 'Aktif',
        ];

        if ($id > 0) {
            $this->db->where('id_template_surat', $id);
            $this->db->update('surat_template', $data);
            $id_template_surat = $id;
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('surat_template', $data);
            $id_template_surat = $this->db->insert_id();
        }

        // Simpan ke tabel pivot surat_template_lembaga
        $this->db->where('id_template_surat', $id_template_surat)->delete('surat_template_lembaga');
        if (!empty($lembaga_ids)) {
            $insert_pivot = [];
            foreach ($lembaga_ids as $lid) {
                $insert_pivot[] = [
                    'id_template_surat' => $id_template_surat,
                    'id_lembaga' => $lid
                ];
            }
            $this->db->insert_batch('surat_template_lembaga', $insert_pivot);
        }

        $this->flashSuccess('Template surat berhasil disimpan');
        redirect('surat/template');
    }

    public function kop()
    {
        ifPermissions('surat_list'); // Menggunakan permission surat_list yang relevan untuk modul ini
        $this->setPage('Pengaturan Kop Surat', 'surat/kop', 'solar:document-text-linear');
        $this->db->order_by('id_kop_surat', 'DESC');
        $this->page_data['kop'] = $this->db->get('surat_kop')->result();
        $this->load->view('surat/kop_list', $this->page_data);
    }

    public function kop_tambah()
    {
        ifPermissions('surat_list');
        $this->setPage('Tambah Kop Surat', 'surat/kop_tambah', 'solar:document-text-linear');
        $this->page_data['row'] = null;
        $this->load->view('surat/kop_form', $this->page_data);
    }

    public function kop_edit($id)
    {
        ifPermissions('surat_list');
        $this->setPage('Edit Kop Surat', 'surat/kop_edit/' . $id, 'solar:document-text-linear');
        $this->page_data['row'] = $this->db->get_where('surat_kop', ['id_kop_surat' => $id])->row();
        if (!$this->page_data['row']) {
            show_404();
        }
        $this->load->view('surat/kop_form', $this->page_data);
    }

    public function kop_simpan()
    {
        postAllowed();
        ifPermissions('surat_list');

        $id = (int) post('id_kop_surat');
        $data = [
            'nama_kop' => post('nama_kop'),
            'naungan' => post('naungan') ?: null,
            'naungan_2' => post('naungan_2') ?: null,
            'nama_lembaga' => post('nama_lembaga'),
            'sub_nama' => post('sub_nama') ?: null,
            'alamat' => post('alamat') ?: null,
            'kontak' => post('kontak') ?: null,
            'font_size_naungan' => (int) post('font_size_naungan') ?: 11,
            'font_size_naungan_2' => (int) post('font_size_naungan_2') ?: 11,
            'font_size_lembaga' => (int) post('font_size_lembaga') ?: 18,
            'font_size_sub' => (int) post('font_size_sub') ?: 13,
            'font_size_alamat' => (int) post('font_size_alamat') ?: 9,
            'layout_style' => post('layout_style') ?: 'center',
            'case_style' => post('case_style') ?: 'uppercase',
            'status' => post('status') ?: 'Aktif',
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($id > 0) {
            $this->db->where('id_kop_surat', $id);
            $this->db->update('surat_kop', $data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('surat_kop', $data);
            $id = $this->db->insert_id();
        }

        // Upload Logo Kop Surat (Kiri)
        if (!empty($_FILES['logo']['name'])) {
            $path = './uploads/kop_logo/';
            if (!is_dir($path)) {
                mkdir($path, 0777, true);
            }
            $upload = $this->uploadFile('logo', 'kop_logo', 'kop-logo-' . $id);
            if ($upload !== false && $upload !== null) {
                $this->db->where('id_kop_surat', $id);
                $this->db->update('surat_kop', ['logo' => $upload]);
            }
        }

        // Upload Logo Kop Surat Kanan (jika ada)
        if (!empty($_FILES['logo_kanan']['name'])) {
            $path = './uploads/kop_logo/';
            if (!is_dir($path)) {
                mkdir($path, 0777, true);
            }
            $upload_kanan = $this->uploadFile('logo_kanan', 'kop_logo', 'kop-logo-kanan-' . $id);
            if ($upload_kanan !== false && $upload_kanan !== null) {
                $this->db->where('id_kop_surat', $id);
                $this->db->update('surat_kop', ['logo_kanan' => $upload_kanan]);
            }
        }

        $this->flashSuccess('Pengaturan kop surat berhasil disimpan');
        redirect('surat/kop');
    }

    public function kop_hapus($id)
    {
        ifPermissions('surat_list');
        $this->db->where('id_kop_surat', $id);
        $this->db->delete('surat_kop');
        $this->flashSuccess('Kop surat berhasil dihapus');
        redirect('surat/kop');
    }

    // =========================================================================
    // MODUL MASTER DASAR HUKUM SK
    // =========================================================================
    public function dasar_hukum()
    {
        $this->init_db();
        $this->setPage('Master Dasar Hukum SK', 'surat/dasar_hukum', 'solar:document-text-linear');
        $this->db->order_by('urutan', 'ASC');
        $this->db->order_by('id_dasar_hukum', 'ASC');
        $this->page_data['dasar_hukum'] = $this->db->get('surat_dasar_hukum')->result();
        $this->load->view('surat/dasar_hukum_list', $this->page_data);
    }

    public function dasar_hukum_simpan()
    {
        postAllowed();
        $this->init_db();

        $id = (int) post('id_dasar_hukum');
        $judul = trim((string) post('judul'));
        $is_ajax = $this->input->is_ajax_request() || (bool) post('is_ajax');

        if (empty($judul)) {
            if ($is_ajax) {
                return $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status'  => 'error',
                    'message' => 'Judul / Rumusan dasar hukum wajib diisi.'
                ]));
            }
            $this->flashError('Judul / Rumusan dasar hukum wajib diisi.');
            redirect('surat/dasar_hukum');
            return;
        }

        $urutan = (int) post('urutan');
        if ($urutan <= 0 && $id == 0) {
            $last = $this->db->select_max('urutan')->get('surat_dasar_hukum')->row();
            $urutan = ($last && $last->urutan) ? ((int)$last->urutan + 1) : 1;
        }

        $data = [
            'kategori' => post('kategori') ?: 'Umum',
            'judul'    => $judul,
            'isi'      => post('isi') ?: null,
            'urutan'   => $urutan
        ];

        if ($id > 0) {
            $this->db->where('id_dasar_hukum', $id)->update('surat_dasar_hukum', $data);
            $msg = 'Dasar Hukum berhasil diperbarui.';
        } else {
            $this->db->insert('surat_dasar_hukum', $data);
            $id = $this->db->insert_id();
            if (!$id) {
                $lastRow = $this->db->order_by('id_dasar_hukum', 'DESC')->limit(1)->get('surat_dasar_hukum')->row();
                $id = $lastRow ? (int) $lastRow->id_dasar_hukum : 0;
            }
            $msg = 'Dasar Hukum baru berhasil ditambahkan.';
        }

        if ($is_ajax) {
            return $this->output->set_content_type('application/json')->set_output(json_encode([
                'status'  => 'success',
                'message' => $msg,
                'data'    => [
                    'id_dasar_hukum' => $id,
                    'kategori'       => $data['kategori'],
                    'judul'          => $data['judul']
                ]
            ]));
        }

        $this->flashSuccess($msg);
        redirect('surat/dasar_hukum');
    }

    public function dasar_hukum_hapus($id)
    {
        $this->init_db();
        $id = (int) $id;
        if ($id > 0) {
            $this->db->where('id_dasar_hukum', $id)->delete('surat_dasar_hukum');
            $this->flashSuccess('Dasar Hukum berhasil dihapus.');
        }
        redirect('surat/dasar_hukum');
    }

    // =========================================================================
    // MODUL SURAT KEPUTUSAN (SK) PENGANGKATAN PEGAWAI / GURU YAYASAN
    // =========================================================================
    public function sk_pengangkatan($id = null)
    {
        $this->init_db();
        
        $surat_edit = null;
        $payload_edit = [];
        if ($id) {
            $surat_edit = $this->db->get_where('surat_keluar', ['id_surat_keluar' => (int)$id])->row();
            if ($surat_edit) {
                $payload_edit = json_decode($surat_edit->isi_surat, true) ?: [];
            }
        }

        $page_title = $surat_edit ? 'Edit SK Pengangkatan Pegawai/Guru Yayasan' : 'Buat SK Pengangkatan Pegawai/Guru Yayasan';
        $this->setPage($page_title, 'surat/sk_pengangkatan', 'solar:document-bold-linear');

        // Data Kop Surat (Default: Kop Yayasan)
        $this->db->order_by('id_kop_surat', 'DESC');
        $kop_list = $this->db->get('surat_kop')->result();
        
        $selected_kop = null;
        if ($surat_edit && !empty($surat_edit->id_kop_surat)) {
            foreach ($kop_list as $kp) {
                if ($kp->id_kop_surat == $surat_edit->id_kop_surat) {
                    $selected_kop = $kp;
                    break;
                }
            }
        }
        if (!$selected_kop) {
            foreach ($kop_list as $kp) {
                if (stripos($kp->nama_kop, 'YAYASAN') !== false || stripos($kp->nama_lembaga, 'YAYASAN') !== false) {
                    $selected_kop = $kp;
                    break;
                }
            }
        }
        if (!$selected_kop && !empty($kop_list)) {
            $selected_kop = $kop_list[0];
        }

        // Data Kode Surat (Default: Kode Surat YMK / Yayasan)
        $this->db->select('sk.*, l.nama_lembaga');
        $this->db->from('surat_kode sk');
        $this->db->join('lembaga l', 'l.id_lembaga = sk.id_lembaga', 'left');
        $this->db->order_by('sk.kode_jenis', 'ASC');
        $kode_list = $this->db->get()->result();

        $selected_kode = null;
        if ($surat_edit && !empty($surat_edit->id_kode_surat)) {
            foreach ($kode_list as $kd) {
                if ($kd->id_kode_surat == $surat_edit->id_kode_surat) {
                    $selected_kode = $kd;
                    break;
                }
            }
        }
        if (!$selected_kode) {
            foreach ($kode_list as $kd) {
                if (stripos($kd->kode_lembaga, 'YMK') !== false || stripos($kd->nama_lembaga, 'YAYASAN') !== false || stripos($kd->nama_jenis, 'KEPUTUSAN') !== false) {
                    $selected_kode = $kd;
                    break;
                }
            }
        }
        if (!$selected_kode && !empty($kode_list)) {
            $selected_kode = $kode_list[0];
        }

        // Hitung Nomor Urut Otomatis
        $nomor_urut = ($surat_edit && !empty($surat_edit->nomor_urut)) ? $surat_edit->nomor_urut : 1;
        if (!$surat_edit && $selected_kode) {
            $last_surat = $this->db->where('id_kode_surat', $selected_kode->id_kode_surat)
                                   ->order_by('id_surat_keluar', 'DESC')
                                   ->get('surat_keluar')
                                   ->row();
            if ($last_surat && !empty($last_surat->nomor_urut)) {
                $nomor_urut = (int)$last_surat->nomor_urut + 1;
            }
        }

        // Data Master PTK (Guru / Pegawai)
        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->order_by('nama_ptk', 'ASC');
        $ptk_list = $this->db->get('ptk')->result();

        // Data Master Lembaga (termasuk Yayasan)
        $this->db->order_by('nama_lembaga', 'ASC');
        $lembaga_list = $this->db->get('lembaga')->result();

        // Data Master Dasar Hukum SK
        $this->db->order_by('urutan', 'ASC');
        $this->db->order_by('id_dasar_hukum', 'ASC');
        $dasar_hukum_list = $this->db->get('surat_dasar_hukum')->result();

        // Data Preset SK Pengangkatan
        $this->db->where('jenis_sk', 'sk_pengangkatan');
        $this->db->order_by('id_preset', 'DESC');
        $preset_list = $this->db->get('surat_preset_sk')->result();

        // Data Yayasan khusus untuk lokasi kabupaten
        $yayasan_row = $this->db->where('TRIM(UPPER(nama_lembaga_singkat))', 'YAYASAN')->get('lembaga')->row();
        $kab_yayasan = 'Ciamis';
        if ($yayasan_row && !empty($yayasan_row->kabupaten)) {
            $raw_k = preg_replace('/^(KAB\.?|KABUPATEN|KOTA)\s+/i', '', trim($yayasan_row->kabupaten));
            $kab_yayasan = ucwords(strtolower($raw_k ?: 'Ciamis'));
        }

        $this->page_data['surat_edit']       = $surat_edit;
        $this->page_data['payload_edit']     = $payload_edit;
        $this->page_data['kop_list']         = $kop_list;
        $this->page_data['selected_kop']     = $selected_kop;
        $this->page_data['kode_list']        = $kode_list;
        $this->page_data['selected_kode']    = $selected_kode;
        $this->page_data['nomor_urut']       = $nomor_urut;
        $this->page_data['ptk_list']         = $ptk_list;
        $this->page_data['lembaga_list']     = $lembaga_list;
        $this->page_data['dasar_hukum_list'] = $dasar_hukum_list;
        $this->page_data['preset_list']      = $preset_list;
        $this->page_data['kab_yayasan']      = $kab_yayasan;

        $this->load->view('surat/form_sk_pengangkatan', $this->page_data);
    }

    public function preset_sk_simpan()
    {
        postAllowed();
        $this->init_db();

        $id_preset   = (int) post('id_preset');
        $nama_preset = trim(post('nama_preset'));
        if (empty($nama_preset)) {
            echo json_encode(['status' => 'error', 'message' => 'Nama preset tidak boleh kosong']);
            return;
        }

        $data = [
            'nama_preset'           => $nama_preset,
            'jenis_sk'              => post('jenis_sk') ?: 'sk_pengangkatan',
            'tentang'               => post('tentang'),
            'menimbang'             => post('menimbang'),
            'mengingat_json'        => post('mengingat_json'),
            'memperhatikan'         => post('memperhatikan'),
            'poin_kedua'            => post('poin_kedua'),
            'poin_ketiga'           => post('poin_ketiga'),
            'poin_keempat'          => post('poin_keempat'),
            'poin_kelima'           => post('poin_kelima'),
            'id_ptk_penandatangan'  => (int) post('id_ptk_penandatangan'),
            'jabatan_penandatangan' => post('jabatan_penandatangan'),
            'payload_json'          => json_encode($_POST)
        ];

        if ($id_preset > 0) {
            $this->db->where('id_preset', $id_preset)->update('surat_preset_sk', $data);
            $saved_id = $id_preset;
            $msg = 'Preset berhasil diperbarui (overwrite)!';
        } else {
            $this->db->insert('surat_preset_sk', $data);
            $saved_id = $this->db->insert_id();
            $msg = 'Preset baru berhasil disimpan!';
        }

        echo json_encode(['status' => 'success', 'id_preset' => $saved_id, 'nama_preset' => $nama_preset, 'message' => $msg]);
    }

    public function preset_sk_load($id)
    {
        $this->init_db();
        $id = (int) $id;
        $row = $this->db->get_where('surat_preset_sk', ['id_preset' => $id])->row();
        if ($row) {
            echo json_encode(['status' => 'success', 'data' => $row]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Preset tidak ditemukan']);
        }
    }

    public function preset_sk_hapus($id)
    {
        postAllowed();
        $this->init_db();

        $id = (int) $id;
        $row = $this->db->get_where('surat_preset_sk', ['id_preset' => $id])->row();
        if ($row) {
            $this->db->where('id_preset', $id)->delete('surat_preset_sk');
            echo json_encode(['status' => 'success', 'message' => 'Preset "' . $row->nama_preset . '" berhasil dihapus']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Preset tidak ditemukan']);
        }
    }

    public function sk_pengangkatan_simpan()
    {
        postAllowed();
        $this->init_db();

        $id_surat_keluar_edit = (int) post('id_surat_keluar');
        $id_kop_surat        = (int) post('id_kop_surat');
        $id_kode_surat       = (int) post('id_kode_surat');
        $nomor_urut          = (int) post('nomor_urut');
        $nomor_surat         = trim(post('nomor_surat'));
        $tanggal_surat       = post('tanggal_surat') ?: date('Y-m-d');
        $tentang             = trim(post('tentang'));
        $menimbang_raw       = post('menimbang');
        if (is_array($menimbang_raw)) {
            $menimbang       = array_values(array_filter(array_map('trim', $menimbang_raw)));
        } else {
            $menimbang       = trim($menimbang_raw);
        }
        $mengingat_arr       = post('mengingat'); // Array text dasar hukum
        $memperhatikan       = trim(post('memperhatikan'));
        $id_lembaga_tujuan   = (int) post('id_lembaga_tujuan');
        $id_ptk              = (int) post('id_ptk');
        $tmt                 = post('tmt') ?: date('Y-m-d');
        $poin_kedua          = trim(post('poin_kedua'));
        $poin_ketiga         = trim(post('poin_ketiga'));
        $poin_keempat        = trim(post('poin_keempat'));
        $poin_kelima         = trim(post('poin_kelima'));
        $id_ptk_penandatangan= (int) post('id_ptk_penandatangan');
        $jabatan_penandatangan= trim(post('jabatan_penandatangan')) ?: 'Ketua Yayasan';
        $tipe_ttd            = post('tipe_ttd') ?: 'digital';

        // Ambil data PTK yang diangkat
        $ptk_target = $this->db->get_where('ptk', ['id_ptk' => $id_ptk])->row();
        // Ambil data Lembaga tujuan
        $lembaga_target = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga_tujuan])->row();
        $nama_lembaga_target = $lembaga_target ? $lembaga_target->nama_lembaga : '';

        $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $ptk_tempat = ($ptk_target && !empty($ptk_target->tempat_lahir)) ? ucwords(strtolower(trim($ptk_target->tempat_lahir))) : '-';
        $ptk_tgl = '-';
        if ($ptk_target && !empty($ptk_target->tanggal_lahir) && $ptk_target->tanggal_lahir !== '0000-00-00') {
            $time = strtotime($ptk_target->tanggal_lahir);
            if ($time) {
                $d = date('j', $time);
                $m = (int)date('n', $time);
                $y = date('Y', $time);
                $ptk_tgl = $d . ' ' . (isset($bulan_indo[$m]) ? $bulan_indo[$m] : date('F', $time)) . ' ' . $y;
            }
        }
        $ttl_ptk_target = ($ptk_tempat !== '-' || $ptk_tgl !== '-') ? (($ptk_tempat !== '-' ? $ptk_tempat : '') . ($ptk_tempat !== '-' && $ptk_tgl !== '-' ? ', ' : '') . ($ptk_tgl !== '-' ? $ptk_tgl : '')) : '-';
        
        // Format Alamat Lengkap PTK Target (dengan non-breaking wrapper agar Kab. Ciamis dll tidak terpisah beda baris)
        $addr_parts = [];
        if ($ptk_target) {
            $raw_alamat = !empty($ptk_target->alamat) ? trim($ptk_target->alamat) : (!empty($ptk_target->alamat_jalan) ? trim($ptk_target->alamat_jalan) : '');
            if ($raw_alamat) {
                $addr_parts[] = '<span style="white-space: nowrap;">' . htmlspecialchars(ucwords(strtolower($raw_alamat))) . '</span>';
            }
            $rt = !empty($ptk_target->rt) ? trim($ptk_target->rt) : '';
            $rw = !empty($ptk_target->rw) ? trim($ptk_target->rw) : '';
            if ($rt || $rw) {
                $rtrw = '';
                if ($rt) $rtrw .= 'RT&nbsp;' . sprintf('%02d', (int)$rt);
                if ($rw) $rtrw .= ($rtrw ? '&nbsp;' : '') . 'RW&nbsp;' . sprintf('%02d', (int)$rw);
                $addr_parts[] = '<span style="white-space: nowrap;">' . $rtrw . '</span>';
            }
            $desa = !empty($ptk_target->kelurahan_desa) ? trim($ptk_target->kelurahan_desa) : (!empty($ptk_target->desa) ? trim($ptk_target->desa) : '');
            if ($desa) {
                $clean_desa = preg_replace('/^(DESA|KEL\.?|KELURAHAN)\s+/i', '', $desa);
                $addr_parts[] = '<span style="white-space: nowrap;">Desa&nbsp;' . htmlspecialchars(ucwords(strtolower($clean_desa))) . '</span>';
            }
            $kec = !empty($ptk_target->kecamatan) ? trim($ptk_target->kecamatan) : '';
            if ($kec) {
                $clean_kec = preg_replace('/^(KEC\.?|KECAMATAN)\s+/i', '', $kec);
                $addr_parts[] = '<span style="white-space: nowrap;">Kec.&nbsp;' . htmlspecialchars(ucwords(strtolower($clean_kec))) . '</span>';
            }
            $kab = !empty($ptk_target->kabupaten) ? trim($ptk_target->kabupaten) : '';
            if ($kab) {
                $clean_kab = preg_replace('/^(KAB\.?|KABUPATEN|KOTA)\s+/i', '', $kab);
                $addr_parts[] = '<span style="white-space: nowrap;">Kab.&nbsp;' . htmlspecialchars(ucwords(strtolower($clean_kab))) . '</span>';
            }
            $prov = !empty($ptk_target->provinsi) ? trim($ptk_target->provinsi) : '';
            if ($prov) {
                $clean_prov = preg_replace('/^(PROV\.?|PROVINSI)\s+/i', '', $prov);
                $addr_parts[] = '<span style="white-space: nowrap;">Prov.&nbsp;' . htmlspecialchars(ucwords(strtolower($clean_prov))) . '</span>';
            }
        }
        $alamat_ptk_target = !empty($addr_parts) ? implode(' ', $addr_parts) : '-';

        $id_preset_loaded    = (int) post('id_preset_loaded');

        // Format isi_surat JSON terstruktur khusus SK Pengangkatan
        $sk_payload = [
            'jenis_dokumen'         => 'sk_pengangkatan',
            'id_preset'             => $id_preset_loaded,
            'tentang'               => $tentang,
            'menimbang'             => $menimbang,
            'mengingat'             => is_array($mengingat_arr) ? array_values(array_filter($mengingat_arr)) : [],
            'memperhatikan'         => $memperhatikan,
            'id_lembaga_target'     => $id_lembaga_tujuan,
            'nama_lembaga_target'   => $nama_lembaga_target,
            'id_ptk_target'         => $id_ptk,
            'nama_ptk_target'       => $ptk_target ? $ptk_target->nama_ptk : '',
            'ttl_ptk_target'        => $ttl_ptk_target,
            'alamat_ptk_target'     => $alamat_ptk_target,
            'jk_ptk_target'         => $ptk_target ? (!empty($ptk_target->jenis_kelamin) && $ptk_target->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan') : '-',
            'tmt'                   => $tmt,
            'poin_kedua'            => $poin_kedua,
            'poin_ketiga'           => $poin_ketiga,
            'poin_keempat'          => $poin_keempat,
            'poin_kelima'           => $poin_kelima,
            'id_ptk_penandatangan'  => $id_ptk_penandatangan,
            'jabatan_penandatangan' => $jabatan_penandatangan
        ];

        // Ambil data Yayasan untuk id_lembaga pemilik SK
        $yayasan_row = $this->db->where('TRIM(UPPER(nama_lembaga_singkat))', 'YAYASAN')->get('lembaga')->row();
        $id_lembaga_owner = $yayasan_row ? $yayasan_row->id_lembaga : ($lembaga_target ? $lembaga_target->id_lembaga : 1);

        $data_surat = [
            'id_lembaga'         => $id_lembaga_owner,
            'id_kode_surat'      => $id_kode_surat,
            'id_template_surat'  => null,
            'metode_pembuatan'   => 'Otomatis',
            'jenis_template'     => 'sk_pengangkatan',
            'id_kop_surat'       => $id_kop_surat,
            'id_siswa'           => null,
            'tanggal_surat'      => $tanggal_surat,
            'nomor_urut'         => $nomor_urut,
            'nomor_surat'        => $nomor_surat,
            'tujuan_surat'       => $ptk_target ? $ptk_target->nama_ptk : '-',
            'perihal'            => 'SK ' . $tentang,
            'isi_surat'          => json_encode($sk_payload, JSON_PRETTY_PRINT),
            'penandatangan_nama' => '',
            'penandatangan_jabatan' => $jabatan_penandatangan,
            'tipe_ttd'           => $tipe_ttd,
            'status'             => 'Selesai',
            'token_validasi'     => md5($nomor_surat . time())
        ];

        if ($id_surat_keluar_edit > 0) {
            unset($data_surat['token_validasi']);
            $this->db->where('id_surat_keluar', $id_surat_keluar_edit)->update('surat_keluar', $data_surat);
            
            $this->db->where('id_surat_keluar', $id_surat_keluar_edit)->delete('surat_keluar_penandatangan');
            if ($id_ptk_penandatangan > 0) {
                $this->db->insert('surat_keluar_penandatangan', [
                    'id_surat_keluar' => $id_surat_keluar_edit,
                    'id_ptk'          => $id_ptk_penandatangan,
                    'jabatan'         => $jabatan_penandatangan,
                    'urutan'          => 1
                ]);
            }

            $this->activity_model->add(logged('name') . ' memperbarui SK Pengangkatan: ' . $nomor_surat, logged('id'));
            $this->flashSuccess('SK Pengangkatan Pegawai/Guru Yayasan berhasil diperbarui.');
            redirect('surat/keluar_preview/' . $id_surat_keluar_edit);
        } else {
            $this->db->insert('surat_keluar', $data_surat);
            $id_surat_keluar = $this->db->insert_id();

            if ($id_ptk_penandatangan > 0) {
                $this->db->insert('surat_keluar_penandatangan', [
                    'id_surat_keluar' => $id_surat_keluar,
                    'id_ptk'          => $id_ptk_penandatangan,
                    'jabatan'         => $jabatan_penandatangan,
                    'urutan'          => 1
                ]);
            }

            $this->activity_model->add(logged('name') . ' membuat SK Pengangkatan: ' . $nomor_surat, logged('id'));
            $this->flashSuccess('SK Pengangkatan Pegawai/Guru Yayasan berhasil diterbitkan.');
            redirect('surat/keluar_preview/' . $id_surat_keluar);
        }

        redirect('surat/keluar_preview/' . $id_surat_keluar);
    }

    // =========================================================================
    // SK BEBAN KERJA GURU, TENAGA ADMINISTRASI, DAN TUGAS TAMBAHAN PTK (SMP/SMA)
    // =========================================================================
    public function sk_beban_kerja($id = null)
    {
        $this->init_db();

        $surat_edit = null;
        $payload_edit = [];
        if ($id) {
            $surat_edit = $this->db->get_where('surat_keluar', ['id_surat_keluar' => (int)$id])->row();
            if ($surat_edit) {
                $payload_edit = json_decode($surat_edit->isi_surat, true) ?: [];
            }
        }

        // Tentukan Lembaga (SMP atau SMA)
        $id_lembaga_req = (int)$this->input->get('id_lembaga');
        if ($surat_edit && !empty($surat_edit->id_lembaga)) {
            $id_lembaga = (int)$surat_edit->id_lembaga;
        } elseif (!empty($payload_edit['id_lembaga'])) {
            $id_lembaga = (int)$payload_edit['id_lembaga'];
        } elseif ($id_lembaga_req > 0) {
            $id_lembaga = $id_lembaga_req;
        } else {
            $id_lembaga = 1; // Default SMP
        }

        // Ambil daftar lembaga khusus SMP & SMA
        $this->db->where_in('nama_lembaga_singkat', ['SMPMK', 'SMAMK']);
        $this->db->or_where_in('bentuk_pendidikan', ['SMP', 'SMA']);
        $this->db->order_by('id_lembaga', 'ASC');
        $lembaga_sekolah_list = $this->db->get('lembaga')->result();
        if (empty($lembaga_sekolah_list)) {
            $lembaga_sekolah_list = $this->db->order_by('id_lembaga', 'ASC')->get('lembaga')->result();
        }

        // Validasi id_lembaga agar pasti merupakan SMP atau SMA
        $valid_ids = array_map(function($l) { return (int)$l->id_lembaga; }, $lembaga_sekolah_list);
        if (!in_array($id_lembaga, $valid_ids, true) && !empty($valid_ids)) {
            $id_lembaga = $valid_ids[0];
        }

        // Tahun Pelajaran List & Aktif
        $this->db->order_by('id_tahun_pelajaran', 'DESC');
        $tp_list = $this->db->get('pembelajaran_tahun_pelajaran')->result();
        $tp_aktif = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        if (!$tp_aktif && !empty($tp_list)) {
            $tp_aktif = $tp_list[0];
        }

        $id_tahun_pelajaran = !empty($payload_edit['id_tahun_pelajaran'])
            ? (int)$payload_edit['id_tahun_pelajaran']
            : ($tp_aktif ? (int)$tp_aktif->id_tahun_pelajaran : 0);

        $page_title = $surat_edit
            ? 'Edit SK Beban Kerja Guru, TAS & Tugas Tambahan PTK'
            : 'Buat SK Beban Kerja Guru, TAS & Tugas Tambahan PTK';
        $this->setPage($page_title, 'surat/sk_beban_kerja', 'solar:clipboard-list-bold-duotone');

        // Kop Surat List
        $this->db->where('status', 'Aktif');
        $this->db->order_by('id_kop_surat', 'ASC');
        $kop_list = $this->db->get('surat_kop')->result();

        // Kode Surat List
        $this->db->select('sk.*, l.nama_lembaga');
        $this->db->from('surat_kode sk');
        $this->db->join('lembaga l', 'l.id_lembaga = sk.id_lembaga', 'left');
        $this->db->where('sk.status', 'Aktif');
        $this->db->order_by('sk.id_lembaga', 'ASC');
        $this->db->order_by('sk.kode_jenis', 'ASC');
        $kode_list = $this->db->get()->result();

        // Build auto-loaded data dari settingan pembelajaran untuk lembaga terpilih
        $auto_data = $this->buildBebanKerjaData($id_lembaga, $id_tahun_pelajaran, $surat_edit ? (int)$surat_edit->id_surat_keluar : 0);

        // Selected Kop
        $selected_kop = null;
        $target_kop_id = ($surat_edit && !empty($surat_edit->id_kop_surat))
            ? (int)$surat_edit->id_kop_surat
            : (int)$auto_data['lembaga_info']['id_kop_surat'];
        foreach ($kop_list as $kp) {
            if ((int)$kp->id_kop_surat === $target_kop_id) {
                $selected_kop = $kp;
                break;
            }
        }
        if (!$selected_kop && !empty($kop_list)) {
            $selected_kop = $kop_list[0];
        }

        // Selected Kode
        $selected_kode = null;
        $target_kode_id = ($surat_edit && !empty($surat_edit->id_kode_surat))
            ? (int)$surat_edit->id_kode_surat
            : (int)$auto_data['lembaga_info']['id_kode_surat'];
        foreach ($kode_list as $kd) {
            if ((int)$kd->id_kode_surat === $target_kode_id) {
                $selected_kode = $kd;
                break;
            }
        }
        if (!$selected_kode && !empty($kode_list)) {
            $selected_kode = $kode_list[0];
        }

        $nomor_urut = ($surat_edit && !empty($surat_edit->nomor_urut))
            ? (int)$surat_edit->nomor_urut
            : (int)$auto_data['lembaga_info']['nomor_urut'];

        // Data Master PTK Aktif
        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->order_by('nama_ptk', 'ASC');
        $ptk_list = $this->db->get('ptk')->result();
        foreach ($ptk_list as $p) {
            $p->nama_lengkap = $this->formatNamaPtkLengkap($p->nama_ptk, $p->gelar_depan ?? '', $p->gelar_belakang ?? '', false);
            $p->nama_lengkap_upper = $this->formatNamaPtkLengkap($p->nama_ptk, $p->gelar_depan ?? '', $p->gelar_belakang ?? '', true);
            $p->niy_formatted = $this->formatNiyDisplay($p->niy ?? '');
        }

        // Data Master Mapel Aktif
        $this->db->where('status', 'Aktif');
        $this->db->order_by('urutan', 'ASC');
        $this->db->order_by('id_mapel', 'ASC');
        $mapel_list = $this->db->get('mapel')->result();

        // Data Master Dasar Hukum SK
        $this->db->order_by('urutan', 'ASC');
        $this->db->order_by('id_dasar_hukum', 'ASC');
        $dasar_hukum_list = $this->db->get('surat_dasar_hukum')->result();

        // Data Preset SK Beban Kerja
        $this->db->where('jenis_sk', 'sk_beban_kerja');
        $this->db->order_by('id_preset', 'DESC');
        $preset_list = $this->db->get('surat_preset_sk')->result();

        // Default 15 Dasar Hukum sesuai berkas SK Beban Kerja Resmi
        $default_mengingat_sk_beban = [
            'Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional',
            'Undang-Undang Nomor 14 Tahun 2005 tentang Guru dan Dosen',
            'Peraturan Pemerintah RI Nomor 19 Tahun 2017 tentang Perubahan Atas Peraturan Pemerintah Nomor 74 Tahun 2008 tentang Guru',
            'Peraturan Pemerintah RI Nomor 13 Th 2015 tentang Perubahan Kedua Atas Peraturan Pemerintah Nomor 19 Tahun 2005 tentang Standar Nasional Pendidikan',
            'Permendiknas Nomor 16 Tahun 2007 tentang Standar Kualifikasi Akademik dan Kompetensi Guru',
            'Permendiknas Nomor 18 Tahun 2007 tentang Sertifikasi Bagi Guru Dalam Jabatan',
            'Permenpan dan RB Nomor 16 Tahun 2009 tentang Jabatan Fungsional Guru dan Angka Kreditnya',
            'Permendiknas Nomor 39 Tahun 2009 tentang Pemenuhan Beban Kerja Guru dan Pengawas Satuan Pendidikan',
            'Permendiknas Nomor 27 Tahun 2010 tentang Program Induksi Bagi Guru Pemula',
            'Permendiknas Nomor 28 Tahun 2010 tentang Penugasan Guru Sebagai Kepala Sekolah/Madrasah',
            'Permendiknas Nomor 35 Tahun 2010 tentang Petunjuk Teknis Pelaksanaan Jabatan Fungsional Guru dan Angka Kreditnya',
            'Permendikbud Nomor 160 Th 2014 tentang Pemberlakuan Kurikulum Tahun 2006 dan Kurikulum 2013',
            'Permendikbud Nomor 22 Tahun 2016 tentang Standar Proses Pendidikan Dasar dan Menengah',
            'Permendikbud Nomor 6 Tahun 2018 tentang Penugasan Guru Sebagai Kepala Sekolah',
            'Peraturan Gubernur Jawa Barat Nomor 69 Tahun 2013 tentang Pembelajaran Muatan Lokal Bahasa dan Sastra Daerah pada Jenjang Pendidikan Dasar dan Menengah'
        ];

        $this->page_data['surat_edit']                 = $surat_edit;
        $this->page_data['payload_edit']               = $payload_edit;
        $this->page_data['id_lembaga']                 = $id_lembaga;
        $this->page_data['id_tahun_pelajaran']         = $id_tahun_pelajaran;
        $this->page_data['lembaga_sekolah_list']       = $lembaga_sekolah_list;
        $this->page_data['tp_list']                    = $tp_list;
        $this->page_data['kop_list']                   = $kop_list;
        $this->page_data['selected_kop']               = $selected_kop;
        $this->page_data['kode_list']                  = $kode_list;
        $this->page_data['selected_kode']              = $selected_kode;
        $this->page_data['nomor_urut']                 = $nomor_urut;
        $this->page_data['ptk_list']                   = $ptk_list;
        $this->page_data['mapel_list']                 = $mapel_list;
        $this->page_data['dasar_hukum_list']           = $dasar_hukum_list;
        $this->page_data['preset_list']                = $preset_list;
        $this->page_data['auto_data']                  = $auto_data;
        $this->page_data['default_mengingat_sk_beban'] = $default_mengingat_sk_beban;

        $this->load->view('surat/form_sk_beban_kerja', $this->page_data);
    }

    public function get_beban_kerja_data_ajax()
    {
        $this->init_db();
        $id_lembaga = (int)$this->input->get('id_lembaga') ?: 1;
        $id_tahun_pelajaran = (int)$this->input->get('id_tahun_pelajaran');
        $exclude_id = (int)$this->input->get('exclude_id');

        $data = $this->buildBebanKerjaData($id_lembaga, $id_tahun_pelajaran, $exclude_id);
        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'data'   => $data
        ]));
    }

    private function buildBebanKerjaData($id_lembaga, $id_tahun_pelajaran = 0, $exclude_surat_id = 0)
    {
        $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => (int)$id_lembaga])->row();
        if (!$lembaga) {
            $lembaga = $this->db->order_by('id_lembaga', 'ASC')->get('lembaga')->row();
            $id_lembaga = $lembaga ? (int)$lembaga->id_lembaga : 1;
        }

        $is_sma = ($lembaga && (strtoupper(trim($lembaga->bentuk_pendidikan ?? '')) === 'SMA' || stripos($lembaga->nama_lembaga ?? '', 'SMA') !== false || strtoupper(trim($lembaga->nama_lembaga_singkat ?? '')) === 'SMAMK'));
        $jenjang = $is_sma ? 'SMA' : 'SMP';

        // Tahun Pelajaran
        if ($id_tahun_pelajaran <= 0) {
            $tp_row = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
            if (!$tp_row) {
                $tp_row = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->row();
            }
            $id_tahun_pelajaran = $tp_row ? (int)$tp_row->id_tahun_pelajaran : 0;
        } else {
            $tp_row = $this->db->get_where('pembelajaran_tahun_pelajaran', ['id_tahun_pelajaran' => (int)$id_tahun_pelajaran])->row();
        }
        $tahun_pelajaran_label = $tp_row ? $tp_row->tahun_pelajaran : (date('Y') . '/' . (date('Y') + 1));

        // Pilih Kop Surat sesuai jenjang (SMP / SMA)
        $kop_list = $this->db->where('status', 'Aktif')->order_by('id_kop_surat', 'ASC')->get('surat_kop')->result();
        $id_kop_surat = 0;
        foreach ($kop_list as $kp) {
            if (stripos($kp->nama_kop, $jenjang) !== false || stripos($kp->nama_lembaga, $jenjang) !== false) {
                $id_kop_surat = (int)$kp->id_kop_surat;
                break;
            }
        }
        if (!$id_kop_surat && !empty($kop_list)) {
            $id_kop_surat = (int)$kop_list[0]->id_kop_surat;
        }

        // Pilih Kode Surat SK Kepala Sekolah sesuai lembaga (SMPMK / SMAMK)
        $kode_list = $this->db->where('id_lembaga', (int)$id_lembaga)->where('status', 'Aktif')->order_by('id_kode_surat', 'ASC')->get('surat_kode')->result();
        $selected_kode = null;
        foreach ($kode_list as $kd) {
            if (stripos($kd->nama_jenis, 'Keputusan') !== false || $kd->kode_jenis === '01') {
                $selected_kode = $kd;
                break;
            }
        }
        if (!$selected_kode && !empty($kode_list)) {
            $selected_kode = $kode_list[0];
        }

        $nomor_urut = 1;
        $nomor_surat = '01.001/' . ($is_sma ? 'SMAMK' : 'SMPMK') . '/VII/' . date('Y');
        if ($selected_kode) {
            $nomor_urut = $this->nextNomorUrut($selected_kode->id_kode_surat, date('Y'), $exclude_surat_id);
            $nomor_surat = $this->formatNomorSurat($selected_kode, $nomor_urut, date('Y'), date('Y-m-d'));
        }

        // Kepala Sekolah
        $id_kepsek = ($lembaga && !empty($lembaga->id_ptk_kepsek)) ? (int)$lembaga->id_ptk_kepsek : 0;
        $kepsek = null;
        if ($id_kepsek > 0) {
            $kepsek = $this->db->get_where('ptk', ['id_ptk' => $id_kepsek])->row();
        }
        if (!$kepsek) {
            $kepsek = $this->db->get_where('ptk', ['penugasan' => 'Kepala Sekolah', 'status_keaktifan' => 'Aktif'])->row();
        }
        $nama_kepsek_normal = $kepsek ? $this->formatNamaPtkLengkap($kepsek->nama_ptk, $kepsek->gelar_depan ?? '', $kepsek->gelar_belakang ?? '', false) : 'Dr. Siti Julaeha, M.Pd., Gr.';
        $nama_kepsek_upper  = $kepsek ? $this->formatNamaPtkLengkap($kepsek->nama_ptk, $kepsek->gelar_depan ?? '', $kepsek->gelar_belakang ?? '', true) : 'Dr. SITI JULAEHA, M.Pd., Gr.';
        $niy_kepsek         = $kepsek ? $this->formatNiyDisplay($kepsek->niy ?? '') : '201507 1500 2 002';

        // Lokasi Ditetapkan (Kecamatan lembaga, e.g. Panjalu)
        $raw_kec = ($lembaga && !empty($lembaga->kecamatan)) ? trim($lembaga->kecamatan) : 'Panjalu';
        if (is_numeric($raw_kec) && $this->db->table_exists('reg_kecamatan')) {
            $reg_kec = $this->db->get_where('reg_kecamatan', ['id_kec' => $raw_kec])->row();
            if ($reg_kec && !empty($reg_kec->nama)) {
                $raw_kec = $reg_kec->nama;
            }
        }
        $clean_kec = preg_replace('/^(KEC\.?|KECAMATAN)\s+/i', '', $raw_kec);
        $ditetapkan_di = ucwords(strtolower($clean_kec ?: 'Panjalu'));

        $jabatan_header_1 = $is_sma
            ? 'KEPALA SEKOLAH MENENGAH ATAS (SMA)'
            : 'KEPALA SEKOLAH MENENGAH PERTAMA (SMP)';
        $jabatan_header_2 = strtoupper(trim(preg_replace('/^(SMP|SMA)\s+/i', '', $lembaga ? $lembaga->nama_lembaga : 'MIFTAHUL KHOER BOARDING SCHOOL')));

        $tembusan_default = $is_sma
            ? [
                'Kepala Cabang Dinas Pendidikan Wilayah XIII',
                'Ketua Yayasan Miftahul Khoer El-Istohary',
                'Yang bersangkutan'
            ]
            : [
                'Kepala Dinas Pendidikan Kabupaten Ciamis',
                'Ketua Yayasan Miftahul Khoer El-Istohary',
                'Yang bersangkutan'
            ];

        // =====================================================================
        // 1. AMBIL DAFTAR ROMBEL (PEMBELAJARAN) KHUSUS LEMBAGA INI (SMP ATAU SMA)
        // =====================================================================
        $this->db->select('p.id_pembelajaran, p.id_tingkat_sekolah, t.nama_tingkat, t.tingkat_angka, p.id_rombel, r.nama_rombel, p.id_ptk_wali, w.nama_ptk as wali_nama, w.gelar_depan as wali_gd, w.gelar_belakang as wali_gb');
        $this->db->from('pembelajaran p');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left');
        $this->db->where('p.id_lembaga', (int)$id_lembaga);
        $this->db->where('p.id_tahun_pelajaran', (int)$id_tahun_pelajaran);
        $this->db->where('p.status', 'Aktif');
        $this->db->order_by('CAST(t.tingkat_angka AS UNSIGNED)', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $pembelajaran_rows = $this->db->get()->result();

        // Fallback jika di tahun pelajaran terpilih belum ada yang berstatus Aktif, ambil semua status di tahun itu
        if (empty($pembelajaran_rows)) {
            $this->db->select('p.id_pembelajaran, p.id_tingkat_sekolah, t.nama_tingkat, t.tingkat_angka, p.id_rombel, r.nama_rombel, p.id_ptk_wali, w.nama_ptk as wali_nama, w.gelar_depan as wali_gd, w.gelar_belakang as wali_gb');
            $this->db->from('pembelajaran p');
            $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
            $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
            $this->db->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left');
            $this->db->where('p.id_lembaga', (int)$id_lembaga);
            $this->db->where('p.id_tahun_pelajaran', (int)$id_tahun_pelajaran);
            $this->db->order_by('CAST(t.tingkat_angka AS UNSIGNED)', 'ASC');
            $this->db->order_by('r.nama_rombel', 'ASC');
            $pembelajaran_rows = $this->db->get()->result();
        }

        $rombels = [];
        $tingkat_counter = [];
        $pembelajaran_ids = [];
        foreach ($pembelajaran_rows as $pr) {
            $ta = (string)$pr->tingkat_angka;
            $tingkat_counter[$ta] = ($tingkat_counter[$ta] ?? 0) + 1;
            $huruf = chr(64 + $tingkat_counter[$ta]); // A, B, C...
            $col_key = 'rombel_' . $pr->id_pembelajaran;
            $pembelajaran_ids[] = (int)$pr->id_pembelajaran;
            $rombels[] = [
                'key'             => $col_key,
                'id_pembelajaran' => (int)$pr->id_pembelajaran,
                'tingkat_angka'   => $ta,
                'nama_tingkat'    => $pr->nama_tingkat,
                'nama_rombel'     => $pr->nama_rombel,
                'kode_huruf'      => $huruf,
                'label'           => $huruf // Default tampilkan A, B seperti di PDF, bisa diganti ke nama_rombel di form
            ];
        }

        // =====================================================================
        // 2. LAMPIRAN 1: PEMBAGIAN BEBAN KERJA GURU (DARI PEMBELAJARAN_MAPEL)
        // =====================================================================
        $lampiran1 = [];

        // Baris 1: Kepala Sekolah (Ekuivalensi 24 JP sesuai SK PBM)
        $empty_jam = [];
        foreach ($rombels as $rb) {
            $empty_jam[$rb['key']] = '';
        }
        $lampiran1[] = [
            'id_ptk'       => $kepsek ? (int)$kepsek->id_ptk : 0,
            'nama_guru'    => $nama_kepsek_normal,
            'mapel'        => 'Kepala Sekolah',
            'jam'          => $empty_jam,
            'total_manual' => 24
        ];

        $ptk_ids_in_lembaga = [];
        if ($kepsek) {
            $ptk_ids_in_lembaga[(int)$kepsek->id_ptk] = true;
        }

        if (!empty($pembelajaran_ids)) {
            $this->db->select('pm.id_pembelajaran, pm.id_mapel, pm.jumlah_jam, pm.id_ptk, m.nama_mapel, m.mapel_singkat, m.urutan as urutan_mapel, ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang, ptk.niy');
            $this->db->from('pembelajaran_mapel pm');
            $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
            $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
            $this->db->where_in('pm.id_pembelajaran', $pembelajaran_ids);
            $this->db->where('pm.jumlah_jam >', 0);
            $this->db->where('pm.id_ptk IS NOT NULL', null, false);
            $this->db->where('pm.id_ptk >', 0);
            $this->db->order_by('ptk.niy', 'ASC');
            $this->db->order_by('ptk.nama_ptk', 'ASC');
            $this->db->order_by('m.urutan', 'ASC');
            $this->db->order_by('m.id_mapel', 'ASC');
            $pm_rows = $this->db->get()->result();

            // Kelompokkan berdasarkan (id_ptk, id_mapel)
            $grouped_pm = [];
            foreach ($pm_rows as $pm) {
                $pid = (int)$pm->id_ptk;
                $mid = (int)$pm->id_mapel;
                $ptk_ids_in_lembaga[$pid] = true;
                $gkey = $pid . '_' . $mid;
                if (!isset($grouped_pm[$gkey])) {
                    $grouped_pm[$gkey] = [
                        'id_ptk'       => $pid,
                        'nama_guru'    => $this->formatNamaPtkLengkap($pm->nama_ptk, $pm->gelar_depan ?? '', $pm->gelar_belakang ?? '', false),
                        'mapel'        => $pm->nama_mapel,
                        'jam'          => $empty_jam,
                        'total_manual' => ''
                    ];
                }
                $col_key = 'rombel_' . (int)$pm->id_pembelajaran;
                if (array_key_exists($col_key, $grouped_pm[$gkey]['jam'])) {
                    $grouped_pm[$gkey]['jam'][$col_key] = (int)$pm->jumlah_jam;
                }
            }

            // Urutkan agar jika Kepala Sekolah juga mengajar mapel di lembaga ini, baris mapelnya berada tepat di bawah baris Kepala Sekolah
            $kepsek_id = $kepsek ? (int)$kepsek->id_ptk : 0;
            foreach ($grouped_pm as $item) {
                if ($kepsek_id > 0 && $item['id_ptk'] === $kepsek_id) {
                    $lampiran1[] = $item;
                }
            }
            foreach ($grouped_pm as $item) {
                if ($kepsek_id <= 0 || $item['id_ptk'] !== $kepsek_id) {
                    $lampiran1[] = $item;
                }
            }
        }

        // =====================================================================
        // 3. LAMPIRAN 2: PEMBAGIAN TUGAS TENAGA ADMINISTRASI SEKOLAH (TAS)
        // =====================================================================
        $lampiran2 = [];
        $added_tas = [];

        // Cek dari gaji_ptk_tunjangan_rutin & ptk dengan penugasan TAS / Guru & TAS
        $tunjangan_map = [];
        if ($this->db->table_exists('gaji_ptk_tunjangan_rutin')) {
            $t_rows = $this->db->get('gaji_ptk_tunjangan_rutin')->result();
            foreach ($t_rows as $tr) {
                $tunjangan_map[(int)$tr->id_ptk][] = trim($tr->nama_tunjangan);
            }
        }

        // Ambil PTK aktif yang bertugas sebagai TAS / memiliki jabatan TU / Operator
        $all_ptk = $this->db->where('status_keaktifan', 'Aktif')->order_by('niy', 'ASC')->order_by('nama_ptk', 'ASC')->get('ptk')->result();
        $tas_candidates = [];
        foreach ($all_ptk as $p) {
            $pid = (int)$p->id_ptk;
            $penugasan = trim($p->penugasan ?? '');
            $t_list = $tunjangan_map[$pid] ?? [];
            $jabatan_tas = '';
            $priority = 99;

            foreach ($t_list as $tn) {
                if (stripos($tn, 'Kepala TU') !== false || stripos($tn, 'Kepala TAS') !== false) {
                    $jabatan_tas = 'Kepala Tenaga Administrasi Sekolah';
                    $priority = 1;
                    break;
                } elseif (stripos($tn, 'Operator') !== false || stripos($tn, 'Dapodik') !== false) {
                    $jabatan_tas = 'Operator Sekolah';
                    $priority = 2;
                    break;
                } elseif (stripos($tn, 'Rekap Data') !== false || stripos($tn, 'Data Kelas') !== false) {
                    $jabatan_tas = 'Pengelola Data Kelas';
                    $priority = 4;
                    break;
                } elseif (stripos($tn, 'TU') !== false || stripos($tn, 'Tendik') !== false || stripos($tn, 'Administrasi') !== false) {
                    $jabatan_tas = 'Tenaga Administrasi Umum';
                    $priority = 3;
                    break;
                }
            }

            if ($jabatan_tas === '' && in_array($penugasan, ['TAS', 'Guru & TAS'], true)) {
                $jabatan_tas = 'Tenaga Administrasi Umum';
                $priority = 5;
            }

            if ($jabatan_tas !== '') {
                $tas_candidates[] = [
                    'priority'   => $priority,
                    'id_ptk'     => $pid,
                    'nama_guru'  => $this->formatNamaPtkLengkap($p->nama_ptk, $p->gelar_depan ?? '', $p->gelar_belakang ?? '', false),
                    'jabatan'    => $jabatan_tas,
                    'keterangan' => ''
                ];
            }
        }

        usort($tas_candidates, function($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] - $b['priority'];
            }
            return strcmp($a['nama_guru'], $b['nama_guru']);
        });

        foreach ($tas_candidates as $tc) {
            unset($tc['priority']);
            $lampiran2[] = $tc;
        }

        // =====================================================================
        // 4. LAMPIRAN 3: PEMBAGIAN TUGAS TAMBAHAN PTK (SPESIFIK LEMBAGA SMP/SMA)
        // =====================================================================
        $lampiran3 = [];

        // A. Tugas Tambahan dari tabel tugas_tambahan_ptk (jika ada)
        if ($this->db->table_exists('tugas_tambahan_ptk') && $this->db->table_exists('master_tugas_tambahan')) {
            $this->db->select('t.*, p.nama_ptk, p.gelar_depan, p.gelar_belakang, m.nama as nama_tugas, m.jenis');
            $this->db->from('tugas_tambahan_ptk t');
            $this->db->join('ptk p', 'p.id_ptk = t.id_ptk');
            $this->db->join('master_tugas_tambahan m', 'm.id = t.id_tugas_tambahan');
            $this->db->where('p.status_keaktifan', 'Aktif');
            $tutam_rows = $this->db->get()->result();
            foreach ($tutam_rows as $tr) {
                $pid = (int)$tr->id_ptk;
                // Hanya masukkan jika PTK mengajar di lembaga ini atau tugas tambahan umum sekolah
                if (isset($ptk_ids_in_lembaga[$pid]) || empty($ptk_ids_in_lembaga)) {
                    $lampiran3[] = [
                        'id_ptk'     => $pid,
                        'nama_guru'  => $this->formatNamaPtkLengkap($tr->nama_ptk, $tr->gelar_depan ?? '', $tr->gelar_belakang ?? '', false),
                        'jabatan'    => $tr->nama_tugas,
                        'keterangan' => ''
                    ];
                }
            }
        }

        // B. Wakasek / Tugas Tambahan dari gaji_ptk_tunjangan_rutin (non-TU/non-Operator) untuk guru di lembaga ini
        foreach ($all_ptk as $p) {
            $pid = (int)$p->id_ptk;
            $t_list = $tunjangan_map[$pid] ?? [];
            foreach ($t_list as $tn) {
                if (stripos($tn, 'TU') !== false || stripos($tn, 'Operator') !== false || stripos($tn, 'Tendik') !== false || stripos($tn, 'Administrasi') !== false) {
                    continue;
                }
                // Filter hanya jika relevan dengan lembaga ini atau guru mengajar di lembaga ini
                if (!empty($ptk_ids_in_lembaga) && !isset($ptk_ids_in_lembaga[$pid])) {
                    continue;
                }
                $jab_clean = $tn;
                if (stripos($tn, 'Wakasek Kurikulum') !== false) {
                    $jab_clean = 'Waka Kurikulum';
                } elseif (stripos($tn, 'Wakasek Kesiswaan') !== false) {
                    $jab_clean = 'Waka Kesiswaan';
                } elseif (stripos($tn, 'Waka Kep') !== false) {
                    $jab_clean = 'Waka Kepesantrenan';
                }
                $lampiran3[] = [
                    'id_ptk'     => $pid,
                    'nama_guru'  => $this->formatNamaPtkLengkap($p->nama_ptk, $p->gelar_depan ?? '', $p->gelar_belakang ?? '', false),
                    'jabatan'    => $jab_clean,
                    'keterangan' => ''
                ];
            }
        }

        // C. Wali Kelas dari tabel pembelajaran (100% terpisah per lembaga SMP / SMA!)
        foreach ($pembelajaran_rows as $pr) {
            if (!empty($pr->id_ptk_wali) && !empty($pr->wali_nama)) {
                $ptk_ids_in_lembaga[(int)$pr->id_ptk_wali] = true;
                $lampiran3[] = [
                    'id_ptk'     => (int)$pr->id_ptk_wali,
                    'nama_guru'  => $this->formatNamaPtkLengkap($pr->wali_nama, $pr->wali_gd ?? '', $pr->wali_gb ?? '', false),
                    'jabatan'    => 'Wali Kelas ' . $pr->nama_tingkat . ' - ' . $pr->nama_rombel,
                    'keterangan' => ''
                ];
            }
        }

        return [
            'lembaga_info' => [
                'id_lembaga'             => (int)$id_lembaga,
                'jenjang'                => $jenjang,
                'nama_lembaga'           => $lembaga ? $lembaga->nama_lembaga : ($is_sma ? 'SMA Miftahul Khoer Boarding School' : 'SMP Miftahul Khoer Boarding School'),
                'nama_lembaga_singkat'   => $lembaga ? $lembaga->nama_lembaga_singkat : ($is_sma ? 'SMAMK' : 'SMPMK'),
                'jabatan_header_1'       => $jabatan_header_1,
                'jabatan_header_2'       => $jabatan_header_2,
                'id_tahun_pelajaran'     => (int)$id_tahun_pelajaran,
                'tahun_pelajaran'        => $tahun_pelajaran_label,
                'id_kop_surat'           => $id_kop_surat,
                'id_kode_surat'          => $selected_kode ? (int)$selected_kode->id_kode_surat : 0,
                'nomor_urut'             => $nomor_urut,
                'nomor_surat'            => $nomor_surat,
                'id_ptk_kepsek'          => $kepsek ? (int)$kepsek->id_ptk : 0,
                'nama_kepsek_normal'     => $nama_kepsek_normal,
                'nama_kepsek_upper'      => $nama_kepsek_upper,
                'niy_kepsek'             => $niy_kepsek,
                'ditetapkan_di'          => $ditetapkan_di,
                'tembusan_default'       => $tembusan_default
            ],
            'rombels'   => $rombels,
            'lampiran1' => $lampiran1,
            'lampiran2' => $lampiran2,
            'lampiran3' => $lampiran3
        ];
    }

    public function sk_beban_kerja_simpan()
    {
        postAllowed();
        $this->init_db();

        $id_surat_keluar_edit  = (int) post('id_surat_keluar');
        $id_lembaga            = (int) post('id_lembaga') ?: 1;
        $id_tahun_pelajaran    = (int) post('id_tahun_pelajaran');
        $tahun_pelajaran_text  = trim(post('tahun_pelajaran_text')) ?: (date('Y') . '/' . (date('Y') + 1));
        $semester_text         = trim(post('semester_text')) ?: 'SEMESTER 1 & 2';
        $id_kop_surat          = (int) post('id_kop_surat');
        $id_kode_surat         = (int) post('id_kode_surat');
        $nomor_urut            = (int) post('nomor_urut') ?: 1;
        $nomor_surat           = trim(post('nomor_surat'));
        $tanggal_surat         = post('tanggal_surat') ?: date('Y-m-d');
        $ditetapkan_di         = trim(post('ditetapkan_di')) ?: 'Panjalu';
        $jabatan_header_1      = trim(post('jabatan_header_1'));
        $jabatan_header_2      = trim(post('jabatan_header_2'));
        $tentang               = trim(post('tentang')) ?: 'BEBAN KERJA GURU, TENAGA ADMINISTRASI DAN TUGAS TAMBAHAN PTK';

        $menimbang_raw         = post('menimbang');
        $menimbang             = is_array($menimbang_raw) ? array_values(array_filter(array_map('trim', $menimbang_raw))) : [trim((string)$menimbang_raw)];

        $mengingat_raw         = post('mengingat');
        $mengingat             = is_array($mengingat_raw) ? array_values(array_filter(array_map('trim', $mengingat_raw))) : [];

        $memperhatikan_raw     = post('memperhatikan');
        $memperhatikan         = is_array($memperhatikan_raw) ? array_values(array_filter(array_map('trim', $memperhatikan_raw))) : [trim((string)$memperhatikan_raw)];

        $poin_pertama          = trim(post('poin_pertama'));
        $poin_kedua            = trim(post('poin_kedua'));
        $poin_ketiga           = trim(post('poin_ketiga'));

        $tembusan_raw          = post('tembusan');
        $tembusan              = is_array($tembusan_raw) ? array_values(array_filter(array_map('trim', $tembusan_raw))) : [];

        $id_ptk_penandatangan  = (int) post('id_ptk_penandatangan');
        $jabatan_penandatangan = trim(post('jabatan_penandatangan')) ?: 'Kepala Sekolah';
        $tipe_ttd              = post('tipe_ttd') ?: 'basah';
        $id_preset_loaded      = (int) post('id_preset_loaded');

        // Parse JSON data untuk Rombels, Lampiran 1, Lampiran 2, dan Lampiran 3
        $rombels_json   = post('rombels_json');
        $lampiran1_json = post('lampiran1_json');
        $lampiran2_json = post('lampiran2_json');
        $lampiran3_json = post('lampiran3_json');

        $rombels   = json_decode($rombels_json, true) ?: [];
        $lampiran1 = json_decode($lampiran1_json, true) ?: [];
        $lampiran2 = json_decode($lampiran2_json, true) ?: [];
        $lampiran3 = json_decode($lampiran3_json, true) ?: [];

        $ptk_ttd = $this->db->get_where('ptk', ['id_ptk' => $id_ptk_penandatangan])->row();
        $nama_ttd_upper = $ptk_ttd
            ? $this->formatNamaPtkLengkap($ptk_ttd->nama_ptk, $ptk_ttd->gelar_depan ?? '', $ptk_ttd->gelar_belakang ?? '', true)
            : 'Dr. SITI JULAEHA, M.Pd., Gr.';
        $niy_ttd = $ptk_ttd ? $this->formatNiyDisplay($ptk_ttd->niy ?? '') : '201507 1500 2 002';

        $sk_payload = [
            'jenis_dokumen'         => 'sk_beban_kerja',
            'id_preset'             => $id_preset_loaded,
            'id_lembaga'            => $id_lembaga,
            'id_tahun_pelajaran'    => $id_tahun_pelajaran,
            'tahun_pelajaran_text'  => $tahun_pelajaran_text,
            'semester_text'         => $semester_text,
            'jabatan_header_1'      => $jabatan_header_1,
            'jabatan_header_2'      => $jabatan_header_2,
            'tentang'               => $tentang,
            'menimbang'             => $menimbang,
            'mengingat'             => $mengingat,
            'memperhatikan'         => $memperhatikan,
            'poin_pertama'          => $poin_pertama,
            'poin_kedua'            => $poin_kedua,
            'poin_ketiga'           => $poin_ketiga,
            'ditetapkan_di'         => $ditetapkan_di,
            'tembusan'              => $tembusan,
            'id_ptk_penandatangan'  => $id_ptk_penandatangan,
            'jabatan_penandatangan' => $jabatan_penandatangan,
            'nama_penandatangan'    => $nama_ttd_upper,
            'niy_penandatangan'     => $niy_ttd,
            'rombels'               => $rombels,
            'lampiran1'             => $lampiran1,
            'lampiran2'             => $lampiran2,
            'lampiran3'             => $lampiran3
        ];

        $lembaga_row = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
        $tujuan_label = 'Guru dan TAS ' . ($lembaga_row ? $lembaga_row->nama_lembaga_singkat : '');

        $data_surat = [
            'id_lembaga'            => $id_lembaga,
            'id_kode_surat'         => $id_kode_surat,
            'id_template_surat'     => null,
            'metode_pembuatan'      => 'Otomatis',
            'jenis_template'        => 'sk_beban_kerja',
            'id_kop_surat'          => $id_kop_surat,
            'id_siswa'              => null,
            'tanggal_surat'         => $tanggal_surat,
            'nomor_urut'            => $nomor_urut,
            'nomor_surat'           => $nomor_surat,
            'tujuan_surat'          => trim($tujuan_label),
            'perihal'               => 'SK ' . $tentang . ' ' . $tahun_pelajaran_text,
            'isi_surat'             => json_encode($sk_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'penandatangan_nama'    => $nama_ttd_upper,
            'penandatangan_jabatan' => $jabatan_penandatangan,
            'tipe_ttd'              => $tipe_ttd,
            'status'                => 'Selesai',
            'token_validasi'        => md5($nomor_surat . time())
        ];

        if ($id_surat_keluar_edit > 0) {
            unset($data_surat['token_validasi']);
            $this->db->where('id_surat_keluar', $id_surat_keluar_edit)->update('surat_keluar', $data_surat);

            $this->db->where('id_surat_keluar', $id_surat_keluar_edit)->delete('surat_keluar_penandatangan');
            if ($id_ptk_penandatangan > 0) {
                $this->db->insert('surat_keluar_penandatangan', [
                    'id_surat_keluar' => $id_surat_keluar_edit,
                    'id_ptk'          => $id_ptk_penandatangan,
                    'jabatan'         => $jabatan_penandatangan
                ]);
            }

            $this->activity_model->add(logged('name') . ' memperbarui SK Beban Kerja Guru & TAS: ' . $nomor_surat, logged('id'));
            $this->flashSuccess('SK Beban Kerja Guru, TAS & Tugas Tambahan PTK berhasil diperbarui.');
            redirect('surat/keluar_preview/' . $id_surat_keluar_edit);
            return;
        } else {
            $this->db->insert('surat_keluar', $data_surat);
            $id_surat_keluar = $this->db->insert_id();

            if ($id_ptk_penandatangan > 0) {
                $this->db->insert('surat_keluar_penandatangan', [
                    'id_surat_keluar' => $id_surat_keluar,
                    'id_ptk'          => $id_ptk_penandatangan,
                    'jabatan'         => $jabatan_penandatangan
                ]);
            }

            $this->activity_model->add(logged('name') . ' membuat SK Beban Kerja Guru & TAS: ' . $nomor_surat, logged('id'));
            $this->flashSuccess('SK Beban Kerja Guru, TAS & Tugas Tambahan PTK berhasil diterbitkan.');
            redirect('surat/keluar_preview/' . $id_surat_keluar);
            return;
        }
    }

    private function formatNamaPtkLengkap($nama, $gelar_depan = '', $gelar_belakang = '', $uppercase_nama = false)
    {
        $nama = trim((string)$nama);
        if ($uppercase_nama) {
            $nama = mb_strtoupper($nama, 'UTF-8');
        }
        $gd = trim((string)$gelar_depan);
        $gb = trim((string)$gelar_belakang);
        if ($gd === '0' || $gd === '-') $gd = '';
        if ($gb === '0' || $gb === '-') $gb = '';

        $res = $nama;
        if ($gd !== '') {
            $res = $gd . ' ' . $res;
        }
        if ($gb !== '') {
            $res = $res . ', ' . $gb;
        }
        return $res;
    }

    private function formatNiyDisplay($niy)
    {
        $niy = trim((string)$niy);
        if ($niy === '' || $niy === '0' || $niy === '-') {
            return '-';
        }
        $digits = preg_replace('/\D+/', '', $niy);
        if (strlen($digits) === 14) {
            return substr($digits, 0, 6) . ' ' . substr($digits, 6, 4) . ' ' . substr($digits, 10, 1) . ' ' . substr($digits, 11, 3);
        }
        return $niy;
    }

    public function keluar()
    {
        $this->setPage('Surat Keluar', 'surat/keluar', 'solar:inbox-out-linear');
        $this->db->select('skel.*, l.nama_lembaga, sk.kode_jenis, sk.nama_jenis');
        $this->db->from('surat_keluar skel');
        $this->db->join('lembaga l', 'l.id_lembaga = skel.id_lembaga', 'left');
        $this->db->join('surat_kode sk', 'sk.id_kode_surat = skel.id_kode_surat', 'left');
        $this->db->order_by('skel.tanggal_surat', 'DESC');
        $this->db->order_by('skel.id_surat_keluar', 'DESC');
        $surat_list = $this->db->get()->result();

        foreach ($surat_list as $s) {
            $this->db->select('ptk.nama_ptk, skp.jabatan');
            $this->db->from('surat_keluar_penandatangan skp');
            $this->db->join('ptk', 'ptk.id_ptk = skp.id_ptk', 'left');
            $this->db->where('skp.id_surat_keluar', $s->id_surat_keluar);
            $s->penandatangan = $this->db->get()->result();
        }

        $this->page_data['surat'] = $surat_list;
        $this->load->view('surat/keluar_list', $this->page_data);
    }

    public function buat()
    {
        $this->setPage('Buat Surat', 'surat/buat', 'solar:document-add-linear');
        $this->db->order_by('nama_lembaga', 'ASC');
        $this->page_data['lembaga'] = $this->db->get('lembaga')->result();
        $this->load->view('surat/pilih_tipe', $this->page_data);
    }

    public function buat_otomatis()
    {
        $this->init_db();
        $this->setPage('Buat Surat Otomatis', 'surat/buat_otomatis', 'solar:document-text-linear');
        $id_lembaga = (int)$this->input->get('id_lembaga');
        
        $selected_lembaga = null;
        if ($id_lembaga > 0) {
            $selected_lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
        }
        
        $this->page_data['id_lembaga'] = $id_lembaga;
        $this->page_data['selected_lembaga'] = $selected_lembaga;
        $this->db->order_by('nama_lembaga', 'ASC');
        $this->page_data['lembaga_list'] = $this->db->get('lembaga')->result();

        // Ambil template dari database berdasarkan id_lembaga
        $this->db->select('st.*');
        $this->db->from('surat_template st');
        $this->db->where('st.status', 'Aktif');

        if ($id_lembaga > 0) {
            $this->db->group_start();
            $this->db->where("st.id_template_surat NOT IN (SELECT id_template_surat FROM surat_template_lembaga)", null, false);
            $this->db->or_where("st.id_template_surat IN (SELECT id_template_surat FROM surat_template_lembaga WHERE id_lembaga = {$id_lembaga})", null, false);
            $this->db->group_end();
        }

        $this->db->order_by('st.kategori', 'ASC');
        $this->db->order_by('st.nama_template', 'ASC');
        $template_rows = $this->db->get()->result();

        foreach ($template_rows as $tmpl) {
            $tmpl->allowed_lembaga = $this->db->select('l.*')
                ->from('surat_template_lembaga stl')
                ->join('lembaga l', 'l.id_lembaga = stl.id_lembaga')
                ->where('stl.id_template_surat', $tmpl->id_template_surat)
                ->order_by('l.nama_lembaga', 'ASC')
                ->get()->result();
        }

        // Group templates by kategori
        $categories = [];
        $category_meta = [
            'Kesiswaan' => [
                'icon' => 'solar:users-group-two-rounded-bold-duotone',
                'icon_color' => 'text-info-600',
                'bg_icon' => 'bg-info-50',
                'desc' => 'Daftar template dokumen administrasi & pelayanan santri/siswa aktif.'
            ],
            'Kepegawaian & Penugasan' => [
                'icon' => 'solar:user-id-bold-duotone',
                'icon_color' => 'text-primary-600',
                'bg_icon' => 'bg-primary-50',
                'desc' => 'Daftar template dokumen tugas dinas dan keputusan pengurus/kepala.'
            ],
            'Kedinasan & Komunikasi' => [
                'icon' => 'solar:buildings-2-bold-duotone',
                'icon_color' => 'text-success-600',
                'bg_icon' => 'bg-success-50',
                'desc' => 'Daftar template undangan resmi dan surat edaran pemberitahuan.'
            ],
            'Akademik & Kelulusan' => [
                'icon' => 'solar:diploma-bold-duotone',
                'icon_color' => 'text-purple-600',
                'bg_icon' => 'bg-purple-50',
                'desc' => 'Daftar template dokumen bukti akademis dan kelulusan.'
            ],
            'Rekomendasi & Perjanjian' => [
                'icon' => 'solar:handshake-bold-duotone',
                'icon_color' => 'text-warning-600',
                'bg_icon' => 'bg-warning-50',
                'desc' => 'Daftar template surat rekomendasi dan naskah perjanjian kerjasama (MoU).'
            ],
            'Yayasan & Kelembagaan' => [
                'icon' => 'solar:buildings-3-bold-duotone',
                'icon_color' => 'text-danger-600',
                'bg_icon' => 'bg-danger-50',
                'desc' => 'Daftar template khusus keputusan, penugasan, dan edaran Yayasan.'
            ]
        ];

        foreach ($template_rows as $tmpl) {
            $cat_name = !empty($tmpl->kategori) ? $tmpl->kategori : 'Lainnya';
            if (!isset($categories[$cat_name])) {
                $meta = isset($category_meta[$cat_name]) ? $category_meta[$cat_name] : [
                    'icon' => 'solar:document-bold-duotone',
                    'icon_color' => 'text-primary-600',
                    'bg_icon' => 'bg-primary-50',
                    'desc' => 'Daftar template dokumen ' . strtolower($cat_name)
                ];
                $categories[$cat_name] = [
                    'title' => 'Kategori ' . $cat_name,
                    'icon' => $meta['icon'],
                    'icon_color' => $meta['icon_color'],
                    'bg_icon' => $meta['bg_icon'],
                    'desc' => $meta['desc'],
                    'items' => []
                ];
            }
            $categories[$cat_name]['items'][] = $tmpl;
        }

        $this->page_data['categories'] = $categories;
        $this->load->view('surat/buat_otomatis', $this->page_data);
    }

    public function keluar_tambah_manual()
    {
        $this->setPage('Buat Surat Keluar Manual', 'surat/keluar_tambah_manual', 'solar:inbox-out-linear');
        $this->setKeluarOptions();
        $this->page_data['row'] = null;
        $this->page_data['selected_penandatangan'] = [];
        $this->page_data['penandatangan_jabatan_map'] = [];
        $this->load->view('surat/keluar_form_manual', $this->page_data);
    }

    public function keluar_tambah_otomatis()
    {
        $this->setPage('Buat Surat Keluar Otomatis', 'surat/keluar_tambah_otomatis', 'solar:inbox-out-linear');
        $this->setKeluarOptions();
        $this->page_data['row'] = null;
        $this->page_data['selected_penandatangan'] = [];
        $this->page_data['penandatangan_jabatan_map'] = [];
        $this->load->view('surat/keluar_form_otomatis', $this->page_data);
    }

    public function keluar_edit_manual($id)
    {
        $this->setPage('Edit Surat Keluar Manual', 'surat/keluar_edit_manual/' . $id, 'solar:inbox-out-linear');
        $this->setKeluarOptions();
        $row = $this->db->get_where('surat_keluar', ['id_surat_keluar' => $id])->row();
        if (!$row) {
            show_404();
        }
        $this->page_data['row'] = $row;
        
        $penandatangan = $this->db->get_where('surat_keluar_penandatangan', ['id_surat_keluar' => $id])->result();
        $selected = [];
        $jabatan_map = [];
        foreach ($penandatangan as $p) {
            $selected[] = $p->id_ptk;
            $jabatan_map[$p->id_ptk] = $p->jabatan;
        }
        $this->page_data['selected_penandatangan'] = $selected;
        $this->page_data['penandatangan_jabatan_map'] = $jabatan_map;
        $this->load->view('surat/keluar_form_manual', $this->page_data);
    }

    public function keluar_edit_otomatis($id)
    {
        $id = (int) $id;
        $row = $this->db->get_where('surat_keluar', ['id_surat_keluar' => $id])->row();
        if (!$row) {
            show_404();
        }

        // Jika surat dibuat dari template SK Pengangkatan Yayasan
        if ($row->jenis_template === 'sk_pengangkatan') {
            redirect('surat/sk_pengangkatan/' . $id);
            return;
        }

        // Jika surat dibuat dari template SK Beban Kerja Guru, TAS & Tugas Tambahan PTK
        if ($row->jenis_template === 'sk_beban_kerja') {
            redirect('surat/sk_beban_kerja/' . $id);
            return;
        }

        // Jika surat dibuat dari template Keterangan Siswa Aktif
        if ($row->jenis_template === 'keterangan_siswa_aktif') {
            redirect('surat/keterangan_siswa_aktif/' . $id);
            return;
        }

        // Jika surat dibuat dari template Mutasi Keluar Siswa
        if ($row->jenis_template === 'mutasi_keluar_siswa') {
            redirect('surat/mutasi_keluar_siswa/' . $id);
            return;
        }

        // Jika surat dibuat dari Slip Gaji Penggajian
        if ($row->jenis_template === 'slip_gaji') {
            $slip = $this->db->get_where('gaji_slip', ['id_surat_keluar' => $id])->row();
            $this->flashSuccess('Slip gaji dikelola melalui modul Penggajian.');
            if ($slip) {
                redirect('penggajian/periode_detail/' . $slip->id_periode);
                return;
            }
            redirect('penggajian/periode');
            return;
        }

        // Jika surat dibuat dari Permohonan Pemindahbukuan Payroll
        if ($row->jenis_template === 'payroll_pemindahbukuan') {
            $periode = $this->db->get_where('gaji_periode', ['id_surat_keluar' => $id])->row();
            $this->flashSuccess('Surat Permohonan Pemindahbukuan dikelola melalui modul Penggajian.');
            if ($periode) {
                redirect('penggajian/periode_detail/' . $periode->id_periode);
                return;
            }
            redirect('penggajian/periode');
            return;
        }

        // Jika surat memiliki id_template_surat dengan target_url
        if (!empty($row->id_template_surat)) {
            $tmpl = $this->db->get_where('surat_template', ['id_template_surat' => $row->id_template_surat])->row();
            if ($tmpl && !empty($tmpl->target_url)) {
                redirect($tmpl->target_url . '/' . $id);
                return;
            }
        }

        $this->setPage('Edit Surat Keluar Otomatis', 'surat/keluar_edit_otomatis/' . $id, 'solar:inbox-out-linear');
        $this->setKeluarOptions();
        $this->page_data['row'] = $row;
        
        $penandatangan = $this->db->get_where('surat_keluar_penandatangan', ['id_surat_keluar' => $id])->result();
        $selected = [];
        $jabatan_map = [];
        foreach ($penandatangan as $p) {
            $selected[] = $p->id_ptk;
            $jabatan_map[$p->id_ptk] = $p->jabatan;
        }
        $this->page_data['selected_penandatangan'] = $selected;
        $this->page_data['penandatangan_jabatan_map'] = $jabatan_map;
        $this->load->view('surat/keluar_form_otomatis', $this->page_data);
    }

    public function get_next_nomor_ajax()
    {
        $id_kode_surat = (int) $this->input->get('id_kode_surat');
        $tanggal = $this->input->get('tanggal_surat') ?: date('Y-m-d');
        $exclude_id = (int) $this->input->get('exclude_id');

        $kode = $this->db->get_where('surat_kode', ['id_kode_surat' => $id_kode_surat])->row();
        if (!$kode) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['error' => 'Kode surat tidak ditemukan']));
            return;
        }

        $tahun = (int) date('Y', strtotime($tanggal));
        $nomor_urut = $this->nextNomorUrut($id_kode_surat, $tahun, $exclude_id);
        $nomor_surat = $this->formatNomorSurat($kode, $nomor_urut, $tahun, $tanggal);

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'nomor_urut' => $nomor_urut,
            'nomor_surat' => $nomor_surat
        ]));
    }

    public function keterangan_siswa_aktif($id = null)
    {
        $this->init_db();

        $surat_edit = null;
        $selected_penandatangan = [];
        $penandatangan_jabatan_map = [];

        if ($id) {
            $surat_edit = $this->db->get_where('surat_keluar', ['id_surat_keluar' => (int)$id])->row();
            if ($surat_edit) {
                $penandatangan = $this->db->get_where('surat_keluar_penandatangan', ['id_surat_keluar' => (int)$id])->result();
                foreach ($penandatangan as $p) {
                    $selected_penandatangan[] = $p->id_ptk;
                    $penandatangan_jabatan_map[$p->id_ptk] = $p->jabatan;
                }
            }
        }

        $page_title = $surat_edit ? 'Edit Surat Keterangan Siswa Aktif' : 'Buat Surat Keterangan Siswa Aktif';
        $this->setPage($page_title, 'surat/keterangan_siswa_aktif', 'solar:document-bold-linear');
        $this->setKeluarOptions();

        $id_lembaga = $surat_edit ? (int)$surat_edit->id_lembaga : (int)$this->input->get('id_lembaga');
        
        $selected_lembaga = null;
        if ($id_lembaga > 0) {
            $selected_lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
        }
        if (!$selected_lembaga) {
            $selected_lembaga = $this->db->get('lembaga')->row();
            $id_lembaga = $selected_lembaga ? (int)$selected_lembaga->id_lembaga : 1;
        }

        if ($selected_lembaga && !empty($selected_lembaga->kabupaten) && is_numeric($selected_lembaga->kabupaten)) {
            $reg_k = $this->db->get_where('reg_kabupaten', ['id_kab' => $selected_lembaga->kabupaten])->row();
            if ($reg_k && !empty($reg_k->nama)) {
                $selected_lembaga->kabupaten = $reg_k->nama;
            }
        }

        // Cari Kode Surat untuk lembaga yang dipilih
        $kode_surat_selected = null;
        if ($surat_edit && !empty($surat_edit->id_kode_surat)) {
            $kode_surat_selected = $this->db->get_where('surat_kode', ['id_kode_surat' => $surat_edit->id_kode_surat])->row();
        }
        if (!$kode_surat_selected) {
            $kode_surat_selected = $this->db->get_where('surat_kode', ['id_lembaga' => $id_lembaga, 'status' => 'Aktif'])->row();
        }
        if (!$kode_surat_selected) {
            $kode_surat_selected = $this->db->get_where('surat_kode', ['status' => 'Aktif'])->row();
        }

        // Cari Kop Surat untuk lembaga yang dipilih
        $kop_selected = null;
        if ($surat_edit && !empty($surat_edit->id_kop_surat)) {
            $kop_selected = $this->db->get_where('surat_kop', ['id_kop_surat' => $surat_edit->id_kop_surat])->row();
        }
        if (!$kop_selected && $this->db->field_exists('id_lembaga', 'surat_kop')) {
            $kop_selected = $this->db->get_where('surat_kop', ['id_lembaga' => $id_lembaga, 'status' => 'Aktif'])->row();
        }
        
        if (!$kop_selected && $selected_lembaga) {
            $singkatan = trim($selected_lembaga->nama_lembaga_singkat);
            $nama_lg = trim($selected_lembaga->nama_lembaga);
            $bentuk = trim($selected_lembaga->bentuk_pendidikan);

            $all_kops_query = $this->db->get_where('surat_kop', ['status' => 'Aktif']);
            $all_kops = ($all_kops_query && is_object($all_kops_query)) ? $all_kops_query->result() : [];
            foreach ($all_kops as $kp) {
                if (($singkatan && stripos($kp->nama_kop, $singkatan) !== false) ||
                    ($nama_lg && stripos($kp->nama_kop, $nama_lg) !== false) ||
                    ($nama_lg && stripos($kp->nama_lembaga, $nama_lg) !== false) ||
                    ($bentuk && stripos($kp->nama_kop, $bentuk) !== false) ||
                    ($bentuk && stripos($kp->nama_lembaga, $bentuk) !== false)) {
                    $kop_selected = $kp;
                    break;
                }
            }
        }

        if (!$kop_selected) {
            $kop_selected = $this->db->get_where('surat_kop', ['status' => 'Aktif'])->row();
        }

        // Filter siswa berdasarkan id_lembaga
        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.rombel, s.tempat_lahir, s.tanggal_lahir, s.nama_ayah, s.nama_wali, s.nama_ibu');
        $this->db->from('siswa s');
        $this->db->where('s.status_keaktifan', 'Aktif');

        if ($id_lembaga > 0) {
            $this->db->join('pembelajaran_siswa ps', 'ps.peserta_didik_id = s.id_siswa', 'left');
            $this->db->join('pembelajaran p', 'p.id_pembelajaran = ps.id_pembelajaran', 'left');
            $this->db->group_start();
            $this->db->where('p.id_lembaga', $id_lembaga);
            $this->db->or_where('p.id_lembaga IS NULL', null, false);
            $this->db->group_end();
        }

        $this->db->order_by('s.nama_siswa', 'ASC');
        $this->db->group_by('s.id_siswa');
        $siswa_query = $this->db->get();
        $siswa_list = ($siswa_query && is_object($siswa_query)) ? $siswa_query->result() : [];

        if (empty($siswa_list)) {
            $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.rombel, s.tempat_lahir, s.tanggal_lahir, s.nama_ayah, s.nama_wali, s.nama_ibu');
            $this->db->from('siswa s');
            $this->db->where('s.status_keaktifan', 'Aktif');
            $this->db->order_by('s.nama_siswa', 'ASC');
            $siswa_query = $this->db->get();
            $siswa_list = ($siswa_query && is_object($siswa_query)) ? $siswa_query->result() : [];
        }

        $this->page_data['row'] = $surat_edit;
        $this->page_data['selected_lembaga'] = $selected_lembaga;
        $this->page_data['lembaga_smp'] = $selected_lembaga;
        $this->page_data['id_lembaga_smp'] = $id_lembaga;
        $this->page_data['kode_surat_smp'] = $kode_surat_selected;
        $this->page_data['kop_smp'] = $kop_selected;
        $this->page_data['siswa_list'] = $siswa_list;
        $this->page_data['selected_penandatangan'] = $selected_penandatangan;
        $this->page_data['penandatangan_jabatan_map'] = $penandatangan_jabatan_map;

        $this->load->view('surat/form_keterangan_siswa_aktif', $this->page_data);
    }

    public function mutasi_keluar_siswa($id = null)
    {
        $this->init_db();

        $surat_edit = null;
        $selected_penandatangan = [];
        $penandatangan_jabatan_map = [];

        if ($id) {
            $surat_edit = $this->db->get_where('surat_keluar', ['id_surat_keluar' => (int)$id])->row();
            if ($surat_edit) {
                $penandatangan = $this->db->get_where('surat_keluar_penandatangan', ['id_surat_keluar' => (int)$id])->result();
                foreach ($penandatangan as $p) {
                    $selected_penandatangan[] = $p->id_ptk;
                    $penandatangan_jabatan_map[$p->id_ptk] = $p->jabatan;
                }
            }
        }

        $page_title = $surat_edit ? 'Edit Surat Keterangan Pindah/Mutasi Siswa' : 'Buat Surat Keterangan Pindah/Mutasi Siswa';
        $this->setPage($page_title, 'surat/mutasi_keluar_siswa', 'solar:document-bold-linear');
        $this->setKeluarOptions();

        $id_lembaga = $surat_edit ? (int)$surat_edit->id_lembaga : (int)$this->input->get('id_lembaga');
        
        $selected_lembaga = null;
        if ($id_lembaga > 0) {
            $selected_lembaga = $this->db->get_where('lembaga', ['id_lembaga' => $id_lembaga])->row();
        }
        if (!$selected_lembaga) {
            $selected_lembaga = $this->db->get('lembaga')->row();
            $id_lembaga = $selected_lembaga ? (int)$selected_lembaga->id_lembaga : 1;
        }

        if ($selected_lembaga && !empty($selected_lembaga->kabupaten) && is_numeric($selected_lembaga->kabupaten)) {
            $reg_k = $this->db->get_where('reg_kabupaten', ['id_kab' => $selected_lembaga->kabupaten])->row();
            if ($reg_k && !empty($reg_k->nama)) {
                $selected_lembaga->kabupaten = $reg_k->nama;
            }
        }

        // Cari Kode Surat untuk lembaga yang dipilih
        $kode_surat_selected = null;
        if ($surat_edit && !empty($surat_edit->id_kode_surat)) {
            $kode_surat_selected = $this->db->get_where('surat_kode', ['id_kode_surat' => $surat_edit->id_kode_surat])->row();
        }
        if (!$kode_surat_selected) {
            $kode_surat_selected = $this->db->get_where('surat_kode', ['id_lembaga' => $id_lembaga, 'status' => 'Aktif'])->row();
        }
        if (!$kode_surat_selected) {
            $kode_surat_selected = $this->db->get_where('surat_kode', ['status' => 'Aktif'])->row();
        }

        // Cari Kop Surat untuk lembaga yang dipilih
        $kop_selected = null;
        if ($surat_edit && !empty($surat_edit->id_kop_surat)) {
            $kop_selected = $this->db->get_where('surat_kop', ['id_kop_surat' => $surat_edit->id_kop_surat])->row();
        }
        if (!$kop_selected && $this->db->field_exists('id_lembaga', 'surat_kop')) {
            $kop_selected = $this->db->get_where('surat_kop', ['id_lembaga' => $id_lembaga, 'status' => 'Aktif'])->row();
        }
        
        if (!$kop_selected && $selected_lembaga) {
            $singkatan = trim($selected_lembaga->nama_lembaga_singkat);
            $nama_lg = trim($selected_lembaga->nama_lembaga);
            $bentuk = trim($selected_lembaga->bentuk_pendidikan);

            $all_kops_query = $this->db->get_where('surat_kop', ['status' => 'Aktif']);
            $all_kops = ($all_kops_query && is_object($all_kops_query)) ? $all_kops_query->result() : [];
            foreach ($all_kops as $kp) {
                if (($singkatan && stripos($kp->nama_kop, $singkatan) !== false) ||
                    ($nama_lg && stripos($kp->nama_kop, $nama_lg) !== false) ||
                    ($nama_lg && stripos($kp->nama_lembaga, $nama_lg) !== false) ||
                    ($bentuk && stripos($kp->nama_kop, $bentuk) !== false) ||
                    ($bentuk && stripos($kp->nama_lembaga, $bentuk) !== false)) {
                    $kop_selected = $kp;
                    break;
                }
            }
        }

        if (!$kop_selected) {
            $kop_selected = $this->db->get_where('surat_kop', ['status' => 'Aktif'])->row();
        }

        // Filter siswa yang sudah berstatus alumni dengan status mutasi / pindah / keluar
        $siswa_list = [];
        if ($this->db->table_exists('alumni')) {
            $this->db->select('a.id_alumni, a.id_siswa_asal, a.nama_siswa, a.nisn, a.nipd, a.rombel, a.rombel_terakhir, a.sekolah_terakhir, a.tempat_lahir, a.tanggal_lahir, a.nama_ayah, a.nama_wali, a.nama_ibu, a.status_alumni, a.status_keaktifan');
            $this->db->from('alumni a');
            
            // Filter status mutasi / keluar / pindah
            $this->db->group_start();
            $this->db->where("LOWER(TRIM(a.status_alumni)) IN ('mutasi', 'pindah', 'keluar')", null, false);
            $this->db->or_where("LOWER(TRIM(a.status_keaktifan)) IN ('mutasi', 'pindah', 'keluar')", null, false);
            $this->db->group_end();

            // Filter lembaga jika ada
            if ($id_lembaga > 0 && $selected_lembaga) {
                $singkatan = strtoupper(trim($selected_lembaga->nama_lembaga_singkat));
                $nama_lg = strtolower(trim($selected_lembaga->nama_lembaga));

                $this->db->group_start();
                $this->db->like('LOWER(a.sekolah_terakhir)', $nama_lg);
                if ($singkatan) {
                    $this->db->or_like('a.sekolah_terakhir', $singkatan);
                }
                if ($singkatan === 'SMPMK') {
                    $this->db->or_like('LOWER(a.sekolah_terakhir)', 'smp');
                    $this->db->or_like('a.rombel_terakhir', 'VII');
                    $this->db->or_like('a.rombel_terakhir', 'VIII');
                    $this->db->or_like('a.rombel_terakhir', 'IX');
                    $this->db->or_like('a.rombel', 'VII');
                    $this->db->or_like('a.rombel', 'VIII');
                    $this->db->or_like('a.rombel', 'IX');
                } elseif ($singkatan === 'SMAMK') {
                    $this->db->or_like('LOWER(a.sekolah_terakhir)', 'sma');
                    $this->db->or_like('a.rombel_terakhir', 'X');
                    $this->db->or_like('a.rombel_terakhir', 'XI');
                    $this->db->or_like('a.rombel_terakhir', 'XII');
                    $this->db->or_like('a.rombel', 'X');
                    $this->db->or_like('a.rombel', 'XI');
                    $this->db->or_like('a.rombel', 'XII');
                } elseif ($singkatan === 'PPMK') {
                    $this->db->or_like('LOWER(a.sekolah_terakhir)', 'pondok');
                    $this->db->or_like('LOWER(a.sekolah_terakhir)', 'pesantren');
                }
                $this->db->or_where('a.sekolah_terakhir IS NULL', null, false);
                $this->db->or_where("a.sekolah_terakhir = ''", null, false);
                $this->db->group_end();
            }

            $this->db->order_by('a.nama_siswa', 'ASC');
            $get_siswa = $this->db->get();
            $siswa_list = ($get_siswa && is_object($get_siswa)) ? $get_siswa->result() : [];

            // Fallback: Jika filter lembaga kosong, ambil semua alumni mutasi/keluar/pindah
            if (empty($siswa_list)) {
                $this->db->select('a.id_alumni, a.id_siswa_asal, a.nama_siswa, a.nisn, a.nipd, a.rombel, a.rombel_terakhir, a.sekolah_terakhir, a.tempat_lahir, a.tanggal_lahir, a.nama_ayah, a.nama_wali, a.nama_ibu, a.status_alumni, a.status_keaktifan');
                $this->db->from('alumni a');
                $this->db->group_start();
                $this->db->where("LOWER(TRIM(a.status_alumni)) IN ('mutasi', 'pindah', 'keluar')", null, false);
                $this->db->or_where("LOWER(TRIM(a.status_keaktifan)) IN ('mutasi', 'pindah', 'keluar')", null, false);
                $this->db->group_end();
                $this->db->order_by('a.nama_siswa', 'ASC');
                $get_fallback = $this->db->get();
                $siswa_list = ($get_fallback && is_object($get_fallback)) ? $get_fallback->result() : [];
            }
        }

        $this->page_data['row'] = $surat_edit;
        $this->page_data['selected_lembaga'] = $selected_lembaga;
        $this->page_data['id_lembaga_aktif'] = $id_lembaga;
        $this->page_data['kode_surat_selected'] = $kode_surat_selected;
        $this->page_data['kop_selected'] = $kop_selected;
        $this->page_data['siswa_list'] = $siswa_list;
        $this->page_data['selected_penandatangan'] = $selected_penandatangan;
        $this->page_data['penandatangan_jabatan_map'] = $penandatangan_jabatan_map;
        $this->page_data['lembaga_list'] = $this->db->order_by('nama_lembaga', 'ASC')->get('lembaga')->result();

        $this->load->view('surat/form_mutasi_keluar_siswa', $this->page_data);
    }

    public function get_siswa_detail_ajax()
    {
        $id_siswa = (int) $this->input->get('id_siswa');
        $siswa = $this->db->get_where('siswa', ['id_siswa' => $id_siswa])->row();
        if (!$siswa && $this->db->table_exists('alumni')) {
            $siswa = $this->db->get_where('alumni', ['id_alumni' => $id_siswa])->row();
            if (!$siswa) {
                $siswa = $this->db->get_where('alumni', ['id_siswa_asal' => $id_siswa])->row();
            }
        }
        if ($siswa) {
            $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $tgl_str = '-';
            if ($siswa->tanggal_lahir) {
                $t = strtotime($siswa->tanggal_lahir);
                $m = (int)date('n', $t);
                $tgl_str = date('d', $t) . ' ' . (isset($months[$m]) ? $months[$m] : date('F', $t)) . ' ' . date('Y', $t);
            }
            $ttl_formatted = ($siswa->tempat_lahir ?: '-') . ', ' . $tgl_str;
            $nama_ortu = !empty($siswa->nama_ayah) ? $siswa->nama_ayah : (!empty($siswa->nama_wali) ? $siswa->nama_wali : (!empty($siswa->nama_ibu) ? $siswa->nama_ibu : '-'));
            $rombel_name = !empty($siswa->rombel_terakhir) ? $siswa->rombel_terakhir : (!empty($siswa->rombel) ? $siswa->rombel : '-');

            $this->output->set_content_type('application/json')->set_output(json_encode([
                'success' => true,
                'nama_siswa' => $siswa->nama_siswa,
                'nisn' => $siswa->nisn ?: '-',
                'rombel' => $rombel_name,
                'tempat_lahir' => $siswa->tempat_lahir ?: '-',
                'tanggal_lahir' => $siswa->tanggal_lahir,
                'ttl_formatted' => $ttl_formatted,
                'nama_ortu' => $nama_ortu
            ]));
        } else {
            $this->output->set_content_type('application/json')->set_output(json_encode(['success' => false]));
        }
    }

    public function keluar_simpan()
    {
        postAllowed();
        $id = (int) post('id_surat_keluar');
        $kode = $this->db->get_where('surat_kode', ['id_kode_surat' => post('id_kode_surat')])->row();
        if (!$kode) {
            $this->flashDanger('Kode surat belum dipilih');
            redirect('surat/keluar');
            return;
        }

        $tanggal = post('tanggal_surat') ?: date('Y-m-d');
        $tahun = (int) date('Y', strtotime($tanggal));
        $nomor_custom = post('nomor_custom');
        
        $nomor_urut = post('nomor_urut') !== '' ? (int) post('nomor_urut') : $this->nextNomorUrut($kode->id_kode_surat, $tahun, $id);
        $nomor_surat = post('nomor_surat') ?: ($nomor_custom ?: $this->formatNomorSurat($kode, $nomor_urut, $tahun, $tanggal));
        $token = post('token_validasi') ?: bin2hex(random_bytes(16));
        $metode = post('metode_pembuatan') ?: 'Manual';
        $jenis_template = post('jenis_template') ?: null;

        // Process Upload File TTD Digital jika ada
        $file_ttd_digital = post('file_ttd_digital_existing');
        if (isset($_FILES['file_ttd_digital']) && $_FILES['file_ttd_digital']['error'] === UPLOAD_ERR_OK) {
            $upload_path = FCPATH . 'uploads/ttd/';
            if (!is_dir($upload_path)) {
                @mkdir($upload_path, 0777, true);
            }
            $ext = pathinfo($_FILES['file_ttd_digital']['name'], PATHINFO_EXTENSION);
            $new_filename = 'ttd_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
            if (move_uploaded_file($_FILES['file_ttd_digital']['tmp_name'], $upload_path . $new_filename)) {
                $file_ttd_digital = $new_filename;
            }
        }

        $tujuan = post('tujuan_surat') ?: 'Siswa Bersangkutan';
        $perihal = post('perihal');
        if (empty($perihal)) {
            if ($jenis_template === 'keterangan_siswa_aktif') {
                $perihal = 'Surat Keterangan Siswa Aktif';
            } elseif ($jenis_template === 'mutasi_keluar_siswa') {
                $perihal = 'Surat Keterangan Pindah/Mutasi';
            } else {
                $perihal = 'Surat Keluar';
            }
        }

        $isi_surat = ($metode === 'Otomatis') ? post('isi_surat') : null;
        if ($jenis_template === 'mutasi_keluar_siswa') {
            $isi_surat = json_encode([
                'nama_ortu' => post('nama_ortu'),
                'sekolah_tujuan' => post('sekolah_tujuan'),
                'alasan_mutasi' => post('alasan_mutasi') ?: 'Permintaan Orang Tua',
                'nama_lembaga_asal' => post('nama_lembaga_asal')
            ]);
        }

        $data = [
            'id_lembaga' => post('id_lembaga') ? (int) post('id_lembaga') : ($kode ? $kode->id_lembaga : 1),
            'id_kode_surat' => $kode->id_kode_surat,
            'metode_pembuatan' => $metode,
            'jenis_template' => $jenis_template,
            'id_template_surat' => ($metode === 'Otomatis') ? (post('id_template_surat') ?: null) : null,
            'id_kop_surat' => post('id_kop_surat') ?: null,
            'id_siswa' => post('id_siswa') ? (int) post('id_siswa') : null,
            'tanggal_surat' => $tanggal,
            'nomor_urut' => $nomor_urut,
            'nomor_surat' => $nomor_surat,
            'nomor_custom' => $nomor_custom ?: null,
            'tujuan_surat' => $tujuan,
            'perihal' => $perihal,
            'isi_surat' => $isi_surat,
            'keterangan' => ($metode === 'Manual') ? post('keterangan') : null,
            'tipe_ttd' => post('tipe_ttd') ?: 'manual',
            'file_ttd_digital' => $file_ttd_digital ?: null,
            'status' => ($metode === 'Otomatis') ? (post('status') ?: 'Final') : 'Manual',
            'token_validasi' => $token,
        ];

        if ($id > 0) {
            $this->db->where('id_surat_keluar', $id);
            $this->db->update('surat_keluar', $data);
        } else {
            $this->db->insert('surat_keluar', $data);
            $id = $this->db->insert_id();
        }

        $this->db->delete('surat_keluar_penandatangan', ['id_surat_keluar' => $id]);
        $penandatangan_list = $this->input->post('id_ptk_penandatangan');
        $jabatan_list = $this->input->post('jabatan_penandatangan');
        if (!empty($penandatangan_list) && is_array($penandatangan_list)) {
            foreach ($penandatangan_list as $ptk_id) {
                $jabatan = isset($jabatan_list[$ptk_id]) ? $jabatan_list[$ptk_id] : '';
                $this->db->insert('surat_keluar_penandatangan', [
                    'id_surat_keluar' => $id,
                    'id_ptk' => (int) $ptk_id,
                    'jabatan' => $jabatan
                ]);
            }
        }

        $this->flashSuccess('Surat keluar berhasil disimpan');
        redirect('surat/keluar_preview/' . $id);
    }

    public function keluar_hapus($id)
    {
        ifPermissions('surat_list');
        $row = $this->db->get_where('surat_keluar', ['id_surat_keluar' => $id])->row();
        if ($row) {
            if (!empty($row->file_ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $row->file_ttd_digital)) {
                @unlink(FCPATH . 'uploads/ttd/' . $row->file_ttd_digital);
            }
            if (!empty($row->file_dokumen_basah) && file_exists(FCPATH . 'uploads/dokumen_basah/' . $row->file_dokumen_basah)) {
                @unlink(FCPATH . 'uploads/dokumen_basah/' . $row->file_dokumen_basah);
            }
            $this->db->where('id_surat_keluar', $id);
            $this->db->delete('surat_keluar_penandatangan');

            $this->db->where('id_surat_keluar', $id);
            $this->db->delete('surat_keluar');

            $this->db->where('id_surat_keluar', $id)->update('gaji_periode', ['id_surat_keluar' => null, 'nomor_surat' => null]);
            $this->db->where('id_surat_keluar', $id)->update('gaji_slip', ['id_surat_keluar' => null]);

            $this->flashSuccess('Surat keluar berhasil dihapus');
        }
        redirect('surat/keluar');
    }

    /**
     * Upload dokumen TTD Basah (scan/foto surat yang sudah ditandatangani)
     */
    public function keluar_upload_basah($id)
    {
        postAllowed();
        ifPermissions('surat_list');
        $id = (int) $id;
        $row = $this->db->get_where('surat_keluar', ['id_surat_keluar' => $id])->row();
        if (!$row) {
            echo json_encode(['status' => 'error', 'message' => 'Surat tidak ditemukan']);
            return;
        }

        $upload_path = FCPATH . 'uploads/dokumen_basah/';
        if (!is_dir($upload_path)) {
            @mkdir($upload_path, 0775, true);
        }

        $this->load->library('upload', [
            'upload_path'   => $upload_path,
            'allowed_types' => 'jpg|jpeg|png|pdf',
            'max_size'      => 10240, // 10MB
            'file_name'     => 'basah_' . $id . '_' . time(),
        ]);

        if (!$this->upload->do_upload('file_dokumen_basah')) {
            echo json_encode(['status' => 'error', 'message' => $this->upload->display_errors('', '')]);
            return;
        }

        $upload_data = $this->upload->data();
        $file_name   = $upload_data['file_name'];

        // Hapus file lama jika ada
        if (!empty($row->file_dokumen_basah) && file_exists($upload_path . $row->file_dokumen_basah)) {
            @unlink($upload_path . $row->file_dokumen_basah);
        }

        $this->db->where('id_surat_keluar', $id)->update('surat_keluar', [
            'file_dokumen_basah' => $file_name,
            'status'             => 'Diarsipkan',
        ]);

        echo json_encode(['status' => 'success', 'message' => 'Dokumen berhasil diupload dan diarsipkan!', 'file' => $file_name]);
    }

    /**
     * Hapus file dokumen TTD Basah (surat kembali bisa diedit)
     */
    public function keluar_hapus_basah($id)
    {
        postAllowed();
        ifPermissions('surat_list');
        $id  = (int) $id;
        $row = $this->db->get_where('surat_keluar', ['id_surat_keluar' => $id])->row();
        if (!$row) {
            echo json_encode(['status' => 'error', 'message' => 'Surat tidak ditemukan']);
            return;
        }

        if (!empty($row->file_dokumen_basah)) {
            $path = FCPATH . 'uploads/dokumen_basah/' . $row->file_dokumen_basah;
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        $this->db->where('id_surat_keluar', $id)->update('surat_keluar', [
            'file_dokumen_basah' => null,
            'status'             => 'Diterbitkan',
        ]);

        echo json_encode(['status' => 'success', 'message' => 'File dokumen basah berhasil dihapus. Surat dapat diedit kembali.']);
    }

    public function keluar_preview($id)
    {
        $surat = $this->getSuratKeluar($id);
        if (!$surat) {
            show_404();
        }

        // Jika surat adalah Slip Gaji, redirect langsung ke tampilan slip cetak resmi
        if ($surat->jenis_template === 'slip_gaji') {
            $slip = $this->db->get_where('gaji_slip', ['id_surat_keluar' => $surat->id_surat_keluar])->row();
            if ($slip) {
                redirect('penggajian/slip_cetak/' . $slip->id_slip);
                return;
            }
        }

        // Jika surat adalah Permohonan Pemindahbukuan Payroll, redirect langsung ke cetak payroll
        if ($surat->jenis_template === 'payroll_pemindahbukuan') {
            $periode = $this->db->get_where('gaji_periode', ['id_surat_keluar' => $surat->id_surat_keluar])->row();
            if ($periode) {
                redirect('penggajian/cetak_payroll/' . $periode->id_periode);
                return;
            }
        }

        $this->page_data['surat'] = $surat;
        $this->page_data['validasi_url'] = url('surat/validasi/' . $surat->token_validasi);
        $this->page_data['isi_render'] = $this->renderTemplate($surat->isi_surat, $surat, $this->page_data['validasi_url']);
        $this->load->view('surat/keluar_preview', $this->page_data);
    }

    public function validasi($token)
    {
        $this->db->select('skel.*, l.nama_lembaga, sk.kode_jenis, sk.nama_jenis');
        $this->db->from('surat_keluar skel');
        $this->db->join('lembaga l', 'l.id_lembaga = skel.id_lembaga', 'left');
        $this->db->join('surat_kode sk', 'sk.id_kode_surat = skel.id_kode_surat', 'left');
        $this->db->where('skel.token_validasi', $token);
        $this->page_data['surat'] = $this->db->get()->row();
        $this->load->view('surat/validasi', $this->page_data);
    }

    public function template_json($id)
    {
        $row = $this->db->get_where('surat_template', ['id_template_surat' => $id])->row();
        $this->output->set_content_type('application/json')->set_output(json_encode($row ?: []));
    }

    private function setPage($subtitle, $subtitleUrl, $icon)
    {
        $this->page_data['page']->title = 'Surat Menyurat';
        $this->page_data['page']->titleUrl = 'surat';
        $this->page_data['page']->subtitle = $subtitle;
        $this->page_data['page']->subtitleUrl = $subtitleUrl;
        $this->page_data['page']->icon = $icon;
    }

    private function setKodeOptions()
    {
        $this->db->order_by('nama_lembaga', 'ASC');
        $this->page_data['lembaga'] = $this->db->get('lembaga')->result();
    }

    private function setTemplateOptions()
    {
        $this->db->select('sk.*, l.nama_lembaga');
        $this->db->from('surat_kode sk');
        $this->db->join('lembaga l', 'l.id_lembaga = sk.id_lembaga', 'left');
        $this->db->where('sk.status', 'Aktif');
        $this->db->order_by('l.nama_lembaga', 'ASC');
        $this->db->order_by('sk.kode_jenis', 'ASC');
        $this->page_data['kode'] = $this->db->get()->result();
    }

    private function setKeluarOptions()
    {
        $this->setTemplateOptions();
        $this->db->where('status', 'Aktif');
        $this->db->order_by('id_kode_surat', 'ASC');
        $this->page_data['template'] = $this->db->get('surat_template')->result();
        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->order_by('nama_ptk', 'ASC');
        $this->page_data['ptk'] = $this->db->get('ptk')->result();
        
        // Ambil list Kop Surat Aktif untuk dropdown
        $this->db->where('status', 'Aktif');
        $this->db->order_by('nama_kop', 'ASC');
        $this->page_data['kop_list'] = $this->db->get('surat_kop')->result();
    }

    private function getSuratKeluar($id)
    {
        $this->db->select('skel.*, l.nama_lembaga, l.alamat, l.kecamatan as kecamatan_lembaga, l.kabupaten as kabupaten_lembaga, l.telepon, l.email, l.logo, l.id_ptk_kepsek, ptk.nama_ptk AS nama_kepsek, ptk.gelar_depan AS kepsek_gelar_depan, ptk.gelar_belakang AS kepsek_gelar_belakang, sk.kode_jenis, sk.nama_jenis, sk.kode_lembaga, sk.lokasi, kp.nama_kop, kp.logo as kop_logo, kp.logo_kanan, kp.naungan, kp.naungan_2, kp.nama_lembaga as kop_nama_lembaga, kp.sub_nama, kp.alamat as alamat_kop, kp.kontak, kp.font_size_naungan, kp.font_size_naungan_2, kp.font_size_lembaga, kp.font_size_sub, kp.font_size_alamat, kp.layout_style, kp.case_style, sis.nama_siswa, sis.nisn, sis.nipd, sis.rombel, sis.tempat_lahir, sis.tanggal_lahir');
        $this->db->from('surat_keluar skel');
        $this->db->join('lembaga l', 'l.id_lembaga = skel.id_lembaga', 'left');
        $this->db->join('ptk', 'ptk.id_ptk = l.id_ptk_kepsek', 'left');
        $this->db->join('surat_kode sk', 'sk.id_kode_surat = skel.id_kode_surat', 'left');
        $this->db->join('surat_kop kp', 'kp.id_kop_surat = skel.id_kop_surat', 'left');
        $this->db->join('siswa sis', 'sis.id_siswa = skel.id_siswa', 'left');
        $this->db->where('skel.id_surat_keluar', $id);
        $surat = $this->db->get()->row();

        if ($surat) {
            // Fallback: Jika data siswa tidak ditemukan di tabel siswa (misal siswa sudah menjadi alumni), ambil dari tabel alumni
            if (empty($surat->nama_siswa) && !empty($surat->id_siswa) && $this->db->table_exists('alumni')) {
                $alm = $this->db->group_start()
                                ->where('id_siswa_asal', $surat->id_siswa)
                                ->or_where('id_alumni', $surat->id_siswa)
                                ->group_end()
                                ->get('alumni')
                                ->row();
                if ($alm) {
                    $surat->nama_siswa = $alm->nama_siswa;
                    $surat->nisn = $alm->nisn ?: '-';
                    $surat->nipd = $alm->nipd ?: '-';
                    $surat->rombel = !empty($alm->rombel_terakhir) ? $alm->rombel_terakhir : (!empty($alm->rombel) ? $alm->rombel : '-');
                    $surat->tempat_lahir = $alm->tempat_lahir;
                    $surat->tanggal_lahir = $alm->tanggal_lahir;
                    $surat->nama_ayah = $alm->nama_ayah;
                    $surat->nama_wali = $alm->nama_wali;
                    $surat->nama_ibu = $alm->nama_ibu;
                }
            }

            if (!empty($surat->kabupaten_lembaga) && is_numeric($surat->kabupaten_lembaga)) {
                $reg = $this->db->get_where('reg_kabupaten', ['id_kab' => $surat->kabupaten_lembaga])->row();
                if ($reg && !empty($reg->nama)) {
                    $surat->kabupaten_lembaga = $reg->nama;
                }
            }
            if (!empty($surat->kecamatan_lembaga) && is_numeric($surat->kecamatan_lembaga)) {
                $reg_kec = $this->db->get_where('reg_kecamatan', ['id_kec' => $surat->kecamatan_lembaga])->row();
                if ($reg_kec && !empty($reg_kec->nama)) {
                    $surat->kecamatan_lembaga = $reg_kec->nama;
                }
            }

            $this->db->select('ptk.nama_ptk, ptk.gelar_depan, ptk.gelar_belakang, ptk.nik, ptk.id_ptk, ptk.niy, skp.jabatan');
            $this->db->from('surat_keluar_penandatangan skp');
            $this->db->join('ptk', 'ptk.id_ptk = skp.id_ptk', 'left');
            $this->db->where('skp.id_surat_keluar', $id);
            $surat->penandatangan = $this->db->get()->result();
        }
        return $surat;
    }

    private function nextNomorUrut($id_kode_surat, $tahun, $exclude_id = 0)
    {
        $this->db->select_max('nomor_urut', 'max_nomor');
        $this->db->where('id_kode_surat', $id_kode_surat);
        $this->db->where('YEAR(tanggal_surat) = ' . (int) $tahun, null, false);
        if ($exclude_id > 0) {
            $this->db->where('id_surat_keluar !=', $exclude_id);
        }
        $row = $this->db->get('surat_keluar')->row();
        return ((int) ($row ? $row->max_nomor : 0)) + 1;
    }

    private function formatNomorSurat($kode, $nomor_urut, $tahun, $tanggal = null)
    {
        $nomor = str_pad((int) $nomor_urut, 3, '0', STR_PAD_LEFT);
        $format = $kode->format_nomor ?: '{kode_jenis}/{nomor}-{kode_lembaga}/{lokasi}/{bulan_romawi}/{tahun}';

        $romawi = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        $time = $tanggal ? strtotime($tanggal) : time();
        $bulan_num = (int) date('n', $time);
        $bulan_romawi = $romawi[$bulan_num] ?? 'I';
        $bulan_angka = str_pad($bulan_num, 2, '0', STR_PAD_LEFT);

        return str_replace(
            ['{kode_jenis}', '{nomor}', '{kode_lembaga}', '{lokasi}', '{bulan_romawi}', '{romawi}', '{bulan}', '{tahun}'],
            [$kode->kode_jenis, $nomor, $kode->kode_lembaga, $kode->lokasi, $bulan_romawi, $bulan_romawi, $bulan_angka, $tahun],
            $format
        );
    }

    private function renderTemplate($content, $surat, $validasi_url)
    {
        $tanggal = date('d-m-Y', strtotime($surat->tanggal_surat));
        $map = [
            '{{nomor_surat}}' => $surat->nomor_surat,
            '{{tanggal_surat}}' => $tanggal,
            '{{tujuan_surat}}' => $surat->tujuan_surat,
            '{{perihal}}' => $surat->perihal,
            '{{nama_lembaga}}' => $surat->nama_lembaga,
            '{{tahun}}' => date('Y', strtotime($surat->tanggal_surat)),
            '{{validasi_url}}' => $validasi_url,
        ];
        return str_replace(array_keys($map), array_values($map), (string) $content);
    }

    private function uploadFile($field, $folder, $name)
    {
        if (empty($_FILES[$field]['name'])) {
            return null;
        }

        $path = FCPATH . 'uploads/' . trim($folder, '/') . '/';
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }

        $this->load->library('upload');
        $this->upload->initialize([
            'upload_path' => $path,
            'allowed_types' => 'pdf|jpg|jpeg|png',
            'file_name' => $name . '-' . time(),
            'overwrite' => false,
        ]);

        if (!$this->upload->do_upload($field)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', strip_tags($this->upload->display_errors()));
            return false;
        }

        return $this->upload->data('file_name');
    }

    private function flashSuccess($message)
    {
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', $message);
    }

    private function flashDanger($message)
    {
        $this->session->set_flashdata('alert-type', 'danger');
        $this->session->set_flashdata('alert', $message);
    }

    private function ensureTables()
    {
        $this->init_db();
    }

    private function init_db()
    {
        $this->load->dbforge();

        if (!$this->db->table_exists('surat_kode')) {
            $this->dbforge->add_field([
                'id_kode_surat' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_lembaga' => ['type' => 'INT', 'constraint' => 11],
                'kode_jenis' => ['type' => 'VARCHAR', 'constraint' => 50],
                'nama_jenis' => ['type' => 'VARCHAR', 'constraint' => 150],
                'kode_lembaga' => ['type' => 'VARCHAR', 'constraint' => 50],
                'lokasi' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'PANJALU'],
                'format_nomor' => ['type' => 'VARCHAR', 'constraint' => 180],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Aktif'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_kode_surat', true);
            $this->dbforge->create_table('surat_kode', true);
        }

        if (!$this->db->table_exists('surat_template')) {
            $this->dbforge->add_field([
                'id_template_surat' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_lembaga' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'id_kode_surat' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'nama_template' => ['type' => 'VARCHAR', 'constraint' => 150],
                'kategori' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Kesiswaan'],
                'deskripsi' => ['type' => 'TEXT', 'null' => true],
                'icon' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'solar:document-bold-duotone'],
                'target_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'perihal_default' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'isi_template' => ['type' => 'TEXT', 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Aktif'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_template_surat', true);
            $this->dbforge->create_table('surat_template', true);
        } else {
            if (!$this->db->field_exists('id_lembaga', 'surat_template')) {
                $this->dbforge->add_column('surat_template', [
                    'id_lembaga' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'id_template_surat']
                ]);
            }
            if (!$this->db->field_exists('kategori', 'surat_template')) {
                $this->dbforge->add_column('surat_template', [
                    'kategori' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => 'Kesiswaan', 'after' => 'nama_template']
                ]);
            }
            if (!$this->db->field_exists('deskripsi', 'surat_template')) {
                $this->dbforge->add_column('surat_template', [
                    'deskripsi' => ['type' => 'TEXT', 'null' => true, 'after' => 'kategori']
                ]);
            }
            if (!$this->db->field_exists('icon', 'surat_template')) {
                $this->dbforge->add_column('surat_template', [
                    'icon' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'default' => 'solar:document-bold-duotone', 'after' => 'deskripsi']
                ]);
            }
            if (!$this->db->field_exists('target_url', 'surat_template')) {
                $this->dbforge->add_column('surat_template', [
                    'target_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'icon']
                ]);
            }
        }

        if (!$this->db->table_exists('surat_template_lembaga')) {
            $this->dbforge->add_field([
                'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_template_surat' => ['type' => 'INT', 'constraint' => 11],
                'id_lembaga' => ['type' => 'INT', 'constraint' => 11],
            ]);
            $this->dbforge->add_key('id', true);
            $this->dbforge->create_table('surat_template_lembaga', true);
        }

        // Auto-sync data id_lembaga ke tabel pivot surat_template_lembaga jika pivot masih kosong
        if ($this->db->count_all_results('surat_template_lembaga') === 0) {
            $existing = $this->db->get_where('surat_template', ['id_lembaga >' => 0])->result();
            $sync_batch = [];
            foreach ($existing as $ex) {
                if ($ex->id_lembaga > 0) {
                    $sync_batch[] = [
                        'id_template_surat' => $ex->id_template_surat,
                        'id_lembaga' => $ex->id_lembaga
                    ];
                }
            }
            if (!empty($sync_batch)) {
                $this->db->insert_batch('surat_template_lembaga', $sync_batch);
            }
        }

        // Seed data template default jika tabel masih kosong
        if ($this->db->count_all_results('surat_template') === 0) {
            $yayasan = $this->db->where("TRIM(UPPER(nama_lembaga_singkat))", "YAYASAN")->get('lembaga')->row();
            $id_yayasan = $yayasan ? $yayasan->id_lembaga : null;

            $default_templates = [
                // Template Kesiswaan (Bisa Digunakan Bersama)
                [
                    'id_lembaga' => null,
                    'nama_template' => 'Surat Keterangan Siswa Aktif',
                    'kategori' => 'Kesiswaan',
                    'deskripsi' => 'Surat keterangan resmi yang menyatakan bahwa siswa bersangkutan masih terdaftar aktif di sekolah.',
                    'icon' => 'solar:user-speak-bold-duotone',
                    'target_url' => 'surat/keterangan_siswa_aktif',
                    'perihal_default' => 'Surat Keterangan Siswa Aktif',
                    'status' => 'Aktif',
                    'created_at' => date('Y-m-d H:i:s')
                ],
            ];

            // Template khusus Yayasan
            if ($id_yayasan) {
                $default_templates[] = [
                    'id_lembaga' => $id_yayasan,
                    'nama_template' => 'Surat Pengangkatan Pegawai / Guru Yayasan',
                    'kategori' => 'Yayasan & Kelembagaan',
                    'deskripsi' => 'Surat penetapan resmi status pengangkatan Guru dan Tenaga Kependidikan di lingkungan Yayasan.',
                    'icon' => 'solar:user-id-bold-duotone',
                    'target_url' => null,
                    'perihal_default' => 'Surat Pengangkatan Pegawai Yayasan',
                    'status' => 'Aktif',
                    'created_at' => date('Y-m-d H:i:s')
                ];
            }

            $this->db->insert_batch('surat_template', $default_templates);
        }

        // Pastikan Template Surat Keterangan Pindah / Mutasi Keluar Siswa terdaftar
        $chk_mutasi = $this->db->get_where('surat_template', ['target_url' => 'surat/mutasi_keluar_siswa'])->row();
        if ($chk_mutasi && (int)$chk_mutasi->id_template_surat === 0) {
            $max_t = $this->db->select_max('id_template_surat', 'max_id')->get('surat_template')->row();
            $fixed_id = ((int)($max_t ? $max_t->max_id : 16)) + 1;
            $this->db->where('target_url', 'surat/mutasi_keluar_siswa')->where('id_template_surat', 0)->update('surat_template', ['id_template_surat' => $fixed_id]);
            $chk_mutasi = $this->db->get_where('surat_template', ['target_url' => 'surat/mutasi_keluar_siswa'])->row();
        }
        if (!$chk_mutasi) {
            $max_t = $this->db->select_max('id_template_surat', 'max_id')->get('surat_template')->row();
            $next_tid = ((int)($max_t ? $max_t->max_id : 16)) + 1;
            $this->db->insert('surat_template', [
                'id_template_surat' => $next_tid,
                'id_lembaga' => null,
                'nama_template' => 'Surat Keterangan Pindah / Mutasi Keluar Siswa',
                'kategori' => 'Kesiswaan',
                'deskripsi' => 'Surat keterangan resmi pindah / mutasi keluar siswa dari SMPMK, SMAMK, atau PPMK ke sekolah tujuan.',
                'icon' => 'solar:square-transfer-horizontal-bold-duotone',
                'target_url' => 'surat/mutasi_keluar_siswa',
                'perihal_default' => 'Surat Keterangan Pindah/Mutasi',
                'status' => 'Aktif',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            $new_tmpl_id = $this->db->insert_id() ?: $next_tid;

            // Kaitkan ke SMPMK (1), SMAMK (2), dan PPMK (3) jika ada
            if ($new_tmpl_id && $this->db->table_exists('surat_template_lembaga')) {
                $lembagas = $this->db->where_in('nama_lembaga_singkat', ['SMPMK', 'SMAMK', 'PPMK'])->get('lembaga')->result();
                $max_stl = $this->db->select_max('id', 'max_id')->get('surat_template_lembaga')->row();
                $next_stl_id = ((int)($max_stl ? $max_stl->max_id : 10)) + 1;
                foreach ($lembagas as $l) {
                    $exists_piv = $this->db->get_where('surat_template_lembaga', ['id_template_surat' => $new_tmpl_id, 'id_lembaga' => $l->id_lembaga])->row();
                    if (!$exists_piv) {
                        $this->db->insert('surat_template_lembaga', [
                            'id' => $next_stl_id++,
                            'id_template_surat' => $new_tmpl_id,
                            'id_lembaga' => $l->id_lembaga
                        ]);
                    }
                }
            }
        } else {
            // Pastikan pivot mutasi_keluar_siswa terhubung ke SMPMK, SMAMK, PPMK
            $mut_id = (int)$chk_mutasi->id_template_surat;
            if ($mut_id > 0 && $this->db->table_exists('surat_template_lembaga')) {
                $lembagas = $this->db->where_in('nama_lembaga_singkat', ['SMPMK', 'SMAMK', 'PPMK'])->get('lembaga')->result();
                $max_stl = $this->db->select_max('id', 'max_id')->get('surat_template_lembaga')->row();
                $next_stl_id = ((int)($max_stl ? $max_stl->max_id : 10)) + 1;
                foreach ($lembagas as $l) {
                    $exists_piv = $this->db->get_where('surat_template_lembaga', ['id_template_surat' => $mut_id, 'id_lembaga' => $l->id_lembaga])->row();
                    if (!$exists_piv) {
                        $this->db->insert('surat_template_lembaga', [
                            'id' => $next_stl_id++,
                            'id_template_surat' => $mut_id,
                            'id_lembaga' => $l->id_lembaga
                        ]);
                    }
                }
            }
        }

        // Pastikan Template SK Beban Kerja Guru, TAS & Tugas Tambahan PTK terdaftar di SMP & SMA
        $chk_sk_beban = $this->db->get_where('surat_template', ['target_url' => 'surat/sk_beban_kerja'])->row();
        if (!$chk_sk_beban) {
            $max_t = $this->db->select_max('id_template_surat', 'max_id')->get('surat_template')->row();
            $next_tid = ((int)($max_t ? $max_t->max_id : 20)) + 1;
            $this->db->insert('surat_template', [
                'id_template_surat' => $next_tid,
                'id_lembaga'        => null,
                'nama_template'     => 'SK Beban Kerja Guru, TAS & Tugas Tambahan PTK',
                'kategori'          => 'Kepegawaian & Penugasan',
                'deskripsi'         => 'Surat Keputusan Kepala Sekolah tentang Beban Kerja Guru, Tenaga Administrasi Sekolah (TAS), dan Tugas Tambahan PTK beserta 3 Lampiran otomatis dari settingan Pembelajaran (SMP / SMA).',
                'icon'              => 'solar:clipboard-list-bold-duotone',
                'target_url'        => 'surat/sk_beban_kerja',
                'perihal_default'   => 'SK Beban Kerja Guru, Tenaga Administrasi dan Tugas Tambahan PTK',
                'status'            => 'Aktif',
                'created_at'        => date('Y-m-d H:i:s')
            ]);
            $sk_beban_tmpl_id = $this->db->insert_id() ?: $next_tid;
        } else {
            $sk_beban_tmpl_id = (int)$chk_sk_beban->id_template_surat;
        }

        if ($sk_beban_tmpl_id > 0 && $this->db->table_exists('surat_template_lembaga')) {
            $lembagas_smp_sma = $this->db->where_in('nama_lembaga_singkat', ['SMPMK', 'SMAMK'])
                                         ->or_where_in('bentuk_pendidikan', ['SMP', 'SMA'])
                                         ->get('lembaga')->result();
            $max_stl = $this->db->select_max('id', 'max_id')->get('surat_template_lembaga')->row();
            $next_stl_id = ((int)($max_stl ? $max_stl->max_id : 20)) + 1;
            foreach ($lembagas_smp_sma as $l) {
                $exists_piv = $this->db->get_where('surat_template_lembaga', [
                    'id_template_surat' => $sk_beban_tmpl_id,
                    'id_lembaga'        => $l->id_lembaga
                ])->row();
                if (!$exists_piv) {
                    $this->db->insert('surat_template_lembaga', [
                        'id'                => $next_stl_id++,
                        'id_template_surat' => $sk_beban_tmpl_id,
                        'id_lembaga'        => $l->id_lembaga
                    ]);
                }
            }
        }

        // Pastikan Kode Surat SK Kepala Sekolah untuk SMP (SMPMK) dan SMA (SMAMK) tersedia
        $lembagas_formal = $this->db->where_in('nama_lembaga_singkat', ['SMPMK', 'SMAMK'])
                                    ->or_where_in('bentuk_pendidikan', ['SMP', 'SMA'])
                                    ->get('lembaga')->result();
        foreach ($lembagas_formal as $lf) {
            $singkat = !empty($lf->nama_lembaga_singkat) ? strtoupper(trim($lf->nama_lembaga_singkat)) : (stripos($lf->nama_lembaga, 'SMA') !== false ? 'SMAMK' : 'SMPMK');
            $chk_kd = $this->db->where('id_lembaga', $lf->id_lembaga)
                               ->like('nama_jenis', 'Surat Keputusan', 'both')
                               ->get('surat_kode')->row();
            if (!$chk_kd) {
                $max_kd = $this->db->select_max('id_kode_surat', 'max_id')->get('surat_kode')->row();
                $next_kdid = ((int)($max_kd ? $max_kd->max_id : 10)) + 1;
                $this->db->insert('surat_kode', [
                    'id_kode_surat' => $next_kdid,
                    'id_lembaga'    => $lf->id_lembaga,
                    'kode_jenis'    => '01',
                    'nama_jenis'    => 'Surat Keputusan Kepala Sekolah',
                    'kode_lembaga'  => $singkat,
                    'lokasi'        => 'PANJALU',
                    'format_nomor'  => '{kode_jenis}.{nomor}/{kode_lembaga}/{bulan_romawi}/{tahun}',
                    'status'        => 'Aktif',
                    'created_at'    => date('Y-m-d H:i:s')
                ]);
            }
        }

        if (!$this->db->table_exists('surat_masuk')) {
            $this->dbforge->add_field([
                'id_surat_masuk' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'tujuan_surat' => ['type' => 'VARCHAR', 'constraint' => 150],
                'pengirim' => ['type' => 'VARCHAR', 'constraint' => 150],
                'tanggal_surat' => ['type' => 'DATE'],
                'nomor_surat' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'perihal' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'scan_file' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'status_disposisi' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Belum Disposisi'],
                'catatan_disposisi' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_surat_masuk', true);
            $this->dbforge->create_table('surat_masuk', true);
        }

        if (!$this->db->table_exists('surat_keluar')) {
            $this->dbforge->add_field([
                'id_surat_keluar' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_lembaga' => ['type' => 'INT', 'constraint' => 11],
                'id_kode_surat' => ['type' => 'INT', 'constraint' => 11],
                'id_template_surat' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'id_kop_surat' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'tanggal_surat' => ['type' => 'DATE'],
                'nomor_urut' => ['type' => 'INT', 'constraint' => 11],
                'nomor_surat' => ['type' => 'VARCHAR', 'constraint' => 180],
                'nomor_custom' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'tujuan_surat' => ['type' => 'VARCHAR', 'constraint' => 180],
                'perihal' => ['type' => 'VARCHAR', 'constraint' => 180],
                'isi_surat' => ['type' => 'TEXT'],
                'penandatangan_nama' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'penandatangan_jabatan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Draft'],
                'token_validasi' => ['type' => 'VARCHAR', 'constraint' => 80],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_surat_keluar', true);
            $this->dbforge->create_table('surat_keluar', true);
        } else {
            // Cek jika kolom id_kop_surat belum ada di table surat_keluar
            if (!$this->db->field_exists('id_kop_surat', 'surat_keluar')) {
                $this->dbforge->add_column('surat_keluar', [
                    'id_kop_surat' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'id_template_surat']
                ]);
            }
            // Cek jika kolom metode_pembuatan belum ada di table surat_keluar
            if (!$this->db->field_exists('metode_pembuatan', 'surat_keluar')) {
                $this->dbforge->add_column('surat_keluar', [
                    'metode_pembuatan' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Manual', 'after' => 'id_template_surat']
                ]);
            }
            // Cek jika kolom keterangan belum ada di table surat_keluar
            if (!$this->db->field_exists('keterangan', 'surat_keluar')) {
                $this->dbforge->add_column('surat_keluar', [
                    'keterangan' => ['type' => 'TEXT', 'null' => true, 'after' => 'isi_surat']
                ]);
            }
            // Cek jika kolom id_siswa belum ada di table surat_keluar
            if (!$this->db->field_exists('id_siswa', 'surat_keluar')) {
                $this->dbforge->add_column('surat_keluar', [
                    'id_siswa' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'id_kop_surat']
                ]);
            }
            // Cek jika kolom jenis_template belum ada di table surat_keluar
            if (!$this->db->field_exists('jenis_template', 'surat_keluar')) {
                $this->dbforge->add_column('surat_keluar', [
                    'jenis_template' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'metode_pembuatan']
                ]);
            }
            // Cek jika kolom tipe_ttd belum ada di table surat_keluar
            if (!$this->db->field_exists('tipe_ttd', 'surat_keluar')) {
                $this->dbforge->add_column('surat_keluar', [
                    'tipe_ttd' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'manual', 'after' => 'penandatangan_jabatan']
                ]);
            }
            // Cek jika kolom file_ttd_digital belum ada di table surat_keluar
            if (!$this->db->field_exists('file_ttd_digital', 'surat_keluar')) {
                $this->dbforge->add_column('surat_keluar', [
                    'file_ttd_digital' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true, 'after' => 'tipe_ttd']
                ]);
            }
            // Jadikan kolom isi_surat nullable
            $this->dbforge->modify_column('surat_keluar', [
                'isi_surat' => ['name' => 'isi_surat', 'type' => 'TEXT', 'null' => true]
            ]);
        }

        if (!$this->db->table_exists('surat_keluar_penandatangan')) {
            $this->dbforge->add_field([
                'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_surat_keluar' => ['type' => 'INT', 'constraint' => 11],
                'id_ptk' => ['type' => 'INT', 'constraint' => 11],
                'jabatan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'urutan' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'created_at' => ['type' => 'TIMESTAMP', 'default' => 'CURRENT_TIMESTAMP']
            ]);
            $this->dbforge->add_key('id', true);
            $this->dbforge->create_table('surat_keluar_penandatangan', true);
        } else {
            if (!$this->db->field_exists('jabatan', 'surat_keluar_penandatangan')) {
                $this->dbforge->add_column('surat_keluar_penandatangan', [
                    'jabatan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'id_ptk']
                ]);
            }
            if (!$this->db->field_exists('urutan', 'surat_keluar_penandatangan')) {
                $this->dbforge->add_column('surat_keluar_penandatangan', [
                    'urutan' => ['type' => 'INT', 'constraint' => 11, 'default' => 1, 'after' => 'jabatan']
                ]);
            }
        }

        if (!$this->db->table_exists('surat_kop')) {
            $this->dbforge->add_field([
                'id_kop_surat' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'nama_kop' => ['type' => 'VARCHAR', 'constraint' => 100],
                'logo' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'logo_kanan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'naungan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'naungan_2' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'nama_lembaga' => ['type' => 'VARCHAR', 'constraint' => 150],
                'sub_nama' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'alamat' => ['type' => 'TEXT', 'null' => true],
                'kontak' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'font_size_naungan' => ['type' => 'INT', 'constraint' => 3, 'default' => 12],
                'font_size_naungan_2' => ['type' => 'INT', 'constraint' => 3, 'default' => 12],
                'font_size_lembaga' => ['type' => 'INT', 'constraint' => 3, 'default' => 18],
                'font_size_sub' => ['type' => 'INT', 'constraint' => 3, 'default' => 14],
                'font_size_alamat' => ['type' => 'INT', 'constraint' => 3, 'default' => 10],
                'layout_style' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'center'], // center, left_logo, double_logo
                'case_style' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'uppercase'], // uppercase, custom
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Aktif'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_kop_surat', true);
            $this->dbforge->create_table('surat_kop', true);
        } else {
            // Cek jika kolom logo_kanan belum ada di table surat_kop
            if (!$this->db->field_exists('logo_kanan', 'surat_kop')) {
                $this->dbforge->add_column('surat_kop', [
                    'logo_kanan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'logo']
                ]);
            }
            // Cek jika kolom naungan_2 belum ada di table surat_kop
            if (!$this->db->field_exists('naungan_2', 'surat_kop')) {
                $this->dbforge->add_column('surat_kop', [
                    'naungan_2' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'naungan'],
                    'font_size_naungan_2' => ['type' => 'INT', 'constraint' => 3, 'default' => 12, 'after' => 'font_size_naungan']
                ]);
            }
            // Cek jika kolom case_style belum ada di table surat_kop
            if (!$this->db->field_exists('case_style', 'surat_kop')) {
                $this->dbforge->add_column('surat_kop', [
                    'case_style' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'uppercase', 'after' => 'layout_style']
                ]);
            }
        }
    }
}
