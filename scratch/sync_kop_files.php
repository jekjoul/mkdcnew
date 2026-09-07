<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

$stmt = $pdo->query("SELECT id_kop_surat, logo, logo_kanan FROM surat_kop");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $id = $r['id_kop_surat'];
    if ($r['logo']) {
        $pattern = __DIR__ . '/../uploads/kop_logo/kop-logo-' . $id . '-*.png';
        $matches = glob($pattern);
        if (!empty($matches) && !file_exists(__DIR__ . '/../uploads/kop_logo/' . $r['logo'])) {
            copy($matches[0], __DIR__ . '/../uploads/kop_logo/' . $r['logo']);
            echo 'Copied ' . basename($matches[0]) . ' to ' . $r['logo'] . PHP_EOL;
        }
    }
    if ($r['logo_kanan']) {
        $pattern = __DIR__ . '/../uploads/kop_logo/kop-logo-kanan-' . $id . '-*.png';
        $matches = glob($pattern);
        if (!empty($matches) && !file_exists(__DIR__ . '/../uploads/kop_logo/' . $r['logo_kanan'])) {
            copy($matches[0], __DIR__ . '/../uploads/kop_logo/' . $r['logo_kanan']);
            echo 'Copied ' . basename($matches[0]) . ' to ' . $r['logo_kanan'] . PHP_EOL;
        }
    }
}
echo "DONE\n";
