<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

$stmt = $pdo->query("SELECT id_kop_surat, nama_kop, logo, logo_kanan FROM surat_kop");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "Kop {$r['id_kop_surat']} ({$r['nama_kop']}):\n";
    echo "  Logo: {$r['logo']} => " . (file_exists(__DIR__ . '/../uploads/kop_logo/' . $r['logo']) ? 'ADA' : 'TIDAK ADA') . "\n";
    if (!empty($r['logo_kanan'])) {
        echo "  Logo Kanan: {$r['logo_kanan']} => " . (file_exists(__DIR__ . '/../uploads/kop_logo/' . $r['logo_kanan']) ? 'ADA' : 'TIDAK ADA') . "\n";
    }
}
