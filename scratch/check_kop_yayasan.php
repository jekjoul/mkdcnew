<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

echo "=== LEMBAGA ===\n";
$stmt = $pdo->query("SELECT * FROM lembaga");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "=== SETTINGS ===\n";
$stmt = $pdo->query("SELECT * FROM settings");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
