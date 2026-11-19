<?php

defined('BASEPATH') OR exit('No direct script access allowed');



#[\AllowDynamicProperties]
class MY_Controller extends CI_Controller {



	public $page_data;



	/**

	  * Extends by most of controllers not all controllers

	  */



	public function __construct()

	{



		parent::__construct();



		if( !empty($this->db->username) && !empty($this->db->hostname) && !empty($this->db->database) ){ }else{

			$this->users_model->logout();

			die('Database is not configured');

		}

		$this->initializeFingerprintTables();

		

		date_default_timezone_set( setting('timezone') );

		

		$this->config->set_item('language', getUserlang()); 



		$this->lang->load([

			'basic',

			

		], getUserlang() );

		$current_class = strtolower((string) $this->router->fetch_class());
		$current_method = strtolower((string) $this->router->fetch_method());

		// Pengecualian halaman errors & maintenance publik tanpa harus login
		if ($current_class === 'errors' && in_array($current_method, ['offline', 'maintenance'], true)) {
			return;
		}

		if(!is_logged()){

			redirect('login','refresh');

		}

		// Pemeriksaan Mode Pemeliharaan (Maintenance Mode Global)
		if (setting('maintenance_mode') == '1') {
			$exempt_classes = ['settings', 'login', 'logout', 'errors'];
			$is_exempt = in_array($current_class, $exempt_classes, true);

			$global_bypass_key = 'bypass_maint_global';
			if (is_admin_user()) {
				if ($this->input->get('bypass_maint') === '1' || $this->input->get('bypass_maint_global') === '1') {
					$this->session->set_userdata($global_bypass_key, true);
					redirect(current_url());
				}
				if ($this->input->get('lock_maint') === '1' || $this->input->get('lock_maint_global') === '1') {
					$this->session->unset_userdata($global_bypass_key);
					redirect(current_url());
				}
			}

			$is_global_bypassed = is_admin_user() && ($this->session->userdata($global_bypass_key) || $is_exempt);

			if (!$is_global_bypassed) {
				if ($this->input->is_ajax_request()) {
					$this->output->set_status_header(503);
					$this->output->set_content_type('application/json');
					echo json_encode([
						'status'  => 'maintenance',
						'message' => 'Sistem sedang dalam mode perbaikan (maintenance).'
					]);
					exit;
				}

				$this->page_data['url'] = (object) ['assets' => assets_url() . '/'];
				$this->page_data['app'] = (object) ['site_title' => setting('company_name')];
				$this->page_data['page'] = (object) [
					'title'       => 'Pemeliharaan Sistem',
					'titleUrl'    => 'dashboard',
					'subtitleUrl' => 'dashboard',
					'icon'        => 'solar:wrench-bold',
				];

				$data = [
					'maintenance_message' => setting('maintenance_message'),
					'maintenance_until'   => setting('maintenance_until'),
					'url'                 => $this->page_data['url'],
					'app'                 => $this->page_data['app'],
					'page'                => $this->page_data['page'],
				];
				$this->output->set_status_header(503);
				$this->load->view('errors/maintenance', $data);
				$this->output->_display();
				exit;
			}
		}

		// Pemeriksaan Mode Pemeliharaan Per Fitur (Sidebar Menu)
		$active_maint = check_current_feature_maintenance();
		if ($active_maint !== false) {
			$bypass_key = 'bypass_maint_' . $active_maint['key'];

			// Handle parameter URL untuk admin bypass / re-lock
			if (is_admin_user()) {
				if ($this->input->get('bypass_maint') === '1') {
					$this->session->set_userdata($bypass_key, true);
					redirect(current_url());
				}
				if ($this->input->get('lock_maint') === '1') {
					$this->session->unset_userdata($bypass_key);
					redirect(current_url());
				}
			}

			// Cek apakah admin sedang menggunakan bypass sesi
			$is_bypassed = is_admin_user() && (bool)$this->session->userdata($bypass_key);

			if (!$is_bypassed) {
				if ($this->input->is_ajax_request()) {
					$this->output->set_status_header(503);
					$this->output->set_content_type('application/json');
					echo json_encode([
						'status'  => 'maintenance',
						'feature' => $active_maint['key'],
						'message' => 'Fitur ' . $active_maint['title'] . ' sedang dalam masa perbaikan (maintenance).'
					]);
					exit;
				}

				$this->page_data['url'] = (object) ['assets' => assets_url() . '/'];
				$this->page_data['app'] = (object) ['site_title' => setting('company_name')];
				$this->page_data['page'] = (object) [
					'title'       => 'Pemeliharaan: ' . $active_maint['title'],
					'titleUrl'    => 'dashboard',
					'subtitleUrl' => 'dashboard',
					'icon'        => !empty($active_maint['icon']) ? $active_maint['icon'] : 'solar:wrench-bold',
				];

				$data = [
					'is_feature_maintenance' => true,
					'feature_key'            => $active_maint['key'],
					'feature_title'          => $active_maint['title'],
					'maintenance_message'    => 'Fitur ' . $active_maint['title'] . ' saat ini sedang dalam peningkatan performa atau perbaikan sistem. Halaman dikunci untuk sementara waktu.',
					'maintenance_until'      => setting('maintenance_until'),
					'url'                    => $this->page_data['url'],
					'app'                    => $this->page_data['app'],
					'page'                   => $this->page_data['page'],
				];
				$this->output->set_status_header(503);
				$this->load->view('errors/maintenance', $data);
				$this->output->_display();
				exit;
			}
		}

		$userId = logged('id');
		$user_roles = [];
		if ($userId && $this->db->table_exists('user_roles')) {
			foreach ($this->db->get_where('user_roles', ['user_id' => $userId])->result() as $ur) {
				$r_row = $this->db->get_where('roles', ['id' => $ur->role_id])->row();
				if ($r_row) {
					$user_roles[] = strtolower((string) $r_row->title);
				}
			}
		}
		
		// Fallback ke role tunggal jika data user_roles kosong
		if (empty($user_roles)) {
			$role = $this->db->get_where('roles', ['id' => logged('role')])->row();
			if ($role) {
				$user_roles[] = strtolower((string) $role->title);
			}
		}

		// Cek apakah pengguna memiliki peran Admin
		$is_admin_user = false;
		foreach ($user_roles as $r) {
			$r_clean = trim(strtolower((string) $r));
			if ($r_clean === 'admin' || $r_clean === 'administrator' || $r_clean === 'superadmin' || strpos($r_clean, 'admin') !== false) {
				$is_admin_user = true;
				break;
			}
		}

		// Redirect paksa untuk seluruh pengguna non-Admin (Guru, Guru BK, Wakasek, dll) ke Dashboard Guru, 
		// kecualikan segment portal guru, profile, modul berizin (seperti jadwal_pelajaran, kedisiplinan, dll), dan aksi PTK mandiri.
		if (!$is_admin_user) {
			$segment1 = $this->uri->segment(1);
			$segment2 = $this->uri->segment(2);

			// Jika terdeteksi mengakses root / atau dashboard, redirect sesuai role/izin
			if (empty($segment1) || $segment1 === 'dashboard') {
				if (hasPermissions('menu_kepala_sekolah')) {
					redirect('kepala_sekolah', 'refresh');
					return;
				}
				redirect('guru', 'refresh');
				return;
			}

			$allowed_segments = [
				'kepala_sekolah',
				'guru', 
				'profile', 
				'notifikasi',
				'gaji_saya',
				'ekstrakurikuler', 
				'kokurikuler', 
				'kedisiplinan', 
				'pencetakan', 
				'jadwal_pelajaran', 
				'alumni', 
				'buku_induk_siswa', 
				'surat',
				'siswa',
				'ptk',
				'pembelajaran',
				'perangkat_pembelajaran',
				'agenda_pembelajaran',
				'nilai_siswa',
				'tugas_tambahan_ptk',
				'kepanitiaan',
				'tahun_pelajaran',
				'master',
				'master_tugas_tambahan',
				'sarpras',
				'jurnal_guru',
				'errors'
			];

			$allowed_ptk_methods = [
				'ptkUpdate',
				'ptkPendidikanSimpan',
				'ptkPendidikanUpdate',
				'ptkPendidikanHapus',
				'ptkPendidikanUpload',
				'ptkDokumenSimpan',
				'ptkDokumenUpdate',
				'ptkDokumenHapus',
				'getKabupaten',
				'getKecamatan',
				'getKelurahan',
				'ptkJenisDokumenSimpan'
			];

			$has_dynamic_permission = false;
			if (!empty($segment1)) {
				$has_dynamic_permission = hasPermissions($segment1) 
					|| hasPermissions('menu_' . $segment1) 
					|| hasPermissions($segment1 . '_list') 
					|| hasPermissions($segment1 . '_view') 
					|| hasPermissions($segment1 . '_edit');
			}

			$is_allowed = in_array($segment1, $allowed_segments, true) 
				|| $has_dynamic_permission 
				|| ($segment1 === 'ptk' && in_array($segment2, $allowed_ptk_methods, true));

			if (!$is_allowed) {
				redirect('errors/permission_denied', 'refresh');
			}
		}

		// Inisialisasi & pengecekan otomatis notifikasi harian per user (throttled per sesi)
		$this->load->model('Notifikasi_model', 'notifikasi_model');
		$userPtkId = (int) logged('id_ptk');
		if ($userId) {
			$this->notifikasi_model->run_daily_smart_checks((int) $userId, $userPtkId, $user_roles, $is_admin_user);
		}



		$this->page_data['url'] = (object) [

			'assets' => assets_url().'/'

		];



		$this->page_data['app'] = (object) [

			'site_title' => setting('company_name')

		];



		$this->page_data['page'] = (object) [
			'title' => 'Dashboard',
			'titleUrl' => 'dashboard',
			'subtitleUrl' => 'dashboard',
			'icon' => 'solar:home-angle-bold',
			'menu' => 'dashboard',
			'submenu' => '',
		];



	}



	public function change_language()

	{

		// die(var_dump('test_func'));

	}
	private function initializeFingerprintTables()
	{
		$this->load->database();
		
		// 1. Inisialisasi kolom tabel siswa
		if (!$this->db->field_exists('pin_fingerprint', 'siswa')) {
			$this->db->query("ALTER TABLE siswa ADD COLUMN pin_fingerprint INT DEFAULT NULL UNIQUE");
		}
		
		// 2. Inisialisasi kolom tabel ptk
		if (!$this->db->field_exists('pin_fingerprint', 'ptk')) {
			$this->db->query("ALTER TABLE ptk ADD COLUMN pin_fingerprint INT DEFAULT NULL UNIQUE");
		}

		// 3. Inisialisasi tabel presensi_harian (versi baru untuk sync sesi)
		$this->db->query("CREATE TABLE IF NOT EXISTS presensi_harian (
		  id_presensi INT AUTO_INCREMENT PRIMARY KEY,
		  tipe_user ENUM('siswa', 'ptk') NOT NULL,
		  id_user INT NOT NULL,
		  pin INT NOT NULL,
		  tanggal DATE NOT NULL,
		  jam_scan TIME DEFAULT NULL,
		  sesi ENUM('dhuha', 'dzuhur', 'other') DEFAULT 'other',
		  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		  UNIQUE KEY user_tanggal_sesi (tipe_user, id_user, tanggal, sesi),
		  INDEX idx_pin_tanggal (pin, tanggal)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

		// 4. Inisialisasi tabel fingerprint_tasks
		$this->db->query("CREATE TABLE IF NOT EXISTS fingerprint_tasks (
		  id INT AUTO_INCREMENT PRIMARY KEY,
		  action ENUM('SET_USER', 'DEL_USER') NOT NULL,
		  pin INT NOT NULL,
		  nama VARCHAR(150) DEFAULT NULL,
		  status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
		  attempts INT DEFAULT 0,
		  error_message TEXT DEFAULT NULL,
		  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		  INDEX idx_status (status)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

		// Pendaftaran category parent (Level 1)
		$parent_id = 0;
		$check_parent = $this->db->get_where('permissions', ['code' => 'menu_presensi_group'])->row();
		if (!$check_parent) {
			$this->db->insert('permissions', [
				'title' => 'Presensi & Kehadiran',
				'code' => 'menu_presensi_group',
				'level' => 1,
				'parent_id' => 0
			]);
			$parent_id = $this->db->insert_id();
		} else {
			$parent_id = $check_parent->id;
			// Pastikan level dan parent_id ter-update jika salah
			if ($check_parent->level != 1 || $check_parent->parent_id != 0) {
				$this->db->where('id', $parent_id)->update('permissions', ['level' => 1, 'parent_id' => 0]);
			}
		}

		// Pendaftaran sub-menu (Level 2): menu_presensi
		$check_perm = $this->db->get_where('permissions', ['code' => 'menu_presensi'])->row();
		if (!$check_perm) {
			$this->db->insert('permissions', [
				'title' => 'Akses Menu Presensi',
				'code' => 'menu_presensi',
				'level' => 2,
				'parent_id' => $parent_id
			]);
		} else {
			// Perbarui level dan parent_id agar tampil di hierarchy tree
			if ($check_perm->level != 2 || $check_perm->parent_id != $parent_id) {
				$this->db->where('id', $check_perm->id)->update('permissions', ['level' => 2, 'parent_id' => $parent_id, 'title' => 'Akses Menu Presensi']);
			}
		}

		// Pendaftaran sub-menu (Level 2): presensi_view
		$check_perm2 = $this->db->get_where('permissions', ['code' => 'presensi_view'])->row();
		if (!$check_perm2) {
			$this->db->insert('permissions', [
				'title' => 'Akses Lihat Detail Presensi',
				'code' => 'presensi_view',
				'level' => 2,
				'parent_id' => $parent_id
			]);
		} else {
			// Perbarui level dan parent_id agar tampil di hierarchy tree
			if ($check_perm2->level != 2 || $check_perm2->parent_id != $parent_id) {
				$this->db->where('id', $check_perm2->id)->update('permissions', ['level' => 2, 'parent_id' => $parent_id, 'title' => 'Akses Lihat Detail Presensi']);
			}
		}

		// Daftarkan permissions presensi HANYA untuk Admin dan Tenaga Administrasi.
		// Role lain (Guru, Wakasek, dll) harus diaktifkan manual via manajemen role.
		$default_presensi_roles = [1, 3]; // 1=Admin, 3=Tenaga Administrasi Sekolah
		foreach ($default_presensi_roles as $r_id) {
			$check_role_perm = $this->db->get_where('role_permissions', ['role' => $r_id, 'permission' => 'menu_presensi'])->row();
			if (!$check_role_perm) {
				$this->db->insert('role_permissions', ['role' => $r_id, 'permission' => 'menu_presensi']);
			}
			$check_role_perm2 = $this->db->get_where('role_permissions', ['role' => $r_id, 'permission' => 'presensi_view'])->row();
			if (!$check_role_perm2) {
				$this->db->insert('role_permissions', ['role' => $r_id, 'permission' => 'presensi_view']);
			}
		}

		// Pendaftaran permission menu_agenda_pembelajaran secara otomatis
		$check_group_pembelajaran = $this->db->get_where('permissions', ['code' => 'group_pembelajaran'])->row();
		if ($check_group_pembelajaran) {
			$parent_pembelajaran_id = $check_group_pembelajaran->id;
			$check_agenda_perm = $this->db->get_where('permissions', ['code' => 'menu_agenda_pembelajaran'])->row();
			if (!$check_agenda_perm) {
				$this->db->insert('permissions', [
					'title' => 'Agenda Pembelajaran Rombel',
					'code' => 'menu_agenda_pembelajaran',
					'level' => 2,
					'parent_id' => $parent_pembelajaran_id
				]);
			}
			
			// Default role mapping untuk Admin (1) dan Tenaga Administrasi (3)
			foreach ([1, 3] as $r_id) {
				$check_role_agenda = $this->db->get_where('role_permissions', ['role' => $r_id, 'permission' => 'menu_agenda_pembelajaran'])->row();
				if (!$check_role_agenda) {
					$this->db->insert('role_permissions', ['role' => $r_id, 'permission' => 'menu_agenda_pembelajaran']);
				}
			}
		}
	}
}



/* End of file My_Controller.php */

/* Location: ./application/core/My_Controller.php */
