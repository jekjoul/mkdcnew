<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->page_data['page']->title = 'Settings';
		$this->page_data['page']->menu = 'settings';
		$this->page_data['page']->titleUrl = 'settings/general';
		$this->page_data['page']->subtitle = 'System Settings';
		$this->page_data['page']->subtitleUrl = 'settings/general';
		$this->page_data['page']->icon = 'solar:settings-linear';
	}

	public function index()
	{
		$this->general();
	}

	public function general()
	{
		ifPermissions('general_settings');
		$this->page_data['page']->submenu = 'general';
		$this->load->view('settings/general', $this->page_data);
	}

	public function generalUpdate()
	{

		ifPermissions('general_settings');

		postAllowed();
		
		$this->settings_model->updateByKey('date_format', post('date_format'));
		$this->settings_model->updateByKey('datetime_format', post('datetime_format'));
		$this->settings_model->updateByKey('google_recaptcha_enabled', post('google_recaptcha_enabled') == 'ok' ? 1 : 0 );
		$this->settings_model->updateByKey('google_recaptcha_sitekey', post('google_recaptcha_sitekey'));
		$this->settings_model->updateByKey('google_recaptcha_secretkey', post('google_recaptcha_secretkey'));
		$this->settings_model->updateByKey('timezone', post('timezone'));
		$this->settings_model->updateByKey('default_lang', post('default_lang'));

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Pengaturan Umum berhasil diperbarui.');

		$this->activity_model->add(logged('name') . ' Memperbarui Pengaturan Umum Sistem', logged('id'));
		
		redirect('settings/general');
	}

	public function company()
	{
		ifPermissions('company_settings');
		$this->page_data['page']->submenu = 'company';
		$this->load->view('settings/company', $this->page_data);
	}

	public function companyUpdate()
	{

		ifPermissions('company_settings');

		postAllowed();
		
		$this->settings_model->updateByKey('company_name', post('company_name'));
		$this->settings_model->updateByKey('company_email', post('company_email'));

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Pengaturan Instansi berhasil diperbarui.');

		$this->activity_model->add(logged('name') . ' Memperbarui Pengaturan Instansi/Sekolah', logged('id'));
		
		redirect('settings/company');
	}

	public function login_theme()
	{
		ifPermissions('login_theme');
		$this->page_data['page']->submenu = 'login_theme';
		$this->load->view('settings/login_theme', $this->page_data);
	}

	public function loginthemeUpdate()
	{

		ifPermissions('login_theme');

		postAllowed();
		
		$this->settings_model->updateByKey('login_theme', post('login_theme'));

		if (!empty($_FILES['image']['name'])) {

			$path = $_FILES['image']['name'];
			$ext = pathinfo($path, PATHINFO_EXTENSION);
			$this->uploadlib->initialize([
				'file_name' => 'login-bg.'.$ext
			]);
			$image = $this->uploadlib->uploadImage('image');

			if($image['status']){
				$this->settings_model->updateByKey('bg_img_type', $ext);
			}

			$this->activity_model->add("User #$id Updated his/her Profile Image.");

			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', 'Profile Image has been Updated Successfully');

		}
		else{

			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', 'Server Error Occured while Uploading Image !');

		}

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Settings has been Updated Successfully');

		$this->activity_model->add("Login Theme Updated by User: #".logged('id'));
		
		redirect('settings/login_theme');
	}

	public function email_templates()
	{
		ifPermissions('email_templates');
		$this->page_data['page']->submenu = 'email_templates';
		$this->load->view('settings/email_templates/list', $this->page_data);
	}

	public function edit_email_templates($id)
	{
		ifPermissions('email_templates');
		$this->page_data['page']->submenu = 'email_templates';
		$this->page_data['template'] = $this->templates_model->getById($id);
		$this->load->view('settings/email_templates/edit', $this->page_data);
	}

	public function update_email_templates($id)
	{

		ifPermissions('login_theme');

		postAllowed();
		
		$this->templates_model->update($id, [
			// 'code'	=>	post('code'),
			'name'	=>	post('name'),
			'data'	=>	post('data'),
		]);

		// dd( post('data') );

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Email Template has been Updated Successfully');

		$this->activity_model->add("Email Template Updated by User: #".logged('id'));
		
		redirect('settings/email_templates');
	}

	public function api_settings()
	{
		ifPermissions('general_settings');
		$this->page_data['page']->subtitle = 'Integrasi API';
		$this->page_data['page']->subtitleUrl = 'settings/api_settings';
		$this->page_data['page']->submenu = 'api_settings';
		$this->page_data['api_token'] = 'MKDC_FINGERPRINT_SECRET_KEY_2026';
		$this->load->view('settings/api_settings', $this->page_data);
	}

	public function apiSettingsUpdate()
	{
		ifPermissions('general_settings');
		postAllowed();

		$this->settings_model->updateByKey('company_name', post('company_name'));
		$this->settings_model->updateByKey('google_client_id', post('google_client_id'));
		$this->settings_model->updateByKey('google_client_secret', post('google_client_secret'));
		$this->settings_model->updateByKey('google_ai_api_key', post('google_ai_api_key'));
		$this->settings_model->updateByKey('google_ai_model', post('google_ai_model'));

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Pengaturan API berhasil diperbarui.');

		$this->activity_model->add("API Settings Updated by User: #".logged('id'));

		redirect('settings/api_settings');
	}

	public function feature_settings()
	{
		ifPermissions('general_settings');
		$this->page_data['page']->subtitle = 'Pengaturan Fitur';
		$this->page_data['page']->subtitleUrl = 'settings/feature_settings';
		$this->page_data['page']->submenu = 'feature_settings';
		$this->load->view('settings/feature_settings', $this->page_data);
	}

	public function featureSettingsUpdate()
	{
		ifPermissions('general_settings');
		postAllowed();

		$this->settings_model->updateByKey('daftar_ulang_status', post('daftar_ulang_status'));

		$start_date = post('daftar_ulang_start_date');
		$end_date = post('daftar_ulang_end_date');
		
		// Convert empty or invalid date inputs to null/empty string
		$start_date = !empty($start_date) ? date('Y-m-d H:i:s', strtotime($start_date)) : '';
		$end_date = !empty($end_date) ? date('Y-m-d H:i:s', strtotime($end_date)) : '';

		$this->settings_model->updateByKey('daftar_ulang_start_date', $start_date);
		$this->settings_model->updateByKey('daftar_ulang_end_date', $end_date);

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Pengaturan Fitur berhasil diperbarui.');

		$this->activity_model->add("Feature Settings Updated by User: #".logged('id'));

		redirect('settings/feature_settings');
	}

	/**
	 * Halaman Pengaturan Khusus Mode Maintenance (Global & Per Fitur Sidebar)
	 */
	public function maintenance()
	{
		ifPermissions('general_settings');
		$this->page_data['page']->subtitle = 'Mode Maintenance';
		$this->page_data['page']->subtitleUrl = 'settings/maintenance';
		$this->page_data['page']->submenu = 'maintenance';
		$this->page_data['feature_list'] = get_sidebar_features_list();
		$this->page_data['feature_maintenance'] = get_feature_maintenance_setting();
		$this->load->view('settings/maintenance', $this->page_data);
	}

	/**
	 * Simpan Pengaturan Mode Maintenance (Global & Batch Per Fitur)
	 */
	public function maintenanceUpdate()
	{
		ifPermissions('general_settings');
		postAllowed();

		// 1. Mode Perbaikan / Maintenance Sistem (Global)
		if (post('maintenance_mode') !== null) {
			$this->settings_model->updateByKey('maintenance_mode', post('maintenance_mode') == '1' ? '1' : '0');
			$this->settings_model->updateByKey('maintenance_message', trim((string) post('maintenance_message')));

			$m_until = post('maintenance_until');
			$m_until = !empty($m_until) ? date('Y-m-d H:i:s', strtotime($m_until)) : '';
			$this->settings_model->updateByKey('maintenance_until', $m_until);
		}

		// 2. Mode Pemeliharaan Per Fitur (Sidebar Menu)
		if (post('feature_maintenance_submitted') !== null) {
			$m_features = post('feature_maintenance');
			$saved_features = [];
			if (is_array($m_features)) {
				foreach ($m_features as $k => $v) {
					if ($v == '1' || $v === 'on') {
						$saved_features[$k] = 1;
					}
				}
			}
			$this->settings_model->updateByKey('feature_maintenance', json_encode($saved_features));
		}

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Pengaturan Mode Maintenance berhasil disimpan.');

		$this->activity_model->add("Maintenance Settings Updated by User: #" . logged('id'));

		redirect('settings/maintenance');
	}

	/**
	 * AJAX endpoint toggle status pemeliharaan per fitur
	 */
	public function toggle_feature_maintenance()
	{
		ifPermissions('general_settings');
		$feature_key = trim((string) ($this->input->post('feature_key') ?: $this->input->post('feature')));
		$status = (int) $this->input->post('status'); // 1 = on (maintenance), 0 = off (normal)

		if (empty($feature_key)) {
			echo json_encode(['status' => 'error', 'message' => 'Kunci fitur tidak valid.']);
			return;
		}

		$all_features = get_sidebar_features_list();
		if (!isset($all_features[$feature_key])) {
			echo json_encode(['status' => 'error', 'message' => 'Fitur tidak ditemukan dalam daftar menu.']);
			return;
		}

		$current = get_feature_maintenance_setting();
		if ($status === 1) {
			$current[$feature_key] = 1;
		} else {
			unset($current[$feature_key]);
		}

		$this->settings_model->updateByKey('feature_maintenance', json_encode($current));
		$this->activity_model->add("Pemeliharaan Fitur '{$all_features[$feature_key]['title']}' diubah menjadi " . ($status === 1 ? 'Aktif' : 'Non-Aktif') . " oleh #" . logged('id'));

		echo json_encode([
			'status'        => 'success',
			'feature_key'   => $feature_key,
			'feature_title' => $all_features[$feature_key]['title'],
			'is_active'     => ($status === 1),
			'message'       => 'Mode pemeliharaan untuk ' . $all_features[$feature_key]['title'] . ($status === 1 ? ' diaktifkan.' : ' dinonaktifkan.')
		]);
	}

	/**
	 * Halaman Pengaturan Sentralisasi Google Drive Sekolah
	 */
	public function google_drive()
	{
		ifPermissions('general_settings');

		$this->page_data['page']->submenu = 'google_drive';
		$this->load->library('GoogleDrive_Helper');

		$active_ta = $this->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
		$this->page_data['active_ta'] = $active_ta;

		$this->page_data['central_enabled'] = setting('google_drive_central_enabled') !== '0';
		$this->page_data['root_folder_name'] = setting('google_drive_school_root_folder_name') ?: 'Datacenter Jangan dihapus';
		$this->page_data['root_folder_id'] = setting('google_drive_school_root_folder_id');
		$this->page_data['school_email'] = setting('google_drive_school_account_email');
		$this->page_data['refresh_token'] = setting('google_drive_school_refresh_token');
		$this->page_data['access_token'] = setting('google_drive_school_access_token');
		$this->page_data['token_expires_at'] = setting('google_drive_school_token_expires_at');

		$this->page_data['school_status'] = $this->googledrive_helper->checkSchoolDriveStatus();
		$this->page_data['is_connected'] = $this->page_data['school_status']['connected'];
		$this->page_data['token_valid'] = $this->googledrive_helper->isTokenValid();

		$this->load->view('settings/google_drive', $this->page_data);
	}

	/**
	 * Simpan Perubahan Pengaturan Google Drive Sekolah
	 */
	public function google_drive_update()
	{
		ifPermissions('general_settings');
		postAllowed();

		$central_enabled = post('google_drive_central_enabled') ? '1' : '0';
		$root_folder_name = trim(post('google_drive_school_root_folder_name'));
		if (empty($root_folder_name)) {
			$root_folder_name = 'Datacenter Jangan dihapus';
		}

		$this->settings_model->updateByKey('google_drive_central_enabled', $central_enabled);
		$this->settings_model->updateByKey('google_drive_school_root_folder_name', $root_folder_name);

		// Jika admin menginput refresh token atau email secara manual
		$manual_refresh_token = trim(post('google_drive_school_refresh_token'));
		if ($manual_refresh_token !== '') {
			$this->settings_model->updateByKey('google_drive_school_refresh_token', $manual_refresh_token);
		}

		$manual_email = trim(post('google_drive_school_account_email'));
		if ($manual_email !== '') {
			$this->settings_model->updateByKey('google_drive_school_account_email', $manual_email);
		}

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Pengaturan Google Drive Sekolah berhasil disimpan.');

		$this->activity_model->add("Google Drive School Settings Updated by User: #" . logged('id'));

		redirect('settings/google_drive');
	}

	/**
	 * Mulai Alur OAuth 2.0 untuk Menghubungkan Google Drive Sekolah
	 */
	public function google_drive_connect()
	{
		ifPermissions('general_settings');

		$this->load->config('google_oauth');
		$client_id = setting('google_client_id') ? setting('google_client_id') : $this->config->item('google_oauth_client_id');
		$client_secret = setting('google_client_secret');

		if (empty($client_id) || empty($client_secret)) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Google Client ID dan Client Secret belum dikonfigurasi. Harap atur di menu Pengaturan API terlebih dahulu.');
			redirect('settings/google_drive');
			return;
		}

		$state = 'gdrive_school_' . bin2hex(random_bytes(16));
		$this->session->set_userdata('google_drive_school_oauth_state', $state);

		// Dukung opsi callback URI:
		// Default: site_url('login/google_callback')
		// Dukung opsi callback URI:
		// Default: https://datacenter.miftahulkhoer.org (atau opsi /login/google_callback, localhost)
		$mode = $this->input->get('mode');
		if ($mode === 'production' || $mode === 'callback') {
			$redirect_uri = 'https://datacenter.miftahulkhoer.org/login/google_callback';
		} elseif ($mode === 'localhost') {
			$redirect_uri = 'http://localhost';
		} elseif ($mode === 'settings') {
			$redirect_uri = site_url('settings/google_drive_callback');
		} elseif ($mode === 'local') {
			$redirect_uri = site_url('login/google_callback');
		} else {
			$redirect_uri = 'https://datacenter.miftahulkhoer.org';
		}
		$this->session->set_userdata('google_drive_school_redirect_uri', $redirect_uri);

		$params = [
			'client_id' => $client_id,
			'redirect_uri' => $redirect_uri,
			'response_type' => 'code',
			'scope' => 'openid email profile https://www.googleapis.com/auth/drive.file',
			'access_type' => 'offline',
			'prompt' => 'consent select_account',
			'state' => $state
		];

		$auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
		redirect($auth_url);
	}

	/**
	 * Callback OAuth 2.0 setelah Admin Login Akun Google Sekolah (Alternatif Jalur settings/google_drive_callback)
	 */
	public function google_drive_callback()
	{
		ifPermissions('general_settings');

		$state = $this->input->get('state', true);
		$code = $this->input->get('code', true);
		$error = $this->input->get('error', true);

		$saved_state = $this->session->userdata('google_drive_school_oauth_state');
		$redirect_uri = $this->session->userdata('google_drive_school_redirect_uri') ?: site_url('settings/google_drive_callback');
		$this->session->unset_userdata('google_drive_school_oauth_state');
		$this->session->unset_userdata('google_drive_school_redirect_uri');

		$is_valid_state = (!empty($saved_state) && $state === $saved_state) || (is_string($state) && strpos($state, 'gdrive_school_') === 0);
		if ($error || !$code || empty($state) || !$is_valid_state) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Otorisasi Google Drive Sekolah dibatalkan atau sesi tidak valid. Error: ' . ($error ?: 'Invalid State'));
			redirect('settings/google_drive');
			return;
		}

		$this->load->config('google_oauth');
		$client_id = setting('google_client_id') ? setting('google_client_id') : $this->config->item('google_oauth_client_id');
		$client_secret = setting('google_client_secret');

		// Exchange code with Google - coba redirect URI aktif dan kandidat fallback
		$candidates = array_unique(array_filter([
			$redirect_uri,
			'https://datacenter.miftahulkhoer.org',
			'https://datacenter.miftahulkhoer.org/',
			'https://datacenter.miftahulkhoer.org/login/google_callback',
			'https://datacenter.miftahulkhoer.org/index.php/login/google_callback',
			'https://datacenter.miftahulkhoer.org/settings/google_drive_callback',
			'https://datacenter.miftahulkhoer.org/index.php/settings/google_drive_callback',
			site_url('settings/google_drive_callback'),
			site_url('login/google_callback'),
			'http://localhost',
			'http://localhost/',
			'https://localhost',
			'https://localhost/',
			'http://localhost/mkdc_new_draft/settings/google_drive_callback',
			'https://localhost/mkdc_new_draft/settings/google_drive_callback',
			'http://localhost/mkdc_new_draft/login/google_callback',
			'https://localhost/mkdc_new_draft/login/google_callback',
			'http://localhost/mkdcnew/settings/google_drive_callback',
			'http://localhost/mkdcnew/login/google_callback'
		]));

		$res = null;
		$last_error = '';
		foreach ($candidates as $cand_uri) {
			$ch = curl_init('https://oauth2.googleapis.com/token');
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
				'code' => $code,
				'client_id' => $client_id,
				'client_secret' => $client_secret,
				'redirect_uri' => $cand_uri,
				'grant_type' => 'authorization_code'
			]));
			curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
			curl_setopt($ch, CURLOPT_TIMEOUT, 25);
			$output = curl_exec($ch);
			curl_close($ch);

			$parsed = $output ? json_decode($output, true) : null;
			if ($parsed && !empty($parsed['access_token'])) {
				$res = $parsed;
				break;
			}
			if ($parsed) {
				$last_error = isset($parsed['error_description']) ? $parsed['error_description'] : (isset($parsed['error']) ? $parsed['error'] : 'Gagal');
				if (isset($parsed['error']) && $parsed['error'] !== 'redirect_uri_mismatch') {
					break;
				}
			}
		}

		if (!$res || empty($res['access_token'])) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Gagal menghubungkan Google Drive Sekolah: ' . ($last_error ?: 'Gagal menukarkan kode otorisasi.'));
			redirect('settings/google_drive');
			return;
		}

		// Simpan access token & expiration
		$access_token = $res['access_token'];
		$expires_in = isset($res['expires_in']) ? (int)$res['expires_in'] : 3600;
		$expires_at = time() + $expires_in;

		$this->settings_model->updateByKey('google_drive_school_access_token', $access_token);
		$this->settings_model->updateByKey('google_drive_school_token_expires_at', (string)$expires_at);

		if (!empty($res['refresh_token'])) {
			$this->settings_model->updateByKey('google_drive_school_refresh_token', $res['refresh_token']);
		}

		// Ambil email akun Google yang terhubung
		$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_TIMEOUT, 15);
		$userinfo_raw = curl_exec($ch);
		curl_close($ch);

		$userinfo = $userinfo_raw ? json_decode($userinfo_raw, true) : null;
		if ($userinfo && !empty($userinfo['email'])) {
			$this->settings_model->updateByKey('google_drive_school_account_email', $userinfo['email']);
		}

		// Otomatis buat dan inisialisasi folder "Datacenter Jangan dihapus / [tahun_pelajaran]"
		$this->load->library('GoogleDrive_Helper');
		$init_folder = $this->googledrive_helper->ensureFolderStructure($access_token);

		$msg = 'Akun Google Drive Sekolah berhasil terhubung.';
		if ($init_folder['success']) {
			$msg .= ' Struktur folder "' . html_escape($init_folder['root_folder_name']) . ' / ' . html_escape($init_folder['tahun_pelajaran']) . '" berhasil dibuat/diverifikasi di Google Drive.';
		}

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', $msg);

		$this->activity_model->add("Google Drive School Connected by User: #" . logged('id'));

		redirect('settings/google_drive');
	}

	/**
	 * Putuskan Koneksi Google Drive Sekolah
	 */
	public function google_drive_disconnect()
	{
		ifPermissions('general_settings');

		$this->settings_model->updateByKey('google_drive_school_refresh_token', '');
		$this->settings_model->updateByKey('google_drive_school_access_token', '');
		$this->settings_model->updateByKey('google_drive_school_token_expires_at', '');
		$this->settings_model->updateByKey('google_drive_school_account_email', '');
		$this->settings_model->updateByKey('google_drive_school_root_folder_id', '');

		$this->session->set_flashdata('alert-type', 'warning');
		$this->session->set_flashdata('alert', 'Koneksi akun Google Drive Sekolah telah diputuskan.');

		$this->activity_model->add("Google Drive School Disconnected by User: #" . logged('id'));

		redirect('settings/google_drive');
	}

	/**
	 * Tes Sinkronisasi dan Buat Folder Struktur di Google Drive
	 */
	public function google_drive_test_folder()
	{
		ifPermissions('general_settings');

		$this->load->library('GoogleDrive_Helper');
		$res = $this->googledrive_helper->ensureFolderStructure();

		if ($res['success']) {
			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', 'Sinkronisasi berhasil! Folder "' . html_escape($res['root_folder_name']) . '" dan sub-folder Tahun Pelajaran "' . html_escape($res['tahun_pelajaran']) . '" aktif di Google Drive (Folder ID: ' . $res['sub_folder_id'] . ').');
		} else {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Gagal memverifikasi folder Google Drive: ' . $res['error']);
		}

		redirect('settings/google_drive');
	}

	/**
	 * Live Test Koneksi Google Drive Sekolah
	 */
	public function google_drive_test_connection()
	{
		ifPermissions('general_settings');

		$this->load->library('GoogleDrive_Helper');
		$res = $this->googledrive_helper->testConnection();

		if ($res['success']) {
			$email = !empty($res['email']) ? $res['email'] : 'Akun Google Sekolah';
			$name = !empty($res['name']) ? (' (' . $res['name'] . ')') : '';
			$quota_info = '';
			if (!empty($res['quota']['limit']) && (int)$res['quota']['limit'] > 0) {
				$used_mb = round((int)$res['quota']['usage'] / (1024 * 1024), 1);
				$limit_mb = round((int)$res['quota']['limit'] / (1024 * 1024), 1);
				$quota_info = " | Kuota Terpakai: {$used_mb} MB dari {$limit_mb} MB";
			}
			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', "Koneksi Google Drive Sekolah BERHASIL! Akun: {$email}{$name}{$quota_info}. Sentralisasi berkas siap digunakan.");
		} else {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Tes koneksi Google Drive GAGAL: ' . $res['error']);
		}

		redirect('settings/google_drive');
	}

	/**
	 * Tukarkan Kode Otorisasi Google atau Callback URL Secara Manual
	 */
	public function google_drive_exchange_code()
	{
		ifPermissions('general_settings');
		postAllowed();

		$raw_input = trim(post('auth_code_or_url'));
		if (empty($raw_input)) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Harap masukkan kode otorisasi atau URL callback lengkap dari Google.');
			redirect('settings/google_drive');
			return;
		}

		$code = $raw_input;
		$extracted_uri = null;
		// Jika input berupa full URL, ekstrak parameter 'code' dan redirect_uri asal
		if (strpos($raw_input, 'http') === 0 || strpos($raw_input, 'code=') !== false) {
			$parsed = parse_url($raw_input);
			$query_str = isset($parsed['query']) ? $parsed['query'] : $raw_input;
			parse_str($query_str, $params);
			if (!empty($params['code'])) {
				$code = $params['code'];
			}
			if (!empty($parsed['scheme']) && !empty($parsed['host'])) {
				$path = isset($parsed['path']) ? $parsed['path'] : '';
				$extracted_uri = $parsed['scheme'] . '://' . $parsed['host'] . $path;
			}
		}

		$this->load->config('google_oauth');
		$client_id = setting('google_client_id') ? setting('google_client_id') : $this->config->item('google_oauth_client_id');
		$client_secret = setting('google_client_secret');

		if (empty($client_id) || empty($client_secret)) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Google Client ID dan Client Secret belum dikonfigurasi di Pengaturan API.');
			redirect('settings/google_drive');
			return;
		}

		// Coba beberapa kandidat redirect URI yang mungkin didaftarkan di Google Console
		$candidates = [];
		if (!empty($extracted_uri)) {
			$candidates[] = $extracted_uri;
			$candidates[] = rtrim($extracted_uri, '/');
			$candidates[] = rtrim($extracted_uri, '/') . '/';
		}
		$candidates = array_merge($candidates, [
			'https://datacenter.miftahulkhoer.org',
			'https://datacenter.miftahulkhoer.org/',
			'https://datacenter.miftahulkhoer.org/login/google_callback',
			'https://datacenter.miftahulkhoer.org/index.php/login/google_callback',
			'https://datacenter.miftahulkhoer.org/settings/google_drive_callback',
			'https://datacenter.miftahulkhoer.org/index.php/settings/google_drive_callback',
			site_url('login/google_callback'),
			site_url('settings/google_drive_callback'),
			'http://localhost',
			'http://localhost/',
			'https://localhost',
			'https://localhost/',
			'http://localhost/mkdc_new_draft/login/google_callback',
			'https://localhost/mkdc_new_draft/login/google_callback',
			'http://localhost/mkdc_new_draft/settings/google_drive_callback',
			'https://localhost/mkdc_new_draft/settings/google_drive_callback',
			'http://localhost/mkdcnew/login/google_callback',
			'http://localhost/mkdcnew/settings/google_drive_callback'
		]);
		$candidates = array_unique(array_filter($candidates));
		@file_put_contents(APPPATH . 'logs/oauth_debug.log', date('[Y-m-d H:i:s] ') . "Exchange start. Code len: " . strlen($code) . " | Candidates: " . implode(' | ', $candidates) . "\n", FILE_APPEND);

		$token_res = null;
		$last_error = '';

		foreach ($candidates as $cand_uri) {
			$ch = curl_init('https://oauth2.googleapis.com/token');
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
				'code' => $code,
				'client_id' => $client_id,
				'client_secret' => $client_secret,
				'redirect_uri' => $cand_uri,
				'grant_type' => 'authorization_code'
			]));
			curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
			curl_setopt($ch, CURLOPT_TIMEOUT, 20);
			$out = curl_exec($ch);
			curl_close($ch);

			$parsed_res = $out ? json_decode($out, true) : null;
			if (!empty($parsed_res['access_token'])) {
				$token_res = $parsed_res;
				@file_put_contents(APPPATH . 'logs/oauth_debug.log', date('[Y-m-d H:i:s] ') . "SUCCESS with URI: " . $cand_uri . "\n", FILE_APPEND);
				break;
			}

			if ($parsed_res) {
				$last_error = isset($parsed_res['error_description']) ? $parsed_res['error_description'] : (isset($parsed_res['error']) ? $parsed_res['error'] : 'Gagal');
				@file_put_contents(APPPATH . 'logs/oauth_debug.log', date('[Y-m-d H:i:s] ') . "URI failed: " . $cand_uri . " => " . json_encode($parsed_res) . "\n", FILE_APPEND);
				if (isset($parsed_res['error']) && $parsed_res['error'] !== 'redirect_uri_mismatch') {
					break;
				}
			}
		}

		if (!$token_res || empty($token_res['access_token'])) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Gagal menukarkan kode otorisasi: ' . ($last_error ?: 'Respons tidak valid dari Google. Pastikan kode otorisasi belum kedaluwarsa atau pernah digunakan.'));
			redirect('settings/google_drive');
			return;
		}

		// Simpan token
		$access_token = $token_res['access_token'];
		$expires_in = isset($token_res['expires_in']) ? (int)$token_res['expires_in'] : 3600;
		$expires_at = time() + $expires_in;

		$this->settings_model->updateByKey('google_drive_school_access_token', $access_token);
		$this->settings_model->updateByKey('google_drive_school_token_expires_at', (string)$expires_at);

		if (!empty($token_res['refresh_token'])) {
			$this->settings_model->updateByKey('google_drive_school_refresh_token', $token_res['refresh_token']);
		}

		// Ambil email akun Google
		$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($ch, CURLOPT_TIMEOUT, 15);
		$userinfo_raw = curl_exec($ch);
		curl_close($ch);

		$userinfo = $userinfo_raw ? json_decode($userinfo_raw, true) : null;
		$school_email = ($userinfo && !empty($userinfo['email'])) ? $userinfo['email'] : '';
		if (!empty($school_email)) {
			$this->settings_model->updateByKey('google_drive_school_account_email', $school_email);
		}
		$this->settings_model->updateByKey('google_drive_central_enabled', '1');

		$this->load->library('GoogleDrive_Helper');
		try {
			$this->googledrive_helper->ensureFolderStructure($access_token);
		} catch (\Exception $e) {}

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Akun Google Drive Sekolah (' . ($school_email ?: 'Terhubung') . ') berhasil ditautkan dan sentralisasi berkas aktif!');
		$this->activity_model->add("Google Drive School Manually Exchanged by User: #" . logged('id'));

		redirect('settings/google_drive');
	}

}

/* End of file Settings.php */
/* Location: ./application/controllers/Settings.php */