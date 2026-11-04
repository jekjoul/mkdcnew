<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tahun_pelajaran extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('tahun_pelajaran_model');
    }

    public function index()
    {
        ifPermissions('tahun_pelajaran_list');
        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = 'tahun_pelajaran';
        $this->page_data['page']->subtitle = 'Tahun Pelajaran';
        $this->page_data['page']->subtitleUrl = 'tahun_pelajaran';
        $this->page_data['page']->icon = 'solar:calendar-date-linear';
        $this->page_data['tahun_pelajaran'] = $this->tahun_pelajaran_model->get();
        $this->load->view('tahun_pelajaran/list', $this->page_data);
    }

    public function hari_efektif($id)
    {
        $row = $this->tahun_pelajaran_model->getById($id);
        if (!$row) show_404();

        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = 'tahun_pelajaran';
        $this->page_data['page']->subtitle = 'Hari Efektif';
        $this->page_data['page']->subtitleUrl = 'tahun_pelajaran/hari_efektif/' . $id;
        $this->page_data['page']->icon = 'solar:calendar-date-linear';
        $this->page_data['row'] = $row;
        $this->page_data['periode'] = $this->tahun_pelajaran_model->getSemesterRange($row);
        $this->page_data['summary'] = $this->tahun_pelajaran_model->getHariEfektifSummary($id);
        $this->page_data['hari_efektif'] = $this->tahun_pelajaran_model->getHariEfektif($id);
        $this->load->view('tahun_pelajaran/hari_efektif', $this->page_data);
    }

    public function generate_hari_efektif($id)
    {
        postAllowed();
        $row = $this->tahun_pelajaran_model->getById($id);
        if (!$row) show_404();

        if ($row->status !== 'Aktif') {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Generate hari efektif hanya bisa dilakukan untuk tahun pelajaran aktif.');
            redirect('tahun_pelajaran');
            return;
        }

        $hari_libur = $this->input->post('hari_libur', true);
        $jumlah = $this->tahun_pelajaran_model->generateHariEfektif($row, $hari_libur ?: []);

        if ($jumlah > 0) {
            $this->activity_model->add(logged('name') . ' Generate Hari Efektif: ' . $row->tahun_pelajaran . ' ' . $row->semester);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Hari efektif berhasil digenerate sebanyak ' . $jumlah . ' hari.');
            redirect('tahun_pelajaran/hari_efektif/' . $id);
            return;
        }

        $this->session->set_flashdata('alert-type', 'danger');
        $this->session->set_flashdata('alert', 'Hari efektif sudah pernah digenerate.');
        redirect('tahun_pelajaran');
    }

    public function update_hari_efektif($id)
    {
        postAllowed();
        $row = $this->tahun_pelajaran_model->getById($id);
        if (!$row) show_404();

        $updated = $this->tahun_pelajaran_model->updateHariEfektif(
            $this->input->post('status', true),
            $this->input->post('keterangan', true)
        );

        $this->activity_model->add(logged('name') . ' Mengubah Hari Efektif: ' . $row->tahun_pelajaran . ' ' . $row->semester);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Hari efektif berhasil diperbarui (' . $updated . ' data).');
        redirect('tahun_pelajaran/hari_efektif/' . $id);
    }

    public function add()
    {
        ifPermissions('tahun_pelajaran_add');
        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = 'tahun_pelajaran';
        $this->page_data['page']->subtitle = 'Tambah Tahun Pelajaran';
        $this->page_data['page']->subtitleUrl = 'tahun_pelajaran';
        $this->page_data['page']->icon = 'solar:calendar-date-linear';
        $this->page_data['row'] = null;
        $this->load->view('tahun_pelajaran/form', $this->page_data);
    }

    public function edit($id)
    {
        ifPermissions('tahun_pelajaran_edit');
        $this->page_data['row'] = $this->tahun_pelajaran_model->getById($id);
        if (!$this->page_data['row']) show_404();

        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = 'tahun_pelajaran';
        $this->page_data['page']->subtitle = 'Edit Tahun Pelajaran';
        $this->page_data['page']->subtitleUrl = 'tahun_pelajaran';
        $this->page_data['page']->icon = 'solar:calendar-date-linear';
        $this->load->view('tahun_pelajaran/form', $this->page_data);
    }

    public function save()
    {
        ifPermissions('tahun_pelajaran_add');
        postAllowed();
        $tahun = post('tahun_pelajaran');
        $semester = post('semester');
        $kurikulum = post('kurikulum') ?: 'Kurikulum Merdeka';
        $status = post('status');

        // Validasi Duplikat: Mencegah kombinasi tahun pelajaran dan semester yang sama
        $exists = $this->db->get_where('pembelajaran_tahun_pelajaran', ['tahun_pelajaran' => $tahun, 'semester' => $semester])->num_rows();
        if ($exists > 0) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', "Data Gagal Disimpan! Tahun Pelajaran $tahun Semester $semester sudah tersedia.");
            redirect('tahun_pelajaran');
            return;
        }

        // Jika status Aktif, otomatis nonaktifkan semua tahun pelajaran lainnya
        if ($status == 'Aktif') {
            $this->db->update('pembelajaran_tahun_pelajaran', ['status' => 'Nonaktif']);
        }

        $data = [
            'tahun_pelajaran' => $tahun, 
            'semester' => $semester, 
            'kurikulum' => $kurikulum,
            'status' => $status
        ];

        if ($this->db->insert('pembelajaran_tahun_pelajaran', $data)) {
            $this->activity_model->add(logged('name') . ' Menambah Tahun Pelajaran: ' . $data['tahun_pelajaran']);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Tahun Pelajaran Berhasil Ditambahkan');
        }
        redirect('tahun_pelajaran');
    }

    public function update($id)
    {
        ifPermissions('tahun_pelajaran_edit');
        postAllowed();
        $tahun = post('tahun_pelajaran');
        $semester = post('semester');
        $kurikulum = post('kurikulum') ?: 'Kurikulum Merdeka';
        $status = post('status');

        // Validasi Duplikat selain data yang sedang diedit
        $exists = $this->db->get_where('pembelajaran_tahun_pelajaran', ['tahun_pelajaran' => $tahun, 'semester' => $semester, 'id_tahun_pelajaran !=' => $id])->num_rows();
        if ($exists > 0) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', "Update Gagal! Tahun Pelajaran $tahun Semester $semester sudah tersedia.");
            redirect('tahun_pelajaran');
            return;
        }

        // Jika status Aktif, otomatis nonaktifkan semua tahun pelajaran lainnya
        if ($status == 'Aktif') {
            $this->db->update('pembelajaran_tahun_pelajaran', ['status' => 'Nonaktif']);
        }

        $data = [
            'tahun_pelajaran' => $tahun, 
            'semester' => $semester, 
            'kurikulum' => $kurikulum,
            'status' => $status
        ];

        $this->db->where('id_tahun_pelajaran', $id);
        if ($this->db->update('pembelajaran_tahun_pelajaran', $data)) {
            $this->activity_model->add(logged('name') . ' Mengubah Tahun Pelajaran: ' . $data['tahun_pelajaran']);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Tahun Pelajaran Berhasil Diperbarui');
        }
        redirect('tahun_pelajaran');
    }

    public function delete($id)
    {
        ifPermissions('tahun_pelajaran_delete');
        $row = $this->tahun_pelajaran_model->getById($id);
        if ($row) {
            $this->tahun_pelajaran_model->ensureHariEfektifTable();
            $this->db->delete($this->tahun_pelajaran_model->hari_efektif_table, ['id_tahun_pelajaran' => $id]);
            $this->db->delete('pembelajaran_tahun_pelajaran', ['id_tahun_pelajaran' => $id]);
            $this->activity_model->add(logged('name') . ' Menghapus Tahun Pelajaran: ' . $row->tahun_pelajaran);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Tahun Pelajaran Berhasil Dihapus');
        }
        redirect('tahun_pelajaran');
    }

    public function checkIfUnique()
    {
        $tahun = get('tahun_pelajaran');
        $semester = get('semester');
        $id = get('id_tahun_pelajaran');

        if (!$tahun || !$semester) {
            echo 'true';
            return;
        }

        $arg = [
            'tahun_pelajaran' => $tahun,
            'semester' => $semester
        ];

        if ($id) {
            $arg['id_tahun_pelajaran !='] = $id;
        }

        $exists = $this->db->get_where('pembelajaran_tahun_pelajaran', $arg)->num_rows();
        echo $exists > 0 ? 'false' : 'true';
    }

    public function kalender($id)
    {
        ifPermissions('tahun_pelajaran_list');
        $tahun = $this->tahun_pelajaran_model->getById($id);
        if (!$tahun) show_404();

        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = 'tahun_pelajaran';
        $this->page_data['page']->subtitle = 'Kalender Pendidikan';
        $this->page_data['page']->subtitleUrl = 'tahun_pelajaran';
        $this->page_data['page']->icon = 'solar:calendar-date-bold';
        $this->page_data['tahun'] = $tahun;
        $this->page_data['kalender'] = $this->tahun_pelajaran_model->getKalenderByTahun($id);

        $this->load->view('tahun_pelajaran/kalender_pendidikan', $this->page_data);
    }

    public function tambah_kalender($id)
    {
        ifPermissions('tahun_pelajaran_edit');
        postAllowed();
        $tahun = $this->tahun_pelajaran_model->getById($id);
        if (!$tahun) show_404();

        $data = [
            'id_tahun_pelajaran' => (int) $id,
            'nama_kegiatan'      => post('nama_kegiatan'),
            'tanggal_mulai'      => post('tanggal_mulai'),
            'tanggal_selesai'    => post('tanggal_selesai') ?: post('tanggal_mulai'),
            'jenis_hari'         => post('jenis_hari'),
            'keterangan'         => post('keterangan')
        ];

        $this->tahun_pelajaran_model->tambahKalender($data);
        $this->activity_model->add(logged('name') . ' Menambah Kalender Pendidikan: ' . $data['nama_kegiatan']);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Kegiatan Kalender Pendidikan berhasil disimpan.');
        redirect('tahun_pelajaran/kalender/' . $id);
    }

    public function hapus_kalender($id_kalender, $id_tahun)
    {
        ifPermissions('tahun_pelajaran_delete');
        $this->tahun_pelajaran_model->hapusKalender($id_kalender);
        $this->activity_model->add(logged('name') . ' Menghapus Kegiatan Kalender Pendidikan');
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Kegiatan Kalender Pendidikan berhasil dihapus.');
        redirect('tahun_pelajaran/kalender/' . $id_tahun);
    }

    public function sync_kalender_ke_efektif($id)
    {
        ifPermissions('tahun_pelajaran_edit');
        $tahun = $this->tahun_pelajaran_model->getById($id);
        if (!$tahun) show_404();

        $updated = $this->tahun_pelajaran_model->syncKalenderToHariEfektif($id);
        $this->activity_model->add(logged('name') . ' Sinkronisasi Kalender Pendidikan ke Hari Efektif (' . $updated . ' hari diperbarui)');
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', "Sinkronisasi selesai! $updated tanggal di daftar Hari Efektif telah diperbarui sesuai Kalender Pendidikan.");
        redirect('tahun_pelajaran/kalender/' . $id);
    }
}
