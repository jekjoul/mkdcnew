<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Backup extends MY_Controller {

	protected $backup_dir;

	public function __construct()
	{
		parent::__construct();
		$this->page_data['page']->title = 'Backup & Restore Data';
		$this->page_data['page']->menu  = 'backup';

		// Cek permission backup
		if (!hasPermissions('backup_db') && logged('role') != 1) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Anda tidak memiliki hak akses untuk membuka halaman Backup & Restore.');
			redirect('/');
			return;
		}

		$this->load->helper('file');
		$this->load->helper('download');
		if (isset($this->activity_model)) {
			// model sudah siap
		} else {
			$this->load->model('Activity_model', 'activity_model');
		}

		$this->backup_dir = FCPATH . 'backups' . DIRECTORY_SEPARATOR;
		$this->_ensure_backup_dir();
	}

	/**
	 * Pastikan direktori backup ada dan aman
	 */
	private function _ensure_backup_dir()
	{
		if (!is_dir($this->backup_dir)) {
			@mkdir($this->backup_dir, 0755, true);
		}

		// Letakkan file .htaccess dan index.html untuk proteksi
		$htaccess = $this->backup_dir . '.htaccess';
		if (!file_exists($htaccess)) {
			@file_put_contents($htaccess, "Deny from all\n");
		}
		$index = $this->backup_dir . 'index.html';
		if (!file_exists($index)) {
			@file_put_contents($index, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><p>Directory access is forbidden.</p></body></html>");
		}
	}

	/**
	 * Halaman Utama Backup & Restore
	 */
	public function index()
	{
		$this->page_data['db_info']         = $this->_get_db_info();
		$this->page_data['uploads_info']    = $this->_get_uploads_info();
		$this->page_data['backup_files']    = $this->_get_backup_files();
		$this->page_data['max_upload_size'] = ini_get('upload_max_filesize');
		$this->page_data['post_max_size']   = ini_get('post_max_size');

		$this->load->view('backup/index', $this->page_data);
	}

	/**
	 * Ambil info ukuran dan jumlah tabel DB
	 */
	private function _get_db_info()
	{
		$db_name = $this->db->database;
		$query = $this->db->query("
			SELECT 
				COUNT(*) AS total_tables,
				ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
			FROM information_schema.TABLES 
			WHERE table_schema = " . $this->db->escape($db_name)
		);
		$row = $query->row();

		return [
			'name'         => $db_name,
			'total_tables' => $row ? (int)$row->total_tables : 0,
			'size_mb'      => $row && $row->size_mb !== null ? $row->size_mb : 0
		];
	}

	/**
	 * Ambil info ukuran dan jumlah berkas di folder uploads
	 */
	private function _get_uploads_info()
	{
		$uploads_path = FCPATH . 'uploads';
		$total_size = 0;
		$total_files = 0;

		if (is_dir($uploads_path)) {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($uploads_path, RecursiveDirectoryIterator::SKIP_DOTS),
				RecursiveIteratorIterator::LEAVES_ONLY
			);
			foreach ($iterator as $file) {
				if ($file->isFile()) {
					$total_size += $file->getSize();
					$total_files++;
				}
			}
		}

		return [
			'total_files' => $total_files,
			'size_raw'    => $total_size,
			'size_fmt'    => $this->_format_bytes($total_size)
		];
	}

	/**
	 * Ambil daftar berkas backup yang tersimpan di server
	 */
	private function _get_backup_files()
	{
		$files = [];
		if (!is_dir($this->backup_dir)) {
			return $files;
		}

		$scanned = scandir($this->backup_dir);
		foreach ($scanned as $item) {
			if ($item === '.' || $item === '..' || $item === '.htaccess' || $item === 'index.html') {
				continue;
			}
			$filePath = $this->backup_dir . $item;
			if (is_file($filePath)) {
				$ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
				$type = 'Berkas Lain';
				if (strpos($item, 'backup_db_') === 0 || $ext === 'sql') {
					$type = 'Database';
				} elseif (strpos($item, 'backup_uploads_') === 0) {
					$type = 'File Uploads';
				}

				$files[] = [
					'filename'  => $item,
					'filepath'  => $filePath,
					'filesize'  => filesize($filePath),
					'size_fmt'  => $this->_format_bytes(filesize($filePath)),
					'created_at'=> filemtime($filePath),
					'type'      => $type,
					'ext'       => $ext
				];
			}
		}

		// Sortir dari waktu termutakhir
		usort($files, function($a, $b) {
			return $b['created_at'] - $a['created_at'];
		});

		return $files;
	}

	/**
	/**
	 * Backup Database dengan pelaporan progres real-time
	 */
	public function backup_db()
	{
		@set_time_limit(0);
		@ini_set('memory_limit', '1024M');

		$format = $this->input->get_post('format');
		if (!$format || !in_array($format, ['zip', 'sql'])) {
			$format = 'zip';
		}
		$download = (int)$this->input->get_post('download');
		$job_id   = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->get_post('job_id'));
		$is_ajax  = $this->input->is_ajax_request() || (int)$this->input->get_post('ajax') === 1;

		$progress_file = $job_id ? $this->backup_dir . 'progress_db_' . $job_id . '.json' : null;

		$user_id   = logged('id');
		$user_name = logged('name');

		if (session_id()) {
			session_write_close();
		}

		$this->_write_compress_progress($progress_file, [
			'status'           => 'indexing',
			'percent'          => 3,
			'processed_tables' => 0,
			'total_tables'     => 0,
			'current_table'    => 'Menghubungkan ke database MySQL...'
		]);

		$timestamp = date('Y-m-d_H-i-s');
		$sql_filename = 'backup_db_' . $timestamp . '.sql';
		$sql_filepath = $this->backup_dir . $sql_filename;

		// 1. Ekspor Dump SQL dengan tracking progress per tabel
		$dump_success = $this->_dump_db_php($sql_filepath, $progress_file, ($format === 'zip'));

		if (!$dump_success || !file_exists($sql_filepath) || filesize($sql_filepath) === 0) {
			if ($progress_file && file_exists($progress_file)) {
				@unlink($progress_file);
			}
			if ($is_ajax) {
				$this->output->set_content_type('application/json')->set_output(json_encode([
					'status'  => false,
					'message' => 'Gagal membuat backup database. Silakan periksa izin penulisan server atau koneksi database.'
				]));
				return;
			}
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Gagal membuat backup database. Silakan periksa izin penulisan server atau konfigurasi database.');
			redirect('backup');
			return;
		}

		$final_filename = $sql_filename;
		$final_filepath = $sql_filepath;

		// 2. Jika format zip, kompres file sql
		if ($format === 'zip') {
			$zip_filename = 'backup_db_' . $timestamp . '.zip';
			$zip_filepath = $this->backup_dir . $zip_filename;

			$this->_write_compress_progress($progress_file, [
				'status'           => 'compressing',
				'percent'          => 88,
				'processed_tables' => 100,
				'total_tables'     => 100,
				'current_table'    => 'Mengompresi berkas SQL ke format ZIP...',
				'temp_filepath'    => $sql_filepath,
				'zip_filepath'     => $zip_filepath
			]);

			$zipped = false;
			if (class_exists('ZipArchive')) {
				$zip = new ZipArchive();
				if ($zip->open($zip_filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
					$zip->addFile($sql_filepath, $sql_filename);
					$zipped = ($zip->close() === TRUE && file_exists($zip_filepath) && filesize($zip_filepath) > 0);
				}
			} elseif (function_exists('exec')) {
				// Fallback ke binary zip CLI di Linux jika ekstensi php-zip belum aktif
				$out = [];
				$ret = -1;
				@exec('zip -j ' . escapeshellarg($zip_filepath) . ' ' . escapeshellarg($sql_filepath) . ' 2>&1', $out, $ret);
				$zipped = ($ret === 0 && file_exists($zip_filepath) && filesize($zip_filepath) > 0);
			}

			if ($zipped) {
				// Hapus file sql mentah setelah berhasil di-zip
				@unlink($sql_filepath);
				$final_filename = $zip_filename;
				$final_filepath = $zip_filepath;
			} else {
				log_message('error', '[BACKUP-DB] ZipArchive tidak tersedia/gagal, menyimpan sebagai .sql: ' . $sql_filename);
			}
		}

		$filesize_fmt = $this->_format_bytes(filesize($final_filepath));

		$this->_write_compress_progress($progress_file, [
			'status'           => 'completed',
			'percent'          => 100,
			'processed_tables' => 100,
			'total_tables'     => 100,
			'current_table'    => 'Pencadangan database selesai 100%!',
			'filename'         => $final_filename,
			'filesize_fmt'     => $filesize_fmt
		]);

		// Log activity
		if (isset($this->activity_model)) {
			$this->activity_model->add($user_name . ' membuat backup database: ' . $final_filename, $user_id);
		}

		if ($progress_file && file_exists($progress_file)) {
			@unlink($progress_file);
		}

		$download_url = base_url('backup/download/' . urlencode($final_filename));

		if ($is_ajax) {
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'       => true,
				'message'      => 'Backup database berhasil dibuat.',
				'filename'     => $final_filename,
				'filesize_fmt' => $filesize_fmt,
				'download'     => $download,
				'download_url' => $download_url
			]));
			return;
		}

		if ($download === 1 && file_exists($final_filepath)) {
			force_download($final_filepath, NULL);
			return;
		}

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Backup database berhasil dibuat: <strong>' . htmlspecialchars($final_filename) . '</strong> (' . $filesize_fmt . ').');
		redirect('backup');
	}

	/**
	 * Cek progres backup database untuk polling AJAX
	 */
	public function db_progress()
	{
		$job_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->get('job_id'));
		if (!$job_id) {
			$this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'idle', 'percent' => 0]));
			return;
		}

		$progress_file = $this->backup_dir . 'progress_db_' . $job_id . '.json';
		if (!file_exists($progress_file)) {
			$this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'waiting', 'percent' => 0]));
			return;
		}

		$data = @file_get_contents($progress_file);
		$json = json_decode($data, true);
		if (!is_array($json)) {
			$json = ['status' => 'processing', 'percent' => 0];
		}

		$this->output->set_content_type('application/json')->set_output(json_encode($json));
	}

	/**
	 * Batalkan proses backup database yang sedang berlangsung
	 */
	public function cancel_backup_db()
	{
		$job_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->post('job_id'));
		if ($job_id) {
			$progress_file = $this->backup_dir . 'progress_db_' . $job_id . '.json';
			if (file_exists($progress_file)) {
				$data = json_decode(@file_get_contents($progress_file), true);
				if (is_array($data)) {
					// Tandai status dibatalkan agar perulangan eksportir PHP dumper berhenti
					$data['status'] = 'canceled';
					@file_put_contents($progress_file, json_encode($data));

					if (!empty($data['temp_filepath']) && file_exists($data['temp_filepath'])) {
						@unlink($data['temp_filepath']);
					}
					if (!empty($data['zip_filepath']) && file_exists($data['zip_filepath'])) {
						@unlink($data['zip_filepath']);
					}
				}
				@unlink($progress_file);
			}
		}

		$this->output->set_content_type('application/json')->set_output(json_encode([
			'status'  => true,
			'message' => 'Proses backup database berhasil dibatalkan.'
		]));
	}

	/**
	 * Cek progres kompresi uploads untuk polling AJAX
	 */
	public function compress_progress()
	{
		$job_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->get('job_id'));
		if (!$job_id) {
			$this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'idle', 'percent' => 0]));
			return;
		}

		$progress_file = $this->backup_dir . 'progress_' . $job_id . '.json';
		if (!file_exists($progress_file)) {
			$this->output->set_content_type('application/json')->set_output(json_encode(['status' => 'waiting', 'percent' => 0]));
			return;
		}

		$data = @file_get_contents($progress_file);
		$json = json_decode($data, true);
		if (!is_array($json)) {
			$json = ['status' => 'processing', 'percent' => 0];
		}

		$this->output->set_content_type('application/json')->set_output(json_encode($json));
	}

	/**
	 * Batalkan proses kompresi uploads yang sedang berlangsung
	 */
	public function cancel_compress()
	{
		$job_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->post('job_id'));
		if ($job_id) {
			$progress_file = $this->backup_dir . 'progress_' . $job_id . '.json';
			if (file_exists($progress_file)) {
				$data = json_decode(@file_get_contents($progress_file), true);
				if (is_array($data)) {
					if (!empty($data['pid'])) {
						$pid = (int)$data['pid'];
						if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
							@exec("taskkill /F /T /PID {$pid} 2>nul");
						} else {
							@exec("kill -9 {$pid} 2>nul");
						}
					}
					if (!empty($data['zip_filepath']) && file_exists($data['zip_filepath'])) {
						@unlink($data['zip_filepath']);
					}
				}
				@unlink($progress_file);
			}
		}

		$this->output->set_content_type('application/json')->set_output(json_encode([
			'status'  => true,
			'message' => 'Proses kompresi berhasil dibatalkan.'
		]));
	}

	/**
	 * Backup File Uploads dengan pelaporan progres kompresi real-time
	 */
	public function backup_uploads()
	{
		@set_time_limit(0);
		@ini_set('memory_limit', '2048M');
		@ini_set('max_execution_time', '3600');

		$uploads_path = FCPATH . 'uploads';
		if (!is_dir($uploads_path)) {
			if ($this->input->is_ajax_request() || (int)$this->input->get_post('ajax') === 1) {
				$this->output->set_content_type('application/json')->set_output(json_encode([
					'status'  => false,
					'message' => 'Direktori uploads tidak ditemukan di server.'
				]));
				return;
			}
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Direktori uploads tidak ditemukan di server.');
			redirect('backup');
			return;
		}

		$download = (int)$this->input->get_post('download');
		$job_id   = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->get_post('job_id'));
		$is_ajax  = $this->input->is_ajax_request() || (int)$this->input->get_post('ajax') === 1;

		$progress_file = $job_id ? $this->backup_dir . 'progress_' . $job_id . '.json' : null;

		// Lepaskan session lock agar request polling progress tidak terblokir
		$user_id   = logged('id');
		$user_name = logged('name');
		if (session_id()) {
			session_write_close();
		}

		$this->_write_compress_progress($progress_file, [
			'status'          => 'indexing',
			'percent'         => 3,
			'processed_files' => 0,
			'total_files'     => 0,
			'current_file'    => 'Memindai direktori /uploads...'
		]);

		// Kumpulkan daftar file
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($uploads_path, RecursiveDirectoryIterator::SKIP_DOTS),
			RecursiveIteratorIterator::LEAVES_ONLY
		);

		$file_list = [];
		foreach ($iterator as $file) {
			if ($file->isFile()) {
				$file_list[] = $file->getRealPath();
			}
		}

		$total_files = count($file_list);
		$timestamp = date('Y-m-d_H-i-s');
		$zip_filename = 'backup_uploads_' . $timestamp . '.zip';
		$zip_filepath = $this->backup_dir . $zip_filename;

		$this->_write_compress_progress($progress_file, [
			'status'          => 'compressing',
			'percent'         => 6,
			'processed_files' => 0,
			'total_files'     => $total_files,
			'current_file'    => 'Memulai kompresi ' . number_format($total_files, 0, ',', '.') . ' berkas...'
		]);

		$success = false;

		// Coba gunakan tar.exe jika di Windows untuk kompresi streaming cepat
		$use_tar = false;
		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			$tar_check = @shell_exec('where tar.exe 2>nul');
			if (!empty($tar_check)) {
				$use_tar = true;
			}
		}

		if ($use_tar) {
			$cmd = 'tar.exe -v -a -cf ' . escapeshellarg($zip_filepath) . ' -C ' . escapeshellarg(rtrim(FCPATH, '/\\')) . ' uploads 2>&1';
			$descriptors = [
				0 => ['pipe', 'r'],
				1 => ['pipe', 'w']
			];
			$proc = proc_open($cmd, $descriptors, $pipes);
			if (is_resource($proc)) {
				fclose($pipes[0]);
				stream_set_blocking($pipes[1], 0);

				$proc_status = proc_get_status($proc);
				$proc_pid = isset($proc_status['pid']) ? $proc_status['pid'] : null;

				$processed = 0;
				$last_update = microtime(true);
				$start_time = microtime(true);

				while (true) {
					$status = proc_get_status($proc);
					$line = fgets($pipes[1]);

					if ($line !== false) {
						$trimmed = trim($line);
						if ($trimmed !== '') {
							$processed++;
							$now = microtime(true);
							if ($now - $last_update >= 0.25 || $processed >= $total_files) {
								$percent = $total_files > 0 ? min(98, round(6 + ($processed / $total_files) * 92)) : 50;
								$this->_write_compress_progress($progress_file, [
									'status'          => 'compressing',
									'percent'         => $percent,
									'processed_files' => min($processed, $total_files),
									'total_files'     => $total_files,
									'current_file'    => basename($trimmed),
									'pid'             => $proc_pid,
									'zip_filepath'    => $zip_filepath
								]);
								$last_update = $now;
							}
						}
					}

					if (!$status['running']) {
						break;
					}

					// Timeout safety 10 menit
					if (microtime(true) - $start_time > 600) {
						proc_terminate($proc);
						break;
					}

					usleep(5000);
				}

				fclose($pipes[1]);
				if (is_resource($proc)) {
					proc_terminate($proc);
					proc_close($proc);
				}

				if (file_exists($zip_filepath) && filesize($zip_filepath) > 0) {
					$success = true;
				}
			}
		}

		// Di Linux production: coba binary zip CLI dulu jika tersedia (lebih cepat & tidak butuh php-zip)
		if (!$success && strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN' && function_exists('exec')) {
			$zip_bin = trim((string)@shell_exec('command -v zip 2>/dev/null'));
			if (!empty($zip_bin)) {
				$this->_write_compress_progress($progress_file, [
					'status'          => 'finalizing',
					'percent'         => 50,
					'processed_files' => $total_files,
					'total_files'     => $total_files,
					'current_file'    => 'Mengompresi folder uploads via zip CLI...'
				]);
				$cmd = 'cd ' . escapeshellarg(rtrim(FCPATH, '/\\')) . ' && ' . escapeshellcmd($zip_bin) . ' -rq ' . escapeshellarg($zip_filepath) . ' uploads 2>&1';
				$out = [];
				$ret = -1;
				@exec($cmd, $out, $ret);
				if ($ret === 0 && file_exists($zip_filepath) && filesize($zip_filepath) > 0) {
					$success = true;
				}
			}
		}

		// Fallback ke PHP ZipArchive jika tar.exe / zip CLI tidak tersedia atau gagal
		$zip_missing_error = false;
		if (!$success) {
			if (!class_exists('ZipArchive')) {
				$zip_missing_error = true;
				log_message('error', '[BACKUP-UPLOADS] Ekstensi PHP ZipArchive (php-zip) belum aktif di server dan binary zip CLI tidak tersedia.');
			} else {
				$zip = new ZipArchive();
				if ($zip->open($zip_filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
					$processed = 0;
					$last_update = microtime(true);
					foreach ($file_list as $filePath) {
						$relativePath = 'uploads/' . substr($filePath, strlen($uploads_path) + 1);
						$zip->addFile($filePath, $relativePath);
						$processed++;

						$now = microtime(true);
						if ($now - $last_update >= 0.2) {
							$percent = $total_files > 0 ? min(55, round(6 + ($processed / $total_files) * 49)) : 25;
							$this->_write_compress_progress($progress_file, [
								'status'          => 'compressing',
								'percent'         => $percent,
								'processed_files' => $processed,
								'total_files'     => $total_files,
								'current_file'    => basename($filePath)
							]);
							$last_update = $now;
						}
					}

					$this->_write_compress_progress($progress_file, [
						'status'          => 'finalizing',
						'percent'         => 70,
						'processed_files' => $total_files,
						'total_files'     => $total_files,
						'current_file'    => 'Menulis dan memampatkan arsip ZIP ke penyimpanan disk...'
					]);

					$zip->close();
					if (file_exists($zip_filepath) && filesize($zip_filepath) > 0) {
						$success = true;
					}
				}
			}
		}

		if (!$success || !file_exists($zip_filepath) || filesize($zip_filepath) === 0) {
			if ($progress_file && file_exists($progress_file)) {
				@unlink($progress_file);
			}
			$err_msg = $zip_missing_error
				? 'Ekstensi PHP ZipArchive (php-zip) belum aktif di server production. Silakan aktifkan ekstensi zip pada PHP server (cPanel / VPS) agar kompresi ZIP dan template DOCX berfungsi.'
				: 'Gagal membuat arsip zip untuk folder uploads. Pastikan direktori /backups writable dan disk server mencukupi.';
			if ($is_ajax) {
				$this->output->set_content_type('application/json')->set_output(json_encode([
					'status'  => false,
					'message' => $err_msg
				]));
				return;
			}
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', $err_msg);
			redirect('backup');
			return;
		}

		$filesize_fmt = $this->_format_bytes(filesize($zip_filepath));

		$this->_write_compress_progress($progress_file, [
			'status'          => 'completed',
			'percent'         => 100,
			'processed_files' => $total_files,
			'total_files'     => $total_files,
			'current_file'    => 'Kompresi selesai!',
			'filename'        => $zip_filename,
			'filesize_fmt'    => $filesize_fmt
		]);

		// Log activity
		if (isset($this->activity_model)) {
			$this->activity_model->add($user_name . ' membuat backup file uploads: ' . $zip_filename, $user_id);
		}

		// Hapus file progress sementara
		if ($progress_file && file_exists($progress_file)) {
			@unlink($progress_file);
		}

		$download_url = base_url('backup/download/' . urlencode($zip_filename));

		if ($is_ajax) {
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'       => true,
				'message'      => 'Backup file uploads berhasil dibuat.',
				'filename'     => $zip_filename,
				'filesize_fmt' => $filesize_fmt,
				'download'     => $download,
				'download_url' => $download_url
			]));
			return;
		}

		if ($download === 1 && file_exists($zip_filepath)) {
			force_download($zip_filepath, NULL);
			return;
		}

		$this->session->set_flashdata('alert-type', 'success');
		$this->session->set_flashdata('alert', 'Backup file uploads berhasil dibuat: <strong>' . htmlspecialchars($zip_filename) . '</strong> (' . $filesize_fmt . ').');
		redirect('backup');
	}

	/**
	 * Restore Database dari file yang diunggah
	 */
	public function restore_db()
	{
		@set_time_limit(0);
		@ini_set('memory_limit', '1024M');

		if (!isset($_FILES['restore_file']) || $_FILES['restore_file']['error'] !== UPLOAD_ERR_OK) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Harap pilih berkas backup database (.sql atau .zip) yang valid untuk di-restore.');
			redirect('backup');
			return;
		}

		$uploaded_file = $_FILES['restore_file'];
		$ext = strtolower(pathinfo($uploaded_file['name'], PATHINFO_EXTENSION));

		if (!in_array($ext, ['sql', 'zip'])) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Format berkas tidak didukung! Hanya berkas berekstensi .sql atau .zip yang diperbolehkan.');
			redirect('backup');
			return;
		}

		$temp_sql_file = null;
		$cleanup_needed = false;

		if ($ext === 'zip') {
			if (!class_exists('ZipArchive')) {
				$this->session->set_flashdata('alert-type', 'danger');
				$this->session->set_flashdata('alert', 'Ekstensi PHP ZipArchive (php-zip) belum aktif di server. Unggah berkas .sql langsung atau aktifkan ekstensi zip di server.');
				redirect('backup');
				return;
			}
			$zip = new ZipArchive();
			if ($zip->open($uploaded_file['tmp_name']) === TRUE) {
				// Cari file .sql di dalam zip
				$sql_internal_name = null;
				for ($i = 0; $i < $zip->numFiles; $i++) {
					$entry_name = $zip->getNameIndex($i);
					if (strtolower(pathinfo($entry_name, PATHINFO_EXTENSION)) === 'sql') {
						$sql_internal_name = $entry_name;
						break;
					}
				}

				if (!$sql_internal_name) {
					$zip->close();
					$this->session->set_flashdata('alert-type', 'danger');
					$this->session->set_flashdata('alert', 'Tidak ditemukan berkas .sql di dalam file zip yang Anda unggah.');
					redirect('backup');
					return;
				}

				$temp_sql_file = $this->backup_dir . 'tmp_restore_' . time() . '.sql';
				copy("zip://" . $uploaded_file['tmp_name'] . "#" . $sql_internal_name, $temp_sql_file);
				$zip->close();
				$cleanup_needed = true;
			} else {
				$this->session->set_flashdata('alert-type', 'danger');
				$this->session->set_flashdata('alert', 'Gagal membaca berkas zip yang diunggah.');
				redirect('backup');
				return;
			}
		} else {
			$temp_sql_file = $uploaded_file['tmp_name'];
		}

		// Eksekusi proses restore
		$result = $this->_execute_sql_restore($temp_sql_file);

		if ($cleanup_needed && file_exists($temp_sql_file)) {
			@unlink($temp_sql_file);
		}

		if ($result['status']) {
			$this->activity_model->add(logged('name') . ' merestore database dari berkas upload: ' . $uploaded_file['name'], logged('id'));
			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', 'Database berhasil dipulihkan (restore) dari berkas <strong>' . htmlspecialchars($uploaded_file['name']) . '</strong>. ' . $result['message']);
		} else {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Gagal merestore database: ' . htmlspecialchars($result['message']));
		}

		redirect('backup');
	}

	/**
	 * Restore File Uploads / Asset dari berkas ZIP yang diunggah
	 */
	public function restore_uploads()
	{
		@set_time_limit(0);
		@ini_set('memory_limit', '2048M');
		@ini_set('max_execution_time', '3600');
		@ini_set('max_input_time', '3600');

		$is_ajax = $this->input->is_ajax_request() || (int)$this->input->get_post('ajax') === 1;

		if (!isset($_FILES['restore_uploads_file']) || $_FILES['restore_uploads_file']['error'] !== UPLOAD_ERR_OK) {
			$error_msg = 'Harap pilih berkas cadangan uploads (.zip) yang valid untuk di-restore.';
			$content_len = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
			if (!isset($_FILES['restore_uploads_file']) && $content_len > 0) {
				$error_msg = 'Ukuran berkas (' . $this->_format_bytes($content_len) . ') melebihi batas server (post_max_size: ' . ini_get('post_max_size') . ', upload_max_filesize: ' . ini_get('upload_max_filesize') . ').';
			} elseif (isset($_FILES['restore_uploads_file']['error'])) {
				if ($_FILES['restore_uploads_file']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['restore_uploads_file']['error'] === UPLOAD_ERR_FORM_SIZE) {
					$error_msg = 'Ukuran berkas melebihi batas unggah server (' . ini_get('upload_max_filesize') . ').';
				} elseif ($_FILES['restore_uploads_file']['error'] === UPLOAD_ERR_NO_FILE) {
					$error_msg = 'Tidak ada berkas yang dipilih.';
				}
			}

			if ($is_ajax) {
				$this->output
					->set_content_type('application/json')
					->set_output(json_encode([
						'status'  => false,
						'message' => $error_msg
					]));
				return;
			}

			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', $error_msg);
			redirect('backup');
			return;
		}

		$uploaded_file = $_FILES['restore_uploads_file'];
		$ext = strtolower(pathinfo($uploaded_file['name'], PATHINFO_EXTENSION));

		if ($ext !== 'zip') {
			$error_msg = 'Format berkas tidak didukung! Pemulihan aset uploads hanya mendukung arsip berekstensi .zip.';
			if ($is_ajax) {
				$this->output
					->set_content_type('application/json')
					->set_output(json_encode([
						'status'  => false,
						'message' => $error_msg
					]));
				return;
			}

			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', $error_msg);
			redirect('backup');
			return;
		}

		$result = $this->_execute_zip_restore_uploads($uploaded_file['tmp_name']);

		if ($result['status']) {
			$this->activity_model->add(logged('name') . ' merestore berkas uploads dari unggahan: ' . $uploaded_file['name'] . ' (' . $result['count'] . ' berkas dipulihkan)', logged('id'));
			$success_msg = 'Aset uploads berhasil dipulihkan dari berkas <strong>' . htmlspecialchars($uploaded_file['name']) . '</strong>. ' . $result['message'];

			if ($is_ajax) {
				$this->session->set_flashdata('alert-type', 'success');
				$this->session->set_flashdata('alert', $success_msg);
				$this->output
					->set_content_type('application/json')
					->set_output(json_encode([
						'status'   => true,
						'message'  => $result['message'],
						'count'    => $result['count'],
						'filename' => $uploaded_file['name']
					]));
				return;
			}

			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', $success_msg);
		} else {
			$err_msg = 'Gagal merestore aset uploads: ' . htmlspecialchars($result['message']);
			if ($is_ajax) {
				$this->output
					->set_content_type('application/json')
					->set_output(json_encode([
						'status'  => false,
						'message' => $result['message']
					]));
				return;
			}

			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', $err_msg);
		}

		redirect('backup');
	}

	/**
	 * Restore Uploads via Chunked Upload (menghindari batas post_max_size / upload_max_filesize / Cloudflare)
	 */
	public function restore_uploads_chunk()
	{
		@set_time_limit(0);
		@ini_set('memory_limit', '2048M');
		@ini_set('max_execution_time', '3600');
		@ini_set('max_input_time', '3600');

		$upload_id    = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->post('upload_id'));
		$action       = (string)$this->input->post('action');
		$chunk_index  = (int)$this->input->post('chunk_index');
		$total_chunks = (int)$this->input->post('total_chunks');
		$filename     = basename((string)$this->input->post('filename'));

		if (empty($upload_id)) {
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'  => false,
				'message' => 'ID unggahan chunk tidak valid.'
			]));
			return;
		}

		$part_path = $this->backup_dir . 'tmp_restore_uploads_' . $upload_id . '.part';

		if ($action === 'cancel') {
			if (file_exists($part_path)) {
				@unlink($part_path);
			}
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'  => true,
				'message' => 'Unggahan dibatalkan dan berkas sementara dibersihkan.'
			]));
			return;
		}

		$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		if ($ext !== 'zip') {
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'  => false,
				'message' => 'Format berkas tidak didukung! Pemulihan aset uploads hanya mendukung arsip berekstensi .zip.'
			]));
			return;
		}

		if ($total_chunks <= 0 || $chunk_index < 0 || $chunk_index >= $total_chunks) {
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'  => false,
				'message' => 'Indeks potongan berkas (chunk) tidak valid.'
			]));
			return;
		}

		if (!isset($_FILES['chunk']) || $_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
			$err_code = isset($_FILES['chunk']['error']) ? $_FILES['chunk']['error'] : 'MISSING';
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'  => false,
				'message' => 'Gagal menerima potongan berkas ke-' . ($chunk_index + 1) . ' (kode: ' . $err_code . ').'
			]));
			return;
		}

		$mode = ($chunk_index === 0) ? 'wb' : 'ab';
		$out = @fopen($part_path, $mode);
		$in  = @fopen($_FILES['chunk']['tmp_name'], 'rb');
		if (!$out || !$in) {
			if ($out) fclose($out);
			if ($in) fclose($in);
			$this->output->set_content_type('application/json')->set_output(json_encode([
				'status'  => false,
				'message' => 'Gagal menulis berkas sementara di direktori /backups. Periksa izin penulisan server.'
			]));
			return;
		}

		stream_copy_to_stream($in, $out);
		fclose($in);
		fclose($out);

		$csrf_payload = [];
		if ($this->config->item('csrf_protection')) {
			$csrf_payload['csrf_name'] = $this->security->get_csrf_token_name();
			$csrf_payload['csrf_hash'] = $this->security->get_csrf_hash();
		}

		// Jika belum chunk terakhir, konfirmasi lanjut ke chunk berikutnya
		if ($chunk_index < $total_chunks - 1) {
			$this->output->set_content_type('application/json')->set_output(json_encode(array_merge([
				'status'      => true,
				'completed'   => false,
				'chunk_index' => $chunk_index
			], $csrf_payload)));
			return;
		}

		// Chunk terakhir selesai: ekstrak arsip ZIP ke /uploads
		$result = $this->_execute_zip_restore_uploads($part_path);
		if (file_exists($part_path)) {
			@unlink($part_path);
		}

		if ($result['status']) {
			$this->activity_model->add(logged('name') . ' merestore berkas uploads dari unggahan: ' . $filename . ' (' . $result['count'] . ' berkas dipulihkan)', logged('id'));
			$success_msg = 'Aset uploads berhasil dipulihkan dari berkas <strong>' . htmlspecialchars($filename) . '</strong>. ' . $result['message'];
			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', $success_msg);

			$this->output->set_content_type('application/json')->set_output(json_encode(array_merge([
				'status'    => true,
				'completed' => true,
				'message'   => $result['message'],
				'count'     => $result['count'],
				'filename'  => $filename
			], $csrf_payload)));
			return;
		}

		$this->output->set_content_type('application/json')->set_output(json_encode(array_merge([
			'status'    => false,
			'completed' => true,
			'message'   => 'Gagal merestore aset uploads: ' . htmlspecialchars($result['message'])
		], $csrf_payload)));
	}

	/**
	 * Restore Database dari berkas lokal yang tersimpan di server
	 */
	public function restore_local($filename = '')
	{
		@set_time_limit(0);
		@ini_set('memory_limit', '1024M');

		$filename = basename($filename);
		$filepath = $this->backup_dir . $filename;

		if (!$filename || !file_exists($filepath) || !is_file($filepath)) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Berkas backup database lokal tidak ditemukan.');
			redirect('backup');
			return;
		}

		$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		if (!in_array($ext, ['sql', 'zip'])) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Berkas ini bukan berkas cadangan database yang valid.');
			redirect('backup');
			return;
		}

		$temp_sql_file = null;
		$cleanup_needed = false;

		if ($ext === 'zip') {
			if (!class_exists('ZipArchive')) {
				$this->session->set_flashdata('alert-type', 'danger');
				$this->session->set_flashdata('alert', 'Ekstensi PHP ZipArchive (php-zip) belum aktif di server. Unggah berkas .sql langsung atau aktifkan ekstensi zip di server.');
				redirect('backup');
				return;
			}
			$zip = new ZipArchive();
			if ($zip->open($filepath) === TRUE) {
				$sql_internal_name = null;
				for ($i = 0; $i < $zip->numFiles; $i++) {
					$entry_name = $zip->getNameIndex($i);
					if (strtolower(pathinfo($entry_name, PATHINFO_EXTENSION)) === 'sql') {
						$sql_internal_name = $entry_name;
						break;
					}
				}

				if (!$sql_internal_name) {
					$zip->close();
					$this->session->set_flashdata('alert-type', 'danger');
					$this->session->set_flashdata('alert', 'Tidak ditemukan berkas .sql di dalam arsip zip tersebut.');
					redirect('backup');
					return;
				}

				$temp_sql_file = $this->backup_dir . 'tmp_restore_' . time() . '.sql';
				copy("zip://" . $filepath . "#" . $sql_internal_name, $temp_sql_file);
				$zip->close();
				$cleanup_needed = true;
			} else {
				$this->session->set_flashdata('alert-type', 'danger');
				$this->session->set_flashdata('alert', 'Gagal membuka arsip zip.');
				redirect('backup');
				return;
			}
		} else {
			$temp_sql_file = $filepath;
		}

		$result = $this->_execute_sql_restore($temp_sql_file);

		if ($cleanup_needed && file_exists($temp_sql_file)) {
			@unlink($temp_sql_file);
		}

		if ($result['status']) {
			$this->activity_model->add(logged('name') . ' merestore database dari berkas riwayat: ' . $filename, logged('id'));
			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', 'Database berhasil dipulihkan (restore) dari berkas <strong>' . htmlspecialchars($filename) . '</strong>. ' . $result['message']);
		} else {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Gagal merestore database: ' . htmlspecialchars($result['message']));
		}

		redirect('backup');
	}

	/**
	 * Restore File Uploads / Asset dari berkas ZIP yang tersimpan di server
	 */
	public function restore_uploads_local($filename = '')
	{
		@set_time_limit(0);
		@ini_set('memory_limit', '1024M');

		$filename = basename($filename);
		$filepath = $this->backup_dir . $filename;

		if (!$filename || !file_exists($filepath) || !is_file($filepath)) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Berkas cadangan uploads lokal tidak ditemukan.');
			redirect('backup');
			return;
		}

		$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		if ($ext !== 'zip') {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Format berkas tidak valid untuk pemulihan uploads.');
			redirect('backup');
			return;
		}

		$result = $this->_execute_zip_restore_uploads($filepath);

		if ($result['status']) {
			$this->activity_model->add(logged('name') . ' merestore berkas uploads dari arsip lokal: ' . $filename . ' (' . $result['count'] . ' berkas dipulihkan)', logged('id'));
			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', 'Aset uploads berhasil dipulihkan dari berkas riwayat <strong>' . htmlspecialchars($filename) . '</strong>. ' . $result['message']);
		} else {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Gagal merestore aset uploads: ' . htmlspecialchars($result['message']));
		}

		redirect('backup');
	}

	/**
	 * Download file backup
	 */
	public function download($filename = '')
	{
		$filename = basename($filename);
		$filepath = $this->backup_dir . $filename;

		if (!$filename || $filename === '.htaccess' || $filename === 'index.html' || !file_exists($filepath) || !is_file($filepath)) {
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', 'Berkas tidak ditemukan atau tidak diizinkan untuk diunduh.');
			redirect('backup');
			return;
		}

		force_download($filepath, NULL);
	}

	/**
	 * Hapus file backup
	 */
	public function delete($filename = '')
	{
		$is_ajax = $this->input->is_ajax_request() || (int)$this->input->get_post('ajax') === 1;

		if (empty($filename)) {
			$filename = $this->input->post('filename');
		}

		if (empty($filename)) {
			$filename = $this->input->get('filename');
		}

		$filename = rawurldecode((string)$filename);
		$filename = basename(trim($filename));
		$filepath = $this->backup_dir . $filename;

		if (!$filename || $filename === '.htaccess' || $filename === 'index.html' || !file_exists($filepath) || !is_file($filepath)) {
			$msg = 'Berkas cadangan tidak ditemukan di server.';
			if ($is_ajax) {
				$this->output->set_content_type('application/json')->set_output(json_encode([
					'status'  => false,
					'message' => $msg
				]));
				return;
			}
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', $msg);
			redirect('backup');
			return;
		}

		// Pastikan file memiliki izin tulis/hapus
		@chmod($filepath, 0777);

		// Coba hapus
		$deleted = @unlink($filepath);

		// Jika gagal pertama kali, bersihkan stat cache dan coba sekali lagi
		if (!$deleted) {
			clearstatcache(true, $filepath);
			usleep(100000); // jeda 0.1 detik jika ada proses melepaskan handle
			$deleted = @unlink($filepath);
		}

		if ($deleted) {
			$this->activity_model->add(logged('name') . ' menghapus berkas cadangan: ' . $filename, logged('id'));
			$msg = 'Berkas <strong>' . htmlspecialchars($filename) . '</strong> berhasil dihapus.';
			if ($is_ajax) {
				$this->output->set_content_type('application/json')->set_output(json_encode([
					'status'   => true,
					'message'  => $msg,
					'filename' => $filename
				]));
				return;
			}
			$this->session->set_flashdata('alert-type', 'success');
			$this->session->set_flashdata('alert', $msg);
		} else {
			$msg = 'Gagal menghapus berkas ' . htmlspecialchars($filename) . '. Berkas kemungkinan sedang digunakan oleh proses lain di server atau tidak memiliki izin penulisan.';
			if ($is_ajax) {
				$this->output->set_content_type('application/json')->set_output(json_encode([
					'status'  => false,
					'message' => $msg
				]));
				return;
			}
			$this->session->set_flashdata('alert-type', 'danger');
			$this->session->set_flashdata('alert', $msg);
		}

		redirect('backup');
	}

	/**
	 * Backward compatibility untuk route lama exportDB
	 */
	public function exportDB()
	{
		redirect('backup/backup_db?download=1');
	}

	/**
	 * Helper: Generate SQL Dump
	 * Menggunakan mysqldump jika tersedia, atau PHP Dumper jika tidak
	 */
	private function _generate_sql_dump($output_path)
	{
		$db_host = $this->db->hostname;
		$db_user = $this->db->username;
		$db_pass = $this->db->password;
		$db_name = $this->db->database;
		$db_port = $this->db->port ? $this->db->port : 3306;

		// Cek binary mysqldump
		$mysqldump_bin = 'mysqldump';
		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			if (file_exists('C:\\xampp\\mysql\\bin\\mysqldump.exe')) {
				$mysqldump_bin = '"C:\\xampp\\mysql\\bin\\mysqldump.exe"';
			}
		}

		$pass_arg = !empty($db_pass) ? ' -p' . escapeshellarg($db_pass) : '';
		$port_arg = !empty($db_port) ? ' -P ' . escapeshellarg($db_port) : '';
		$host_arg = !empty($db_host) ? ' -h ' . escapeshellarg($db_host) : '';

		$cmd = "{$mysqldump_bin}{$host_arg}{$port_arg} -u " . escapeshellarg($db_user) . "{$pass_arg} --add-drop-table --routines --triggers --quick " . escapeshellarg($db_name) . " > " . escapeshellarg($output_path);

		$output = [];
		$exit_code = -1;
		if (function_exists('exec')) {
			@exec($cmd, $output, $exit_code);
		}

		if ($exit_code === 0 && file_exists($output_path) && filesize($output_path) > 0) {
			return true;
		}

		// Fallback PHP Dumper murni
		return $this->_dump_db_php($output_path);
	}

	/**
	 * Helper: PHP SQL Dumper murni dengan pelaporan progres per tabel
	 */
	private function _dump_db_php($output_path, $progress_file = null, $is_zip = false)
	{
		if (function_exists('mysqli_report')) {
			@mysqli_report(MYSQLI_REPORT_OFF);
		}

		$host = (string)$this->db->hostname;
		$port = $this->db->port ? (int)$this->db->port : 3306;
		if (strpos($host, ':') !== false && strpos($host, '/') === false) {
			list($host_part, $port_part) = explode(':', $host, 2);
			$host = $host_part;
			if (is_numeric($port_part)) {
				$port = (int)$port_part;
			}
		}

		$mysqli = @new mysqli(
			$host,
			$this->db->username,
			$this->db->password,
			$this->db->database,
			$port
		);

		if ($mysqli->connect_error) {
			log_message('error', '[BACKUP-DB] Koneksi mysqli gagal: ' . $mysqli->connect_error);
			return false;
		}
		$mysqli->set_charset('utf8mb4');

		$tables = [];
		$res = $mysqli->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
		if (!$res) {
			$res = $mysqli->query("SHOW TABLES");
		}
		if (!$res) {
			log_message('error', '[BACKUP-DB] SHOW TABLES gagal: ' . $mysqli->error);
			$mysqli->close();
			return false;
		}

		while ($row = $res->fetch_array()) {
			$tables[] = $row[0];
		}

		$total_tables = count($tables);

		$fp = @fopen($output_path, 'w');
		if (!$fp) {
			return false;
		}

		if ($progress_file) {
			$this->_write_compress_progress($progress_file, [
				'status'           => 'exporting',
				'percent'          => 5,
				'processed_tables' => 0,
				'total_tables'     => $total_tables,
				'current_table'    => 'Menyiapkan penulisan skema ' . $total_tables . ' tabel...',
				'temp_filepath'    => $output_path
			]);
		}

		fwrite($fp, "-- ==========================================================\n");
		fwrite($fp, "-- MKDC Database Backup\n");
		fwrite($fp, "-- Waktu Backup : " . date('Y-m-d H:i:s') . "\n");
		fwrite($fp, "-- Database     : " . $this->db->database . "\n");
		fwrite($fp, "-- Total Tabel  : " . $total_tables . "\n");
		fwrite($fp, "-- ==========================================================\n\n");

		fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
		fwrite($fp, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
		fwrite($fp, "SET AUTOCOMMIT = 0;\n");
		fwrite($fp, "START TRANSACTION;\n\n");

		foreach ($tables as $index => $table) {
			// Periksa apakah operasi dibatalkan oleh pengguna
			if ($progress_file && file_exists($progress_file)) {
				$check_cancel = @json_decode(@file_get_contents($progress_file), true);
				if (isset($check_cancel['status']) && $check_cancel['status'] === 'canceled') {
					fclose($fp);
					@unlink($output_path);
					$mysqli->close();
					return false;
				}
			}

			// Hitung total baris tabel
			$count_res = $mysqli->query("SELECT COUNT(*) as cnt FROM `$table`");
			$total_rows = $count_res ? (int)$count_res->fetch_assoc()['cnt'] : 0;

			// Perbarui progress per tabel
			if ($progress_file) {
				$max_pct = $is_zip ? 85 : 95;
				$pct = $total_tables > 0 ? min($max_pct, round(5 + ($index / $total_tables) * ($max_pct - 5))) : 50;
				$this->_write_compress_progress($progress_file, [
					'status'           => 'exporting',
					'percent'          => $pct,
					'processed_tables' => $index,
					'total_tables'     => $total_tables,
					'current_table'    => 'Tabel ' . ($index + 1) . '/' . $total_tables . ': `' . $table . '` (' . number_format($total_rows, 0, ',', '.') . ' baris)',
					'temp_filepath'    => $output_path
				]);
			}

			fwrite($fp, "-- --------------------------------------------------------\n");
			fwrite($fp, "-- Struktur tabel: `$table`\n");
			fwrite($fp, "-- --------------------------------------------------------\n");
			fwrite($fp, "DROP TABLE IF EXISTS `$table`;\n");

			$create_res = $mysqli->query("SHOW CREATE TABLE `$table`");
			if ($create_res) {
				$create_row = $create_res->fetch_assoc();
				if (isset($create_row['Create Table'])) {
					fwrite($fp, $create_row['Create Table'] . ";\n\n");
				}
			}

			// Dump data dalam batch
			if ($total_rows > 0) {
				fwrite($fp, "-- Dump data tabel: `$table` ($total_rows baris)\n");
				$batch_size = 500;
				for ($i = 0; $i < $total_rows; $i += $batch_size) {
					$data_res = $mysqli->query("SELECT * FROM `$table` LIMIT $i, $batch_size");
					if (!$data_res) {
						continue;
					}
					$rows_values = [];
					while ($row_data = $data_res->fetch_row()) {
						$escaped = [];
						foreach ($row_data as $val) {
							if (is_null($val)) {
								$escaped[] = "NULL";
							} else {
								$escaped[] = "'" . $mysqli->real_escape_string($val) . "'";
							}
						}
						$rows_values[] = "(" . implode(", ", $escaped) . ")";
					}
					if (!empty($rows_values)) {
						fwrite($fp, "INSERT INTO `$table` VALUES \n" . implode(",\n", $rows_values) . ";\n");
					}
				}
				fwrite($fp, "\n");
			}
		}

		if ($progress_file) {
			$max_pct = $is_zip ? 85 : 95;
			$this->_write_compress_progress($progress_file, [
				'status'           => 'exporting',
				'percent'          => $max_pct,
				'processed_tables' => $total_tables,
				'total_tables'     => $total_tables,
				'current_table'    => 'Menyelesaikan ekspor seluruh ' . $total_tables . ' tabel...',
				'temp_filepath'    => $output_path
			]);
		}

		fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
		fwrite($fp, "COMMIT;\n");
		fclose($fp);
		$mysqli->close();

		return true;
	}

	/**
	 * Helper: Eksekusi SQL Restore
	 */
	private function _execute_sql_restore($sql_filepath)
	{
		if (!file_exists($sql_filepath) || filesize($sql_filepath) === 0) {
			return ['status' => false, 'message' => 'Berkas SQL kosong atau tidak terbaca.'];
		}

		$db_host = $this->db->hostname;
		$db_user = $this->db->username;
		$db_pass = $this->db->password;
		$db_name = $this->db->database;
		$db_port = $this->db->port ? $this->db->port : 3306;

		// 1. Coba via mysql.exe
		$mysql_bin = 'mysql';
		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			if (file_exists('C:\\xampp\\mysql\\bin\\mysql.exe')) {
				$mysql_bin = '"C:\\xampp\\mysql\\bin\\mysql.exe"';
			}
		}

		$pass_arg = !empty($db_pass) ? ' -p' . escapeshellarg($db_pass) : '';
		$port_arg = !empty($db_port) ? ' -P ' . escapeshellarg($db_port) : '';
		$host_arg = !empty($db_host) ? ' -h ' . escapeshellarg($db_host) : '';

		$cmd = "{$mysql_bin}{$host_arg}{$port_arg} -u " . escapeshellarg($db_user) . "{$pass_arg} --default-character-set=utf8mb4 " . escapeshellarg($db_name) . " < " . escapeshellarg($sql_filepath);

		$output = [];
		$exit_code = -1;
		if (function_exists('exec')) {
			@exec($cmd, $output, $exit_code);
		}

		if ($exit_code === 0) {
			return ['status' => true, 'message' => 'Proses restore dieksekusi secara instan dan menyeluruh.'];
		}

		// 2. Fallback via PHP mysqli multi_query
		$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name, (int)$db_port);
		if ($mysqli->connect_error) {
			return ['status' => false, 'message' => 'Gagal koneksi database: ' . $mysqli->connect_error];
		}
		$mysqli->set_charset('utf8mb4');
		$mysqli->query("SET FOREIGN_KEY_CHECKS = 0;");

		$handle = @fopen($sql_filepath, 'r');
		if (!$handle) {
			$mysqli->query("SET FOREIGN_KEY_CHECKS = 1;");
			$mysqli->close();
			return ['status' => false, 'message' => 'Tidak dapat membuka berkas SQL.'];
		}

		$query = '';
		$executed = 0;
		while (($line = fgets($handle)) !== false) {
			$trimmed = trim($line);
			// Lewati komentar
			if ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '/*') === 0 || strpos($trimmed, '#') === 0) {
				continue;
			}

			$query .= $line;
			if (substr($trimmed, -1) === ';') {
				if ($mysqli->query($query)) {
					$executed++;
				}
				$query = '';
			}
		}
		fclose($handle);

		$mysqli->query("SET FOREIGN_KEY_CHECKS = 1;");
		$mysqli->close();

		return ['status' => true, 'message' => 'Restore selesai dengan ' . number_format($executed, 0, ',', '.') . ' perintah query berhasil dieksekusi.'];
	}

	/**
	 * Helper: Eksekusi Restore File Uploads dari arsip ZIP
	 */
	private function _execute_zip_restore_uploads($zip_filepath)
	{
		if (!file_exists($zip_filepath) || filesize($zip_filepath) === 0) {
			return ['status' => false, 'message' => 'Berkas arsip ZIP kosong atau tidak terbaca.', 'count' => 0];
		}

		if (!class_exists('ZipArchive')) {
			// Fallback ke unzip CLI di Linux jika ekstensi php-zip belum aktif
			if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN' && function_exists('exec')) {
				$unzip_bin = trim((string)@shell_exec('command -v unzip 2>/dev/null'));
				if (!empty($unzip_bin)) {
					$tmp_extract = $this->backup_dir . 'tmp_unzip_' . uniqid() . DIRECTORY_SEPARATOR;
					@mkdir($tmp_extract, 0755, true);
					$out = [];
					$ret = -1;
					@exec(escapeshellcmd($unzip_bin) . ' -oq ' . escapeshellarg($zip_filepath) . ' -d ' . escapeshellarg($tmp_extract) . ' 2>&1', $out, $ret);
					if ($ret === 0 && is_dir($tmp_extract)) {
						$src_base = is_dir($tmp_extract . 'uploads') ? ($tmp_extract . 'uploads') : rtrim($tmp_extract, '/\\');
						$uploads_base = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
						if (!is_dir($uploads_base)) {
							@mkdir($uploads_base, 0755, true);
						}
						$copied = 0;
						$it = new RecursiveIteratorIterator(
							new RecursiveDirectoryIterator($src_base, RecursiveDirectoryIterator::SKIP_DOTS),
							RecursiveIteratorIterator::SELF_FIRST
						);
						foreach ($it as $item) {
							$rel = ltrim(substr($item->getPathname(), strlen($src_base)), '/\\');
							$dest = $uploads_base . $rel;
							if ($item->isDir()) {
								if (!is_dir($dest)) @mkdir($dest, 0755, true);
							} else {
								$dest_dir = dirname($dest);
								if (!is_dir($dest_dir)) @mkdir($dest_dir, 0755, true);
								if (@copy($item->getPathname(), $dest)) $copied++;
							}
						}
						$clean_it = new RecursiveIteratorIterator(
							new RecursiveDirectoryIterator($tmp_extract, RecursiveDirectoryIterator::SKIP_DOTS),
							RecursiveIteratorIterator::CHILD_FIRST
						);
						foreach ($clean_it as $ci) {
							if ($ci->isDir()) @rmdir($ci->getPathname()); else @unlink($ci->getPathname());
						}
						@rmdir($tmp_extract);
						return [
							'status'  => true,
							'message' => 'Berhasil memulihkan ' . number_format($copied, 0, ',', '.') . ' berkas ke direktori uploads.',
							'count'   => $copied
						];
					}
				}
			}
			return ['status' => false, 'message' => 'Ekstensi PHP ZipArchive (php-zip) belum aktif di server.', 'count' => 0];
		}

		$zip = new ZipArchive();
		$open_res = $zip->open($zip_filepath);
		if ($open_res !== TRUE) {
			return ['status' => false, 'message' => 'Gagal membuka berkas arsip ZIP. Kode error: ' . $open_res, 'count' => 0];
		}

		$uploads_base = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
		if (!is_dir($uploads_base)) {
			@mkdir($uploads_base, 0755, true);
		}

		$extracted_count = 0;
		$skipped_count = 0;

		for ($i = 0; $i < $zip->numFiles; $i++) {
			$entry_name = $zip->getNameIndex($i);

			// Normalisasi pemisah direktori
			$normalized = str_replace('\\', '/', $entry_name);

			// Lewati metadata macOS atau berkas tersembunyi
			if (strpos($normalized, '__MACOSX/') === 0 || basename($normalized) === '.DS_Store') {
				continue;
			}

			// Cegah Path Traversal / Zip Slip
			if (strpos($normalized, '../') !== false || strpos($normalized, '..\\') !== false) {
				continue;
			}

			// Hilangkan prefix "uploads/" jika zip dibungkus folder uploads
			if (stripos($normalized, 'uploads/') === 0) {
				$subpath = substr($normalized, strlen('uploads/'));
			} else {
				$subpath = $normalized;
			}

			$subpath = ltrim($subpath, '/');
			if ($subpath === '') {
				continue;
			}

			$target_path = $uploads_base . str_replace('/', DIRECTORY_SEPARATOR, $subpath);

			// Jika entri adalah direktori
			if (substr($normalized, -1) === '/') {
				if (!is_dir($target_path)) {
					@mkdir($target_path, 0755, true);
				}
				continue;
			}

			// Pastikan folder induk target tersedia
			$target_dir = dirname($target_path);
			if (!is_dir($target_dir)) {
				@mkdir($target_dir, 0755, true);
			}

			// Ekstrak berkas
			$content = $zip->getFromIndex($i);
			if ($content !== false) {
				if (@file_put_contents($target_path, $content) !== false) {
					$extracted_count++;
				} else {
					$skipped_count++;
				}
			} else {
				$skipped_count++;
			}
		}

		$zip->close();

		if ($extracted_count === 0 && $skipped_count > 0) {
			return [
				'status'  => false,
				'message' => 'Gagal mengekstrak berkas ke folder uploads. Periksa izin penulisan server pada direktori /uploads.',
				'count'   => 0
			];
		}

		return [
			'status'  => true,
			'message' => 'Berhasil memulihkan ' . number_format($extracted_count, 0, ',', '.') . ' berkas ke direktori uploads' . ($skipped_count > 0 ? ' (' . $skipped_count . ' berkas dilewati)' : '') . '.',
			'count'   => $extracted_count
		];
	}

	/**
	 * Helper: Tulis status progres kompresi ke file JSON sementara
	 */
	private function _write_compress_progress($filepath, $data)
	{
		if (!$filepath) return;
		@file_put_contents($filepath, json_encode($data), LOCK_EX);
	}

	/**
	 * Helper: Format ukuran file manusiawi
	 */
	private function _format_bytes($bytes, $precision = 2)
	{
		$units = ['B', 'KB', 'MB', 'GB', 'TB'];
		$bytes = max($bytes, 0);
		$pow = floor(($bytes ? log($bytes) : 0) / log(1024));
		$pow = min($pow, count($units) - 1);
		$bytes /= pow(1024, $pow);

		return round($bytes, $precision) . ' ' . $units[$pow];
	}

}

/* End of file Backup.php */
/* Location: ./application/controllers/Backup.php */