<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Notifikasi extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Notifikasi_model', 'notifikasi_model');
    }

    /**
     * Halaman Pusat Notifikasi (/notifikasi)
     * Menampilkan 2 kategori utama (Umum vs Jadwal Mengajar) agar informasi penting tidak tertutup jadwal rutin.
     */
    public function index()
    {
        $id_user = (int)logged('id');
        $id_ptk  = (int)logged('id_ptk');

        $this->page_data['page']->title       = 'Pusat Notifikasi';
        $this->page_data['page']->titleUrl    = 'notifikasi';
        $this->page_data['page']->subtitle    = 'Pemberitahuan Umum & Jadwal Mengajar Personal';
        $this->page_data['page']->subtitleUrl = 'notifikasi';
        $this->page_data['page']->icon        = 'solar:bell-bing-bold';
        $this->page_data['page']->menu        = 'notifikasi';

        // Default tab ke 'umum' agar notifikasi penting selalu tampil pertama
        $kategori    = $this->input->get('kategori') ?: 'umum';
        if (!in_array($kategori, ['umum', 'jadwal', 'all'], true)) {
            $kategori = 'umum';
        }
        $status_baca = $this->input->get('status') ?: 'all';
        $search      = trim((string)$this->input->get('q'));

        $counts = $this->notifikasi_model->get_unread_counts($id_user, $id_ptk);
        $list   = $this->notifikasi_model->get_list($id_user, $id_ptk, $kategori, $status_baca, $search, 100, 0);

        $this->page_data['counts']      = $counts;
        $this->page_data['list']        = $list;
        $this->page_data['kategori']    = $kategori;
        $this->page_data['status_baca'] = $status_baca;
        $this->page_data['search']      = $search;
        $this->page_data['is_ptk']      = ($id_ptk > 0);

        $this->load->view('notifikasi/index', $this->page_data);
    }

    /**
     * Endpoint JSON untuk Polling Lonceng Notifikasi di Header Navbar
     */
    public function poll()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id_user = (int)logged('id');
        $id_ptk  = (int)logged('id_ptk');

        if ($id_user <= 0) {
            echo json_encode(['status' => false]);
            return;
        }

        $data = $this->notifikasi_model->get_dropdown_data($id_user, $id_ptk, 10);

        $format_item = function ($item) {
            return [
                'id_notifikasi' => (int)$item->id_notifikasi,
                'kategori'      => $item->kategori,
                'tipe'          => $item->tipe,
                'judul'         => html_escape($item->judul),
                'pesan'         => html_escape($item->pesan),
                'tautan'        => $item->tautan ? url('notifikasi/go/' . (int)$item->id_notifikasi) : url('notifikasi/go/' . (int)$item->id_notifikasi),
                'icon'          => $item->icon ?: 'solar:bell-bing-bold',
                'warna'         => $item->warna ?: 'primary',
                'is_read'       => (int)$item->is_read,
                'waktu'         => waktu_relatif_indo($item->created_at),
                'created_at'    => $item->created_at,
            ];
        };

        $umum_formatted   = array_map($format_item, $data['umum']);
        $jadwal_formatted = array_map($format_item, $data['jadwal']);
        $latest_unread    = $data['latest_unread'] ? $format_item($data['latest_unread']) : null;

        echo json_encode([
            'status'        => true,
            'counts'        => $data['counts'],
            'umum'          => $umum_formatted,
            'jadwal'        => $jadwal_formatted,
            'latest_unread' => $latest_unread,
        ]);
    }

    /**
     * Klik notifikasi -> tandai sudah dibaca -> arahkan ke halaman tujuan
     */
    public function go($id_notifikasi = 0)
    {
        $id_user = (int)logged('id');
        $id_ptk  = (int)logged('id_ptk');
        $notif   = $this->notifikasi_model->mark_as_read((int)$id_notifikasi, $id_user, $id_ptk);

        if ($notif && !empty($notif->tautan)) {
            $tautan = trim((string)$notif->tautan);
            if (preg_match('#^https?://#i', $tautan)) {
                redirect($tautan);
                return;
            }
            redirect( ltrim($tautan, '/') );
            return;
        }

        redirect('notifikasi');
    }

    /**
     * Tandai 1 notifikasi sebagai sudah dibaca (via AJAX atau GET/POST)
     */
    public function read($id_notifikasi = 0)
    {
        $id_user = (int)logged('id');
        $id_ptk  = (int)logged('id_ptk');
        $this->notifikasi_model->mark_as_read((int)$id_notifikasi, $id_user, $id_ptk);

        if ($this->input->is_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => true,
                'counts' => $this->notifikasi_model->get_unread_counts($id_user, $id_ptk),
            ]);
            return;
        }

        $kat = $this->input->get('kategori') ?: 'umum';
        redirect('notifikasi?kategori=' . urlencode($kat));
    }

    /**
     * Tandai semua notifikasi (atau per kategori 'umum'/'jadwal') sebagai sudah dibaca
     */
    public function read_all()
    {
        $id_user  = (int)logged('id');
        $id_ptk   = (int)logged('id_ptk');
        $kategori = $this->input->post('kategori') ?: ($this->input->get('kategori') ?: 'all');

        $this->notifikasi_model->mark_all_as_read($id_user, $id_ptk, $kategori);

        if ($this->input->is_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => true,
                'counts' => $this->notifikasi_model->get_unread_counts($id_user, $id_ptk),
            ]);
            return;
        }

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Notifikasi berhasil ditandai sudah dibaca.');
        $redirect_kat = in_array($kategori, ['umum', 'jadwal', 'all'], true) ? $kategori : 'umum';
        redirect('notifikasi?kategori=' . urlencode($redirect_kat));
    }

    /**
     * Hapus 1 notifikasi milik user aktif
     */
    public function delete($id_notifikasi = 0)
    {
        $id_user = (int)logged('id');
        $id_ptk  = (int)logged('id_ptk');
        $this->notifikasi_model->delete_for_user((int)$id_notifikasi, $id_user, $id_ptk);

        if ($this->input->is_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => true,
                'counts' => $this->notifikasi_model->get_unread_counts($id_user, $id_ptk),
            ]);
            return;
        }

        $kat = $this->input->get('kategori') ?: 'umum';
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Notifikasi berhasil dihapus.');
        redirect('notifikasi?kategori=' . urlencode($kat));
    }

    /**
     * Bersihkan semua notifikasi yang sudah dibaca milik user aktif
     */
    public function delete_read()
    {
        $id_user  = (int)logged('id');
        $id_ptk   = (int)logged('id_ptk');
        $kategori = $this->input->post('kategori') ?: ($this->input->get('kategori') ?: 'all');

        $this->notifikasi_model->delete_read_for_user($id_user, $id_ptk, $kategori);

        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Notifikasi yang sudah dibaca berhasil dibersihkan.');
        $redirect_kat = in_array($kategori, ['umum', 'jadwal', 'all'], true) ? $kategori : 'umum';
        redirect('notifikasi?kategori=' . urlencode($redirect_kat));
    }

    /**
     * Sinkronisasi ulang pengingat harian secara manual
     */
    public function sync()
    {
        $id_user  = (int)logged('id');
        $id_ptk   = (int)logged('id_ptk');
        $is_admin = ((int)logged('role') === 1);
        $this->notifikasi_model->run_daily_smart_checks($id_user, $id_ptk, [], $is_admin, true);

        $kat = $this->input->get('kategori') ?: 'umum';
        $this->session->set_flashdata('alert-type', 'success');
        $this->session->set_flashdata('alert', 'Notifikasi & pengingat terbaru berhasil disinkronkan.');
        redirect('notifikasi?kategori=' . urlencode($kat));
    }
}

