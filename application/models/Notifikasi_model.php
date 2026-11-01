<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Notifikasi_model extends MY_Model
{
    public $table = 'notifikasi';

    public function __construct()
    {
        parent::__construct();
        $this->ensure_table();
    }

    /**
     * Memastikan tabel notifikasi dan indeksnya siap digunakan.
     * Kategori dibagi menjadi 2 kategori utama:
     * - 'umum'   : Notifikasi penting (Gaji, Surat/SK, Kepanitiaan, Kedisiplinan Siswa, Rekam Medis, SPMB, Sarpras, Sistem)
     * - 'jadwal' : Notifikasi Jadwal Mengajar (Jadwal KBM Harian, Pengingat Agenda, Perubahan Slot/Jadwal, Inval/Takeover)
     */
    public function ensure_table()
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $ensured = true;

        if (!$this->db->table_exists('notifikasi')) {
            $this->db->query("
                CREATE TABLE `notifikasi` (
                    `id_notifikasi` INT(11) NOT NULL AUTO_INCREMENT,
                    `kategori` ENUM('umum','jadwal') NOT NULL DEFAULT 'umum',
                    `tipe` VARCHAR(50) NOT NULL DEFAULT 'info',
                    `id_user` INT(11) DEFAULT NULL,
                    `id_ptk` INT(11) DEFAULT NULL,
                    `judul` VARCHAR(255) NOT NULL,
                    `pesan` TEXT NOT NULL,
                    `tautan` VARCHAR(255) DEFAULT NULL,
                    `icon` VARCHAR(80) DEFAULT 'solar:bell-bing-bold',
                    `warna` VARCHAR(30) DEFAULT 'primary',
                    `ref_id` VARCHAR(120) DEFAULT NULL,
                    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                    `read_at` DATETIME DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id_notifikasi`),
                    KEY `idx_notif_user_read` (`id_user`, `kategori`, `is_read`),
                    KEY `idx_notif_ptk_read` (`id_ptk`, `kategori`, `is_read`),
                    KEY `idx_notif_ref` (`ref_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } else {
            // Pastikan kolom id_user memiliki index agar query per-user cepat
            $idx_user = $this->db->query("SHOW INDEX FROM `notifikasi` WHERE Key_name = 'idx_notif_user_read'")->row();
            if (!$idx_user) {
                @$this->db->query("ALTER TABLE `notifikasi` ADD INDEX `idx_notif_user_read` (`id_user`, `kategori`, `is_read`)");
            }
        }
    }

    /**
     * Sinkronisasi notifikasi yang awalnya dikirim ke id_ptk (saat id_user belum terisi)
     * agar langsung terikat ke id_user pemilik id_ptk tersebut.
     */
    public function claim_ptk_notifications($id_user, $id_ptk)
    {
        $id_user = (int)$id_user;
        $id_ptk  = (int)$id_ptk;
        if ($id_user <= 0 || $id_ptk <= 0) {
            return;
        }

        $this->db->where('id_ptk', $id_ptk);
        $this->db->where('(id_user IS NULL OR id_user = 0)', null, false);
        $this->db->update('notifikasi', ['id_user' => $id_user]);
    }

    /**
     * Filter klausa kepemilikan notifikasi agar setiap user 100% terpisah.
     */
    private function apply_owner_filter($id_user, $id_ptk = 0, $alias = '')
    {
        $prefix  = $alias ? ($alias . '.') : '';
        $id_user = (int)$id_user;
        $id_ptk  = (int)$id_ptk;

        $this->db->group_start();
        $this->db->where($prefix . 'id_user', $id_user);
        if ($id_ptk > 0) {
            $this->db->or_group_start();
            $this->db->where("({$prefix}id_user IS NULL OR {$prefix}id_user = 0)", null, false);
            $this->db->where($prefix . 'id_ptk', $id_ptk);
            $this->db->group_end();
        }
        $this->db->group_end();
    }

    /**
     * Normalisasi kategori ke 'umum' atau 'jadwal'
     */
    private function normalize_kategori($kategori, $tipe = '')
    {
        $kat = strtolower(trim((string)$kategori));
        if ($kat === 'jadwal' || $kat === 'jadwal_mengajar' || $kat === 'kbm') {
            return 'jadwal';
        }
        $tipe_clean = strtolower(trim((string)$tipe));
        if (in_array($tipe_clean, ['jadwal', 'jadwal_harian', 'agenda_reminder', 'revisi_jadwal', 'takeover_jadwal', 'inval_kbm'], true)) {
            return 'jadwal';
        }
        return 'umum';
    }

    /**
     * Push notifikasi ke 1 akun User spesifik (terpisah per id_user).
     */
    public function push_to_user($id_user, array $data, $id_ptk = null)
    {
        $id_user = (int)$id_user;
        if ($id_user <= 0) {
            return false;
        }

        if ($id_ptk === null) {
            $u = $this->db->select('id_ptk')->get_where('users', ['id' => $id_user])->row();
            $id_ptk = ($u && !empty($u->id_ptk)) ? (int)$u->id_ptk : null;
        } else {
            $id_ptk = (int)$id_ptk ?: null;
        }

        $tipe     = $data['tipe'] ?? 'info';
        $kategori = $this->normalize_kategori($data['kategori'] ?? 'umum', $tipe);
        $ref_id   = !empty($data['ref_id']) ? trim((string)$data['ref_id']) : null;

        // Cegah duplikasi notifikasi dengan ref_id yang sama untuk user yang sama
        if ($ref_id !== null && $ref_id !== '') {
            $this->db->where('ref_id', $ref_id);
            $this->db->where('id_user', $id_user);
            $existing = $this->db->get('notifikasi')->row();
            if ($existing) {
                return (int)$existing->id_notifikasi;
            }
        }

        $payload = [
            'kategori'   => $kategori,
            'tipe'       => substr((string)$tipe, 0, 50),
            'id_user'    => $id_user,
            'id_ptk'     => $id_ptk,
            'judul'      => substr(trim((string)($data['judul'] ?? 'Pemberitahuan Sistem')), 0, 255),
            'pesan'      => trim((string)($data['pesan'] ?? '')),
            'tautan'     => !empty($data['tautan']) ? trim((string)$data['tautan']) : null,
            'icon'       => !empty($data['icon']) ? trim((string)$data['icon']) : ($kategori === 'jadwal' ? 'solar:calendar-mark-bold' : 'solar:bell-bing-bold'),
            'warna'      => !empty($data['warna']) ? trim((string)$data['warna']) : ($kategori === 'jadwal' ? 'info' : 'primary'),
            'ref_id'     => $ref_id,
            'is_read'    => 0,
            'read_at'    => null,
            'created_at' => $data['created_at'] ?? date('Y-m-d H:i:s'),
        ];

        $this->db->insert('notifikasi', $payload);
        return (int)$this->db->insert_id();
    }

    /**
     * Push notifikasi ke PTK berdasarkan id_ptk.
     * Jika PTK memiliki akun di tabel users, dikirim ke id_user masing-masing.
     * Jika belum punya akun user, tetap disimpan dengan id_ptk agar muncul saat akunnya dibuat/ditautkan.
     */
    public function push_to_ptk($id_ptk, array $data)
    {
        $id_ptk = (int)$id_ptk;
        if ($id_ptk <= 0) {
            return false;
        }

        $users = $this->db->select('id, id_ptk')
            ->where('id_ptk', $id_ptk)
            ->where('status', 1)
            ->get('users')
            ->result();

        if (!empty($users)) {
            $last_id = 0;
            foreach ($users as $u) {
                $user_data = $data;
                if (!empty($data['ref_id']) && count($users) > 1) {
                    $user_data['ref_id'] = $data['ref_id'] . '_u' . (int)$u->id;
                }
                $last_id = $this->push_to_user((int)$u->id, $user_data, $id_ptk);
            }
            return $last_id;
        }

        // Fallback: Simpan untuk id_ptk meskipun id_user belum dikaitkan
        $tipe     = $data['tipe'] ?? 'info';
        $kategori = $this->normalize_kategori($data['kategori'] ?? 'umum', $tipe);
        $ref_id   = !empty($data['ref_id']) ? trim((string)$data['ref_id']) : null;

        if ($ref_id !== null && $ref_id !== '') {
            $this->db->where('ref_id', $ref_id);
            $this->db->where('id_ptk', $id_ptk);
            $existing = $this->db->get('notifikasi')->row();
            if ($existing) {
                return (int)$existing->id_notifikasi;
            }
        }

        $payload = [
            'kategori'   => $kategori,
            'tipe'       => substr((string)$tipe, 0, 50),
            'id_user'    => null,
            'id_ptk'     => $id_ptk,
            'judul'      => substr(trim((string)($data['judul'] ?? 'Pemberitahuan Sistem')), 0, 255),
            'pesan'      => trim((string)($data['pesan'] ?? '')),
            'tautan'     => !empty($data['tautan']) ? trim((string)$data['tautan']) : null,
            'icon'       => !empty($data['icon']) ? trim((string)$data['icon']) : ($kategori === 'jadwal' ? 'solar:calendar-mark-bold' : 'solar:bell-bing-bold'),
            'warna'      => !empty($data['warna']) ? trim((string)$data['warna']) : ($kategori === 'jadwal' ? 'info' : 'primary'),
            'ref_id'     => $ref_id,
            'is_read'    => 0,
            'read_at'    => null,
            'created_at' => $data['created_at'] ?? date('Y-m-d H:i:s'),
        ];

        $this->db->insert('notifikasi', $payload);
        return (int)$this->db->insert_id();
    }

    /**
     * Push notifikasi ke seluruh user yang memegang Role tertentu (ID role atau Nama role).
     * Setiap user mendapatkan record terpisah sehingga status baca (is_read) tidak saling mengganggu.
     */
    public function push_to_role($roles, array $data, $exclude_user_id = null)
    {
        if (!is_array($roles)) {
            $roles = [$roles];
        }

        $role_ids = [];
        foreach ($roles as $r) {
            if (is_numeric($r)) {
                $role_ids[] = (int)$r;
            } else {
                $row = $this->db->select('id')
                    ->like('title', trim((string)$r), 'none')
                    ->get('roles')
                    ->row();
                if (!$row) {
                    $row = $this->db->select('id')
                        ->like('title', trim((string)$r))
                        ->get('roles')
                        ->row();
                }
                if ($row) {
                    $role_ids[] = (int)$row->id;
                }
            }
        }

        $role_ids = array_values(array_unique(array_filter($role_ids)));
        if (empty($role_ids)) {
            return 0;
        }

        $user_ids = [];

        // 1. Dari kolom users.role
        $u_direct = $this->db->select('id, id_ptk')
            ->where_in('role', $role_ids)
            ->where('status', 1)
            ->get('users')
            ->result();
        foreach ($u_direct as $u) {
            $user_ids[(int)$u->id] = (int)$u->id_ptk;
        }

        // 2. Dari tabel user_roles (multi-role)
        if ($this->db->table_exists('user_roles')) {
            $u_multi = $this->db->select('u.id, u.id_ptk')
                ->from('user_roles ur')
                ->join('users u', 'u.id = ur.user_id', 'inner')
                ->where_in('ur.role_id', $role_ids)
                ->where('u.status', 1)
                ->get()
                ->result();
            foreach ($u_multi as $u) {
                $user_ids[(int)$u->id] = (int)$u->id_ptk;
            }
        }

        $count = 0;
        foreach ($user_ids as $uid => $id_ptk) {
            if ($exclude_user_id !== null && (int)$uid === (int)$exclude_user_id) {
                continue;
            }
            $user_data = $data;
            if (!empty($data['ref_id'])) {
                $user_data['ref_id'] = $data['ref_id'] . '_u' . (int)$uid;
            }
            if ($this->push_to_user($uid, $user_data, $id_ptk ?: null)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Push notifikasi ke Wali Kelas berdasarkan id_pembelajaran
     */
    public function push_to_wali_kelas_by_pembelajaran($id_pembelajaran, array $data)
    {
        $id_pembelajaran = (int)$id_pembelajaran;
        if ($id_pembelajaran <= 0) {
            return false;
        }

        $row = $this->db->select('pb.id_pembelajaran, pb.id_ptk_wali, r.id_ptk_walikelas, r.nama_rombel')
            ->from('pembelajaran pb')
            ->join('rombel r', 'r.id_rombel = pb.id_rombel', 'left')
            ->where('pb.id_pembelajaran', $id_pembelajaran)
            ->get()
            ->row();

        if (!$row) {
            return false;
        }

        $id_ptk_wali = !empty($row->id_ptk_wali) ? (int)$row->id_ptk_wali : (!empty($row->id_ptk_walikelas) ? (int)$row->id_ptk_walikelas : 0);
        if ($id_ptk_wali <= 0) {
            return false;
        }

        return $this->push_to_ptk($id_ptk_wali, $data);
    }

    /**
     * Push notifikasi ke Wali Kelas dari seorang Siswa (berdasarkan id_siswa)
     */
    public function push_to_wali_kelas_by_siswa($id_siswa, array $data)
    {
        $id_siswa = (int)$id_siswa;
        if ($id_siswa <= 0) {
            return false;
        }

        // Cari di pembelajaran_siswa tahun pelajaran aktif
        $row = $this->db->select('pb.id_pembelajaran, pb.id_ptk_wali, r.id_ptk_walikelas, r.nama_rombel')
            ->from('pembelajaran_siswa ps')
            ->join('pembelajaran pb', 'pb.id_pembelajaran = ps.id_pembelajaran', 'inner')
            ->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = pb.id_tahun_pelajaran', 'inner')
            ->join('rombel r', 'r.id_rombel = pb.id_rombel', 'left')
            ->where('ps.peserta_didik_id', (string)$id_siswa)
            ->where('tp.status', 'Aktif')
            ->where('pb.status', 'Aktif')
            ->order_by('pb.id_pembelajaran', 'DESC')
            ->get()
            ->row();

        if ($row) {
            $id_ptk_wali = !empty($row->id_ptk_wali) ? (int)$row->id_ptk_wali : (!empty($row->id_ptk_walikelas) ? (int)$row->id_ptk_walikelas : 0);
            if ($id_ptk_wali > 0) {
                return $this->push_to_ptk($id_ptk_wali, $data);
            }
        }

        // Fallback dari kolom siswa.rombel
        $siswa = $this->db->select('rombel')->get_where('siswa', ['id_siswa' => $id_siswa])->row();
        if ($siswa && !empty($siswa->rombel)) {
            $r = $this->db->select('id_rombel, id_ptk_walikelas')
                ->where('nama_rombel', $siswa->rombel)
                ->where('status', 'Aktif')
                ->get('rombel')
                ->row();
            if ($r && !empty($r->id_ptk_walikelas)) {
                return $this->push_to_ptk((int)$r->id_ptk_walikelas, $data);
            }
        }

        return false;
    }

    /**
     * Hitung jumlah notifikasi belum dibaca (Total, Umum, dan Jadwal Mengajar) untuk user aktif
     */
    public function get_unread_counts($id_user, $id_ptk = 0)
    {
        $id_user = (int)$id_user;
        $id_ptk  = (int)$id_ptk;
        $this->claim_ptk_notifications($id_user, $id_ptk);

        $this->db->select("kategori, COUNT(*) as total");
        $this->db->from('notifikasi');
        $this->apply_owner_filter($id_user, $id_ptk);
        $this->db->where('is_read', 0);
        $this->db->group_by('kategori');
        $rows = $this->db->get()->result();

        $umum   = 0;
        $jadwal = 0;
        foreach ($rows as $r) {
            if ($r->kategori === 'jadwal') {
                $jadwal += (int)$r->total;
            } else {
                $umum += (int)$r->total;
            }
        }

        return [
            'total'  => $umum + $jadwal,
            'umum'   => $umum,
            'jadwal' => $jadwal,
        ];
    }

    /**
     * Ambil data notifikasi untuk dropdown navbar (terpisah tab Umum dan tab Jadwal Mengajar)
     */
    public function get_dropdown_data($id_user, $id_ptk = 0, $limit_per_tab = 10)
    {
        $id_user = (int)$id_user;
        $id_ptk  = (int)$id_ptk;
        $counts  = $this->get_unread_counts($id_user, $id_ptk);

        // Tab 1: Umum
        $this->db->from('notifikasi');
        $this->apply_owner_filter($id_user, $id_ptk);
        $this->db->where('kategori', 'umum');
        $this->db->order_by('is_read', 'ASC');
        $this->db->order_by('created_at', 'DESC');
        $this->db->order_by('id_notifikasi', 'DESC');
        $this->db->limit((int)$limit_per_tab);
        $umum_list = $this->db->get()->result();

        // Tab 2: Jadwal Mengajar
        $this->db->from('notifikasi');
        $this->apply_owner_filter($id_user, $id_ptk);
        $this->db->where('kategori', 'jadwal');
        $this->db->order_by('is_read', 'ASC');
        $this->db->order_by('created_at', 'DESC');
        $this->db->order_by('id_notifikasi', 'DESC');
        $this->db->limit((int)$limit_per_tab);
        $jadwal_list = $this->db->get()->result();

        // Cari notifikasi belum dibaca paling baru untuk pemicu Toast / Browser Push
        $this->db->from('notifikasi');
        $this->apply_owner_filter($id_user, $id_ptk);
        $this->db->where('is_read', 0);
        $this->db->order_by('id_notifikasi', 'DESC');
        $this->db->limit(1);
        $latest_unread = $this->db->get()->row();

        return [
            'counts'        => $counts,
            'umum'          => $umum_list,
            'jadwal'        => $jadwal_list,
            'latest_unread' => $latest_unread,
        ];
    }

    /**
     * Ambil daftar lengkap untuk halaman Pusat Notifikasi (/notifikasi)
     */
    public function get_list($id_user, $id_ptk = 0, $kategori = 'all', $status_baca = 'all', $search = '', $limit = 50, $offset = 0)
    {
        $id_user = (int)$id_user;
        $id_ptk  = (int)$id_ptk;
        $this->claim_ptk_notifications($id_user, $id_ptk);

        $this->db->from('notifikasi');
        $this->apply_owner_filter($id_user, $id_ptk);

        if ($kategori === 'umum' || $kategori === 'jadwal') {
            $this->db->where('kategori', $kategori);
        }
        if ($status_baca === 'unread') {
            $this->db->where('is_read', 0);
        } elseif ($status_baca === 'read') {
            $this->db->where('is_read', 1);
        }
        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('judul', $search);
            $this->db->or_like('pesan', $search);
            $this->db->group_end();
        }

        $this->db->order_by('is_read', 'ASC');
        $this->db->order_by('created_at', 'DESC');
        $this->db->order_by('id_notifikasi', 'DESC');
        $this->db->limit((int)$limit, (int)$offset);
        return $this->db->get()->result();
    }

    public function get_by_id_for_user($id_notifikasi, $id_user, $id_ptk = 0)
    {
        $this->db->from('notifikasi');
        $this->db->where('id_notifikasi', (int)$id_notifikasi);
        $this->apply_owner_filter($id_user, $id_ptk);
        return $this->db->get()->row();
    }

    public function mark_as_read($id_notifikasi, $id_user, $id_ptk = 0)
    {
        $notif = $this->get_by_id_for_user($id_notifikasi, $id_user, $id_ptk);
        if (!$notif) {
            return false;
        }
        if ((int)$notif->is_read === 0) {
            $this->db->where('id_notifikasi', (int)$id_notifikasi)->update('notifikasi', [
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return $notif;
    }

    public function mark_all_as_read($id_user, $id_ptk = 0, $kategori = 'all')
    {
        $this->apply_owner_filter($id_user, $id_ptk);
        if ($kategori === 'umum' || $kategori === 'jadwal') {
            $this->db->where('kategori', $kategori);
        }
        $this->db->where('is_read', 0);
        return $this->db->update('notifikasi', [
            'is_read' => 1,
            'read_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function delete_for_user($id_notifikasi, $id_user, $id_ptk = 0)
    {
        $notif = $this->get_by_id_for_user($id_notifikasi, $id_user, $id_ptk);
        if (!$notif) {
            return false;
        }
        return $this->db->delete('notifikasi', ['id_notifikasi' => (int)$id_notifikasi]);
    }

    public function delete_read_for_user($id_user, $id_ptk = 0, $kategori = 'all')
    {
        $this->apply_owner_filter($id_user, $id_ptk);
        if ($kategori === 'umum' || $kategori === 'jadwal') {
            $this->db->where('kategori', $kategori);
        }
        $this->db->where('is_read', 1);
        return $this->db->delete('notifikasi');
    }

    /**
     * Pengecekan otomatis harian (Smart Daily Generator) per user saat mengakses aplikasi.
     * Dibatasi menggunakan session throttle agar hanya berjalan 1x setiap 10 menit per user.
     */
    public function run_daily_smart_checks($id_user, $id_ptk = 0, array $user_roles = [], $is_admin = false, $force = false)
    {
        $id_user = (int)$id_user;
        $id_ptk  = (int)$id_ptk;
        if ($id_user <= 0) {
            return;
        }

        $today     = date('Y-m-d');
        $sess_key  = 'mkdc_notif_check_' . $id_user . '_' . $today;
        $last_time = (int)$this->session->userdata($sess_key);

        if (!$force && $last_time > 0 && (time() - $last_time) < 600) {
            return;
        }
        $this->session->set_userdata($sess_key, time());

        $hari_map = [
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
            'Sunday'    => 'Minggu',
        ];
        $hari_ini = $hari_map[date('l')] ?? 'Senin';

        // Cari header jadwal yang berlaku efektif hari ini
        $tp_aktif = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
        $id_tp    = $tp_aktif ? (int)$tp_aktif->id_tahun_pelajaran : 0;

        $this->db->from('jadwal_pelajaran_header h');
        if ($id_tp > 0) {
            $this->db->where('h.id_tahun_pelajaran', $id_tp);
        }
        $this->db->where_in('h.status', ['Aktif', 'Nonaktif']);
        $this->db->where('h.tanggal_mulai_efektif <=', $today);
        $this->db->order_by('h.tanggal_mulai_efektif', 'DESC');
        $this->db->order_by("CASE WHEN h.status = 'Aktif' THEN 1 ELSE 2 END", 'ASC', false);
        $this->db->order_by('h.id_jadwal_header', 'DESC');
        $header_jadwal = $this->db->get()->row();

        if (!$header_jadwal && $id_tp > 0) {
            $header_jadwal = $this->db->order_by('id_jadwal_header', 'DESC')
                ->get_where('jadwal_pelajaran_header', ['id_tahun_pelajaran' => $id_tp, 'status' => 'Aktif'])
                ->row();
        }

        // =====================================================================
        // A. PENGECEKAN KHUSUS PTK / GURU (PISAH KATEGORI 'jadwal' & 'umum')
        // =====================================================================
        if ($id_ptk > 0) {
            // 1. [KATEGORI: JADWAL MENGAJAR] Pemberitahuan Jadwal Mengajar Hari Ini & Pengingat Agenda
            if ($header_jadwal) {
                $has_j_ptk = $this->db->field_exists('id_ptk', 'jadwal_pelajaran_item');
                $ptk_expr  = $has_j_ptk
                    ? 'COALESCE(NULLIF(pm.id_ptk, 0), NULLIF(j.id_ptk, 0), pm.id_ptk_pemilik)'
                    : 'COALESCE(NULLIF(pm.id_ptk, 0), pm.id_ptk_pemilik)';

                $slots_today = $this->db->select("j.id_jadwal, j.slot_ke, j.id_pembelajaran, j.id_mapel, m.nama_mapel, m.mapel_singkat, r.nama_rombel, pm.id_pembelajaran_mapel", false)
                    ->from('jadwal_pelajaran_item j')
                    ->join('pembelajaran pb', "pb.id_pembelajaran = j.id_pembelajaran AND pb.status = 'Aktif'", 'inner')
                    ->join('rombel r', "r.id_rombel = pb.id_rombel AND r.status = 'Aktif'", 'inner')
                    ->join('mapel m', 'm.id_mapel = j.id_mapel', 'left')
                    ->join('pembelajaran_mapel pm', 'pm.id_pembelajaran = j.id_pembelajaran AND pm.id_mapel = j.id_mapel', 'left')
                    ->where('j.id_jadwal_header', (int)$header_jadwal->id_jadwal_header)
                    ->where('j.hari', $hari_ini)
                    ->where("{$ptk_expr} = " . (int)$id_ptk, null, false)
                    ->order_by('j.slot_ke', 'ASC')
                    ->get()
                    ->result();

                if (!empty($slots_today)) {
                    $grouped_kelas = [];
                    $pm_ids        = [];
                    foreach ($slots_today as $st) {
                        $key = $st->nama_rombel . ' (' . ($st->mapel_singkat ?: $st->nama_mapel) . ')';
                        $grouped_kelas[$key][] = $st->slot_ke;
                        if (!empty($st->id_pembelajaran_mapel)) {
                            $pm_ids[(int)$st->id_pembelajaran_mapel] = $st->nama_rombel . ' - ' . ($st->mapel_singkat ?: $st->nama_mapel);
                        }
                    }

                    $rincian_teks = [];
                    foreach ($grouped_kelas as $kls_mapel => $jam_list) {
                        $rincian_teks[] = $kls_mapel . ' [Jam ke-' . implode(',', $jam_list) . ']';
                    }

                    $this->push_to_user($id_user, [
                        'kategori' => 'jadwal',
                        'tipe'     => 'jadwal_harian',
                        'judul'    => 'Jadwal Mengajar Hari Ini (' . $hari_ini . ', ' . date('d/m/Y') . ')',
                        'pesan'    => 'Anda memiliki ' . count($slots_today) . ' JP jadwal mengajar hari ini: ' . implode('; ', $rincian_teks) . '.',
                        'tautan'   => 'guru',
                        'icon'     => 'solar:calendar-mark-bold',
                        'warna'    => 'info',
                        'ref_id'   => 'jadwal_harian_' . $today . '_ptk_' . $id_ptk,
                    ], $id_ptk);

                    // Cek apakah Agenda Pembelajaran hari ini sudah diisi untuk kelas yang diajar
                    if (!empty($pm_ids) && $this->db->table_exists('agenda_pembelajaran')) {
                        $belum_agenda = [];
                        foreach ($pm_ids as $id_pm => $label_kls) {
                            $agenda_done = $this->db->where('id_pembelajaran_mapel', (int)$id_pm)
                                ->where('tanggal', $today)
                                ->get('agenda_pembelajaran')
                                ->num_rows();
                            if ($agenda_done == 0) {
                                $belum_agenda[] = $label_kls;
                            }
                        }

                        if (!empty($belum_agenda)) {
                            $this->push_to_user($id_user, [
                                'kategori' => 'jadwal',
                                'tipe'     => 'agenda_reminder',
                                'judul'    => 'Pengingat Agenda & Presensi KBM Hari Ini',
                                'pesan'    => 'Jangan lupa mengisi Agenda Pembelajaran & Presensi Siswa untuk kelas: ' . implode(', ', $belum_agenda) . '.',
                                'tautan'   => 'perangkat_pembelajaran/agenda',
                                'icon'     => 'solar:notebook-bookmark-bold',
                                'warna'    => 'warning',
                                'ref_id'   => 'agenda_rem_' . $today . '_ptk_' . $id_ptk,
                            ], $id_ptk);
                        }
                    }
                }
            }

            // 2. [KATEGORI: JADWAL MENGAJAR] Pemberitahuan Tugas Inval / Guru Pengganti Hari Ini
            if ($this->db->table_exists('gaji_ceklis_harian_kbm')) {
                $inval_rows = $this->db->select('c.slot_ke, c.status_kehadiran, r.nama_rombel, m.nama_mapel, p_asli.nama_ptk as guru_asli')
                    ->from('gaji_ceklis_harian_kbm c')
                    ->join('pembelajaran pb', 'pb.id_pembelajaran = c.id_pembelajaran', 'left')
                    ->join('rombel r', 'r.id_rombel = pb.id_rombel', 'left')
                    ->join('mapel m', 'm.id_mapel = c.id_mapel', 'left')
                    ->join('ptk p_asli', 'p_asli.id_ptk = c.id_ptk_asli', 'left')
                    ->where('c.tanggal', $today)
                    ->where('c.id_ptk_pengganti', $id_ptk)
                    ->get()
                    ->result();

                foreach ($inval_rows as $inv) {
                    $jenis_inval = ($inv->status_kehadiran === 'Titip_Tugas') ? 'Titip Tugas' : 'Inval Mengajar Penuh';
                    $this->push_to_user($id_user, [
                        'kategori' => 'jadwal',
                        'tipe'     => 'inval_kbm',
                        'judul'    => 'Penugasan ' . $jenis_inval . ' (' . ($inv->nama_rombel ?: '-') . ')',
                        'pesan'    => 'Anda tercatat sebagai guru pengganti (' . $jenis_inval . ') untuk mapel ' . ($inv->nama_mapel ?: '-') . ' di kelas ' . ($inv->nama_rombel ?: '-') . ' Jam ke-' . $inv->slot_ke . ' menggantikan ' . ($inv->guru_asli ?: 'Guru Mapel') . '.',
                        'tautan'   => 'gaji_saya',
                        'icon'     => 'solar:user-hand-up-bold',
                        'warna'    => 'primary',
                        'ref_id'   => 'inval_' . $today . '_slot_' . $inv->slot_ke . '_' . ($inv->nama_rombel ?: '') . '_ptk_' . $id_ptk,
                    ], $id_ptk);
                }
            }

            // 3. [KATEGORI: UMUM] Slip Gaji yang Sudah Final / Dibayarkan
            if ($this->db->table_exists('gaji_slip') && $this->db->table_exists('gaji_periode')) {
                $slips = $this->db->select('s.id_slip, s.id_periode, s.gaji_bersih, p.nama_periode, p.status')
                    ->from('gaji_slip s')
                    ->join('gaji_periode p', 'p.id_periode = s.id_periode', 'inner')
                    ->where('s.id_ptk', $id_ptk)
                    ->where_in('p.status', ['Final', 'Dibayarkan'])
                    ->order_by('p.id_periode', 'DESC')
                    ->limit(3)
                    ->get()
                    ->result();

                foreach ($slips as $sl) {
                    $nominal_rp = 'Rp ' . number_format((float)$sl->gaji_bersih, 0, ',', '.');
                    $this->push_to_user($id_user, [
                        'kategori' => 'umum',
                        'tipe'     => 'gaji',
                        'judul'    => 'Slip Gaji Terbit: ' . $sl->nama_periode,
                        'pesan'    => 'Rincian Slip Gaji Anda untuk periode ' . $sl->nama_periode . ' (' . $nominal_rp . ') telah difinalisasi. Klik untuk melihat detail penerimaan.',
                        'tautan'   => 'gaji_saya',
                        'icon'     => 'solar:wallet-money-bold',
                        'warna'    => 'success',
                        'ref_id'   => 'slip_final_' . (int)$sl->id_periode . '_ptk_' . $id_ptk,
                    ], $id_ptk);
                }
            }

            // 4. [KATEGORI: UMUM] Kepanitiaan yang Diikuti PTK
            if ($this->db->table_exists('kepanitiaan_anggota') && $this->db->table_exists('kepanitiaan')) {
                $panitias = $this->db->select('ka.id_kepanitiaan, ka.jabatan, k.nama_kepanitiaan')
                    ->from('kepanitiaan_anggota ka')
                    ->join('kepanitiaan k', 'k.id_kepanitiaan = ka.id_kepanitiaan', 'inner')
                    ->where('ka.id_ptk', $id_ptk)
                    ->order_by('ka.id_kepanitiaan', 'DESC')
                    ->limit(5)
                    ->get()
                    ->result();

                foreach ($panitias as $pn) {
                    $this->push_to_user($id_user, [
                        'kategori' => 'umum',
                        'tipe'     => 'kepanitiaan',
                        'judul'    => 'Penugasan Kepanitiaan: ' . $pn->nama_kepanitiaan,
                        'pesan'    => 'Anda terdaftar sebagai ' . ($pn->jabatan ?: 'Anggota') . ' dalam ' . $pn->nama_kepanitiaan . '.',
                        'tautan'   => 'kepanitiaan/detail/' . (int)$pn->id_kepanitiaan,
                        'icon'     => 'solar:users-group-two-rounded-bold',
                        'warna'    => 'primary',
                        'ref_id'   => 'panitia_' . (int)$pn->id_kepanitiaan . '_ptk_' . $id_ptk,
                    ], $id_ptk);
                }
            }

            // 5. [KATEGORI: UMUM] Notifikasi Khusus Wali Kelas (Pelanggaran Siswa di Kelasnya)
            $rombel_wali = $this->db->select('pb.id_pembelajaran, r.nama_rombel')
                ->from('pembelajaran pb')
                ->join('pembelajaran_tahun_pelajaran tp', "tp.id_tahun_pelajaran = pb.id_tahun_pelajaran AND tp.status = 'Aktif'", 'inner')
                ->join('rombel r', 'r.id_rombel = pb.id_rombel', 'inner')
                ->where('pb.status', 'Aktif')
                ->group_start()
                    ->where('pb.id_ptk_wali', $id_ptk)
                    ->or_where('r.id_ptk_walikelas', $id_ptk)
                ->group_end()
                ->get()
                ->result();

            if (!empty($rombel_wali) && $this->db->table_exists('kedisiplinan_pelanggaran_siswa')) {
                $nama_rombel_list = [];
                foreach ($rombel_wali as $rw) {
                    if (!empty($rw->nama_rombel)) {
                        $nama_rombel_list[] = $rw->nama_rombel;
                    }
                }
                if (!empty($nama_rombel_list)) {
                    $pelanggaran_wali = $this->db->select('kp.id_pelanggaran_siswa, kp.tanggal_pelanggaran, s.nama_siswa, s.rombel, kk.nama_pelanggaran, kk.bobot_poin')
                        ->from('kedisiplinan_pelanggaran_siswa kp')
                        ->join('siswa s', 's.id_siswa = kp.id_siswa', 'inner')
                        ->join('kedisiplinan_pelanggaran_kategori kk', 'kk.id_kategori = kp.id_kategori', 'left')
                        ->where_in('s.rombel', $nama_rombel_list)
                        ->order_by('kp.id_pelanggaran_siswa', 'DESC')
                        ->limit(5)
                        ->get()
                        ->result();

                    foreach ($pelanggaran_wali as $pw) {
                        $this->push_to_user($id_user, [
                            'kategori' => 'umum',
                            'tipe'     => 'kedisiplinan',
                            'judul'    => 'Laporan Kedisiplinan Siswa Perwalian (' . $pw->rombel . ')',
                            'pesan'    => 'Siswa ' . $pw->nama_siswa . ' (' . $pw->rombel . ') tercatat melakukan pelanggaran "' . ($pw->nama_pelanggaran ?: '-') . '" (+' . (int)$pw->bobot_poin . ' poin) pada ' . date('d/m/Y', strtotime($pw->tanggal_pelanggaran)) . '.',
                            'tautan'   => 'kedisiplinan',
                            'icon'     => 'solar:shield-warning-bold',
                            'warna'    => 'danger',
                            'ref_id'   => 'pelanggaran_wali_' . (int)$pw->id_pelanggaran_siswa . '_ptk_' . $id_ptk,
                        ], $id_ptk);
                    }
                }
            }
        }

        // =====================================================================
        // B. PENGECEKAN KHUSUS ADMIN / TAS / KEPALA SEKOLAH
        // =====================================================================
        if ($is_admin) {
            // Pengingat Ceklis Harian KBM jika hari ini ada jadwal aktif tetapi belum ada satupun ceklis disimpan
            if ($header_jadwal && $hari_ini !== 'Minggu' && (int)date('H') >= 9) {
                $ada_jadwal_hari_ini = $this->db->where('id_jadwal_header', (int)$header_jadwal->id_jadwal_header)
                    ->where('hari', $hari_ini)
                    ->count_all_results('jadwal_pelajaran_item');

                if ($ada_jadwal_hari_ini > 0 && $this->db->table_exists('gaji_ceklis_harian_kbm')) {
                    $sudah_ceklis = $this->db->where('tanggal', $today)->count_all_results('gaji_ceklis_harian_kbm');
                    if ($sudah_ceklis == 0) {
                        $this->push_to_user($id_user, [
                            'kategori' => 'umum',
                            'tipe'     => 'gaji_ceklis',
                            'judul'    => 'Pengingat Ceklis Harian KBM (' . $hari_ini . ', ' . date('d/m/Y') . ')',
                            'pesan'    => 'Ceklis Harian KBM untuk hari ini belum dihitung/disimpan. Silakan periksa kehadiran mengajar guru.',
                            'tautan'   => 'penggajian/ceklis_harian?tanggal=' . $today,
                            'icon'     => 'solar:clipboard-check-bold',
                            'warna'    => 'warning',
                            'ref_id'   => 'admin_ceklis_kbm_' . $today,
                        ], $id_ptk ?: null);
                    }
                }
            }
        }
    }
}

