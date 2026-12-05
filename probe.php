<?php
$e = [];
foreach (file('/home/u408967787/domains/asksquirrel.tech/.env.persistent', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    $l = trim($l);
    if ($l === '' || $l[0] === '#' || strpos($l, '=') === false) { continue; }
    [$k, $v] = explode('=', $l, 2);
    $v = trim($v);
    if (strlen($v) > 1 && ($v[0] === "'" || $v[0] === '"') && substr($v, -1) === $v[0]) { $v = substr($v, 1, -1); }
    $e[trim($k)] = $v;
}
$d = new PDO(
    'mysql:host=' . ($e['database.default.hostname'] ?? 'localhost') . ';dbname=' . ($e['database.default.database'] ?? '') . ';charset=utf8mb4',
    $e['database.default.username'] ?? '',
    $e['database.default.password'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$o = [];
foreach ($d->query('SHOW FULL COLUMNS FROM sg_credits_logs')->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if ($r['Field'] === 'id') { $o['live_id'] = ['type' => $r['Type'], 'key' => $r['Key'], 'extra' => $r['Extra']]; }
}
$d->exec('DROP TABLE IF EXISTS zz_mig_probe');
$d->exec('CREATE TABLE zz_mig_probe (u INT NULL)');
try {
    $d->exec('ALTER TABLE `zz_mig_probe` ADD COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
    foreach ($d->query('SHOW FULL COLUMNS FROM zz_mig_probe')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['Field'] === 'id') { $o['scratch_id'] = ['type' => $r['Type'], 'key' => $r['Key'], 'extra' => $r['Extra']]; }
    }
} catch (Throwable $x) {
    $o['scratch_err'] = $x->getMessage();
}
$d->exec('DROP TABLE IF EXISTS zz_mig_probe');
$o['scratch_dropped'] = true;
echo json_encode($o);
