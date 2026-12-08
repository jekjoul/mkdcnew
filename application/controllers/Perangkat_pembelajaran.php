<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Perangkat_pembelajaran extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Perangkat_pembelajaran_model', 'perangkat_model');
        $this->perangkat_model->ensureTables();
        $this->load->helper('text');
    }

    public function index()
    {
        ifPermissions('perangkat_pembelajaran_list');
        $this->loadPerangkatList('Aktif');
    }

    public function nonaktif()
    {
        ifPermissions('perangkat_pembelajaran_list');
        $this->loadPerangkatList('Nonaktif');
    }

    private function resolveCurrentPtk($user)
    {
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
            $this->db->where('id', (int) $user->id);
            $this->db->update('users', ['id_ptk' => $ptk->id_ptk]);
        }

        return $ptk;
    }

    private function loadPerangkatList($status_tahun)
    {
        $is_nonaktif = $status_tahun !== 'Aktif';
        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = $is_nonaktif ? 'perangkat_pembelajaran/nonaktif' : 'perangkat_pembelajaran';
        $this->page_data['page']->subtitle = $is_nonaktif ? 'Perangkat Pembelajaran Tidak Aktif' : 'Perangkat Pembelajaran';
        $this->page_data['page']->subtitleUrl = $is_nonaktif ? 'perangkat_pembelajaran/nonaktif' : 'perangkat_pembelajaran';
        $this->page_data['page']->icon = 'solar:document-add-linear';

        // Deteksi apakah yang login adalah Guru atau Admin
        $userId = logged('id');
        $user = $this->db->get_where('users', ['id' => $userId])->row();
        $ptk = $this->resolveCurrentPtk($user);
        $ptk_id = $ptk ? (int) $ptk->id_ptk : 0;

        $user_roles = [];
        foreach ($this->db->get_where('user_roles', ['user_id' => $userId])->result() as $ur) {
            $r_row = $this->db->get_where('roles', ['id' => $ur->role_id])->row();
            if ($r_row) {
                $user_roles[] = strtolower((string) $r_row->title);
            }
        }
        $is_admin = in_array('admin', $user_roles, true) || in_array('administrator', $user_roles, true) || in_array('superadmin', $user_roles, true) || logged('role') == 1;

        // Jika user adalah Guru dan bukan Admin utama, alihkan langsung ke portal guru agar hanya melihat perangkat miliknya
        if (!$is_admin && $ptk_id > 0) {
            redirect($is_nonaktif ? 'guru/perangkat?status=nonaktif' : 'guru/perangkat');
            return;
        }

        if (!$is_admin && $ptk_id > 0) {
            $this->page_data['items'] = $this->perangkat_model->getGuruItems($ptk_id, $status_tahun);
        } else {
            $this->page_data['items'] = $this->perangkat_model->getAdminItems($status_tahun);
        }

        $this->page_data['is_nonaktif'] = $is_nonaktif;
        $this->load->view('perangkat_pembelajaran/list', $this->page_data);
    }

    public function detail($id_pembelajaran_mapel)
    {
        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (is_array($item)) {
            $item = (object) $item;
        }
        if (!$item) {
            show_404();
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        $agenda = $this->perangkat_model->getAgendaByMapel($id_pembelajaran_mapel);
        $modul_ajar_list = $this->perangkat_model->getModulAjarByMapel($id_pembelajaran_mapel);
        $has_schedule_and_days = $this->perangkat_model->hasScheduleAndEffectiveDays($id_pembelajaran_mapel);

        $this->page_data['page']->title = 'Pembelajaran';
        $this->page_data['page']->titleUrl = 'perangkat_pembelajaran';
        $this->page_data['page']->subtitle = 'Detail Perangkat & Agenda';
        $this->page_data['page']->subtitleUrl = 'perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel;
        $this->page_data['page']->icon = 'solar:document-add-linear';
        
        $this->page_data['item'] = $item;
        $this->page_data['perangkat'] = $perangkat;
        $this->page_data['perangkat_ganjil'] = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, 'Ganjil');
        $this->page_data['perangkat_genap'] = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, 'Genap');
        $this->page_data['kop_surat_list'] = $this->perangkat_model->getKopSuratList();
        $this->page_data['default_kop_surat_id'] = $this->perangkat_model->getDefaultKopSuratId($item->id_lembaga ?? 0);
        $this->page_data['fase_info'] = $this->perangkat_model->getFaseByTingkat($item->id_tingkat_sekolah);
        log_message('error', 'CP INPUT id=626 tingkat=' . $item->id_tingkat_sekolah . ' id_mapel=' . $item->id_mapel . ' nama=[' . $item->nama_mapel . ']');
        $this->page_data['master_cp_list'] = $this->perangkat_model->getCpListByTingkatMapel($item->id_tingkat_sekolah, $item->id_mapel, $item->nama_mapel);
        log_message('error', 'CP OUTPUT count=' . count($this->page_data['master_cp_list']));
        $this->page_data['agenda'] = $agenda;
        $this->page_data['modul_ajar_list'] = $modul_ajar_list;
        $this->page_data['has_schedule_and_days'] = $has_schedule_and_days;

        // Copy features data & rombel switcher
        $this->page_data['source_last_year_id'] = $this->perangkat_model->getSourceLastYearAgenda($id_pembelajaran_mapel);
        $this->page_data['other_active_rombel_agendas'] = $this->perangkat_model->getOtherActiveRombelAgendas($id_pembelajaran_mapel);
        $this->page_data['all_rombel'] = $this->perangkat_model->getAllRombelSameMapelTingkat($id_pembelajaran_mapel);
        $this->page_data['detail_base_url'] = url('perangkat_pembelajaran/detail');
        
        $this->page_data['back_url'] = url('perangkat_pembelajaran');
        $this->page_data['save_berkas_url'] = url('perangkat_pembelajaran/simpan_berkas/' . $id_pembelajaran_mapel);
        $this->page_data['hapus_berkas_url'] = url('perangkat_pembelajaran/hapus_berkas/' . $id_pembelajaran_mapel);
        $this->page_data['unduh_berkas_url'] = url('perangkat_pembelajaran/unduh_berkas/' . $id_pembelajaran_mapel);
        $this->page_data['generate_agenda_url'] = url('perangkat_pembelajaran/generate_agenda/' . $id_pembelajaran_mapel);
        $this->page_data['save_agenda_url'] = url('perangkat_pembelajaran/simpan_agenda/' . $id_pembelajaran_mapel);
        $this->page_data['salin_perangkat_url'] = url('perangkat_pembelajaran/salin_perangkat/' . $id_pembelajaran_mapel);
        $this->page_data['salin_agenda_url'] = url('perangkat_pembelajaran/salin_agenda/' . $id_pembelajaran_mapel);
        $this->page_data['generate_agenda_ai_url'] = url('perangkat_pembelajaran/generate_agenda_ai/' . $id_pembelajaran_mapel);
        $this->page_data['generate_media_ai_url'] = url('perangkat_pembelajaran/generate_media_ai/' . $id_pembelajaran_mapel);
        $this->page_data['generate_berkas_ai_url'] = url('perangkat_pembelajaran/generate_berkas_ai/' . $id_pembelajaran_mapel);
        $this->page_data['generate_rangkuman_ai_url'] = url('perangkat_pembelajaran/generate_rangkuman_ai/' . $id_pembelajaran_mapel);
        
        // Modul ajar URLs
        $this->page_data['upload_modul_url'] = url('perangkat_pembelajaran/upload_modul_ajar/' . $id_pembelajaran_mapel);
        $this->page_data['delete_modul_url'] = url('perangkat_pembelajaran/delete_modul_ajar/' . $id_pembelajaran_mapel);
        $this->page_data['generate_modul_ai_url'] = url('perangkat_pembelajaran/generate_modul_ai/' . $id_pembelajaran_mapel);
        $this->page_data['generate_modul_batch_url'] = url('perangkat_pembelajaran/generate_modul_batch_ai/' . $id_pembelajaran_mapel);
        $this->page_data['ekstrak_materi_cp_url'] = url('perangkat_pembelajaran/ekstrak_materi_cp/' . $id_pembelajaran_mapel);
        $this->page_data['generate_single_draft_url'] = url('perangkat_pembelajaran/generate_modul_single_draft/' . $id_pembelajaran_mapel);
        $this->page_data['pindai_atp_url'] = url('perangkat_pembelajaran/pindai_atp_topics/' . $id_pembelajaran_mapel);
        $this->page_data['unduh_modul_url'] = url('perangkat_pembelajaran/unduh_modul_ajar/' . $id_pembelajaran_mapel);
        $this->page_data['kisi_tp_options_url'] = url('perangkat_pembelajaran/get_kisi_tp_options/' . $id_pembelajaran_mapel);

        $this->load->view('perangkat_pembelajaran/detail', $this->page_data);
    }

    public function get_kisi_tp_options($id_pembelajaran_mapel)
    {
        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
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
        ifPermissions('perangkat_pembelajaran_edit');

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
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

        $this->activity_model->add(logged('name') . ' Menyimpan Berkas Perangkat Pembelajaran untuk #' . $id_pembelajaran_mapel);
        
        if (!empty($errors)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', implode('<br>', $errors));
        } else {
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Berkas berhasil diunggah langsung dan disimpan ke Google Drive.');
        }
        
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
    }

    public function hapus_berkas($id_pembelajaran_mapel, $jenis)
    {
        ifPermissions('perangkat_pembelajaran_edit');
        
        $fields = [
            'prota' => 'file_prota', 'cp_atp' => 'file_cp_atp', 'kktp' => 'file_kktp',
            'promes' => 'file_promes', 'kisi_sts' => 'file_kisi_sts', 'soal_sts' => 'file_soal_sts',
            'kisi_sas' => 'file_kisi_sas', 'soal_sas' => 'file_soal_sas', 'remedial' => 'file_remedial',
            'cp' => 'file_cp', 'tp' => 'file_tp', 'atp' => 'file_atp', 'modul_ajar' => 'file_modul_ajar'
        ];

        if (!isset($fields[$jenis])) {
            show_404();
        }

        $semester_target = $this->input->get('semester_target');
        if (!empty($semester_target)) {
            $perangkat = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, $semester_target);
        } else {
            $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        }

        // Get Google Drive File ID and delete it
        if ($perangkat) {
            $key_drive = $jenis . '_drive_file_id';
            if (!empty($perangkat->$key_drive)) {
                $this->load->library('GoogleDrive_Helper');
                $this->googledrive_helper->deleteFile($perangkat->$key_drive);
            }
        }

        $this->perangkat_model->deleteBerkasFile($id_pembelajaran_mapel, $fields[$jenis], $semester_target);

        $this->activity_model->add(logged('name') . ' Menghapus Berkas ' . $jenis . ' untuk #' . $id_pembelajaran_mapel);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berkas lokal dan di Google Drive berhasil dihapus.');
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
    }

    public function unduh_berkas($id_pembelajaran_mapel, $jenis)
    {
        ifPermissions('perangkat_pembelajaran_list');

        $fields = [
            'prota' => 'file_prota', 'cp_atp' => 'file_cp_atp', 'kktp' => 'file_kktp',
            'promes' => 'file_promes', 'kisi_sts' => 'file_kisi_sts', 'soal_sts' => 'file_soal_sts',
            'kisi_sas' => 'file_kisi_sas', 'soal_sas' => 'file_soal_sas', 'remedial' => 'file_remedial',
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
        ifPermissions('perangkat_pembelajaran_edit');

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '#tab-rangkuman');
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

        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '#tab-rangkuman');
    }

    public function generate_berkas_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Generate AI'));
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
            return;
        }

        $field = post('field');
        log_message('error', '[AI-CPATP-TRACE] ENTER id=' . $id_pembelajaran_mapel . ' field=' . (string)$field . ' semester=' . (string)post('semester_target') . ' method=' . $this->input->method() . ' uri=' . $this->uri->uri_string());
        log_message('error', '[AI-CPATP-TRACE] POST_KEYS=' . implode(',', array_keys($_POST)) . ' post_field=' . var_export($field, true));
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
            log_message('error', '[AI-CPATP-TRACE] INVALID_FIELD field=' . var_export($field, true));
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Jenis dokumen yang akan di-generate belum dipilih atau tidak valid. Silakan klik kembali tombol Generate via AI pada dokumen yang diinginkan.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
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

        $seq_tahunan = ['file_prota', 'file_cp_atp'];
        $seq_semesteran = ['file_promes', 'file_kktp', 'file_kisi_sts', 'file_soal_sts', 'file_kisi_sas', 'file_soal_sas', 'file_remedial'];

        // Urutan global: Tahunan -> Ganjil -> Genap.
        if (!empty($semester_target)) {
            $tahunan = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
            foreach ($seq_tahunan as $required) {
                if (!$tahunan || empty($tahunan->$required)) {
                    $this->session->set_flashdata('alert-type', 'warning');
                    $this->session->set_flashdata('alert', 'Selesaikan dokumen Tahunan terlebih dahulu sebelum membuat dokumen Semester.');
                    redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
                    return;
                }
            }
            if (strtolower($semester_target) === 'genap') {
                $ganjil = $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, 'Ganjil');
                foreach ($seq_semesteran as $required) {
                    if (!$ganjil || empty($ganjil->$required)) {
                        $this->session->set_flashdata('alert-type', 'warning');
                        $this->session->set_flashdata('alert', 'Selesaikan seluruh dokumen Semester Ganjil terlebih dahulu sebelum membuat dokumen Genap.');
                        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
                        return;
                    }
                }
            }
        }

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
                    redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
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

        // Construct context info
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

                // Find Kisi-kisi file content to read exact number of questions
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
                    redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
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

                    // CP resmi harus berasal dari fase, tingkat, dan mapel dokumen ini.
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
                        $cp_context .= '- CP resmi tidak ditemukan; jangan mengisi CP dengan data mapel lain.\n';
                    }
                    log_message('error', 'PROTA CP CONTEXT id=' . $id_pembelajaran_mapel . ' count=' . count($cp_rows));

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
                            . $cp_context
                            . "\nATURAN CP PROTA:\n"
                            . "- Setiap baris Elemen / Bab wajib diturunkan dari CP resmi di atas.\n"
                            . "- Kolom Capaian Pembelajaran wajib memuat CP resmi yang sesuai, bukan CP mapel lain.\n"
                            . "- Jangan memasukkan elemen atau CP yang tidak tercantum pada acuan resmi.\n"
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
        log_message('error', '[AI-CPATP-TRACE] AI_REQUEST field=' . $field . ' prompt_bytes=' . strlen($prompt));
        $ai_res = $this->googleai_helper->generateContentWithFallback($prompt);
        log_message('error', '[AI-CPATP-TRACE] AI_RESPONSE field=' . $field . ' success=' . (!empty($ai_res['success']) ? '1' : '0') . ' text_bytes=' . strlen((string)($ai_res['text'] ?? '')) . ' error=' . (string)($ai_res['error'] ?? ''));

        if (!$ai_res['success']) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal memproses Google AI (Gemini): ' . $ai_res['error']);
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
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

        // Build file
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

            // CodeIgniter wrapper HTML-to-Word with Landscape option support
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

        log_message('error', '[AI-CPATP-TRACE] FILE_RESULT field=' . $field . ' generated_docx=' . ($generated_as_docx ? '1' : '0') . ' exists=' . (is_file($filepath) ? '1' : '0') . ' bytes=' . (is_file($filepath) ? filesize($filepath) : 0));
        if (!is_file($filepath) || filesize($filepath) < 1000) {
            log_message('error', 'AI GENERATE FILE EMPTY field=' . $field . ' path=' . $filepath);
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Berkas ' . $field_info['name'] . ' gagal dibuat. File hasil AI kosong.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
            return;
        }

        // Upload to Drive
        $this->load->library('GoogleDrive_Helper');
        log_message('debug', 'AI GENERATE READY field=' . $field . ' file=' . $file_name . ' bytes=' . filesize($filepath));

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
        log_message('error', '[AI-CPATP-TRACE] DRIVE_RESULT field=' . $field . ' id=' . (string)($drive_res['id'] ?? '') . ' error=' . (string)($drive_res['error'] ?? '') . ' response_keys=' . implode(',', array_keys((array)$drive_res)));

        // Hapus berkas lokal setelah upload ke Google Drive
        if (is_file($filepath)) {
            @unlink($filepath);
        }

        // Save local & Drive IDs together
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

        // Jangan simpan nama file jika upload Drive gagal; status harus atomik.
        if ($drive_error) {
            $db_saved = false;
            $uploaded = [];
            log_message('error', '[AI-CPATP-TRACE] DB_SKIP field=' . $field . ' reason=drive_upload_failed');
        } else {
            $db_saved = $this->perangkat_model->saveBerkas($id_pembelajaran_mapel, $uploaded, $semester_target);
        }
        if ($db_saved && isset($drive_res['id'])) {
            $saved_row = !empty($semester_target)
                ? $this->perangkat_model->getPerangkatByMapelSemester($id_pembelajaran_mapel, $semester_target)
                : $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
            $drive_col = str_replace('file_', '', $field) . '_drive_file_id';
            $db_saved = $saved_row
                && !empty($saved_row->$field)
                && $saved_row->$field === $file_name
                && !empty($saved_row->$drive_col)
                && $saved_row->$drive_col === $drive_res['id'];
            log_message('error', '[AI-CPATP-TRACE] DB_COLUMNS field=' . $field . ' file_col=' . (int)($saved_row && !empty($saved_row->$field)) . ' drive_col=' . (int)($saved_row && !empty($saved_row->$drive_col)));
        }
        log_message('error', '[AI-CPATP-TRACE] DB_RESULT field=' . $field . ' db_saved=' . ($db_saved ? '1' : '0') . ' payload=' . json_encode($uploaded) . ' db_error=' . json_encode($this->db->error()));
        log_message('error', '[AI-CPATP-TRACE] DB_VERIFY field=' . $field . ' file=' . ($db_saved ? '1' : '0') . ' drive=' . (!empty($drive_res['id']) ? '1' : '0'));
        log_message('debug', 'AI GENERATE SAVE field=' . $field . ' db_saved=' . ($db_saved ? '1' : '0') . ' target_semester=' . (string)$semester_target . ' payload=' . json_encode($uploaded));

        if ($drive_error) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyimpan berkas ke Google Drive. Error: ' . $drive_error);
        } elseif (!$db_saved) {
            $db_error = $this->db->error();
            $db_err_msg = isset($db_error['message']) ? $db_error['message'] : 'Query SQL gagal dieksekusi.';
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyimpan data ke database SQL! Masalah: ' . $db_err_msg);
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
            $this->session->set_flashdata('alert', $field_info['name'] . ' berhasil digenerate, disimpan ke database, dan tersedia di Google Drive.' . $extra_info);
        }
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . $tab_query);
    }

    public function upload_modul_ajar($id_pembelajaran_mapel)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Unggah Modul Ajar'));
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        if (!$perangkat || (empty($perangkat->file_atp) && empty($perangkat->file_cp_atp))) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Unggah Modul Ajar ditolak: Anda harus mengunggah atau membuat berkas Alur Tujuan Pembelajaran (ATP) terlebih dahulu.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $label = post('label') ?: 'Modul Ajar';
        $res = $this->uploadDirectToDrive('file_modul_rpp', $id_pembelajaran_mapel, $label);
        if (empty($res['drive_id'])) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', !empty($res['error']) ? $res['error'] : 'Gagal mengunggah modul ajar.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $file_name = $res['file_name'];
        $drive_file_id = $res['drive_id'];

        $this->perangkat_model->saveModulAjar($id_pembelajaran_mapel, $file_name, $drive_file_id, $label);
        // Save file name to main perangkat table
        $this->perangkat_model->saveBerkas($id_pembelajaran_mapel, ['file_modul_ajar' => $file_name]);
        // Save drive file ID if available
        $this->perangkat_model->saveDriveIds($id_pembelajaran_mapel, ['modul_ajar_drive_file_id' => $drive_file_id]);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Modul Ajar berhasil diupload langsung ke Google Drive.');
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function delete_modul_ajar($id_pembelajaran_mapel, $id_modul)
    {
        ifPermissions('perangkat_pembelajaran_edit');

        $row = $this->perangkat_model->deleteModulAjar($id_modul);
        if ($row && !empty($row->drive_file_id)) {
            $this->load->library('GoogleDrive_Helper');
            $this->googledrive_helper->deleteFile($row->drive_file_id);
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berkas modul ajar berhasil dihapus.');
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function unduh_modul_ajar($id_pembelajaran_mapel, $id_modul)
    {
        ifPermissions('perangkat_pembelajaran_list');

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
        ifPermissions('perangkat_pembelajaran_edit');

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Generate Modul Ajar'));
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        if (!$perangkat || (empty($perangkat->file_tp) && empty($perangkat->file_cp_atp) && empty($perangkat->file_cp))) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Generate Modul Ajar ditolak: Berkas Tujuan Pembelajaran (TP) / CP-ATP belum diunggah.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $html_content = $this->perangkat_model->enforceModulIdentitasHtml($ai_res['html'], $identitas);

        // Buat berkas DOCX Modul Ajar dengan cover template resmi (background cover terlihat jelas)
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

        // Upload to Google Drive and convert to editable Google Doc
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
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function pindai_atp_topics($id_pembelajaran_mapel)
    {
        ifPermissions('perangkat_pembelajaran_list');
        header('Content-Type: application/json');

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            echo json_encode(['status' => false, 'message' => $this->googledrive_helper->getTokenErrorMessage('Pindai topik')]);
            return;
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            echo json_encode(['status' => false, 'message' => 'Data pembelajaran tidak ditemukan.']);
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
        ifPermissions('perangkat_pembelajaran_edit');
        @set_time_limit(300);
        @ini_set('max_execution_time', 300);

        $this->load->library('GoogleDrive_Helper');
        if (!$this->googledrive_helper->isTokenValid()) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', $this->googledrive_helper->getTokenErrorMessage('Generate Modul Ajar Batch'));
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        $perangkat = $this->perangkat_model->getPerangkatByMapel($id_pembelajaran_mapel);
        if (!$perangkat || (empty($perangkat->file_tp) && empty($perangkat->file_cp_atp) && empty($perangkat->file_cp))) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Generate Modul Ajar Batch ditolak: Berkas Tujuan Pembelajaran (TP) / CP-ATP belum diunggah.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $topics = post('topics');
        if (empty($topics) || !is_array($topics)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Tidak ada topik/materi yang dipilih untuk digenerate.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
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

        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function generate_agenda($id_pembelajaran_mapel)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $success = $this->perangkat_model->generateAgenda($id_pembelajaran_mapel);
        if ($success) {
            $this->activity_model->add(logged('name') . ' Generate Agenda Harian untuk #' . $id_pembelajaran_mapel);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Agenda harian berhasil digenerate berdasarkan jadwal dan hari aktif.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal generate agenda harian. Pastikan jadwal pelajaran dan hari aktif telah digenerate.');
        }
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
    }

    public function generate_agenda_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) {
            show_404();
        }

        // Count meetings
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
        }

        $modul_ajar_list = $this->db->get_where('perangkat_pembelajaran_modul_ajar', [
            'id_tahun_pelajaran' => $item->id_tahun_pelajaran,
            'id_tingkat_sekolah' => $item->id_tingkat_sekolah,
            'id_mapel' => $item->id_mapel
        ])->result();

        if (empty($modul_ajar_list)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Gagal generate. Belum ada Modul Ajar / RPP yang terdaftar untuk mata pelajaran ini. Silakan ekstrak materi dari CP ke Modul Ajar terlebih dahulu!');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $success = $this->perangkat_model->generateAgendaAI($id_pembelajaran_mapel, $ai_res);
        if ($success) {
            $this->activity_model->add(logged('name') . ' Generate Agenda Harian via Google AI untuk #' . $id_pembelajaran_mapel);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Agenda harian KBM otomatis berbasis Modul Ajar / RPP aktif (terbagi proporsional) berhasil dibuat oleh Google AI (Gemini Flash).');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyimpan agenda harian hasil AI.');
        }

        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
    }

    public function generate_media_ai($id_pembelajaran_mapel)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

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
        ifPermissions('perangkat_pembelajaran_edit');

        $id_agenda = (int) post('id_agenda');
        if ($id_agenda) {
            $this->db->where('id_agenda', $id_agenda);
            $this->db->where('id_pembelajaran_mapel', $id_pembelajaran_mapel);
            $this->db->update('agenda_pembelajaran', [
                'materi'     => $this->input->post('materi'),
                'kegiatan'   => $this->input->post('kegiatan'),
                'status'     => post('status'),
                'catatan'    => post('catatan'),
                'link_video' => post('link_video') ?: null,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }

        $this->activity_model->add(logged('name') . ' Menyimpan Agenda Harian untuk #' . $id_pembelajaran_mapel);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Agenda harian berhasil disimpan.');
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
    }

    public function salin_perangkat($id_pembelajaran_mapel)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $item = $this->perangkat_model->getPembelajaranMapel($id_pembelajaran_mapel);
        if (!$item) show_404();

        $success = $this->perangkat_model->copyPerangkatFromLastYear($item->id_tahun_pelajaran, $item->id_tingkat_sekolah, $item->id_mapel);
        if ($success) {
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Berkas perangkat pembelajaran berhasil disalin dari tahun lalu.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyalin. Tidak ditemukan berkas perangkat dari tahun lalu.');
        }
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
    }

    public function salin_agenda($id_pembelajaran_mapel)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $source_id = (int) post('source_id');
        if (!$source_id) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Sumber agenda tidak valid.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
        }

        $success = $this->perangkat_model->copyAgendaFromSource($id_pembelajaran_mapel, $source_id);
        if ($success) {
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Isi agenda harian berhasil disalin dari sumber terpilih.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal menyalin agenda. Pastikan sumber agenda terisi.');
        }
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel);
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

    public function agenda()
    {
        ifPermissions('perangkat_pembelajaran_list');

        $this->page_data['page']->title = 'agenda_pembelajaran';
        $this->page_data['page']->titleUrl = 'perangkat_pembelajaran/agenda';
        $this->page_data['page']->subtitle = 'Agenda Pembelajaran';
        $this->page_data['page']->subtitleUrl = 'perangkat_pembelajaran/agenda';

        $ptk_id = null;
        if (logged('role') != '1') {
            $ptk_id = logged('ptk_id');
        }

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
        ifPermissions('perangkat_pembelajaran_list');

        $agenda = $this->perangkat_model->getAgendaDetail($id_agenda);
        if (!$agenda) show_404();

        $this->page_data['page']->title = 'agenda_pembelajaran';
        $this->page_data['page']->titleUrl = 'perangkat_pembelajaran/agenda';
        $this->page_data['page']->subtitle = 'Detail Agenda Pembelajaran';
        $this->page_data['page']->subtitleUrl = 'perangkat_pembelajaran/agenda_detail/' . $id_agenda;

        $this->page_data['agenda'] = $agenda;
        $this->page_data['siswa_presensi'] = $this->perangkat_model->getSiswaAgenda($id_agenda);
        $this->page_data['mismatch_info'] = $this->perangkat_model->checkAgendaJadwalMismatch($agenda);
        $this->load->view('perangkat_pembelajaran/agenda_detail', $this->page_data);
    }

    public function autosave_presensi_siswa($id_agenda)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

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
        ifPermissions('perangkat_pembelajaran_edit');

        $agenda = $this->perangkat_model->getAgendaDetail($id_agenda);
        if (!$agenda) show_404();

        $status    = post('status') ?: 'Terlaksana';
        $hambatan  = post('hambatan');
        $pemecahan = post('pemecahan');

        $this->perangkat_model->updateAgendaStatusCatatan($id_agenda, $status, $hambatan, $hambatan, $pemecahan);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Status pelaksanaan dan catatan tambahan agenda berhasil disimpan.');
        redirect('perangkat_pembelajaran/agenda_detail/' . $id_agenda);
    }

    public function toggle_status_agenda($id_agenda)
    {
        ifPermissions('perangkat_pembelajaran_edit');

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
        redirect($this->agent->referrer() ?: 'perangkat_pembelajaran/agenda');
    }

    public function bulk_update_status_agenda()
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $agenda_ids = $this->input->post('agenda_ids');
        $target_status = $this->input->post('target_status') ?: 'Terlaksana';

        if (empty($agenda_ids) || !is_array($agenda_ids)) {
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Pilih minimal satu agenda untuk diubah statusnya.');
            redirect('perangkat_pembelajaran/agenda');
            return;
        }

        if (!in_array($target_status, ['Terlaksana', 'Belum'], true)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Status target tidak valid.');
            redirect('perangkat_pembelajaran/agenda');
            return;
        }

        $sanitized_ids = array_values(array_unique(array_map('intval', $agenda_ids)));

        $this->db->where_in('id_agenda', $sanitized_ids)
            ->update('agenda_pembelajaran', [
                'status'     => $target_status,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

        $count = count($sanitized_ids);
        $status_label = ($target_status === 'Terlaksana') ? 'Terlaksana' : 'Belum Dilaksanakan';
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', "Berhasil mengubah status {$count} agenda menjadi \"{$status_label}\".");

        $active_tab = ($target_status === 'Terlaksana') ? '#tab-agenda-sudah' : '#tab-agenda-belum';
        redirect('perangkat_pembelajaran/agenda' . $active_tab);
    }

    public function sesuaikan_jadwal_agenda($id_agenda)
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $agenda = $this->perangkat_model->getAgendaDetail($id_agenda);
        if (!$agenda) show_404();

        // Agenda yang sudah terlaksana tidak boleh diubah jadwalnya
        if (!empty($agenda->status) && in_array(strtolower(trim($agenda->status)), ['terlaksana', 'sudah'], true)) {
            $this->load->library('user_agent');
            $this->session->set_flashdata('alert-type', 'warning');
            $this->session->set_flashdata('alert', 'Agenda yang sudah terlaksana tidak dapat diubah jadwalnya.');
            redirect($this->agent->referrer() ?: 'perangkat_pembelajaran/agenda');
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
        redirect($this->agent->referrer() ?: 'perangkat_pembelajaran/agenda');
    }

    public function sync_all_agenda_jadwal()
    {
        postAllowed();
        ifPermissions('perangkat_pembelajaran_edit');

        $id_mapel  = post('id_mapel');
        $id_rombel = post('id_rombel');

        $updated_count = $this->perangkat_model->syncAllAgendaWithMasterJadwal(null, $id_mapel, $id_rombel);

        $this->load->library('user_agent');
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berhasil menyelaraskan ' . $updated_count . ' agenda pembelajaran dengan Jadwal Master KBM.');
        redirect($this->agent->referrer() ?: 'perangkat_pembelajaran/agenda');
    }

    public function ekstrak_materi_cp($id_pembelajaran_mapel)
    {
        ifPermissions('perangkat_pembelajaran_list');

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
                $this->activity_model->add(logged('name') . ' Ekstrak ' . $added_count . ' Materi Modul Ajar dari Bagian E Distribusi Alokasi Waktu untuk #' . $id_pembelajaran_mapel);
                $this->session->set_flashdata('alert-type', 'success');
                $this->session->set_flashdata('alert', "Berhasil mengekstrak {$added_count} Bab/Materi Modul Ajar (Semester Ganjil & Genap) dari data Bagian E. Distribusi Alokasi Waktu!" . ($skipped_count > 0 ? " ({$skipped_count} materi sudah ada sebelumnya)." : ""));
            } else {
                $this->session->set_flashdata('alert-type', 'info');
                $this->session->set_flashdata('alert', "Seluruh {$skipped_count} Bab/Materi dari Bagian E. Distribusi Alokasi Waktu sudah terdaftar pada daftar Modul Ajar.");
            }
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        // Prioritas 2: Fallback ke ekstraksi AI bagian TP untuk berkas unggahan manual tanpa Bagian E
        $this->load->library('GoogleAI_Helper');
        $tp_text = $this->perangkat_model->getTpSectionTextByMapel($id_pembelajaran_mapel);

        if (empty($tp_text)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal mengekstrak materi. Berkas Tujuan Pembelajaran (TP) / CP-ATP atau PROMES belum tersedia.');
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=tahunan');
            return;
        }

        $topics = $this->googleai_helper->extractTopicsFromTp($tp_text, $item->nama_mapel, $item->nama_tingkat);
        if (isset($topics['error'])) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal mengekstrak materi dari Tujuan Pembelajaran (TP) via Google AI: ' . $topics['error']);
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $added_count = 0;
        foreach ($topics as $tp) {
            $label = !empty($tp['judul']) ? $tp['judul'] : 'Modul Ajar';
            $this->perangkat_model->saveModulAjarDraft($id_pembelajaran_mapel, $label);
            $added_count++;
        }

        $this->activity_model->add(logged('name') . ' Ekstrak ' . $added_count . ' Materi Pokok dari TP ke Modul Ajar untuk #' . $id_pembelajaran_mapel);
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berhasil mengekstrak ' . $added_count . ' Materi Pokok dari Tujuan Pembelajaran (TP) ke dalam daftar Modul Ajar! Silakan periksa daftar materinya di bawah.');
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }

    public function generate_modul_single_draft($id_pembelajaran_mapel, $id_modul)
    {
        ifPermissions('perangkat_pembelajaran_edit');
        @set_time_limit(180);
        @ini_set('max_execution_time', 180);

        $is_ajax = ($this->input->is_ajax_request() || $this->input->get('ajax') === '1');
        $respondJson = function ($success, $message, $extra = []) {
            $this->output
                ->set_content_type('application/json', 'utf-8')
                ->set_output(json_encode(array_merge([
                    'success' => (bool) $success,
                    'message' => (string) $message,
                ], $extra), JSON_UNESCAPED_UNICODE));
        };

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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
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
            redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
            return;
        }

        $this->db->where('id_modul', (int)$id_modul)->update('perangkat_pembelajaran_modul_ajar', [
            'nama_file' => $file_name,
            'drive_file_id' => $drive_file_id,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        $this->activity_model->add(logged('name') . ' Generate Modul Ajar AI untuk Topik: ' . $modul->label);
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
        redirect('perangkat_pembelajaran/detail/' . $id_pembelajaran_mapel . '?tab=modul');
    }
}
