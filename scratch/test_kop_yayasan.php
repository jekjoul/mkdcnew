<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

// 1. Kop Yayasan
$stmt = $pdo->query("SELECT * FROM surat_kop WHERE (nama_kop LIKE '%yayasan%' OR naungan LIKE '%yayasan%' OR nama_lembaga LIKE '%yayasan%') AND status = 'Aktif' LIMIT 1");
$kop = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$kop) {
    $stmt = $pdo->query("SELECT * FROM surat_kop WHERE (nama_kop LIKE '%yayasan%' OR naungan LIKE '%yayasan%' OR nama_lembaga LIKE '%yayasan%') LIMIT 1");
    $kop = $stmt->fetch(PDO::FETCH_ASSOC);
}
echo "KOP YAYASAN DITEMUKAN:\n";
print_r($kop);

// 2. Kota Lembaga Yayasan
$stmt = $pdo->query("SELECT * FROM lembaga WHERE jenis_lembaga = 'Yayasan' OR nama_lembaga LIKE '%yayasan%' LIMIT 1");
$lembaga = $stmt->fetch(PDO::FETCH_ASSOC);
echo "\nLEMBAGA YAYASAN DITEMUKAN:\n";
print_r($lembaga);

function format_kota_lembaga($kabupaten, $alamat_kop = '') {
    if (!empty($kabupaten)) {
        $kab_clean = trim($kabupaten);
        if (stripos($kab_clean, 'KAB.') === 0) {
            return 'Kab. ' . ucwords(strtolower(trim(substr($kab_clean, 4))));
        } elseif (stripos($kab_clean, 'KABUPATEN') === 0) {
            return 'Kab. ' . ucwords(strtolower(trim(substr($kab_clean, 9))));
        } elseif (stripos($kab_clean, 'KOTA') === 0) {
            return 'Kota ' . ucwords(strtolower(trim(substr($kab_clean, 4))));
        } else {
            return 'Kab. ' . ucwords(strtolower($kab_clean));
        }
    }
    
    if (!empty($alamat_kop)) {
        if (preg_match('/(?:Kabupaten|Kab\.)\s+([A-Za-z\s]+?)(?:Provinsi|Prov\.|\d{5}|$)/i', $alamat_kop, $matches)) {
            return 'Kab. ' . ucwords(strtolower(trim($matches[1])));
        }
    }
    
    return 'Kab. Ciamis';
}

echo "\nHASIL FORMAT KOTA:\n";
echo format_kota_lembaga($lembaga['kabupaten'], $kop['alamat']) . "\n";
