<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Guru extends MY_Controller
{
    private $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function __construct()
    {
        parent::__construct();
        $this->ensureUsersPtkColumn();
        $this->ensureNilaiTables();
        $this->load->model('Perangkat_pembelajaran_model', 'perangkat_model');
        $this->perangkat_model->ensureTables();
    }

    public function index()
    {
        ifPermissions('menu_dashboard_guru');
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->setPage('Portal Guru', 'Dashboard Guru', 'guru', 'solar:user-check-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['jumlah_pembelajaran'] = count($this->getPembelajaranMapel($ptk->id_ptk));
        $this->page_data['jumlah_siswa'] = count($this->getSiswaGuru($ptk->id_ptk));
        $this->page_data['jumlah_jadwal'] = count($this->getJadwalGuru($ptk->id_ptk));
        $this->page_data['agenda_terdekat'] = $this->perangkat_model->getAgendaTerdekatGuru($ptk->id_ptk, 5);

        // Query Detail Siswa per Rombel per Lembaga (Urutan: 1. SMP, 2. SMA, 3. Lainnya)
        $siswa_rombel_raw = $this->db->query("
            SELECT l.id_lembaga, l.nama_lembaga, CONCAT(t.nama_tingkat, ' - ', r.nama_rombel) as nama_rombel,
                   COUNT(DISTINCT CASE WHEN s.jenis_kelamin IN ('L', 'Laki-laki') THEN s.id_siswa END) as laki_laki,
                   COUNT(DISTINCT CASE WHEN s.jenis_kelamin IN ('P', 'Perempuan') THEN s.id_siswa END) as perempuan,
                   COUNT(DISTINCT s.id_siswa) as jumlah
            FROM pembelajaran p
            JOIN lembaga l ON l.id_lembaga = p.id_lembaga
            JOIN rombel r ON r.id_rombel = p.id_rombel
            JOIN master_tingkat_sekolah t ON t.id_tingkat_sekolah = p.id_tingkat_sekolah
            JOIN pembelajaran_tahun_pelajaran tp ON tp.id_tahun_pelajaran = p.id_tahun_pelajaran
            JOIN pembelajaran_siswa ps ON ps.id_pembelajaran = p.id_pembelajaran
            JOIN siswa s ON s.id_siswa = ps.peserta_didik_id
            WHERE tp.status = 'Aktif' AND s.status_keaktifan = 'Aktif'
            GROUP BY l.id_lembaga, r.id_rombel
            ORDER BY 
                CASE 
                    WHEN l.nama_lembaga LIKE '%SMP%' THEN 1 
                    WHEN l.nama_lembaga LIKE '%SMA%' THEN 2 
                    ELSE 3 
                END ASC, 
                l.nama_lembaga ASC, 
                t.tingkat_angka ASC, 
                r.nama_rombel ASC
        ")->result();

        $siswa_rombel = [];
        foreach ($siswa_rombel_raw as $row) {
            $siswa_rombel[$row->nama_lembaga][] = $row;
        }
        $this->page_data['siswa_rombel'] = $siswa_rombel;

        $this->load->view('guru/dashboard', $this->page_data);
    }

    public function siswa()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->setPage('Portal Guru', 'List Siswa', 'guru/siswa', 'solar:users-group-two-rounded-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['siswa'] = $this->getSiswaGuru($ptk->id_ptk);
        $this->load->view('guru/siswa', $this->page_data);
    }

    public function pembelajaran()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->setPage('Portal Guru', 'Pembelajaran Saya', 'guru/pembelajaran', 'solar:notebook-bookmark-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['items'] = $this->getPembelajaranMapel($ptk->id_ptk);
        $this->load->view('guru/pembelajaran', $this->page_data);
    }

    public function perangkat()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $status_tahun = $this->input->get('status') === 'nonaktif' ? 'Nonaktif' : 'Aktif';
        $is_nonaktif = $status_tahun !== 'Aktif';

        $this->setPage('Portal Guru', $is_nonaktif ? 'Perangkat Pembelajaran Tidak Aktif' : 'Perangkat Pembelajaran', 'guru/perangkat', 'solar:document-add-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['items'] = $this->perangkat_model->getGuruItems($ptk->id_ptk, $status_tahun);
        $this->page_data['is_nonaktif'] = $is_nonaktif;
        $this->load->view('guru/perangkat', $this->page_data);
    }

    public function pengaturan_agenda()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->load->model('Agenda_pembelajaran_model', 'agenda_model');

        $this->setPage('Portal Guru', 'Pengaturan Agenda Pembelajaran Saya', 'guru/pengaturan_agenda', 'solar:settings-linear');
        $this->page_data['ptk'] = $ptk;
        
        $this->page_data['items'] = $this->agenda_model->getAdminItems('Aktif', $ptk->id_ptk);
        $this->page_data['available_mapels'] = $this->agenda_model->getAvailableMapelForGuru($ptk->id_ptk, 'Aktif');

        $this->load->view('guru/pengaturan_agenda', $this->page_data);
    }

    public function perangkat_detail($id_pembelajaran_mapel)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        $agenda = $this->perangkat_model->getAgendaByMapel($id_pembelajaran_mapel);
        $modul_ajar_list = $this->perangkat_model->getModulAjarByMapel($id_pembelajaran_mapel);
        $has_schedule_and_days = $this->perangkat_model->hasScheduleAndEffectiveDays($id_pembelajaran_mapel);

        $this->setPage('Portal Guru', 'Detail Perangkat & Agenda', 'guru/perangkat_detail/' . $id_pembelajaran_mapel, 'solar:document-add-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['item'] = $item;
        $this->page_data['perangkat'] = $perangkat;
        $this->page_data['perangkat_ganjil'] = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, 'Ganjil');
        $this->page_data['perangkat_genap'] = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, 'Genap');
        $this->page_data['kop_surat_list'] = $this->perangkat_model->getKopSuratList();
        $this->page_data['default_kop_surat_id'] = $this->perangkat_model->getDefaultKopSuratId($item->id_lembaga ?? 0);
        $this->page_data['fase_info'] = $this->perangkat_model->getFaseByTingkat($item->id_tingkat_sekolah);
        $this->page_data['master_cp_list'] = $this->perangkat_model->getCpListByTingkatMapel($item->id_tingkat_sekolah, $item->id_mapel, $item->nama_mapel);
        $this->page_data['agenda'] = $agenda;
        $this->page_data['modul_ajar_list'] = $modul_ajar_list;
        $this->page_data['has_schedule_and_days'] = $has_schedule_and_days;

        // Copy features data
        $this->page_data['source_last_year_id'] = $this->perangkat_model->getSourceLastYearAgenda($id_pembelajaran_mapel);
        $this->page_data['other_active_rombel_agendas'] = $this->perangkat_model->getOtherActiveRombelAgendas($id_pembelajaran_mapel);
        $this->page_data['all_rombel'] = $this->perangkat_model->getAllRombelSameMapelTingkat($id_pembelajaran_mapel, $ptk->id_ptk);
        $this->page_data['detail_base_url'] = url('guru/perangkat_detail');
        
        $this->page_data['back_url'] = url('guru/perangkat');
        $this->page_data['save_berkas_url'] = url('guru/simpan_berkas/' . $id_pembelajaran_mapel);
        $this->page_data['hapus_berkas_url'] = url('guru/hapus_berkas/' . $id_pembelajaran_mapel);
        $this->page_data['unduh_berkas_url'] = url('guru/unduh_berkas/' . $id_pembelajaran_mapel);
        $this->page_data['generate_agenda_url'] = url('guru/generate_agenda/' . $id_pembelajaran_mapel);
        $this->page_data['generate_agenda_ai_url'] = url('guru/generate_agenda_ai/' . $id_pembelajaran_mapel);
        $this->page_data['generate_media_ai_url'] = url('guru/generate_media_ai/' . $id_pembelajaran_mapel);
        $this->page_data['save_agenda_url'] = url('guru/simpan_agenda/' . $id_pembelajaran_mapel);
        $this->page_data['salin_perangkat_url'] = url('guru/salin_perangkat/' . $id_pembelajaran_mapel);
        $this->page_data['salin_agenda_url'] = url('guru/salin_agenda/' . $id_pembelajaran_mapel);

        $this->page_data['upload_modul_url'] = url('guru/upload_modul/' . $id_pembelajaran_mapel);
        $this->page_data['generate_modul_ai_url'] = url('guru/generate_modul_ai/' . $id_pembelajaran_mapel);
        $this->page_data['generate_modul_batch_url'] = url('guru/generate_modul_batch_ai/' . $id_pembelajaran_mapel);
        $this->page_data['ekstrak_materi_cp_url'] = url('guru/ekstrak_materi_cp/' . $id_pembelajaran_mapel);
        $this->page_data['generate_single_draft_url'] = url('guru/generate_modul_single_draft/' . $id_pembelajaran_mapel);
        $this->page_data['pindai_atp_url'] = url('guru/pindai_atp_topics/' . $id_pembelajaran_mapel);
        $this->page_data['generate_berkas_ai_url'] = url('guru/generate_berkas_ai/' . $id_pembelajaran_mapel);
        $this->page_data['generate_rangkuman_ai_url'] = url('guru/generate_rangkuman_ai/' . $id_pembelajaran_mapel);
        $this->page_data['unduh_modul_url'] = url('guru/unduh_modul/' . $id_pembelajaran_mapel);
        $this->page_data['delete_modul_url'] = url('guru/hapus_modul/' . $id_pembelajaran_mapel);
        $this->page_data['kisi_tp_options_url'] = url('guru/get_kisi_tp_options/' . $id_pembelajaran_mapel);

        $this->load->view('perangkat_pembelajaran/detail', $this->page_data);
    }

    public function get_kisi_tp_options($id_pembelajaran_mapel)
    {
        $ptk = $this->currentPtk();
        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$ptk || !$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(['success' => false, 'source' => '', 'items' => []], JSON_UNESCAPED_UNICODE));
            return;
        }

        $semester = trim((string) $this->input->get('semester'));
        $res = $this->perangkat_model->getKisiTpOptionsByMapel($id_pembelajaran_mapel, $semester);
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'success' => true,
                'source'  => $res['source'],
                'items'   => $res['items'],
            ], JSON_UNESCAPED_UNICODE));
    }

    public function simpan_berkas($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $fields = [
            'file_prota', 'file_cp_atp', 'file_kktp',
            'file_promes', 'file_kisi_sts', 'file_soal_sts',
            'file_kisi_sas', 'file_soal_sas', 'file_remedial',
            'file_cp', 'file_tp', 'file_atp', 'file_modul_ajar'
        ];

        // Support single field upload from item-level forms
        $single_field = post('single_field');
        if ($single_field && in_array($single_field, $fields, true)) {
            $fields = [$single_field];
        }

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Aksi unggah berkas'));
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
            return;
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        $uploaded = [];
        $drive_ids = [];
        $errors = [];

        foreach ($fields as $field) {
            if (empty($_FILES[$field]['name'])) {
                continue;
            }

            $res = $this->uploadDirectToDrive($field, $id_pembelajaran_mapel);
            if (!empty($res['drive_id'])) {
                $key_drive = str_replace('file_', '', $field) . '_drive_file_id';

                // Hapus berkas lama di Google Drive jika ada penggantian berkas
                if ($perangkat && !empty($perangkat->$key_drive)) {
                    $this->googledrive_helper->deleteFile($perangkat->$key_drive);
                }

                $uploaded[$field] = $res['file_name'];
                $drive_ids[$key_drive] = $res['drive_id'];
            } else {
                $errors[] = !empty($res['error']) ? $res['error'] : 'Gagal mengunggah berkas.';
            }
        }

        $semester_target = $this->input->post('semester_target');
        if (!empty($uploaded)) {
            $this->perangkat_model->saveBerkas($id_pembelajaran_mapel, $uploaded, $semester_target);
        }
        if (!empty($drive_ids)) {
            $this->perangkat_model->saveDriveIds($id_pembelajaran_mapel, $drive_ids, $semester_target);
        }

        $this->activity_model->add(logged('name') . ' (Guru) Menyimpan Berkas Perangkat Pembelajaran untuk #' . $id_pembelajaran_mapel);
        
        if (!empty($errors)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', implode('<br>', $errors));
        } else {
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Berkas berhasil diunggah langsung dan disimpan ke Google Drive.');
        }
        
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
    }

    public function hapus_berkas($id_pembelajaran_mapel, $jenis)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }
        
        $fields = [
            'prota' => 'file_prota',
            'cp_atp' => 'file_cp_atp',
            'kktp' => 'file_kktp',
            'promes' => 'file_promes',
            'kisi_sts' => 'file_kisi_sts',
            'soal_sts' => 'file_soal_sts',
            'kisi_sas' => 'file_kisi_sas',
            'soal_sas' => 'file_soal_sas',
            'remedial' => 'file_remedial',
            'cp' => 'file_cp', 'tp' => 'file_tp', 'atp' => 'file_atp', 'modul_ajar' => 'file_modul_ajar'
        ];

        if (!isset($fields[$jenis])) {
            show_404();
        }

        $semester_target = $this->input->get('semester_target');
        $this->perangkat_model->deleteBerkasFile($id_pembelajaran_mapel, $fields[$jenis], $semester_target);

        $this->activity_model->add(logged('name') . ' (Guru) Menghapus Berkas ' . $jenis . ' untuk #' . $id_pembelajaran_mapel);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berkas berhasil dihapus.');
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
    }

    public function generate_agenda($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $success = $this->perangkat_model->generateAgenda($id_pembelajaran_mapel);
        if ($success) {
            $this->activity_model->add(logged('name') . ' (Guru) Generate Agenda Harian untuk #' . $id_pembelajaran_mapel);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Agenda harian berhasil digenerate berdasarkan jadwal dan hari aktif.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal generate agenda harian. Pastikan jadwal pelajaran dan hari aktif telah digenerate.');
        }
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
    }

    public function generate_agenda_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        // Count meetings (Hanya menghitung hari 'Efektif')
        $slots_by_day = [];
        $schedules = $this->db->get_where('jadwal_pelajaran_item', [
            'id_pembelajaran' => $item->id_pembelajaran,
            'id_mapel' => $item->id_mapel
        ])->result();
        foreach ($schedules as $sched) {
            $slots_by_day[strtolower(trim($sched->hari))] = true;
        }

        $active_days = $this->db->where('id_tahun_pelajaran', $item->id_tahun_pelajaran)
            ->where('status', 'Efektif')
            ->get('pembelajaran_hari_efektif')->result();

        $meetings_count = 0;
        $day_names = [
            0 => 'minggu', 1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu'
        ];
        foreach ($active_days as $ad) {
            $w = (int) date('w', strtotime($ad->tanggal));
            if (isset($slots_by_day[$day_names[$w]])) {
                $meetings_count++;
            }
        }

        if ($meetings_count === 0) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal generate. Tidak ditemukan hari aktif belajar yang sesuai dengan jadwal mingguan kelas ini.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
        }

        $modul_ajar_list = $this->db->get_where('perangkat_pembelajaran_modul_ajar', [
            'id_tahun_pelajaran' => $item->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel
        ])->result();

        if (empty($modul_ajar_list)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Gagal generate. Belum ada Modul Ajar / RPP yang terdaftar untuk mata pelajaran ini. Silakan ekstrak materi dari CP ke Modul Ajar terlebih dahulu!');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $labels = [];
        foreach ($modul_ajar_list as $index => $m) {
            $labels[] = ($index + 1) . ". " . $m->label;
        }
        $modul_list_str = implode("\n", $labels);

        $this->load->library('GoogleAI_Helper');
        $ai_res = $this->googleai_helper->generateAgenda($item->nama_mapel, $item->nama_tingkat, $meetings_count, $modul_list_str);

        if (isset($ai_res['error'])) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal memproses Google AI (Gemini): ' . $ai_res['error']);
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $success = $this->perangkat_model->generateAgendaAI($id_pembelajaran_mapel, $ai_res);
        if ($success) {
            $this->activity_model->add(logged('name') . ' (Guru) Generate Agenda Harian via Google AI untuk #' . $id_pembelajaran_mapel);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Agenda harian KBM otomatis berbasis Modul Ajar / RPP aktif (terbagi proporsional) berhasil dibuat oleh Google AI (Gemini Flash).');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyimpan agenda harian hasil AI.');
        }

        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
    }

    public function generate_media_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'  => false,
                    'message' => 'Akses ditolak.'
                ]));
        }

        $jenis_media     = $this->input->post('jenis_media');
        $materi_topik    = $this->input->post('materi_topik');
        $prompt_tambahan = $this->input->post('prompt_tambahan');

        if (empty($materi_topik)) {
            $materi_topik = "Materi Pembelajaran";
        }

        $this->load->library('GoogleAI_Helper');
        $result = $this->googleai_helper->generateAgendaMedia($jenis_media, $materi_topik, $prompt_tambahan);

        if (isset($result['error'])) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'  => false,
                    'message' => $result['error']
                ]));
        }

        // Jika jenis_media adalah slide interaktif, unggah ke Google Drive user
        if ($jenis_media === 'slide' && !empty($result['content'])) {
            $this->load->library('GoogleDrive_Helper');

            $clean_name   = preg_replace('/[^a-zA-Z0-9_\-]/', '_', substr($materi_topik, 0, 30));
            $tmp_filename = 'Slide_' . $clean_name . '_' . time() . '.docx';
            $tmp_filepath = FCPATH . 'uploads/' . $tmp_filename;

            $slide_doc_html = "<html><head><meta charset='UTF-8'><title>Slide - {$materi_topik}</title></head><body>"
                . "<h1>Slide Presentasi Pembelajaran</h1>"
                . "<h3>Materi: " . htmlspecialchars($materi_topik) . "</h3>"
                . "<hr>"
                . $result['content']
                . "</body></html>";

            file_put_contents($tmp_filepath, $slide_doc_html);

            $drive_res = $this->googledrive_helper->uploadFile($tmp_filepath, 'Slide Agenda - ' . $materi_topik, 'application/msword', true);

            if (file_exists($tmp_filepath)) {
                @unlink($tmp_filepath);
            }

            if (isset($drive_res['id'])) {
                $result['slide_drive_id'] = $drive_res['id'];
                $result['drive_url']      = 'https://docs.google.com/document/d/' . $drive_res['id'] . '/edit';
            } elseif (isset($drive_res['error'])) {
                $result['drive_error'] = $drive_res['error'];
            }
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'data'   => $result
            ]));
    }

    public function simpan_agenda($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $id_agenda = (int) post('id_agenda');
        if ($id_agenda) {
            $this->db->where('id_agenda', $id_agenda);
            $this->db->where('id_pembelajaran_mapel', $id_pembelajaran_mapel);
            $this->db->update('agenda_pembelajaran', [
                'materi'         => $this->input->post('materi'),
                'kegiatan'       => $this->input->post('kegiatan'),
                'status'         => post('status'),
                'catatan'        => post('catatan'),
                'jumlah_jam'     => post('jumlah_jam') ?: null,
                'jam_mulai'      => post('jam_mulai') ?: null,
                'jam_selesai'    => post('jam_selesai') ?: null,
                'link_video'     => post('link_video') ?: null,
                'slide_drive_id' => post('slide_drive_id') ?: null,
                'updated_at'     => date('Y-m-d H:i:s')
            ]);
        }

        $this->activity_model->add(logged('name') . ' (Guru) Menyimpan Agenda Harian untuk #' . $id_pembelajaran_mapel);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Agenda harian berhasil disimpan.');
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
    }

    public function salin_perangkat($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $success = $this->perangkat_model->copyPerangkatFromLastYear($item->id_tahun_pelajaran, $item->id_tingkat_sekolah, $item->id_mapel);
        if ($success) {
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Berkas perangkat pembelajaran berhasil disalin dari tahun lalu.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyalin. Tidak ditemukan berkas perangkat dari tahun lalu.');
        }
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
    }

    public function salin_agenda($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $source_id = (int) post('source_id');
        if (!$source_id) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Sumber agenda tidak valid.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
        }

        $success = $this->perangkat_model->copyAgendaFromSource($id_pembelajaran_mapel, $source_id);
        if ($success) {
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Isi agenda harian berhasil disalin dari sumber terpilih.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyalin agenda. Pastikan sumber agenda terisi.');
        }
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
    }

    /**
     * Upload langsung ke Google Drive tanpa menyimpan file ke disk server lokal
     */
    private function uploadDirectToDrive($fieldName, $id_pembelajaran_mapel, $custom_label = null)
    {
        if (empty($_FILES[$fieldName]['name']) || !isset($_FILES[$fieldName]['tmp_name']) || !is_uploaded_file($_FILES[$fieldName]['tmp_name'])) {
            return ['error' => 'Tidak ada berkas yang diunggah.'];
        }

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            return ['error' => $this->googledrive_helper->getTokenErrorMessage('Unggah berkas')];
        }

        $orig_name = $_FILES[$fieldName]['name'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        $allowed = ['doc', 'docx'];
        if (!in_array($ext, $allowed, true)) {
            return ['error' => "Format berkas .{$ext} tidak diizinkan. Hanya format berkas Word (.doc, .docx) yang diperbolehkan."];
        }

        $max_size = 15 * 1024 * 1024; // 15MB
        if ($_FILES[$fieldName]['size'] > $max_size) {
            return ['error' => 'Ukuran berkas melebihi batas maksimal 15MB.'];
        }

        $file_name = $this->perangkat_model->generateDriveFileName($id_pembelajaran_mapel, $fieldName, $ext, $custom_label);
        $tmp_path = $_FILES[$fieldName]['tmp_name'];
        $mime = mime_content_type($tmp_path) ?: 'application/octet-stream';

        $tahun_pelajaran = $this->perangkat_model->getTahunPelajaranByMapel($id_pembelajaran_mapel);
        $drive_res = $this->googledrive_helper->uploadFile($tmp_path, $file_name, $mime, true, $tahun_pelajaran);

        if (!empty($drive_res['id'])) {
            return [
                'file_name' => $file_name,
                'drive_id' => $drive_res['id']
            ];
        }

        return ['error' => !empty($drive_res['error']) ? $drive_res['error'] : 'Gagal mengunggah berkas ke Google Drive.'];
    }

    public function jadwal()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->setPage('Portal Guru', 'Jadwal Saya', 'guru/jadwal', 'akar-icons:schedule');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['items'] = $this->getJadwalGuru($ptk->id_ptk);
        $this->load->view('guru/jadwal', $this->page_data);
    }

    public function nilai()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->setPage('Portal Guru', 'Input Nilai', 'guru/nilai', 'solar:clipboard-list-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['items'] = $this->getNilaiMapel($ptk->id_ptk);
        $this->load->view('guru/nilai', $this->page_data);
    }

    public function input_nilai($id_pembelajaran_mapel)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->getMapelGuruDetail($ptk->id_ptk, $id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        $this->setPage('Portal Guru', 'Input Nilai', 'guru/input_nilai/' . $id_pembelajaran_mapel, 'solar:clipboard-list-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['item'] = $item;
        $this->page_data['setting'] = $this->getSetting((int) $id_pembelajaran_mapel);
        $this->page_data['siswa'] = $this->getSiswaPembelajaran($item->id_pembelajaran);
        $this->page_data['nilai'] = $this->getNilaiRows((int) $id_pembelajaran_mapel);
        $this->load->view('guru/input_nilai', $this->page_data);
    }

    public function simpan_nilai($id_pembelajaran_mapel)
    {
        postAllowed();

        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->getMapelGuruDetail($ptk->id_ptk, $id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        // 1. Simpan Label Kolom jika ada post labels_tugas & labels_uh
        $labels_tugas = $this->input->post('labels_tugas');
        $labels_uh = $this->input->post('labels_uh');
        $labels_data = [
            'labels_tugas' => is_array($labels_tugas) ? json_encode(array_values($labels_tugas)) : null,
            'labels_uh' => is_array($labels_uh) ? json_encode(array_values($labels_uh)) : null,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $existing_setting = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->row();
        if ($existing_setting) {
            $this->db->where('id_pengaturan_nilai', $existing_setting->id_pengaturan_nilai);
            $this->db->update('nilai_siswa_pengaturan', $labels_data);
        } else {
            $default_setting = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => 0])->row();
            $labels_data['id_pembelajaran_mapel'] = (int) $id_pembelajaran_mapel;
            $labels_data['persen_harian'] = $default_setting ? $default_setting->persen_harian : 40;
            $labels_data['persen_psts'] = $default_setting ? $default_setting->persen_psts : 30;
            $labels_data['persen_psas'] = $default_setting ? $default_setting->persen_psas : 30;
            $labels_data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('nilai_siswa_pengaturan', $labels_data);
        }

        // Tarik setting ter-update
        $setting = $this->getSetting((int) $id_pembelajaran_mapel);

        // 2. Simpan Nilai Harian Siswa
        $rows = $this->input->post('nilai');
        if (is_array($rows)) {
            foreach ($rows as $id_siswa => $row) {
                $id_siswa = (int) $id_siswa;
                if ($id_siswa <= 0 || !$this->isSiswaInPembelajaran($item->id_pembelajaran, $id_siswa)) {
                    continue;
                }

                $nilai_harian = $this->normalizeNilai(isset($row['harian']) ? $row['harian'] : null);
                $nilai_psts = $this->normalizeNilai(isset($row['psts']) ? $row['psts'] : null);
                $nilai_psas = $this->normalizeNilai(isset($row['psas']) ? $row['psas'] : null);

                // Normalisasi array dinamis extra
                $extra_tugas = isset($row['extra_tugas']) && is_array($row['extra_tugas']) ? array_map([$this, 'normalizeNilai'], $row['extra_tugas']) : null;
                $extra_uh = isset($row['extra_uh']) && is_array($row['extra_uh']) ? array_map([$this, 'normalizeNilai'], $row['extra_uh']) : null;

                $data = [
                    'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                    'id_siswa' => $id_siswa,
                    'nilai_harian' => $nilai_harian,
                    'nilai_psts' => $nilai_psts,
                    'nilai_psas' => $nilai_psas,
                    'nilai_rapor' => $this->hitungRapor($nilai_harian, $nilai_psts, $nilai_psas, $setting),
                    'extra_tugas' => $extra_tugas ? json_encode(array_values($extra_tugas)) : null,
                    'extra_uh' => $extra_uh ? json_encode(array_values($extra_uh)) : null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $existing = $this->db->get_where('nilai_siswa', [
                    'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                    'id_siswa' => $id_siswa,
                ])->row();

                if ($existing) {
                    $this->db->where('id_nilai_siswa', $existing->id_nilai_siswa);
                    $this->db->update('nilai_siswa', $data);
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('nilai_siswa', $data);
                }

                // Sinkronisasi otomatis ke Rapor PTS Capaian jika belum ada deskripsi
                if ($nilai_harian !== null || $nilai_psts !== null) {
                    $capaian_exist = $this->db->get_where('rapor_pts_capaian', [
                        'id_pembelajaran' => (int) $item->id_pembelajaran,
                        'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                        'id_siswa' => $id_siswa
                    ])->row();

                    if (!$capaian_exist || empty(trim((string)$capaian_exist->capaian_kompetensi))) {
                        $nilai_akhir_pts = $this->hitungNilaiAkhirPTSGuru($nilai_harian, $nilai_psts, $setting);
                        $rekomendasi_narasi = $this->generateCapaianNarasiGuru($item->nama_mapel, $nilai_akhir_pts);
                        if (!empty($rekomendasi_narasi)) {
                            $cap_data = [
                                'id_pembelajaran' => (int) $item->id_pembelajaran,
                                'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                                'id_siswa' => $id_siswa,
                                'capaian_kompetensi' => $rekomendasi_narasi,
                                'updated_at' => date('Y-m-d H:i:s'),
                            ];
                            if ($capaian_exist) {
                                $this->db->where('id_rapor_capaian', $capaian_exist->id_rapor_capaian);
                                $this->db->update('rapor_pts_capaian', $cap_data);
                            } else {
                                $cap_data['created_at'] = date('Y-m-d H:i:s');
                                $this->db->insert('rapor_pts_capaian', $cap_data);
                            }
                        }
                    }
                }
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Nilai siswa berhasil disimpan');
        redirect('guru/input_nilai/' . $id_pembelajaran_mapel);
    }

    public function rapor_tengah_semester($id_pembelajaran_mapel = null)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $mapel_list = $this->getNilaiMapel($ptk->id_ptk);
        if (empty($id_pembelajaran_mapel) && !empty($mapel_list)) {
            $id_pembelajaran_mapel = $mapel_list[0]->id_pembelajaran_mapel;
        }

        $item = null;
        $siswa_data = [];

        if (!empty($id_pembelajaran_mapel)) {
            $item = $this->getMapelGuruDetail($ptk->id_ptk, $id_pembelajaran_mapel);
            if ($item) {
                $setting = $this->getSetting((int) $id_pembelajaran_mapel);
                $siswa_list = $this->getSiswaPembelajaran($item->id_pembelajaran);
                $nilai_rows = $this->getNilaiRows((int) $id_pembelajaran_mapel);

                // Tarik capaian yang sudah tersimpan di rapor_pts_capaian
                $capaian_rows = $this->db->get_where('rapor_pts_capaian', [
                    'id_pembelajaran' => (int) $item->id_pembelajaran,
                    'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                ])->result();
                $capaian_map = [];
                foreach ($capaian_rows as $cr) {
                    $capaian_map[(int)$cr->id_siswa] = $cr->capaian_kompetensi;
                }

                foreach ($siswa_list as $s) {
                    $id_s = (int) $s->id_siswa;
                    $ns = isset($nilai_rows[$id_s]) ? $nilai_rows[$id_s] : null;

                    $formatif = $ns ? $ns->nilai_harian : null;
                    $psts = $ns ? $ns->nilai_psts : null;
                    $nilai_akhir = $this->hitungNilaiAkhirPTSGuru($formatif, $psts, $setting);
                    $rekomendasi = $this->generateCapaianNarasiGuru($item->nama_mapel, $nilai_akhir);

                    $deskripsi_tersimpan = isset($capaian_map[$id_s]) ? $capaian_map[$id_s] : '';

                    $siswa_data[] = [
                        'id_siswa' => $id_s,
                        'nama_siswa' => $s->nama_siswa,
                        'nisn' => $s->nisn,
                        'nipd' => $s->nipd,
                        'formatif' => ($formatif !== null) ? round((float)$formatif) : null,
                        'psts' => ($psts !== null) ? round((float)$psts) : null,
                        'nilai_akhir' => ($nilai_akhir !== null) ? round((float)$nilai_akhir) : null,
                        'capaian_kompetensi' => $deskripsi_tersimpan,
                        'rekomendasi' => $rekomendasi,
                    ];
                }
            }
        }

        $this->setPage('Portal Guru', 'Kelengkapan Rapor PTS', 'guru/rapor_tengah_semester/' . $id_pembelajaran_mapel, 'solar:diploma-verified-bold');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['mapel_list'] = $mapel_list;
        $this->page_data['id_pembelajaran_mapel'] = $id_pembelajaran_mapel;
        $this->page_data['item'] = $item;
        $this->page_data['siswa_data'] = $siswa_data;

        $this->load->view('guru/rapor_tengah_semester', $this->page_data);
    }

    public function simpan_rapor_tengah_semester($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->getMapelGuruDetail($ptk->id_ptk, $id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        $capaian_post = $this->input->post('capaian');
        if (is_array($capaian_post)) {
            foreach ($capaian_post as $id_siswa => $deskripsi) {
                $id_siswa = (int) $id_siswa;
                $deskripsi = trim((string) $deskripsi);

                $data = [
                    'id_pembelajaran' => (int) $item->id_pembelajaran,
                    'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                    'id_siswa' => $id_siswa,
                    'capaian_kompetensi' => $deskripsi,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $existing = $this->db->get_where('rapor_pts_capaian', [
                    'id_pembelajaran' => (int) $item->id_pembelajaran,
                    'id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel,
                    'id_siswa' => $id_siswa,
                ])->row();

                if ($existing) {
                    $this->db->where('id_rapor_capaian', $existing->id_rapor_capaian);
                    $this->db->update('rapor_pts_capaian', $data);
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('rapor_pts_capaian', $data);
                }
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Deskripsi capaian kompetensi rapor tengah semester berhasil disimpan');
        redirect('guru/rapor_tengah_semester/' . $id_pembelajaran_mapel);
    }

    // ==========================================
    // FITUR RAPOR TENGAH SEMESTER (WALI KELAS)
    // ==========================================

    public function rapor_wali_kelas($id_pembelajaran = null)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $daftar_wali = $this->getPembelajaranWaliList($ptk->id_ptk);
        if (empty($daftar_wali)) {
            $this->setPage('Portal Guru', 'Rapor Tengah Semester', 'guru/rapor_wali_kelas', 'solar:diploma-verified-bold');
            $this->page_data['ptk'] = $ptk;
            $this->page_data['daftar_wali'] = [];
            $this->page_data['is_wali'] = false;
            $this->load->view('guru/rapor_wali_kelas_empty', $this->page_data);
            return;
        }

        if (empty($id_pembelajaran)) {
            $id_pembelajaran = $daftar_wali[0]->id_pembelajaran;
        } else {
            $id_pembelajaran = (int) $id_pembelajaran;
            if (!$this->isWaliKelasOf($ptk->id_ptk, $id_pembelajaran) && !in_array((int)logged('role'), [1, 2])) {
                $id_pembelajaran = $daftar_wali[0]->id_pembelajaran;
            }
        }

        $pembelajaran = $this->getPembelajaranFullDetail($id_pembelajaran);
        if (!$pembelajaran) {
            show_404();
        }

        $siswa_list = $this->getSiswaPembelajaran($id_pembelajaran);
        $mapel_list = $this->getMapelPembelajaran($id_pembelajaran);
        $setting_rapor = $this->getSettingRaporPTS($id_pembelajaran, $pembelajaran->kabupaten);

        // Rekap input ketidakhadiran & catatan wali kelas & capaian
        $rekap_input = [];
        foreach ($siswa_list as $s) {
            $row_catatan = $this->db->get_where('rapor_pts_siswa', [
                'id_pembelajaran' => (int) $id_pembelajaran,
                'id_siswa' => (int) $s->id_siswa
            ])->row();

            $cnt_capaian = $this->db->from('rapor_pts_capaian rpc')
                ->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = rpc.id_pembelajaran_mapel')
                ->join('mapel m', 'm.id_mapel = pm.id_mapel')
                ->where([
                    'rpc.id_pembelajaran' => (int) $id_pembelajaran,
                    'rpc.id_siswa' => (int) $s->id_siswa,
                ])
                ->where('COALESCE(pm.cetak_rapor_pts, 1) =', 1)
                ->where('COALESCE(m.cetak_rapor_pts, 1) =', 1)
                ->where("rpc.capaian_kompetensi IS NOT NULL AND TRIM(rpc.capaian_kompetensi) != ''")
                ->count_all_results();

            $rekap_input[$s->id_siswa] = [
                'sakit' => $row_catatan ? (int)$row_catatan->sakit : 0,
                'izin'  => $row_catatan ? (int)$row_catatan->izin : 0,
                'alpa'  => $row_catatan ? (int)$row_catatan->alpa : 0,
                'catatan_wali' => $row_catatan ? $row_catatan->catatan_wali_kelas : '',
                'jml_capaian_terisi' => $cnt_capaian,
            ];
        }

        $this->setPage('Portal Guru', 'Rapor Tengah Semester', 'guru/rapor_wali_kelas/' . $id_pembelajaran, 'solar:diploma-verified-bold');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['daftar_wali'] = $daftar_wali;
        $this->page_data['id_pembelajaran'] = $id_pembelajaran;
        $this->page_data['pembelajaran'] = $pembelajaran;
        $this->page_data['siswa_list'] = $siswa_list;
        $this->page_data['mapel_list'] = $mapel_list;
        $this->page_data['setting_rapor'] = $setting_rapor;
        $this->page_data['rekap_input'] = $rekap_input;
        $this->page_data['is_wali'] = true;

        $this->load->view('guru/rapor_wali_kelas', $this->page_data);
    }

    public function persentase_rapor_pts($id_pembelajaran = null)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $daftar_wali = $this->getPembelajaranWaliList($ptk->id_ptk);
        if (empty($daftar_wali) && !in_array((int)logged('role'), [1, 2])) {
            $this->setPage('Portal Guru', 'Persentase Nilai Rapor PTS', 'guru/persentase_rapor_pts', 'solar:chart-2-bold');
            $this->page_data['ptk'] = $ptk;
            $this->page_data['daftar_wali'] = [];
            $this->page_data['is_wali'] = false;
            $this->load->view('guru/persentase_rapor_pts_empty', $this->page_data);
            return;
        }

        if (empty($id_pembelajaran)) {
            $id_pembelajaran = !empty($daftar_wali) ? $daftar_wali[0]->id_pembelajaran : 0;
        } else {
            $id_pembelajaran = (int) $id_pembelajaran;
            if (!$this->isWaliKelasOf($ptk->id_ptk, $id_pembelajaran) && !in_array((int)logged('role'), [1, 2])) {
                $id_pembelajaran = !empty($daftar_wali) ? $daftar_wali[0]->id_pembelajaran : 0;
            }
        }

        $this->load->model('Nilai_siswa_model', 'nilai_model');
        $progress = $this->nilai_model->getProgressRaporPTSByPembelajaran($id_pembelajaran);
        if (!$progress) {
            show_404();
        }

        $this->setPage('Portal Guru', 'Persentase Nilai Rapor PTS', 'guru/persentase_rapor_pts/' . $id_pembelajaran, 'solar:chart-2-bold');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['daftar_wali'] = $daftar_wali;
        $this->page_data['id_pembelajaran'] = $id_pembelajaran;
        $this->page_data['pembelajaran'] = $progress['pembelajaran'];
        $this->page_data['summary'] = $progress['summary'];
        $this->page_data['rekap_mapel'] = $progress['rekap_mapel'];
        $this->page_data['rekap_siswa'] = $progress['rekap_siswa'];
        $this->page_data['is_wali'] = true;

        $this->load->view('guru/persentase_rapor_pts', $this->page_data);
    }

    public function simpan_rapor_wali_kelas($id_pembelajaran)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $id_pembelajaran = (int) $id_pembelajaran;
        if (!$this->isWaliKelasOf($ptk->id_ptk, $id_pembelajaran) && !in_array((int)logged('role'), [1, 2])) {
            show_error('Anda tidak memiliki hak akses sebagai wali kelas pada rombel ini.', 403);
        }

        // 1. Simpan Titimangsa Setting
        $tempat_terbit = trim((string)$this->input->post('tempat_terbit'));
        $tanggal_rapor = $this->input->post('tanggal_rapor');
        if (empty($tempat_terbit)) $tempat_terbit = 'Ciamis';
        if (empty($tanggal_rapor)) $tanggal_rapor = date('Y-m-d');

        $set_data = [
            'id_pembelajaran' => $id_pembelajaran,
            'tempat_terbit' => $tempat_terbit,
            'tanggal_rapor' => $tanggal_rapor,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($this->input->post('mode_ttd_submitted')) {
            $set_data['pakai_ttd'] = $this->input->post('pakai_ttd') ? 1 : 0;
            $set_data['pakai_stempel'] = $this->input->post('pakai_stempel') ? 1 : 0;
        }

        $exist_setting = $this->db->get_where('rapor_pts_setting', ['id_pembelajaran' => $id_pembelajaran])->row();
        if ($exist_setting) {
            $this->db->where('id_rapor_setting', $exist_setting->id_rapor_setting)->update('rapor_pts_setting', $set_data);
        } else {
            $set_data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('rapor_pts_setting', $set_data);
        }

        // 2. Simpan Massal Ketidakhadiran & Catatan Wali Kelas dari Form Tabel
        $sakit_arr = (array)$this->input->post('sakit');
        $izin_arr  = (array)$this->input->post('izin');
        $alpa_arr  = (array)$this->input->post('alpa');
        $catatan_arr = (array)$this->input->post('catatan_wali');

        $siswa_list = $this->getSiswaPembelajaran($id_pembelajaran);
        foreach ($siswa_list as $s) {
            $id_s = (int) $s->id_siswa;
            $sakit = isset($sakit_arr[$id_s]) ? (int) $sakit_arr[$id_s] : 0;
            $izin  = isset($izin_arr[$id_s]) ? (int) $izin_arr[$id_s] : 0;
            $alpa  = isset($alpa_arr[$id_s]) ? (int) $alpa_arr[$id_s] : 0;
            $catatan = isset($catatan_arr[$id_s]) ? trim((string)$catatan_arr[$id_s]) : '';

            $row_data = [
                'id_pembelajaran' => $id_pembelajaran,
                'id_siswa' => $id_s,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
                'catatan_wali_kelas' => $catatan,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $exist_siswa = $this->db->get_where('rapor_pts_siswa', [
                'id_pembelajaran' => $id_pembelajaran,
                'id_siswa' => $id_s,
            ])->row();

            if ($exist_siswa) {
                $this->db->where('id_rapor_siswa', $exist_siswa->id_rapor_siswa)->update('rapor_pts_siswa', $row_data);
            } else {
                $row_data['created_at'] = date('Y-m-d H:i:s');
                $this->db->insert('rapor_pts_siswa', $row_data);
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Data ketidakhadiran, catatan wali kelas, dan titimangsa berhasil disimpan');
        redirect('guru/rapor_wali_kelas/' . $id_pembelajaran);
    }

    public function input_rapor_siswa_wali($id_pembelajaran, $id_siswa)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $id_pembelajaran = (int) $id_pembelajaran;
        $id_siswa = (int) $id_siswa;

        if (!$this->isWaliKelasOf($ptk->id_ptk, $id_pembelajaran) && !in_array((int)logged('role'), [1, 2])) {
            show_error('Anda tidak memiliki hak akses sebagai wali kelas pada rombel ini.', 403);
        }

        $pembelajaran = $this->getPembelajaranFullDetail($id_pembelajaran);
        $siswa = $this->db->get_where('siswa', ['id_siswa' => $id_siswa])->row();
        if (!$pembelajaran || !$siswa) {
            show_404();
        }

        $mapel_list = $this->getMapelPembelajaran($id_pembelajaran);

        $nilai_mapel = [];
        foreach ($mapel_list as $m) {
            $ns = $this->db->get_where('nilai_siswa', [
                'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                'id_siswa' => $id_siswa,
            ])->row();

            $capaian = $this->db->get_where('rapor_pts_capaian', [
                'id_pembelajaran' => $id_pembelajaran,
                'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                'id_siswa' => $id_siswa,
            ])->row();

            $setting_mapel = $this->getSetting((int) $m->id_pembelajaran_mapel);
            $nilai_formatif = $ns ? $ns->nilai_harian : null;
            $nilai_psts = $ns ? $ns->nilai_psts : null;
            $nilai_akhir = $this->hitungNilaiAkhirPTSGuru($nilai_formatif, $nilai_psts, $setting_mapel);

            $rekomendasi = $this->generateCapaianNarasiGuru($m->nama_mapel, $nilai_akhir);

            $nilai_mapel[] = [
                'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                'nama_mapel' => $m->nama_mapel,
                'nama_guru'  => $m->nama_ptk,
                'formatif'   => $nilai_formatif,
                'psts'       => $nilai_psts,
                'nilai_akhir'=> $nilai_akhir,
                'capaian_kompetensi' => $capaian ? $capaian->capaian_kompetensi : '',
                'rekomendasi_capaian' => $rekomendasi,
            ];
        }

        $catatan_siswa = $this->db->get_where('rapor_pts_siswa', [
            'id_pembelajaran' => $id_pembelajaran,
            'id_siswa' => $id_siswa,
        ])->row();

        $this->setPage('Portal Guru', 'Edit Rapor Siswa', 'guru/input_rapor_siswa_wali/' . $id_pembelajaran . '/' . $id_siswa, 'solar:pen-bold');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['pembelajaran'] = $pembelajaran;
        $this->page_data['siswa'] = $siswa;
        $this->page_data['mapel_list'] = $mapel_list;
        $this->page_data['nilai_mapel'] = $nilai_mapel;
        $this->page_data['catatan_siswa'] = $catatan_siswa;

        $this->load->view('guru/input_rapor_siswa_wali', $this->page_data);
    }

    public function simpan_rapor_siswa_wali($id_pembelajaran, $id_siswa)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $id_pembelajaran = (int) $id_pembelajaran;
        $id_siswa = (int) $id_siswa;

        if (!$this->isWaliKelasOf($ptk->id_ptk, $id_pembelajaran) && !in_array((int)logged('role'), [1, 2])) {
            show_error('Akses ditolak.', 403);
        }

        // 1. Simpan Ketidakhadiran & Catatan Wali
        $sakit = (int) $this->input->post('sakit');
        $izin  = (int) $this->input->post('izin');
        $alpa  = (int) $this->input->post('alpa');
        $catatan = trim((string) $this->input->post('catatan_wali'));

        $data_siswa = [
            'id_pembelajaran' => $id_pembelajaran,
            'id_siswa' => $id_siswa,
            'sakit' => $sakit,
            'izin' => $izin,
            'alpa' => $alpa,
            'catatan_wali_kelas' => $catatan,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $exist = $this->db->get_where('rapor_pts_siswa', [
            'id_pembelajaran' => $id_pembelajaran,
            'id_siswa' => $id_siswa,
        ])->row();
        if ($exist) {
            $this->db->where('id_rapor_siswa', $exist->id_rapor_siswa)->update('rapor_pts_siswa', $data_siswa);
        } else {
            $data_siswa['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('rapor_pts_siswa', $data_siswa);
        }

        // 2. Simpan Capaian Kompetensi Mapel jika diisi
        $capaian_post = $this->input->post('capaian');
        if (is_array($capaian_post)) {
            foreach ($capaian_post as $id_pm => $deskripsi) {
                $id_pm = (int) $id_pm;
                $deskripsi = trim((string) $deskripsi);

                $data_cap = [
                    'id_pembelajaran' => $id_pembelajaran,
                    'id_pembelajaran_mapel' => $id_pm,
                    'id_siswa' => $id_siswa,
                    'capaian_kompetensi' => $deskripsi,
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $exist_cap = $this->db->get_where('rapor_pts_capaian', [
                    'id_pembelajaran' => $id_pembelajaran,
                    'id_pembelajaran_mapel' => $id_pm,
                    'id_siswa' => $id_siswa,
                ])->row();
                if ($exist_cap) {
                    $this->db->where('id_rapor_capaian', $exist_cap->id_rapor_capaian)->update('rapor_pts_capaian', $data_cap);
                } else {
                    $data_cap['created_at'] = date('Y-m-d H:i:s');
                    $this->db->insert('rapor_pts_capaian', $data_cap);
                }
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Data rapor siswa berhasil disimpan');
        redirect('guru/rapor_wali_kelas/' . $id_pembelajaran);
    }

    public function cetak_rapor_pts($id_pembelajaran, $id_siswa = 'all')
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $id_pembelajaran = (int) $id_pembelajaran;
        if (!$this->isWaliKelasOf($ptk->id_ptk, $id_pembelajaran) && !in_array((int)logged('role'), [1, 2])) {
            show_error('Anda tidak memiliki hak akses untuk mencetak rapor rombel ini.', 403);
        }

        $pembelajaran = $this->getPembelajaranFullDetail($id_pembelajaran);
        if (!$pembelajaran) {
            show_404();
        }

        $kop_surat = $this->getKopSuratLembaga($pembelajaran->id_lembaga);
        $setting_rapor = $this->getSettingRaporPTS($id_pembelajaran, $pembelajaran->kabupaten);

        $wali_ptk = null;
        if (!empty($pembelajaran->id_ptk_wali)) {
            $wali_ptk = $this->db->get_where('ptk', ['id_ptk' => (int) $pembelajaran->id_ptk_wali])->row();
        }

        $kepsek_ptk = null;
        if (!empty($pembelajaran->id_ptk_kepsek)) {
            $kepsek_ptk = $this->db->get_where('ptk', ['id_ptk' => (int) $pembelajaran->id_ptk_kepsek])->row();
        }

        $fase = $this->getFaseKurikulum($pembelajaran->nama_tingkat, $pembelajaran->tingkat_angka);

        if (!empty($id_siswa) && $id_siswa !== 'all') {
            $sq = $this->db->select('s.*')
                ->from('siswa s')
                ->join('pembelajaran_siswa ps', 'ps.peserta_didik_id = s.id_siswa')
                ->where('ps.id_pembelajaran', $id_pembelajaran)
                ->where('s.id_siswa', (int) $id_siswa)
                ->get();
            $siswa_query = ($sq && is_object($sq)) ? $sq->result() : [];
        } else {
            $sq = $this->db->select('s.*')
                ->from('siswa s')
                ->join('pembelajaran_siswa ps', 'ps.peserta_didik_id = s.id_siswa')
                ->where('ps.id_pembelajaran', $id_pembelajaran)
                ->order_by('s.nama_siswa', 'ASC')
                ->get();
            $siswa_query = ($sq && is_object($sq)) ? $sq->result() : [];
        }

        if (empty($siswa_query)) {
            show_404();
        }

        $mapel_list = $this->getMapelPembelajaran($id_pembelajaran);

        $rapor_data = [];
        foreach ($siswa_query as $s) {
            $siswa_id = (int) $s->id_siswa;

            $mapel_scores = [];
            foreach ($mapel_list as $m) {
                $ns = $this->db->get_where('nilai_siswa', [
                    'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                    'id_siswa' => $siswa_id,
                ])->row();

                $cap = $this->db->get_where('rapor_pts_capaian', [
                    'id_pembelajaran' => $id_pembelajaran,
                    'id_pembelajaran_mapel' => (int) $m->id_pembelajaran_mapel,
                    'id_siswa' => $siswa_id,
                ])->row();

                $setting_mapel = $this->getSetting((int) $m->id_pembelajaran_mapel);
                $formatif = $ns ? $ns->nilai_harian : null;
                $psts = $ns ? $ns->nilai_psts : null;
                $nilai_akhir = $this->hitungNilaiAkhirPTSGuru($formatif, $psts, $setting_mapel);

                $deskripsi = ($cap && !empty($cap->capaian_kompetensi)) 
                    ? $cap->capaian_kompetensi 
                    : $this->generateCapaianNarasiGuru($m->nama_mapel, $nilai_akhir);

                $mapel_scores[] = [
                    'nama_mapel' => $m->nama_mapel,
                    'formatif' => ($formatif !== null) ? round((float)$formatif) : '-',
                    'psts' => ($psts !== null) ? round((float)$psts) : '-',
                    'nilai_akhir' => ($nilai_akhir !== null) ? round((float)$nilai_akhir) : '-',
                    'capaian_kompetensi' => $deskripsi,
                ];
            }

            // 2. Ekstrakurikuler Siswa (Tabel B) - Hanya yang terdaftar sebagai anggota ekskul
            $ekskul = [];
            if ($this->db->table_exists('ekstrakurikuler_siswa') && $this->db->table_exists('ekstrakurikuler')) {
                $ekskul_query = $this->db->select('e.nama_ekskul, es.nilai, es.catatan')
                    ->from('ekstrakurikuler_siswa es')
                    ->join('ekstrakurikuler e', 'e.id_ekskul = es.id_ekskul')
                    ->where('es.id_siswa', $siswa_id);
                if (!empty($pembelajaran->id_tahun_pelajaran)) {
                    $ekskul_query->group_start()
                        ->where('e.id_tahun_pelajaran', (int) $pembelajaran->id_tahun_pelajaran)
                        ->or_where('e.id_tahun_pelajaran IS NULL', null, false)
                        ->or_where('e.id_tahun_pelajaran', 0)
                        ->group_end();
                }
                $ekskul = $ekskul_query->get()->result();
            }

            $catatan_row = $this->db->get_where('rapor_pts_siswa', [
                'id_pembelajaran' => $id_pembelajaran,
                'id_siswa' => $siswa_id,
            ])->row();

            $absensi = [
                'sakit' => $catatan_row ? (int)$catatan_row->sakit : 0,
                'izin'  => $catatan_row ? (int)$catatan_row->izin : 0,
                'alpa'  => $catatan_row ? (int)$catatan_row->alpa : 0,
            ];

            $catatan_wali = ($catatan_row && !empty($catatan_row->catatan_wali_kelas))
                ? $catatan_row->catatan_wali_kelas
                : 'Ananda menunjukkan semangat belajar dan adab yang baik dalam kegiatan pembelajaran tengah semester ini. Teruslah istiqamah dan tingkatkan prestasimu.';

            $rapor_data[] = [
                'siswa' => $s,
                'mapel_scores' => $mapel_scores,
                'ekskul' => $ekskul,
                'absensi' => $absensi,
                'catatan_wali' => $catatan_wali,
            ];
        }

        $nama_kepsek = $this->formatNamaGelar($kepsek_ptk);
        $niy_kepsek  = $this->formatNiy($kepsek_ptk);
        $nama_wali   = $this->formatNamaGelar($wali_ptk);
        $niy_wali    = $this->formatNiy($wali_ptk);

        $tgl_indo = $this->formatTanggalIndo($setting_rapor->tanggal_rapor);

        // Ambil data stempel lembaga & tanda tangan digital
        $lembaga_obj = !empty($pembelajaran->id_lembaga) ? $this->db->get_where('lembaga', ['id_lembaga' => (int)$pembelajaran->id_lembaga])->row() : null;

        $pakai_ttd = isset($_GET['pakai_ttd']) ? (int)$_GET['pakai_ttd'] : (isset($setting_rapor->pakai_ttd) ? (int)$setting_rapor->pakai_ttd : 1);
        $pakai_stempel = isset($_GET['pakai_stempel']) ? (int)$_GET['pakai_stempel'] : (isset($setting_rapor->pakai_stempel) ? (int)$setting_rapor->pakai_stempel : 1);

        $file_ttd_kepsek = (!empty($kepsek_ptk) && !empty($kepsek_ptk->ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $kepsek_ptk->ttd_digital)) ? $kepsek_ptk->ttd_digital : null;
        $file_ttd_wali = (!empty($wali_ptk) && !empty($wali_ptk->ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $wali_ptk->ttd_digital)) ? $wali_ptk->ttd_digital : null;
        $file_stempel = (!empty($lembaga_obj) && !empty($lembaga_obj->stempel) && file_exists(FCPATH . 'uploads/stempel/' . $lembaga_obj->stempel)) ? $lembaga_obj->stempel : null;

        $this->page_data['pembelajaran']  = $pembelajaran;
        $this->page_data['kop_surat']     = $kop_surat;
        $this->page_data['setting_rapor'] = $setting_rapor;
        $this->page_data['fase']          = $fase;
        $this->page_data['nama_kepsek']   = $nama_kepsek;
        $this->page_data['niy_kepsek']    = $niy_kepsek;
        $this->page_data['nama_wali']     = $nama_wali;
        $this->page_data['niy_wali']      = $niy_wali;
        $this->page_data['tanggal_rapor_indo'] = $tgl_indo;
        $this->page_data['rapor_data']    = $rapor_data;
        $this->page_data['is_batch']      = empty($id_siswa) || $id_siswa === 'all';
        $this->page_data['pakai_ttd']       = $pakai_ttd;
        $this->page_data['pakai_stempel']   = $pakai_stempel;
        $this->page_data['file_ttd_kepsek'] = $file_ttd_kepsek;
        $this->page_data['file_ttd_wali']   = $file_ttd_wali;
        $this->page_data['file_stempel']    = $file_stempel;

        $this->load->view('nilai_siswa/cetak_rapor_pts', $this->page_data);
    }

    // ==========================================
    // HELPER WALI KELAS RAPOR
    // ==========================================

    private function isWaliKelasOf($id_ptk, $id_pembelajaran)
    {
        $pem = $this->db->get_where('pembelajaran', [
            'id_pembelajaran' => (int) $id_pembelajaran,
            'id_ptk_wali' => (int) $id_ptk,
        ])->row();
        return $pem ? true : false;
    }

    private function getPembelajaranWaliList($id_ptk)
    {
        $this->db->select('p.id_pembelajaran, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, COUNT(DISTINCT ps.peserta_didik_id) AS jumlah_siswa');
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('pembelajaran_siswa ps', 'ps.id_pembelajaran = p.id_pembelajaran', 'left');
        $this->db->where('p.id_ptk_wali', (int) $id_ptk);
        $this->db->where('tp.status', 'Aktif');
        $this->db->group_by('p.id_pembelajaran');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $q = $this->db->get();
        return ($q && is_object($q)) ? $q->result() : [];
    }

    private function getPembelajaranFullDetail($id_pembelajaran)
    {
        $this->db->select('p.*, l.nama_lembaga, l.nama_lembaga_singkat, l.id_ptk_kepsek, l.kabupaten, l.alamat AS alamat_lembaga, l.telepon AS telepon_lembaga, l.email AS email_lembaga, l.logo AS logo_lembaga, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, w.nama_ptk AS nama_wali_kelas, w.niy AS niy_wali_kelas');
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left');
        $this->db->where('p.id_pembelajaran', (int) $id_pembelajaran);
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->row() : null;
    }

    private function getMapelPembelajaran($id_pembelajaran, $only_pts = true)
    {
        $this->db->select('pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.id_mapel, pm.jumlah_jam, m.nama_mapel, m.mapel_singkat, m.urutan, ptk.nama_ptk, COALESCE(pm.cetak_rapor_pts, 1) as pm_cetak_rapor_pts, COALESCE(m.cetak_rapor_pts, 1) as m_cetak_rapor_pts');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->where('pm.id_pembelajaran', (int) $id_pembelajaran);
        if ($only_pts) {
            $this->db->where('COALESCE(pm.cetak_rapor_pts, 1) =', 1);
            $this->db->where('COALESCE(m.cetak_rapor_pts, 1) =', 1);
        }
        $this->db->order_by('m.urutan', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        $query = $this->db->get();
        return ($query && is_object($query)) ? $query->result() : [];
    }

    private function getSettingRaporPTS($id_pembelajaran, $default_kota = 'Ciamis')
    {
        $row = $this->db->get_where('rapor_pts_setting', ['id_pembelajaran' => (int) $id_pembelajaran])->row();
        if ($row) {
            if (!isset($row->pakai_ttd)) {
                $row->pakai_ttd = 1;
            }
            if (!isset($row->pakai_stempel)) {
                $row->pakai_stempel = 1;
            }
            return $row;
        }

        $clean_kota = trim((string) preg_replace('/^(KAB\.|KABUPATEN|KOTA)\s+/i', '', (string)$default_kota));
        if (empty($clean_kota)) {
            $clean_kota = 'Ciamis';
        }

        $def = (object) [
            'id_rapor_setting' => 0,
            'id_pembelajaran' => (int) $id_pembelajaran,
            'tempat_terbit' => ucwords(strtolower($clean_kota)),
            'tanggal_rapor' => date('Y-m-d'),
            'pakai_ttd' => 1,
            'pakai_stempel' => 1,
        ];
        return $def;
    }

    private function getKopSuratLembaga($id_lembaga)
    {
        $lembaga = $this->db->get_where('lembaga', ['id_lembaga' => (int) $id_lembaga])->row();
        $kop = null;
        if ($lembaga) {
            $singkat = strtoupper(trim((string)($lembaga->nama_lembaga_singkat ?? '')));
            $nama    = strtoupper(trim((string)($lembaga->nama_lembaga ?? '')));

            if (strpos($singkat, 'SMP') !== false || strpos($nama, 'SMP') !== false) {
                $kop = $this->db->where("nama_kop LIKE '%SMP%' OR nama_lembaga LIKE '%SMP%'")->get('surat_kop')->row();
            } elseif (strpos($singkat, 'SMA') !== false || strpos($nama, 'SMA') !== false) {
                $kop = $this->db->where("nama_kop LIKE '%SMA%' OR nama_lembaga LIKE '%SMA%'")->get('surat_kop')->row();
            } elseif (strpos($singkat, 'PPMK') !== false || strpos($nama, 'PESANTREN') !== false || strpos($nama, 'PONDOK') !== false) {
                $kop = $this->db->where("nama_kop LIKE '%PESANTREN%' OR nama_lembaga LIKE '%PESANTREN%' OR nama_kop LIKE '%PONDOK%'")->get('surat_kop')->row();
            } else {
                $kop = $this->db->where("nama_kop LIKE '%YAYASAN%' OR nama_lembaga LIKE '%YAYASAN%'")->get('surat_kop')->row();
            }
        }
        if (!$kop) {
            $kop = $this->db->order_by('id_kop_surat', 'ASC')->get('surat_kop')->row();
        }
        return $kop;
    }

    private function formatNamaGelar($ptk)
    {
        if (!$ptk) return '________________________';
        $raw_nama = trim((string)($ptk->nama_ptk ?? ''));
        $gd = trim((string)($ptk->gelar_depan ?? ''));
        $gb = trim((string)($ptk->gelar_belakang ?? ''));

        if ($gd === '0' || $gd === '-') $gd = '';
        if ($gb === '0' || $gb === '-') $gb = '';

        $nama_only = $raw_nama;
        $extra_gb = '';
        if (strpos($raw_nama, ',') !== false) {
            $parts = explode(',', $raw_nama, 2);
            $nama_only = trim($parts[0]);
            $extra_gb = trim($parts[1]);
        }

        // Nama PTK dikapitalkan (hanya namanya saja, tidak dengan gelarnya)
        $nama_kapital = mb_strtoupper($nama_only, 'UTF-8');

        $res = !empty($gd) ? ($gd . ' ' . $nama_kapital) : $nama_kapital;

        $all_gb = [];
        if (!empty($extra_gb)) {
            $all_gb[] = $extra_gb;
        }
        if (!empty($gb)) {
            $all_gb[] = $gb;
        }

        if (!empty($all_gb)) {
            $res .= ', ' . implode(', ', $all_gb);
        }

        return $res;
    }

    private function formatNiy($ptk)
    {
        if (!$ptk) return '-';
        $niy = trim((string)($ptk->niy ?? ''));
        if (!empty($niy) && $niy !== '-' && $niy !== '0') {
            return $niy;
        }
        $nuptk = trim((string)($ptk->nuptk ?? ''));
        if (!empty($nuptk) && $nuptk !== '-' && $nuptk !== '0') {
            return $nuptk;
        }
        return '-';
    }

    private function formatTanggalIndo($tanggal)
    {
        if (empty($tanggal) || $tanggal === '0000-00-00') {
            $tanggal = date('Y-m-d');
        }
        $bulan_indo = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $time = strtotime($tanggal);
        if (!$time) {
            return date('d/m/Y');
        }
        $d = date('j', $time);
        $m = (int) date('n', $time);
        $y = date('Y', $time);

        return $d . ' ' . (isset($bulan_indo[$m]) ? $bulan_indo[$m] : date('F', $time)) . ' ' . $y;
    }

    private function getFaseKurikulum($nama_tingkat, $tingkat_angka)
    {
        $tingkat = (int) preg_replace('/[^0-9]/', '', (string)$tingkat_angka);
        if ($tingkat === 0) {
            $tingkat = (int) preg_replace('/[^0-9]/', '', (string)$nama_tingkat);
        }

        if ($tingkat >= 1 && $tingkat <= 2) return 'Fase A';
        if ($tingkat >= 3 && $tingkat <= 4) return 'Fase B';
        if ($tingkat >= 5 && $tingkat <= 6) return 'Fase C';
        if ($tingkat >= 7 && $tingkat <= 9) return 'Fase D';
        if ($tingkat == 10) return 'Fase E';
        if ($tingkat >= 11 && $tingkat <= 12) return 'Fase F';

        $str = strtoupper((string)$nama_tingkat);
        if (strpos($str, 'VII') !== false || strpos($str, 'VIII') !== false || strpos($str, 'IX') !== false || strpos($str, 'SMP') !== false) {
            return 'Fase D';
        }
        if (strpos($str, 'X') !== false && strpos($str, 'XI') === false && strpos($str, 'XII') === false) {
            return 'Fase E';
        }
        if (strpos($str, 'XI') !== false || strpos($str, 'XII') !== false || strpos($str, 'SMA') !== false) {
            return 'Fase F';
        }

        return 'Fase D';
    }

    private function hitungNilaiAkhirPTSGuru($nilai_harian, $nilai_psts, $setting)
    {
        if ($nilai_harian === null && $nilai_psts === null) {
            return null;
        }
        if ($nilai_harian !== null && $nilai_psts === null) {
            return round((float)$nilai_harian);
        }
        if ($nilai_harian === null && $nilai_psts !== null) {
            return round((float)$nilai_psts);
        }

        $persen_h = $setting ? (float)$setting->persen_harian : 40;
        $persen_p = $setting ? (float)$setting->persen_psts : 30;
        $total_persen = $persen_h + $persen_p;

        if ($total_persen > 0) {
            $bobot = (((float)$nilai_harian * $persen_h) + ((float)$nilai_psts * $persen_p)) / $total_persen;
            return round($bobot);
        }

        return round(((float)$nilai_harian + (float)$nilai_psts) / 2);
    }

    private function generateCapaianNarasiGuru($nama_mapel, $nilai_akhir)
    {
        if ($nilai_akhir === null || $nilai_akhir === '' || $nilai_akhir === '-') {
            return 'Mengikuti kegiatan pembelajaran ' . $nama_mapel . ' dengan cukup baik.';
        }
        $na = (float)$nilai_akhir;
        if ($na >= 85) {
            return 'Sangat baik dalam penguasaan seluruh materi pembelajaran ' . $nama_mapel . ' dan menunjukkan pemahaman konsep yang mendalam.';
        } elseif ($na >= 75) {
            return 'Mampu memahami materi pembelajaran ' . $nama_mapel . ' dengan baik, perlu sedikit penguatan pada latihan terapan.';
        } elseif ($na >= 65) {
            return 'Cukup menguasai materi pokok pembelajaran ' . $nama_mapel . ', disarankan meningkatkan frekuensi latihan mandiri.';
        } else {
            return 'Perlu bimbingan dan pendampingan berkelanjutan dalam menguasai konsep dasar materi ' . $nama_mapel . '.';
        }
    }

    public function profil()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $id_ptk = $ptk->id_ptk;
        $row = $this->db->get_where('ptk', ['id_ptk' => $id_ptk])->row();
        if ($row && (empty($row->nomor_rekening) || empty($row->nama_bank)) && $this->db->table_exists('gaji_ptk_setting')) {
            $gaji_setting = $this->db->get_where('gaji_ptk_setting', ['id_ptk' => $id_ptk])->row();
            if ($gaji_setting) {
                if (empty($row->nomor_rekening)) $row->nomor_rekening = $gaji_setting->nomor_rekening;
                if (empty($row->nama_bank)) $row->nama_bank = $gaji_setting->nama_bank;
                if (empty($row->atas_nama)) $row->atas_nama = $gaji_setting->atas_nama;
            }
        }

        $this->setPage('Portal Guru', 'Profil Saya', 'guru/profil', 'solar:user-circle-linear');
        $this->page_data['ptk'] = $ptk;
        $this->page_data['row'] = $row;

        $this->db->order_by('tahun_lulus', 'DESC');
        $this->db->order_by('tanggal_lulus', 'DESC');
        $this->page_data['riwayat_pendidikan'] = $this->db->get_where('ptk_riwayat_pendidikan', ['id_ptk' => $id_ptk])->result();

        $this->db->select('ptk_dokumen_pribadi.*, master_jenis_dokumen_ptk.nama_jenis_dokumen');
        $this->db->from('ptk_dokumen_pribadi');
        $this->db->join('master_jenis_dokumen_ptk', 'master_jenis_dokumen_ptk.id_jenis_dokumen = ptk_dokumen_pribadi.id_jenis_dokumen', 'left');
        $this->db->where('ptk_dokumen_pribadi.id_ptk', $id_ptk);
        $this->db->order_by('master_jenis_dokumen_ptk.nama_jenis_dokumen', 'ASC');
        $this->page_data['dokumen_pribadi'] = $this->db->get()->result();

        $this->db->order_by('nama_jenis_dokumen', 'ASC');
        $this->page_data['jenis_dokumen'] = $this->db->get_where('master_jenis_dokumen_ptk', ['status' => 'Aktif'])->result();
        $this->page_data['provinsi'] = $this->db->get('reg_provinsi')->result();

        $this->load->model('kepanitiaan_model');
        $this->page_data['tugas_tambahan_riwayat'] = $this->kepanitiaan_model->get_riwayat_tugas_ptk($id_ptk);

        $this->load->view('guru/profil', $this->page_data);
    }

    public function update_profil()
    {
        postAllowed();

        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $data = [
            'nama_ptk' => post('nama_ptk'),
            'gelar_depan' => post('gelar_depan'),
            'gelar_belakang' => post('gelar_belakang'),
            'jenis_kelamin' => post('jenis_kelamin'),
            'tempat_lahir' => post('tempat_lahir'),
            'tanggal_lahir' => post('tanggal_lahir'),
            'agama' => post('agama'),
            'status_perkawinan' => post('status_perkawinan'),
            'nama_ibu_kandung' => post('nama_ibu_kandung'),
            'nik' => post('nik'),
            'niy' => post('niy'),
            'nuptk' => post('nuptk'),
            'no_sk_pengangkatan' => post('no_sk_pengangkatan'),
            'tgl_sk_pengangkatan' => post('tgl_sk_pengangkatan') ?: null,
            'email' => post('email'),
            'telepon' => post('telepon'),
            'status_pegawai' => post('status_pegawai'),
            'penugasan' => post('penugasan'),
            'alamat' => post('alamat'),
            'rt' => post('rt'),
            'rw' => post('rw'),
            'provinsi' => $this->wilayahName('reg_provinsi', 'id_prov', post('provinsi'), post('provinsi')),
            'kabupaten' => $this->wilayahName('reg_kabupaten', 'id_kab', post('kabupaten'), post('kabupaten')),
            'kecamatan' => $this->wilayahName('reg_kecamatan', 'id_kec', post('kecamatan'), post('kecamatan')),
            'kelurahan_desa' => $this->wilayahName('reg_kelurahan', 'id_kel', post('kelurahan_desa'), post('kelurahan_desa')),
            'status_keaktifan' => $ptk->status_keaktifan,
        ];

        $rekening_data = [
            'nama_bank'      => post('nama_bank') !== null ? trim((string) post('nama_bank')) : null,
            'nomor_rekening' => post('nomor_rekening') !== null ? trim((string) post('nomor_rekening')) : null,
            'atas_nama'      => post('atas_nama') !== null ? trim((string) post('atas_nama')) : null,
        ];

        $ptk_fields = $this->db->list_fields('ptk');
        if (in_array('nama_bank', $ptk_fields)) $data['nama_bank'] = $rekening_data['nama_bank'];
        if (in_array('nomor_rekening', $ptk_fields)) $data['nomor_rekening'] = $rekening_data['nomor_rekening'];
        if (in_array('atas_nama', $ptk_fields)) $data['atas_nama'] = $rekening_data['atas_nama'];

        $password = post('password');
        if ($password) {
            $data['password'] = hash('sha256', $password);
        }

        $this->db->where('id_ptk', $ptk->id_ptk);
        $this->db->update('ptk', $data);

        // Sinkronkan ke tabel gaji_ptk_setting jika ada
        if ($this->db->table_exists('gaji_ptk_setting')) {
            $gaji_setting = $this->db->get_where('gaji_ptk_setting', ['id_ptk' => $ptk->id_ptk])->row();
            if ($gaji_setting) {
                $this->db->where('id_ptk', $ptk->id_ptk)->update('gaji_ptk_setting', $rekening_data);
            } else if (!empty($rekening_data['nomor_rekening']) || !empty($rekening_data['nama_bank']) || !empty($rekening_data['atas_nama'])) {
                $rekening_data['id_ptk'] = $ptk->id_ptk;
                $this->db->insert('gaji_ptk_setting', $rekening_data);
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Profil PTK berhasil diperbarui');
        redirect('guru/profil');
    }

    public function getKabupaten()
    {
        $id_prov = $this->input->post('id');
        echo json_encode($this->db->get_where('reg_kabupaten', ['id_prov' => $id_prov])->result());
    }

    public function getKecamatan()
    {
        $id_kab = $this->input->post('id');
        echo json_encode($this->db->get_where('reg_kecamatan', ['id_kab' => $id_kab])->result());
    }

    public function getKelurahan()
    {
        $id_kec = $this->input->post('id');
        echo json_encode($this->db->get_where('reg_kelurahan', ['id_kec' => $id_kec])->result());
    }

    private function setPage($title, $subtitle, $subtitleUrl, $icon)
    {
        $this->page_data['page']->title = $title;
        $this->page_data['page']->titleUrl = 'guru';
        $this->page_data['page']->subtitle = $subtitle;
        $this->page_data['page']->subtitleUrl = $subtitleUrl;
        $this->page_data['page']->icon = $icon;
    }

    private function notLinked()
    {
        $this->setPage('Portal Guru', 'Akun Belum Terhubung', 'guru', 'solar:user-cross-linear');
        $this->load->view('guru/not_linked', $this->page_data);
    }

    private function currentPtk()
    {
        $user_id = (int) logged('id');
        $user = $this->db->get_where('users', ['id' => $user_id])->row();
        if (!$user) {
            return null;
        }

        if (!empty($user->id_ptk)) {
            $ptk = $this->db->get_where('ptk', ['id_ptk' => (int) $user->id_ptk])->row();
            if ($ptk) {
                return $ptk;
            }
        }

        $ptk = null;
        if (!empty($user->email)) {
            $this->db->where('LOWER(email)', strtolower($user->email));
            $ptk = $this->db->get('ptk')->row();
        }

        if (!$ptk && !empty($user->name)) {
            $this->db->where('LOWER(nama_ptk)', strtolower($user->name));
            $ptk = $this->db->get('ptk')->row();
        }

        if ($ptk) {
            $this->db->where('id', $user_id);
            $this->db->update('users', ['id_ptk' => $ptk->id_ptk]);
        }

        return $ptk;
    }

    private function getPembelajaranMapel($id_ptk)
    {
        $this->db->select('pm.id_pembelajaran_mapel, pm.id_pembelajaran, pm.jumlah_jam, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, m.nama_mapel, m.mapel_singkat, COUNT(DISTINCT ps.peserta_didik_id) AS jumlah_siswa');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->join('pembelajaran_siswa ps', 'ps.id_pembelajaran = p.id_pembelajaran', 'left');
        $this->db->where('pm.id_ptk', (int) $id_ptk);
        $this->db->group_by('pm.id_pembelajaran_mapel');
        $this->db->order_by('tp.status', 'ASC');
        $this->db->order_by('CAST(t.tingkat_angka AS UNSIGNED)', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        return $this->db->get()->result();
    }

    private function getSiswaGuru($id_ptk)
    {
        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd, s.jenis_kelamin, s.rombel, s.status_keaktifan, GROUP_CONCAT(DISTINCT m.mapel_singkat ORDER BY m.nama_mapel SEPARATOR ", ") AS mapel');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('pembelajaran_siswa ps', 'ps.id_pembelajaran = p.id_pembelajaran');
        $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->where('pm.id_ptk', (int) $id_ptk);
        $this->db->group_by('s.id_siswa');
        $this->db->order_by('s.nama_siswa', 'ASC');
        return $this->db->get()->result();
    }

    private function getJadwalSettings($id_pembelajaran)
    {
        $rows = $this->db->get_where('jadwal_pelajaran_pengaturan', ['id_pembelajaran' => $id_pembelajaran])->result();
        $settings = [];
        $hari_list = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        foreach ($hari_list as $hari) {
            $settings[$hari] = [
                'aktif' => false,
                'jumlah_jp' => $hari === 'Jumat' ? 6 : 8,
            ];
        }

        foreach ($rows as $row) {
            $settings[$row->hari] = [
                'aktif' => true,
                'jumlah_jp' => (int) $row->jumlah_jp,
            ];
        }

        if (empty($rows)) {
            foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hari) {
                $settings[$hari]['aktif'] = true;
            }
        }

        return $settings;
    }

    private function getJadwalGuru($id_ptk)
    {
        if (!$this->db->table_exists('jadwal_pelajaran_item')) {
            return [];
        }

        $active_header_id = 0;
        if ($this->db->table_exists('jadwal_pelajaran_header')) {
            $h_row = $this->db->get_where('jadwal_pelajaran_header', ['status' => 'Aktif'])->row();
            if ($h_row) {
                $active_header_id = (int)$h_row->id_jadwal_header;
            }
        }

        $this->db->select('j.id_pembelajaran, j.hari, j.slot_ke, l.nama_lembaga, t.nama_tingkat, r.nama_rombel, m.nama_mapel, m.mapel_singkat');
        $this->db->from('jadwal_pelajaran_item j');
        $this->db->join('pembelajaran_mapel pm', 'pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = j.id_pembelajaran');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('mapel m', 'm.id_mapel = j.id_mapel');
        $this->db->where('pm.id_ptk', (int) $id_ptk);
        $this->db->where('tp.status', 'Aktif');

        if ($active_header_id > 0) {
            $this->db->where('j.id_jadwal_header', $active_header_id);
        }

        $this->db->group_by(['j.id_pembelajaran', 'j.hari', 'j.slot_ke', 'j.id_mapel']);
        $this->db->order_by('FIELD(j.hari, "Senin","Selasa","Rabu","Kamis","Jumat","Sabtu","Minggu")', '', false);
        $this->db->order_by('j.slot_ke', 'ASC');
        $rows = $this->db->get()->result();

        if (empty($rows)) {
            return [];
        }

        // Cache settings for each unique id_pembelajaran
        $pembelajaran_ids = array_unique(array_column($rows, 'id_pembelajaran'));
        $settings_cache = [];
        foreach ($pembelajaran_ids as $id_pem) {
            $settings_cache[$id_pem] = $this->getJadwalSettings($id_pem);
        }

        // Filter out items that are on disabled days
        $filtered = [];
        foreach ($rows as $row) {
            $pem_id = $row->id_pembelajaran;
            $hari = $row->hari;

            if (isset($settings_cache[$pem_id][$hari])) {
                $set = $settings_cache[$pem_id][$hari];
                if ($set['aktif'] !== false) {
                    $filtered[] = $row;
                }
            } else {
                $filtered[] = $row;
            }
        }

        return $filtered;
    }

    private function getNilaiMapel($id_ptk)
    {
        $select = 'pm.id_pembelajaran_mapel, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, r.nama_rombel, tp.tahun_pelajaran, tp.semester, m.nama_mapel, m.mapel_singkat,
            (
                SELECT COUNT(DISTINCT ps1.peserta_didik_id)
                FROM pembelajaran_siswa ps1
                JOIN siswa s1 ON s1.id_siswa = ps1.peserta_didik_id
                LEFT JOIN kelas_jauh_siswa kjs1 ON kjs1.id_siswa = ps1.peserta_didik_id
                WHERE ps1.id_pembelajaran = pm.id_pembelajaran
                  AND s1.status_keaktifan = "Aktif"
                  AND kjs1.id_siswa IS NULL
            ) AS jumlah_siswa,
            (
                SELECT COUNT(DISTINCT ns1.id_siswa)
                FROM nilai_siswa ns1
                JOIN pembelajaran_siswa ps2 ON ps2.id_pembelajaran = pm.id_pembelajaran AND ps2.peserta_didik_id = ns1.id_siswa
                JOIN siswa s2 ON s2.id_siswa = ns1.id_siswa
                LEFT JOIN kelas_jauh_siswa kjs2 ON kjs2.id_siswa = ns1.id_siswa
                WHERE ns1.id_pembelajaran_mapel = pm.id_pembelajaran_mapel
                  AND s2.status_keaktifan = "Aktif"
                  AND kjs2.id_siswa IS NULL
                  AND (ns1.nilai_harian IS NOT NULL OR ns1.nilai_psts IS NOT NULL OR ns1.nilai_rapor IS NOT NULL)
            ) AS jumlah_dinilai,
            (
                SELECT COUNT(DISTINCT rpc.id_siswa)
                FROM rapor_pts_capaian rpc
                JOIN pembelajaran_siswa ps3 ON ps3.id_pembelajaran = pm.id_pembelajaran AND ps3.peserta_didik_id = rpc.id_siswa
                JOIN siswa s3 ON s3.id_siswa = rpc.id_siswa
                LEFT JOIN kelas_jauh_siswa kjs3 ON kjs3.id_siswa = rpc.id_siswa
                WHERE rpc.id_pembelajaran_mapel = pm.id_pembelajaran_mapel
                  AND s3.status_keaktifan = "Aktif"
                  AND kjs3.id_siswa IS NULL
                  AND rpc.capaian_kompetensi IS NOT NULL
                  AND TRIM(rpc.capaian_kompetensi) != ""
            ) AS jumlah_deskripsi_pts,
            COALESCE(pm.cetak_rapor_pts, 1) AS pm_cetak_rapor_pts,
            COALESCE(m.cetak_rapor_pts, 1) AS m_cetak_rapor_pts';
        $this->db->select($select, false);
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->where('pm.id_ptk', (int) $id_ptk);
        $this->db->where('tp.status', 'Aktif');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        return $this->db->get()->result();
    }

    private function getMapelGuruDetail($id_ptk, $id_pembelajaran_mapel)
    {
        $this->db->select('pm.*, l.nama_lembaga, t.nama_tingkat, r.nama_rombel, tp.tahun_pelajaran, tp.semester, m.nama_mapel, m.mapel_singkat');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel');
        $this->db->where('pm.id_ptk', (int) $id_ptk);
        $this->db->where('pm.id_pembelajaran_mapel', (int) $id_pembelajaran_mapel);
        return $this->db->get()->row();
    }

    private function getSiswaPembelajaran($id_pembelajaran)
    {
        $show_menginduk = ($this->input->get('show_menginduk') == '1');
        $menginduk_ids  = [];
        if (!$show_menginduk && $this->db->table_exists('kelas_jauh_siswa')) {
            $q_kj = $this->db->select('id_siswa')->get('kelas_jauh_siswa');
            if ($q_kj && $q_kj->num_rows() > 0) {
                $menginduk_ids = array_column($q_kj->result_array(), 'id_siswa');
            }
        }

        $this->db->select('s.id_siswa, s.nama_siswa, s.nisn, s.nipd');
        $this->db->from('pembelajaran_siswa ps');
        $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
        $this->db->where('ps.id_pembelajaran', (int) $id_pembelajaran);
        $this->db->where('s.status_keaktifan', 'Aktif');

        if (!empty($menginduk_ids)) {
            $this->db->where_not_in('s.id_siswa', $menginduk_ids);
        }

        $this->db->order_by('s.nama_siswa', 'ASC');
        return $this->db->get()->result();
    }

    private function getNilaiRows($id_pembelajaran_mapel)
    {
        $rows = $this->db->get_where('nilai_siswa', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->result();
        $nilai = [];
        foreach ($rows as $row) {
            $nilai[(int) $row->id_siswa] = $row;
        }
        return $nilai;
    }

    private function getSetting($id_pembelajaran_mapel)
    {
        $row = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => (int) $id_pembelajaran_mapel])->row();
        if ($row) {
            return $row;
        }

        $row = $this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => 0])->row();
        if ($row) {
            return $row;
        }

        return (object) ['persen_harian' => 40, 'persen_psts' => 30, 'persen_psas' => 30];
    }

    private function normalizeNilai($value)
    {
        if ($value === null || $value === '') {
            return 0;
        }
        $value = (float) str_replace(',', '.', (string) $value);
        return min(100, max(0, $value));
    }

    private function hitungRapor($harian, $psts, $psas, $setting)
    {
        $harian = $harian !== null && $harian !== '' ? (float) $harian : 0;
        $psts   = $psts !== null && $psts !== '' ? (float) $psts : 0;
        $psas   = $psas !== null && $psas !== '' ? (float) $psas : 0;

        $total = ($harian * (float) $setting->persen_harian) / 100
               + ($psts * (float) $setting->persen_psts) / 100
               + ($psas * (float) $setting->persen_psas) / 100;

        return round($total, 2);
    }

    private function isSiswaInPembelajaran($id_pembelajaran, $id_siswa)
    {
        return $this->db->get_where('pembelajaran_siswa', [
            'id_pembelajaran' => (int) $id_pembelajaran,
            'peserta_didik_id' => (string) $id_siswa,
        ])->row() ? true : false;
    }

    private function wilayahName($table, $pk, $value, $fallback)
    {
        if ($value !== false && is_numeric($value)) {
            $row = $this->db->get_where($table, [$pk => $value])->row();
            return $row ? $row->nama : $fallback;
        }
        return $fallback;
    }

    private function ensureUsersPtkColumn()
    {
        $this->load->dbforge();
        if (!$this->db->field_exists('id_ptk', 'users')) {
            $this->dbforge->add_column('users', [
                'id_ptk' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'role'],
            ]);
        }
    }

    private function ensureNilaiTables()
    {
        $this->load->dbforge();
        if (!$this->db->table_exists('nilai_siswa_pengaturan')) {
            $this->dbforge->add_field([
                'id_pengaturan_nilai' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran_mapel' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'persen_harian' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 40],
                'persen_psts' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 30],
                'persen_psas' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 30],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_pengaturan_nilai', true);
            $this->dbforge->create_table('nilai_siswa_pengaturan', true);
        }

        if (!$this->db->field_exists('labels_tugas', 'nilai_siswa_pengaturan')) {
            $this->dbforge->add_column('nilai_siswa_pengaturan', [
                'labels_tugas' => ['type' => 'TEXT', 'null' => true],
                'labels_uh' => ['type' => 'TEXT', 'null' => true],
            ]);
        }

        if (!$this->db->get_where('nilai_siswa_pengaturan', ['id_pembelajaran_mapel' => 0])->row()) {
            $this->db->insert('nilai_siswa_pengaturan', [
                'id_pembelajaran_mapel' => 0,
                'persen_harian' => 40,
                'persen_psts' => 30,
                'persen_psas' => 30,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if (!$this->db->table_exists('nilai_siswa')) {
            $this->dbforge->add_field([
                'id_nilai_siswa' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran_mapel' => ['type' => 'INT', 'constraint' => 11],
                'id_siswa' => ['type' => 'INT', 'constraint' => 11],
                'nilai_harian' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'nilai_psts' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'nilai_psas' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'nilai_rapor' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_nilai_siswa', true);
            $this->dbforge->create_table('nilai_siswa', true);
        }

        if (!$this->db->field_exists('extra_tugas', 'nilai_siswa')) {
            $this->dbforge->add_column('nilai_siswa', [
                'extra_tugas' => ['type' => 'TEXT', 'null' => true],
                'extra_uh' => ['type' => 'TEXT', 'null' => true],
            ]);
        }
    }

    public function unduh_berkas($id_pembelajaran_mapel, $jenis)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $fields = [
            'prota' => 'file_prota',
            'cp_atp' => 'file_cp_atp',
            'kktp' => 'file_kktp',
            'promes' => 'file_promes',
            'kisi_sts' => 'file_kisi_sts',
            'soal_sts' => 'file_soal_sts',
            'kisi_sas' => 'file_kisi_sas',
            'soal_sas' => 'file_soal_sas',
            'remedial' => 'file_remedial',
            'cp' => 'file_cp', 'tp' => 'file_tp', 'atp' => 'file_atp', 'modul_ajar' => 'file_modul_ajar'
        ];

        if (!isset($fields[$jenis])) {
            show_404();
        }

        $field_name = $fields[$jenis];
        $semester_target = $this->input->get('semester_target');
        if (!empty($semester_target)) {
            $perangkat = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, $semester_target);
        } else {
            $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        }
        if (!$perangkat || empty($perangkat->$field_name)) {
            show_404();
        }

        $filename = $perangkat->$field_name;
        $key_drive = $jenis . '_drive_file_id';
        $drive_file_id = !empty($perangkat->$key_drive) ? $perangkat->$key_drive : null;

        if (!empty($drive_file_id)) {
            $is_xlsx = (strpos($filename, '.xlsx') !== false || strpos($filename, '.xls') !== false);
            $is_docx = (strpos($filename, '.docx') !== false || strpos($filename, '.doc') !== false);
            if ($is_xlsx) {
                $download_url = "https://docs.google.com/spreadsheets/d/{$drive_file_id}/export?format=xlsx";
            } elseif ($is_docx) {
                $download_url = "https://docs.google.com/document/d/{$drive_file_id}/export?format=docx";
            } else {
                $download_url = "https://drive.google.com/uc?export=download&id={$drive_file_id}";
            }
            redirect($download_url);
            return;
        }

        // Fallback to local
        $local_path = './uploads/perangkat_pembelajaran/' . $filename;
        $this->load->helper('download');
        if (is_file($local_path)) {
            force_download($local_path, NULL);
        } else {
            show_404();
        }
    }

    public function generate_rangkuman_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
            return;
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        $has_cp   = ($perangkat && (!empty($perangkat->file_cp) || !empty($perangkat->file_cp_atp)));
        $has_atp  = ($perangkat && (!empty($perangkat->file_atp) || !empty($perangkat->file_cp_atp)));
        $has_kktp = ($perangkat && !empty($perangkat->file_kktp));

        if (!$has_cp || !$has_atp || !$has_kktp) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Generate Rangkuman Pembelajaran ditolak: Anda harus menyelesaikan (mengunggah atau meng-generate via AI) ketiga berkas: Capaian Pembelajaran (CP), Alur Tujuan Pembelajaran (ATP), dan Kriteria Ketercapaian (KKTP) terlebih dahulu.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '#tab-rangkuman');
            return;
        }

        $cp_text   = $this->perangkat_model->getCpTextByMapel($id_pembelajaran_mapel);
        $atp_text  = $this->perangkat_model->getAtpTextByMapel($id_pembelajaran_mapel);
        $kktp_text = $this->perangkat_model->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'kktp');

        $this->load->library('GoogleAI_Helper');
        $res = $this->googleai_helper->generateRangkumanPembelajaran(
            $item->nama_mapel,
            $item->nama_tingkat,
            $item->semester,
            $item->kurikulum ?: 'Kurikulum Merdeka',
            $cp_text,
            $atp_text,
            $kktp_text
        );

        if (isset($res['error'])) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyusun rangkuman pembelajaran: ' . $res['error']);
        } else {
            $this->perangkat_model->saveRangkumanAi($id_pembelajaran_mapel, $res['html']);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Rangkuman pembelajaran berhasil disusun oleh AI dalam bahasa sederhana yang mudah dimengerti!');
        }

        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '#tab-rangkuman');
    }

    public function generate_berkas_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Generate AI'));
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
            return;
        }

        $field = post('field');
        $valid_fields = [
            'file_prota' => ['name' => 'Program Tahunan (Prota)', 'ext' => 'docx', 'type' => 'word'],
            'file_cp_atp' => ['name' => 'Capaian Pembelajaran (CP) & Alur Tujuan Pembelajaran (ATP)', 'ext' => 'docx', 'type' => 'word'],
            'file_cp' => ['name' => 'Capaian Pembelajaran (CP)', 'ext' => 'docx', 'type' => 'word'],
            'file_tp' => ['name' => 'Tujuan Pembelajaran (TP)', 'ext' => 'docx', 'type' => 'word'],
            'file_atp' => ['name' => 'Alur Tujuan Pembelajaran (ATP)', 'ext' => 'docx', 'type' => 'word'],
            'file_kktp' => ['name' => 'Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)', 'ext' => 'docx', 'type' => 'word'],
            'file_promes' => ['name' => 'Program Semester (Promes)', 'ext' => 'docx', 'type' => 'word'],
            'file_kisi_sts' => ['name' => 'Kisi-kisi ATS', 'ext' => 'docx', 'type' => 'word'],
            'file_soal_sts' => ['name' => 'Soal ATS', 'ext' => 'docx', 'type' => 'word'],
            'file_kisi_sas' => ['name' => 'Kisi-kisi ASAS', 'ext' => 'docx', 'type' => 'word'],
            'file_soal_sas' => ['name' => 'Soal ASAS', 'ext' => 'docx', 'type' => 'word'],
            'file_remedial' => ['name' => 'Program Evaluasi, Remedial & Pengayaan', 'ext' => 'docx', 'type' => 'word']
        ];

        if (!isset($valid_fields[$field])) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Jenis dokumen yang akan di-generate belum dipilih atau tidak valid. Silakan klik kembali tombol Generate via AI pada dokumen yang diinginkan.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel);
            return;
        }

        // Validasi urutan berjenjang per kelompok dokumen (Tahunan & Semesteran)
        $semester_target = post('semester_target');
        $tab_query = '?tab=tahunan';
        if (!empty($semester_target)) {
            $tab_query = (strtolower(trim((string)$semester_target)) === 'genap') ? '?tab=semester_genap' : '?tab=semester_ganjil';
        }
        if (!empty($semester_target)) {
            $perangkat = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, $semester_target);
        } else {
            $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        }
        $field_info = $valid_fields[$field];

        $seq_tahunan = ['file_prota', 'file_cp_atp', 'file_kktp'];
        $seq_semesteran = ['file_promes', 'file_kisi_sts', 'file_soal_sts', 'file_kisi_sas', 'file_soal_sas', 'file_remedial'];

        $target_seq = in_array($field, $seq_tahunan) ? $seq_tahunan : (in_array($field, $seq_semesteran) ? $seq_semesteran : null);
        $current_idx = $target_seq ? array_search($field, $target_seq) : -1;

        if ($target_seq && $current_idx > 0) {
            for ($i = 0; $i < $current_idx; $i++) {
                $chk = $target_seq[$i];
                $has_file = false;
                if ($perangkat) {
                    if ($chk === 'file_cp_atp') {
                        $has_file = !empty($perangkat->file_cp_atp) || (!empty($perangkat->file_cp) && !empty($perangkat->file_atp));
                    } else {
                        $has_file = !empty($perangkat->$chk);
                    }
                }
                if (!$has_file) {
                    $this->session->set_flashdata('alert-type', 'warning');
                    $this->session->set_flashdata('alert', 'Harap upload atau generate dokumen ' . $valid_fields[$chk]['name'] . ' terlebih dahulu sebelum membuat dokumen ini.');
                    redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . $tab_query);
                    return;
                }
            }
        }

        // Fetch previous file content as reference to force consistency
        $prev_file_context = "";
        if ($target_seq && $current_idx > 0) {
            $prev_field = $target_seq[$current_idx - 1];
            $prev_file_name = $perangkat ? $perangkat->$prev_field : null;
            if (!$prev_file_name && $prev_field === 'file_cp_atp' && $perangkat) {
                $prev_file_name = !empty($perangkat->file_cp) ? $perangkat->file_cp : null;
            }
            if ($prev_file_name) {
                $prev_path = './uploads/perangkat_pembelajaran/' . $prev_file_name;
                $temp_prev = false;
                $prev_key_drive = str_replace('file_', '', $prev_field) . '_drive_file_id';
                $prev_drive_id = !empty($perangkat->$prev_key_drive) ? $perangkat->$prev_key_drive : null;

                if (!is_file($prev_path) && $prev_drive_id) {
                    $prev_path = sys_get_temp_dir() . '/prev_doc_' . time() . '_' . $prev_file_name;
                    $this->googledrive_helper->downloadGoogleFile($prev_drive_id, $prev_path);
                    $temp_prev = true;
                }

                if (is_file($prev_path)) {
                    $this->load->library('GoogleAI_Helper');
                    $clean_prev = $this->googleai_helper->extractDocxText($prev_path);
                    $clean_prev = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $clean_prev);
                    $clean_prev = function_exists('mb_convert_encoding') ? mb_convert_encoding($clean_prev, 'UTF-8', 'UTF-8') : $clean_prev;
                    $clean_prev = trim(preg_replace('/[ \t]+/', ' ', $clean_prev));
                    if (strlen($clean_prev) > 8000) {
                        $clean_prev = substr($clean_prev, 0, 8000);
                    }
                    if ($temp_prev) {
                        @unlink($prev_path);
                    }
                    
                    if (!empty($clean_prev)) {
                        $prev_doc_name = $valid_fields[$prev_field]['name'];
                        $prev_file_context = "\nSebagai referensi wajib, Anda HARUS menyelaraskan isinya agar merujuk/berkesinambungan dengan berkas sebelumnya yaitu '{$prev_doc_name}' berikut:\n--- BACAAN DOKUMEN SEBELUMNYA ---\n{$clean_prev}\n--- AKHIR DOKUMEN SEBELUMNYA ---\n";
                    }
                }
            }
        }

        $subject = $item->nama_mapel;
        $class_level = $item->nama_tingkat;
        $semester = !empty($semester_target) ? $semester_target : $item->semester;
        $kurikulum = isset($item->kurikulum) ? $item->kurikulum : 'Kurikulum Merdeka';

        $is_kisi = ($field === 'file_kisi_sts' || $field === 'file_kisi_sas');
        $is_soal = ($field === 'file_soal_sts' || $field === 'file_soal_sas');
        $kop_surat = null;
        $word_layout = "portrait";

        if ($is_kisi) {
            $word_layout = "landscape";
            $bentuk_soal = trim((string) post('bentuk_soal')) ?: 'Pilihan Ganda & Essai';
            $jml_pg = max(0, (int) post('jumlah_pg'));
            $jml_essai = max(0, (int) post('jumlah_essai'));
            $alokasi_waktu = max(10, (int) post('alokasi_waktu') ?: 90);

            if ($bentuk_soal === 'Pilihan Ganda') {
                if ($jml_pg <= 0) {
                    $jml_pg = 20;
                }
                $jml_essai = 0;
                $jml_soal_str = $jml_pg . " Soal Pilihan Ganda";
                $aturan_jml_kisi = "JUMLAH, KELOMPOK NOMOR & TIPE SOAL MUTLAK: Total keseluruhan butir soal Pilihan Ganda yang tercakup pada kolom No. Soal WAJIB tepat {$jml_pg} nomor (nomor 1 s.d. {$jml_pg}). DILARANG mencantumkan soal Essai/Uraian. SATU baris materi/Tujuan Pembelajaran BOLEH dan DIANJURKAN mencakup beberapa nomor soal sekaligus (contoh No. Soal: '1-3' atau '4, 5, 6'), tidak perlu dibuat 1 baris per 1 butir soal.";
            } elseif ($bentuk_soal === 'Essai') {
                $jml_pg = 0;
                if ($jml_essai <= 0) {
                    $jml_essai = 10;
                }
                $jml_soal_str = $jml_essai . " Soal Essai / Uraian";
                $aturan_jml_kisi = "JUMLAH, KELOMPOK NOMOR & TIPE SOAL MUTLAK: Total keseluruhan butir soal Essai/Uraian yang tercakup pada kolom No. Soal WAJIB tepat {$jml_essai} nomor (nomor 1 s.d. {$jml_essai}). DILARANG mencantumkan soal Pilihan Ganda. SATU baris materi/Tujuan Pembelajaran BOLEH mencakup beberapa nomor soal sekaligus apabila masih satu lingkup materi.";
            } else {
                $bentuk_soal = 'Pilihan Ganda & Essai';
                if ($jml_pg <= 0) {
                    $jml_pg = 20;
                }
                if ($jml_essai <= 0) {
                    $jml_essai = 5;
                }
                $jml_soal_str = $jml_pg . " Soal Pilihan Ganda & " . $jml_essai . " Soal Essai";
                $aturan_jml_kisi = "JUMLAH, KELOMPOK NOMOR & TIPE SOAL MUTLAK: Total keseluruhan butir soal yang tercakup pada kolom No. Soal WAJIB tepat {$jml_pg} nomor Pilihan Ganda DAN {$jml_essai} nomor Essai/Uraian. SATU baris materi/Tujuan Pembelajaran BOLEH dan DIANJURKAN mencakup beberapa nomor soal sekaligus (contoh No. Soal: '1-3' atau '4, 5, 6'), tidak perlu 1 baris per butir soal, asalkan PG dan Essai dipisah pada baris yang jelas bentuk soalnya dan total seluruh nomor tepat {$jml_soal_str}.";
            }

            $is_ats = (strpos($field, 'sts') !== false);
            $jenis_asesmen = $is_ats ? 'ASESMEN TENGAH SEMESTER (ATS)' : 'ASESMEN SUMATIF AKHIR SEMESTER (ASAS)';

            // Sumber materi utama: bagian Tujuan Pembelajaran pada file PROMES semester terkait
            $promes_ctx = $this->perangkat_model->getPromesTpContextByMapel($id_pembelajaran_mapel, $semester);
            $selected_tp_items = $this->perangkat_model->parseSelectedKisiTpInput($this->input->post('selected_tp'));

            $modul_list = $this->perangkat_model->getModulAjarByMapel($id_pembelajaran_mapel);
            $modul_labels = [];
            if (!empty($modul_list)) {
                foreach ($modul_list as $m) {
                    if (!empty($m->label)) {
                        $modul_labels[] = trim(preg_replace('/^\d+[\.\-\)]\s*/', '', $m->label));
                    }
                }
            }

            $cakupan_materi_instruksi = "";
            $curriculum_doc_context = "";
            $formatTpList = function ($items) {
                $lines = [];
                foreach ($items as $idx => $it) {
                    $m = ($it['materi'] !== '') ? ("Materi/Elemen: {$it['materi']} | ") : '';
                    $jp = ($it['jp'] !== '') ? (" ({$it['jp']} JP)") : '';
                    $lines[] = "   " . ($idx + 1) . ". {$m}Tujuan Pembelajaran: {$it['tp']}{$jp}";
                }
                return implode("\n", $lines);
            };

            if (!empty($selected_tp_items)) {
                $selected_tp_keys = [];
                foreach ($selected_tp_items as $sel) {
                    $selected_tp_keys[strtolower(trim((string) $sel['tp']))] = true;
                }
                $unselected_tp_items = [];
                if (!empty($promes_ctx['tp_items'])) {
                    foreach ($promes_ctx['tp_items'] as $it) {
                        $k = strtolower(trim((string) $it['tp']));
                        if (!isset($selected_tp_keys[$k])) {
                            $unselected_tp_items[] = $it;
                        }
                    }
                }

                $cnt_sel = count($selected_tp_items);
                $cakupan_materi_instruksi = "ATURAN MUTLAK PILIHAN TUJUAN PEMBELAJARAN (TP) OLEH GURU UNTUK {$jenis_asesmen} (SEMESTER {$semester}):\n"
                    . "Guru telah memilih secara eksplisit TEPAT {$cnt_sel} Tujuan Pembelajaran (TP) berikut yang WAJIB dijadikan dasar pembuatan kisi-kisi:\n"
                    . $formatTpList($selected_tp_items) . "\n"
                    . (!empty($unselected_tp_items) ? "DILARANG KERAS memasukkan Tujuan Pembelajaran / materi berikut karena TIDAK dicentang/dipilih oleh guru:\n" . $formatTpList($unselected_tp_items) . "\n" : "")
                    . "Kolom 'Tujuan Pembelajaran' dan 'Materi' pada tabel kisi-kisi WAJIB HANYA berasal dari {$cnt_sel} TP terpilih di atas, distribusikan {$jml_soal_str} secara proporsional.\n";

                $curriculum_doc_context = "\n--- DAFTAR TUJUAN PEMBELAJARAN TERPILIH OLEH GURU (SEMESTER {$semester}) ---\n"
                    . $formatTpList($selected_tp_items) . "\n"
                    . "--- AKHIR DAFTAR TP TERPILIH ---\n";
            } elseif (!empty($promes_ctx['tp_items'])) {
                $tp_items = $promes_ctx['tp_items'];

                if ($is_ats) {
                    $total_tp = count($tp_items);
                    $half_tp = max(1, (int) ceil($total_tp / 2));
                    $allowed_tp = array_slice($tp_items, 0, $half_tp);
                    $disallowed_tp = array_slice($tp_items, $half_tp);

                    $cakupan_materi_instruksi = "ATURAN MUTLAK SUMBER MATERI & CAKUPAN ATS (DARI FILE PROMES SEMESTER {$semester}):\n"
                        . "Sumber materi WAJIB untuk Kisi-kisi ini berasal langsung dari bagian Tujuan Pembelajaran pada file Program Semester (PROMES) Semester {$semester}.\n"
                        . "Karena dokumen ini adalah ASESMEN TENGAH SEMESTER (ATS), Anda WAJIB HANYA mengambil {$half_tp} Tujuan Pembelajaran PERTAMA dari total {$total_tp} TP pada PROMES Semester {$semester} berikut:\n"
                        . $formatTpList($allowed_tp) . "\n"
                        . (!empty($disallowed_tp) ? "DILARANG KERAS mengambil materi/TP paruh kedua semester berikut ke dalam kisi-kisi ATS ini:\n" . $formatTpList($disallowed_tp) . "\n" : "")
                        . "Kolom 'Tujuan Pembelajaran' dan 'Materi' pada tabel kisi-kisi WAJIB diambil persis dari {$half_tp} TP PROMES di atas, dengan total soal {$jml_soal_str}.\n";
                } else {
                    $cakupan_materi_instruksi = "ATURAN MUTLAK SUMBER MATERI ASAS (DARI FILE PROMES SEMESTER {$semester}):\n"
                        . "Sumber materi WAJIB untuk Kisi-kisi ASAS ini berasal langsung dari SELURUH Tujuan Pembelajaran pada file Program Semester (PROMES) Semester {$semester} berikut:\n"
                        . $formatTpList($tp_items) . "\n"
                        . "Kolom 'Tujuan Pembelajaran' dan 'Materi' pada tabel kisi-kisi WAJIB mencakup seluruh TP PROMES di atas secara proporsional untuk total {$jml_soal_str}.\n";
                }

                $raw_promes_snippet = substr((string)$promes_ctx['raw_text'], 0, 8000);
                $curriculum_doc_context = "\n--- SUMBER RESMI: TABEL PROMES SEMESTER {$semester} (BAGIAN TUJUAN PEMBELAJARAN) ---\n"
                    . $promes_ctx['formatted_tp'] . "\n"
                    . (!empty($raw_promes_snippet) ? "\nRingkasan Tabel PROMES:\n" . $raw_promes_snippet . "\n" : "")
                    . "--- AKHIR SUMBER PROMES SEMESTER {$semester} ---\n";
            } elseif (!empty($promes_ctx['raw_text'])) {
                $raw_promes_snippet = substr((string)$promes_ctx['raw_text'], 0, 9000);
                if ($is_ats) {
                    $cakupan_materi_instruksi = "ATURAN MUTLAK SUMBER MATERI ATS (DARI FILE PROMES SEMESTER {$semester}):\n"
                        . "Gunakan bagian Tujuan Pembelajaran dari dokumen PROMES Semester {$semester} di bawah sebagai sumber materi utama. Untuk ATS, ambil HANYA paruh pertama (50% awal) Tujuan Pembelajaran pada PROMES Semester {$semester}, DILARANG mengambil materi paruh kedua semester.\n";
                } else {
                    $cakupan_materi_instruksi = "ATURAN MUTLAK SUMBER MATERI ASAS (DARI FILE PROMES SEMESTER {$semester}):\n"
                        . "Gunakan seluruh bagian Tujuan Pembelajaran pada dokumen PROMES Semester {$semester} di bawah sebagai sumber materi utama untuk menyusun Kisi-kisi ASAS ({$jml_soal_str}).\n";
                }
                $curriculum_doc_context = "\n--- SUMBER RESMI: DOKUMEN PROMES SEMESTER {$semester} ---\n{$raw_promes_snippet}\n--- AKHIR DOKUMEN PROMES ---\n";
            } else {
                // Fallback jika PROMES semester terkait belum tersedia: KKTP semester -> ATP -> TP -> CP
                $ref_curriculum_text = $this->perangkat_model->getPerangkatDocTextByMapel($id_pembelajaran_mapel, 'kktp', $semester);
                if (empty($ref_curriculum_text)) {
                    $ref_curriculum_text = $this->perangkat_model->getAtpTextByMapel($id_pembelajaran_mapel);
                }
                if (empty($ref_curriculum_text)) {
                    $ref_curriculum_text = $this->perangkat_model->getTpTextByMapel($id_pembelajaran_mapel);
                }
                if (empty($ref_curriculum_text)) {
                    $ref_curriculum_text = $this->perangkat_model->getCpTextByMapel($id_pembelajaran_mapel);
                }

                $clean_curriculum = "";
                if (!empty($ref_curriculum_text)) {
                    $clean_curriculum = strip_tags($ref_curriculum_text);
                    $clean_curriculum = preg_replace('/\s+/', ' ', $clean_curriculum);
                    $clean_curriculum = substr($clean_curriculum, 0, 8000);
                }

                if ($is_ats) {
                    if (!empty($modul_labels)) {
                        $total_bab = count($modul_labels);
                        $half_bab = max(1, (int) ceil($total_bab / 2));
                        $allowed_bab = array_slice($modul_labels, 0, $half_bab);
                        $disallowed_bab = array_slice($modul_labels, $half_bab);

                        $cakupan_materi_instruksi = "ATURAN MUTLAK CAKUPAN MATERI ASESMEN TENGAH SEMESTER (ATS):\n"
                            . "Dokumen ini adalah KISI-KISI ASESMEN TENGAH SEMESTER (ATS). Materi yang diujikan HANYA SETENGAH MATERI (50% materi/bab pertama) semester ini:\n"
                            . "   - " . implode("\n   - ", $allowed_bab) . "\n"
                            . (!empty($disallowed_bab) ? "DILARANG KERAS mengambil materi paruh kedua (" . implode(', ', $disallowed_bab) . ")!\n" : "")
                            . "Distribusikan {$jml_soal_str} secara proporsional HANYA pada {$half_bab} bab pertama di atas.\n";
                    } else {
                        $cakupan_materi_instruksi = "ATURAN MUTLAK CAKUPAN MATERI ASESMEN TENGAH SEMESTER (ATS):\n"
                            . "Materi yang diujikan WAJIB HANYA SETENGAH MATERI (50% urutan Tujuan Pembelajaran/materi terdepan pada Semester {$semester}). DILARANG mengambil materi paruh kedua semester!\n";
                    }
                } else {
                    $cakupan_materi_instruksi = "ATURAN CAKUPAN MATERI ASESMEN SUMATIF AKHIR SEMESTER (ASAS):\n"
                        . "Dokumen ini mencakup SELURUH Tujuan Pembelajaran dan materi Semester {$semester} secara proporsional untuk {$jml_soal_str}.\n";
                }

                if (!empty($clean_curriculum)) {
                    $curriculum_doc_context = "\n--- DOKUMEN ACUAN KURIKULUM SEMESTER {$semester} ---\n{$clean_curriculum}\n--- AKHIR DOKUMEN ACUAN ---\n";
                }
            }

            $penyusun_soal = !empty($item->nama_ptk) ? $item->nama_ptk : '-';
            $prompt = "Anda adalah pakar pembuat instrumen evaluasi pendidikan di Indonesia. "
                    . "Buatlah draft dokumen Kisi-kisi format Landscape tanpa cover dalam bentuk HTML.\n\n"
                    . $cakupan_materi_instruksi . "\n"
                    . $aturan_jml_kisi . "\n"
                    . $curriculum_doc_context . "\n"
                    . "ATURAN FORMAT DOKUMEN:\n"
                    . "1. JUDUL TENGAH:\n"
                    . "   <h2 style=\"text-align:center; font-family:Arial,sans-serif; font-size:14pt; font-weight:bold; color:#10403B;\">KISI-KISI PENULISAN SOAL {$jenis_asesmen}</h2>\n"
                    . "2. IDENTITAS KISI-KISI (TABEL 3 KOLOM TANPA BORDER, RATA KIRI, FONT 11pt):\n"
                    . "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11pt; margin-top:8px; margin-bottom:14px; border:none;\">\n"
                    . "       <tr><td style=\"width:17%; padding:3px 0;\">Satuan Pendidikan</td><td style=\"width:1.5%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:81.5%; padding:3px 0 3px 6px; font-weight:600;\">{$item->nama_lembaga}</td></tr>\n"
                    . "       <tr><td style=\"width:17%; padding:3px 0;\">Mata Pelajaran</td><td style=\"width:1.5%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:81.5%; padding:3px 0 3px 6px; font-weight:600;\">{$subject}</td></tr>\n"
                    . "       <tr><td style=\"width:17%; padding:3px 0;\">Kelas / Semester</td><td style=\"width:1.5%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:81.5%; padding:3px 0 3px 6px;\">{$class_level} / {$semester}</td></tr>\n"
                    . "       <tr><td style=\"width:17%; padding:3px 0;\">Kurikulum / Tahun Pelajaran</td><td style=\"width:1.5%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:81.5%; padding:3px 0 3px 6px;\">{$kurikulum} / {$item->tahun_pelajaran}</td></tr>\n"
                    . "       <tr><td style=\"width:17%; padding:3px 0;\">Bentuk Penilaian</td><td style=\"width:1.5%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:81.5%; padding:3px 0 3px 6px;\">{$field_info['name']} ({$bentuk_soal})</td></tr>\n"
                    . "       <tr><td style=\"width:17%; padding:3px 0;\">Jumlah Soal / Alokasi Waktu</td><td style=\"width:1.5%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:81.5%; padding:3px 0 3px 6px;\">{$jml_soal_str} / {$alokasi_waktu} Menit</td></tr>\n"
                    . "       <tr><td style=\"width:17%; padding:3px 0;\">Penyusun Soal</td><td style=\"width:1.5%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:81.5%; padding:3px 0 3px 6px;\">{$penyusun_soal}</td></tr>\n"
                    . "   </table>\n"
                    . "3. TABEL UTAMA KISI-KISI LANDSCAPE (TEPAT 9 KOLOM BERURUTAN DENGAN LEBAR PROPORSI BERIKUT):\n"
                    . "   1. No (width:3%; text-align:center — Kecil)\n"
                    . "   2. Tujuan Pembelajaran (width:20% — Besar)\n"
                    . "   3. Materi (width:15% — Agak Besar)\n"
                    . "   4. Kelas (width:8%; text-align:center — Sedang)\n"
                    . "   5. Indikator Soal (width:23% — Besar)\n"
                    . "   6. Dimensi (width:10%; text-align:center — Sedang; isi dimensi pengetahuan & level kognitif, misal 'Konseptual / L2 (C3)')\n"
                    . "   7. Bentuk Soal (width:9%; text-align:center — Sedang; Pilihan Ganda atau Essai)\n"
                    . "   8. No. Soal (width:8%; text-align:center — Sedang; BOLEH mencakup beberapa nomor sekaligus untuk 1 materi/indikator, misal '1-3' atau '4, 5, 6')\n"
                    . "   9. Skor (width:4%; text-align:center — Kecil)\n"
                    . "4. CATATAN SUMBER & PENGELOMPOKAN BARIS: " . (!empty($selected_tp_items) ? "Kolom Tujuan Pembelajaran dan Materi WAJIB HANYA menggunakan daftar TP yang dipilih oleh guru di atas pada Semester {$semester}." : "Kolom Tujuan Pembelajaran dan Materi WAJIB merujuk langsung ke bagian Tujuan Pembelajaran pada file PROMES Semester {$semester}.") . " Satu materi/TP boleh mencakup beberapa nomor soal sekaligus pada satu baris tabel sehingga kisi-kisi ringkas dan padat, selama seluruh nomor soal tercover TEPAT sesuai {$jml_soal_str}.\n"
                    . "5. TIDAK PERLU menuliskan penjelasan pendahuluan, deskripsi lainnya, petunjuk pengisian, atau tanda tangan penutup apapun. Cukup judul, tabel identitas, dan tabel utama kisi-kisi 9 kolom di atas.\n"
                    . "6. PENTING: Di dalam seluruh isi dokumen, hindari penggunaan istilah/kata 'peserta didik', ganti/gunakan kata 'murid' sebagai gantinya.\n"
                    . "7. Kirimkan langsung berupa tag HTML mentah saja (tanpa pembungkus markdown ```html).";
        } else {
            if ($is_soal) {
                $id_kop_surat = (int) post('id_kop_surat');
                if ($id_kop_surat > 0) {
                    $kop_surat = $this->perangkat_model->getKopSuratById($id_kop_surat);
                }
                $jumlah_opsi_pg = (int) post('jumlah_opsi_pg');
                if ($jumlah_opsi_pg <= 0) {
                    $jumlah_opsi_pg = 4;
                }
                $jumlah_opsi_pg = max(3, min(5, $jumlah_opsi_pg));
                $opsi_all = ['A', 'B', 'C', 'D', 'E'];
                $opsi_slice = array_slice($opsi_all, 0, $jumlah_opsi_pg);
                $opsi_letters_comma = implode(', ', $opsi_slice);
                $opsi_letters_dot = implode('. ', $opsi_slice) . '.';
                $last_opsi_letter = end($opsi_slice);

                $kisi_type = (strpos($field, 'sts') !== false) ? 'kisi_sts' : 'kisi_sas';
                $kisi_label = (strpos($field, 'sts') !== false) ? 'Asesmen Tengah Semester (ATS)' : 'Asesmen Sumatif Akhir Semester (ASAS)';
                $raw_kisi_text = $this->perangkat_model->getPerangkatDocTextByMapel($id_pembelajaran_mapel, $kisi_type, $semester);
                $clean_kisi = '';

                if (!empty($raw_kisi_text)) {
                    $clean_kisi = preg_replace('/[ \t]+/', ' ', $raw_kisi_text);
                    $clean_kisi = preg_replace('/\n\s*\n+/', "\n", $clean_kisi);
                    $clean_kisi = trim($clean_kisi);
                    if (strlen($clean_kisi) > 25000) {
                        $clean_kisi = substr($clean_kisi, 0, 25000);
                    }
                } else {
                    $kisi_field = ($kisi_type === 'kisi_sts') ? 'file_kisi_sts' : 'file_kisi_sas';
                    $kisi_file_name = $perangkat ? $perangkat->$kisi_field : null;
                    if ($kisi_file_name) {
                        $kisi_path = './uploads/perangkat_pembelajaran/' . $kisi_file_name;
                        $temp_kisi = false;
                        $kisi_drive_key = ($kisi_type === 'kisi_sts') ? 'kisi_sts_drive_file_id' : 'kisi_sas_drive_file_id';
                        $kisi_drive_id = !empty($perangkat->$kisi_drive_key) ? $perangkat->$kisi_drive_key : null;

                        if (!is_file($kisi_path) && $kisi_drive_id) {
                            $kisi_path = sys_get_temp_dir() . '/kisi_doc_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $kisi_file_name);
                            $this->load->library('GoogleDrive_Helper');
                            $this->googledrive_helper->downloadGoogleFile($kisi_drive_id, $kisi_path);
                            $temp_kisi = true;
                        }

                        if (is_file($kisi_path)) {
                            $this->load->library('GoogleAI_Helper');
                            $local_kisi_text = $this->googleai_helper->extractDocxText($kisi_path);
                            if (!empty($local_kisi_text)) {
                                $clean_kisi = preg_replace('/[ \t]+/', ' ', $local_kisi_text);
                                $clean_kisi = preg_replace('/\n\s*\n+/', "\n", $clean_kisi);
                                $clean_kisi = trim($clean_kisi);
                                if (strlen($clean_kisi) > 25000) {
                                    $clean_kisi = substr($clean_kisi, 0, 25000);
                                }
                            }
                            if ($temp_kisi) {
                                @unlink($kisi_path);
                            }
                        }
                    }
                }

                if (empty($clean_kisi)) {
                    $this->session->set_flashdata('alert-type', 'warning');
                    $this->session->set_flashdata('alert', "Dokumen Kisi-kisi {$kisi_label} belum tersedia atau belum dibuat. Silakan buat (generate) dokumen Kisi-kisi terlebih dahulu sebelum membuat naskah Soal.");
                    redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . $tab_query);
                    return;
                }

                $bentuk_soal_input = trim((string) post('bentuk_soal')) ?: 'Pilihan Ganda & Essai';
                $jml_pg_input = max(0, (int) post('jumlah_pg'));
                $jml_essai_input = max(0, (int) post('jumlah_essai'));
                $alokasi_waktu_input = max(10, (int) post('alokasi_waktu') ?: 90);

                if ($bentuk_soal_input === 'Pilihan Ganda') {
                    if ($jml_pg_input <= 0) {
                        $jml_pg_input = 20;
                    }
                    $jml_essai_input = 0;
                    $jml_soal_str = $jml_pg_input . ' Soal Pilihan Ganda';
                    $aturan_bentuk_soal = "JUMLAH & TIPE SOAL MUTLAK: Susun TEPAT {$jml_pg_input} butir soal Pilihan Ganda (nomor 1 s.d. {$jml_pg_input}). DILARANG membuat bagian soal Essai/Uraian.";
                } elseif ($bentuk_soal_input === 'Essai') {
                    $jml_pg_input = 0;
                    if ($jml_essai_input <= 0) {
                        $jml_essai_input = 10;
                    }
                    $jml_soal_str = $jml_essai_input . ' Soal Essai / Uraian';
                    $aturan_bentuk_soal = "JUMLAH & TIPE SOAL MUTLAK: Susun TEPAT {$jml_essai_input} butir soal Essai / Uraian (nomor 1 s.d. {$jml_essai_input}). DILARANG membuat soal Pilihan Ganda.";
                } else {
                    $bentuk_soal_input = 'Pilihan Ganda & Essai';
                    if ($jml_pg_input <= 0) {
                        $jml_pg_input = 20;
                    }
                    if ($jml_essai_input <= 0) {
                        $jml_essai_input = 5;
                    }
                    $jml_soal_str = $jml_pg_input . ' Soal Pilihan Ganda & ' . $jml_essai_input . ' Soal Essai';
                    $aturan_bentuk_soal = "JUMLAH & TIPE SOAL MUTLAK: Pisahkan naskah menjadi Bagian A. Pilihan Ganda TEPAT {$jml_pg_input} butir (nomor 1 s.d. {$jml_pg_input}) dan Bagian B. Essai / Uraian TEPAT {$jml_essai_input} butir (nomor 1 s.d. {$jml_essai_input}).";
                }

                // Ambil juga acuan Tujuan Pembelajaran dari file PROMES semester terkait sebagai sumber materi soal
                $promes_ctx_soal = $this->perangkat_model->getPromesTpContextByMapel($id_pembelajaran_mapel, $semester);
                $promes_soal_context = "";
                $is_soal_ats = (strpos($field, 'sts') !== false);
                if (!empty($promes_ctx_soal['tp_items'])) {
                    $tp_soal_list = $promes_ctx_soal['tp_items'];
                    if ($is_soal_ats) {
                        $tp_soal_list = array_slice($tp_soal_list, 0, max(1, (int) ceil(count($tp_soal_list) / 2)));
                    }
                    $tp_lines = [];
                    foreach ($tp_soal_list as $idxS => $itS) {
                        $mS = ($itS['materi'] !== '') ? ("Materi/Elemen: {$itS['materi']} | ") : '';
                        $tp_lines[] = ($idxS + 1) . ". {$mS}Tujuan Pembelajaran: {$itS['tp']}";
                    }
                    $promes_soal_context = "\n=== SUMBER MATERI UTAMA: TUJUAN PEMBELAJARAN PROMES SEMESTER {$semester} ===\n"
                                         . "Seluruh konteks dan konten soal WAJIB bersumber pada Tujuan Pembelajaran PROMES Semester {$semester} berikut:\n"
                                         . implode("\n", $tp_lines) . "\n"
                                         . "=== AKHIR SUMBER MATERI PROMES ===\n";
                } elseif (!empty($promes_ctx_soal['raw_text'])) {
                    $promes_soal_context = "\n=== SUMBER MATERI UTAMA: PROMES SEMESTER {$semester} ===\n"
                                         . substr((string)$promes_ctx_soal['raw_text'], 0, 6000) . "\n"
                                         . "=== AKHIR SUMBER MATERI PROMES ===\n";
                }

                $kisi_context = "\n=== DOKUMEN ACUAN: KISI-KISI {$kisi_label} ===\n"
                              . "Tabel kisi-kisi di bawah ini adalah acuan MUTLAK dan UTAMA untuk pembuatan seluruh butir soal. Anda WAJIB membuat soal yang selaras 100% dengan materi pokok, indikator, level kognitif, bentuk soal, dan nomor soal pada kisi-kisi ini:\n\n"
                              . $clean_kisi . "\n"
                              . "=== AKHIR DOKUMEN ACUAN KISI-KISI ===\n";

                $prompt = "Anda adalah pakar pembuat evaluasi pendidikan (soal ujian) di Indonesia. "
                        . "Tugas Anda adalah menyusun isi naskah SOAL UJIAN {$kisi_label} resmi dan lengkap untuk mata pelajaran '{$subject}', tingkat kelas '{$class_level}', semester '{$semester}', kurikulum '{$kurikulum}' "
                        . "dengan spesifikasi: Tipe / Bentuk Soal = {$bentuk_soal_input}, Jumlah Soal = {$jml_soal_str}, Alokasi Waktu = {$alokasi_waktu_input} Menit.\n\n"
                        . "WAJIB MENGACU SECARA KETAT PADA KISI-KISI SOAL & TUJUAN PEMBELAJARAN PROMES SEMESTER {$semester} BERIKUT:\n"
                        . $kisi_context
                        . $promes_soal_context
                        . "\nATURAN MUTLAK PENULISAN NASKAH SOAL:\n"
                        . "1. {$aturan_bentuk_soal}\n"
                        . "2. KESELARASAN 100% DENGAN KISI-KISI & PROMES SEMESTER {$semester}: Setiap butir soal WAJIB mengacu pada Tujuan Pembelajaran di PROMES Semester {$semester} serta merefleksikan materi pokok, indikator soal, dan level kognitif (L1/L2/L3) pada kisi-kisi di atas. DILARANG MENGARANG materi di luar isi kisi-kisi & PROMES!\n"
                        . "3. KELENGKAPAN & NUMBERING BUTIR SOAL: Tuliskan seluruh {$jml_soal_str} SATU PER SATU secara lengkap dan utuh dari nomor 1 sampai nomor terakhir tanpa ada yang dipotong atau disingkat. Setiap daftar butir soal WAJIB menggunakan tag HTML <ol><li>...</li></ol> (JANGAN menulis angka manual '1.', '2.' di dalam <li>) agar sistem otomatis mengubahnya menjadi numbering Word yang rapi dan rata.\n"
                        . "4. PILIHAN GANDA (PG) — WAJIB {$jumlah_opsi_pg} OPSI HURUF KAPITAL ({$opsi_letters_comma}): Setiap soal PG WAJIB memuat TEPAT {$jumlah_opsi_pg} opsi jawaban berhuruf kapital {$opsi_letters_dot} (A sampai {$last_opsi_letter}) menggunakan nested HTML <ol type=\"A\"><li>...</li></ol> (JANGAN menulis huruf 'A.' / 'B.' manual dan DILARANG KERAS memakai simbol bullet <ul>, •, -, * di dalam opsi jawaban).\n"
                        . "5. ESSAI / URAIAN: Jika menyertakan Essai, buat pertanyaan analitis yang tepat sesuai indikator soal dan level kognitif pada kisi-kisi menggunakan daftar bernomor <ol><li>...</li></ol> (tanpa angka manual di dalam <li>).\n"
                        . "6. KUNCI JAWABAN LENGKAP & PEDOMAN PENSKORAN: Pada bagian paling akhir, WAJIB awali dengan heading <h3>Kunci Jawaban dan Pedoman Penskoran</h3> (sistem otomatis memindahkannya ke halaman tersendiri) lalu sertakan daftar atau tabel KUNCI JAWABAN LENGKAP beserta bobot skor untuk seluruh butir soal.\n"
                        . "7. FORMAT KONTEN HTML (TANPA KOP & TANPA COVER): DILARANG membuat Kop Surat, judul besar ujian, atau tabel identitas ujian di awal output karena Kop Surat dan tabel detail ujian 6 kolom sudah dipasang otomatis oleh sistem. Langsung mulai output dari <h3>Petunjuk Umum</h3> (<ol> bernomor), dilanjutkan bagian soal (<h3>A. Pilihan Ganda</h3> dan/atau <h3>B. Essai / Uraian</h3> dengan <ol> soal dan nested <ol type=\"A\"> opsi), dan akhiri dengan <h3>Kunci Jawaban dan Pedoman Penskoran</h3> pada halaman tersendiri.\n"
                        . "8. PENTING: Di dalam seluruh isi dokumen, hindari penggunaan istilah/kata 'peserta didik', ganti/gunakan kata 'murid' sebagai gantinya.\n"
                        . "9. Kirimkan langsung berupa tag HTML mentah saja (tanpa pembungkus markdown ```html).";
            } else {
                $cp_instruction = "";
                if ($field === 'file_cp') {
                    $cp_instruction = "\nKHUSUS UNTUK CAPAIAN PEMBELAJARAN (CP), pastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat):"
                                    . "\nA. Rasional Mata Pelajaran"
                                    . "\nB. Tujuan Mata Pelajaran"
                                    . "\nC. Karakteristik Mata Pelajaran (harus memuat penjelasan dan tabel yang berisi kolom Elemen dan Deskripsinya)"
                                    . "\nD. Capaian Pembelajaran (harus memuat tabel yang berisi kolom Elemen dan Capaian Pembelajaran)\n";
                } elseif ($field === 'file_tp') {
                    $cp_instruction = "\nKHUSUS UNTUK TUJUAN PEMBELAJARAN (TP), pastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat):"
                                    . "\nA. Rasional dan Acuan Perumusan Tujuan Pembelajaran"
                                    . "\nB. Capaian Pembelajaran (CP) Fase Terkait Berdasarkan Elemen"
                                    . "\nC. Tabel Pemetaan Capaian Pembelajaran ke Tujuan Pembelajaran (harus memuat tabel yang berisi kolom: No, Elemen, Capaian Pembelajaran, Lingkup Materi / Pokok Bahasan, Kompetensi, Rumusan Tujuan Pembelajaran (TP), dan Alokasi Waktu / Pertemuan)"
                                    . "\nD. Target Profil Pelajar Pancasila / Karakter Murid"
                                    . "\nE. Catatan dan Rekomendasi Pelaksanaan Pembelajaran\n";
                } elseif ($field === 'file_atp') {
                    $cp_instruction = "\nKHUSUS UNTUK ALUR TUJUAN PEMBELAJARAN (ATP), pastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat):"
                                    . "\nA. Rasional dan Konteks"
                                    . "\nB. Capaian Pembelajaran Fase Terkait"
                                    . "\nC. Capaian Pembelajaran Berdasarkan Elemen (harus memuat tabel Elemen dan Capaian Pembelajaran)"
                                    . "\nD. Peta Konsep (jelaskan secara naratif)"
                                    . "\nE. Tujuan Pembelajaran Kelas Terkait (harus memuat tabel Elemen dan Tujuan Pembelajaran)"
                                    . "\nF. Alur Tujuan Pembelajaran"
                                    . "\nG. Contoh Urutan Pembelajaran (harus memuat tabel Program Semester yang memuat urutan per minggu, materi, kode aktivitas, dan asesmen)\n";
                } elseif ($field === 'file_prota') {
                    $word_layout = "portrait";

                    // Format Nama Guru & Identitas
                    $guru_gd = (!empty($item->gelar_depan) && $item->gelar_depan !== '0') ? trim($item->gelar_depan) . ' ' : '';
                    $guru_gb = (!empty($item->gelar_belakang) && $item->gelar_belakang !== '0') ? ', ' . trim($item->gelar_belakang) : '';
                    $nama_guru = $guru_gd . (!empty($item->nama_ptk) ? $item->nama_ptk : 'Guru Pengampu') . $guru_gb;

                    $id_guru = '';
                    if (!empty($item->niy) && $item->niy !== '0') {
                        $id_guru = 'NIY. ' . $item->niy;
                    } elseif (!empty($item->nuptk) && $item->nuptk !== '0') {
                        $id_guru = 'NUPTK. ' . $item->nuptk;
                    } elseif (!empty($item->nip) && $item->nip !== '0') {
                        $id_guru = 'NIP. ' . $item->nip;
                    } else {
                        $id_guru = 'NIY/NIP. -';
                    }

                    // Format Nama Kepala Sekolah & Identitas
                    $ks_gd = (!empty($item->kepsek_gelar_depan) && $item->kepsek_gelar_depan !== '0') ? trim($item->kepsek_gelar_depan) . ' ' : '';
                    $ks_gb = (!empty($item->kepsek_gelar_belakang) && $item->kepsek_gelar_belakang !== '0') ? ', ' . trim($item->kepsek_gelar_belakang) : '';
                    $nama_kepsek = $ks_gd . (!empty($item->nama_kepsek) ? $item->nama_kepsek : 'Kepala Sekolah') . $ks_gb;

                    $id_kepsek = '';
                    if (!empty($item->kepsek_niy) && $item->kepsek_niy !== '0') {
                        $id_kepsek = 'NIY. ' . $item->kepsek_niy;
                    } elseif (!empty($item->kepsek_nuptk) && $item->kepsek_nuptk !== '0') {
                        $id_kepsek = 'NUPTK. ' . $item->kepsek_nuptk;
                    } elseif (!empty($item->kepsek_nip) && $item->kepsek_nip !== '0') {
                        $id_kepsek = 'NIP. ' . $item->kepsek_nip;
                    } else {
                        $id_kepsek = 'NIY/NIP. -';
                    }

                    // Pemetaan Fase Kurikulum Merdeka
                    $fase = $this->perangkat_model->getFaseKurikulumMerdeka($item);

                    $kabupaten_clean = !empty($item->kabupaten) ? ucwords(strtolower(trim(str_replace(['KAB.', 'KABUPATEN', 'KOTA'], '', $item->kabupaten)))) : 'Tasikmalaya';
                    $tahun_angkatan = explode('/', (string)$item->tahun_pelajaran)[0] ?? date('Y');

                    // Ambil daftar modul ajar jika tersedia
                    $modul_list = $this->perangkat_model->getModulAjarByMapel($id_pembelajaran_mapel);
                    $modul_context = "";
                    if (!empty($modul_list)) {
                        $labels = [];
                        foreach ($modul_list as $m) {
                            if (!empty($m->label)) {
                                $labels[] = trim(preg_replace('/^\d+[\.\-\)]\s*/', '', $m->label));
                            }
                        }
                        if (!empty($labels)) {
                            $modul_context = "\nACUAN BAB / MATERI POKOK TERDAFTAR DI SISTEM:\n- " . implode("\n- ", $labels) . "\n";
                        }
                    }

                    $prompt = "Tugas: Susun dokumen resmi PROGRAM TAHUNAN (PROTA) {$kurikulum} format HTML rapi siap pakai untuk 1 TAHUN AJARAN PENUH.\n\n"
                            . "DATA RESMI PEMBELAJARAN:\n"
                            . "- Satuan Pendidikan: {$item->nama_lembaga}\n"
                            . "- Mata Pelajaran: {$subject}\n"
                            . "- Fase / Kelas: {$fase} / Kelas {$class_level}\n"
                            . "- Tahun Pelajaran: {$item->tahun_pelajaran}\n"
                            . "- Guru Mata Pelajaran: {$nama_guru} ({$id_guru})\n"
                            . "- Kepala Sekolah: {$nama_kepsek} ({$id_kepsek})\n"
                            . "- Titimangsa: {$kabupaten_clean}, {$tahun_angkatan}\n"
                            . $modul_context
                            . "\nSTRUKTUR DOKUMEN WAJIB (HANYA KODE HTML):\n"
                            . "1. HEADER JUDUL:\n"
                            . "   <h2 style=\"text-align:center; font-family:Arial,sans-serif; font-size:14pt; font-weight:bold; margin-bottom:2px; text-transform:uppercase;\">PROGRAM TAHUNAN (PROTA)</h2>\n"
                            . "   <h3 style=\"text-align:center; font-family:Arial,sans-serif; font-size:12pt; font-weight:bold; margin-top:0; margin-bottom:18px; text-transform:uppercase; color:#1f4e78;\">MATA PELAJARAN {$subject} &mdash; {$fase} (KELAS {$class_level})</h3>\n\n"
                            . "2. BAGIAN I: IDENTITAS PROGRAM TAHUNAN\n"
                            . "   <h4 style=\"font-family:Arial,sans-serif; font-size:11pt; font-weight:bold; margin-bottom:6px;\">I. IDENTITAS PROGRAM TAHUNAN</h4>\n"
                            . "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:10pt; margin-bottom:18px; border:none;\">\n"
                            . "       <tr><td style=\"width:21%; padding:3px 0;\">Satuan Pendidikan</td><td style=\"width:2%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:77%; padding:3px 0 3px 4px; font-weight:600;\">{$item->nama_lembaga}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:3px 0;\">Mata Pelajaran</td><td style=\"width:2%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:77%; padding:3px 0 3px 4px; font-weight:600;\">{$subject}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:3px 0;\">Fase / Kelas</td><td style=\"width:2%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:77%; padding:3px 0 3px 4px;\">{$fase} / Kelas {$class_level}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:3px 0;\">Tahun Pelajaran</td><td style=\"width:2%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:77%; padding:3px 0 3px 4px;\">{$item->tahun_pelajaran}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:3px 0;\">Guru Mata Pelajaran</td><td style=\"width:2%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:77%; padding:3px 0 3px 4px; font-weight:600;\">{$nama_guru} ({$id_guru})</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:3px 0;\">Kepala Sekolah</td><td style=\"width:2%; text-align:right; padding:3px 4px 3px 0;\">:</td><td style=\"width:77%; padding:3px 0 3px 4px; font-weight:600;\">{$nama_kepsek} ({$id_kepsek})</td></tr>\n"
                            . "   </table>\n\n"
                            . "3. BAGIAN II: DISTRIBUSI ALOKASI WAKTU TAHUN PELAJARAN {$item->tahun_pelajaran}\n"
                            . "   <h4 style=\"font-family:Arial,sans-serif; font-size:11pt; font-weight:bold; margin-bottom:6px;\">II. DISTRIBUSI ALOKASI WAKTU TAHUN PELAJARAN {$item->tahun_pelajaran}</h4>\n"
                            . "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:9.5pt; margin-bottom:18px;\" border=\"1\">\n"
                            . "       <thead>\n"
                            . "           <tr style=\"background-color:#f2f4f7; font-weight:bold; text-align:center;\">\n"
                            . "               <th style=\"padding:6px 2px; width:4%; border:1px solid #333;\">No</th>\n"
                            . "               <th style=\"padding:6px 6px; width:31%; border:1px solid #333;\">Elemen / Bab</th>\n"
                            . "               <th style=\"padding:6px 6px; width:51%; border:1px solid #333;\">Capaian Pembelajaran (CP) & Lingkup Materi</th>\n"
                            . "               <th style=\"padding:6px 3px; width:7%; border:1px solid #333;\">Alokasi Waktu</th>\n"
                            . "               <th style=\"padding:6px 3px; width:7%; border:1px solid #333;\">Semester</th>\n"
                            . "           </tr>\n"
                            . "       </thead>\n"
                            . "       <tbody>\n"
                            . "           <!-- Rinci pembagian materi untuk SATU TAHUN AJARAN PENUH (Semester Ganjil dan Semester Genap): -->\n"
                            . "           <!-- Sub-header Ganjil: <tr style=\"background-color:#eef2f7; font-weight:bold;\"><td colspan=\"5\" style=\"padding:5px 8px;\">A. SEMESTER GANJIL</td></tr> -->\n"
                            . "           <!-- Rinci bab/elemen resmi semester Ganjil: nomor urut (1, 2, dst), nama elemen/bab, CP & materi esensial, alokasi JP (misal 8 JP), semester 'Ganjil'. -->\n"
                            . "           <!-- Cantumkan baris Asesmen Sumatif & Cadangan Ganjil: Penilaian Tengah Semester (STS) & Akhir Semester (SAS) Ganjil. -->\n"
                            . "           <!-- Baris Total Ganjil: <tr style=\"font-weight:bold; background-color:#fafbfc;\"><td colspan=\"3\" style=\"text-align:right;\">Total Jam Semester Ganjil</td><td style=\"text-align:center;\">... JP</td><td></td></tr> -->\n"
                            . "           <!-- Sub-header Genap: <tr style=\"background-color:#eef2f7; font-weight:bold;\"><td colspan=\"5\" style=\"padding:5px 8px;\">B. SEMESTER GENAP</td></tr> -->\n"
                            . "           <!-- Rinci bab/elemen resmi semester Genap: nomor urut lanjutan, nama elemen/bab, CP & materi esensial, alokasi JP (misal 8 JP), semester 'Genap'. -->\n"
                            . "           <!-- Cantumkan baris Asesmen Sumatif & Cadangan Genap: Penilaian Tengah Semester (STS) & Sumatif Akhir Tahun (SAT) Genap. -->\n"
                            . "           <!-- Baris Total Genap: <tr style=\"font-weight:bold; background-color:#fafbfc;\"><td colspan=\"3\" style=\"text-align:right;\">Total Jam Semester Genap</td><td style=\"text-align:center;\">... JP</td><td></td></tr> -->\n"
                            . "           <!-- Baris Total Akhir 1 Tahun: <tr style=\"font-weight:bold; background-color:#e2f0d9;\"><td colspan=\"3\" style=\"text-align:right;\">TOTAL ALOKASI WAKTU 1 TAHUN AJARAN</td><td style=\"text-align:center;\">... JP</td><td style=\"text-align:center;\">1 Tahun</td></tr> -->\n"
                            . "       </tbody>\n"
                            . "   </table>\n\n"
                            . "4. LEMBAR PENGESAHAN (TANDA TANGAN):\n"
                            . "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11pt; margin-top:30px; border:none;\">\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\">Mengetahui,</td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\">{$kabupaten_clean}, ............ {$tahun_angkatan}</td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\">Kepala Sekolah</td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\">Guru Mata Pelajaran</td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; height:60px; border:none;\">&nbsp;</td>\n"
                            . "           <td style=\"width:38%; height:60px; border:none;\">&nbsp;</td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\"><strong><u>{$nama_kepsek}</u></strong></td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\"><strong><u>{$nama_guru}</u></strong></td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\">{$id_kepsek}</td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\">{$id_guru}</td>\n"
                            . "       </tr>\n"
                            . "   </table>\n\n"
                            . "ATURAN TOKEN & TAMPILAN (HEMAT TOKEN & SANGAT RAPI):\n"
                            . "- HANYA kirim kode HTML mentah (dimulai dari tag <h2> dan diakhiri dengan penutup </table> tanda tangan).\n"
                            . "- DILARANG KERAS menyertakan markdown ```html, komentar pembuka/penutup, atau kalimat pengantar apapun.\n"
                            . "- Gunakan istilah \"murid\" bukan \"peserta didik\".";
                } elseif ($field === 'file_cp_atp') {
                    // Format Nama Guru & Identitas resmi
                    $guru_gd = (!empty($item->gelar_depan) && $item->gelar_depan !== '0') ? trim($item->gelar_depan) . ' ' : '';
                    $guru_gb = (!empty($item->gelar_belakang) && $item->gelar_belakang !== '0') ? ', ' . trim($item->gelar_belakang) : '';
                    $nama_guru = $guru_gd . (!empty($item->nama_ptk) ? $item->nama_ptk : 'Guru Pengampu') . $guru_gb;

                    $id_guru = '';
                    if (!empty($item->niy) && $item->niy !== '0') {
                        $id_guru = 'NIY. ' . $item->niy;
                    } elseif (!empty($item->nuptk) && $item->nuptk !== '0') {
                        $id_guru = 'NUPTK. ' . $item->nuptk;
                    } elseif (!empty($item->nip) && $item->nip !== '0') {
                        $id_guru = 'NIP. ' . $item->nip;
                    } else {
                        $id_guru = 'NIY/NIP. -';
                    }

                    // Format Nama Kepala Sekolah & Identitas
                    $ks_gd = (!empty($item->kepsek_gelar_depan) && $item->kepsek_gelar_depan !== '0') ? trim($item->kepsek_gelar_depan) . ' ' : '';
                    $ks_gb = (!empty($item->kepsek_gelar_belakang) && $item->kepsek_gelar_belakang !== '0') ? ', ' . trim($item->kepsek_gelar_belakang) : '';
                    $nama_kepsek = $ks_gd . (!empty($item->nama_kepsek) ? $item->nama_kepsek : 'Kepala Sekolah') . $ks_gb;

                    $id_kepsek = '';
                    if (!empty($item->kepsek_niy) && $item->kepsek_niy !== '0') {
                        $id_kepsek = 'NIY. ' . $item->kepsek_niy;
                    } elseif (!empty($item->kepsek_nuptk) && $item->kepsek_nuptk !== '0') {
                        $id_kepsek = 'NUPTK. ' . $item->kepsek_nuptk;
                    } elseif (!empty($item->kepsek_nip) && $item->kepsek_nip !== '0') {
                        $id_kepsek = 'NIP. ' . $item->kepsek_nip;
                    } else {
                        $id_kepsek = 'NIY/NIP. -';
                    }

                    $fase = $this->perangkat_model->getFaseKurikulumMerdeka($item);
                    $kabupaten_clean = !empty($item->kabupaten) ? ucwords(strtolower(trim(str_replace(['KAB.', 'KABUPATEN', 'KOTA'], '', $item->kabupaten)))) : 'Tasikmalaya';
                    $tahun_angkatan = explode('/', (string)$item->tahun_pelajaran)[0] ?? date('Y');

                    $cp_rows = $this->perangkat_model->getCpListByTingkatMapel(
                        $item->id_tingkat_sekolah,
                        $item->id_mapel,
                        $item->nama_mapel
                    );
                    $cp_context = "\nACUAN CP RESMI DOKUMEN INI (WAJIB DIPAKAI, DILARANG MENGARANG CP):\n";
                    if (!empty($cp_rows)) {
                        foreach ($cp_rows as $cp_row) {
                            $cp_element = trim((string)($cp_row->nama_elemen ?? $cp_row->elemen ?? ''));
                            $cp_text = trim((string)($cp_row->deskripsi_cp ?? $cp_row->capaian_pembelajaran ?? ''));
                            $cp_context .= '- Elemen: ' . $cp_element . ' | CP: ' . $cp_text . "\n";
                        }
                    } else {
                        $cp_context .= '- Gunakan Capaian Pembelajaran resmi Kurikulum Merdeka terbaru untuk mata pelajaran dan fase terkait.\n';
                    }

                    $prompt = "Anda adalah pakar kurikulum dan pendidik di Indonesia. Susunlah dokumen terpadu resmi 'CAPAIAN PEMBELAJARAN (CP), ALUR TUJUAN PEMBELAJARAN (ATP) & ALOKASI WAKTU' {$kurikulum} format HTML lengkap untuk 1 TAHUN AJARAN PENUH.\n\n"
                            . "DATA RESMI PEMBELAJARAN:\n"
                            . "- Satuan Pendidikan: {$item->nama_lembaga}\n"
                            . "- Mata Pelajaran: {$subject}\n"
                            . "- Fase / Kelas: {$fase} / Kelas {$class_level}\n"
                            . "- Tahun Pelajaran: {$item->tahun_pelajaran}\n"
                            . "- Kurikulum: {$kurikulum}\n"
                            . "- Guru Mata Pelajaran: {$nama_guru} ({$id_guru})\n"
                            . "- Kepala Sekolah: {$nama_kepsek} ({$id_kepsek})\n"
                            . $prev_file_context
                            . $cp_context
                            . "\nSTRUKTUR DAN FORMAT HTML WAJIB (IKUTI SECARA PERSIS):\n"
                            . "1. JUDUL HEADER (RATA KIRI):\n"
                            . "   <h2 style=\"text-align:left; font-family:Arial,sans-serif; font-size:14pt; font-weight:bold; margin-bottom:12px; color:#10403B;\">CAPAIAN PEMBELAJARAN (CP), ALUR TUJUAN PEMBELAJARAN (ATP) &amp; ALOKASI WAKTU</h2>\n\n"
                            . "2. IDENTITAS DOKUMEN (TABEL 3 KOLOM TANPA BORDER DENGAN JARAK LEGA, FONT 11pt):\n"
                            . "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11pt; margin-top:10px; margin-bottom:20px; border:none;\">\n"
                            . "       <tr><td style=\"width:21%; padding:4px 0;\">Satuan Pendidikan</td><td style=\"width:2%; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:77%; padding:4px 0 4px 6px; font-weight:600;\">{$item->nama_lembaga}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:4px 0;\">Mata Pelajaran</td><td style=\"width:2%; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:77%; padding:4px 0 4px 6px; font-weight:600;\">{$subject}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:4px 0;\">Fase / Kelas</td><td style=\"width:2%; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:77%; padding:4px 0 4px 6px;\">{$fase} / Kelas {$class_level}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:4px 0;\">Tahun Pelajaran</td><td style=\"width:2%; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:77%; padding:4px 0 4px 6px;\">{$item->tahun_pelajaran}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:4px 0;\">Kurikulum</td><td style=\"width:2%; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:77%; padding:4px 0 4px 6px;\">{$kurikulum}</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:4px 0;\">Guru Mata Pelajaran</td><td style=\"width:2%; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:77%; padding:4px 0 4px 6px; font-weight:600;\">{$nama_guru} ({$id_guru})</td></tr>\n"
                            . "       <tr><td style=\"width:21%; padding:4px 0;\">Kepala Sekolah</td><td style=\"width:2%; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:77%; padding:4px 0 4px 6px; font-weight:600;\">{$nama_kepsek} ({$id_kepsek})</td></tr>\n"
                            . "   </table>\n\n"
                            . "3. BAGIAN A s.d. F (SEMUA JUDUL HEADER RATA KIRI DAN BERJARAK ANTAR POIN; SELURUH KONTEN BERUKURAN FONT 11pt KECUALI JUDUL DAN RATA KIRI-KANAN / text-align:justify):\n"
                            . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">A. Rasional dan Konteks Mata Pelajaran</h3>\n"
                            . "     Isi paragraf penjelasan (<p style=\"text-align:justify; font-size:11pt;\">...</p>).\n\n"
                            . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">B. Capaian Pembelajaran Fase dan Elemen Terkait</h3>\n"
                            . "     Buat tabel 2 kolom (font-size:11pt) dengan lebar tepat: Elemen (width:24%), Deskripsi Capaian Pembelajaran (width:76%), isi deskripsi rata kiri-kanan (text-align:justify).\n\n"
                            . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">C. Tujuan Pembelajaran</h3>\n"
                            . "     Buat tabel 5 kolom (font-size:11pt) dengan lebar tepat: No (width:4%; text-align:center), Elemen (width:15%), Capaian Pembelajaran (width:23%), Lingkup Materi (width:22%), Rumusan Tujuan Pembelajaran (width:36%), isi deskriptif rata kiri-kanan (text-align:justify).\n\n"
                            . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">D. Alur Tujuan Pembelajaran (ATP)</h3>\n"
                            . "     Buat tabel 7 kolom (font-size:11pt) dengan lebar tepat: No (width:4%; text-align:center), Elemen (width:12%), Tujuan Pembelajaran (width:22%), Materi (width:16%), Kegiatan Pembelajaran (width:22%), Asesmen (width:16%), Alokasi Waktu (JP) (width:8%; text-align:center), isi deskriptif rata kiri-kanan (text-align:justify).\n\n"
                            . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">E. Distribusi Alokasi Waktu</h3>\n"
                            . "     Buat DUA tabel terpisah (font-size:11pt) untuk Semester Ganjil dan Semester Genap, masing-masing 4 kolom: No (width:4%; text-align:center), Elemen / Bab / Materi Pokok (width:39%), Lingkup Bahasan / Tujuan Pembelajaran (width:51%), Alokasi Waktu (JP) (width:6%; text-align:center), lengkap dengan baris Total JP per semester dan Total JP 1 Tahun.\n\n"
                            . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">F. Profil Pelajar Pancasila, Glosarium, dan Sumber Pembelajaran</h3>\n"
                            . "     Sajikan rapi dengan sub-judul <h4> untuk masing-masing sub-bagian (1. Profil Pelajar Pancasila, 2. Glosarium, 3. Sumber Pembelajaran), lalu WAJIB gunakan daftar bernomor (<ol><li>...</li></ol>) — DILARANG pakai bullet (<ul>). Bila ada rincian sub-poin di dalam item, gunakan sub-daftar bernomor (<ol><li>...</li></ol>). Semua item font 11pt dan rata kiri-kanan (text-align:justify).\n\n"
                            . "4. LEMBAR PENGESAHAN (TANDA TANGAN — FONT 11pt, JABATAN SINGKAT):\n"
                            . "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11pt; margin-top:30px; border:none;\">\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\">Mengetahui,</td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\">{$kabupaten_clean}, ............ {$tahun_angkatan}</td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\">Kepala Sekolah</td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\">Guru Mata Pelajaran</td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; height:60px; border:none;\">&nbsp;</td>\n"
                            . "           <td style=\"width:38%; height:60px; border:none;\">&nbsp;</td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\"><strong><u>{$nama_kepsek}</u></strong></td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\"><strong><u>{$nama_guru}</u></strong></td>\n"
                            . "       </tr>\n"
                            . "       <tr>\n"
                            . "           <td style=\"width:62%; text-align:left; vertical-align:top; border:none; padding-right:15px;\">{$id_kepsek}</td>\n"
                            . "           <td style=\"width:38%; text-align:left; vertical-align:top; border:none; padding-left:15px;\">{$id_guru}</td>\n"
                            . "       </tr>\n"
                            . "   </table>\n\n"
                            . "ATURAN WAJIB:\n"
                            . "- Gunakan kata 'murid' sebagai pengganti 'peserta didik'.\n"
                            . "- Selaraskan alokasi waktu JP dengan dokumen Prota jika tersedia.\n"
                            . "- Jangan mengembalikan teks kosong. Kirimkan HTML mentah langsung tanpa pembungkus markdown ```html.";
                } elseif (in_array($field, ['file_promes', 'file_kktp', 'file_remedial'], true)) {
                    // Format Nama Guru & Identitas resmi
                    $guru_gd = (!empty($item->gelar_depan) && $item->gelar_depan !== '0') ? trim($item->gelar_depan) . ' ' : '';
                    $guru_gb = (!empty($item->gelar_belakang) && $item->gelar_belakang !== '0') ? ', ' . trim($item->gelar_belakang) : '';
                    $nama_guru = $guru_gd . (!empty($item->nama_ptk) ? $item->nama_ptk : 'Guru Pengampu') . $guru_gb;

                    $id_guru = '';
                    if (!empty($item->niy) && $item->niy !== '0') {
                        $id_guru = 'NIY. ' . $item->niy;
                    } elseif (!empty($item->nuptk) && $item->nuptk !== '0') {
                        $id_guru = 'NUPTK. ' . $item->nuptk;
                    } elseif (!empty($item->nip) && $item->nip !== '0') {
                        $id_guru = 'NIP. ' . $item->nip;
                    } else {
                        $id_guru = 'NIY/NIP. -';
                    }

                    // Format Nama Kepala Sekolah & Identitas
                    $ks_gd = (!empty($item->kepsek_gelar_depan) && $item->kepsek_gelar_depan !== '0') ? trim($item->kepsek_gelar_depan) . ' ' : '';
                    $ks_gb = (!empty($item->kepsek_gelar_belakang) && $item->kepsek_gelar_belakang !== '0') ? ', ' . trim($item->kepsek_gelar_belakang) : '';
                    $nama_kepsek = $ks_gd . (!empty($item->nama_kepsek) ? $item->nama_kepsek : 'Kepala Sekolah') . $ks_gb;

                    $id_kepsek = '';
                    if (!empty($item->kepsek_niy) && $item->kepsek_niy !== '0') {
                        $id_kepsek = 'NIY. ' . $item->kepsek_niy;
                    } elseif (!empty($item->kepsek_nuptk) && $item->kepsek_nuptk !== '0') {
                        $id_kepsek = 'NUPTK. ' . $item->kepsek_nuptk;
                    } elseif (!empty($item->kepsek_nip) && $item->kepsek_nip !== '0') {
                        $id_kepsek = 'NIP. ' . $item->kepsek_nip;
                    } else {
                        $id_kepsek = 'NIY/NIP. -';
                    }

                    $fase = $this->perangkat_model->getFaseKurikulumMerdeka($item);
                    $kabupaten_clean = !empty($item->kabupaten) ? ucwords(strtolower(trim(str_replace(['KAB.', 'KABUPATEN', 'KOTA'], '', $item->kabupaten)))) : 'Tasikmalaya';
                    $is_genap = (stripos((string)$semester, 'genap') !== false);
                    $semester_label = $is_genap ? 'Genap' : 'Ganjil';
                    $semester_upper = strtoupper($semester_label);
                    $ta_parts = explode('/', (string)$item->tahun_pelajaran);
                    $tahun_awal = !empty($ta_parts[0]) ? trim($ta_parts[0]) : date('Y');
                    $tahun_akhir = !empty($ta_parts[1]) ? trim($ta_parts[1]) : (string)((int)$tahun_awal + 1);
                    $tahun_semester = $is_genap ? $tahun_akhir : $tahun_awal;
                    $bulan_semester = $is_genap ? 'Januari, Februari, Maret, April, Mei, Juni' : 'Juli, Agustus, September, Oktober, November, Desember';

                    $cp_rows = $this->perangkat_model->getCpListByTingkatMapel(
                        $item->id_tingkat_sekolah,
                        $item->id_mapel,
                        $item->nama_mapel
                    );
                    $cp_context = "\nACUAN CP RESMI DOKUMEN INI (WAJIB DIPAKAI, DILARANG MENGARANG CP):\n";
                    if (!empty($cp_rows)) {
                        foreach ($cp_rows as $cp_row) {
                            $cp_element = trim((string)($cp_row->nama_elemen ?? $cp_row->elemen ?? ''));
                            $cp_text = trim((string)($cp_row->deskripsi_cp ?? $cp_row->capaian_pembelajaran ?? ''));
                            $cp_context .= '- Elemen: ' . $cp_element . ' | CP: ' . $cp_text . "\n";
                        }
                    } else {
                        $cp_context .= '- Gunakan Capaian Pembelajaran resmi Kurikulum Merdeka terbaru untuk mata pelajaran dan fase terkait.\n';
                    }

                    $id_w1 = ($field === 'file_promes') ? '17%' : '21%';
                    $id_w2 = ($field === 'file_promes') ? '1.5%' : '2%';
                    $id_w3 = ($field === 'file_promes') ? '81.5%' : '77%';

                    $identitas_sem_html = "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11pt; margin-top:10px; margin-bottom:20px; border:none;\">\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Satuan Pendidikan</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px; font-weight:600;\">{$item->nama_lembaga}</td></tr>\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Mata Pelajaran</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px; font-weight:600;\">{$subject}</td></tr>\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Fase / Kelas</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px;\">{$fase} / Kelas {$class_level}</td></tr>\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Semester</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px; font-weight:600;\">{$semester_label}</td></tr>\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Tahun Pelajaran</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px;\">{$item->tahun_pelajaran}</td></tr>\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Kurikulum</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px;\">{$kurikulum}</td></tr>\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Guru Mata Pelajaran</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px; font-weight:600;\">{$nama_guru} ({$id_guru})</td></tr>\n"
                                        . "       <tr><td style=\"width:{$id_w1}; padding:4px 0;\">Kepala Sekolah</td><td style=\"width:{$id_w2}; text-align:right; padding:4px 4px 4px 0;\">:</td><td style=\"width:{$id_w3}; padding:4px 0 4px 6px; font-weight:600;\">{$nama_kepsek} ({$id_kepsek})</td></tr>\n"
                                        . "   </table>\n\n";

                    $ttd_w1 = ($field === 'file_promes') ? '65%' : '62%';
                    $ttd_w2 = ($field === 'file_promes') ? '35%' : '38%';
                    $ttd_sem_html = "   <table style=\"width:100%; table-layout:fixed; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11pt; margin-top:30px; border:none;\">\n"
                                  . "       <tr>\n"
                                  . "           <td style=\"width:{$ttd_w1}; text-align:left; vertical-align:top; border:none; padding-right:15px;\">Mengetahui,</td>\n"
                                  . "           <td style=\"width:{$ttd_w2}; text-align:left; vertical-align:top; border:none; padding-left:15px;\">{$kabupaten_clean}, ............ {$tahun_semester}</td>\n"
                                  . "       </tr>\n"
                                  . "       <tr>\n"
                                  . "           <td style=\"width:{$ttd_w1}; text-align:left; vertical-align:top; border:none; padding-right:15px;\">Kepala Sekolah</td>\n"
                                  . "           <td style=\"width:{$ttd_w2}; text-align:left; vertical-align:top; border:none; padding-left:15px;\">Guru Mata Pelajaran</td>\n"
                                  . "       </tr>\n"
                                  . "       <tr>\n"
                                  . "           <td style=\"width:{$ttd_w1}; height:60px; border:none;\">&nbsp;</td>\n"
                                  . "           <td style=\"width:{$ttd_w2}; height:60px; border:none;\">&nbsp;</td>\n"
                                  . "       </tr>\n"
                                  . "       <tr>\n"
                                  . "           <td style=\"width:{$ttd_w1}; text-align:left; vertical-align:top; border:none; padding-right:15px;\"><strong><u>{$nama_kepsek}</u></strong></td>\n"
                                  . "           <td style=\"width:{$ttd_w2}; text-align:left; vertical-align:top; border:none; padding-left:15px;\"><strong><u>{$nama_guru}</u></strong></td>\n"
                                  . "       </tr>\n"
                                  . "       <tr>\n"
                                  . "           <td style=\"width:{$ttd_w1}; text-align:left; vertical-align:top; border:none; padding-right:15px;\">{$id_kepsek}</td>\n"
                                  . "           <td style=\"width:{$ttd_w2}; text-align:left; vertical-align:top; border:none; padding-left:15px;\">{$id_guru}</td>\n"
                                  . "       </tr>\n"
                                  . "   </table>\n\n";

                    if ($field === 'file_promes') {
                        $word_layout = 'landscape';
                        $prompt = "Anda adalah pakar kurikulum dan pendidik di Indonesia. Susunlah dokumen resmi 'PROGRAM SEMESTER (PROMES)' {$kurikulum} format HTML lengkap KHUSUS UNTUK SEMESTER {$semester_upper}.\n\n"
                                . "DATA RESMI PEMBELAJARAN:\n"
                                . "- Satuan Pendidikan: {$item->nama_lembaga}\n"
                                . "- Mata Pelajaran: {$subject}\n"
                                . "- Fase / Kelas: {$fase} / Kelas {$class_level}\n"
                                . "- Semester: {$semester_label} ({$bulan_semester})\n"
                                . "- Tahun Pelajaran: {$item->tahun_pelajaran}\n"
                                . "- Kurikulum: {$kurikulum}\n"
                                . "- Guru Mata Pelajaran: {$nama_guru} ({$id_guru})\n"
                                . "- Kepala Sekolah: {$nama_kepsek} ({$id_kepsek})\n"
                                . $prev_file_context
                                . $cp_context
                                . "\nSTRUKTUR DAN FORMAT HTML WAJIB (IKUTI SECARA PERSIS):\n"
                                . "1. JUDUL HEADER (RATA KIRI):\n"
                                . "   <h2 style=\"text-align:left; font-family:Arial,sans-serif; font-size:14pt; font-weight:bold; margin-bottom:12px; color:#10403B;\">PROGRAM SEMESTER (PROMES) &mdash; SEMESTER {$semester_upper}</h2>\n\n"
                                . "2. IDENTITAS DOKUMEN (TABEL 3 KOLOM TANPA BORDER DENGAN JARAK LEGA, FONT 11pt):\n"
                                . $identitas_sem_html
                                . "3. BAGIAN A &amp; B (JUDUL HEADER RATA KIRI, KONTEN TEKS FONT 11pt DAN RATA KIRI-KANAN):\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">A. Matriks Distribusi Alokasi Waktu Semester {$semester_label}</h3>\n"
                                . "     Buat tabel matriks distribusi mingguan dengan tepat 28 kolom:\n"
                                . "     * Baris 1 <thead>: No (rowspan=\"2\"), Elemen / Bab Materi Pokok (rowspan=\"2\"), Tujuan Pembelajaran (TP) (rowspan=\"2\"), JP (rowspan=\"2\"), diikuti 6 sel nama bulan ({$bulan_semester}) yang masing-masing memakai colspan=\"4\".\n"
                                . "     * Baris 2 <thead>: 24 sel nomor minggu (1, 2, 3, 4 untuk masing-masing ke-6 bulan).\n"
                                . "     * Isi <tbody>: seluruh Tujuan Pembelajaran khusus Semester {$semester_label} yang selaras dengan dokumen CP/ATP & PROTA sebelumnya, beri angka jumlah JP pada sel minggu efektif pelaksanaan, dan beri arsiran warna latar inline style untuk jadwal evaluasi/libur: background-color:#FFF3CD (tulisan ATS) untuk Asesmen Tengah Semester, background-color:#F8D7DA (tulisan ASAS) untuk Asesmen Sumatif Akhir Semester, dan background-color:#E2E3E5 (tulisan L) untuk Libur/Cadangan Semester.\n"
                                . "     * Baris terakhir <tbody>: baris rekap 'Total JP Semester {$semester_label}' dengan jumlah total JP yang tepat.\n\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">B. Keterangan dan Rekapitulasi Minggu Efektif</h3>\n"
                                . "     Gunakan sub-judul <h4> bila perlu dan WAJIB daftar bernomor (<ol><li>...</li></ol>) — DILARANG pakai bullet (<ul>) — berisi rincian jumlah minggu per bulan, minggu tidak efektif (ATS, ASAS, libur), minggu efektif belajar, dan total JP Semester {$semester_label}. Semua item font 11pt rata kiri-kanan (text-align:justify).\n\n"
                                . "4. LEMBAR PENGESAHAN (TANDA TANGAN — FONT 11pt, JABATAN SINGKAT):\n"
                                . $ttd_sem_html
                                . "ATURAN WAJIB:\n"
                                . "- Gunakan kata 'murid' sebagai pengganti 'peserta didik'.\n"
                                . "- Pastikan hanya memuat materi dan bulan untuk Semester {$semester_label} ({$bulan_semester}).\n"
                                . "- Jangan mengembalikan teks kosong. Kirimkan HTML mentah langsung tanpa pembungkus markdown ```html.";
                    } elseif ($field === 'file_kktp') {
                        $word_layout = 'portrait';
                        $prompt = "Anda adalah pakar kurikulum dan asesmen di Indonesia. Susunlah dokumen resmi 'KRITERIA KETERCAPAIAN TUJUAN PEMBELAJARAN (KKTP)' {$kurikulum} format HTML lengkap KHUSUS UNTUK SEMESTER {$semester_upper}.\n\n"
                                . "DATA RESMI PEMBELAJARAN:\n"
                                . "- Satuan Pendidikan: {$item->nama_lembaga}\n"
                                . "- Mata Pelajaran: {$subject}\n"
                                . "- Fase / Kelas: {$fase} / Kelas {$class_level}\n"
                                . "- Semester: {$semester_label}\n"
                                . "- Tahun Pelajaran: {$item->tahun_pelajaran}\n"
                                . "- Kurikulum: {$kurikulum}\n"
                                . "- Guru Mata Pelajaran: {$nama_guru} ({$id_guru})\n"
                                . "- Kepala Sekolah: {$nama_kepsek} ({$id_kepsek})\n"
                                . $prev_file_context
                                . $cp_context
                                . "\nSTRUKTUR DAN FORMAT HTML WAJIB (IKUTI SECARA PERSIS):\n"
                                . "1. JUDUL HEADER (RATA KIRI):\n"
                                . "   <h2 style=\"text-align:left; font-family:Arial,sans-serif; font-size:14pt; font-weight:bold; margin-bottom:12px; color:#10403B;\">KRITERIA KETERCAPAIAN TUJUAN PEMBELAJARAN (KKTP) &mdash; SEMESTER {$semester_upper}</h2>\n\n"
                                . "2. IDENTITAS DOKUMEN (TABEL 3 KOLOM TANPA BORDER DENGAN JARAK LEGA, FONT 11pt):\n"
                                . $identitas_sem_html
                                . "3. BAGIAN A s.d. D (SEMUA JUDUL HEADER RATA KIRI DAN BERJARAK; SELURUH KONTEN FONT 11pt DAN RATA KIRI-KANAN / text-align:justify):\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">A. Pendekatan Penentuan Ketercapaian Tujuan Pembelajaran</h3>\n"
                                . "     Isi paragraf penjelasan pendekatan KKTP (<p style=\"text-align:justify; font-size:11pt;\">...</p>) serta poin bernomor (<ol><li>...</li></ol>) bila ada rincian pendekatan (deskripsi kriteria, rubrik, atau interval nilai).\n\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">B. Kriteria dan Interval Nilai Ketercapaian</h3>\n"
                                . "     Buat tabel 4 kolom (font-size:11pt) dengan lebar tepat: No (width:5%; text-align:center), Interval Nilai (width:17%; text-align:center), Kategori (width:20%; text-align:center), Deskripsi &amp; Tindak Lanjut (width:58%; text-align:justify) yang memuat rentang Belum Berkembang (0-60%), Layak (61-75%), Cakap (76-85%), dan Mahir (86-100%).\n\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">C. Tabel Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)</h3>\n"
                                . "     Buat tabel 5 kolom (font-size:11pt) khusus materi Semester {$semester_label} dengan kolom: No (width:4%; text-align:center), Tujuan Pembelajaran (TP) (width:26%), Indikator Ketercapaian (width:30%), Kategori Ketercapaian (Interval) (width:16%), dan Tindak Lanjut Remedial / Pengayaan (width:24%), isi deskriptif rata kiri-kanan (text-align:justify).\n\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">D. Tindak Lanjut Hasil Asesmen Pembelajaran</h3>\n"
                                . "     Sajikan rapi dengan sub-judul <h4> bila diperlukan dan WAJIB daftar bernomor (<ol><li>...</li></ol>) — DILARANG pakai bullet (<ul>) — untuk mekanisme tindak lanjut hasil asesmen formatif dan sumatif. Semua item font 11pt rata kiri-kanan (text-align:justify).\n\n"
                                . "4. LEMBAR PENGESAHAN (TANDA TANGAN — FONT 11pt, JABATAN SINGKAT):\n"
                                . $ttd_sem_html
                                . "ATURAN WAJIB:\n"
                                . "- Gunakan kata 'murid' sebagai pengganti 'peserta didik'.\n"
                                . "- Selaraskan daftar TP dan indikator dengan Promes/CP-ATP Semester {$semester_label}.\n"
                                . "- Jangan mengembalikan teks kosong. Kirimkan HTML mentah langsung tanpa pembungkus markdown ```html.";
                    } else {
                        $word_layout = 'portrait';
                        $prompt = "Anda adalah pakar asesmen dan bimbingan pembelajaran di Indonesia. Susunlah dokumen resmi 'PROGRAM EVALUASI, REMEDIAL & PENGAYAAN' {$kurikulum} format HTML lengkap KHUSUS UNTUK SEMESTER {$semester_upper}.\n\n"
                                . "DATA RESMI PEMBELAJARAN:\n"
                                . "- Satuan Pendidikan: {$item->nama_lembaga}\n"
                                . "- Mata Pelajaran: {$subject}\n"
                                . "- Fase / Kelas: {$fase} / Kelas {$class_level}\n"
                                . "- Semester: {$semester_label}\n"
                                . "- Tahun Pelajaran: {$item->tahun_pelajaran}\n"
                                . "- Kurikulum: {$kurikulum}\n"
                                . "- Guru Mata Pelajaran: {$nama_guru} ({$id_guru})\n"
                                . "- Kepala Sekolah: {$nama_kepsek} ({$id_kepsek})\n"
                                . $prev_file_context
                                . $cp_context
                                . "\nSTRUKTUR DAN FORMAT HTML WAJIB (IKUTI SECARA PERSIS):\n"
                                . "1. JUDUL HEADER (RATA KIRI):\n"
                                . "   <h2 style=\"text-align:left; font-family:Arial,sans-serif; font-size:14pt; font-weight:bold; margin-bottom:12px; color:#10403B;\">PROGRAM EVALUASI, REMEDIAL &amp; PENGAYAAN &mdash; SEMESTER {$semester_upper}</h2>\n\n"
                                . "2. IDENTITAS DOKUMEN (TABEL 3 KOLOM TANPA BORDER DENGAN JARAK LEGA, FONT 11pt):\n"
                                . $identitas_sem_html
                                . "3. BAGIAN A s.d. D (SEMUA JUDUL HEADER RATA KIRI DAN BERJARAK; SELURUH KONTEN FONT 11pt DAN RATA KIRI-KANAN / text-align:justify):\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">A. Latar Belakang dan Pendekatan Tindak Lanjut Asesmen</h3>\n"
                                . "     Isi paragraf landasan pelaksanaan remedial dan pengayaan (<p style=\"text-align:justify; font-size:11pt;\">...</p>) dan poin bernomor (<ol><li>...</li></ol>) prinsip tindak lanjut asesmen.\n\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">B. Format Program Remedial</h3>\n"
                                . "     Buat tabel 8 kolom (font-size:11pt): No, Nama Murid, Indikator / TP Belum Tuntas, Bentuk Bimbingan Remedial, Nomor Soal / Tugas Remedial, Nilai Sebelum, Nilai Sesudah, Keterangan Tuntas. Sajikan minimal 5 baris contoh implementasi realistis sesuai TP/materi Semester {$semester_label} dengan isi deskriptif rata kiri-kanan.\n\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">C. Format Program Pengayaan</h3>\n"
                                . "     Buat tabel 5 kolom (font-size:11pt): No, Nama Murid, Indikator / TP yang Dilampaui, Bentuk Pengayaan / Proyek Mandiri, Hasil Evaluasi. Sajikan minimal 5 baris contoh implementasi realistis sesuai TP/materi Semester {$semester_label} dengan isi deskriptif rata kiri-kanan.\n\n"
                                . "   - <h3 style=\"text-align:left; margin-top:18px; margin-bottom:8px;\">D. Analisis Hasil dan Catatan Guru Pembimbing</h3>\n"
                                . "     Sajikan rapi dengan sub-judul <h4> bila diperlukan dan WAJIB daftar bernomor (<ol><li>...</li></ol>) — DILARANG pakai bullet (<ul>) — berisi analisis ketercapaian klasikal, efektivitas bimbingan, dan rekomendasi pembelajaran berikutnya. Semua item font 11pt rata kiri-kanan (text-align:justify).\n\n"
                                . "4. LEMBAR PENGESAHAN (TANDA TANGAN — FONT 11pt, JABATAN SINGKAT):\n"
                                . $ttd_sem_html
                                . "ATURAN WAJIB:\n"
                                . "- Gunakan kata 'murid' sebagai pengganti 'peserta didik'.\n"
                                . "- Selaraskan indikator dan TP dengan dokumen Semester {$semester_label} sebelumnya.\n"
                                . "- Jangan mengembalikan teks kosong. Kirimkan HTML mentah langsung tanpa pembungkus markdown ```html.";
                    }
                }

                if (!in_array($field, ['file_prota', 'file_cp_atp', 'file_promes', 'file_kktp', 'file_remedial'], true)) {
                    $prompt = "Anda adalah pakar kurikulum dan pendidik di Indonesia. "
                            . "Buatlah draft dokumen resmi '{$field_info['name']}' yang mendalam dan komprehensif untuk mata pelajaran '{$subject}', "
                            . "tingkat kelas '{$class_level}', semester '{$semester}', dengan acuan '{$kurikulum}'."
                            . $prev_file_context
                            . $cp_instruction
                            . "\nDesainlah isian dokumen tersebut dengan format HTML terstruktur rapi menggunakan heading (h1, h2, h3), list (ul, ol), dan tabel yang menarik untuk dibaca. "
                            . "Pastikan isinya sangat relevan dengan kurikulum dan kebutuhan sekolah formal di Indonesia saat ini. "
                            . "PENTING: Di dalam seluruh isi dokumen, hindari penggunaan istilah/kata 'peserta didik', ganti/gunakan kata 'murid' sebagai gantinya. "
                            . "Jangan gunakan pembungkus markdown code block (```html), kirimkan teks HTML mentah saja.";
                }
            }
        }

        $custom_prompt = trim((string) post('custom_prompt'));
        if (!empty($custom_prompt)) {
            $prompt .= "\n\n=== INSTRUKSI KHUSUS / PROMPT TAMBAHAN PENGGUNA (WAJIB DITERAPKAN) ===\n"
                     . "Pengguna/guru memberikan instruksi tambahan spesifik berikut agar isi dokumen lebih personal:\n\""
                     . $custom_prompt . "\"\n"
                     . "PASTIKAN seluruh instruksi tambahan di atas diterapkan secara nyata dan terpadu ke dalam rancangan dokumen ini tanpa melanggar struktur wajib kurikulum!\n"
                     . "=== AKHIR INSTRUKSI TAMBAHAN ===";
        }

        $this->load->library('GoogleAI_Helper');
        $ai_res = $this->googleai_helper->generateContentWithFallback($prompt);

        if (!$ai_res['success']) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal memproses Google AI (Gemini): ' . $ai_res['error']);
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . $tab_query);
            return;
        }

        $html_content = trim($ai_res['text']);
        if (strpos($html_content, '```') === 0) {
            $html_content = preg_replace('/^```(?:html)?|```$/i', '', $html_content);
            $html_content = trim($html_content);
        }

        if (empty($html_content)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'AI mengembalikan konten kosong.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . $tab_query);
            return;
        }

        if ($is_soal) {
            $html_content = $this->perangkat_model->prependSoalHeaderHtml($html_content, $item, $field, $semester);
        }

        // Sertakan Halaman Sampul (Cover Formal) jika diaktifkan (default: aktif)
        $include_cover = $this->input->post('include_cover') !== null ? (int)$this->input->post('include_cover') : 1;
        // Kisi-kisi penulisan soal dan naskah soal tidak menggunakan halaman sampul (cover)
        if ($is_kisi || $is_soal) {
            $include_cover = 0;
        }

        $ext = ($field === 'file_prota') ? 'docx' : $field_info['ext'];
        $file_name = $this->perangkat_model->generateDriveFileName($id_pembelajaran_mapel, $field, $ext);
        $tmp_dir = (is_dir(sys_get_temp_dir()) && is_writable(sys_get_temp_dir())) ? rtrim(sys_get_temp_dir(), '/\\') : rtrim(APPPATH . 'cache', '/\\');
        $filepath = $tmp_dir . '/' . uniqid('mkdc_') . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $file_name);

        $docx_cover_fields = ['file_prota', 'file_cp_atp', 'file_promes', 'file_kktp', 'file_remedial'];
        $generated_as_docx = false;
        if (in_array($field, $docx_cover_fields, true) && $include_cover === 1) {
            $generated_as_docx = $this->perangkat_model->generateProtaDocx($item, $html_content, $filepath, $field, $semester);
        } elseif ($is_kisi) {
            $generated_as_docx = $this->perangkat_model->generatePlainDocx($html_content, $filepath, $field, 'landscape');
        } elseif ($is_soal) {
            $generated_as_docx = $this->perangkat_model->generatePlainDocx($html_content, $filepath, $field, 'portrait', $kop_surat);
        }

        if (!$generated_as_docx) {
            if ($include_cover === 1) {
                $cover_html = $this->perangkat_model->generateCoverHtml($item, $field_info['name'], $word_layout, $field);
                $html_content = $cover_html . $html_content;
            }

            $style_extra = "";
            $word_xml_meta = "";
            if ($word_layout === 'landscape') {
                $style_extra = "@page { size: 29.7cm 21.0cm; margin: 1.5cm 1.5cm 1.5cm 1.5cm; mso-page-orientation: landscape; } "
                             . "@page Section1 { size: 841.9pt 595.3pt; mso-page-orientation: landscape; margin: 36.0pt 36.0pt 36.0pt 36.0pt; mso-header-margin: 36.0pt; mso-footer-margin: 36.0pt; mso-paper-source: 0; } "
                             . "div.Section1 { page: Section1; width: 100%; } "
                             . "table { width: 100% !important; margin: 12px 0; border-collapse: collapse; } "
                             . "th, td { padding: 5px 6px; font-size: 10pt; }";
                $word_xml_meta = "<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom><w:DoNotOptimizeForBrowser/></w:WordDocument></xml><![endif]-->";
            }
            
            $word_html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">'
                       . '<head><meta charset="utf-8"><title>' . html_escape($field_info['name']) . '</title>'
                       . $word_xml_meta
                       . '<style>body { font-family: "Calibri", sans-serif; font-size: 11pt; line-height: 1.5; } h1 { font-size: 18pt; color: #1f4e78; } h2 { font-size: 14pt; color: #2e74b5; } h3 { font-size: 12pt; color: #5b9bd5; } table { border-collapse: collapse; width: 100%; margin: 12px 0; } th, td { border: 1px solid #a6a6a6; padding: 8px; text-align: left; } th { background-color: #f2f2f2; } ' . $style_extra . '</style></head>'
                       . '<body><div class="Section1">' . $html_content . '</div></body></html>';

            file_put_contents($filepath, $word_html);
        }

        $this->load->library('GoogleDrive_Helper');

        // Hapus file lama di Google Drive jika ada penggantian berkas
        $key_drive_check = str_replace('file_', '', $field) . '_drive_file_id';
        if (!empty($semester_target)) {
            $curr_perangkat = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, $semester_target);
        } else {
            $curr_perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        }
        if ($curr_perangkat && !empty($curr_perangkat->$key_drive_check)) {
            $this->googledrive_helper->deleteFile($curr_perangkat->$key_drive_check);
        }

        $tahun_pelajaran = $this->perangkat_model->getTahunPelajaranByMapel($id_pembelajaran_mapel);
        $mime_type = $generated_as_docx ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/msword';
        $drive_res = $this->googledrive_helper->uploadFile($filepath, $file_name, $mime_type, true, $tahun_pelajaran);

        // Hapus berkas lokal setelah upload ke Google Drive
        if (is_file($filepath)) {
            @unlink($filepath);
        }

        $uploaded = [$field => $file_name];
        
        $drive_error = null;
        if (isset($drive_res['id'])) {
            $key_drive = str_replace('file_', '', $field) . '_drive_file_id';
            $uploaded[$key_drive] = $drive_res['id'];

            // Terapkan orientasi Landscape ke dokumen Google Docs untuk kisi-kisi maupun file HTML landscape non-DOCX
            if ((!$generated_as_docx || $is_kisi) && $word_layout === 'landscape') {
                $this->googledrive_helper->setDocumentLandscape($drive_res['id']);
            }
        } else {
            $drive_error = isset($drive_res['error']) ? $drive_res['error'] : 'Gagal terhubung ke Google Drive API.';
        }

        $db_saved = $this->perangkat_model->saveBerkas($id_pembelajaran_mapel, $uploaded, $semester_target);

        if (!$db_saved) {
            $db_error = $this->db->error();
            $db_err_msg = isset($db_error['message']) ? $db_error['message'] : 'Query SQL gagal dieksekusi.';
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyimpan data ke database SQL! Masalah: ' . $db_err_msg);
        } else {
            if ($drive_error) {
                $this->session->set_flashdata('alert-type', 'danger');
                $this->session->set_flashdata('alert', 'Gagal menyimpan berkas ke Google Drive. Error: ' . $drive_error);
            } else {
                $extra_info = '';
                if ($field === 'file_cp_atp') {
                    // Simpan seluruh kolom Bagian E. Distribusi Alokasi Waktu ke database tanpa men-generate Modul Ajar otomatis
                    $saved_alokasi_count = $this->perangkat_model->saveDistribusiAlokasiFromHtml($id_pembelajaran_mapel, $html_content);
                    if ($saved_alokasi_count > 0) {
                        $extra_info = " ({$saved_alokasi_count} baris Distribusi Alokasi Waktu Bagian E tersimpan ke database sebagai acuan Modul Ajar)";
                    }
                }
                $this->session->set_flashdata('alert-type', 'success');
                $this->session->set_flashdata('alert', $field_info['name'] . ' baru berhasil digenerate oleh AI dan disimpan langsung ke Google Drive.' . $extra_info);
            }
        }
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . $tab_query);
    }

    public function upload_modul($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Unggah Modul Ajar'));
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        if (!$perangkat || (empty($perangkat->file_atp) && empty($perangkat->file_cp_atp))) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Unggah Modul Ajar ditolak: Anda harus mengunggah atau membuat berkas Alur Tujuan Pembelajaran (ATP) terlebih dahulu.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $label = post('label') ?: 'Modul Ajar';
        $res = $this->uploadDirectToDrive('file_modul_rpp', $id_pembelajaran_mapel, $label);
        if (empty($res['drive_id'])) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', !empty($res['error']) ? $res['error'] : 'Gagal mengunggah modul ajar.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $file_name = $res['file_name'];
        $drive_file_id = $res['drive_id'];

        $this->perangkat_model->saveModulAjar($id_pembelajaran_mapel, $file_name, $drive_file_id, $label);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Modul Ajar berhasil diupload langsung ke Google Drive.');
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function hapus_modul($id_pembelajaran_mapel, $id_modul)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $row = $this->perangkat_model->deleteModulAjar($id_modul);
        if ($row && !empty($row->drive_file_id)) {
            $this->load->library('GoogleDrive_Helper');
            $this->googledrive_helper->deleteFile($row->drive_file_id);
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berkas modul ajar berhasil dihapus.');
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function unduh_modul($id_pembelajaran_mapel, $id_modul)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $row = $this->db->get_where('perangkat_pembelajaran_modul_ajar', ['id_modul' => (int)$id_modul])->row();
        if (!$row) {
            show_404();
        }

        $filename = $row->nama_file;
        $drive_file_id = $row->drive_file_id;

        if (!empty($drive_file_id)) {
            $is_xlsx = (strpos($filename, '.xlsx') !== false || strpos($filename, '.xls') !== false);
            $is_docx = (strpos($filename, '.docx') !== false || strpos($filename, '.doc') !== false);
            if ($is_xlsx) {
                $download_url = "https://docs.google.com/spreadsheets/d/{$drive_file_id}/export?format=xlsx";
            } elseif ($is_docx) {
                $download_url = "https://docs.google.com/document/d/{$drive_file_id}/export?format=docx";
            } else {
                $download_url = "https://drive.google.com/uc?export=download&id={$drive_file_id}";
            }
            redirect($download_url);
            return;
        }

        // Fallback to local
        $local_path = './uploads/perangkat_pembelajaran/' . $filename;
        $this->load->helper('download');
        if (is_file($local_path)) {
            force_download($local_path, NULL);
        } else {
            show_404();
        }
    }

    public function generate_modul_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Generate Modul Ajar'));
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        if (!$perangkat || (empty($perangkat->file_tp) && empty($perangkat->file_cp_atp) && empty($perangkat->file_cp))) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Generate Modul Ajar ditolak: Berkas Tujuan Pembelajaran (TP) / CP-ATP belum diunggah.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $this->load->library('GoogleAI_Helper');
        $tp_text = $this->perangkat_model->getTpSectionTextByMapel($id_pembelajaran_mapel);
        if (empty($tp_text)) {
            $tp_text = $this->perangkat_model->getCpTextByMapel($id_pembelajaran_mapel);
        }

        $topic = post('topic') ?: 'Materi Pokok Pertemuan Pertama';
        $identitas = $this->perangkat_model->buildModulIdentitasData($item, $topic, null);
        $ai_res = $this->googleai_helper->generateModulHtmlSingle($item->nama_mapel, $item->nama_tingkat, $topic, $tp_text, $identitas);

        if (isset($ai_res['error']) || empty($ai_res['html'])) {
            $err_msg = isset($ai_res['error']) ? $ai_res['error'] : 'AI mengembalikan konten kosong.';
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal memproses Google AI (Gemini) untuk Modul Ajar: ' . $err_msg);
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $html_content = $this->perangkat_model->enforceModulIdentitasHtml($ai_res['html'], $identitas);

        $file_name = $this->perangkat_model->generateDriveFileName($id_pembelajaran_mapel, 'modul_ajar', 'docx', $topic);
        $tmp_dir = (is_dir(sys_get_temp_dir()) && is_writable(sys_get_temp_dir())) ? rtrim(sys_get_temp_dir(), '/\\') : rtrim(APPPATH . 'cache', '/\\');
        $filepath = $tmp_dir . '/' . uniqid('mkdc_modul_') . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $file_name);

        $generated_docx = $this->perangkat_model->generateProtaDocx($item, $html_content, $filepath, 'file_modul_ajar', $item->semester, $topic);
        if (!$generated_docx) {
            $cover_html = $this->perangkat_model->generateCoverHtml($item, 'MODUL AJAR: ' . $topic, 'portrait');
            $word_html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">'
                       . '<head><meta charset="utf-8"><title>' . html_escape($topic) . '</title>'
                       . '<style>body { font-family: "Calibri", sans-serif; font-size: 11pt; line-height: 1.5; } h1 { font-size: 18pt; color: #1f4e78; } h2 { font-size: 14pt; color: #2e74b5; } h3 { font-size: 12pt; color: #5b9bd5; } table { border-collapse: collapse; width: 100%; margin: 12px 0; } th, td { border: 1px solid #a6a6a6; padding: 8px; text-align: left; } th { background-color: #f2f2f2; }</style></head>'
                       . '<body>' . $cover_html . $html_content . '</body></html>';
            file_put_contents($filepath, $word_html);
        }

        $tahun_pelajaran = $this->perangkat_model->getTahunPelajaranByMapel($id_pembelajaran_mapel);
        $mime_type = $generated_docx ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/msword';
        $drive_res = $this->googledrive_helper->uploadFile($filepath, $file_name, $mime_type, true, $tahun_pelajaran);
        
        // Hapus berkas lokal setelah upload ke Google Drive
        if (is_file($filepath)) {
            @unlink($filepath);
        }

        $drive_file_id = isset($drive_res['id']) ? $drive_res['id'] : null;
        $drive_error = isset($drive_res['error']) ? $drive_res['error'] : null;

        if (!$drive_file_id) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyimpan Modul Ajar ke Google Drive: ' . ($drive_error ?: 'Google Drive tidak terhubung.'));
        } else {
            $this->perangkat_model->saveModulAjar($id_pembelajaran_mapel, $file_name, $drive_file_id, 'Modul: ' . $topic);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Modul Ajar / RPP baru berhasil digenerate oleh AI dan disimpan langsung ke Google Drive.');
        }
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function pindai_atp_topics($id_pembelajaran_mapel)
    {
        header('Content-Type: application/json');
        $ptk = $this->currentPtk();
        if (!$ptk) {
            echo json_encode(['status' => false, 'message' => 'Akun PTK Anda tidak terhubung.']);
            return;
        }

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            echo json_encode(['status' => false, 'message' => $this->googledrive_helper->getTokenErrorMessage('Pindai topik')]);
            return;
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            echo json_encode(['status' => false, 'message' => 'Data pembelajaran tidak ditemukan atau bukan hak akses Anda.']);
            return;
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        if (!$perangkat || (empty($perangkat->file_tp) && empty($perangkat->file_cp_atp) && empty($perangkat->file_cp))) {
            echo json_encode(['status' => false, 'message' => 'Berkas Tujuan Pembelajaran (TP) / CP-ATP belum diunggah di tab Berkas Perangkat.']);
            return;
        }

        $alokasi_rows = $this->perangkat_model->getAlokasiWaktuByMapel($id_pembelajaran_mapel);
        if (empty($alokasi_rows) && $perangkat && !empty($perangkat->file_cp_atp)) {
            $this->perangkat_model->backfillAlokasiWaktuFromCpAtpDoc($id_pembelajaran_mapel);
            $alokasi_rows = $this->perangkat_model->getAlokasiWaktuByMapel($id_pembelajaran_mapel);
        }
        if (!empty($alokasi_rows)) {
            $topics = [];
            foreach ($alokasi_rows as $ar) {
                $topics[] = [
                    'judul'      => $ar->elemen_bab,
                    'deskripsi'  => $ar->lingkup_tp,
                    'semester'   => $ar->semester,
                    'alokasi_jp' => (int) $ar->alokasi_jp,
                ];
            }
            echo json_encode(['status' => true, 'topics' => $topics]);
            return;
        }

        $this->load->library('GoogleAI_Helper');
        $tp_text = $this->perangkat_model->getTpSectionTextByMapel($id_pembelajaran_mapel);

        if (empty($tp_text)) {
            echo json_encode(['status' => false, 'message' => 'Gagal membaca bagian Tujuan Pembelajaran (TP). Pastikan berkas TP atau CP & ATP sudah dibuat/diunggah.']);
            return;
        }

        $res = $this->googleai_helper->extractTopicsFromTp($tp_text, $item->nama_mapel, $item->nama_tingkat);
        if (isset($res['error'])) {
            echo json_encode(['status' => false, 'message' => $res['error']]);
            return;
        }

        echo json_encode(['status' => true, 'topics' => $res]);
    }

    public function generate_modul_batch_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        @set_time_limit(300);
        @ini_set('max_execution_time', 300);

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Generate Modul Ajar Batch'));
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item || (int) $item->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        if (!$perangkat || (empty($perangkat->file_tp) && empty($perangkat->file_cp_atp) && empty($perangkat->file_cp))) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Generate Modul Ajar Batch ditolak: Berkas Tujuan Pembelajaran (TP) / CP-ATP belum diunggah.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $topics = post('topics');
        if (empty($topics) || !is_array($topics)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Tidak ada topik/materi yang dipilih untuk digenerate.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $this->load->library('GoogleAI_Helper');
        $tp_text = $this->perangkat_model->getTpSectionTextByMapel($id_pembelajaran_mapel);
        if (empty($tp_text)) {
            $tp_text = $this->perangkat_model->getCpTextByMapel($id_pembelajaran_mapel);
        }

        $success_count = 0;
        $fail_count = 0;

        foreach ($topics as $topic) {
            $topic = trim($topic);
            if (empty($topic)) continue;

            $identitas = $this->perangkat_model->buildModulIdentitasData($item, $topic, null);
            $ai_res = $this->googleai_helper->generateModulHtmlSingle($item->nama_mapel, $item->nama_tingkat, $topic, $tp_text, $identitas);
            if (isset($ai_res['error']) || empty($ai_res['html'])) {
                $fail_count++;
                continue;
            }

            $html_content = $this->perangkat_model->enforceModulIdentitasHtml($ai_res['html'], $identitas);
            $file_name = $this->perangkat_model->generateDriveFileName($id_pembelajaran_mapel, 'modul_ajar', 'docx', $topic);
            $tmp_dir = (is_dir(sys_get_temp_dir()) && is_writable(sys_get_temp_dir())) ? rtrim(sys_get_temp_dir(), '/\\') : rtrim(APPPATH . 'cache', '/\\');
            $filepath = $tmp_dir . '/' . uniqid('mkdc_modul_') . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $file_name);

            $generated_docx = $this->perangkat_model->generateProtaDocx($item, $html_content, $filepath, 'file_modul_ajar', $item->semester, $topic);
            if (!$generated_docx) {
                $cover_html = $this->perangkat_model->generateCoverHtml($item, 'MODUL AJAR: ' . $topic, 'portrait');
                $word_html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">'
                           . '<head><meta charset="utf-8"><title>' . html_escape($topic) . '</title>'
                           . '<style>body { font-family: "Calibri", sans-serif; font-size: 11pt; line-height: 1.5; } h1 { font-size: 18pt; color: #1f4e78; } h2 { font-size: 14pt; color: #2e74b5; } h3 { font-size: 12pt; color: #5b9bd5; } table { border-collapse: collapse; width: 100%; margin: 12px 0; } th, td { border: 1px solid #a6a6a6; padding: 8px; text-align: left; } th { background-color: #f2f2f2; }</style></head>'
                           . '<body>' . $cover_html . $html_content . '</body></html>';
                file_put_contents($filepath, $word_html);
            }

            $tahun_pelajaran = $this->perangkat_model->getTahunPelajaranByMapel($id_pembelajaran_mapel);
            $mime_type = $generated_docx ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/msword';
            $drive_res = $this->googledrive_helper->uploadFile($filepath, $file_name, $mime_type, true, $tahun_pelajaran);
            
            // Hapus berkas lokal setelah upload ke Google Drive
            if (is_file($filepath)) {
                @unlink($filepath);
            }

            $drive_file_id = isset($drive_res['id']) ? $drive_res['id'] : null;

            if ($drive_file_id) {
                $this->perangkat_model->saveModulAjar($id_pembelajaran_mapel, $file_name, $drive_file_id, 'Modul: ' . $topic);
                $success_count++;
            } else {
                $fail_count++;
            }
        }

        if ($success_count > 0) {
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', "Berhasil men-generate {$success_count} berkas Modul Ajar / RPP baru langsung ke Google Drive." . ($fail_count > 0 ? " ({$fail_count} materi gagal)." : ""));
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal men-generate Modul Ajar ke Google Drive. Silakan periksa koneksi Google Drive dan Google AI API Anda.');
        }

        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function agenda()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }
        $ptk_id = $ptk->id_ptk;

        $this->setPage('Portal Guru', 'Agenda Pembelajaran Saya', 'guru/agenda', 'solar:notebook-linear');

        $id_mapel  = $this->input->get('id_mapel') ?: null;
        $id_rombel = $this->input->get('id_rombel') ?: null;
        $status    = $this->input->get('status') ?: null;

        $filters = $this->perangkat_model->getGuruMapelRombelFilter($ptk_id);
        $this->page_data['mapel_list']  = $filters['mapel_list'];
        $this->page_data['rombel_list'] = $filters['rombel_list'];

        $this->page_data['selected_mapel']  = $id_mapel;
        $this->page_data['selected_rombel'] = $id_rombel;
        $this->page_data['selected_status'] = $status;

        $this->page_data['agendas'] = $this->perangkat_model->getAgendaGuruFiltered($ptk_id, $id_mapel, $id_rombel, $status);

        $this->load->view('perangkat_pembelajaran/agenda', $this->page_data);
    }

    public function agenda_detail($id_agenda)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $agenda = $this->perangkat_model->getAgendaDetail($id_agenda);
        if (!$agenda || (int) $agenda->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $this->page_data['agenda'] = $agenda;
        $this->page_data['siswa_presensi'] = $this->perangkat_model->getSiswaAgenda($id_agenda);
        $this->page_data['mismatch_info'] = $this->perangkat_model->checkAgendaJadwalMismatch($agenda);

        $this->load->view('perangkat_pembelajaran/agenda_detail', $this->page_data);
    }

    public function autosave_presensi_siswa($id_agenda)
    {
        postAllowed();
        $id_siswa = (int) post('id_siswa');
        $status   = post('status') ?: 'Hadir';
        $catatan  = post('catatan');

        if ($id_siswa > 0 && $id_agenda > 0) {
            $this->perangkat_model->saveSinglePresensiSiswa($id_agenda, $id_siswa, $status, $catatan);
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'  => true,
                    'message' => 'Presensi siswa berhasil disimpan secara otomatis.'
                ]));
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status'  => false,
                'message' => 'Parameter tidak lengkap.'
            ]));
    }

    public function update_status_agenda($id_agenda)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $agenda = $this->perangkat_model->getAgendaDetail($id_agenda);
        if (!$agenda || (int) $agenda->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        $status    = post('status') ?: 'Terlaksana';
        $hambatan  = post('hambatan');
        $pemecahan = post('pemecahan');

        $this->perangkat_model->updateAgendaStatusCatatan($id_agenda, $status, $hambatan, $hambatan, $pemecahan);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Status pelaksanaan dan catatan tambahan agenda berhasil disimpan.');
        redirect('guru/agenda_detail/' . $id_agenda);
    }

    public function toggle_status_agenda($id_agenda)
    {
        $new_status = $this->perangkat_model->toggleAgendaStatus($id_agenda);

        if ($this->input->is_ajax_request()) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'     => true,
                    'new_status' => $new_status,
                    'message'    => 'Status agenda berhasil diperbarui menjadi ' . $new_status
                ]));
        }

        $this->load->library('user_agent');
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Status agenda berhasil diperbarui.');
        redirect($this->agent->referrer() ?: 'guru/agenda');
    }

    public function bulk_update_status_agenda()
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $agenda_ids = $this->input->post('agenda_ids');
        $target_status = $this->input->post('target_status') ?: 'Terlaksana';

        if (empty($agenda_ids) || !is_array($agenda_ids)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Pilih minimal satu agenda untuk diubah statusnya.');
            redirect('guru/agenda');
            return;
        }

        if (!in_array($target_status, ['Terlaksana', 'Belum'], true)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Status target tidak valid.');
            redirect('guru/agenda');
            return;
        }

        $sanitized_ids = array_values(array_unique(array_map('intval', $agenda_ids)));

        // Pastikan hanya update agenda milik PTK yang bersangkutan
        $valid_agendas = $this->db->select('ap.id_agenda')
            ->from('agenda_pembelajaran ap')
            ->join('pembelajaran_mapel pm', 'pm.id_pembelajaran_mapel = ap.id_pembelajaran_mapel')
            ->where_in('ap.id_agenda', $sanitized_ids)
            ->group_start()
                ->where('pm.id_ptk', (int) $ptk->id_ptk)
                ->or_where('pm.id_ptk_pemilik', (int) $ptk->id_ptk)
                ->or_where('pm.id_ptk_takeover', (int) $ptk->id_ptk)
            ->group_end()
            ->get()->result_array();

        if (!empty($valid_agendas)) {
            $valid_ids = array_column($valid_agendas, 'id_agenda');
            $this->db->where_in('id_agenda', $valid_ids)
                ->update('agenda_pembelajaran', [
                    'status'     => $target_status,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            $count = count($valid_ids);
            $status_label = ($target_status === 'Terlaksana') ? 'Terlaksana' : 'Belum Dilaksanakan';
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', "Berhasil mengubah status {$count} agenda menjadi \"{$status_label}\".");
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Tidak ada agenda valid yang dapat diubah statusnya.');
        }

        $active_tab = ($target_status === 'Terlaksana') ? '#tab-agenda-sudah' : '#tab-agenda-belum';
        redirect('guru/agenda' . $active_tab);
    }

    public function rekap_absensi_agenda()
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $this->setPage('Portal Guru', 'Rekap Absensi Agenda', 'guru/rekap_absensi_agenda', 'solar:chart-square-bold');

        $filter_options = $this->perangkat_model->getGuruMapelRombelFilter($ptk->id_ptk);
        $mapel_list     = isset($filter_options['mapel_list']) ? $filter_options['mapel_list'] : [];
        $rombel_list    = isset($filter_options['rombel_list']) ? $filter_options['rombel_list'] : [];

        $selected_mapel  = $this->input->get('id_mapel');
        $selected_rombel = $this->input->get('id_rombel');

        if (!$selected_mapel && !empty($mapel_list)) {
            $first_mapel = reset($mapel_list);
            $selected_mapel = (is_object($first_mapel) && isset($first_mapel->id_mapel)) ? $first_mapel->id_mapel : null;
        }

        $selected_bulan = $this->input->get('bulan') ?: date('m');
        $selected_tahun = $this->input->get('tahun') ?: date('Y');

        $rekap_data = $this->perangkat_model->getRekapAbsensiAgendaGuru($ptk->id_ptk, $selected_mapel, $selected_rombel, $selected_bulan, $selected_tahun);

        $this->page_data['mapel_list']      = $mapel_list;
        $this->page_data['rombel_list']     = $rombel_list;
        $this->page_data['selected_mapel']  = $selected_mapel;
        $this->page_data['selected_rombel'] = $selected_rombel;
        $this->page_data['selected_bulan']  = sprintf('%02d', (int)$selected_bulan);
        $this->page_data['selected_tahun']  = $selected_tahun;
        $this->page_data['agendas']         = $rekap_data['agendas'];
        $this->page_data['total_pertemuan'] = $rekap_data['total_pertemuan'];
        $this->page_data['rekap_siswa']     = $rekap_data['rekap_siswa'];

        $this->load->view('guru/rekap_absensi_agenda', $this->page_data);
    }

    public function sesuaikan_jadwal_agenda($id_agenda)
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $agenda = $this->perangkat_model->getAgendaDetail($id_agenda);
        if (!$agenda || (int) $agenda->id_ptk !== (int) $ptk->id_ptk) {
            show_404();
        }

        // Agenda yang sudah terlaksana tidak boleh diubah jadwalnya
        if (!empty($agenda->status) && in_array(strtolower(trim($agenda->status)), ['terlaksana', 'sudah'], true)) {
            $this->load->library('user_agent');
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Agenda yang sudah terlaksana tidak dapat diubah jadwalnya.');
            redirect($this->agent->referrer() ?: 'guru/agenda');
            return;
        }

        $tanggal     = post('tanggal') ?: $agenda->tanggal;
        $jam_mulai   = post('jam_mulai');
        $jam_selesai = post('jam_selesai');

        if (post('sync_master') == '1') {
            $master_days = $this->perangkat_model->getJadwalMasterHariList($agenda->id_pembelajaran_mapel);
            if (!empty($master_days)) {
                $current_day = $this->perangkat_model->getNamaHariIndo($tanggal);
                $master_days_lower = array_map('strtolower', array_map('trim', $master_days));

                if (in_array(strtolower(trim($current_day)), $master_days_lower, true)) {
                    $target_day = $current_day;
                } else {
                    $target_day = $master_days[0];
                    $tanggal = $this->perangkat_model->getDateForDayInSameWeek($tanggal, $target_day);
                }

                $master = $this->perangkat_model->getJadwalMasterPembelajaran($agenda->id_pembelajaran_mapel, $target_day);
                if ($master) {
                    if (!empty($master->jam_mulai)) $jam_mulai = $master->jam_mulai;
                    if (!empty($master->jam_selesai)) $jam_selesai = $master->jam_selesai;
                }
            }
        }

        $this->perangkat_model->updateAgendaJadwalWaktu($id_agenda, $tanggal, $jam_mulai, $jam_selesai);

        $this->load->library('user_agent');
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Jadwal hari, tanggal, dan jam masuk/keluar agenda berhasil disesuaikan.');
        redirect($this->agent->referrer() ?: 'guru/agenda');
    }

    public function sync_all_agenda_jadwal()
    {
        postAllowed();
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $id_mapel  = post('id_mapel');
        $id_rombel = post('id_rombel');

        $updated_count = $this->perangkat_model->syncAllAgendaWithMasterJadwal($ptk->id_ptk, $id_mapel, $id_rombel);

        $this->load->library('user_agent');
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berhasil menyelaraskan ' . $updated_count . ' agenda pembelajaran dengan Jadwal Master KBM.');
        redirect($this->agent->referrer() ?: 'guru/agenda');
    }

    public function ekstrak_materi_cp($id_pembelajaran_mapel)
    {
        $ptk = $this->currentPtk();
        if (!$ptk) {
            return $this->notLinked();
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        // Prioritas 1: Ambil langsung dari database Bagian E. Distribusi Alokasi Waktu (cepat, akurat 100%, tanpa panggil AI)
        $alokasi_rows = $this->perangkat_model->getAlokasiWaktuByMapel($id_pembelajaran_mapel);
        if (empty($alokasi_rows)) {
            $this->perangkat_model->backfillAlokasiWaktuFromCpAtpDoc($id_pembelajaran_mapel);
            $alokasi_rows = $this->perangkat_model->getAlokasiWaktuByMapel($id_pembelajaran_mapel);
        }

        if (!empty($alokasi_rows)) {
            $added_count = 0;
            $skipped_count = 0;
            foreach ($alokasi_rows as $alokasi_row) {
                if ($this->perangkat_model->saveModulAjarDraftFromAlokasi($id_pembelajaran_mapel, $alokasi_row)) {
                    $added_count++;
                } else {
                    $skipped_count++;
                }
            }

            if ($added_count > 0) {
                $this->activity_model->add(logged('name') . ' (Guru) Ekstrak ' . $added_count . ' Materi Modul Ajar dari Bagian E Distribusi Alokasi Waktu untuk #' . $id_pembelajaran_mapel);
                $this->session->set_flashdata('alert-type', 'success');
                $this->session->set_flashdata('alert', "Berhasil mengekstrak {$added_count} Bab/Materi Modul Ajar (Semester Ganjil & Genap) dari data Bagian E. Distribusi Alokasi Waktu!" . ($skipped_count > 0 ? " ({$skipped_count} materi sudah ada sebelumnya)." : ""));
            } else {
                $this->session->set_flashdata('alert-type', 'info');
                $this->session->set_flashdata('alert', "Seluruh {$skipped_count} Bab/Materi dari Bagian E. Distribusi Alokasi Waktu sudah terdaftar pada daftar Modul Ajar.");
            }
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        // Prioritas 2: Fallback ke ekstraksi AI bagian TP untuk berkas unggahan manual tanpa Bagian E
        $this->load->library('GoogleAI_Helper');
        $tp_text = $this->perangkat_model->getTpSectionTextByMapel($id_pembelajaran_mapel);

        if (empty($tp_text)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal mengekstrak materi. Berkas Tujuan Pembelajaran (TP) / CP-ATP atau PROMES belum tersedia.');
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=tahunan');
            return;
        }

        $topics = $this->googleai_helper->extractTopicsFromTp($tp_text, $item->nama_mapel, $item->nama_tingkat);
        if (isset($topics['error'])) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal mengekstrak materi dari Tujuan Pembelajaran (TP) via Google AI: ' . $topics['error']);
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $added_count = 0;
        foreach ($topics as $tp) {
            $label = !empty($tp['judul']) ? $tp['judul'] : 'Modul Ajar';
            $this->perangkat_model->saveModulAjarDraft($id_pembelajaran_mapel, $label);
            $added_count++;
        }

        $this->activity_model->add(logged('name') . ' (Guru) Ekstrak ' . $added_count . ' Materi Pokok dari TP ke Modul Ajar untuk #' . $id_pembelajaran_mapel);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berhasil mengekstrak ' . $added_count . ' Materi Pokok dari Tujuan Pembelajaran (TP) ke dalam daftar Modul Ajar! Silakan periksa daftar materinya di bawah.');
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function generate_modul_single_draft($id_pembelajaran_mapel, $id_modul)
    {
        $is_ajax = ($this->input->is_ajax_request() || $this->input->get('ajax') === '1');
        $respondJson = function ($success, $message, $extra = []) {
            $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(array_merge([
                    'success' => (bool) $success,
                    'message' => (string) $message,
                ], $extra), JSON_UNESCAPED_UNICODE));
        };

        $ptk = $this->currentPtk();
        if (!$ptk) {
            if ($is_ajax) {
                $respondJson(false, 'Akun PTK tidak ditemukan.', ['stop_batch' => true]);
                return;
            }
            return $this->notLinked();
        }
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        $this->perangkat_model->ensureAlokasiWaktuTable();
        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        $modul = $this->db->get_where('perangkat_pembelajaran_modul_ajar', ['id_modul' => (int)$id_modul])->row();
        if (!$item || !$modul) {
            if ($is_ajax) {
                $respondJson(false, 'Data modul ajar tidak ditemukan.');
                return;
            }
            show_404();
        }

        $this->load->library('GoogleAI_Helper');
        $this->load->library('GoogleDrive_Helper');

        if (!$this->googledrive_helper->isClientValid()) {
            $msg = 'Koneksi Google Drive belum siap / expired. Silakan hubungkan akun Google Drive terlebih dahulu.';
            if ($is_ajax) {
                $respondJson(false, $msg, ['stop_batch' => true]);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $msg);
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        // Lengkapi metadata Bagian E jika relasi id_alokasi tersedia
        if (empty($modul->lingkup_tp) && !empty($modul->id_alokasi)) {
            $alok = $this->db->get_where('perangkat_alokasi_waktu', ['id_alokasi' => (int) $modul->id_alokasi])->row();
            if ($alok) {
                $modul->semester = $modul->semester ?: $alok->semester;
                $modul->alokasi_jp = $modul->alokasi_jp ?: $alok->alokasi_jp;
                $modul->lingkup_tp = $alok->lingkup_tp;
            }
        }

        $alokasi_ctx = '';
        if (!empty($modul->lingkup_tp) || !empty($modul->alokasi_jp) || !empty($modul->semester)) {
            $alokasi_ctx = "=== ACUAN RESMI DARI BAGIAN E. DISTRIBUSI ALOKASI WAKTU CP/ATP ===\n"
                         . "- Elemen / Bab / Materi Pokok: " . $modul->label . "\n"
                         . (!empty($modul->semester) ? "- Semester: " . $modul->semester . "\n" : "")
                         . (!empty($modul->alokasi_jp) ? "- Alokasi Waktu: " . (int) $modul->alokasi_jp . " JP\n" : "")
                         . (!empty($modul->lingkup_tp) ? "- Lingkup Bahasan / Tujuan Pembelajaran (TP): " . $modul->lingkup_tp . "\n" : "")
                         . "=== AKHIR ACUAN DISTRIBUSI ALOKASI WAKTU ===\n\n";
        }

        $tp_text = $this->perangkat_model->getTpSectionTextByMapel($id_pembelajaran_mapel);
        if (empty($tp_text)) {
            $tp_text = $this->perangkat_model->getCpTextByMapel($id_pembelajaran_mapel);
        }
        $identitas = $this->perangkat_model->buildModulIdentitasData($item, $modul->label, $modul);
        $ai_res = $this->googleai_helper->generateModulHtmlSingle($item->nama_mapel, $item->nama_tingkat, $modul->label, $alokasi_ctx . $tp_text, $identitas);

        if (isset($ai_res['error'])) {
            $msg = 'Gagal memproses Google AI: ' . $ai_res['error'];
            if ($is_ajax) {
                $respondJson(false, $msg);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $msg);
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $modul_body_html = $this->perangkat_model->enforceModulIdentitasHtml($ai_res['html'], $identitas);
        $file_name = $this->perangkat_model->generateDriveFileName($id_pembelajaran_mapel, 'modul_ajar', 'docx', $modul->label);

        // Hapus file lama di Google Drive jika ada
        if (!empty($modul->drive_file_id)) {
            $this->googledrive_helper->deleteFile($modul->drive_file_id);
        }

        $tahun_pelajaran = $this->perangkat_model->getTahunPelajaranByMapel($id_pembelajaran_mapel);
        $tmp_dir = (is_dir(sys_get_temp_dir()) && is_writable(sys_get_temp_dir())) ? rtrim(sys_get_temp_dir(), '/\\') : rtrim(APPPATH . 'cache', '/\\');
        $filepath = $tmp_dir . '/' . uniqid('mkdc_modul_') . '_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $file_name);

        $modul_semester = !empty($modul->semester) ? $modul->semester : $item->semester;
        // Buat DOCX asli memakai template cover ber-background resmi agar background cover tampil penuh di Google Docs & Word
        $generated_docx = $this->perangkat_model->generateProtaDocx($item, $modul_body_html, $filepath, 'file_modul_ajar', $modul_semester, $modul->label);
        if ($generated_docx && is_file($filepath) && filesize($filepath) > 1000) {
            $drive_res = $this->googledrive_helper->uploadFile($filepath, $file_name, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', true, $tahun_pelajaran);
            @unlink($filepath);
        } else {
            if (is_file($filepath)) {
                @unlink($filepath);
            }
            $cover_html = $this->perangkat_model->generateCoverHtml($item, 'MODUL AJAR: ' . $modul->label, 'portrait');
            $modul_html = $cover_html . $modul_body_html;
            $drive_res = $this->googledrive_helper->createGoogleDocFromHtml($file_name, $modul_html, $tahun_pelajaran);
        }
        $drive_file_id = isset($drive_res['id']) ? $drive_res['id'] : null;

        if (!$drive_file_id) {
            $drive_err_msg = isset($drive_res['error']) ? $drive_res['error'] : 'Gagal membuat Google Doc di Google Drive.';
            if ($is_ajax) {
                $respondJson(false, $drive_err_msg);
                return;
            }
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $drive_err_msg);
            redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $this->db->where('id_modul', (int)$id_modul)->update('perangkat_pembelajaran_modul_ajar', [
            'nama_file' => $file_name,
            'drive_file_id' => $drive_file_id,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        $this->activity_model->add(logged('name') . ' (Guru) Generate Modul Ajar AI untuk Topik: ' . $modul->label);
        if ($is_ajax) {
            $respondJson(true, 'Berhasil membuat dokumen Modul Ajar DOCX untuk "' . $modul->label . '".', [
                'id_modul'      => (int) $id_modul,
                'label'         => $modul->label,
                'file_name'     => $file_name,
                'drive_file_id' => $drive_file_id,
            ]);
            return;
        }
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berhasil membuat dokumen Modul Ajar DOCX untuk "' . html_escape($modul->label) . '" ke Google Drive!');
        redirect('guru/perangkat_detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }
}

