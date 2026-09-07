<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

$sql = "
    SELECT ptk.nama_ptk, l.nama_lembaga_singkat, COUNT(j.id_jadwal) as total_jadwal
    FROM jadwal_pelajaran_item j
    JOIN pembelajaran p ON p.id_pembelajaran = j.id_pembelajaran
    JOIN lembaga l ON l.id_lembaga = p.id_lembaga
    JOIN mapel m ON m.id_mapel = j.id_mapel
    JOIN ptk ON ptk.id_ptk = p.id_ptk_wali OR ptk.id_ptk = 1 -- sample
    GROUP BY ptk.nama_ptk, l.nama_lembaga_singkat
    LIMIT 10
";
// Cek jadwal per lembaga
$sql2 = "
    SELECT l.nama_lembaga_singkat, COUNT(j.id_jadwal) as total_slot
    FROM jadwal_pelajaran_item j
    JOIN pembelajaran p ON p.id_pembelajaran = j.id_pembelajaran
    JOIN lembaga l ON l.id_lembaga = p.id_lembaga
    GROUP BY l.nama_lembaga_singkat
";
$stmt = $pdo->query($sql2);
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
