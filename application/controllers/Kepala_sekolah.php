<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Kepala_sekolah extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Kepala_sekolah_model', 'ks_model');
    }

    /**
     * Dashboard utama Kepala Sekolah
     */
    public function index()
    {
        ifPermissions('menu_kepala_sekolah');

        $this->page_data['page']->title = 'Dashboard Kepala Sekolah';
        $this->page_data['page']->titleUrl = 'kepala_sekolah';
        $this->page_data['page']->subtitle = 'Dashboard';
        $this->page_data['page']->subtitleUrl = 'kepala_sekolah';
        $this->page_data['page']->icon = 'solar:square-academic-cap-2-bold-duotone';

        // Filter Tahun Pelajaran & Lembaga
        $id_lembaga = $this->input->get('id_lembaga');
        $id_ta = $this->input->get('id_ta');
        $this->page_data['id_lembaga_selected'] = $id_lembaga;
        $this->page_data['list_lembaga'] = $this->db->get('lembaga')->result();
        $this->page_data['list_tahun_pelajaran'] = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $id_ta = $id_ta ? (int)$id_ta : ($active_ta ? $active_ta->id_tahun_pelajaran : 0);
        $this->page_data['id_ta_selected'] = $id_ta;

        // Data statistik utama
        $this->page_data['kontroling_guru'] = $this->ks_model->getKontrolingGuru($id_lembaga, $id_ta);
        $this->page_data['grafik_kehadiran'] = $this->ks_model->getGrafikKehadiranSiswa($id_lembaga);
        $this->page_data['kedisiplinan_siswa'] = $this->ks_model->getKedisiplinanSiswa(15, $id_lembaga);
        $this->page_data['tren_nilai'] = $this->ks_model->getTrenNilaiSiswa($id_lembaga, $id_ta);
        $this->page_data['kontroling_dokumen_siswa'] = $this->ks_model->getKontrolingDokumenSiswa($id_lembaga, 50, $id_ta);

        $this->load->view('kepala_sekolah/dashboard', $this->page_data);
    }

    /**
     * Halaman Kontroling Guru
     */
    public function kontroling_guru()
    {
        ifPermissions('kepala_sekolah_kontrol_guru');

        $this->page_data['page']->title = 'Kontroling Guru';
        $this->page_data['page']->titleUrl = 'kepala_sekolah/kontroling_guru';
        $this->page_data['page']->subtitle = 'Kontroling Guru';
        $this->page_data['page']->subtitleUrl = 'kepala_sekolah/kontroling_guru';
        $this->page_data['page']->icon = 'solar:user-speak-bold-duotone';

        $id_lembaga = $this->input->get('id_lembaga');
        $id_ta = $this->input->get('id_ta');
        $this->page_data['id_lembaga_selected'] = $id_lembaga;
        $this->page_data['list_lembaga'] = $this->db->get('lembaga')->result();
        $this->page_data['list_tahun_pelajaran'] = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $id_ta = $id_ta ? (int)$id_ta : ($active_ta ? $active_ta->id_tahun_pelajaran : 0);
        $this->page_data['id_ta_selected'] = $id_ta;
        $this->page_data['kontroling_guru'] = $this->ks_model->getKontrolingGuru($id_lembaga, $id_ta);

        $this->load->view('kepala_sekolah/kontroling_guru', $this->page_data);
    }

    /**
     * Halaman Kontroling Siswa
     */
    public function kontroling_siswa()
    {
        ifPermissions('kepala_sekolah_kontrol_siswa');

        $this->page_data['page']->title = 'Kontroling Siswa';
        $this->page_data['page']->titleUrl = 'kepala_sekolah/kontroling_siswa';
        $this->page_data['page']->subtitle = 'Kontroling Siswa';
        $this->page_data['page']->subtitleUrl = 'kepala_sekolah/kontroling_siswa';
        $this->page_data['page']->icon = 'solar:users-group-two-rounded-bold-duotone';

        $id_lembaga = $this->input->get('id_lembaga');
        $this->page_data['id_lembaga_selected'] = $id_lembaga;
        $this->page_data['list_lembaga'] = $this->db->get('lembaga')->result();

        $this->page_data['grafik_kehadiran'] = $this->ks_model->getGrafikKehadiranSiswa($id_lembaga);
        $this->page_data['kedisiplinan_siswa'] = $this->ks_model->getKedisiplinanSiswa(30, $id_lembaga);
        $this->page_data['tren_nilai'] = $this->ks_model->getTrenNilaiSiswa($id_lembaga);
        $this->page_data['kontroling_dokumen_siswa'] = $this->ks_model->getKontrolingDokumenSiswa($id_lembaga, 100);

        $this->load->view('kepala_sekolah/kontroling_siswa', $this->page_data);
    }

    /**
     * Halaman Grafik & Statistik Kepala Sekolah
     */
    public function grafik()
    {
        ifPermissions('kepala_sekolah_grafik');

        $this->page_data['page']->title = 'Grafik & Statistik';
        $this->page_data['page']->titleUrl = 'kepala_sekolah/grafik';
        $this->page_data['page']->subtitle = 'Grafik & Statistik';
        $this->page_data['page']->subtitleUrl = 'kepala_sekolah/grafik';
        $this->page_data['page']->icon = 'solar:chart-2-bold-duotone';

        // Filter Lembaga & Tahun Pelajaran
        $id_lembaga = $this->input->get('id_lembaga');
        $id_ta = $this->input->get('id_ta');
        $this->page_data['id_lembaga_selected'] = $id_lembaga;
        $this->page_data['list_lembaga'] = $this->db->get('lembaga')->result();
        $this->page_data['list_tahun_pelajaran'] = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        $active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $id_ta = $id_ta ? (int)$id_ta : ($active_ta ? $active_ta->id_tahun_pelajaran : 0);
        $this->page_data['id_ta_selected'] = $id_ta;

        // 1. Grafik Kehadiran Siswa
        $this->page_data['grafik_kehadiran_siswa'] = $this->ks_model->getGrafikKehadiranSiswa($id_lembaga);

        // 2. Grafik Kehadiran Guru & TAS
        $this->page_data['grafik_kehadiran_ptk'] = $this->ks_model->getGrafikKehadiranPTK($id_lembaga);

        // 3. Grafik Pelanggaran Siswa
        $this->page_data['grafik_pelanggaran_siswa'] = $this->ks_model->getGrafikPelanggaranSiswa($id_lembaga, $id_ta);
        $this->page_data['kedisiplinan_siswa'] = $this->ks_model->getKedisiplinanSiswa(10, $id_lembaga);

        // 4. Grafik Keterpenuhan Berkas Pembelajaran & Kepanitiaan Guru
        $this->page_data['grafik_indikator_perangkat'] = $this->ks_model->getGrafikIndikatorPerangkat($id_lembaga, $id_ta);
        $this->page_data['kontroling_guru'] = $this->ks_model->getKontrolingGuru($id_lembaga, $id_ta);

        $this->load->view('kepala_sekolah/grafik', $this->page_data);
    }
}
