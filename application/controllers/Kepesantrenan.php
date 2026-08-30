<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Kepesantrenan extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Kepesantrenan_model', 'pesantren_model');
        $this->pesantren_model->ensureTables();
    }

    private function setPageMeta($title, $subtitle, $subtitleUrl, $icon = 'solar:square-academic-cap-2-bold')
    {
        $this->page_data['page']->title = $title;
        $this->page_data['page']->titleUrl = 'kepesantrenan';
        $this->page_data['page']->subtitle = $subtitle;
        $this->page_data['page']->subtitleUrl = $subtitleUrl;
        $this->page_data['page']->icon = $icon;
    }

    /**
     * Menu 3: Setting Rombel Kepesantrenan (Daftar Rombel)
     */
    public function index()
    {
        $this->setting_rombel();
    }

    public function setting_rombel()
    {
        $this->setPageMeta('Kepesantrenan', 'Pengaturan Rombel Ponpes', 'kepesantrenan/setting_rombel');

        $active_ta = $this->pesantren_model->getActiveTahunPelajaran();
        $rombel_aktif = $this->pesantren_model->getAllRombel('Aktif');
        $rombel_arsip = $this->pesantren_model->getAllRombel('Arsip');

        $this->page_data['active_ta']    = $active_ta;
        $this->page_data['rombel_aktif'] = $rombel_aktif;
        $this->page_data['rombel_arsip'] = $rombel_arsip;

        $this->load->view('kepesantrenan/list', $this->page_data);
    }

    /**
     * Form Tambah Rombel Kepesantrenan
     */
    public function tambah()
    {
        $this->setPageMeta('Kepesantrenan', 'Tambah Rombel Ponpes', 'kepesantrenan/tambah');

        $active_ta = $this->pesantren_model->getActiveTahunPelajaran();
        if (!$active_ta) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Perhatian: Tidak ada Tahun Pelajaran yang Aktif. Silakan aktifkan tahun pelajaran terlebih dahulu.');
        }

        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->order_by('nama_ptk', 'ASC');
        $ptk_list = $this->db->get('ptk')->result();

        $this->page_data['ta_list']   = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $this->page_data['active_ta'] = $active_ta;
        $this->page_data['ptk_list']  = $ptk_list;
        $this->page_data['row']       = null;
        $this->page_data['form_action'] = url('kepesantrenan/simpan');

        $this->load->view('kepesantrenan/form', $this->page_data);
    }

    /**
     * Form Edit Rombel Kepesantrenan
     */
    public function edit($id)
    {
        $row = $this->pesantren_model->getRombelDetail($id);
        if (!$row) {
            show_404();
        }

        $this->setPageMeta('Kepesantrenan', 'Edit Rombel: ' . $row->nama_rombel, 'kepesantrenan/edit/' . $id);

        $this->db->where('status_keaktifan', 'Aktif');
        $this->db->order_by('nama_ptk', 'ASC');
        $ptk_list = $this->db->get('ptk')->result();

        $this->page_data['ta_list']   = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $this->page_data['active_ta'] = $this->pesantren_model->getActiveTahunPelajaran();
        $this->page_data['ptk_list']  = $ptk_list;
        $this->page_data['row']       = $row;
        $this->page_data['form_action'] = url('kepesantrenan/simpan');

        $this->load->view('kepesantrenan/form', $this->page_data);
    }

    /**
     * Simpan Tambah / Edit Rombel Kepesantrenan
     */
    public function simpan()
    {
        postAllowed();

        $id = (int) post('id_pesantren_rombel');
        $nama_rombel = trim((string) post('nama_rombel'));
        $id_tahun_pelajaran = (int) post('id_tahun_pelajaran');
        $id_ptk_wali = post('id_ptk_wali') ? (int) post('id_ptk_wali') : null;
        $keterangan = trim((string) post('keterangan'));

        if (empty($nama_rombel) || empty($id_tahun_pelajaran)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal! Nama Rombel dan Tahun Pelajaran wajib diisi.');
            redirect($id > 0 ? 'kepesantrenan/edit/' . $id : 'kepesantrenan/tambah');
            return;
        }

        // Cek duplikasi nama rombel di tahun pelajaran yang sama
        $this->db->where('nama_rombel', $nama_rombel);
        $this->db->where('id_tahun_pelajaran', $id_tahun_pelajaran);
        $this->db->where('status', 'Aktif');
        if ($id > 0) {
            $this->db->where('id_pesantren_rombel !=', $id);
        }
        $duplicate = $this->db->get('pesantren_rombel')->row();

        if ($duplicate) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal! Rombel dengan nama "' . $nama_rombel . '" sudah ada pada tahun pelajaran tersebut.');
            redirect($id > 0 ? 'kepesantrenan/edit/' . $id : 'kepesantrenan/tambah');
            return;
        }

        $data = [
            'nama_rombel'         => $nama_rombel,
            'id_tahun_pelajaran'  => $id_tahun_pelajaran,
            'id_ptk_wali'         => $id_ptk_wali,
            'keterangan'          => $keterangan,
        ];

        if ($id > 0) {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->where('id_pesantren_rombel', $id);
            $this->db->update('pesantren_rombel', $data);

            $this->activity_model->add(logged('name') . ' Memperbarui rombel kepesantrenan: ' . $nama_rombel, logged('id'));
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Rombel kepesantrenan berhasil diperbarui.');
        } else {
            $data['status']     = 'Aktif';
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('pesantren_rombel', $data);
            $id = $this->db->insert_id();

            $this->activity_model->add(logged('name') . ' Menambahkan rombel kepesantrenan baru: ' . $nama_rombel, logged('id'));
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Rombel kepesantrenan baru berhasil ditambahkan. Silakan atur anggota santri.');
        }

        redirect('kepesantrenan/setting_rombel');
    }

    /**
     * Hapus Rombel Kepesantrenan
     */
    public function hapus($id)
    {
        postAllowed();

        $rombel = $this->db->get_where('pesantren_rombel', ['id_pesantren_rombel' => (int) $id])->row();
        if (!$rombel) {
            show_404();
        }

        $this->db->trans_start();
        $this->db->delete('pesantren_rombel_siswa', ['id_pesantren_rombel' => (int) $id]);
        $this->db->delete('pesantren_rombel', ['id_pesantren_rombel' => (int) $id]);
        $this->db->trans_complete();

        if ($this->db->trans_status()) {
            $this->activity_model->add(logged('name') . ' Menghapus rombel kepesantrenan: ' . $rombel->nama_rombel, logged('id'));
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Rombel kepesantrenan berhasil dihapus.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menghapus rombel kepesantrenan.');
        }

        redirect('kepesantrenan/setting_rombel');
    }

    /**
     * Atur Anggota Santri / Siswa pada Rombel Kepesantrenan (Drag & Drop Roster)
     */
    public function daftar_siswa($id)
    {
        $rombel = $this->pesantren_model->getRombelDetail($id);
        if (!$rombel) {
            show_404();
        }

        $this->setPageMeta('Kepesantrenan', 'Atur Santri: ' . $rombel->nama_rombel, 'kepesantrenan/daftar_siswa/' . $id);

        // Ambil semua siswa aktif
        $this->db->select('s.*');
        $this->db->from('siswa s');
        $this->db->where('s.status_keaktifan', 'Aktif');
        $this->db->order_by('s.nama_siswa', 'ASC');
        $get_all_siswa = $this->db->get();
        $all_siswa = ($get_all_siswa && is_object($get_all_siswa)) ? $get_all_siswa->result() : [];

        // Ambil siswa yang sudah terpilih di rombel ini
        $siswa_terpilih = $this->pesantren_model->getSelectedSiswaIds($id);

        // Ambil siswa yang sudah terdaftar di rombel pesantren LAIN di tahun pelajaran yang sama
        $enrolled_other_rombel = $this->pesantren_model->getEnrolledSiswaIdsOtherRombel($id, $rombel->id_tahun_pelajaran);

        $this->page_data['rombel']                = $rombel;
        $this->page_data['siswa']                 = $all_siswa;
        $this->page_data['siswa_terpilih']        = $siswa_terpilih;
        $this->page_data['enrolled_other_rombel'] = $enrolled_other_rombel;

        $this->load->view('kepesantrenan/siswa', $this->page_data);
    }

    /**
     * Simpan Roster Anggota Santri
     */
    public function simpan_siswa($id)
    {
        postAllowed();

        $rombel = $this->pesantren_model->getRombelDetail($id);
        if (!$rombel) {
            show_404();
        }

        $siswas = $this->input->post('siswa');
        if (!is_array($siswas)) {
            $siswas = [];
        }

        $res = $this->pesantren_model->saveRosterSiswa($id, $siswas);

        if ($res) {
            $total = count($siswas);
            $this->activity_model->add(logged('name') . " Mengatur {$total} santri pada rombel ponpes: " . $rombel->nama_rombel, logged('id'));
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', "Daftar santri rombel '{$rombel->nama_rombel}' berhasil disimpan ({$total} santri).");
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyimpan data santri rombel.');
        }

        redirect('kepesantrenan/setting_rombel');
    }

    /**
     * Sub-Menu 1: Rombel -> Nama Rombel (Menampilkan list siswa di rombel ponpes tersebut)
     */
    public function rombel_siswa($id = null)
    {
        if (!$id) {
            redirect('kepesantrenan/setting_rombel');
        }

        $rombel = $this->pesantren_model->getRombelDetail($id);
        if (!$rombel) {
            show_404();
        }

        $this->setPageMeta('Kepesantrenan', 'Rombel: ' . $rombel->nama_rombel, 'kepesantrenan/rombel_siswa/' . $id);

        $siswa_list = $this->pesantren_model->getSiswaInRombel($id);

        $this->page_data['rombel']     = $rombel;
        $this->page_data['siswa_list'] = $siswa_list;

        $this->load->view('kepesantrenan/rombel_detail', $this->page_data);
    }

    /**
     * Sub-Menu 2: Penutupan Semester Ponpes
     */
    public function penutupan_semester()
    {
        $this->setPageMeta('Kepesantrenan', 'Penutupan Semester Ponpes', 'kepesantrenan/penutupan_semester', 'solar:lock-keyhole-bold');

        $active_ta = $this->pesantren_model->getActiveTahunPelajaran();
        $rombel_aktif = $this->pesantren_model->getRombelAktifList();
        $riwayat_logs = $this->pesantren_model->getRiwayatArsipLog();

        $total_santri_aktif = 0;
        foreach ($rombel_aktif as $ra) {
            $total_santri_aktif += (int) $ra->jumlah_siswa;
        }

        $this->page_data['active_ta']          = $active_ta;
        $this->page_data['rombel_aktif']       = $rombel_aktif;
        $this->page_data['total_santri_aktif'] = $total_santri_aktif;
        $this->page_data['riwayat_logs']       = $riwayat_logs;

        $this->load->view('kepesantrenan/tutup_semester', $this->page_data);
    }

    /**
     * Aksi Proses Penutupan Semester Ponpes (Menutup semester aktif & mengarsipkan rombel ponpes)
     */
    public function proses_tutup_semester()
    {
        postAllowed();

        $active_ta = $this->pesantren_model->getActiveTahunPelajaran();
        if (!$active_ta) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal: Tidak ditemukan Tahun Pelajaran & Semester yang berstatus Aktif.');
            redirect('kepesantrenan/penutupan_semester');
            return;
        }

        $catatan = trim((string) post('catatan'));
        $confirm_check = post('confirm_check');

        if (!$confirm_check) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal: Anda harus mencentang persetujuan konfirmasi penutupan semester ponpes.');
            redirect('kepesantrenan/penutupan_semester');
            return;
        }

        $res = $this->pesantren_model->tutupSemesterPonpes($active_ta->id_tahun_pelajaran, $catatan);

        if ($res['status']) {
            $this->activity_model->add(logged('name') . ' Melakukan Penutupan Semester Ponpes: ' . $active_ta->tahun_pelajaran . ' (' . $active_ta->semester . ')', logged('id'));
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', $res['message']);
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $res['message']);
        }

        redirect('kepesantrenan/penutupan_semester');
    }

    /**
     * Halaman Arsip Rombel Ponpes
     */
    public function arsip()
    {
        $this->setPageMeta('Kepesantrenan', 'Arsip Rombel Ponpes', 'kepesantrenan/arsip', 'solar:archive-linear');

        $rombel_arsip = $this->pesantren_model->getAllRombel('Arsip');
        $this->page_data['rombel_arsip'] = $rombel_arsip;

        $this->load->view('kepesantrenan/arsip_list', $this->page_data);
    }
}
