<?php
// read-only diagnostics: schema census + recent call-log rows
$env = [];
$cands = [
  '/home/u408967787/domains/asksquirrel.tech/.env.persistent',
  '/home/u408967787/domains/asksquirrel.tech/public_html/.env',
  __DIR__.'/../.env',
  __DIR__.'/.env',
];
$envFile = null;
foreach ($cands as $c) { if (@is_readable($c)) { $envFile = $c; break; } }
if ($envFile) {
  foreach (@file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
    list($k, $v) = explode('=', $line, 2);
    $k = trim($k); $v = trim($v);
    if (strlen($v) > 1 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) $v = substr($v, 1, -1);
    $env[$k] = $v;
  }
}
$host = $env['database.default.hostname'] ?? 'localhost';
$user = $env['database.default.username'] ?? '';
$pass = $env['database.default.password'] ?? '';
$db   = $env['database.default.database'] ?? '';
$out = ['ts' => gmdate('c'), 'env_file' => $envFile, 'dbhost' => $host, 'db' => $db, 'dbuser' => $user];
try {
  $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass,
    [PDO::ATTR_TIMEOUT => 10, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Throwable $e) {
  echo json_encode($out + ['error' => 'connect: ' . $e->getMessage()], JSON_PRETTY_PRINT);
  exit;
}
$tables = [];
foreach ($pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM) as $r) $tables[] = $r[0];
sort($tables);
$out['table_count'] = count($tables);
$out['all_tables'] = $tables;

function pick_order_col(array $cols) {
  $pref = ['created_at','createdAt','created','date_created','timestamp','call_started_at','started_at','start_time','created_on','datetime','time','id','ID'];
  foreach ($pref as $p) foreach ($cols as $c) if (strcasecmp($c, $p) === 0) return $c;
  return null;
}

$matches = [];
foreach ($tables as $t) {
  if (!preg_match('/(call|vapi|voice|transcript|record|phone|sms|conversation)/i', $t)) continue;
  $info = ['columns' => []];
  try {
    $info['rows'] = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    $cols = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[] = $c['Field'];
    $info['columns'] = $cols;
    $ord = pick_order_col($cols);
    $sql = "SELECT * FROM `$t`" . ($ord ? " ORDER BY `$ord` DESC" : "") . " LIMIT 5";
    $rows = [];
    foreach ($pdo->query($sql, PDO::FETCH_ASSOC) as $row) {
      $clipped = [];
      foreach ($row as $k => $v) {
        if (is_string($v) && strlen($v) > 300) $v = substr($v, 0, 300) . '...[' . strlen($v) . 'b]';
        $clipped[$k] = $v;
      }
      $rows[] = $clipped;
    }
    $info['order_by'] = $ord;
    $info['last_rows'] = $rows;
  } catch (Throwable $e) {
    $info['error'] = $e->getMessage();
  }
  $matches[$t] = $info;
}
$out['call_related'] = $matches;
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
