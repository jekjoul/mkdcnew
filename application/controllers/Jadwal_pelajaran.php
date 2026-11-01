<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jadwal_pelajaran extends MY_Controller
{
    private $hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function index()
    {
        ifPermissions('jadwal_pelajaran_list');
        $this->loadJadwalIndex('Aktif');
    }

    public function nonaktif()
    {
        $this->loadJadwalIndex('Nonaktif');
    }

    private function loadJadwalIndex($status_tahun)
    {
        $is_nonaktif = $status_tahun !== 'Aktif';
        $this->page_data['page']->title = 'Jadwal Pelajaran';
        $this->page_data['page']->titleUrl = $is_nonaktif ? 'jadwal_pelajaran/nonaktif' : 'jadwal_pelajaran';
        $this->page_data['page']->subtitle = $is_nonaktif ? 'Jadwal Tahun Tidak Aktif' : 'Daftar Versi Jadwal Pelajaran';
        $this->page_data['page']->subtitleUrl = $is_nonaktif ? 'jadwal_pelajaran/nonaktif' : 'jadwal_pelajaran';
        $this->page_data['page']->icon = 'akar-icons:schedule';

        $pembelajaran = $this->getAllPembelajaran($status_tahun);
        $tp_id = !empty($pembelajaran) ? (int)$pembelajaran[0]->id_tahun_pelajaran : 0;

        if ($tp_id <= 0 && !$is_nonaktif) {
            $tp_query = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif']);
            $tp_row = ($tp_query && is_object($tp_query)) ? $tp_query->row() : null;
            if ($tp_row) {
                $tp_id = (int)$tp_row->id_tahun_pelajaran;
            }
        }

        if ($tp_id > 0 && !$is_nonaktif) {
            $this->ensureDefaultHeader($tp_id);
        }

        $headers = [];
        if ($this->db->table_exists('jadwal_pelajaran_header')) {
            $this->db->select('h.*, tp.tahun_pelajaran, tp.semester, (SELECT COUNT(DISTINCT j.id_pembelajaran) FROM jadwal_pelajaran_item j WHERE j.id_jadwal_header = h.id_jadwal_header) as total_kelas, (SELECT COUNT(*) FROM jadwal_pelajaran_item j WHERE j.id_jadwal_header = h.id_jadwal_header) as total_slot');
            $this->db->from('jadwal_pelajaran_header h');
            $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = h.id_tahun_pelajaran', 'left');
            if ($status_tahun === 'Aktif') {
                $this->db->where('tp.status', 'Aktif');
            } else {
                $this->db->where('tp.status !=', 'Aktif');
            }
            $this->db->order_by('FIELD(h.status, "Aktif", "Draft", "Nonaktif")', '', false);
            $this->db->order_by('h.tanggal_mulai_efektif', 'DESC');
            $this->db->order_by('h.id_jadwal_header', 'DESC');
            $headers_query = $this->db->get();
            $headers = ($headers_query && is_object($headers_query)) ? $headers_query->result() : [];
            foreach ($headers as $h) {
                $h->is_expired = $this->isHeaderExpired($h);
            }
        }

        $this->page_data['pembelajaran'] = $pembelajaran;
        $this->page_data['headers'] = $headers;
        $this->page_data['settings'] = $this->getSettings(0);
        $this->page_data['menit_jp'] = $this->getMenitJp($this->page_data['settings']);
        $this->page_data['is_nonaktif'] = $is_nonaktif;

        $this->load->view('jadwal_pelajaran/list', $this->page_data);
    }

    public function tambah_versi()
    {
        postAllowed();
        $pembelajaran = $this->getAllPembelajaran('Aktif');
        $tp_id = !empty($pembelajaran) ? (int)$pembelajaran[0]->id_tahun_pelajaran : 0;

        if ($tp_id <= 0) {
            $tp_query = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif']);
            $tp_row = ($tp_query && is_object($tp_query)) ? $tp_query->row() : null;
            if ($tp_row) {
                $tp_id = (int)$tp_row->id_tahun_pelajaran;
            }
        }

        if ($tp_id <= 0) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Tidak ditemukan Tahun Pelajaran aktif.');
            redirect('jadwal_pelajaran');
        }

        $nama_jadwal = trim(post('nama_jadwal'));
        $tanggal_mulai_efektif = post('tanggal_mulai_efektif') ?: date('Y-m-d');
        $keterangan = trim(post('keterangan'));

        $this->db->insert('jadwal_pelajaran_header', [
            'id_tahun_pelajaran' => $tp_id,
            'nama_jadwal' => $nama_jadwal ?: 'Versi Jadwal Baru',
            'status' => 'Draft',
            'tanggal_mulai_efektif' => $tanggal_mulai_efektif,
            'keterangan' => $keterangan,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        $new_id = $this->db->insert_id();

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Rancangan Versi Jadwal Baru berhasil ditambahkan! Silakan susun slot jam mengajar.');
        redirect('jadwal_pelajaran/semua/' . $new_id);
    }

    public function edit_versi($id_jadwal_header)
    {
        postAllowed();
        $id_jadwal_header = (int) $id_jadwal_header;
        $header = $this->db->get_where('jadwal_pelajaran_header', ['id_jadwal_header' => $id_jadwal_header])->row();
        if (!$header) {
            show_404();
        }

        $nama_jadwal = trim(post('nama_jadwal'));
        $tanggal_mulai_efektif = post('tanggal_mulai_efektif');
        $keterangan = trim(post('keterangan'));

        $this->db->where('id_jadwal_header', $id_jadwal_header);
        $this->db->update('jadwal_pelajaran_header', [
            'nama_jadwal' => $nama_jadwal,
            'tanggal_mulai_efektif' => $tanggal_mulai_efektif,
            'keterangan' => $keterangan,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        // Sinkronkan tanggal_akhir_efektif antar versi jadwal agar tidak ada celah tanggal (gap) atau tumpang tindih
        $this->syncHeaderEffectiveRanges((int)$header->id_tahun_pelajaran);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Informasi versi jadwal berhasil diperbarui.');
        redirect('jadwal_pelajaran');
    }

    public function hapus_versi($id_jadwal_header)
    {
        postAllowed();
        $id_jadwal_header = (int) $id_jadwal_header;
        $header_query = $this->db->get_where('jadwal_pelajaran_header', ['id_jadwal_header' => $id_jadwal_header]);
        $header = ($header_query && is_object($header_query)) ? $header_query->row() : null;

        if ($header && $header->status !== 'Aktif') {
            $tp_id = (int)$header->id_tahun_pelajaran;
            $this->db->delete('jadwal_pelajaran_item', ['id_jadwal_header' => $id_jadwal_header]);
            $this->db->delete('jadwal_pelajaran_header', ['id_jadwal_header' => $id_jadwal_header]);
            $this->syncHeaderEffectiveRanges($tp_id);
            $this->session->set_flashdata('alert-type', 'success');
            $this->session->set_flashdata('alert', 'Versi jadwal berhasil dihapus.');
        } else {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Versi jadwal yang sedang Aktif tidak dapat dihapus. Nonaktifkan atau aktifkan versi lain terlebih dahulu.');
        }
        redirect('jadwal_pelajaran');
    }

    public function salin_versi($id_jadwal_header)
    {
        postAllowed();
        $source_query = $this->db->get_where('jadwal_pelajaran_header', ['id_jadwal_header' => (int)$id_jadwal_header]);
        $source = ($source_query && is_object($source_query)) ? $source_query->row() : null;
        if (!$source) show_404();

        $nama_jadwal = trim(post('nama_jadwal')) ?: ('Salinan ' . $source->nama_jadwal);
        $tanggal_mulai_efektif = post('tanggal_mulai_efektif') ?: date('Y-m-d');
        $keterangan = trim(post('keterangan'));
        if ($keterangan === '') {
            $keterangan = 'Disalin dari ' . $source->nama_jadwal;
        }

        $this->db->insert('jadwal_pelajaran_header', [
            'id_tahun_pelajaran' => $source->id_tahun_pelajaran,
            'nama_jadwal' => $nama_jadwal,
            'status' => 'Draft',
            'tanggal_mulai_efektif' => $tanggal_mulai_efektif,
            'keterangan' => $keterangan,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        $new_id = $this->db->insert_id();

        // Petakan mapel aktif saat ini untuk menyalin id_ptk terbaru ke Draft baru
        $pm_active_map = [];
        if ($this->db->table_exists('pembelajaran_mapel')) {
            $pm_rows = $this->db->get('pembelajaran_mapel')->result();
            foreach ($pm_rows as $pmr) {
                $pm_active_map[(int)$pmr->id_pembelajaran][(int)$pmr->id_mapel] = $pmr;
            }
        }

        $items_query = $this->db->get_where('jadwal_pelajaran_item', ['id_jadwal_header' => (int)$id_jadwal_header]);
        $items = ($items_query && is_object($items_query)) ? $items_query->result() : [];
        foreach ($items as $item) {
            $id_pem = (int)$item->id_pembelajaran;
            $id_map = (int)$item->id_mapel;
            $pm_curr = isset($pm_active_map[$id_pem][$id_map]) ? $pm_active_map[$id_pem][$id_map] : null;

            // Jika mapel pada jadwal sumber sudah dinonaktifkan (jumlah_jam <= 0) di pembelajaran_mapel,
            // jangan salin mapel nonaktif ke Draft baru agar slot tersebut kosong dan siap diisi mapel baru
            if (!$pm_curr || (int)$pm_curr->jumlah_jam <= 0) {
                continue;
            }

            $ptk_id = !empty($pm_curr->id_ptk) ? (int)$pm_curr->id_ptk : (!empty($item->id_ptk) ? (int)$item->id_ptk : null);

            $this->db->insert('jadwal_pelajaran_item', [
                'id_jadwal_header' => $new_id,
                'id_pembelajaran' => $id_pem,
                'hari' => $item->hari,
                'slot_ke' => $item->slot_ke,
                'id_mapel' => $id_map,
                'id_ptk' => $ptk_id,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Versi Jadwal berhasil diduplikasi menjadi Draft baru.');
        redirect('jadwal_pelajaran/semua/' . $new_id);
    }

    public function isHeaderExpired($header)
    {
        if (!$header || !is_object($header)) {
            return false;
        }

        if ($header->status === 'Aktif') {
            return false;
        }

        $today = date('Y-m-d');

        if (!empty($header->tanggal_akhir_efektif) && $header->tanggal_akhir_efektif < $today) {
            return true;
        }

        if ($header->status === 'Nonaktif' && !empty($header->tanggal_mulai_efektif) && $header->tanggal_mulai_efektif < $today) {
            return true;
        }

        return false;
    }

    public function aktifkan_versi($id_jadwal_header)
    {
        postAllowed();
        $id_jadwal_header = (int) $id_jadwal_header;
        $target_query = $this->db->get_where('jadwal_pelajaran_header', ['id_jadwal_header' => $id_jadwal_header]);
        $target = ($target_query && is_object($target_query)) ? $target_query->row() : null;

        if (!$target) {
            show_404();
        }

        if ($this->isHeaderExpired($target)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Gagal! Versi jadwal "' . html_escape($target->nama_jadwal) . '" tidak dapat diaktifkan kembali karena rentang waktu efektifnya sudah lewat (arsip).');
            redirect('jadwal_pelajaran');
            return;
        }

        $tgl_mulai_target = !empty($target->tanggal_mulai_efektif) ? $target->tanggal_mulai_efektif : date('Y-m-d');
        $tgl_akhir_prev = date('Y-m-d', strtotime($tgl_mulai_target . ' -1 day'));

        // Auto-close currently active headers for the same school year (tanpa mengubah item jadwal lama sedikitpun)
        $active_query = $this->db->get_where('jadwal_pelajaran_header', [
            'id_tahun_pelajaran' => $target->id_tahun_pelajaran,
            'status' => 'Aktif',
            'id_jadwal_header !=' => $id_jadwal_header
        ]);
        $active_headers = ($active_query && is_object($active_query)) ? $active_query->result() : [];

        foreach ($active_headers as $ah) {
            // Pastikan item pada jadwal lama memiliki snapshot id_ptk sebelum diarsipkan
            $this->backfillJadwalItemPtk((int)$ah->id_jadwal_header);

            $this->db->where('id_jadwal_header', $ah->id_jadwal_header);
            $this->db->update('jadwal_pelajaran_header', [
                'status' => 'Nonaktif',
                'tanggal_akhir_efektif' => $tgl_akhir_prev,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }

        // Activate target header
        $this->db->where('id_jadwal_header', $id_jadwal_header);
        $this->db->update('jadwal_pelajaran_header', [
            'status' => 'Aktif',
            'tanggal_mulai_efektif' => $tgl_mulai_target,
            'tanggal_akhir_efektif' => null,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        // Pastikan item pada jadwal baru yang diaktifkan juga tersinkron id_ptk-nya
        $this->backfillJadwalItemPtk($id_jadwal_header);

        // Sinkronkan rentang tanggal efektif seluruh versi di tahun pelajaran ini
        $this->syncHeaderEffectiveRanges((int)$target->id_tahun_pelajaran);

        // Auto-sync agendas starting from effective date forward
        $this->load->model('Agenda_pembelajaran_model', 'agenda_model');
        $pm_query = $this->db->select('id_pembelajaran_mapel')->from('pembelajaran_mapel pm')
            ->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran')
            ->where('p.status', 'Aktif')
            ->where('pm.jumlah_jam >', 0)
            ->get();
        $active_pm = ($pm_query && is_object($pm_query)) ? $pm_query->result() : [];

        foreach ($active_pm as $pm) {
            $this->agenda_model->syncSchedule($pm->id_pembelajaran_mapel, $tgl_mulai_target);
        }

        // Push notifikasi kategori 'jadwal' ke seluruh Guru yang memiliki jam mengajar di jadwal baru
        if (function_exists('push_notif_ptk')) {
            $ptk_jadwal = $this->db->select('DISTINCT COALESCE(NULLIF(j.id_ptk, 0), NULLIF(pm.id_ptk, 0)) AS id_ptk_guru, COUNT(j.id_jadwal) AS total_jp', false)
                ->from('jadwal_pelajaran_item j')
                ->join('pembelajaran_mapel pm', 'pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel', 'left')
                ->where('j.id_jadwal_header', (int)$id_jadwal_header)
                ->group_by('id_ptk_guru')
                ->get()
                ->result();

            foreach ($ptk_jadwal as $pj) {
                $id_guru = (int)$pj->id_ptk_guru;
                if ($id_guru > 0) {
                    push_notif_ptk($id_guru, [
                        'kategori' => 'jadwal',
                        'tipe'     => 'revisi_jadwal',
                        'judul'    => 'Jadwal Mengajar Baru Aktif: ' . $target->nama_jadwal,
                        'pesan'    => 'Versi jadwal "' . $target->nama_jadwal . '" telah diaktifkan mulai ' . date('d/m/Y', strtotime($tgl_mulai_target)) . ' (Total beban mengajar Anda: ' . (int)$pj->total_jp . ' JP/minggu).',
                        'tautan'   => 'guru',
                        'icon'     => 'solar:calendar-mark-bold',
                        'warna'    => 'info',
                        'ref_id'   => 'jadwal_aktif_h' . (int)$id_jadwal_header . '_' . $tgl_mulai_target . '_ptk_' . $id_guru,
                    ]);
                }
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Versi Jadwal "' . html_escape($target->nama_jadwal) . '" berhasil diaktifkan! Berlaku efektif mulai ' . date('d M Y', strtotime($tgl_mulai_target)) . '. Jadwal lama sebelum tanggal tersebut tetap terjaga dan tidak berubah.');
        redirect('jadwal_pelajaran');
    }

    private function syncHeaderEffectiveRanges($id_tahun_pelajaran)
    {
        if ($id_tahun_pelajaran <= 0 || !$this->db->table_exists('jadwal_pelajaran_header')) {
            return;
        }

        $headers = $this->db->where('id_tahun_pelajaran', (int)$id_tahun_pelajaran)
            ->where_in('status', ['Aktif', 'Nonaktif'])
            ->order_by('tanggal_mulai_efektif', 'ASC')
            ->order_by("CASE WHEN status = 'Nonaktif' THEN 1 ELSE 2 END", 'ASC', false)
            ->order_by('id_jadwal_header', 'ASC')
            ->get('jadwal_pelajaran_header')
            ->result();

        $count = count($headers);
        if ($count === 0) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $curr = $headers[$i];
            if ($curr->status === 'Aktif' && $i === $count - 1) {
                if ($curr->tanggal_akhir_efektif !== null) {
                    $this->db->where('id_jadwal_header', $curr->id_jadwal_header)
                        ->update('jadwal_pelajaran_header', ['tanggal_akhir_efektif' => null]);
                }
            } elseif ($i < $count - 1) {
                $next = $headers[$i + 1];
                if (!empty($next->tanggal_mulai_efektif)) {
                    $expected_end = date('Y-m-d', strtotime($next->tanggal_mulai_efektif . ' -1 day'));
                    if (!empty($curr->tanggal_mulai_efektif) && $expected_end < $curr->tanggal_mulai_efektif) {
                        $expected_end = $curr->tanggal_mulai_efektif;
                    }
                    if ($curr->tanggal_akhir_efektif !== $expected_end) {
                        $this->db->where('id_jadwal_header', $curr->id_jadwal_header)
                            ->update('jadwal_pelajaran_header', ['tanggal_akhir_efektif' => $expected_end]);
                    }
                }
            }
        }
    }

    public function waktu()
    {
        $this->page_data['page']->title = 'Jadwal Pelajaran';
        $this->page_data['page']->titleUrl = 'jadwal_pelajaran';
        $this->page_data['page']->subtitle = 'Atur Waktu Mingguan';
        $this->page_data['page']->subtitleUrl = 'jadwal_pelajaran/waktu';
        $this->page_data['page']->icon = 'akar-icons:schedule';

        $settings = $this->getSettings(0);
        $this->page_data['hari'] = $this->hari;
        $this->page_data['settings'] = $settings;
        $this->page_data['menit_jp'] = $this->getMenitJp($settings);

        $this->load->view('jadwal_pelajaran/waktu', $this->page_data);
    }

    public function simpan_waktu()
    {
        postAllowed();
        $this->saveSettings(0);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Kerangka waktu mingguan berhasil disimpan');
        redirect('jadwal_pelajaran');
    }

    public function semua($id_jadwal_header = 0)
    {
        $id_jadwal_header = (int) $id_jadwal_header;
        $pembelajaran = $this->getAllPembelajaran('Aktif');
        $tp_id = !empty($pembelajaran) ? (int)$pembelajaran[0]->id_tahun_pelajaran : 0;

        if ($tp_id <= 0) {
            $tp_query = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif']);
            $tp_row = ($tp_query && is_object($tp_query)) ? $tp_query->row() : null;
            if ($tp_row) {
                $tp_id = (int)$tp_row->id_tahun_pelajaran;
            }
        }

        if ($id_jadwal_header <= 0) {
            $id_jadwal_header = $this->ensureDefaultHeader($tp_id);
        }

        $header_query = $this->db->get_where('jadwal_pelajaran_header', ['id_jadwal_header' => $id_jadwal_header]);
        $header = ($header_query && is_object($header_query)) ? $header_query->row() : null;

        if (!$header) {
            show_404();
        }

        $this->page_data['page']->title = 'Jadwal Pelajaran';
        $this->page_data['page']->titleUrl = 'jadwal_pelajaran';
        $this->page_data['page']->subtitle = 'Susun Jadwal: ' . $header->nama_jadwal;
        $this->page_data['page']->subtitleUrl = 'jadwal_pelajaran/semua/' . $id_jadwal_header;
        $this->page_data['icon'] = 'akar-icons:schedule';

        $is_expired = $this->isHeaderExpired($header);
        $force_edit = ((int)$this->input->get('edit') === 1) && ($header->status === 'Aktif') && !$is_expired;
        $is_locked  = ($header->status !== 'Draft' && !$force_edit) || $is_expired;

        $settings = $this->getSettings(0);
        $mapel_by_pembelajaran = [];
        $mapel_lookup_by_pembelajaran = [];
        $items = [];

        foreach ($pembelajaran as $row) {
            $id_pem = (int)$row->id_pembelajaran;
            // Bank Mapel (untuk drag & drop) hanya menampilkan mapel aktif (jumlah_jam > 0)
            $mapel_by_pembelajaran[$id_pem] = $this->getMapelPembelajaran($id_pem);
            // Lookup Mapel untuk sel tabel jadwal mencakup juga mapel historis pada header ini agar di jadwal lama mapel yang diganti tidak pernah hilang
            $mapel_lookup_by_pembelajaran[$id_pem] = $this->getMapelLookupForHeader($id_pem, $id_jadwal_header, $header->status, $is_locked);
            $items[$id_pem] = $this->getItemsByHeader($id_pem, $id_jadwal_header, $settings, $is_locked, $mapel_by_pembelajaran[$id_pem]);
        }

        $teachers_query = $this->db->where('status_keaktifan', 'Aktif')->order_by('nama_ptk', 'ASC')->get('ptk');
        $teachers = ($teachers_query && is_object($teachers_query)) ? $teachers_query->result() : [];

        $this->page_data['header'] = $header;
        $this->page_data['is_locked'] = $is_locked;
        $this->page_data['is_expired'] = $is_expired;
        $this->page_data['force_edit'] = $force_edit;
        $this->page_data['id_jadwal_header'] = $id_jadwal_header;
        $this->page_data['hari'] = $this->hari;
        $this->page_data['settings'] = $settings;
        $this->page_data['menit_jp'] = $this->getMenitJp($settings);
        $this->page_data['pembelajaran'] = $pembelajaran;
        $this->page_data['mapel_by_pembelajaran'] = $mapel_by_pembelajaran;
        $this->page_data['mapel_lookup_by_pembelajaran'] = $mapel_lookup_by_pembelajaran;
        $this->page_data['items'] = $items;
        $this->page_data['teachers'] = $teachers;

        $this->load->view('jadwal_pelajaran/semua', $this->page_data);
    }

    public function print_semua($id_jadwal_header = 0)
    {
        if (!logged('id')) {
            redirect('login');
        }

        $id_jadwal_header = (int) $id_jadwal_header;
        $pembelajaran = $this->getAllPembelajaran('Aktif');
        $tp_id = !empty($pembelajaran) ? (int)$pembelajaran[0]->id_tahun_pelajaran : 0;

        if ($tp_id <= 0) {
            $tp_query = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif']);
            $tp_row = ($tp_query && is_object($tp_query)) ? $tp_query->row() : null;
            if ($tp_row) {
                $tp_id = (int)$tp_row->id_tahun_pelajaran;
            }
        }

        if ($id_jadwal_header <= 0) {
            $id_jadwal_header = $this->ensureDefaultHeader($tp_id);
        }

        $header_query = $this->db->get_where('jadwal_pelajaran_header', ['id_jadwal_header' => $id_jadwal_header]);
        $header = ($header_query && is_object($header_query)) ? $header_query->row() : null;
        $settings = $this->getSettings(0);
        $mapel_by_pembelajaran = [];
        $items = [];

        foreach ($pembelajaran as $row) {
            $id_pem = (int)$row->id_pembelajaran;
            $lookup = $this->getMapelLookupForHeader($id_pem, $id_jadwal_header, $header ? $header->status : 'Aktif', true);
            $mapel_by_pembelajaran[$id_pem] = array_values($lookup);
            $items[$id_pem] = $this->getItemsByHeader($id_pem, $id_jadwal_header, $settings, true);
        }

        $teachers_query = $this->db->where('status_keaktifan', 'Aktif')->order_by('nama_ptk', 'ASC')->get('ptk');
        $teachers = ($teachers_query && is_object($teachers_query)) ? $teachers_query->result() : [];

        $this->page_data['header'] = $header;
        $this->page_data['hari'] = $this->hari;
        $this->page_data['settings'] = $settings;
        $this->page_data['menit_jp'] = $this->getMenitJp($settings);
        $this->page_data['pembelajaran'] = $pembelajaran;
        $this->page_data['mapel_by_pembelajaran'] = $mapel_by_pembelajaran;
        $this->page_data['items'] = $items;
        $this->page_data['teachers'] = $teachers;

        $this->load->view('jadwal_pelajaran/print_semua', $this->page_data);
    }

    public function simpan_semua($id_jadwal_header = 0)
    {
        postAllowed();

        $id_jadwal_header = (int) $id_jadwal_header;
        if ($id_jadwal_header <= 0) {
            $pembelajaran = $this->getAllPembelajaran('Aktif');
            $tp_id = !empty($pembelajaran) ? (int)$pembelajaran[0]->id_tahun_pelajaran : 0;
            $id_jadwal_header = $this->ensureDefaultHeader($tp_id);
        }

        $header_query = $this->db->get_where('jadwal_pelajaran_header', ['id_jadwal_header' => $id_jadwal_header]);
        $header = ($header_query && is_object($header_query)) ? $header_query->row() : null;
        if (!$header) show_404();

        // Validasi Proteksi: Jadwal Lama (Nonaktif / Expired) TIDAK BOLEH diedit sama sekali
        if ($header->status === 'Nonaktif' || $this->isHeaderExpired($header)) {
            $this->session->set_flashdata('alert-type', 'danger');
            $this->session->set_flashdata('alert', 'Versi Jadwal Arsip/Lama terkunci (Read-Only) dan tidak boleh diubah. Gunakan versi jadwal baru.');
            redirect('jadwal_pelajaran/semua/' . $id_jadwal_header);
            return;
        }

        $pembelajaran = $this->getAllPembelajaran('Aktif');
        $valid_ids = [];
        $mapel_limits = [];
        $mapel_ptk_map = [];
        foreach ($pembelajaran as $row) {
            $id_pem = (int) $row->id_pembelajaran;
            $valid_ids[] = $id_pem;
            foreach ($this->getMapelPembelajaran($id_pem) as $mapel) {
                $mapel_limits[$id_pem][(int)$mapel->id_mapel] = max(1, (int) $mapel->jumlah_jam);
                $mapel_ptk_map[$id_pem][(int)$mapel->id_mapel] = !empty($mapel->id_ptk) ? (int)$mapel->id_ptk : null;
            }
        }

        $jadwal = $this->input->post('jadwal');
        $pakai = [];
        $insert = [];
        if (is_array($jadwal)) {
            foreach ($jadwal as $id_pembelajaran => $days) {
                $id_pembelajaran = (int) $id_pembelajaran;
                if (!in_array($id_pembelajaran, $valid_ids, true) || !is_array($days)) {
                    continue;
                }

                foreach ($days as $hari => $slots) {
                    if (!in_array($hari, $this->hari, true) || !is_array($slots)) {
                        continue;
                    }

                    foreach ($slots as $slot_ke => $id_mapel) {
                        $slot_ke = (int) $slot_ke;
                        $id_mapel = (int) $id_mapel;
                        if ($slot_ke <= 0 || $id_mapel <= 0 || empty($mapel_limits[$id_pembelajaran][$id_mapel])) {
                            continue;
                        }

                        $key = $id_pembelajaran . '-' . $id_mapel;
                        $pakai[$key] = isset($pakai[$key]) ? $pakai[$key] + 1 : 1;
                        if ($pakai[$key] > $mapel_limits[$id_pembelajaran][$id_mapel]) {
                            continue;
                        }

                        $insert[] = [
                            'id_jadwal_header' => $id_jadwal_header,
                            'id_pembelajaran' => $id_pembelajaran,
                            'hari' => $hari,
                            'slot_ke' => $slot_ke,
                            'id_mapel' => $id_mapel,
                            'id_ptk' => $mapel_ptk_map[$id_pembelajaran][$id_mapel] ?? null,
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                    }
                }
            }
        }

        if (!empty($valid_ids)) {
            $this->db->where_in('id_pembelajaran', $valid_ids);
            $this->db->where('id_jadwal_header', $id_jadwal_header);
            $this->db->delete('jadwal_pelajaran_item');
        }

        foreach ($insert as $row) {
            $this->db->insert('jadwal_pelajaran_item', $row);
        }

        // Update header timestamp
        $this->db->where('id_jadwal_header', $id_jadwal_header)->update('jadwal_pelajaran_header', ['updated_at' => date('Y-m-d H:i:s')]);

        // If this header is active, trigger agenda auto-sync from effective date forward
        if ($header->status === 'Aktif') {
            $this->load->model('Agenda_pembelajaran_model', 'agenda_model');
            $pm_query = $this->db->select('id_pembelajaran_mapel')->from('pembelajaran_mapel pm')
                ->join('pembelajaran p', 'p.id_pembelajaran = pm.id_pembelajaran')
                ->where('p.status', 'Aktif')
                ->where('pm.jumlah_jam >', 0)
                ->get();
            $active_pm = ($pm_query && is_object($pm_query)) ? $pm_query->result() : [];

            foreach ($active_pm as $pm) {
                $this->agenda_model->syncSchedule($pm->id_pembelajaran_mapel, $header->tanggal_mulai_efektif);
            }
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Susunan jadwal mingguan untuk "' . html_escape($header->nama_jadwal) . '" berhasil disimpan.');
        $redirect_suffix = ($header->status === 'Aktif') ? '?edit=1' : '';
        redirect('jadwal_pelajaran/semua/' . $id_jadwal_header . $redirect_suffix);
    }

    public function atur($id_pembelajaran)
    {
        redirect('jadwal_pelajaran');
    }

    public function generate_otomatis()
    {
        ifPermissions('jadwal_pelajaran_list');

        $settings = $this->getSettings(0);
        $pembelajaran = $this->getAllPembelajaran('Aktif');

        $hasil_jadwal = [];
        $guru_busy = [];

        foreach ($pembelajaran as $kelas) {
            $hasil_jadwal[$kelas->id_pembelajaran] = [];
            foreach ($this->hari as $hari) {
                if (!empty($settings[$hari]['aktif'])) {
                    $hasil_jadwal[$kelas->id_pembelajaran][$hari] = [];
                    $jumlah_jp = (int) $settings[$hari]['jumlah_jp'];
                    for ($slot = 1; $slot <= $jumlah_jp; $slot++) {
                        $hasil_jadwal[$kelas->id_pembelajaran][$hari][$slot] = null;
                    }
                }
            }
        }

        $daftar_tugas = [];
        foreach ($pembelajaran as $kelas) {
            $mapel_list = $this->getMapelPembelajaran($kelas->id_pembelajaran);
            foreach ($mapel_list as $m) {
                $jumlah_jam = (int) $m->jumlah_jam;
                if ($jumlah_jam <= 0) continue;

                $blok_list = [];
                while ($jumlah_jam > 0) {
                    if ($jumlah_jam >= 4) {
                        $blok_list[] = 2;
                        $jumlah_jam -= 2;
                    } else if ($jumlah_jam == 3) {
                        $blok_list[] = 3;
                        $jumlah_jam -= 3;
                    } else if ($jumlah_jam == 2) {
                        $blok_list[] = 2;
                        $jumlah_jam -= 2;
                    } else {
                        $blok_list[] = 1;
                        $jumlah_jam -= 1;
                    }
                }

                foreach ($blok_list as $ukuran_blok) {
                    $daftar_tugas[] = [
                        'id_pembelajaran' => $kelas->id_pembelajaran,
                        'id_mapel' => $m->id_mapel,
                        'id_ptk' => (int) $m->id_ptk,
                        'ukuran_blok' => $ukuran_blok,
                    ];
                }
            }
        }

        usort($daftar_tugas, function($a, $b) {
            return $b['ukuran_blok'] - $a['ukuran_blok'];
        });

        foreach ($daftar_tugas as $tugas) {
            $terpasang = false;
            $id_pem = $tugas['id_pembelajaran'];
            $id_mapel = $tugas['id_mapel'];
            $id_ptk = $tugas['id_ptk'];
            $ukuran = $tugas['ukuran_blok'];

            $daftar_hari_acak = $this->hari;
            shuffle($daftar_hari_acak);

            foreach ($daftar_hari_acak as $hari) {
                if (!isset($hasil_jadwal[$id_pem][$hari])) continue;

                $max_slot = (int) $settings[$hari]['jumlah_jp'];
                for ($slot = 1; $slot <= ($max_slot - $ukuran + 1); $slot++) {
                    $bisa_dipasang = true;
                    for ($offset = 0; $offset < $ukuran; $offset++) {
                        $s_cek = $slot + $offset;
                        if ($hasil_jadwal[$id_pem][$hari][$s_cek] !== null) {
                            $bisa_dipasang = false;
                            break;
                        }
                        if ($id_ptk > 0 && !empty($guru_busy[$hari][$s_cek][$id_ptk])) {
                            $bisa_dipasang = false;
                            break;
                        }
                    }

                    if ($bisa_dipasang) {
                        for ($offset = 0; $offset < $ukuran; $offset++) {
                            $s_pasang = $slot + $offset;
                            $hasil_jadwal[$id_pem][$hari][$s_pasang] = $id_mapel;
                            if ($id_ptk > 0) {
                                $guru_busy[$hari][$s_pasang][$id_ptk] = true;
                            }
                        }
                        $terpasang = true;
                        break;
                    }
                }
                if ($terpasang) break;
            }
        }

        $flat_result = [];
        foreach ($hasil_jadwal as $id_pem => $days) {
            foreach ($days as $hari => $slots) {
                foreach ($slots as $slot_ke => $id_mapel) {
                    if ($id_mapel !== null) {
                        $flat_result[] = [
                            'id_pembelajaran' => $id_pem,
                            'hari' => $hari,
                            'slot_ke' => $slot_ke,
                            'id_mapel' => $id_mapel,
                        ];
                    }
                }
            }
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => 'success',
                'data' => $flat_result,
            ]));
    }

    private function ensureDefaultHeader($id_tahun_pelajaran)
    {
        if ($id_tahun_pelajaran <= 0) return 0;
        if (!$this->db->table_exists('jadwal_pelajaran_header')) return 0;

        // Utamakan jadwal yang sedang Aktif (bukan jadwal Nonaktif/lama)
        $existing_query = $this->db->where('id_tahun_pelajaran', $id_tahun_pelajaran)
            ->order_by('FIELD(status, "Aktif", "Draft", "Nonaktif")', '', false)
            ->order_by('tanggal_mulai_efektif', 'DESC')
            ->order_by('id_jadwal_header', 'DESC')
            ->get('jadwal_pelajaran_header');
        $existing = ($existing_query && is_object($existing_query)) ? $existing_query->row() : null;

        if (!$existing) {
            $this->db->insert('jadwal_pelajaran_header', [
                'id_tahun_pelajaran' => $id_tahun_pelajaran,
                'nama_jadwal' => 'Jadwal Mingguan Utama',
                'status' => 'Aktif',
                'tanggal_mulai_efektif' => date('Y-m-d'),
                'keterangan' => 'Jadwal pelajaran utama semester ini',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            $new_id = $this->db->insert_id();

            // Migrate any unlinked items to new_id
            if ($this->db->table_exists('jadwal_pelajaran_item')) {
                $this->db->where('id_jadwal_header', 0)->or_where('id_jadwal_header IS NULL', NULL, false)->update('jadwal_pelajaran_item', ['id_jadwal_header' => $new_id]);
            }
            return $new_id;
        }

        return (int)$existing->id_jadwal_header;
    }

    private function getItemsByHeader($id_pembelajaran, $id_jadwal_header, $settings = null, $is_locked = true, $active_mapels = null)
    {
        $items = [];
        if (!$this->db->table_exists('jadwal_pelajaran_item')) {
            return $items;
        }

        $active_mapel_ids = null;
        if (!$is_locked && is_array($active_mapels)) {
            $active_mapel_ids = [];
            foreach ($active_mapels as $am) {
                if ((int)$am->jumlah_jam > 0) {
                    $active_mapel_ids[(int)$am->id_mapel] = true;
                }
            }
        }

        $this->db->where('id_pembelajaran', $id_pembelajaran);
        $this->db->where('id_jadwal_header', $id_jadwal_header);
        $rows_query = $this->db->get('jadwal_pelajaran_item');
        $rows = ($rows_query && is_object($rows_query)) ? $rows_query->result() : [];

        foreach ($rows as $row) {
            if ($settings !== null) {
                if (isset($settings[$row->hari]['aktif']) && $settings[$row->hari]['aktif'] === false) {
                    continue;
                }
            }
            $id_mapel = (int) $row->id_mapel;
            // Jika sedang dalam mode susun jadwal (Draft / Edit), jangan sisakan hidden input untuk mapel yang sudah dinonaktifkan
            if ($active_mapel_ids !== null && !isset($active_mapel_ids[$id_mapel])) {
                continue;
            }
            $items[$row->hari][(int) $row->slot_ke] = $id_mapel;
        }

        return $items;
    }

    private function getAllPembelajaran($status_tahun = 'Aktif')
    {
        if (!$this->db->table_exists('pembelajaran')) {
            return [];
        }

        $this->db->select('p.*, l.nama_lembaga, l.nama_lembaga_singkat, t.nama_tingkat, t.tingkat_angka, r.nama_rombel, tp.tahun_pelajaran, tp.semester, w.nama_ptk as nama_wali_kelas, COUNT(DISTINCT ps.peserta_didik_id) as jumlah_siswa');
        $this->db->from('pembelajaran p');
        $this->db->join('lembaga l', 'l.id_lembaga = p.id_lembaga', 'left');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel', 'left');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran', 'left');
        $this->db->join('ptk w', 'w.id_ptk = p.id_ptk_wali', 'left');
        $this->db->join('pembelajaran_siswa ps', 'ps.id_pembelajaran = p.id_pembelajaran', 'left');

        if ($status_tahun === 'Aktif') {
            $this->db->where('tp.status', 'Aktif');
            $this->db->where('p.status', 'Aktif');
        } else {
            $this->db->group_start();
            $this->db->where('tp.status !=', 'Aktif');
            $this->db->or_where('p.status !=', 'Aktif');
            $this->db->group_end();
        }

        $this->db->group_by('p.id_pembelajaran');
        $this->db->order_by('t.tingkat_angka', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');
        $query = $this->db->get();

        if ($query && is_object($query)) {
            return $query->result();
        }

        return [];
    }

    private function getMapelPembelajaran($id_pembelajaran)
    {
        if (!$this->db->table_exists('pembelajaran_mapel')) {
            return [];
        }

        $this->db->select('pm.*, m.nama_mapel, m.mapel_singkat, ptk.nama_ptk, ptk.niy');
        $this->db->from('pembelajaran_mapel pm');
        $this->db->join('mapel m', 'm.id_mapel = pm.id_mapel', 'left');
        $this->db->join('ptk', 'ptk.id_ptk = pm.id_ptk', 'left');
        $this->db->where('pm.id_pembelajaran', $id_pembelajaran);
        $this->db->where('pm.jumlah_jam >', 0);
        $this->db->order_by('m.nama_mapel', 'ASC');
        $query = $this->db->get();

        return ($query && is_object($query)) ? $query->result() : [];
    }

    /**
     * Mengambil lookup mapel untuk suatu versi jadwal (termasuk mapel historis yang ada di jadwal_pelajaran_item
     * meskipun saat ini jumlah_jam = 0 atau sudah diganti di pembelajaran_mapel, serta menggunakan guru historis j.id_ptk untuk jadwal lama).
     */
    private function getMapelLookupForHeader($id_pembelajaran, $id_jadwal_header, $header_status = 'Aktif', $is_locked = true)
    {
        $lookup = [];
        foreach ($this->getMapelPembelajaran($id_pembelajaran) as $m) {
            $lookup[(int)$m->id_mapel] = clone $m;
        }

        if (!$this->db->table_exists('jadwal_pelajaran_item')) {
            return $lookup;
        }

        $is_historical = ($header_status === 'Nonaktif');
        $ptk_expr = $is_historical
            ? 'COALESCE(NULLIF(j.id_ptk, 0), NULLIF(pm.id_ptk_pemilik, 0), pm.id_ptk)'
            : 'COALESCE(NULLIF(pm.id_ptk, 0), NULLIF(j.id_ptk, 0), pm.id_ptk_pemilik)';

        $sql = "
            SELECT j.id_mapel,
                   COUNT(*) AS placed_slots,
                   m.nama_mapel,
                   m.mapel_singkat,
                   {$ptk_expr} AS resolved_id_ptk,
                   p.nama_ptk,
                   p.niy,
                   COALESCE(pm.jumlah_jam, 0) AS pm_jumlah_jam
            FROM jadwal_pelajaran_item j
            LEFT JOIN mapel m ON m.id_mapel = j.id_mapel
            LEFT JOIN pembelajaran_mapel pm ON (pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel)
            LEFT JOIN ptk p ON p.id_ptk = {$ptk_expr}
            WHERE j.id_pembelajaran = ? AND j.id_jadwal_header = ?
            GROUP BY j.id_mapel, m.nama_mapel, m.mapel_singkat, resolved_id_ptk, p.nama_ptk, p.niy, pm.jumlah_jam
        ";
        $rows = $this->db->query($sql, [(int)$id_pembelajaran, (int)$id_jadwal_header])->result();

        foreach ($rows as $r) {
            $id_mapel = (int)$r->id_mapel;
            if ($id_mapel <= 0) continue;

            if (isset($lookup[$id_mapel])) {
                // Jika ini adalah jadwal lama (Nonaktif), pastikan guru yang tampil adalah guru historis pada versi jadwal tersebut
                if ($is_historical && !empty($r->resolved_id_ptk)) {
                    $lookup[$id_mapel]->id_ptk   = (int)$r->resolved_id_ptk;
                    $lookup[$id_mapel]->nama_ptk = $r->nama_ptk;
                    $lookup[$id_mapel]->niy      = $r->niy;
                }
            } elseif ($is_locked) {
                // Mapel ini sudah diganti/dihapus dari mapel aktif, tetapi masih ada di jadwal versi ini (misal Jadwal Lama)
                $obj = new stdClass();
                $obj->id_pembelajaran = (int)$id_pembelajaran;
                $obj->id_mapel        = $id_mapel;
                $obj->jumlah_jam      = (int)$r->placed_slots;
                $obj->id_ptk          = (int)$r->resolved_id_ptk;
                $obj->nama_mapel      = $r->nama_mapel ?: ('Mapel #' . $id_mapel);
                $obj->mapel_singkat   = $r->mapel_singkat ?: $obj->nama_mapel;
                $obj->nama_ptk        = $r->nama_ptk ?: '-';
                $obj->niy             = $r->niy ?: '';
                $lookup[$id_mapel]    = $obj;
            }
        }

        return $lookup;
    }

    private function getSettings($id_pembelajaran)
    {
        $settings = [];
        foreach ($this->hari as $hari) {
            $settings[$hari] = [
                'aktif' => false,
                'jam_mulai' => $hari === 'Jumat' ? '07:00' : '07:00',
                'menit_jp' => 40,
                'jumlah_jp' => $hari === 'Jumat' ? 6 : 8,
                'istirahat' => [],
            ];
        }

        if (!$this->db->table_exists('jadwal_pelajaran_pengaturan')) {
            foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hari) {
                $settings[$hari]['aktif'] = true;
                $settings[$hari]['istirahat'] = [['name' => 'Istirahat', 'after' => 4, 'duration' => 20]];
            }
            return $settings;
        }

        $rows_query = $this->db->get_where('jadwal_pelajaran_pengaturan', ['id_pembelajaran' => $id_pembelajaran]);
        $rows = ($rows_query && is_object($rows_query)) ? $rows_query->result() : [];

        foreach ($rows as $row) {
            $settings[$row->hari] = [
                'aktif' => true,
                'jam_mulai' => substr($row->jam_mulai, 0, 5),
                'menit_jp' => (int) $row->menit_jp,
                'jumlah_jp' => (int) $row->jumlah_jp,
                'istirahat' => json_decode($row->istirahat_json ?: '[]', true) ?: [],
            ];
        }

        if (empty($rows)) {
            foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hari) {
                $settings[$hari]['aktif'] = true;
                $settings[$hari]['istirahat'] = [['name' => 'Istirahat', 'after' => 4, 'duration' => 20]];
            }
        }

        return $settings;
    }

    private function getMenitJp($settings)
    {
        foreach ($this->hari as $hari) {
            if (!empty($settings[$hari]['aktif'])) {
                return (int) $settings[$hari]['menit_jp'];
            }
        }

        return 40;
    }

    private function saveSettings($id_pembelajaran)
    {
        $aktif = (array) post('aktif');
        $jam_mulai = (array) post('jam_mulai');
        $menit_jp = (array) post('menit_jp');
        $jumlah_jp = (array) post('jumlah_jp');
        $istirahat_nama = (array) post('istirahat_nama');
        $istirahat_after = (array) post('istirahat_after');
        $istirahat_duration = (array) post('istirahat_duration');

        foreach ($this->hari as $hari) {
            $is_aktif = !empty($aktif[$hari]);
            $start_time = isset($jam_mulai[$hari]) && trim((string) $jam_mulai[$hari]) !== '' ? trim((string) $jam_mulai[$hari]) : '07:00';
            $jp_minutes = isset($menit_jp[$hari]) ? max(1, (int) $menit_jp[$hari]) : 40;
            $total_jp = isset($jumlah_jp[$hari]) ? max(1, (int) $jumlah_jp[$hari]) : 8;
            $nama = isset($istirahat_nama[$hari]) ? $istirahat_nama[$hari] : [];
            $after = isset($istirahat_after[$hari]) ? $istirahat_after[$hari] : [];
            $duration = isset($istirahat_duration[$hari]) ? $istirahat_duration[$hari] : [];

            $this->db->where('id_pembelajaran', $id_pembelajaran);
            $this->db->where('hari', $hari);
            $this->db->delete('jadwal_pelajaran_pengaturan');

            if ($is_aktif) {
                $istirahat = $this->susunIstirahat($nama, $after, $duration);
                $this->db->insert('jadwal_pelajaran_pengaturan', [
                    'id_pembelajaran' => $id_pembelajaran,
                    'hari' => $hari,
                    'jam_mulai' => strlen($start_time) === 5 ? $start_time . ':00' : $start_time,
                    'menit_jp' => $jp_minutes,
                    'jumlah_jp' => $total_jp,
                    'istirahat_json' => json_encode($istirahat),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function susunIstirahat($name, $after, $duration)
    {
        $breaks = [];
        if (!is_array($after)) {
            return $breaks;
        }

        foreach ($after as $index => $slot) {
            $slot = (int) $slot;
            $durasi = isset($duration[$index]) ? (int) $duration[$index] : 0;
            $nama = isset($name[$index]) ? trim((string) $name[$index]) : '';
            if ($slot >= 0 && $durasi > 0) {
                $breaks[] = ['name' => $nama !== '' ? $nama : 'Waktu Khusus', 'after' => $slot, 'duration' => $durasi];
            }
        }

        usort($breaks, function ($a, $b) {
            return $a['after'] - $b['after'];
        });

        return $breaks;
    }

    private function backfillJadwalItemPtk($id_jadwal_header = 0)
    {
        if (!$this->db->table_exists('jadwal_pelajaran_item') || !$this->db->table_exists('pembelajaran_mapel')) {
            return;
        }
        if (!$this->db->field_exists('id_ptk', 'jadwal_pelajaran_item')) {
            return;
        }

        $where_header = $id_jadwal_header > 0 ? "AND j.id_jadwal_header = " . (int)$id_jadwal_header : "";
        $has_pemilik = $this->db->field_exists('id_ptk_pemilik', 'pembelajaran_mapel') && $this->db->field_exists('status_takeover', 'pembelajaran_mapel');

        if ($has_pemilik && $this->db->table_exists('jadwal_pelajaran_header')) {
            $sql = "
                UPDATE jadwal_pelajaran_item j
                JOIN pembelajaran_mapel pm ON (pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel)
                LEFT JOIN jadwal_pelajaran_header h ON h.id_jadwal_header = j.id_jadwal_header
                SET j.id_ptk = CASE
                    WHEN h.status = 'Nonaktif' AND pm.status_takeover = 'Ya' AND pm.id_ptk_pemilik IS NOT NULL AND pm.id_ptk_pemilik > 0
                        THEN pm.id_ptk_pemilik
                    ELSE pm.id_ptk
                END
                WHERE (j.id_ptk IS NULL OR j.id_ptk = 0)
                  AND pm.id_ptk IS NOT NULL
                  {$where_header}
            ";
        } else {
            $sql = "
                UPDATE jadwal_pelajaran_item j
                JOIN pembelajaran_mapel pm ON (pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel)
                SET j.id_ptk = pm.id_ptk
                WHERE (j.id_ptk IS NULL OR j.id_ptk = 0)
                  AND pm.id_ptk IS NOT NULL
                  {$where_header}
            ";
        }
        $this->db->query($sql);
    }

    private function ensureTables()
    {
        $this->load->dbforge();

        if (!$this->db->table_exists('jadwal_pelajaran_header')) {
            $this->dbforge->add_field([
                'id_jadwal_header' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_tahun_pelajaran' => ['type' => 'INT', 'constraint' => 11],
                'nama_jadwal' => ['type' => 'VARCHAR', 'constraint' => 255],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Draft'],
                'tanggal_mulai_efektif' => ['type' => 'DATE', 'null' => true],
                'tanggal_akhir_efektif' => ['type' => 'DATE', 'null' => true],
                'keterangan' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_jadwal_header', true);
            $this->dbforge->add_key('id_tahun_pelajaran');
            $this->dbforge->create_table('jadwal_pelajaran_header', true);
        }

        if (!$this->db->table_exists('jadwal_pelajaran_pengaturan')) {
            $this->dbforge->add_field([
                'id_pengaturan' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_pembelajaran' => ['type' => 'INT', 'constraint' => 11],
                'hari' => ['type' => 'VARCHAR', 'constraint' => 20],
                'jam_mulai' => ['type' => 'TIME'],
                'menit_jp' => ['type' => 'INT', 'constraint' => 11, 'default' => 40],
                'jumlah_jp' => ['type' => 'INT', 'constraint' => 11, 'default' => 8],
                'istirahat_json' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_pengaturan', true);
            $this->dbforge->add_key('id_pembelajaran');
            $this->dbforge->create_table('jadwal_pelajaran_pengaturan', true);
        }

        if (!$this->db->table_exists('jadwal_pelajaran_item')) {
            $this->dbforge->add_field([
                'id_jadwal' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_jadwal_header' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'id_pembelajaran' => ['type' => 'INT', 'constraint' => 11],
                'hari' => ['type' => 'VARCHAR', 'constraint' => 20],
                'slot_ke' => ['type' => 'INT', 'constraint' => 11],
                'id_mapel' => ['type' => 'INT', 'constraint' => 11],
                'id_ptk' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_jadwal', true);
            $this->dbforge->add_key('id_jadwal_header');
            $this->dbforge->add_key('id_pembelajaran');
            $this->dbforge->create_table('jadwal_pelajaran_item', true);
        } else {
            if (!$this->db->field_exists('id_jadwal_header', 'jadwal_pelajaran_item')) {
                $this->dbforge->add_column('jadwal_pelajaran_item', [
                    'id_jadwal_header' => ['type' => 'INT', 'constraint' => 11, 'default' => 0]
                ]);
            }
            if (!$this->db->field_exists('id_ptk', 'jadwal_pelajaran_item')) {
                $this->dbforge->add_column('jadwal_pelajaran_item', [
                    'id_ptk' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'default' => null]
                ]);
            }
        }

        $this->backfillJadwalItemPtk();
    }
}
