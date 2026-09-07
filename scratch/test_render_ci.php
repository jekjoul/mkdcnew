<?php
// Bootstrap CI
ob_start();
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require_once __DIR__ . '/../index.php';
$output_boot = ob_get_clean();

$CI = &get_instance();
$CI->load->model('Gaji_model', 'gaji_model');
$kop = $CI->gaji_model->get_kop_yayasan();
$kota = $CI->gaji_model->get_kota_yayasan();

echo "KOP HASIL GET_KOP_YAYASAN:\n";
echo "  Nama Lembaga: " . ($kop ? $kop->nama_lembaga : 'null') . "\n";
echo "  Naungan     : " . ($kop ? $kop->naungan : 'null') . "\n";
echo "  Logo        : " . ($kop ? $kop->logo : 'null') . "\n";
echo "  Alamat      : " . ($kop ? $kop->alamat : 'null') . "\n";
echo "KOTA HASIL GET_KOTA_YAYASAN:\n";
echo "  Kota        : " . $kota . "\n";

// Render view test
$slip = $CI->gaji_model->get_slip_by_id(24);
if ($slip) {
    $data = [
        'slip'         => $slip,
        'kop'          => $kop,
        'kota_lembaga' => $kota,
        'terbilang'    => $CI->gaji_model->terbilang($slip->gaji_bersih) . ' Rupiah'
    ];
    $html = $CI->load->view('penggajian/slip_cetak', $data, true);
    echo "\nRENDER VIEW TEST:\n";
    echo "  HTML Length : " . strlen($html) . " bytes\n";
    echo "  Ada Yayasan : " . (strpos($html, 'MIFTAHUL KHOER EL-ISTOHARY') !== false ? 'YA' : 'TIDAK') . "\n";
    echo "  Ada Kota    : " . (strpos($html, 'Kab. Ciamis, ') !== false ? 'YA' : 'TIDAK') . "\n";
}
