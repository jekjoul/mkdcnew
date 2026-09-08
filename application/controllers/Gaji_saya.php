<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Gaji_saya extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        ifPermissions('menu_gaji_saya');
        $this->load->model('Gaji_model', 'gaji_model');
        $this->load->model('users_model');
    }

    private function _resolve_id_ptk()
    {
        $user = $this->users_model->getById(logged('id'));
        $id_ptk = !empty($user->id_ptk) ? (int)$user->id_ptk : 0;

        if ($id_ptk <= 0) {
            // Coba cari dari email
            if (!empty($user->email)) {
                $ptk = $this->db->get_where('ptk', ['email' => $user->email])->row();
                if ($ptk) $id_ptk = (int)$ptk->id_ptk;
            }
        }

        // Jika user adalah admin dan ada parameter ?id_ptk=... maka izinkan preview PTK lain
        $is_admin = (logged('role') == 1 || logged('role') == 3);
        $param_ptk = (int)$this->input->get('id_ptk');
        if ($is_admin && $param_ptk > 0) {
            $id_ptk = $param_ptk;
        }

        return $id_ptk;
    }

    // =========================================================================
    // 1. LAPORAN DETAIL REALTIME AKTIVITAS & ESTIMASI GAJI
    // =========================================================================
    public function index()
    {
        $id_ptk = $this->_resolve_id_ptk();
        $bulan  = (int)($this->input->get('bulan') ?: date('n'));
        $tahun  = (int)($this->input->get('tahun') ?: date('Y'));

        $this->page_data['page']->title = 'Laporan Realtime Penghasilan';
        $this->page_data['page']->subtitle = 'Pantau Jam KBM, Guru Pengganti, Absensi Fingerprint, & Estimasi Penghasilan';
        $this->page_data['page']->icon = 'solar:chart-square-bold';

        $data['id_ptk']    = $id_ptk;
        $data['bulan']     = $bulan;
        $data['tahun']     = $tahun;
        $data['is_admin']  = (logged('role') == 1 || logged('role') == 3);
        $data['all_ptk']   = $this->gaji_model->get_all_ptk_active();

        if ($id_ptk > 0) {
            $data['realtime'] = $this->gaji_model->get_realtime_ptk($id_ptk, $bulan, $tahun);
            $data['ptk']      = $this->gaji_model->get_ptk_by_id($id_ptk);
        } else {
            $data['realtime'] = null;
            $data['ptk']      = null;
        }

        $this->load->view('gaji_saya/realtime', $data);
    }

    // =========================================================================
    // 2. DAFTAR SLIP PENGHASILAN SAYA (STATUS FINAL / DIBAYARKAN)
    // =========================================================================
    public function slip()
    {
        $id_ptk = $this->_resolve_id_ptk();

        $this->page_data['page']->title = 'Slip Penghasilan Saya';
        $this->page_data['page']->subtitle = 'Riwayat Slip Penghasilan Resmi yang Telah Diterbitkan';
        $this->page_data['page']->icon = 'solar:bill-list-bold';

        $data['id_ptk']    = $id_ptk;
        $data['ptk']       = $id_ptk > 0 ? $this->gaji_model->get_ptk_by_id($id_ptk) : null;
        $data['slip_list'] = [];

        if ($id_ptk > 0) {
            $all_slips = $this->gaji_model->get_all_slip_ptk($id_ptk);
            $is_admin = (logged('role') == 1 || logged('role') == 3);
            $today = date('Y-m-d');

            foreach ($all_slips as $s) {
                // Pegawai dengan gaji 0 tidak ditampilkan
                if ((float)$s->gaji_bersih <= 0) {
                    continue;
                }

                if ($is_admin) {
                    $data['slip_list'][] = $s;
                } else {
                    // Hanya tampil jika status Final / Dibayarkan dan tanggal hari ini sudah mencapai tanggal pembayaran
                    $status_ok = ($s->status_periode === 'Final' || $s->status_periode === 'Dibayarkan');
                    $date_ok = (empty($s->tanggal_pembayaran) || $today >= $s->tanggal_pembayaran);
                    if ($status_ok && $date_ok) {
                        $data['slip_list'][] = $s;
                    }
                }
            }
        }

        $this->load->view('gaji_saya/slip', $data);
    }

    public function slip_cetak($id_slip)
    {
        $id_ptk = $this->_resolve_id_ptk();
        $is_admin = (logged('role') == 1 || logged('role') == 3);

        $slip = $this->gaji_model->get_slip_by_id($id_slip);
        if (!$slip) {
            show_404();
            return;
        }

        // Validasi kepemilikan slip jika bukan admin
        if (!$is_admin) {
            if ($slip->id_ptk != $id_ptk) {
                show_error('Anda tidak memiliki akses ke slip gaji ini!', 403);
                return;
            }
            $today = date('Y-m-d');
            $status_periode = $slip->status_periode ?? ($slip->status ?? '');
            $tgl_bayar      = $slip->tanggal_pembayaran ?? '';
            $status_ok      = ($status_periode === 'Final' || $status_periode === 'Dibayarkan');
            $date_ok        = (empty($tgl_bayar) || $today >= $tgl_bayar);
            if (!$status_ok || !$date_ok || (float)$slip->gaji_bersih <= 0) {
                show_error('Slip gaji ini belum dibagikan atau belum dipublikasikan.', 403);
                return;
            }
        }

        // Ambil kop surat yayasan yang telah disetting & kota lembaga yayasan
        $kop          = $this->gaji_model->get_kop_yayasan();
        $kota_lembaga = $this->gaji_model->get_kota_yayasan();

        $data['slip']         = $slip;
        $data['kop']          = $kop;
        $data['kota_lembaga'] = $kota_lembaga;
        $data['terbilang']    = $this->gaji_model->terbilang($slip->gaji_bersih) . ' Rupiah';

        $this->load->view('penggajian/slip_cetak', $data);
    }
}
