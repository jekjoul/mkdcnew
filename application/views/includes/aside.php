<aside class="sidebar">
    <button type="button" class="sidebar-close-btn">
        <iconify-icon icon="radix-icons:cross-2"></iconify-icon>
    </button>
    <div>
        <a class="sidebar-logo shadow">
            <img src="<?php echo $url->assets ?>images/logodc.png" alt="site logo" class="light-logo">
            <img src="<?php echo $url->assets ?>images/logodc.png" alt="site logo" class="dark-logo">
            <img src="<?php echo $url->assets ?>images/logo-icon.png" alt="site logo" class="logo-icon">
        </a>
    </div>
    <div class="sidebar-menu-area">
        <ul class="sidebar-menu" id="sidebar-menu">
            <?php
            $CI = &get_instance();
            $userId = logged('id');
            $user_roles_aside = [];
            $user_role_ids_aside = [];
            if ($userId && $CI->db->table_exists('user_roles')) {
                foreach ($CI->db->get_where('user_roles', ['user_id' => $userId])->result() as $ur) {
                    $user_role_ids_aside[] = (int) $ur->role_id;
                    $r_row = $CI->db->get_where('roles', ['id' => $ur->role_id])->row();
                    if ($r_row) {
                        $user_roles_aside[] = strtolower((string) $r_row->title);
                    }
                }
            }
            if (empty($user_roles_aside)) {
                $user_role_ids_aside[] = (int) logged('role');
                $role_title_row = $CI->db->get_where('roles', ['id' => logged('role')])->row();
                if ($role_title_row) {
                    $user_roles_aside[] = strtolower((string) $role_title_row->title);
                }
            }

            $is_admin_aside = false;
            if (in_array(1, $user_role_ids_aside, true)) {
                $is_admin_aside = true;
            } else {
                foreach ($user_roles_aside as $r) {
                    $r_clean = trim(strtolower((string) $r));
                    if ($r_clean === 'admin' || $r_clean === 'administrator' || $r_clean === 'superadmin' || ($r_clean !== 'tenaga administrasi sekolah' && strpos($r_clean, 'administrasi') === false && strpos($r_clean, 'admin') !== false)) {
                        $is_admin_aside = true;
                        break;
                    }
                }
            }

            $is_tas_aside = logged('role') == 3 || in_array('tenaga administrasi sekolah', $user_roles_aside, true);
            $is_guru_portal = !$is_admin_aside || in_array('guru', $user_roles_aside, true) || in_array('guru bk', $user_roles_aside, true) || in_array('bk', $user_roles_aside, true) || in_array('wakasek', $user_roles_aside, true) || $is_tas_aside || logged('role') == 4;

            // Deteksi apakah PTK yang login menjabat sebagai Wali Kelas di tahun ajaran aktif
            $is_wali_kelas_aside = false;
            if ($userId && $CI->db->table_exists('pembelajaran') && $CI->db->table_exists('ptk')) {
                $user_aside_row = $CI->db->get_where('users', ['id' => $userId])->row();
                $id_ptk_aside = $user_aside_row ? (int)$user_aside_row->id_ptk : 0;
                if (!$id_ptk_aside && $user_aside_row && !empty($user_aside_row->email)) {
                    $ptk_tmp = $CI->db->where('LOWER(email)', strtolower($user_aside_row->email))->get('ptk')->row();
                    if ($ptk_tmp) $id_ptk_aside = (int)$ptk_tmp->id_ptk;
                }
                if ($id_ptk_aside > 0) {
                    $wk_check = $CI->db->select('p.id_pembelajaran')
                        ->from('pembelajaran p')
                        ->join('pembelajaran_tahun_pelajaran tp', 'tp.id_tahun_pelajaran = p.id_tahun_pelajaran')
                        ->where('p.id_ptk_wali', $id_ptk_aside)
                        ->where('tp.status', 'Aktif')
                        ->limit(1)
                        ->get()->row();
                    if ($wk_check) {
                        $is_wali_kelas_aside = true;
                    }
                }
            }

            // Deteksi apakah PTK yang login terdaftar dalam kepanitiaan
            $has_kepanitiaan_ptk_aside = false;
            if (!empty($id_ptk_aside) && $id_ptk_aside > 0 && $CI->db->table_exists('kepanitiaan_anggota')) {
                $has_kepanitiaan_ptk_aside = ($CI->db->where('id_ptk', $id_ptk_aside)->count_all_results('kepanitiaan_anggota') > 0);
            }
            ?>

            <?php if ($is_guru_portal): ?>
                <?php if ($is_tas_aside): ?>
                    <li class="menu-theme-gray">
                        <a href="<?php echo url('') ?>">
                            <span class="menu-icon-box"><iconify-icon icon="solar:home-angle-2-linear"></iconify-icon></span>
                            <span>Dashboard Admin</span>
                        </a>
                    </li>
                <?php elseif (hasPermissions('menu_dashboard_guru')): ?>
                    <li class="menu-theme-blue">
                        <a href="<?php echo url('guru') ?>">
                            <span class="menu-icon-box"><iconify-icon icon="solar:home-angle-2-linear"></iconify-icon></span>
                            <span>Dashboard Guru</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (hasPermissions('menu_data_siswa_guru') || hasPermissions('menu_pembelajaran_guru') || hasPermissions('menu_perangkat_guru') || hasPermissions('menu_jadwal_guru') || hasPermissions('menu_input_nilai_guru') || hasPermissions('menu_profil_ptk_guru') || hasPermissions('kedisiplinan_add') || hasPermissions('menu_kedisiplinan') || hasPermissions('perangkat_pembelajaran_list') || hasPermissions('menu_gaji_saya') || logged('role') == 3 || in_array('tenaga administrasi sekolah', $user_roles_aside, true)): ?>
                    <li class="sidebar-menu-group-title">Portal Saya</li>
                <?php endif; ?>

                <?php if (hasPermissions('menu_profil_ptk_guru') || logged('role') == 3 || in_array('tenaga administrasi sekolah', $user_roles_aside, true)): ?>
                    <li class="menu-theme-green">
                        <a href="<?php echo url('profile') ?>">
                            <span class="menu-icon-box"><iconify-icon icon="icon-park-outline:user-business"></iconify-icon></span>
                            <span>Profil Saya</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (hasPermissions('menu_perangkat_guru')): ?>
                    <li class="dropdown menu-theme-blue">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:notebook-linear"></iconify-icon></span>
                            <span>Agenda &amp; Jurnal</span>
                            <?php echo sidebar_maintenance_badge('guru_agenda'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('guru/agenda') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Agenda Pembelajaran Saya
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('guru/rekap_absensi_agenda') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Rekap Absensi Agenda
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('jurnal_guru') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Jurnal KBM Guru
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('guru/pengaturan_agenda') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Pengaturan Agenda Mapel
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if (hasPermissions('menu_input_nilai_guru')): ?>
                    <li class="dropdown menu-theme-blue">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:clipboard-list-linear"></iconify-icon></span>
                            <span>Nilai Siswa</span>
                            <?php echo sidebar_maintenance_badge('guru_nilai'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('guru/nilai') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Input Nilai
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('guru/rapor_tengah_semester') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Kelengkapan Rapor PTS
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if (hasPermissions('menu_jadwal_guru')): ?>
                    <li class="menu-theme-yellow">
                        <a href="<?php echo url('guru/jadwal') ?>">
                            <span class="menu-icon-box"><iconify-icon icon="akar-icons:schedule"></iconify-icon></span>
                            <span>Jadwal Saya</span>
                            <?php echo sidebar_maintenance_badge('guru_jadwal'); ?>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (hasPermissions('menu_data_siswa_guru')): ?>
                    <li class="menu-theme-purple">
                        <a href="<?php echo url('guru/siswa') ?>">
                            <span class="menu-icon-box"><iconify-icon icon="solar:users-group-two-rounded-linear"></iconify-icon></span>
                            <span>Data Siswa</span>
                            <?php echo sidebar_maintenance_badge('guru_siswa'); ?>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (hasPermissions('perangkat_pembelajaran_list') || hasPermissions('menu_perangkat_guru')): ?>
                    <li class="menu-theme-purple">
                        <a href="<?php echo url('guru/perangkat') ?>">
                            <span class="menu-icon-box"><iconify-icon icon="solar:document-add-linear"></iconify-icon></span>
                            <span>Perangkat Pembelajaran</span>
                            <?php echo sidebar_maintenance_badge('perangkat_pembelajaran'); ?>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (!$is_admin_aside && (hasPermissions('menu_gaji_saya') || logged('role') == 3 || in_array('tenaga administrasi sekolah', $user_roles_aside, true))): ?>
                    <li class="dropdown menu-theme-green">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:wallet-money-bold"></iconify-icon></span>
                            <span>Penghasilan Saya</span>
                            <?php echo sidebar_maintenance_badge('guru_gaji'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('gaji_saya') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Laporan Realtime
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('gaji_saya/slip') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Slip Penghasilan Resmi
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <li class="menu-theme-darkblue">
                    <a href="<?php echo url('kedisiplinan/tambah') ?>" class="text-danger">
                        <span class="menu-icon-box"><iconify-icon icon="solar:shield-warning-bold"></iconify-icon></span>
                        <span class="text-danger fw-semibold">Laporkan Kenakalan</span>
                        <?php echo sidebar_maintenance_badge('kedisiplinan'); ?>
                    </a>
                </li>

                <?php if ($is_wali_kelas_aside): ?>
                    <li class="sidebar-menu-group-title">Menu Wali Kelas</li>
                    <li class="dropdown menu-theme-teal">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:diploma-verified-bold"></iconify-icon></span>
                            <span>Rapor Tengah Semester</span>
                            <?php echo sidebar_maintenance_badge('walikelas'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('guru/rapor_wali_kelas') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Data Rapor
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('guru/persentase_rapor_pts') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Persentase Pengisian Nilai
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

            <?php endif; ?>

                <!-- MENU KHUSUS KEPALA SEKOLAH -->
                <?php if (hasPermissions('menu_kepala_sekolah')): ?>
                    <li class="sidebar-menu-group-title">Menu Kepala Sekolah</li>
                    <li class="dropdown menu-theme-teal">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:square-academic-cap-2-bold-duotone"></iconify-icon></span>
                            <span>Kepala Sekolah</span>
                            <?php echo sidebar_maintenance_badge('kepala_sekolah'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <?php if (hasPermissions('menu_kepala_sekolah')): ?>
                                <li>
                                    <a href="<?php echo url('kepala_sekolah') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Dashboard Kepala Sekolah
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('kepala_sekolah_kontrol_guru')): ?>
                                <li>
                                    <a href="<?php echo url('kepala_sekolah/kontroling_guru') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Kontroling Guru
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('kepala_sekolah_kontrol_siswa')): ?>
                                <li>
                                    <a href="<?php echo url('kepala_sekolah/kontroling_siswa') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Kontroling Siswa
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('kepala_sekolah_grafik')): ?>
                                <li>
                                    <a href="<?php echo url('kepala_sekolah/grafik') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Grafik & Statistik
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 1. DASHBOARD ADMIN (ABU-ABU) -->
                <?php if ($is_admin_aside): ?>
                    <?php if (hasPermissions('menu_dashboard')): ?>
                        <li class="menu-theme-gray">
                            <a href="<?php echo url('') ?>">
                                <span class="menu-icon-box"><iconify-icon icon="solar:home-angle-2-linear"></iconify-icon></span>
                                <span>Dashboard Admin</span>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>

                <?php 
                // Tampilkan judul grup menu Tugas Tambahan jika user non-admin memiliki salah satu hak akses menu admin
                if (!$is_admin_aside) {
                    $has_tugas_tambahan = $has_kepanitiaan_ptk_aside ||
                                          hasPermissions('menu_data_ptk') || hasPermissions('menu_tugas_tambahan_ptk') || hasPermissions('menu_export_ptk') || hasPermissions('menu_edit_inline_ptk') || hasPermissions('menu_generate_niy') || hasPermissions('menu_sinkron_dapodik_gtk') || hasPermissions('menu_ptk_nonaktif') ||
                                          hasPermissions('menu_kesiswaan_data_siswa') || hasPermissions('menu_generate_nipd') || hasPermissions('menu_edit_inline_siswa') || hasPermissions('menu_export_siswa') || (hasPermissions('menu_calon_siswa') && is_daftar_ulang_aktif()) ||
                                          hasPermissions('menu_kedisiplinan') || hasPermissions('kedisiplinan_kategori') ||
                                          hasPermissions('pembelajaran_list') || hasPermissions('menu_jadwal_pelajaran') || hasPermissions('menu_perangkat_pembelajaran') || hasPermissions('menu_agenda_pembelajaran') || hasPermissions('menu_nilai_siswa') || hasPermissions('menu_ekstrakurikuler') || hasPermissions('menu_kokurikuler') || hasPermissions('menu_kepanitiaan') || hasPermissions('menu_kelas_jauh') || hasPermissions('menu_tahun_pelajaran') ||
                                          hasPermissions('menu_presensi') || hasPermissions('menu_penggajian') ||
                                          hasPermissions('menu_surat_menyurat') ||
                                          hasPermissions('menu_sarpras') || hasPermissions('menu_lembaga') ||
                                          hasPermissions('menu_alumni') || hasPermissions('menu_buku_induk_siswa') ||
                                          hasPermissions('menu_master_lembaga') || hasPermissions('menu_master_tingkat') || hasPermissions('menu_master_rombel') || hasPermissions('menu_master_mapel') || hasPermissions('menu_master_tugas_tambahan') || hasPermissions('lembaga_list') ||
                                          hasPermissions('menu_users') || hasPermissions('menu_roles') || hasPermissions('general_settings') || hasPermissions('activity_log_list');

                    if ($has_tugas_tambahan) {
                        echo '<li class="sidebar-menu-group-title">Menu Tugas Tambahan</li>';
                    }
                }
                ?>

                <!-- 2. KEPEGAWAIAN (PTK) (MERAH MARUN) -->
                <?php if (hasPermissions('menu_data_ptk') || hasPermissions('menu_tugas_tambahan_ptk') || hasPermissions('menu_export_ptk') || hasPermissions('menu_edit_inline_ptk') || hasPermissions('menu_generate_niy') || hasPermissions('menu_sinkron_dapodik_gtk') || hasPermissions('menu_ptk_nonaktif')): ?>
                    <li class="dropdown menu-theme-maroon">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="icon-park-outline:user-business"></iconify-icon></span>
                            <span>Kepegawaian (PTK)</span>
                            <?php echo sidebar_maintenance_badge('kepegawaian'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <?php if (hasPermissions('menu_data_ptk')): ?>
                                <li>
                                    <a href="<?php echo url('ptk/ptk') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Data PTK
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_tugas_tambahan_ptk')): ?>
                                <li>
                                    <a href="<?php echo url('tugas_tambahan_ptk') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Tugas Tambahan PTK
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_export_ptk')): ?>
                                <li>
                                    <a href="<?php echo url('export_ptk') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Export Data PTK
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_edit_inline_ptk')): ?>
                                <li>
                                    <a href="<?php echo url('edit_inline_ptk') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Sunting Masal PTK
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_generate_niy')): ?>
                                <li>
                                    <a href="<?php echo url('generate_niy') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Generate NIY
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_sinkron_dapodik_gtk')): ?>
                                <li>
                                    <a href="<?php echo url('sync_dapodik_ptk') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Singkron Dapodik GTK
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_ptk_nonaktif')): ?>
                                <li>
                                    <a href="<?php echo url('ptk/ptkNonaktif') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Data PTK Nonaktif
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 3. KESISWAAN (BIRU ASLI) -->
                <?php if (hasPermissions('menu_kesiswaan_data_siswa') || hasPermissions('menu_generate_nipd') || hasPermissions('menu_edit_inline_siswa') || hasPermissions('menu_export_siswa') || (hasPermissions('menu_calon_siswa') && is_daftar_ulang_aktif())): ?>
                    <li class="dropdown menu-theme-blue">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:users-group-two-rounded-linear"></iconify-icon></span>
                            <span>Kesiswaan</span>
                            <?php echo sidebar_maintenance_badge('kesiswaan'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <?php if (is_daftar_ulang_aktif()): ?>
                                <?php if (hasPermissions('menu_calon_siswa')): ?>
                                    <li>
                                        <a href="<?php echo url('calon_siswa') ?>">
                                            <i class="ri-circle-fill circle-icon"></i>
                                            Calon Siswa (Daftar Ulang)
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if (hasPermissions('menu_validasi_daftar_ulang')): ?>
                                    <li>
                                        <a href="<?php echo url('calon_siswa/validasi') ?>">
                                            <i class="ri-circle-fill circle-icon"></i>
                                            Validasi Daftar Ulang
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if (hasPermissions('menu_aktivasi_calon_siswa')): ?>
                                    <li>
                                        <a href="<?php echo url('calon_siswa/aktivasi') ?>">
                                            <i class="ri-circle-fill circle-icon"></i>
                                            Aktivasi Calon Siswa
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_kesiswaan_data_siswa')): ?>
                                <li>
                                    <a href="<?php echo url('siswa/all') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Data Siswa (Semua)
                                    </a>
                                </li>
                                <?php
                                $CI = &get_instance();
                                $CI->db->select('p.id_pembelajaran, l.nama_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan, t.nama_tingkat, t.tingkat_angka, r.nama_rombel');
                                $CI->db->from('pembelajaran p');
                                $CI->db->join('lembaga l', 'p.id_lembaga = l.id_lembaga');
                                $CI->db->join('master_tingkat_sekolah t', 'p.id_tingkat_sekolah = t.id_tingkat_sekolah');
                                $CI->db->join('rombel r', 'p.id_rombel = r.id_rombel');
                                $CI->db->join('pembelajaran_tahun_pelajaran tp', 'p.id_tahun_pelajaran = tp.id_tahun_pelajaran');
                                $CI->db->where('tp.status', 'Aktif');
                                $CI->db->where('p.status', 'Aktif');
                                $CI->db->order_by('l.nama_lembaga', 'ASC');
                                $CI->db->order_by('t.tingkat_angka', 'ASC');
                                $CI->db->order_by('r.nama_rombel', 'ASC');
                                $menu_pembelajaran_siswa = $CI->db->get()->result();

                                $menu_siswa_lembaga = [];
                                foreach ($menu_pembelajaran_siswa as $menu_row) {
                                    $nama_singkat = !empty($menu_row->nama_lembaga_singkat) 
                                        ? $menu_row->nama_lembaga_singkat 
                                        : (!empty($menu_row->bentuk_pendidikan) ? $menu_row->bentuk_pendidikan : $menu_row->nama_lembaga);
                                    $menu_siswa_lembaga[$nama_singkat][] = $menu_row;
                                }
                                ?>
                                <?php foreach ($menu_siswa_lembaga as $nama_lembaga_singkat => $menu_rows): ?>
                                    <li class="dropdown">
                                        <a href="javascript:void(0)">
                                            <i class="ri-circle-fill circle-icon"></i>
                                            <span>Data Siswa <?php echo html_escape($nama_lembaga_singkat) ?></span>
                                        </a>
                                        <ul class="sidebar-submenu">
                                            <?php foreach ($menu_rows as $menu_row): ?>
                                                <li>
                                                    <a href="<?php echo url('siswa/pembelajaran/' . $menu_row->id_pembelajaran) ?>">
                                                        <i class="ri-checkbox-blank-circle-line circle-icon"></i> <?php echo html_escape($menu_row->nama_tingkat . ' - ' . $menu_row->nama_rombel) ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_generate_nipd')): ?>
                                <li>
                                    <a href="<?php echo url('generate_nipd') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Generate Masal NIPD
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_edit_inline_siswa')): ?>
                                <li>
                                    <a href="<?php echo url('edit_inline_siswa') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Sunting Masal Siswa
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo url('input_rekam_medis') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Input Data Kesehatan
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_export_siswa')): ?>
                                <li>
                                    <a href="<?php echo url('export_siswa') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Export Siswa Masal
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_kesiswaan_data_siswa')): ?>
                                <li>
                                    <a href="<?php echo url('siswa/nonaktif') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Data Siswa Nonaktif
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_sinkron_dapodik')): ?>
                                <li>
                                    <a href="<?php echo url('sync_dapodik') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Singkron Dapodik SMP
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_verifikasi_dokumen_siswa')): ?>
                                <li>
                                    <a href="<?php echo url('siswa/verifikasiDokumen') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Cek Berkas Siswa
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 4. KEDISIPLINAN & BK (BIRU ASLI) -->
                <?php if (hasPermissions('menu_kedisiplinan') || hasPermissions('kedisiplinan_kategori')): ?>
                    <li class="dropdown menu-theme-blue">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:shield-warning-linear"></iconify-icon></span>
                            <span>Kedisiplinan &amp; BK</span>
                            <?php echo sidebar_maintenance_badge('kedisiplinan'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <?php if (hasPermissions('menu_kedisiplinan')): ?>
                                <li>
                                    <a href="<?php echo url('kedisiplinan') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Catatan Kedisiplinan
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('kedisiplinan_kategori') || hasPermissions('menu_kedisiplinan')): ?>
                                <li>
                                    <a href="<?php echo url('kedisiplinan/kategori') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Pengaturan Poin
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 5. PEMBELAJARAN (UNGU) -->
                <?php if (hasPermissions('pembelajaran_list') || hasPermissions('menu_jadwal_pelajaran') || hasPermissions('menu_perangkat_pembelajaran') || hasPermissions('menu_agenda_pembelajaran') || hasPermissions('menu_ekstrakurikuler') || hasPermissions('menu_kokurikuler') || hasPermissions('menu_kelas_jauh') || hasPermissions('menu_tahun_pelajaran')): ?>
                    <li class="dropdown menu-theme-purple">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:book-bookmark-linear"></iconify-icon></span>
                            <span>Pembelajaran</span>
                            <?php echo sidebar_maintenance_badge('pembelajaran'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <?php if (hasPermissions('pembelajaran_list')): ?>
                                <li>
                                    <a href="<?php echo url('pembelajaran') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Rombel
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_jadwal_pelajaran')): ?>
                                <li>
                                    <a href="<?php echo url('jadwal_pelajaran') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Jadwal Pelajaran
                                        <?php echo sidebar_maintenance_badge('guru_jadwal'); ?>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_perangkat_pembelajaran')): ?>
                                <li>
                                    <a href="<?php echo url('perangkat_pembelajaran') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Perangkat Pembelajaran
                                        <?php echo sidebar_maintenance_badge('perangkat_pembelajaran'); ?>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <!-- Sub-dropdown Agenda Guru -->
                            <?php if (hasPermissions('menu_agenda_pembelajaran')): ?>
                                <li class="dropdown">
                                    <a href="javascript:void(0)">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        <span>Agenda Guru</span>
                                        <?php echo sidebar_maintenance_badge('guru_agenda'); ?>
                                    </a>
                                    <ul class="sidebar-submenu">
                                        <li>
                                            <a href="<?php echo url('agenda_pembelajaran/semua') ?>">
                                                <i class="ri-checkbox-blank-circle-line circle-icon"></i> Semua Agenda
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?php echo url('agenda_pembelajaran/ptk') ?>">
                                                <i class="ri-checkbox-blank-circle-line circle-icon"></i> Agenda Per Guru
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?php echo url('agenda_pembelajaran') ?>">
                                                <i class="ri-checkbox-blank-circle-line circle-icon"></i> Agenda Per Rombel
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?php echo url('jurnal_guru') ?>">
                                                <i class="ri-checkbox-blank-circle-line circle-icon"></i> Jurnal KBM Guru
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_ekstrakurikuler')): ?>
                                <li>
                                    <a href="<?php echo url('ekstrakurikuler') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Ekstrakurikuler
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_kokurikuler')): ?>
                                <li>
                                    <a href="<?php echo url('kokurikuler') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Kokurikuler
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_kelas_jauh')): ?>
                                <li>
                                    <a href="<?php echo url('kelas_jauh') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Kelas Jauh (Menginduk)
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (hasPermissions('menu_tahun_pelajaran')): ?>
                                <li>
                                    <a href="<?php echo url('tahun_pelajaran') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Tahun Pelajaran
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php if (logged('role') == '1' || logged('role') == 'admin'): ?>
                                <li>
                                    <a href="<?php echo url('tutup_semester') ?>">
                                        <i class="ri-circle-fill circle-icon text-danger"></i>
                                        <span class="text-danger fw-semibold">Penutupan Semester</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 6. NILAI SISWA (UNGU) -->
                <?php if (hasPermissions('menu_nilai_siswa') || logged('role') == '1' || logged('role') == 'admin'): ?>
                    <li class="dropdown menu-theme-purple">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:clipboard-list-linear"></iconify-icon></span>
                            <span>Nilai Siswa</span>
                            <?php echo sidebar_maintenance_badge('nilai_siswa'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('nilai_siswa') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Daftar Nilai Siswa
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('nilai_siswa/rapor_tengah_semester') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Rapor Tengah Semester
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('nilai_siswa/persentase_rapor_pts') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Persentase Nilai PTS
                                </a>
                            </li>
                            <!-- Sub-dropdown Pengaturan Nilai & Rapor -->
                            <li class="dropdown">
                                <a href="javascript:void(0)">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    <span>Pengaturan</span>
                                </a>
                                <ul class="sidebar-submenu">
                                    <li>
                                        <a href="<?php echo url('nilai_siswa/setting_mapel_rapor_pts') ?>">
                                            <i class="ri-checkbox-blank-circle-line circle-icon"></i> Ceklis Mapel Rapor PTS
                                        </a>
                                    </li>
                                    <li>
                                        <a href="<?php echo url('nilai_siswa/setting/0') ?>">
                                            <i class="ri-checkbox-blank-circle-line circle-icon"></i> Persentase Nilai
                                        </a>
                                    </li>
                                    <li>
                                        <a href="<?php echo url('nilai_siswa/setting_ttd_stempel') ?>">
                                            <i class="ri-checkbox-blank-circle-line circle-icon"></i> Tanda Tangan & Stempel
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                                <a href="<?php echo url('nilai_siswa/nonaktif') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Arsip Nilai
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 6. KEPANITIAAN (UNGU) -->
                <?php if (hasPermissions('menu_kepanitiaan') || logged('role') == '1' || logged('role') == 'admin' || $has_kepanitiaan_ptk_aside): ?>
                    <li class="menu-theme-purple">
                        <a href="<?php echo url('kepanitiaan') ?>">
                            <span class="menu-icon-box"><iconify-icon icon="solar:users-group-two-rounded-linear"></iconify-icon></span>
                            <span>Kepanitiaan</span>
                            <?php echo sidebar_maintenance_badge('kepanitiaan'); ?>
                        </a>
                    </li>
                <?php endif; ?>

                <!-- 6. PRESENSI (ORANGE) -->
                <?php if (hasPermissions('menu_presensi')): ?>
                    <li class="dropdown menu-theme-orange">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:user-speak-linear"></iconify-icon></span>
                            <span>Presensi</span>
                            <?php echo sidebar_maintenance_badge('presensi'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('presensi/guru') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Presensi PTK
                                    <?php echo sidebar_maintenance_badge('absensi_guru'); ?>
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('presensi/piket') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Presensi Piket
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('presensi/literasi_dhuha') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Presensi Literasi Dhuha
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('presensi/literasi_dzuhur') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Presensi Literasi Dzuhur
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('presensi/siswa') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Presensi Siswa
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 7. PERSURATAN (ORANGE) -->
                <?php if (hasPermissions('menu_surat_menyurat')): ?>
                    <li class="dropdown menu-theme-orange">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:letter-linear"></iconify-icon></span>
                            <span>Persuratan</span>
                            <?php echo sidebar_maintenance_badge('persuratan'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('surat/buat') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Buat Surat
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('surat/keluar') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Surat Keluar
                                    <?php echo sidebar_maintenance_badge('surat_keluar'); ?>
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('surat/masuk') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Surat Masuk
                                    <?php echo sidebar_maintenance_badge('surat_masuk'); ?>
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('surat/kode') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Kode Surat
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('surat/template') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Template Surat
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('surat/kop') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Kop Surat
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('surat/dasar_hukum') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Dasar Hukum SK
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 8. PENCETAKAN (ORANGE) -->
                <?php if ($is_admin_aside): ?>
                    <?php if (hasPermissions('menu_pencetakan') || hasPermissions('pencetakan_absensi')): ?>
                        <li class="dropdown menu-theme-orange">
                            <a href="javascript:void(0)">
                                <span class="menu-icon-box"><iconify-icon icon="solar:printer-linear"></iconify-icon></span>
                                <span>Pencetakan</span>
                                <?php echo sidebar_maintenance_badge('pencetakan'); ?>
                            </a>
                            <ul class="sidebar-submenu">
                                <li>
                                    <a href="<?php echo url('pencetakan/absensi') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Cetak Format Absensi
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- PENGGAJIAN GURU & PEGAWAI (HIJAU EMERALD) -->
                <?php if (hasPermissions('menu_penggajian')): ?>
                    <li class="dropdown menu-theme-green">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:wallet-money-bold"></iconify-icon></span>
                            <span>Penggajian Guru & TAS</span>
                            <?php echo sidebar_maintenance_badge('penggajian'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <?php if (hasPermissions('penggajian_list')): ?>
                                <li>
                                    <a href="<?php echo url('penggajian') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Dashboard & Periode Gaji
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('penggajian_ceklis')): ?>
                                <li>
                                    <a href="<?php echo url('penggajian/ceklis_harian') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Ceklis Harian KBM
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('penggajian_transport_piket_literasi') || hasPermissions('penggajian_ceklis')): ?>
                                <li>
                                    <a href="<?php echo url('penggajian/transport_piket_literasi') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Transport, Piket & Literasi
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('penggajian_template')): ?>
                                <li>
                                    <a href="<?php echo url('penggajian/template_ptk') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Template Tunjangan PTK & TAS
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('penggajian_pengaturan')): ?>
                                <li>
                                    <a href="<?php echo url('penggajian/pengaturan') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Pengaturan Tarif & Master
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($is_admin_aside): ?>
                    <!-- 9. KEPESANTRENAN (TEAL / HIJAU TOSCA) -->
                    <?php
                    $rombel_ponpes_nav = [];
                    if ($CI->db->table_exists('pesantren_rombel')) {
                        $active_ta_nav = $CI->db->get_where('pembelajaran_tahun_pelajaran', ['status' => 'Aktif'])->row();
                        $CI->db->where('status', 'Aktif');
                        if ($active_ta_nav) {
                            $CI->db->where('id_tahun_pelajaran', $active_ta_nav->id_tahun_pelajaran);
                        }
                        $CI->db->order_by('nama_rombel', 'ASC');
                        $rombel_ponpes_nav = $CI->db->get('pesantren_rombel')->result();
                    }
                    ?>
                    <li class="dropdown menu-theme-teal">
                    <a href="javascript:void(0)">
                        <span class="menu-icon-box"><iconify-icon icon="solar:square-academic-cap-2-bold-duotone"></iconify-icon></span>
                        <span>Kepesantrenan</span>
                        <?php echo sidebar_maintenance_badge('kepesantrenan'); ?>
                    </a>
                    <ul class="sidebar-submenu">
                        <!-- Sub Menu 1: Rombel (Daftar Nama Rombel Ponpes Aktif) -->
                        <li class="dropdown">
                            <a href="javascript:void(0)">
                                <i class="ri-circle-fill circle-icon"></i>
                                <span>Rombel</span>
                            </a>
                            <ul class="sidebar-submenu">
                                <?php if (!empty($rombel_ponpes_nav)): ?>
                                    <?php foreach ($rombel_ponpes_nav as $rp): ?>
                                        <li>
                                            <a href="<?php echo url('kepesantrenan/rombel_siswa/' . $rp->id_pesantren_rombel); ?>">
                                                <i class="ri-checkbox-blank-circle-line circle-icon"></i> <?php echo html_escape($rp->nama_rombel); ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li>
                                        <a href="<?php echo url('kepesantrenan/tambah'); ?>" class="text-secondary-light">
                                            <i class="ri-checkbox-blank-circle-line circle-icon"></i> <em>+ Buat Rombel</em>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </li>

                        <!-- Sub Menu 2: Penutupan Semester Ponpes -->
                        <li>
                            <a href="<?php echo url('kepesantrenan/penutupan_semester'); ?>">
                                <i class="ri-circle-fill circle-icon text-danger"></i>
                                <span class="text-danger fw-semibold">Penutupan Semester Ponpes</span>
                            </a>
                        </li>

                        <!-- Sub Menu 3: Setting Rombel -->
                        <li>
                            <a href="<?php echo url('kepesantrenan/setting_rombel'); ?>">
                                <i class="ri-circle-fill circle-icon"></i>
                                <span>Setting Rombel</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <!-- 10. SARPRAS (TOSCA) -->
                <?php if (hasPermissions('menu_sarpras') || hasPermissions('menu_lembaga')): ?>
                    <li class="dropdown menu-theme-tosca">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:buildings-2-linear"></iconify-icon></span>
                            <span>Sarpras</span>
                            <?php echo sidebar_maintenance_badge('sarpras'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('sarpras/tanah') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Sarpras - Tanah
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('sarpras/bangunan') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Sarpras - Bangunan / Gedung
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('sarpras/ruangan') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Sarpras - Ruangan
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('sarpras/alat') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Sarpras - Alat &amp; Buku
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 11. ALUMNI (TOSCA) -->
                <?php if (hasPermissions('menu_alumni') || hasPermissions('menu_buku_induk_siswa')): ?>
                    <li class="dropdown menu-theme-tosca">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:archive-linear"></iconify-icon></span>
                            <span>Alumni</span>
                            <?php echo sidebar_maintenance_badge('alumni'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('alumni') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Data Alumni
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo url('buku_induk_siswa') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Buku Induk Siswa
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 12. MASTER DATA (TOSCA) -->
                <?php if (hasPermissions('menu_master_lembaga') || hasPermissions('menu_master_tingkat') || hasPermissions('menu_master_rombel') || hasPermissions('menu_master_mapel') || hasPermissions('menu_master_tugas_tambahan') || hasPermissions('menu_lembaga') || hasPermissions('lembaga_list')): ?>
                    <li class="dropdown menu-theme-tosca">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="material-symbols:database"></iconify-icon></span>
                            <span>Master Data</span>
                            <?php echo sidebar_maintenance_badge('master_data'); ?>
                        </a>
                        <ul class="sidebar-submenu">
                            <?php if (hasPermissions('menu_master_lembaga') || hasPermissions('menu_lembaga') || hasPermissions('lembaga_list')): ?>
                                <li>
                                    <a href="<?php echo url('lembaga') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Master Lembaga
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_master_tingkat')): ?>
                                <li>
                                    <a href="<?php echo url('master/tingkatSekolah') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Master Tingkat
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_master_rombel')): ?>
                                <li>
                                    <a href="<?php echo url('master/rombel') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Master Rombel
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_master_mapel')): ?>
                                <li>
                                    <a href="<?php echo url('master/mapel') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Master Mata Pelajaran
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo url('master/capaianPembelajaran') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Master Capaian Pembelajaran (CP)
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (hasPermissions('menu_master_tugas_tambahan')): ?>
                                <li>
                                    <a href="<?php echo url('master_tugas_tambahan') ?>">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        Master Tugas Tambahan
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- 12. PENGATURAN & AKUN (ABU-ABU) -->
                <?php if (hasPermissions('menu_users') || hasPermissions('menu_roles') || hasPermissions('general_settings') || hasPermissions('activity_log_list') || logged('role') == 1): ?>
                    <li class="dropdown menu-theme-gray">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:settings-linear"></iconify-icon></span>
                            <span>Pengaturan &amp; Akun</span>
                        </a>
                        <ul class="sidebar-submenu">
                            <!-- Sub-dropdown Akun -->
                            <?php if (hasPermissions('menu_users') || hasPermissions('menu_roles')): ?>
                                <li class="dropdown">
                                    <a href="javascript:void(0)">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        <span>Akun</span>
                                    </a>
                                    <ul class="sidebar-submenu">
                                        <?php if (hasPermissions('menu_users')): ?>
                                            <li>
                                                <a href="<?php echo url('users') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> Akun (Semua)
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?php echo url('users/add') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> Tambah Akun
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <?php if (hasPermissions('menu_roles')): ?>
                                            <li>
                                                <a href="<?php echo url('roles') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> Roles (Peran)
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?php echo url('permissions') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> Permission
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </li>
                            <?php endif; ?>

                            <!-- Sub-dropdown Pengaturan Aplikasi -->
                            <?php if (hasPermissions('general_settings') || hasPermissions('activity_log_list') || hasPermissions('menu_presensi') || logged('role') == 1): ?>
                                <li class="dropdown">
                                    <a href="javascript:void(0)">
                                        <i class="ri-circle-fill circle-icon"></i>
                                        <span>Pengaturan Aplikasi</span>
                                    </a>
                                    <ul class="sidebar-submenu">
                                        <?php if (hasPermissions('general_settings') || hasPermissions('company_settings')): ?>
                                            <li>
                                                <a href="<?php echo url('settings/general') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> Pengaturan Sistem
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <?php if (hasPermissions('menu_presensi')): ?>
                                            <li>
                                                <a href="<?php echo url('presensi/user_fingerprint') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> User Mesin &amp; Fingerprint
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <?php if (hasPermissions('activity_log_list') || logged('role') == 1): ?>
                                            <li>
                                                <a href="<?php echo url('activity_logs') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> Log Aktivitas
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <li>
                                            <a href="<?php echo url('update_log') ?>">
                                                <i class="ri-checkbox-blank-circle-line circle-icon"></i> Log Update
                                            </a>
                                        </li>
                                        <?php if (hasPermissions('backup_db') || logged('role') == 1): ?>
                                            <li>
                                                <a href="<?php echo url('backup') ?>">
                                                    <i class="ri-checkbox-blank-circle-line circle-icon"></i> Backup &amp; Restore
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <li class="sidebar-menu-group-title">Menu Aplikasi</li>

                <?php if (!$is_admin_aside && (hasPermissions('menu_pencetakan') || hasPermissions('pencetakan_absensi'))): ?>
                    <li class="dropdown menu-theme-orange">
                        <a href="javascript:void(0)">
                            <span class="menu-icon-box"><iconify-icon icon="solar:printer-linear"></iconify-icon></span>
                            <span>Pencetakan</span>
                        </a>
                        <ul class="sidebar-submenu">
                            <li>
                                <a href="<?php echo url('pencetakan/absensi') ?>">
                                    <i class="ri-circle-fill circle-icon"></i>
                                    Cetak Format Absensi
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <li class="menu-theme-gray">
                    <a href="<?php echo url('update_log') ?>">
                        <span class="menu-icon-box"><iconify-icon icon="solar:history-linear"></iconify-icon></span>
                        <span>Update Log</span>
                    </a>
                </li>

                <!-- 13. DOWNLOAD SCANNER BRIDGE (PALING BAWAH SEBELUM LOGOUT) -->
                <li class="menu-theme-gray">
                    <a href="<?php echo $url->assets ?>downloads/MKDC_Scanner_Bridge_Setup.exe" download class="d-flex align-items-center gap-2">
                        <span class="menu-icon-box"><iconify-icon icon="lucide:download"></iconify-icon></span>
                        <span>Download Scanner Bridge</span>
                    </a>
                </li>

                <?php if ($is_admin_aside): ?>
                <!-- 14. DOWNLOAD FINGERPRINT BRIDGE (KHUSUS ADMIN) -->
                <li class="menu-theme-gray">
                    <a href="<?php echo $url->assets ?>downloads/MKDC_Fingerprint_Bridge_Setup.exe" download class="d-flex align-items-center gap-2">
                        <span class="menu-icon-box"><iconify-icon icon="lucide:fingerprint"></iconify-icon></span>
                        <span>Download Fingerprint Bridge</span>
                    </a>
                </li>
                <?php endif; ?>

                <li class="menu-theme-gray">
                    <a href="<?php echo url('logout') ?>" class="text-danger">
                        <span class="menu-icon-box"><iconify-icon icon="solar:logout-2-linear" class="text-danger"></iconify-icon></span>
                        <span class="text-danger fw-semibold">Logout</span>
                    </a>
                </li>
        </ul>
    </div>
</aside>

<style>
    /* ========================================================= */
    /* 1. Multi-Level Sidebar Dropdown Reset & Display Logic     */
    /* ========================================================= */
    .sidebar-menu li.dropdown > .sidebar-submenu {
        display: none;
    }
    .sidebar-menu li.dropdown.open > .sidebar-submenu,
    .sidebar-menu li.dropdown.dropdown-open > .sidebar-submenu {
        display: block !important;
    }
    .sidebar-menu li.dropdown:not(.open):not(.dropdown-open) > .sidebar-submenu {
        display: none !important;
    }

    /* Submenu Layout */
    .sidebar-menu .sidebar-submenu {
        padding-inline-start: 14px !important;
        margin-top: 2px;
        margin-bottom: 4px;
    }
    .sidebar-menu .sidebar-submenu li a {
        font-size: 13.5px !important;
        padding: 6px 10px !important;
        border-radius: 6px;
    }

    /* Submenu Level 2 */
    .sidebar-menu .sidebar-submenu li.dropdown > a {
        font-weight: 500;
    }
    .sidebar-menu .sidebar-submenu .sidebar-submenu {
        padding-inline-start: 16px !important;
        border-inline-start: 2px dashed rgba(100, 116, 139, 0.25);
        margin-inline-start: 14px;
        margin-top: 2px;
        margin-bottom: 4px;
    }
    .sidebar-menu .sidebar-submenu .sidebar-submenu li a {
        font-size: 13px !important;
        padding: 5px 8px !important;
    }

    /* ========================================================= */
    /* 2. Color-Coded Theme Styling Sesuai Permintaan            */
    /* ========================================================= */
    .sidebar-menu li > a {
        position: relative;
        transition: all 0.2s ease;
    }

    /* Icon Box Wrapper */
    .sidebar-menu .menu-icon-box {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        margin-inline-end: 10px;
        font-size: 18px;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    /* THEME 1: BLUE (Dashboard) */
    .menu-theme-blue .menu-icon-box { background-color: rgba(37, 99, 235, 0.12); color: #2563eb; }
    .menu-theme-blue:hover > a, .menu-theme-blue.open > a, .menu-theme-blue > a.active-page { background: linear-gradient(90deg, rgba(37, 99, 235, 0.14) 0%, transparent 100%) !important; color: #2563eb !important; border-inline-start: 3px solid #2563eb; }
    .menu-theme-blue .sidebar-submenu { border-inline-start: 2px dashed rgba(37, 99, 235, 0.35); }
    .menu-theme-blue .circle-icon { color: #2563eb !important; }

    /* THEME KUNING (Jadwal Saya) */
    .menu-theme-yellow .menu-icon-box { background-color: rgba(202, 138, 4, 0.15); color: #ca8a04; }
    .menu-theme-yellow:hover > a, .menu-theme-yellow.open > a, .menu-theme-yellow > a.active-page { background: linear-gradient(90deg, rgba(202, 138, 4, 0.15) 0%, transparent 100%) !important; color: #ca8a04 !important; border-inline-start: 3px solid #ca8a04; }
    .menu-theme-yellow .sidebar-submenu { border-inline-start: 2px dashed rgba(202, 138, 4, 0.35); }
    .menu-theme-yellow .circle-icon { color: #ca8a04 !important; }

    /* THEME BIRU TUA (Kesiswaan, Kedisiplinan & BK) */
    .menu-theme-darkblue .menu-icon-box, .menu-theme-navy .menu-icon-box { background-color: rgba(30, 58, 138, 0.15); color: #1e3a8a; }
    .menu-theme-darkblue:hover > a, .menu-theme-darkblue.open > a, .menu-theme-darkblue > a.active-page,
    .menu-theme-navy:hover > a, .menu-theme-navy.open > a, .menu-theme-navy > a.active-page { background: linear-gradient(90deg, rgba(30, 58, 138, 0.15) 0%, transparent 100%) !important; color: #1e3a8a !important; border-inline-start: 3px solid #1e3a8a; }
    .menu-theme-darkblue .sidebar-submenu, .menu-theme-navy .sidebar-submenu { border-inline-start: 2px dashed rgba(30, 58, 138, 0.35); }
    .menu-theme-darkblue .circle-icon, .menu-theme-navy .circle-icon { color: #1e3a8a !important; }

    /* THEME MERAH MARUN (Kepegawaian / PTK) */
    .menu-theme-maroon .menu-icon-box { background-color: rgba(136, 19, 55, 0.15); color: #881337; }
    .menu-theme-maroon:hover > a, .menu-theme-maroon.open > a, .menu-theme-maroon > a.active-page { background: linear-gradient(90deg, rgba(136, 19, 55, 0.15) 0%, transparent 100%) !important; color: #881337 !important; border-inline-start: 3px solid #881337; }
    .menu-theme-maroon .sidebar-submenu { border-inline-start: 2px dashed rgba(136, 19, 55, 0.35); }
    .menu-theme-maroon .circle-icon { color: #881337 !important; }

    /* THEME HIJAU (PTK Lama) */
    .menu-theme-green .menu-icon-box { background-color: rgba(16, 185, 129, 0.15); color: #059669; }
    .menu-theme-green:hover > a, .menu-theme-green.open > a, .menu-theme-green > a.active-page { background: linear-gradient(90deg, rgba(16, 185, 129, 0.15) 0%, transparent 100%) !important; color: #059669 !important; border-inline-start: 3px solid #059669; }
    .menu-theme-green .sidebar-submenu { border-inline-start: 2px dashed rgba(16, 185, 129, 0.35); }
    .menu-theme-green .circle-icon { color: #059669 !important; }

    /* THEME TEAL / EMERALD (Kepesantrenan) */
    .menu-theme-teal .menu-icon-box { background-color: rgba(13, 148, 136, 0.15); color: #0d9488; }
    .menu-theme-teal:hover > a, .menu-theme-teal.open > a, .menu-theme-teal > a.active-page { background: linear-gradient(90deg, rgba(13, 148, 136, 0.15) 0%, transparent 100%) !important; color: #0f766e !important; border-inline-start: 3px solid #0d9488; }
    .menu-theme-teal .sidebar-submenu { border-inline-start: 2px dashed rgba(13, 148, 136, 0.35); }
    .menu-theme-teal .circle-icon { color: #0d9488 !important; }

    /* THEME UNGU (Pembelajaran) */
    .menu-theme-purple .menu-icon-box { background-color: rgba(139, 92, 246, 0.15); color: #7c3aed; }
    .menu-theme-purple:hover > a, .menu-theme-purple.open > a, .menu-theme-purple > a.active-page { background: linear-gradient(90deg, rgba(139, 92, 246, 0.15) 0%, transparent 100%) !important; color: #7c3aed !important; border-inline-start: 3px solid #7c3aed; }
    .menu-theme-purple .sidebar-submenu { border-inline-start: 2px dashed rgba(139, 92, 246, 0.35); }
    .menu-theme-purple .circle-icon { color: #7c3aed !important; }

    /* THEME ORANGE (Presensi, Persuratan, Pencetakan) */
    .menu-theme-orange .menu-icon-box { background-color: rgba(249, 115, 22, 0.15); color: #ea580c; }
    .menu-theme-orange:hover > a, .menu-theme-orange.open > a, .menu-theme-orange > a.active-page { background: linear-gradient(90deg, rgba(249, 115, 22, 0.15) 0%, transparent 100%) !important; color: #ea580c !important; border-inline-start: 3px solid #ea580c; }
    .menu-theme-orange .sidebar-submenu { border-inline-start: 2px dashed rgba(249, 115, 22, 0.35); }
    .menu-theme-orange .circle-icon { color: #ea580c !important; }

    /* THEME TOSCA (Kelembagaan, Alumni, Master Data) */
    .menu-theme-tosca .menu-icon-box { background-color: rgba(8, 145, 178, 0.15); color: #0891b2; }
    .menu-theme-tosca:hover > a, .menu-theme-tosca.open > a, .menu-theme-tosca > a.active-page { background: linear-gradient(90deg, rgba(8, 145, 178, 0.15) 0%, transparent 100%) !important; color: #0891b2 !important; border-inline-start: 3px solid #0891b2; }
    .menu-theme-tosca .sidebar-submenu { border-inline-start: 2px dashed rgba(8, 145, 178, 0.35); }
    .menu-theme-tosca .circle-icon { color: #0891b2 !important; }

    /* THEME ABU-ABU (Pengaturan & Akun, Download Scanner Bridge) */
    .menu-theme-gray .menu-icon-box { background-color: rgba(100, 116, 139, 0.15); color: #475569; }
    .menu-theme-gray:hover > a, .menu-theme-gray.open > a, .menu-theme-gray > a.active-page { background: linear-gradient(90deg, rgba(100, 116, 139, 0.15) 0%, transparent 100%) !important; color: #334155 !important; border-inline-start: 3px solid #475569; }
    .menu-theme-gray .sidebar-submenu { border-inline-start: 2px dashed rgba(100, 116, 139, 0.35); }
    .menu-theme-gray .circle-icon { color: #64748b !important; }

    /* Dark Mode Accent Adjustments */
    html[data-theme="dark"] .sidebar-menu .menu-icon-box {
        filter: brightness(1.25);
    }
    html[data-theme="dark"] .sidebar-menu li > a:hover {
        background-color: rgba(255, 255, 255, 0.04) !important;
    }
</style>

<script>
    (function() {
        function initSidebarMultiLevel() {
            if (typeof jQuery === 'undefined') {
                setTimeout(initSidebarMultiLevel, 50);
                return;
            }

            var $ = jQuery;

            // Bersihkan listener lama
            $(document).off('click', '.sidebar-menu li.dropdown > a');
            $(document).off('click', '.sidebar-menu .dropdown');

            $(document).on('click', '.sidebar-menu li.dropdown > a', function(e) {
                var $link = $(this);
                var $parentLi = $link.parent('li.dropdown');
                var $submenu = $parentLi.children('.sidebar-submenu');

                if ($submenu.length > 0) {
                    e.preventDefault();
                    e.stopPropagation();

                    var isCurrentlyOpen = $parentLi.hasClass('open') || $parentLi.hasClass('dropdown-open');

                    // Tutup saudara (siblings) yang berada di level yang sama saja
                    var $siblings = $parentLi.siblings('li.dropdown');
                    $siblings.removeClass('open dropdown-open');
                    $siblings.children('.sidebar-submenu').slideUp(150);

                    if (isCurrentlyOpen) {
                        $parentLi.removeClass('open dropdown-open');
                        $submenu.slideUp(150);
                        $submenu.find('li.dropdown').removeClass('open dropdown-open');
                        $submenu.find('.sidebar-submenu').slideUp(150);
                    } else {
                        $parentLi.addClass('open dropdown-open');
                        $submenu.slideDown(150);
                    }
                }
            });

            // Auto scroll & auto expand menu aktif
            setTimeout(function() {
                var $active = $('.sidebar-menu .active-page, .sidebar-menu .active').last();
                if ($active.length) {
                    $active.parents('li.dropdown').addClass('open dropdown-open');
                    $active.parents('.sidebar-submenu').show();

                    $active[0].scrollIntoView({
                        behavior: 'auto',
                        block: 'center'
                    });
                }
            }, 250);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initSidebarMultiLevel);
        } else {
            initSidebarMultiLevel();
        }
    })();
</script>