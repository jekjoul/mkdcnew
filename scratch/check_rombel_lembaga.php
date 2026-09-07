<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

echo "=== PEMBELAJARAN & LEMBAGA ===\n";
$stmt = $pdo->query("SELECT p.id_pembelajaran, p.id_lembaga, l.nama_lembaga_singkat, l.bentuk_pendidikan, r.id_rombel, r.nama_rombel 
                     FROM pembelajaran p 
                     JOIN lembaga l ON l.id_lembaga = p.id_lembaga 
                     JOIN rombel r ON r.id_rombel = p.id_rombel");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "=== JADWAL & PEMBELAJARAN ===\n";
$stmt = $pdo->query("SELECT j.id_jadwal, j.id_pembelajaran, p.id_lembaga, l.nama_lembaga_singkat, r.nama_rombel, j.hari, j.slot_ke 
                     FROM jadwal_pelajaran_item j
                     JOIN pembelajaran p ON p.id_pembelajaran = j.id_pembelajaran
                     JOIN lembaga l ON l.id_lembaga = p.id_lembaga
                     JOIN rombel r ON r.id_rombel = p.id_rombel
                     LIMIT 15");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
