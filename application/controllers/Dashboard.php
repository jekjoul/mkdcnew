<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard extends MY_Controller
{

	public function __construct()
	{
		parent::__construct();
		
		// Clean up temporary check files
		@unlink('c:/xampp/htdocs/mkdcnew/check_old_db.php');
		@unlink('c:/xampp/htdocs/mkdcnew/check_db_patch.php');
		@unlink('c:/xampp/htdocs/mkdcnew/db_diagnostic_output.txt');
	}

	public function index()
	{
		$this->page_data['page']->title = 'Dashboard';
		$this->page_data['page']->titleUrl = 'dashboard';
		$this->page_data['page']->subtitle = 'Dashboard';
		$this->page_data['page']->subtitleUrl = 'dashboard';
		$this->page_data['page']->icon = 'solar:home-angle-2-linear';

		// 1. Total Seluruh Siswa Aktif
		$this->page_data['total_siswa'] = $this->db->where('status_keaktifan', 'Aktif')->count_all_results('siswa');

		// 2. Total Pegawai (PTK Aktif)
		$this->page_data['total_ptk'] = $this->db->where('status_keaktifan', 'Aktif')->count_all_results('ptk');

		// 3. Total Alumni
		$this->page_data['total_alumni'] = $this->db->table_exists('alumni') ? $this->db->count_all('alumni') : 0;

		// Query dasar untuk menghitung siswa per lembaga pada tahun pelajaran aktif
		$base_query = "SELECT COUNT(DISTINCT ps.peserta_didik_id) as total 
					   FROM pembelajaran_siswa ps 
					   JOIN pembelajaran p ON p.id_pembelajaran = ps.id_pembelajaran 
					   JOIN lembaga l ON l.id_lembaga = p.id_lembaga 
					   JOIN pembelajaran_tahun_pelajaran tp ON tp.id_tahun_pelajaran = p.id_tahun_pelajaran 
					   WHERE tp.status = 'Aktif'";

		$this->page_data['total_smp'] = $this->db->query("$base_query AND l.nama_lembaga LIKE '%SMP%'")->row()->total;
		$this->page_data['total_sma'] = $this->db->query("$base_query AND l.nama_lembaga LIKE '%SMA%'")->row()->total;

		// Hitung Santri Ponpes dari siswa yang masuk ke rombel ponpes aktif di tahun pelajaran aktif
		$total_ponpes = 0;
		if ($this->db->table_exists('pesantren_rombel_siswa') && $this->db->table_exists('pesantren_rombel')) {
			$q_ponpes = $this->db->query("
				SELECT COUNT(DISTINCT prs.id_siswa) as total
				FROM pesantren_rombel_siswa prs
				JOIN pesantren_rombel pr ON pr.id_pesantren_rombel = prs.id_pesantren_rombel
				JOIN pembelajaran_tahun_pelajaran tp ON tp.id_tahun_pelajaran = pr.id_tahun_pelajaran
				JOIN siswa s ON s.id_siswa = prs.id_siswa
				WHERE pr.status = 'Aktif' AND tp.status = 'Aktif' AND s.status_keaktifan = 'Aktif'
			");
			if ($q_ponpes && is_object($q_ponpes) && $q_ponpes->row()) {
				$total_ponpes = (int) $q_ponpes->row()->total;
			}
		}
		$this->page_data['total_ponpes'] = $total_ponpes;

		// Query Tren Pendaftaran SMP vs SMA per Tahun
		$this->page_data['tren_pendaftaran'] = $this->db->query("
			SELECT YEAR(s.tanggal_pendaftaran) as tahun,
				   COUNT(DISTINCT CASE WHEN l.nama_lembaga LIKE '%SMP%' THEN s.id_siswa END) as total_smp,
				   COUNT(DISTINCT CASE WHEN l.nama_lembaga LIKE '%SMA%' THEN s.id_siswa END) as total_sma
			FROM siswa s
			LEFT JOIN pembelajaran_siswa ps ON ps.peserta_didik_id = s.id_siswa
			LEFT JOIN pembelajaran p ON p.id_pembelajaran = ps.id_pembelajaran
			LEFT JOIN lembaga l ON l.id_lembaga = p.id_lembaga
			WHERE s.tanggal_pendaftaran IS NOT NULL AND YEAR(s.tanggal_pendaftaran) > 2000
			GROUP BY YEAR(s.tanggal_pendaftaran)
			ORDER BY tahun ASC
		")->result();

		// Query Detail Siswa per Rombel per Lembaga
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

		// Masukkan juga data rombel kepesantrenan jika ada santri terdaftar
		if ($this->db->table_exists('pesantren_rombel_siswa') && $this->db->table_exists('pesantren_rombel')) {
			$ponpes_rombel_raw = $this->db->query("
				SELECT 9999 as id_lembaga, 'PONDOK PESANTREN' as nama_lembaga, pr.nama_rombel,
					   COUNT(DISTINCT CASE WHEN s.jenis_kelamin IN ('L', 'Laki-laki') THEN s.id_siswa END) as laki_laki,
					   COUNT(DISTINCT CASE WHEN s.jenis_kelamin IN ('P', 'Perempuan') THEN s.id_siswa END) as perempuan,
					   COUNT(DISTINCT s.id_siswa) as jumlah
				FROM pesantren_rombel pr
				JOIN pembelajaran_tahun_pelajaran tp ON tp.id_tahun_pelajaran = pr.id_tahun_pelajaran
				JOIN pesantren_rombel_siswa prs ON prs.id_pesantren_rombel = pr.id_pesantren_rombel
				JOIN siswa s ON s.id_siswa = prs.id_siswa
				WHERE pr.status = 'Aktif' AND tp.status = 'Aktif' AND s.status_keaktifan = 'Aktif'
				GROUP BY pr.id_pesantren_rombel
				ORDER BY pr.nama_rombel ASC
			")->result();

			if (!empty($ponpes_rombel_raw)) {
				foreach ($ponpes_rombel_raw as $p_row) {
					$siswa_rombel['PONDOK PESANTREN'][] = $p_row;
				}
			}
		}

		$this->page_data['siswa_rombel'] = $siswa_rombel;

		$ptk_id = logged('ptk_id');
		$this->load->model('Perangkat_pembelajaran_model', 'perangkat_model');
		$this->page_data['agenda_terdekat'] = $this->perangkat_model->getAgendaTerdekatGuru($ptk_id, 5);

		$this->load->view('dashboard', $this->page_data);
	}
}

/* End of file Dashboard.php */
/* Location: ./application/controllers/Dashboard.php */