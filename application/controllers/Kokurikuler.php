<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Kokurikuler extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureKokurikulerTables();
    }

    public function index()
    {
        ifPermissions('menu_kokurikuler');

        $this->page_data['page']->title = 'Kokurikuler';
        $this->page_data['page']->titleUrl = 'kokurikuler';
        $this->page_data['page']->subtitle = 'Daftar Kegiatan Kokurikuler (Projek / P5 / Penguatan Rombel)';
        $this->page_data['page']->subtitleUrl = 'kokurikuler';
        $this->page_data['page']->icon = 'solar:medal-ribbons-star-bold';

        $userId = logged('id');
        $user = $this->db->get_where('users', ['id' => $userId])->row();
        $ptk_id = $user ? (int) $user->id_ptk : 0;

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

        $is_admin = in_array('admin', $user_roles, true) || logged('role') == 1 || hasPermissions('kokurikuler_add') || hasPermissions('kokurikuler_edit') || hasPermissions('kokurikuler_delete') || hasPermissions('pembelajaran_list');

        $this->db->select('k.*, tp.tahun_pelajaran, tp.semester, pj.nama_ptk as nama_penanggung_jawab, 
            (SELECT COUNT(*) FROM kokurikuler_siswa ks JOIN siswa s ON s.id_siswa = ks.id_siswa WHERE ks.id_kokurikuler = k.id_kokurikuler AND s.status_keaktifan = "Aktif") as total_siswa');
        $this->db->from('kokurikuler k');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = k.id_tahun_pelajaran', 'left');
        $this->db->join('ptk pj', 'pj.id_ptk = k.id_ptk_penanggung_jawab', 'left');
        $this->db->order_by('tp.status', 'ASC');
        $this->db->order_by('k.nama_kokurikuler', 'ASC');
        $raw_koku = $this->db->get()->result();

        // Filter untuk pembimbing/penanggung jawab jika bukan admin
        $filtered_koku = [];
        foreach ($raw_koku as $row) {
            if ($is_admin) {
                $filtered_koku[] = $row;
            } else {
                $is_pj = ((int)$row->id_ptk_penanggung_jawab === $ptk_id);
                $is_pembimbing = false;
                if ($ptk_id > 0 && !empty($row->id_ptk_pembimbing)) {
                    $decoded = json_decode($row->id_ptk_pembimbing, true);
                    if (is_array($decoded) && in_array($ptk_id, $decoded, true)) {
                        $is_pembimbing = true;
                    } elseif ((int)$row->id_ptk_pembimbing === $ptk_id) {
                        $is_pembimbing = true;
                    }
                }
                if ($is_pj || $is_pembimbing) {
                    $filtered_koku[] = $row;
                }
            }
        }

        $this->page_data['kokurikuler'] = $filtered_koku;
        $this->page_data['is_admin'] = $is_admin;

        // Ambil daftar guru aktif & tahun pelajaran
        $this->db->order_by('nama_ptk', 'ASC');
        $this->page_data['ptk_list'] = $this->db->get_where('ptk', ['status_keaktifan' => 'Aktif'])->result();
        $this->page_data['ta_list'] = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();

        $this->load->view('kokurikuler/list', $this->page_data);
    }

    public function tambah()
    {
        ifPermissions('kokurikuler_add');

        $this->page_data['page']->title = 'Kokurikuler';
        $this->page_data['page']->titleUrl = 'kokurikuler';
        $this->page_data['page']->subtitle = 'Tambah Kegiatan Kokurikuler';
        $this->page_data['page']->subtitleUrl = 'kokurikuler/tambah';
        $this->page_data['page']->icon = 'solar:medal-ribbons-star-bold';

        $this->page_data['row'] = null;
        $this->page_data['form_action'] = url('kokurikuler/simpan');
        
        $this->db->order_by('nama_ptk', 'ASC');
        $this->page_data['ptk_list'] = $this->db->get_where('ptk', ['status_keaktifan' => 'Aktif'])->result();
        $this->page_data['ta_list'] = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        
        // Ambil daftar nama rombel yang ada
        $this->page_data['rombel_list'] = $this->getRombelList();

        $this->load->view('kokurikuler/form', $this->page_data);
    }

    public function edit($id)
    {
        ifPermissions('kokurikuler_edit');

        $koku = $this->db->get_where('kokurikuler', ['id_kokurikuler' => (int)$id])->row();
        if (!$koku) {
            show_404();
        }

        $this->page_data['page']->title = 'Kokurikuler';
        $this->page_data['page']->titleUrl = 'kokurikuler';
        $this->page_data['page']->subtitle = 'Edit Kokurikuler: ' . $koku->nama_kokurikuler;
        $this->page_data['page']->subtitleUrl = 'kokurikuler/edit/' . $id;
        $this->page_data['page']->icon = 'solar:medal-ribbons-star-bold';

        $this->page_data['row'] = $koku;
        $this->page_data['form_action'] = url('kokurikuler/simpan');
        
        $this->db->order_by('nama_ptk', 'ASC');
        $this->page_data['ptk_list'] = $this->db->get_where('ptk', ['status_keaktifan' => 'Aktif'])->result();
        $this->page_data['ta_list'] = $this->db->order_by('id_tahun_pelajaran', 'DESC')->get('pembelajaran_tahun_pelajaran')->result();
        
        $this->page_data['rombel_list'] = $this->getRombelList($koku->id_tahun_pelajaran);

        $this->load->view('kokurikuler/form', $this->page_data);
    }

    public function simpan()
    {
        postAllowed();
        $id = (int) post('id_kokurikuler');
        if ($id > 0) {
            ifPermissions('kokurikuler_edit');
        } else {
            ifPermissions('kokurikuler_add');
        }

        $pembimbings = $this->input->post('id_ptk_pembimbing');
        $pembimbings_json = null;
        if (is_array($pembimbings) && !empty($pembimbings)) {
            $pembimbings_json = json_encode(array_map('intval', $pembimbings));
        }

        $target_rombels = $this->input->post('target_rombel');
        $target_rombels_json = null;
        if (is_array($target_rombels) && !empty($target_rombels)) {
            $target_rombels_json = json_encode($target_rombels);
        }

        $data = [
            'nama_kokurikuler' => trim(post('nama_kokurikuler')),
            'id_tahun_pelajaran' => post('id_tahun_pelajaran') ? (int)post('id_tahun_pelajaran') : null,
            'id_ptk_penanggung_jawab' => post('id_ptk_penanggung_jawab') ? (int)post('id_ptk_penanggung_jawab') : null,
            'id_ptk_pembimbing' => $pembimbings_json,
            'target_rombel' => $target_rombels_json,
            'keterangan' => post('keterangan'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        // Upload logo jika ada
        if (!empty($_FILES['logo']['name'])) {
            $config['upload_path']   = './uploads/kokurikuler/';
            $config['allowed_types'] = 'gif|jpg|png|jpeg|webp';
            $config['max_size']      = 2048;
            $config['encrypt_name']  = TRUE;

            if (!is_dir($config['upload_path'])) {
                mkdir($config['upload_path'], 0777, TRUE);
            }

            $this->load->library('upload', $config);
            $this->upload->initialize($config);

            if ($this->upload->do_upload('logo')) {
                $upload_data = $this->upload->data();
                $data['logo'] = $upload_data['file_name'];

                // Hapus logo lama jika update
                if ($id > 0) {
                    $old = $this->db->get_where('kokurikuler', ['id_kokurikuler' => $id])->row();
                    if ($old && !empty($old->logo) && file_exists('./uploads/kokurikuler/' . $old->logo)) {
                        @unlink('./uploads/kokurikuler/' . $old->logo);
                    }
                }
            }
        }

        if ($id > 0) {
            $this->db->where('id_kokurikuler', $id);
            $this->db->update('kokurikuler', $data);
            $koku_id = $id;
            $this->session->set_flashdata('alert', 'Kegiatan Kokurikuler berhasil diperbarui.');
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('kokurikuler', $data);
            $koku_id = $this->db->insert_id();
            $this->session->set_flashdata('alert', 'Kegiatan Kokurikuler berhasil ditambahkan.');
        }

        // Otomatis sinkronisasi semua siswa aktif rombel yang bersangkutan
        $this->syncSiswaRombelOtomatis($koku_id);

        $this->session->set_flashdata('alert-type', 'success');
        redirect('kokurikuler');
    }

    public function hapus($id)
    {
        ifPermissions('kokurikuler_delete');

        $id = (int)$id;
        $old = $this->db->get_where('kokurikuler', ['id_kokurikuler' => $id])->row();
        if ($old && !empty($old->logo) && file_exists('./uploads/kokurikuler/' . $old->logo)) {
            @unlink('./uploads/kokurikuler/' . $old->logo);
        }
        $this->db->delete('kokurikuler', ['id_kokurikuler' => $id]);
        $this->db->delete('kokurikuler_siswa', ['id_kokurikuler' => $id]);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Kegiatan Kokurikuler berhasil dihapus.');
        redirect('kokurikuler');
    }

    private function checkAccess($koku)
    {
        $userId = logged('id');
        $user = $this->db->get_where('users', ['id' => $userId])->row();
        $ptk_id = $user ? (int) $user->id_ptk : 0;
        
        $is_admin = (logged('role') == 1 || ($this->db->table_exists('user_roles') && $this->db->get_where('user_roles', ['user_id' => $userId, 'role_id' => 1])->num_rows() > 0) || hasPermissions('kokurikuler_edit'));
        if ($is_admin) {
            return true;
        }

        if ($ptk_id > 0) {
            // Cek Penanggung Jawab
            if ((int)$koku->id_ptk_penanggung_jawab === $ptk_id) {
                return true;
            }
            // Cek Pembimbing
            if (!empty($koku->id_ptk_pembimbing)) {
                $decoded = json_decode($koku->id_ptk_pembimbing, true);
                if (is_array($decoded) && in_array($ptk_id, $decoded, true)) {
                    return true;
                } elseif ((int)$koku->id_ptk_pembimbing === $ptk_id) {
                    return true;
                }
            }
        }
        return false;
    }

    public function daftar_siswa($id)
    {
        ifPermissions('kokurikuler_anggota');
        $koku = $this->db->get_where('kokurikuler', ['id_kokurikuler' => (int)$id])->row();
        if (!$koku) {
            show_404();
        }

        if (!$this->checkAccess($koku)) {
            show_error('Anda tidak memiliki akses ke data anggota kokurikuler ini.', 403, 'Akses Ditolak');
        }

        // Ambil data detail tahun pelajaran & penanggung jawab
        $tp = $koku->id_tahun_pelajaran ? $this->db->get_where('pembelajaran_tahun_pelajaran', ['id_tahun_pelajaran' => $koku->id_tahun_pelajaran])->row() : null;
        $pj = $koku->id_ptk_penanggung_jawab ? $this->db->get_where('ptk', ['id_ptk' => $koku->id_ptk_penanggung_jawab])->row() : null;

        $this->page_data['page']->title = 'Kokurikuler';
        $this->page_data['page']->titleUrl = 'kokurikuler';
        $this->page_data['page']->subtitle = 'Anggota Siswa: ' . $koku->nama_kokurikuler;
        $this->page_data['page']->subtitleUrl = 'kokurikuler/daftar_siswa/' . $id;
        $this->page_data['page']->icon = 'solar:medal-ribbons-star-bold';

        $this->page_data['koku'] = $koku;
        $this->page_data['tp'] = $tp;
        $this->page_data['pj'] = $pj;

        // Ambil daftar pembimbing
        $pembimbing_names = [];
        if (!empty($koku->id_ptk_pembimbing)) {
            $decoded = json_decode($koku->id_ptk_pembimbing, true);
            if (is_array($decoded) && !empty($decoded)) {
                $this->db->where_in('id_ptk', array_map('intval', $decoded));
                $ptks = $this->db->get('ptk')->result();
                foreach ($ptks as $p) {
                    $pembimbing_names[] = $p->nama_ptk;
                }
            }
        }
        $this->page_data['pembimbing_names'] = $pembimbing_names;

        // Ambil daftar siswa kokurikuler
        $this->db->select('ks.*, s.nama_siswa, s.nisn, s.nipd, s.rombel, s.status_keaktifan');
        $this->db->from('kokurikuler_siswa ks');
        $this->db->join('siswa s', 's.id_siswa = ks.id_siswa');
        $this->db->where('ks.id_kokurikuler', (int)$id);
        $this->db->order_by('s.rombel', 'ASC');
        $this->db->order_by('s.nama_siswa', 'ASC');
        $this->page_data['anggota'] = $this->db->get()->result();

        $this->load->view('kokurikuler/siswa', $this->page_data);
    }

    public function sync_siswa($id)
    {
        ifPermissions('kokurikuler_anggota');
        $koku = $this->db->get_where('kokurikuler', ['id_kokurikuler' => (int)$id])->row();
        if (!$koku) {
            show_404();
        }

        if (!$this->checkAccess($koku)) {
            show_error('Akses ditolak.', 403, 'Akses Ditolak');
        }

        $count = $this->syncSiswaRombelOtomatis((int)$id);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Berhasil menyinkronkan seluruh siswa aktif rombel ke kegiatan kokurikuler (' . $count . ' siswa terdaftar).');
        redirect('kokurikuler/daftar_siswa/' . $id);
    }

    public function detail($id)
    {
        ifPermissions('kokurikuler_nilai');
        $koku = $this->db->get_where('kokurikuler', ['id_kokurikuler' => (int)$id])->row();
        if (!$koku) {
            show_404();
        }

        if (!$this->checkAccess($koku)) {
            show_error('Anda tidak memiliki akses ke halaman nilai kokurikuler ini.', 403, 'Akses Ditolak');
        }

        $this->page_data['page']->title = 'Kokurikuler';
        $this->page_data['page']->titleUrl = 'kokurikuler';
        $this->page_data['page']->subtitle = 'Input Nilai & Evaluasi: ' . $koku->nama_kokurikuler;
        $this->page_data['page']->subtitleUrl = 'kokurikuler/detail/' . $id;
        $this->page_data['page']->icon = 'solar:medal-ribbons-star-bold';

        $this->page_data['koku'] = $koku;

        // Filter rombel jika dipilih
        $filter_rombel = $this->input->get('rombel');
        $this->page_data['filter_rombel'] = $filter_rombel;

        // Query data peserta
        $this->db->select('ks.*, s.nama_siswa, s.nisn, s.nipd, s.rombel, s.status_keaktifan');
        $this->db->from('kokurikuler_siswa ks');
        $this->db->join('siswa s', 's.id_siswa = ks.id_siswa');
        $this->db->where('ks.id_kokurikuler', (int)$id);
        if (!empty($filter_rombel)) {
            $this->db->where('s.rombel', $filter_rombel);
        }
        $this->db->order_by('s.rombel', 'ASC');
        $this->db->order_by('s.nama_siswa', 'ASC');
        $this->page_data['peserta'] = $this->db->get()->result();

        // Ambil daftar rombel unik yang ada di peserta
        $this->db->select('DISTINCT(s.rombel) as nama_rombel');
        $this->db->from('kokurikuler_siswa ks');
        $this->db->join('siswa s', 's.id_siswa = ks.id_siswa');
        $this->db->where('ks.id_kokurikuler', (int)$id);
        $this->db->where('s.rombel IS NOT NULL AND s.rombel != ""');
        $this->db->order_by('s.rombel', 'ASC');
        $this->page_data['rombel_peserta'] = $this->db->get()->result();

        $this->load->view('kokurikuler/detail', $this->page_data);
    }

    public function update_nilai($id_kokurikuler)
    {
        postAllowed();
        ifPermissions('kokurikuler_nilai');
        $id_kokurikuler = (int)$id_kokurikuler;
        $koku = $this->db->get_where('kokurikuler', ['id_kokurikuler' => $id_kokurikuler])->row();
        if (!$koku) {
            show_404();
        }

        if (!$this->checkAccess($koku)) {
            show_error('Anda tidak memiliki akses untuk mengubah nilai kokurikuler ini.', 403, 'Akses Ditolak');
        }

        $id_ks_arr = $this->input->post('id_kokurikuler_siswa');
        $nilai_arr = $this->input->post('nilai');
        $catatan_arr = $this->input->post('catatan');

        if (is_array($id_ks_arr)) {
            foreach ($id_ks_arr as $index => $id_ks) {
                $this->db->where('id_kokurikuler_siswa', (int)$id_ks);
                $this->db->update('kokurikuler_siswa', [
                    'nilai' => isset($nilai_arr[$index]) ? $nilai_arr[$index] : 'Baik',
                    'catatan' => isset($catatan_arr[$index]) ? $catatan_arr[$index] : null,
                ]);
            }
        }

        $redirect_url = 'kokurikuler/detail/' . $id_kokurikuler;
        $filter_rombel = $this->input->post('filter_rombel');
        if (!empty($filter_rombel)) {
            $redirect_url .= '?rombel=' . urlencode($filter_rombel);
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Nilai & catatan evaluasi kokurikuler berhasil disimpan.');
        redirect($redirect_url);
    }

    /**
     * Helper: Otomatis mendaftarkan seluruh siswa aktif yang masuk rombel pembelajaran aktif
     */
    private function syncSiswaRombelOtomatis($id_kokurikuler)
    {
        $koku = $this->db->get_where('kokurikuler', ['id_kokurikuler' => (int)$id_kokurikuler])->row();
        if (!$koku) return 0;

        // Ambil target rombel jika difilter
        $target_rombels = [];
        if (!empty($koku->target_rombel)) {
            $decoded = json_decode($koku->target_rombel, true);
            if (is_array($decoded) && !empty($decoded)) {
                $target_rombels = $decoded;
            }
        }

        // 1. Ambil siswa dari Daftar Pembelajaran Aktif (tabel pembelajaran_siswa)
        $this->db->select('s.id_siswa, s.nama_siswa, s.rombel, p.id_pembelajaran, r.nama_rombel, t.nama_tingkat');
        $this->db->from('pembelajaran_siswa ps');
        $this->db->join('siswa s', 's.id_siswa = ps.peserta_didik_id');
        $this->db->join('pembelajaran p', 'p.id_pembelajaran = ps.id_pembelajaran');
        $this->db->join('rombel r', 'r.id_rombel = p.id_rombel');
        $this->db->join('master_tingkat_sekolah t', 't.id_tingkat_sekolah = p.id_tingkat_sekolah', 'left');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran', 'left');
        $this->db->where('s.status_keaktifan', 'Aktif');
        $this->db->where('p.status', 'Aktif');
        if (!empty($koku->id_tahun_pelajaran)) {
            $this->db->where('p.id_tahun_pelajaran', (int)$koku->id_tahun_pelajaran);
        } else {
            $this->db->where('tp.status', 'Aktif');
        }

        if (!empty($target_rombels)) {
            $this->db->group_start();
            $this->db->where_in('CONCAT_WS(" - ", t.nama_tingkat, r.nama_rombel)', $target_rombels);
            $this->db->or_where_in('r.nama_rombel', $target_rombels);
            $this->db->or_where_in('s.rombel', $target_rombels);
            $this->db->group_end();
        }

        $active_students = $this->db->get()->result();

        // 2. Fallback: jika ada siswa aktif di tabel siswa yang memiliki rombel sesuai target_rombels tapi belum terdaftar di pembelajaran_siswa
        $student_ids = array_map(function($item) { return (int)$item->id_siswa; }, $active_students);

        $this->db->select('s.id_siswa, s.nama_siswa, s.rombel');
        $this->db->from('siswa s');
        $this->db->where('s.status_keaktifan', 'Aktif');
        $this->db->where('s.rombel IS NOT NULL AND s.rombel != ""');
        if (!empty($target_rombels)) {
            $this->db->where_in('s.rombel', $target_rombels);
        }
        if (!empty($student_ids)) {
            $this->db->where_not_in('s.id_siswa', $student_ids);
        }
        $fallback_students = $this->db->get()->result();

        // Gabungkan semua siswa
        $all_candidates = array_merge($active_students, $fallback_students);

        // Ambil siswa yang sudah ada di kokurikuler ini
        $existing = [];
        foreach ($this->db->get_where('kokurikuler_siswa', ['id_kokurikuler' => (int)$id_kokurikuler])->result() as $ks) {
            $existing[(int)$ks->id_siswa] = $ks;
        }

        $total_count = 0;
        foreach ($all_candidates as $s) {
            $sid = (int)$s->id_siswa;
            if (!isset($existing[$sid])) {
                $this->db->insert('kokurikuler_siswa', [
                    'id_kokurikuler' => (int)$id_kokurikuler,
                    'id_siswa' => $sid,
                    'nilai' => 'Baik',
                    'catatan' => 'Aktif, menunjukkan perkembangan pemahaman dan partisipasi yang baik dalam kegiatan kokurikuler ' . $koku->nama_kokurikuler . '.',
                ]);
                $existing[$sid] = true;
            }

            // Jika field s.rombel masih kosong, otomatis perbarui dengan label rombel pembelajaran aktifnya
            if (empty($s->rombel) && isset($s->nama_rombel)) {
                $fmt = (!empty($s->nama_tingkat) ? $s->nama_tingkat . ' - ' : '') . $s->nama_rombel;
                $this->db->where('id_siswa', $sid)->update('siswa', ['rombel' => $fmt]);
            }

            $total_count++;
        }

        return $total_count;
    }

    /**
     * Helper: Ambil daftar rombel dari Daftar Pembelajaran Aktif (bukan master rombel)
     */
    private function getRombelList($id_tahun_pelajaran = null)
    {
        $this->db->select('p.id_pembelajaran, p.id_rombel, r.nama_rombel, t.nama_tingkat, l.nama_lembaga, l.nama_lembaga_singkat, tp.tahun_pelajaran, tp.semester');
        $this->db->from('pembelajaran p');
        $this->db->join('rombel r', 'p.id_rombel = r.id_rombel');
        $this->db->join('master_tingkat_sekolah t', 'p.id_tingkat_sekolah = t.id_tingkat_sekolah', 'left');
        $this->db->join('lembaga l', 'p.id_lembaga = l.id_lembaga', 'left');
        $this->db->join('pembelajaran_tahun_pelajaran tp', 'p.id_tahun_pelajaran = tp.id_tahun_pelajaran', 'left');

        if ($id_tahun_pelajaran) {
            $this->db->where('p.id_tahun_pelajaran', (int)$id_tahun_pelajaran);
        } else {
            // Default: ambil pembelajaran pada tahun pelajaran yang aktif
            $this->db->where('tp.status', 'Aktif');
        }
        $this->db->where('p.status', 'Aktif');
        $this->db->order_by('l.nama_lembaga_singkat', 'ASC');
        $this->db->order_by('CAST(t.tingkat_angka AS UNSIGNED)', 'ASC');
        $this->db->order_by('r.nama_rombel', 'ASC');

        $rows = $this->db->get()->result();

        // Jika kosong pada tahun ajaran spesifik (misal belum disetup), ambil dari pembelajaran aktif saat ini
        if (empty($rows) && $id_tahun_pelajaran) {
            $this->db->select('p.id_pembelajaran, p.id_rombel, r.nama_rombel, t.nama_tingkat, l.nama_lembaga, l.nama_lembaga_singkat, tp.tahun_pelajaran, tp.semester');
            $this->db->from('pembelajaran p');
            $this->db->join('rombel r', 'p.id_rombel = r.id_rombel');
            $this->db->join('master_tingkat_sekolah t', 'p.id_tingkat_sekolah = t.id_tingkat_sekolah', 'left');
            $this->db->join('lembaga l', 'p.id_lembaga = l.id_lembaga', 'left');
            $this->db->join('pembelajaran_tahun_pelajaran tp', 'p.id_tahun_pelajaran = tp.id_tahun_pelajaran', 'left');
            $this->db->where('tp.status', 'Aktif');
            $this->db->where('p.status', 'Aktif');
            $this->db->order_by('l.nama_lembaga_singkat', 'ASC');
            $this->db->order_by('CAST(t.tingkat_angka AS UNSIGNED)', 'ASC');
            $this->db->order_by('r.nama_rombel', 'ASC');
            $rows = $this->db->get()->result();
        }

        $rombel_list = [];
        $seen = [];

        foreach ($rows as $row) {
            $tingkat = trim((string)$row->nama_tingkat);
            $rombel = trim((string)$row->nama_rombel);
            $format_rombel = ($tingkat !== '') ? $tingkat . ' - ' . $rombel : $rombel;

            // Kunci value untuk filter
            $key = $format_rombel;

            // Label yang jelas mencantumkan lembaga jika ada
            $lembaga_prefix = !empty($row->nama_lembaga_singkat) ? '[' . $row->nama_lembaga_singkat . '] ' : (!empty($row->nama_lembaga) ? '[' . $row->nama_lembaga . '] ' : '');
            $label = $lembaga_prefix . $format_rombel;

            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $rombel_list[] = (object)[
                    'rombel_key' => $key,
                    'rombel_label' => $label,
                    'nama_rombel' => $rombel,
                    'nama_tingkat' => $tingkat,
                    'id_pembelajaran' => $row->id_pembelajaran,
                    'nama_lembaga' => $row->nama_lembaga_singkat ?: $row->nama_lembaga,
                ];
            }
        }

        return $rombel_list;
    }

    /**
     * Helper: Pastikan tabel kokurikuler dan kokurikuler_siswa sudah ada di database
     */
    private function ensureKokurikulerTables()
    {
        $this->load->dbforge();
        if (!$this->db->table_exists('kokurikuler')) {
            $this->dbforge->add_field([
                'id_kokurikuler' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_tahun_pelajaran' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'nama_kokurikuler' => ['type' => 'VARCHAR', 'constraint' => 150],
                'id_ptk_penanggung_jawab' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'id_ptk_pembimbing' => ['type' => 'TEXT', 'null' => true],
                'target_rombel' => ['type' => 'TEXT', 'null' => true],
                'logo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'keterangan' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->dbforge->add_key('id_kokurikuler', true);
            $this->dbforge->create_table('kokurikuler', true);
        } else {
            if (!$this->db->field_exists('id_ptk_penanggung_jawab', 'kokurikuler')) {
                $this->dbforge->add_column('kokurikuler', [
                    'id_ptk_penanggung_jawab' => ['type' => 'INT', 'constraint' => 11, 'null' => true, 'after' => 'nama_kokurikuler']
                ]);
            }
            if (!$this->db->field_exists('target_rombel', 'kokurikuler')) {
                $this->dbforge->add_column('kokurikuler', [
                    'target_rombel' => ['type' => 'TEXT', 'null' => true, 'after' => 'id_ptk_pembimbing']
                ]);
            }
        }

        if (!$this->db->table_exists('kokurikuler_siswa')) {
            $this->dbforge->add_field([
                'id_kokurikuler_siswa' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
                'id_kokurikuler' => ['type' => 'INT', 'constraint' => 11],
                'id_siswa' => ['type' => 'INT', 'constraint' => 11],
                'nilai' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Baik'],
                'catatan' => ['type' => 'TEXT', 'null' => true],
            ]);
            $this->dbforge->add_key('id_kokurikuler_siswa', true);
            $this->dbforge->create_table('kokurikuler_siswa', true);
        }
    }
}
