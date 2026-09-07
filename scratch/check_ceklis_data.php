<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

$stmt = $pdo->query("SELECT c.*, p.id_lembaga, l.nama_lembaga_singkat 
                     FROM gaji_ceklis_harian_kbm c 
                     JOIN pembelajaran p ON p.id_pembelajaran = c.id_pembelajaran 
                     JOIN lembaga l ON l.id_lembaga = p.id_lembaga 
                     LIMIT 10");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
