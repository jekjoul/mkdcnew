<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Edit_inline_ptk extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->ensurePermissions();
        ifPermissions('menu_edit_inline_ptk');
    }

    private function ensurePermissions()
    {
        $code = 'menu_edit_inline_ptk';
        $exists = $this->db->get_where('permissions', ['code' => $code])->num_rows();
        if ($exists == 0) {
            $parent = $this->db->get_where('permissions', ['code' => 'group_kepegawaian'])->row();
            $parent_id = $parent ? $parent->id : NULL;

            $this->db->insert('permissions', [
                'code' => $code,
                'title' => 'Edit Inline PTK',
                'parent_id' => $parent_id,
                'level' => 2
            ]);

            $this->db->insert('role_permissions', ['role' => 1, 'permission' => $code]);
            $this->db->insert('role_permissions', ['role' => 3, 'permission' => $code]);
        }
    }

    public function index()
    {
        $this->page_data['page']->title = 'Kepegawaian';
        $this->page_data['page']->titleUrl = 'edit_inline_ptk';
        $this->page_data['page']->subtitle = 'Sunting Masal PTK';
        $this->page_data['page']->subtitleUrl = 'edit_inline_ptk';
        $this->page_data['page']->icon = 'solar:pen-new-square-linear';

        $list_bank = function_exists('get_list_bank') ? get_list_bank() : [
            'Bank Mandiri', 'BRI', 'BCA', 'BNI', 'BSI', 'BTN', 'CIMB Niaga',
            'Bank Permata', 'OCBC Indonesia', 'Bank Danamon', 'Panin Bank',
            'Bank SMBC Indonesia', 'Maybank Indonesia', 'Bank Mega', 'DBS Indonesia',
            'Bank BJB', 'Bank Jatim', 'Bank Jateng', 'Bank DKI', 'BPD Bali',
            'HSBC Indonesia', 'UOB Indonesia', 'KB Bank', 'Hana Bank',
            'ICBC Indonesia', 'Bank Jago', 'Allo Bank', 'Bank Neo Commerce',
            'Bank Artha Graha', 'Bank Muamalat'
        ];

        // Define editable fields (lengkap seluruh kolom tabel ptk)
        $this->page_data['fields'] = [
            // Data Pribadi
            'nama_ptk' => ['label' => 'Nama Lengkap', 'type' => 'text', 'group' => 'Data Pribadi', 'min_width' => '220px'],
            'gelar_depan' => ['label' => 'Gelar Depan', 'type' => 'text', 'group' => 'Data Pribadi', 'min_width' => '130px'],
            'gelar_belakang' => ['label' => 'Gelar Belakang', 'type' => 'text', 'group' => 'Data Pribadi', 'min_width' => '140px'],
            'jenis_kelamin' => ['label' => 'Jenis Kelamin', 'type' => 'select', 'options' => ['Laki-laki', 'Perempuan'], 'group' => 'Data Pribadi', 'min_width' => '150px'],
            'tempat_lahir' => ['label' => 'Tempat Lahir', 'type' => 'text', 'group' => 'Data Pribadi', 'min_width' => '170px'],
            'tanggal_lahir' => ['label' => 'Tanggal Lahir', 'type' => 'date', 'group' => 'Data Pribadi', 'min_width' => '160px'],
            'agama' => ['label' => 'Agama', 'type' => 'select', 'options' => ['Islam', 'Katolik', 'Protestan', 'Hindu', 'Budha', 'Konghuchu', 'Kepercayaan'], 'group' => 'Data Pribadi', 'min_width' => '150px'],
            'status_perkawinan' => ['label' => 'Status Perkawinan', 'type' => 'select', 'options' => ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'], 'group' => 'Data Pribadi', 'min_width' => '160px'],
            'nama_ibu_kandung' => ['label' => 'Nama Ibu Kandung', 'type' => 'text', 'group' => 'Data Pribadi', 'min_width' => '190px'],
            'nik' => ['label' => 'NIK', 'type' => 'text', 'group' => 'Data Pribadi', 'min_width' => '180px'],

            // Data Kepegawaian
            'niy' => ['label' => 'NIY', 'type' => 'text', 'group' => 'Data Kepegawaian', 'min_width' => '160px'],
            'nuptk' => ['label' => 'NUPTK', 'type' => 'text', 'group' => 'Data Kepegawaian', 'min_width' => '170px'],
            'pin_fingerprint' => ['label' => 'PIN Sidik Jari', 'type' => 'number', 'group' => 'Data Kepegawaian', 'min_width' => '130px'],
            'no_sk_pengangkatan' => ['label' => 'No SK Pengangkatan', 'type' => 'text', 'group' => 'Data Kepegawaian', 'min_width' => '190px'],
            'tgl_sk_pengangkatan' => ['label' => 'Tgl SK Pengangkatan', 'type' => 'date', 'group' => 'Data Kepegawaian', 'min_width' => '160px'],
            'status_pegawai' => ['label' => 'Status Pegawai', 'type' => 'select', 'options' => ['GTY/PTY', 'ASN'], 'group' => 'Data Kepegawaian', 'min_width' => '150px'],
            'penugasan' => ['label' => 'Penugasan', 'type' => 'select', 'options' => ['Guru', 'Guru & TAS', 'TAS', 'Kepala Sekolah'], 'group' => 'Data Kepegawaian', 'min_width' => '170px'],
            'status_keaktifan' => ['label' => 'Status Keaktifan', 'type' => 'select', 'options' => ['Aktif', 'Nonaktif'], 'group' => 'Data Kepegawaian', 'min_width' => '150px'],

            // Kontak & Alamat
            'email' => ['label' => 'Email', 'type' => 'email', 'group' => 'Kontak & Alamat', 'min_width' => '210px'],
            'telepon' => ['label' => 'No Ponsel', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '160px'],
            'alamat' => ['label' => 'Alamat', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '240px'],
            'rt' => ['label' => 'RT', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '90px'],
            'rw' => ['label' => 'RW', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '90px'],
            'provinsi' => ['label' => 'Provinsi', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '170px'],
            'kabupaten' => ['label' => 'Kabupaten', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '170px'],
            'kecamatan' => ['label' => 'Kecamatan', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '170px'],
            'kelurahan_desa' => ['label' => 'Kelurahan/Desa', 'type' => 'text', 'group' => 'Kontak & Alamat', 'min_width' => '170px'],

            // Rekening Bank
            'nama_bank' => ['label' => 'Nama Bank', 'type' => 'select', 'options' => $list_bank, 'group' => 'Rekening Bank', 'min_width' => '180px'],
            'nomor_rekening' => ['label' => 'Nomor Rekening', 'type' => 'text', 'group' => 'Rekening Bank', 'min_width' => '180px'],
            'atas_nama' => ['label' => 'Atas Nama Rekening', 'type' => 'text', 'group' => 'Rekening Bank', 'min_width' => '200px'],
        ];

        $this->load->view('edit_inline_ptk/index', $this->page_data);
    }

    public function get_ptk()
    {
        postAllowed();

        $status_filter = $this->input->post('status_keaktifan');
        if ($status_filter === null || $status_filter === '') {
            $status_filter = 'Aktif';
        }

        $this->db->select('*');
        $this->db->from('ptk');
        if ($status_filter !== 'Semua') {
            $this->db->where('status_keaktifan', $status_filter);
        }
        $this->db->order_by('nama_ptk', 'ASC');
        $ptk_list = $this->db->get()->result_array();

        // Fallback data rekening dari gaji_ptk_setting jika di tabel ptk belum terisi
        if (!empty($ptk_list) && $this->db->table_exists('gaji_ptk_setting')) {
            $gaji_rows = $this->db->get('gaji_ptk_setting')->result_array();
            $gaji_map = [];
            foreach ($gaji_rows as $g) {
                $gaji_map[$g['id_ptk']] = $g;
            }
            foreach ($ptk_list as &$row) {
                $id = $row['id_ptk'];
                if (isset($gaji_map[$id])) {
                    if (empty($row['nama_bank'])) {
                        $row['nama_bank'] = $gaji_map[$id]['nama_bank'];
                    }
                    if (empty($row['nomor_rekening'])) {
                        $row['nomor_rekening'] = $gaji_map[$id]['nomor_rekening'];
                    }
                    if (empty($row['atas_nama'])) {
                        $row['atas_nama'] = $gaji_map[$id]['atas_nama'];
                    }
                }
            }
            unset($row);
        }

        echo json_encode([
            'status' => true,
            'ptk' => $ptk_list
        ]);
    }

    public function update_batch()
    {
        postAllowed();
        $ptk_json = $this->input->post('ptk_json', false);
        if (!empty($ptk_json)) {
            $ptk_data = json_decode($ptk_json, true);
        } else {
            $ptk_data = $this->input->post('ptk');
        }

        if (empty($ptk_data) || !is_array($ptk_data)) {
            echo json_encode(['status' => false, 'message' => 'Data input tidak lengkap atau tidak valid.']);
            return;
        }

        $ptk_columns = $this->db->list_fields('ptk');
        $has_gaji_table = $this->db->table_exists('gaji_ptk_setting');
        $has_fp_table = $this->db->table_exists('fingerprint_tasks');

        $this->db->trans_start();

        $count = 0;
        foreach ($ptk_data as $id_ptk => $fields) {
            if (empty($fields) || !is_array($fields)) {
                continue;
            }

            $old_ptk = $this->db->get_where('ptk', ['id_ptk' => $id_ptk])->row();
            if (!$old_ptk) {
                continue;
            }

            // Normalisasi field khusus sebelum update
            if (array_key_exists('pin_fingerprint', $fields)) {
                $pin_val = trim((string) $fields['pin_fingerprint']);
                $fields['pin_fingerprint'] = ($pin_val !== '' && intval($pin_val) > 0) ? intval($pin_val) : null;
            }

            foreach (['tanggal_lahir', 'tgl_sk_pengangkatan'] as $date_col) {
                if (array_key_exists($date_col, $fields) && trim((string) $fields[$date_col]) === '') {
                    $fields[$date_col] = null;
                }
            }

            // Tangani sinkronisasi rekening bank
            $rekening_sync = [];
            foreach (['nama_bank', 'nomor_rekening', 'atas_nama'] as $rek_col) {
                if (array_key_exists($rek_col, $fields)) {
                    $val = $fields[$rek_col] !== null ? trim((string) $fields[$rek_col]) : null;
                    $fields[$rek_col] = $val;
                    $rekening_sync[$rek_col] = $val;
                }
            }

            // Filter hanya kolom yang benar-benar ada di tabel ptk
            $update_data = [];
            foreach ($fields as $col => $val) {
                if ($col !== 'id_ptk' && in_array($col, $ptk_columns, true)) {
                    $update_data[$col] = is_string($val) ? trim($val) : $val;
                }
            }

            if (!empty($update_data)) {
                $this->db->where('id_ptk', $id_ptk)->update('ptk', $update_data);
                $count++;
            }

            // Sinkronkan informasi rekening ke gaji_ptk_setting jika ada perubahan kolom rekening
            if (!empty($rekening_sync) && $has_gaji_table) {
                $gaji_setting = $this->db->get_where('gaji_ptk_setting', ['id_ptk' => $id_ptk])->row();
                if ($gaji_setting) {
                    $this->db->where('id_ptk', $id_ptk)->update('gaji_ptk_setting', $rekening_sync);
                } else {
                    $has_rek_val = false;
                    foreach ($rekening_sync as $rv) {
                        if (!empty($rv)) {
                            $has_rek_val = true;
                            break;
                        }
                    }
                    if ($has_rek_val) {
                        $rekening_sync['id_ptk'] = $id_ptk;
                        $this->db->insert('gaji_ptk_setting', $rekening_sync);
                    }
                }
            }

            // Sinkronkan ke mesin fingerprint jika PIN / NIY / Nama berubah
            if ($has_fp_table && (array_key_exists('pin_fingerprint', $update_data) || array_key_exists('niy', $update_data) || array_key_exists('nama_ptk', $update_data))) {
                $old_pin = !empty($old_ptk->pin_fingerprint) ? intval($old_ptk->pin_fingerprint) : intval($old_ptk->niy);
                $new_pin_raw = array_key_exists('pin_fingerprint', $update_data) ? $update_data['pin_fingerprint'] : $old_ptk->pin_fingerprint;
                $new_niy_raw = array_key_exists('niy', $update_data) ? $update_data['niy'] : $old_ptk->niy;
                $new_nama = array_key_exists('nama_ptk', $update_data) ? $update_data['nama_ptk'] : $old_ptk->nama_ptk;
                $new_pin = !empty($new_pin_raw) ? intval($new_pin_raw) : intval($new_niy_raw);

                if ($old_pin != $new_pin) {
                    if ($old_pin > 0) {
                        $this->db->insert('fingerprint_tasks', [
                            'action' => 'DEL_USER',
                            'pin'    => $old_pin,
                            'status' => 'pending'
                        ]);
                    }
                    if ($new_pin > 0) {
                        $this->db->insert('fingerprint_tasks', [
                            'action' => 'SET_USER',
                            'pin'    => $new_pin,
                            'nama'   => mb_substr($new_nama, 0, 15),
                            'status' => 'pending'
                        ]);
                    }
                } elseif ($new_pin > 0 && $old_ptk->nama_ptk != $new_nama) {
                    $this->db->insert('fingerprint_tasks', [
                        'action' => 'SET_USER',
                        'pin'    => $new_pin,
                        'nama'   => mb_substr($new_nama, 0, 15),
                        'status' => 'pending'
                    ]);
                }
            }

            // Sinkronkan nama & email ke tabel users jika akun tertaut
            if (array_key_exists('nama_ptk', $update_data) || array_key_exists('email', $update_data)) {
                $user_sync = [];
                if (!empty($update_data['nama_ptk'])) {
                    $user_sync['name'] = $update_data['nama_ptk'];
                }
                if (!empty($update_data['email'])) {
                    $user_sync['email'] = $update_data['email'];
                }
                if (!empty($user_sync)) {
                    $this->db->where('id_ptk', $id_ptk)->update('users', $user_sync);
                }
            }
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            echo json_encode(['status' => false, 'message' => 'Gagal memperbarui data PTK. Pastikan tidak ada NIK, Email, atau PIN Sidik Jari yang duplikat.']);
        } else {
            $this->activity_model->add(logged('name') . " melakukan sunting masal untuk $count data PTK.");
            echo json_encode(['status' => true, 'message' => "Berhasil memperbarui $count data PTK."]);
        }
    }
}
