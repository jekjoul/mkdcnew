<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Penggajian extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        ifPermissions('menu_penggajian');
        $this->load->model('Gaji_model', 'gaji_model');
        $this->load->helper('url');
    }

    // =========================================================================
    // 1. DASHBOARD & DAFTAR PERIODE PENGGAJIAN
    // =========================================================================
    public function index()
    {
        $this->page_data['page']->title = 'Penggajian Guru & Pegawai';
        $this->page_data['page']->subtitle = 'Manajemen Penggajian, Ceklis Jam KBM, Kehadiran, & Tunjangan';
        $this->page_data['page']->icon = 'solar:wallet-money-bold';

        $data['periode_list'] = $this->gaji_model->get_all_periode();
        $data['tarif']        = $this->gaji_model->get_pengaturan();
        $data['total_ptk']    = count($this->gaji_model->get_all_ptk_active());

        // Hitung total pengeluaran bulan ini
        $bulan_ini = date('n');
        $tahun_ini = date('Y');
        $periode_ini = $this->db->get_where('gaji_periode', ['bulan' => $bulan_ini, 'tahun' => $tahun_ini])->row();
        $data['periode_ini'] = $periode_ini;

        $this->load->view('penggajian/index', $data);
    }

    public function periode_simpan()
    {
        postAllowed();
        $nama_periode = trim($this->input->post('nama_periode'));
        $bulan        = (int)$this->input->post('bulan');
        $tahun        = (int)$this->input->post('tahun');
        $tgl_mulai    = $this->input->post('tanggal_mulai');
        $tgl_selesai  = $this->input->post('tanggal_selesai');
        $keterangan   = trim($this->input->post('keterangan'));

        if (empty($nama_periode) || empty($bulan) || empty($tahun) || empty($tgl_mulai) || empty($tgl_selesai)) {
            $this->session->set_flashdata('alert_type', 'danger');
            $this->session->set_flashdata('alert', 'Harap lengkapi semua isian periode penggajian!');
            redirect('penggajian');
            return;
        }

        $id_periode = $this->gaji_model->create_periode($nama_periode, $bulan, $tahun, $tgl_mulai, $tgl_selesai, $keterangan);
        
        // Langsung lakukan kalkulasi awal
        $this->gaji_model->kalkulasi_periode($id_periode);

        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Periode penggajian berhasil dibuat dan dikalkulasi otomatis!');
        redirect('penggajian/periode_detail/' . $id_periode);
    }

    public function periode_detail($id_periode)
    {
        $periode = $this->gaji_model->get_periode_by_id($id_periode);
        if (!$periode) {
            show_404();
            return;
        }

        // Sinkronkan total beban pengeluaran periode secara real-time dari seluruh slip
        $real_total = $this->gaji_model->recalculate_periode_total($id_periode);
        $periode->total_pengeluaran = $real_total;

        $this->page_data['page']->title = 'Detail Penggajian: ' . $periode->nama_periode;
        $this->page_data['page']->subtitle = 'Rekapitulasi Gaji, Tunjangan Tambahan, & Rincian Penerimaan';
        $this->page_data['page']->icon = 'solar:document-text-bold';

        $data['periode']        = $periode;
        $data['slip_list']      = $this->gaji_model->get_slip_list_by_periode($id_periode);
        $data['all_ptk_active'] = $this->gaji_model->get_all_ptk_active();
        $data['tarif']          = $this->gaji_model->get_pengaturan();

        $this->load->view('penggajian/periode_detail', $data);
    }

    public function periode_kalkulasi($id_periode)
    {
        $periode = $this->gaji_model->get_periode_by_id($id_periode);
        if (!$periode) {
            show_404();
            return;
        }

        $this->gaji_model->kalkulasi_periode($id_periode);
        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Data penggajian berhasil dihitung ulang dari ceklis KBM, fingerprint, dan template tunjangan!');
        redirect('penggajian/periode_detail/' . $id_periode);
    }

    public function periode_status($id_periode)
    {
        postAllowed();
        $status    = $this->input->post('status') ?: 'Final';
        $tgl_bayar = $this->input->post('tanggal_pembayaran');

        $this->gaji_model->update_status_periode($id_periode, $status, $tgl_bayar);
        $this->session->set_flashdata('alert_type', 'success');
        
        if ($status === 'Draft') {
            $this->session->set_flashdata('alert', 'Status periode penggajian berhasil dibuka kembali menjadi Draft.');
        } else {
            // Push notifikasi kategori 'umum' (penting) ke setiap PTK penerima slip gaji
            if (function_exists('push_notif_ptk')) {
                $periode = $this->gaji_model->get_periode_by_id($id_periode);
                $slips   = $this->gaji_model->get_slip_list_by_periode($id_periode);
                $nama_p  = $periode ? $periode->nama_periode : ('Periode #' . $id_periode);

                foreach ($slips as $sl) {
                    if (!empty($sl->id_ptk)) {
                        $nom = 'Rp ' . number_format((float)$sl->gaji_bersih, 0, ',', '.');
                        push_notif_ptk((int)$sl->id_ptk, [
                            'kategori' => 'umum',
                            'tipe'     => 'gaji',
                            'judul'    => 'Slip Gaji Terbit: ' . $nama_p,
                            'pesan'    => 'Rincian Slip Gaji Anda untuk periode ' . $nama_p . ' (' . $nom . ') telah difinalisasi. Klik untuk melihat rincian penerimaan.',
                            'tautan'   => 'gaji_saya',
                            'icon'     => 'solar:wallet-money-bold',
                            'warna'    => 'success',
                            'ref_id'   => 'slip_final_' . (int)$id_periode . '_' . strtolower($status) . '_ptk_' . (int)$sl->id_ptk,
                        ]);
                    }
                }
            }

            $this->session->set_flashdata('alert', 'Periode penggajian berhasil difinalisasi! Data telah dikunci dan slip gaji digital telah dibagikan ke portal masing-masing guru & pegawai.');
        }

        redirect('penggajian/periode_detail/' . $id_periode);
    }

    public function slip_tambah_detail()
    {
        postAllowed();
        $id_slip    = (int)$this->input->post('id_slip');
        $id_periode = (int)$this->input->post('id_periode');
        $items      = $this->input->post('items');

        $added_count = 0;
        if (!empty($items) && is_array($items)) {
            foreach ($items as $it) {
                $jenis      = $it['jenis'] ?? 'Tunjangan_Insidental';
                $nama_item  = trim($it['nama_item'] ?? '');
                $nominal    = $this->_parse_nominal($it['nominal'] ?? 0);
                $keterangan = trim($it['keterangan'] ?? '');

                if ($id_slip > 0 && !empty($nama_item) && $nominal > 0) {
                    $this->gaji_model->add_slip_detail_item($id_slip, $jenis, $nama_item, $nominal, $keterangan);
                    $added_count++;
                }
            }
        } else {
            // Single item fallback
            $jenis      = $this->input->post('jenis');
            $nama_item  = trim($this->input->post('nama_item'));
            $nominal    = $this->_parse_nominal($this->input->post('nominal'));
            $keterangan = trim($this->input->post('keterangan'));

            if ($id_slip > 0 && !empty($nama_item) && $nominal > 0) {
                $this->gaji_model->add_slip_detail_item($id_slip, $jenis, $nama_item, $nominal, $keterangan);
                $added_count++;
            }
        }

        if ($added_count > 0) {
            $this->session->set_flashdata('alert_type', 'success');
            $this->session->set_flashdata('alert', $added_count . ' item tunjangan tambahan/potongan berhasil disimpan ke slip!');
            $this->session->set_flashdata('open_slip_id', $id_slip);
        } else {
            $this->session->set_flashdata('alert_type', 'danger');
            $this->session->set_flashdata('alert', 'Nama item dan nominal harus diisi dengan benar!');
        }

        redirect('penggajian/periode_detail/' . $id_periode);
    }

    public function slip_tambah_kolektif()
    {
        postAllowed();
        $id_periode    = (int)$this->input->post('id_periode');
        $nama_kegiatan = trim($this->input->post('nama_kegiatan') ?? '');
        $rows          = $this->input->post('rows');

        if (empty($nama_kegiatan) || empty($rows) || !is_array($rows)) {
            $this->session->set_flashdata('alert_type', 'danger');
            $this->session->set_flashdata('alert', 'Harap isi nama kegiatan dan minimal 1 orang penerima dengan nominal valid!');
            redirect('penggajian/periode_detail/' . $id_periode);
            return;
        }

        $added_count = 0;
        foreach ($rows as $r) {
            $id_ptk     = (int)($r['id_ptk'] ?? 0);
            $id_slip    = (int)($r['id_slip'] ?? 0);
            $nominal    = $this->_parse_nominal($r['nominal'] ?? 0);
            $keterangan = trim($r['keterangan'] ?? '');

            if ($nominal <= 0) {
                continue;
            }

            // Cari atau buatkan slip untuk PTK bersangkutan
            $target_slip_id = 0;
            if ($id_ptk > 0) {
                $target_slip_id = $this->gaji_model->ensure_slip_exists($id_periode, $id_ptk);
            } elseif ($id_slip > 0) {
                // Periksa apakah id_slip valid di periode ini
                $chk = $this->db->get_where('gaji_slip', ['id_slip' => $id_slip, 'id_periode' => $id_periode])->row();
                if ($chk) {
                    $target_slip_id = $chk->id_slip;
                } else {
                    // Kemungkinan id_slip yang dikirim adalah id_ptk
                    $target_slip_id = $this->gaji_model->ensure_slip_exists($id_periode, $id_slip);
                }
            }

            if ($target_slip_id > 0) {
                $this->gaji_model->add_slip_detail_item($target_slip_id, 'Tunjangan_Insidental', $nama_kegiatan, $nominal, $keterangan);
                $added_count++;
            }
        }

        if ($added_count > 0) {
            $this->session->set_flashdata('alert_type', 'success');
            $this->session->set_flashdata('alert', 'Tunjangan tambahan kegiatan "' . html_escape($nama_kegiatan) . '" berhasil dibagikan kepada ' . $added_count . ' guru & pegawai!');
        } else {
            $this->session->set_flashdata('alert_type', 'warning');
            $this->session->set_flashdata('alert', 'Tidak ada data penerima yang tersimpan. Pastikan pegawai dipilih dan nominal lebih dari 0.');
        }

        redirect('penggajian/periode_detail/' . $id_periode);
    }

    public function slip_hapus_detail($id_detail, $id_periode)
    {
        $item = $this->db->get_where('gaji_slip_detail', ['id' => (int)$id_detail])->row();
        $id_slip = $item ? $item->id_slip : null;

        $this->gaji_model->delete_slip_detail_item($id_detail);
        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Item rincian berhasil dihapus!');
        redirect('penggajian/periode_detail/' . $id_periode);
    }

    public function update_piket_slip()
    {
        $id_periode       = (int)$this->input->post('id_periode');
        $id_slip          = (int)$this->input->post('id_slip');
        $total_hari_piket = (int)$this->input->post('total_hari_piket');

        if ($id_slip > 0) {
            $this->gaji_model->update_piket_slip($id_slip, $total_hari_piket);
            $this->session->set_flashdata('alert_type', 'success');
            $this->session->set_flashdata('alert', 'Jumlah hari piket berhasil diperbarui!');
            $this->session->set_flashdata('open_slip_id', $id_slip);
        }

        redirect('penggajian/periode_detail/' . $id_periode);
    }

    public function update_literasi_slip()
    {
        $id_periode                = (int)$this->input->post('id_periode');
        $id_slip                   = (int)$this->input->post('id_slip');
        $total_hari_literasi_pagi  = $this->input->post('total_hari_literasi_pagi');
        $total_hari_literasi_siang = $this->input->post('total_hari_literasi_siang');

        if ($id_slip > 0) {
            if ($total_hari_literasi_pagi !== null || $total_hari_literasi_siang !== null) {
                $pagi  = (int)$total_hari_literasi_pagi;
                $siang = (int)$total_hari_literasi_siang;
                $this->gaji_model->update_literasi_slip($id_slip, $pagi, $siang);
            } else {
                $total_hari_literasi = (int)$this->input->post('total_hari_literasi');
                $this->gaji_model->update_literasi_slip($id_slip, $total_hari_literasi);
            }
            $this->session->set_flashdata('alert_type', 'success');
            $this->session->set_flashdata('alert', 'Jumlah kehadiran literasi pagi & siang berhasil diperbarui!');
            $this->session->set_flashdata('open_slip_id', $id_slip);
        }

        redirect('penggajian/periode_detail/' . $id_periode);
    }

    // =========================================================================
    // 2. CEKLIS MANUAL HARIAN KBM PER ROMBEL
    // =========================================================================
    public function ceklis_harian()
    {
        $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');

        $this->page_data['page']->title = 'Ceklis Harian KBM';
        $this->page_data['page']->subtitle = 'Ceklis KBM Rombel Harian, Guru Masuk, Status Mengajar, dan Inval';
        $this->page_data['page']->icon = 'solar:calendar-check-bold';

        $rombel_list = $this->gaji_model->get_all_rombel_pembelajaran($tanggal);
        $id_pembelajaran = $this->input->get('id_pembelajaran');
        if ($id_pembelajaran === null) {
            $id_pembelajaran = !empty($rombel_list) ? (int)$rombel_list[0]->id_pembelajaran : 0;
        } else {
            $id_pembelajaran = (int)$id_pembelajaran;
        }

        // Ambil Data Jadwal KBM pada Hari dan Tanggal tersebut untuk Rombel yang dipilih
        // Sesuai aturan: Versi jadwal terikat pada tanggal efektif, tanggal ke belakang tidak boleh berubah
        $header_berlaku = $this->gaji_model->get_header_jadwal_by_date($tanggal);
        $header_aktif   = $this->gaji_model->get_header_jadwal_aktif();

        $is_tanggal_lampau = false;
        if ($header_aktif && !empty($header_aktif->tanggal_mulai_efektif)) {
            if ($tanggal < $header_aktif->tanggal_mulai_efektif) {
                $is_tanggal_lampau = true;
            }
        }

        $data['rombel_list']          = $rombel_list;
        $data['id_pembelajaran']      = $id_pembelajaran;
        $data['tanggal']              = $tanggal;
        $data['hari']                 = $this->gaji_model->get_nama_hari_indonesia($tanggal);
        $data['jadwal_header']        = $header_berlaku;
        $data['jadwal_header_aktif']  = $header_aktif;
        $data['is_tanggal_lampau']    = $is_tanggal_lampau;
        $data['jadwal_kbm']           = $this->gaji_model->get_jadwal_kbm_by_date($tanggal, $id_pembelajaran);

        // Deteksi perbedaan jadwal aktif vs ceklis tersimpan (hanya aktif jika bukan tanggal lampau historis)
        $total_perbedaan = 0;
        $items_perbedaan = [];
        if (!empty($data['jadwal_kbm']) && !$is_tanggal_lampau) {
            foreach ($data['jadwal_kbm'] as $kbm) {
                if (!empty($kbm->has_difference)) {
                    $total_perbedaan++;
                    $items_perbedaan[] = $kbm;
                }
            }
        }
        $data['total_perbedaan'] = $total_perbedaan;
        $data['items_perbedaan'] = $items_perbedaan;

        // PTK untuk dropdown Guru Masuk (Guru & TAS)
        $data['all_ptk']         = $this->gaji_model->get_all_ptk_active();
        $data['tarif']           = $this->gaji_model->get_pengaturan();

        $this->load->view('penggajian/ceklis_harian', $data);
    }

    public function ceklis_sesuaikan_jadwal()
    {
        postAllowed();
        $id_pembelajaran = (int)$this->input->post('id_pembelajaran');
        $tanggal         = $this->input->post('tanggal');

        // Validasi: Cek apakah tanggal berada sebelum tanggal awal efektif jadwal aktif
        $header_aktif = $this->gaji_model->get_header_jadwal_aktif();
        if ($header_aktif && !empty($header_aktif->tanggal_mulai_efektif)) {
            if ($tanggal < $header_aktif->tanggal_mulai_efektif) {
                $this->session->set_flashdata('alert_type', 'danger');
                $this->session->set_flashdata('alert', 'Penyesuaian jadwal ditolak! Tanggal ' . date('d-m-Y', strtotime($tanggal)) . ' berada sebelum tanggal awal efektif jadwal baru (' . date('d-m-Y', strtotime($header_aktif->tanggal_mulai_efektif)) . '). Sesuai aturan pencatatan penggajian, data sebelum tanggal efektif jadwal baru tidak boleh diubah.');
                redirect('penggajian/ceklis_harian?tab=kbm&id_pembelajaran=' . $id_pembelajaran . '&tanggal=' . $tanggal);
                return;
            }
        }

        // Slot yang sudah dihitung tetap aman dipertahankan, slot yang belum dihitung diselaraskan dengan jadwal aktif
        $this->gaji_model->sync_ceklis_with_active_jadwal($tanggal, $id_pembelajaran);

        $this->session->set_flashdata('alert_type', 'info');
        $this->session->set_flashdata('alert', 'Penyesuaian jadwal selesai. Seluruh slot yang BELUM DIHITUNG telah disesuaikan dengan jadwal aktif terbaru. Slot yang SUDAH DIHITUNG tetap aman dipertahankan sesuai riwayat.');

        redirect('penggajian/ceklis_harian?tab=kbm&id_pembelajaran=' . $id_pembelajaran . '&tanggal=' . $tanggal);
    }

    public function ceklis_harian_simpan()
    {
        postAllowed();
        $tab_type        = $this->input->post('tab_type'); // 'kbm' atau 'kehadiran'
        $id_pembelajaran = (int)$this->input->post('id_pembelajaran');
        $tanggal         = $this->input->post('tanggal');
        $user_id         = logged('id');

        if ($tab_type === 'kehadiran') {
            $items = $this->input->post('kehadiran') ?: [];
            $this->gaji_model->save_ceklis_kehadiran_batch($tanggal, $items);
            $this->session->set_flashdata('alert_type', 'success');
            $this->session->set_flashdata('alert', 'Ceklis Transport, Piket & Literasi tanggal ' . date('d-m-Y', strtotime($tanggal)) . ' berhasil disimpan!');
            redirect('penggajian/transport_piket_literasi?tanggal=' . $tanggal);
            return;
        }

        $kbm_rows = $this->input->post('kbm') ?: [];
        $this->gaji_model->save_ceklis_kbm_batch($tanggal, $kbm_rows, $user_id);

        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Ceklis KBM tanggal ' . date('d-m-Y', strtotime($tanggal)) . ' berhasil disimpan!');
        
        redirect('penggajian/ceklis_harian?id_pembelajaran=' . $id_pembelajaran . '&tanggal=' . $tanggal);
    }

    // =========================================================================
    // 2b. CEKLIS TRANSPORT, PIKET & LITERASI HARIAN PTK
    // =========================================================================
    public function transport_piket_literasi()
    {
        if (!hasPermissions('penggajian_transport_piket_literasi') && !hasPermissions('penggajian_ceklis')) {
            $this->session->set_flashdata('alert_type', 'danger');
            $this->session->set_flashdata('alert', 'Anda tidak memiliki hak akses ke halaman Transport, Piket & Literasi.');
            redirect('penggajian');
            return;
        }

        $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');

        $this->page_data['page']->title = 'Transport, Piket & Literasi';
        $this->page_data['page']->subtitle = 'Ceklis Harian Kehadiran Transport Fingerprint, Petugas Piket, & Literasi PTK';
        $this->page_data['page']->icon = 'solar:calendar-check-bold';

        $data['tanggal']       = $tanggal;
        $data['hari']          = $this->gaji_model->get_nama_hari_indonesia($tanggal);
        $data['tarif']         = $this->gaji_model->get_pengaturan();
        $data['kehadiran_ptk'] = $this->gaji_model->get_ceklis_kehadiran_by_date($tanggal);

        $this->load->view('penggajian/transport_piket_literasi', $data);
    }

    public function transport_piket_literasi_simpan()
    {
        postAllowed();
        $tanggal = $this->input->post('tanggal');
        $items   = $this->input->post('kehadiran') ?: [];

        $this->gaji_model->save_ceklis_kehadiran_batch($tanggal, $items);

        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Ceklis Transport, Piket & Literasi tanggal ' . date('d-m-Y', strtotime($tanggal)) . ' berhasil disimpan!');
        redirect('penggajian/transport_piket_literasi?tanggal=' . $tanggal);
    }

    // =========================================================================
    // 3. TEMPLATE PTK (GAJI POKOK TAS, TRANSPORT KHUSUS, & TUNJANGAN RUTIN)
    // =========================================================================
    public function template_ptk()
    {
        $this->page_data['page']->title = 'Template Penggajian Guru & Pegawai';
        $this->page_data['page']->subtitle = 'Atur Gaji Pokok TAS, Tarif Transport Khusus, & Tunjangan Rutin Bulanan';
        $this->page_data['page']->icon = 'solar:users-group-rounded-bold';

        $data['ptk_list']         = $this->gaji_model->get_all_ptk_active();
        $data['tarif_global']     = $this->gaji_model->get_pengaturan();
        $data['master_tunjangan'] = $this->gaji_model->get_master_tunjangan('Rutin');

        $this->load->view('penggajian/template_ptk', $data);
    }

    public function template_ptk_simpan()
    {
        postAllowed();
        $id_ptk         = (int)$this->input->post('id_ptk');
        $rate_transport = $this->input->post('rate_transport');
        $gaji_pokok     = $this->input->post('gaji_pokok');
        $nomor_rekening = trim($this->input->post('nomor_rekening'));
        $nama_bank      = trim($this->input->post('nama_bank'));
        $atas_nama      = trim($this->input->post('atas_nama'));
        $tunjangan_rows = $this->input->post('tunjangan') ?: [];

        if ($id_ptk <= 0) {
            redirect('penggajian/template_ptk');
            return;
        }

        $setting_data = [
            'rate_transport' => ($rate_transport !== '' && $rate_transport !== null) ? (float)preg_replace('/[^0-9.]/', '', $rate_transport) : null,
            'gaji_pokok'     => (float)preg_replace('/[^0-9.]/', '', $gaji_pokok),
            'nomor_rekening' => $nomor_rekening,
            'nama_bank'      => $nama_bank,
            'atas_nama'      => $atas_nama,
        ];

        $this->gaji_model->save_ptk_setting($id_ptk, $setting_data);
        $this->gaji_model->save_tunjangan_rutin_ptk($id_ptk, $tunjangan_rows);

        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Template penggajian PTK berhasil diperbarui!');
        redirect('penggajian/template_ptk');
    }

    // =========================================================================
    // 4. PENGATURAN TARIF & MASTER TUNJANGAN
    // =========================================================================
    public function pengaturan()
    {
        $this->page_data['page']->title = 'Pengaturan Tarif Penggajian';
        $this->page_data['page']->subtitle = 'Konfigurasi Tarif Jam Hadir, Titip Tugas, Transport Default, & Literasi';
        $this->page_data['page']->icon = 'solar:settings-bold';

        $data['tarif']            = $this->gaji_model->get_pengaturan();
        $data['master_tunjangan'] = $this->gaji_model->get_master_tunjangan();
        $data['kode_surat_list']  = $this->db->get_where('surat_kode', ['status' => 'Aktif'])->result();

        $this->load->view('penggajian/pengaturan', $data);
    }

    public function pengaturan_simpan()
    {
        postAllowed();

        $rate_hadir_smp = $this->input->post('rate_jam_hadir_smp') ?: ($this->input->post('rate_jam_hadir') ?: 5000);
        $rate_hadir_sma = $this->input->post('rate_jam_hadir_sma') ?: 7000;
        $rate_hadir_ponpes = $this->input->post('rate_jam_hadir_ponpes') ?: 5000;

        $rates = [
            // Global Fallback
            'rate_jam_hadir'                  => $rate_hadir_smp,
            'rate_jam_titip_guru'             => $this->input->post('rate_jam_titip_guru_smp') ?: ($rate_hadir_smp / 2),
            'rate_jam_titip_pengganti'        => $this->input->post('rate_jam_titip_pengganti_smp') ?: ($rate_hadir_smp / 2),
            'rate_jam_inval_penuh'            => $this->input->post('rate_jam_inval_penuh_smp') ?: $rate_hadir_smp,

            // SMP
            'rate_jam_hadir_smp'              => $rate_hadir_smp,
            'rate_jam_titip_guru_smp'         => $this->input->post('rate_jam_titip_guru_smp') ?: ($rate_hadir_smp / 2),
            'rate_jam_titip_pengganti_smp'    => $this->input->post('rate_jam_titip_pengganti_smp') ?: ($rate_hadir_smp / 2),
            'rate_jam_inval_penuh_smp'        => $this->input->post('rate_jam_inval_penuh_smp') ?: $rate_hadir_smp,

            // SMA
            'rate_jam_hadir_sma'              => $rate_hadir_sma,
            'rate_jam_titip_guru_sma'         => $this->input->post('rate_jam_titip_guru_sma') ?: ($rate_hadir_sma / 2),
            'rate_jam_titip_pengganti_sma'    => $this->input->post('rate_jam_titip_pengganti_sma') ?: ($rate_hadir_sma / 2),
            'rate_jam_inval_penuh_sma'        => $this->input->post('rate_jam_inval_penuh_sma') ?: $rate_hadir_sma,

            // Pondok Pesantren
            'rate_jam_hadir_ponpes'           => $rate_hadir_ponpes,
            'rate_jam_titip_guru_ponpes'      => $this->input->post('rate_jam_titip_guru_ponpes') ?: ($rate_hadir_ponpes / 2),
            'rate_jam_titip_pengganti_ponpes' => $this->input->post('rate_jam_titip_pengganti_ponpes') ?: ($rate_hadir_ponpes / 2),
            'rate_jam_inval_penuh_ponpes'     => $this->input->post('rate_jam_inval_penuh_ponpes') ?: $rate_hadir_ponpes,

            // Transport, Piket & Literasi
            'rate_transport_default'          => $this->input->post('rate_transport_default'),
            'rate_piket_default'              => $this->input->post('rate_piket_default') ?: 7000,
            'rate_literasi_default'           => $this->input->post('rate_literasi_default'),
            'rate_literasi_pagi_default'      => $this->input->post('rate_literasi_pagi_default') ?: ($this->input->post('rate_literasi_default') ?: 7000),
            'rate_literasi_siang_default'     => $this->input->post('rate_literasi_siang_default') ?: ($this->input->post('rate_literasi_default') ?: 7000),

            // Rekening Utama Sumber Payroll (Transfer Bank)
            'rekening_utama_bank'             => $this->input->post('rekening_utama_bank') ?: 'Bank BJB',
            'rekening_utama_nomor'            => $this->input->post('rekening_utama_nomor'),
            'rekening_utama_nama'             => $this->input->post('rekening_utama_nama') ?: 'Yayasan Miftahul Khoer El-Istohary',
        ];

        if ($this->input->post('id_kode_surat_slip')) {
            $rates['id_kode_surat_slip'] = (int)$this->input->post('id_kode_surat_slip');
        }

        $this->gaji_model->save_pengaturan($rates);
        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Pengaturan tarif penggajian per lembaga berhasil disimpan!');
        redirect('penggajian/pengaturan');
    }

    public function master_tunjangan_simpan()
    {
        postAllowed();
        $id         = $this->input->post('id');
        $nama       = trim($this->input->post('nama_tunjangan'));
        $kategori   = $this->input->post('kategori') ?: 'Rutin';
        $nominal    = (float)preg_replace('/[^0-9.]/', '', $this->input->post('nominal_default'));
        $keterangan = trim($this->input->post('keterangan'));

        if (!empty($nama)) {
            $payload = [
                'nama_tunjangan'  => $nama,
                'kategori'        => $kategori,
                'nominal_default' => $nominal,
                'keterangan'      => $keterangan
            ];
            $this->gaji_model->save_master_tunjangan($payload, $id ? (int)$id : null);
            $this->session->set_flashdata('alert_type', 'success');
            $this->session->set_flashdata('alert', 'Master tunjangan berhasil disimpan!');
        }
        redirect('penggajian/pengaturan');
    }

    public function master_tunjangan_hapus($id)
    {
        $this->gaji_model->delete_master_tunjangan($id);
        $this->session->set_flashdata('alert_type', 'success');
        $this->session->set_flashdata('alert', 'Master tunjangan berhasil dihapus!');
        redirect('penggajian/pengaturan');
    }

    // =========================================================================
    // 5. CETAK & EKSPOR SLIP GAJI
    // =========================================================================
    public function slip_cetak($id_slip)
    {
        $slip = $this->gaji_model->get_slip_by_id($id_slip);
        if (!$slip) {
            show_404();
            return;
        }

        $periode = $this->gaji_model->get_periode_by_id($slip->id_periode);
        if ($periode && $periode->status === 'Draft') {
            $this->session->set_flashdata('alert_type', 'warning');
            $this->session->set_flashdata('alert', 'Periode penggajian masih berstatus Draft. Silakan finalisasi periode gaji terlebih dahulu untuk mencetak slip.');
            redirect('penggajian/periode_detail/' . $slip->id_periode);
            return;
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

    public function slip_cetak_massal($id_periode)
    {
        $periode = $this->gaji_model->get_periode_by_id($id_periode);
        if (!$periode) {
            show_404();
            return;
        }

        if ($periode->status === 'Draft') {
            $this->session->set_flashdata('alert_type', 'warning');
            $this->session->set_flashdata('alert', 'Periode penggajian masih berstatus Draft. Silakan finalisasi periode gaji terlebih dahulu untuk mencetak slip.');
            redirect('penggajian/periode_detail/' . $id_periode);
            return;
        }

        $slips        = $this->gaji_model->get_slip_list_by_periode($id_periode);
        $kop          = $this->gaji_model->get_kop_yayasan();
        $kota_lembaga = $this->gaji_model->get_kota_yayasan();

        // Ambil detail untuk masing-masing slip
        foreach ($slips as &$s) {
            $s->details   = $this->db->get_where('gaji_slip_detail', ['id_slip' => $s->id_slip])->result();
            $s->terbilang = $this->gaji_model->terbilang($s->gaji_bersih) . ' Rupiah';
        }

        $data['periode']      = $periode;
        $data['slips']        = $slips;
        $data['kop']          = $kop;
        $data['kota_lembaga'] = $kota_lembaga;

        $this->load->view('penggajian/slip_cetak_massal', $data);
    }

    public function export_excel($id_periode)
    {
        $periode = $this->gaji_model->get_periode_by_id($id_periode);
        if (!$periode) {
            show_404();
            return;
        }

        if ($periode->status === 'Draft') {
            $this->session->set_flashdata('alert_type', 'warning');
            $this->session->set_flashdata('alert', 'Periode penggajian masih berstatus Draft. Silakan finalisasi periode gaji terlebih dahulu untuk mengunduh rekap Excel.');
            redirect('penggajian/periode_detail/' . $id_periode);
            return;
        }

        require_once APPPATH . 'libraries/SimpleXLSXGen.php';

        $slips = $this->gaji_model->get_slip_list_by_periode($id_periode);
        $filename = 'Rekap_Penggajian_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $periode->nama_periode) . '.xlsx';

        // Tag styling Excel
        $th = '<style bgcolor="#1E40AF" color="#FFFFFF" border="thin #CBD5E1" height="24"><b><center>';
        $th_end = '</center></b></style>';

        $td_c = '<style border="thin #CBD5E1"><center>';
        $td_l = '<style border="thin #CBD5E1"><left>';
        $td_r = '<style border="thin #CBD5E1" nf="#,##0"><right>';
        $td_r_bold = '<style border="thin #CBD5E1" nf="#,##0"><b><right>';
        $td_end = '</style>';

        $tf_label = '<style bgcolor="#E2E8F0" border="thin #64748B"><b><center>';
        $tf_blank = '<style bgcolor="#E2E8F0" border="thin #64748B"></style>';
        $tf_val   = '<style bgcolor="#E2E8F0" border="thin #64748B" nf="#,##0"><b><right>';

        $rows = [];
        $rows[] = ['<style font-size="14"><b><left>REKAPITULASI PENGGAJIAN GURU & PEGAWAI</left></b></style>'];
        $rows[] = ['<style font-size="11"><b>Periode:</b> ' . $periode->nama_periode . ' (Bulan ' . (int)$periode->bulan . ' / Tahun ' . (int)$periode->tahun . ')</style>'];
        $rows[] = ['<style font-size="10">Rentang Hari Efektif: ' . date('d/m/Y', strtotime($periode->tanggal_mulai)) . ' s/d ' . date('d/m/Y', strtotime($periode->tanggal_selesai)) . '</style>'];
        $rows[] = ['<style font-size="10">Tanggal Pembayaran: ' . ($periode->tanggal_pembayaran ? date('d/m/Y', strtotime($periode->tanggal_pembayaran)) : '-') . '</style>'];
        $rows[] = [];

        $headers = [
            'No', 'Nama PTK', 'Penugasan', 'Status Pegawai', 'NIY / NUPTK',
            'Gaji Pokok', 'JP Hadir', 'Honor JP Hadir', 'JP Titip Asli', 'Honor JP Titip Asli',
            'JP Pengganti Titip', 'Honor Pengganti Titip', 'JP Pengganti Penuh', 'Honor Pengganti Penuh',
            'Hari Transport', 'Honor Transport', 'Hari Piket', 'Honor Piket', 'Hari Literasi', 'Honor Literasi',
            'Tunjangan Rutin', 'Tunjangan Insidental', 'Total Potongan', 'Gaji Bersih', 'Status'
        ];

        $header_row = [];
        foreach ($headers as $h) {
            $header_row[] = $th . $h . $th_end;
        }
        $rows[] = $header_row;

        $no = 1;
        $sum_gaji_pokok = 0;
        $sum_jp_hadir = 0;
        $sum_honor_jp_hadir = 0;
        $sum_jp_titip_asli = 0;
        $sum_honor_jp_titip_asli = 0;
        $sum_jp_pengganti_titip = 0;
        $sum_honor_jp_pengganti_titip = 0;
        $sum_jp_pengganti_penuh = 0;
        $sum_honor_jp_pengganti_penuh = 0;
        $sum_hari_transport = 0;
        $sum_honor_transport = 0;
        $sum_hari_piket = 0;
        $sum_honor_piket = 0;
        $sum_hari_literasi = 0;
        $sum_honor_literasi = 0;
        $sum_tunjangan_rutin = 0;
        $sum_tunjangan_insidental = 0;
        $sum_potongan = 0;
        $total_bersih = 0;

        foreach ($slips as $s) {
            $gaji_pokok              = (float)$s->gaji_pokok;
            $jp_hadir                = (int)$s->total_jam_hadir;
            $honor_jp_hadir          = (float)$s->honor_jam_hadir;
            $jp_titip_asli           = (int)$s->total_jam_titip_asli;
            $honor_jp_titip_asli     = (float)$s->honor_jam_titip_asli;
            $jp_pengganti_titip      = (int)$s->total_jam_pengganti_titip;
            $honor_pengganti_titip   = (float)$s->honor_jam_pengganti_titip;
            $jp_pengganti_penuh      = (int)$s->total_jam_pengganti_penuh;
            $honor_pengganti_penuh   = (float)$s->honor_jam_pengganti_penuh;
            $hari_transport          = (int)$s->total_hari_transport;
            $honor_transport         = (float)$s->honor_transport;
            $hari_piket              = (int)($s->total_hari_piket ?? 0);
            $honor_piket             = (float)($s->honor_piket ?? 0);
            $hari_literasi           = (int)$s->total_hari_literasi;
            $honor_literasi          = (float)$s->honor_literasi;
            $tunjangan_rutin         = (float)$s->total_tunjangan_rutin;
            $tunjangan_insidental    = (float)$s->total_tunjangan_insidental;
            $potongan                = (float)$s->total_potongan;
            $bersih                  = (float)$s->gaji_bersih;

            $sum_gaji_pokok               += $gaji_pokok;
            $sum_jp_hadir                 += $jp_hadir;
            $sum_honor_jp_hadir           += $honor_jp_hadir;
            $sum_jp_titip_asli            += $jp_titip_asli;
            $sum_honor_jp_titip_asli      += $honor_jp_titip_asli;
            $sum_jp_pengganti_titip       += $jp_pengganti_titip;
            $sum_honor_jp_pengganti_titip += $honor_pengganti_titip;
            $sum_jp_pengganti_penuh       += $jp_pengganti_penuh;
            $sum_honor_jp_pengganti_penuh += $honor_pengganti_penuh;
            $sum_hari_transport           += $hari_transport;
            $sum_honor_transport          += $honor_transport;
            $sum_hari_piket               += $hari_piket;
            $sum_honor_piket              += $honor_piket;
            $sum_hari_literasi            += $hari_literasi;
            $sum_honor_literasi           += $honor_literasi;
            $sum_tunjangan_rutin          += $tunjangan_rutin;
            $sum_tunjangan_insidental     += $tunjangan_insidental;
            $sum_potongan                 += $potongan;
            $total_bersih                 += $bersih;

            $niy_str = (string)($s->niy ?: ($s->nuptk ?: '-'));

            $rows[] = [
                $td_c . $no++ . '</center>' . $td_end,
                $td_l . $s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '') . '</left>' . $td_end,
                $td_c . $s->penugasan . '</center>' . $td_end,
                $td_c . $s->status_pegawai . '</center>' . $td_end,
                $td_c . '<raw>' . $niy_str . '</raw></center>' . $td_end,
                $td_r . $gaji_pokok . '</right>' . $td_end,
                $td_c . $jp_hadir . '</center>' . $td_end,
                $td_r . $honor_jp_hadir . '</right>' . $td_end,
                $td_c . $jp_titip_asli . '</center>' . $td_end,
                $td_r . $honor_jp_titip_asli . '</right>' . $td_end,
                $td_c . $jp_pengganti_titip . '</center>' . $td_end,
                $td_r . $honor_pengganti_titip . '</right>' . $td_end,
                $td_c . $jp_pengganti_penuh . '</center>' . $td_end,
                $td_r . $honor_pengganti_penuh . '</right>' . $td_end,
                $td_c . $hari_transport . '</center>' . $td_end,
                $td_r . $honor_transport . '</right>' . $td_end,
                $td_c . $hari_piket . '</center>' . $td_end,
                $td_r . $honor_piket . '</right>' . $td_end,
                $td_c . $hari_literasi . '</center>' . $td_end,
                $td_r . $honor_literasi . '</right>' . $td_end,
                $td_r . $tunjangan_rutin . '</right>' . $td_end,
                $td_r . $tunjangan_insidental . '</right>' . $td_end,
                $td_r . $potongan . '</right>' . $td_end,
                $td_r_bold . $bersih . '</right></b>' . $td_end,
                $td_c . $s->status_pembayaran . '</center>' . $td_end
            ];
        }

        // Baris total
        $rows[] = [
            $tf_label . 'TOTAL' . $th_end,
            $tf_label . 'TOTAL PENGELUARAN GAJI' . $th_end,
            $tf_blank, $tf_blank, $tf_blank,
            $tf_val . $sum_gaji_pokok . '</right></b></style>',
            $tf_label . $sum_jp_hadir . $th_end,
            $tf_val . $sum_honor_jp_hadir . '</right></b></style>',
            $tf_label . $sum_jp_titip_asli . $th_end,
            $tf_val . $sum_honor_jp_titip_asli . '</right></b></style>',
            $tf_label . $sum_jp_pengganti_titip . $th_end,
            $tf_val . $sum_honor_jp_pengganti_titip . '</right></b></style>',
            $tf_label . $sum_jp_pengganti_penuh . $th_end,
            $tf_val . $sum_honor_jp_pengganti_penuh . '</right></b></style>',
            $tf_label . $sum_hari_transport . $th_end,
            $tf_val . $sum_honor_transport . '</right></b></style>',
            $tf_label . $sum_hari_piket . $th_end,
            $tf_val . $sum_honor_piket . '</right></b></style>',
            $tf_label . $sum_hari_literasi . $th_end,
            $tf_val . $sum_honor_literasi . '</right></b></style>',
            $tf_val . $sum_tunjangan_rutin . '</right></b></style>',
            $tf_val . $sum_tunjangan_insidental . '</right></b></style>',
            $tf_val . $sum_potongan . '</right></b></style>',
            $tf_val . (float)$total_bersih . '</right></b></style>',
            $tf_blank
        ];

        $xlsx = \Shuchkin\SimpleXLSXGen::fromArray($rows, 'Rekap Penggajian');
        $xlsx->setColWidth('A', 6);
        $xlsx->setColWidth('B', 30);
        $xlsx->setColWidth('C', 15);
        $xlsx->setColWidth('D', 15);
        $xlsx->setColWidth('E', 18);
        $xlsx->setColWidth('F', 16);
        $xlsx->setColWidth('G', 10);
        $xlsx->setColWidth('H', 16);
        $xlsx->setColWidth('I', 12);
        $xlsx->setColWidth('J', 16);
        $xlsx->setColWidth('K', 12);
        $xlsx->setColWidth('L', 16);
        $xlsx->setColWidth('M', 12);
        $xlsx->setColWidth('N', 16);
        $xlsx->setColWidth('O', 12);
        $xlsx->setColWidth('P', 16);
        $xlsx->setColWidth('Q', 12);
        $xlsx->setColWidth('R', 16);
        $xlsx->setColWidth('S', 12);
        $xlsx->setColWidth('T', 16);
        $xlsx->setColWidth('U', 16);
        $xlsx->setColWidth('V', 16);
        $xlsx->setColWidth('W', 16);
        $xlsx->setColWidth('X', 20);
        $xlsx->setColWidth('Y', 15);

        $xlsx->downloadAs($filename);
        exit;
    }

    public function cetak_payroll($id_periode)
    {
        $periode = $this->gaji_model->get_periode_by_id($id_periode);
        if (!$periode) {
            show_404();
            return;
        }

        if ($periode->status === 'Draft') {
            $this->session->set_flashdata('alert_type', 'warning');
            $this->session->set_flashdata('alert', 'Periode penggajian masih berstatus Draft. Silakan finalisasi periode gaji terlebih dahulu untuk mencetak payroll.');
            redirect('penggajian/periode_detail/' . $id_periode);
            return;
        }

        $slips        = $this->gaji_model->get_slip_list_by_periode($id_periode);
        $kop          = $this->gaji_model->get_kop_smp();
        $kota_lembaga = $this->gaji_model->get_kota_yayasan();

        $kepsek    = $this->db->query("SELECT * FROM ptk WHERE penugasan = 'Kepala Sekolah' OR id_ptk = 12 LIMIT 1")->row();
        $bendahara = $this->db->query("SELECT * FROM ptk WHERE nama_ptk LIKE '%Baehaqi%' OR id_ptk = 7 LIMIT 1")->row();

        $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $nama_bulan = $bulan_indo[(int)$periode->bulan] ?? date('F', mktime(0, 0, 0, $periode->bulan, 10));

        // Hitung rekapitulasi pembayaran payroll
        $rekap = [
            'total_ptk'        => count($slips),
            'total_gaji'       => 0,
            'total_transfer'   => 0,
            'nominal_transfer' => 0,
            'total_tunai'      => 0,
            'nominal_tunai'    => 0,
            'per_bank'         => []
        ];

        foreach ($slips as $s) {
            $bersih = (float)$s->gaji_bersih;
            $rekap['total_gaji'] += $bersih;

            $bank_name = !empty($s->nama_bank) ? strtoupper(trim($s->nama_bank)) : 'BELUM DIISI / LAINNYA';
            if ($s->metode_pembayaran === 'Transfer') {
                $rekap['total_transfer']++;
                $rekap['nominal_transfer'] += $bersih;
                if (!isset($rekap['per_bank'][$bank_name])) {
                    $rekap['per_bank'][$bank_name] = ['count' => 0, 'total' => 0];
                }
                $rekap['per_bank'][$bank_name]['count']++;
                $rekap['per_bank'][$bank_name]['total'] += $bersih;
            } else {
                $rekap['total_tunai']++;
                $rekap['nominal_tunai'] += $bersih;
            }
        }

        $slips_transfer = [];
        $slips_tunai    = [];
        foreach ($slips as $s) {
            if ($s->metode_pembayaran === 'Transfer') {
                $slips_transfer[] = $s;
            } else {
                $slips_tunai[] = $s;
            }
        }

        $data['periode']                    = $periode;
        $data['slips']                      = $slips;
        $data['slips_transfer']             = $slips_transfer;
        $data['slips_tunai']                = $slips_tunai;
        $data['kop']                        = $kop;
        $data['kota_lembaga']               = $kota_lembaga;
        $data['rekap']                      = $rekap;
        $data['nama_bulan']                 = $nama_bulan;
        $data['kepsek']                     = $kepsek;
        $data['bendahara']                  = $bendahara;
        $data['terbilang_pegawai_transfer'] = $this->gaji_model->terbilang(count($slips_transfer));
        $data['terbilang']                  = $this->gaji_model->terbilang($rekap['total_gaji']) . ' Rupiah';
        $data['terbilang_transfer']         = $this->gaji_model->terbilang($rekap['nominal_transfer']) . ' Rupiah';
        $data['terbilang_tunai']            = $this->gaji_model->terbilang($rekap['nominal_tunai']) . ' Rupiah';
        $data['pengaturan']                 = $this->gaji_model->get_pengaturan();

        $this->load->view('penggajian/cetak_payroll', $data);
    }

    public function export_payroll_bank($id_periode)
    {
        $periode = $this->gaji_model->get_periode_by_id($id_periode);
        if (!$periode) {
            show_404();
            return;
        }

        if ($periode->status === 'Draft') {
            $this->session->set_flashdata('alert_type', 'warning');
            $this->session->set_flashdata('alert', 'Periode penggajian masih berstatus Draft. Silakan finalisasi periode gaji terlebih dahulu.');
            redirect('penggajian/periode_detail/' . $id_periode);
            return;
        }

        require_once APPPATH . 'libraries/SimpleXLSXGen.php';

        $slips = $this->gaji_model->get_slip_list_by_periode($id_periode);
        $filename = 'Payroll_Distribusi_Bank_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $periode->nama_periode) . '.xlsx';

        // Tag styling Excel persis preview cetak payroll
        $th = '<style bgcolor="#1E40AF" color="#FFFFFF" border="thin #CBD5E1" height="24"><b><center>';
        $th_end = '</center></b></style>';

        $td_c = '<style border="thin #CBD5E1"><center>';
        $td_l = '<style border="thin #CBD5E1"><left>';
        $td_r = '<style border="thin #CBD5E1" nf="#,##0"><right>';
        $td_r_bold = '<style border="thin #CBD5E1" nf="#,##0"><b><right>';
        $td_end = '</style>';

        $tf_label = '<style bgcolor="#E2E8F0" border="thin #64748B"><b><center>';
        $tf_blank = '<style bgcolor="#E2E8F0" border="thin #64748B"></style>';
        $tf_val   = '<style bgcolor="#E2E8F0" border="thin #64748B" nf="#,##0"><b><right>';

        $rows = [];
        $rows[] = ['<style font-size="14"><b><left>DAFTAR DISTRIBUSI PAYROLL GAJI & HONOR GURU / PEGAWAI</left></b></style>'];
        $rows[] = ['<style font-size="11"><b>Periode:</b> ' . $periode->nama_periode . ' (Bulan ' . (int)$periode->bulan . ' / Tahun ' . (int)$periode->tahun . ')</style>'];
        $rows[] = ['<style font-size="10">Rentang Hari Efektif: ' . date('d/m/Y', strtotime($periode->tanggal_mulai)) . ' s/d ' . date('d/m/Y', strtotime($periode->tanggal_selesai)) . '</style>'];
        $rows[] = ['<style font-size="10">Tanggal Pembayaran / Transfer: ' . ($periode->tanggal_pembayaran ? date('d/m/Y', strtotime($periode->tanggal_pembayaran)) : '-') . '</style>'];
        $rows[] = [];

        $headers = [
            'No', 'Nama PTK', 'NIY / NUPTK',
            'Bank Tujuan', 'Nomor Rekening', 'Atas Nama Rekening',
            'Honor & Tunjangan', 'Potongan', 'Gaji Bersih / Transfer', 'Keterangan / Status'
        ];

        $header_row = [];
        foreach ($headers as $h) {
            $header_row[] = $th . $h . $th_end;
        }
        $rows[] = $header_row;

        $no = 1;
        $total_bersih = 0;
        $total_transfer = 0;
        $total_tunai = 0;
        $total_honor_tunjangan_all = 0;
        $total_potongan_all = 0;

        foreach ($slips as $s) {
            $honor_kbm = (float)$s->honor_jam_hadir + (float)$s->honor_jam_titip_asli + (float)$s->honor_jam_pengganti_titip + (float)$s->honor_jam_pengganti_penuh;
            $tunjangan = (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
            $honor_dan_tunjangan = (float)$s->gaji_pokok + $honor_kbm + (float)$s->honor_transport + (float)($s->honor_piket ?? 0) + (float)$s->honor_literasi + $tunjangan;
            $potongan  = (float)$s->total_potongan;
            $bersih    = (float)$s->gaji_bersih;

            $total_honor_tunjangan_all += $honor_dan_tunjangan;
            $total_potongan_all        += $potongan;
            $total_bersih              += $bersih;

            if ($s->metode_pembayaran === 'Transfer') {
                $total_transfer += $bersih;
            } else {
                $total_tunai += $bersih;
            }

            $nama_ptk = $s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '');
            $rekening_str = (string)($s->nomor_rekening ?: '-');

            $rows[] = [
                $td_c . $no++ . '</center>' . $td_end,
                $td_l . $nama_ptk . '</left>' . $td_end,
                $td_c . '<raw>' . (string)($s->niy ?: ($s->nuptk ?: '-')) . '</raw></center>' . $td_end,
                $td_c . ($s->nama_bank ?: '-') . '</center>' . $td_end,
                $td_c . '<raw>' . $rekening_str . '</raw></center>' . $td_end,
                $td_l . ($s->atas_nama ?: $s->nama_ptk) . '</left>' . $td_end,
                $td_r . (float)$honor_dan_tunjangan . '</right>' . $td_end,
                $td_r . (float)$potongan . '</right>' . $td_end,
                $td_r_bold . (float)$bersih . '</right></b>' . $td_end,
                $td_c . $s->status_pembayaran . '</center>' . $td_end
            ];
        }

        // Baris Total Tabel
        $rows[] = [
            $tf_label . 'TOTAL' . $th_end,
            $tf_label . 'TOTAL KESELURUHAN' . $th_end,
            $tf_blank, $tf_blank, $tf_blank, $tf_blank,
            $tf_val . (float)$total_honor_tunjangan_all . '</right></b></style>',
            $tf_val . (float)$total_potongan_all . '</right></b></style>',
            $tf_val . (float)$total_bersih . '</right></b></style>',
            $tf_blank
        ];

        // Ringkasan Pembayaran Transfer vs Tunai
        $rows[] = [];
        $rows[] = ['', '<style font-size="10"><b>Ringkasan Distribusi Pembayaran:</b></style>'];
        $rows[] = ['', '<style border="thin #CBD5E1"><left>Total Nominal Transfer Bank</left></style>', '', '', '', '', '', '', $tf_val . (float)$total_transfer . '</right></b></style>'];
        $rows[] = ['', '<style border="thin #CBD5E1"><left>Total Nominal Pembayaran Tunai</left></style>', '', '', '', '', '', '', $tf_val . (float)$total_tunai . '</right></b></style>'];
        $rows[] = ['', '<style bgcolor="#E2E8F0" border="thin #64748B"><b><left>Total Keseluruhan Pengeluaran</left></b></style>', '', '', '', '', '', '', $tf_val . (float)$total_bersih . '</right></b></style>'];

        $xlsx = \Shuchkin\SimpleXLSXGen::fromArray($rows);
        $xlsx->setColWidth('A', 6);
        $xlsx->setColWidth('B', 32);
        $xlsx->setColWidth('C', 18);
        $xlsx->setColWidth('D', 16);
        $xlsx->setColWidth('E', 24);
        $xlsx->setColWidth('F', 28);
        $xlsx->setColWidth('G', 20);
        $xlsx->setColWidth('H', 16);
        $xlsx->setColWidth('I', 22);
        $xlsx->setColWidth('J', 18);

        $xlsx->downloadAs($filename);
        exit;
    }

    /**
     * Parse and sanitize nominal input without limitations.
     * Supports raw digits, formatted Rupiah (e.g. 10.000.000 or 25,000,000),
     * and values into tens/hundreds of millions.
     */
    private function _parse_nominal($value)
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        $str = trim((string)$value);
        if ($str === '') return 0.0;

        $clean = preg_replace('/[^\d.,]/', '', $str);
        if ($clean === '') return 0.0;

        if (strpos($clean, '.') !== false && strpos($clean, ',') !== false) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (strpos($clean, '.') !== false) {
            if (substr_count($clean, '.') > 1) {
                $clean = str_replace('.', '', $clean);
            } else {
                $parts = explode('.', $clean);
                if (isset($parts[1]) && strlen($parts[1]) === 3) {
                    $clean = str_replace('.', '', $clean);
                }
            }
        } elseif (strpos($clean, ',') !== false) {
            if (substr_count($clean, ',') > 1) {
                $clean = str_replace(',', '', $clean);
            } else {
                $parts = explode(',', $clean);
                if (isset($parts[1]) && strlen($parts[1]) === 3) {
                    $clean = str_replace(',', '', $clean);
                } else {
                    $clean = str_replace(',', '.', $clean);
                }
            }
        }

        return (float)$clean;
    }
}

