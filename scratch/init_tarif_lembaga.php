<?php
define('BASEPATH', 'true');
define('ENVIRONMENT', 'development');
require_once __DIR__ . '/../application/config/database.php';
$db_conf = $db['default'];
$pdo = new PDO("mysql:host={$db_conf['hostname']};dbname={$db_conf['database']};charset=utf8", $db_conf['username'], $db_conf['password']);

$settings = [
    // SMP
    'rate_jam_hadir_smp'           => [5000, 'Honor per JP guru hadir mengajar di SMP'],
    'rate_jam_titip_guru_smp'      => [2500, 'Honor per JP guru asli SMP titip tugas (50%)'],
    'rate_jam_titip_pengganti_smp' => [2500, 'Honor per JP guru/TAS pengganti titip tugas di SMP (50%)'],
    'rate_jam_inval_penuh_smp'     => [5000, 'Honor per JP inval pengganti penuh di SMP (100%)'],

    // SMA
    'rate_jam_hadir_sma'           => [7000, 'Honor per JP guru hadir mengajar di SMA'],
    'rate_jam_titip_guru_sma'      => [3500, 'Honor per JP guru asli SMA titip tugas (50%)'],
    'rate_jam_titip_pengganti_sma' => [3500, 'Honor per JP guru/TAS pengganti titip tugas di SMA (50%)'],
    'rate_jam_inval_penuh_sma'     => [7000, 'Honor per JP inval pengganti penuh di SMA (100%)'],

    // Pondok Pesantren
    'rate_jam_hadir_ponpes'           => [5000, 'Honor per JP guru hadir mengajar di Pondok Pesantren'],
    'rate_jam_titip_guru_ponpes'      => [2500, 'Honor per JP guru asli Ponpes titip tugas (50%)'],
    'rate_jam_titip_pengganti_ponpes' => [2500, 'Honor per JP pengganti titip tugas di Ponpes (50%)'],
    'rate_jam_inval_penuh_ponpes'     => [5000, 'Honor per JP inval pengganti penuh di Ponpes (100%)'],
];

foreach ($settings as $k => $v) {
    $stmt = $pdo->prepare("SELECT id FROM gaji_pengaturan WHERE key_name = ?");
    $stmt->execute([$k]);
    if ($stmt->fetch()) {
        $up = $pdo->prepare("UPDATE gaji_pengaturan SET value = ?, keterangan = ?, updated_at = NOW() WHERE key_name = ?");
        $up->execute([$v[0], $v[1], $k]);
        echo "Updated $k => {$v[0]}\n";
    } else {
        $ins = $pdo->prepare("INSERT INTO gaji_pengaturan (key_name, value, keterangan, updated_at) VALUES (?, ?, ?, NOW())");
        $ins->execute([$k, $v[0], $v[1]]);
        echo "Inserted $k => {$v[0]}\n";
    }
}
echo "SELESAI\n";
