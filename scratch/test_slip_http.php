<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

$stmt = $pdo->query("SELECT id_slip FROM gaji_slip ORDER BY id_slip DESC LIMIT 1");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    echo "Tidak ada slip gaji untuk dites.\n";
    exit;
}

$id_slip = $row['id_slip'];
echo "Testing ID Slip: $id_slip\n";

// Load CI via command line or curl / file_get_contents
$url = "http://127.0.0.1/mkdc_new_draft/penggajian/slip_cetak/" . $id_slip;
$ctx = stream_context_create([
    'http' => [
        'timeout' => 5,
        'ignore_errors' => true
    ]
]);
$html = @file_get_contents($url, false, $ctx);
if ($html !== false) {
    echo "Response length: " . strlen($html) . " bytes\n";
    if (strpos($html, 'MIFTAHUL KHOER EL-ISTOHARY') !== false) {
        echo "✓ Kop Yayasan (MIFTAHUL KHOER EL-ISTOHARY) ditemukan!\n";
    } else {
        echo "✗ Kop Yayasan TIDAK ditemukan dalam HTML.\n";
    }

    if (strpos($html, 'Kab. Ciamis') !== false) {
        echo "✓ Kota tanda tangan (Kab. Ciamis) ditemukan!\n";
    } else {
        echo "✗ Kota tanda tangan (Kab. Ciamis) TIDAK ditemukan dalam HTML.\n";
    }
} else {
    echo "Gagal fetch URL: $url (mungkin server belum jalan di port 8080)\n";
}
