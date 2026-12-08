<?php
// One-shot: copy rel67 (branch feat/agent-audit-fish) over docroot.
// Deletes nothing. Every file it overwrites is first copied to _bk_pre67_<ts>/.
$TOKEN = 'k7r2q9x4';
if (PHP_SAPI !== 'cli' && ($_GET['t'] ?? '') !== $TOKEN) { http_response_code(403); exit('no'); }

$base = '/home/u408967787/domains/asksquirrel.tech';
$src  = "$base/public_html/rel67";
$dst  = "$base/public_html";
if (!is_dir($src)) $src = "$base/rel67"; // fallback
$bk   = "$base/_bk_pre67_" . date('Ymd_His');

$dirs = ['app', 'cdn', 'public', 'tools', 'vendor'];
$root = ['index.php', 'spark', 'composer.json', 'composer.lock', '.htaccess', 'robots.txt', '.user.ini'];
$deny = ['/.git/', '/writable/', '/uploads/', '/node_modules/', '/rel67/', '/relseo/', '/asqprobe/', '/pv-efbde297/', '/_bk_pre67_'];

$st = ['new' => 0, 'upd' => 0, 'same' => 0, 'dirs' => 0, 'bytes' => 0, 'errors' => []];

function put($s, $d, &$st, $bk) {
    if (is_dir($d)) { $st['errors'][] = "dest is dir: $d"; return; }
    if (file_exists($d)) {
        if (filesize($d) === filesize($s) && md5_file($d) === md5_file($s)) { $st['same']++; return; }
        @mkdir(dirname("$bk/$d"), 0755, true);
        @copy($d, "$bk/$d");
        $st['upd']++;
    } else {
        @mkdir(dirname($d), 0755, true);
        $st['new']++;
    }
    if (!@copy($s, $d)) $st['errors'][] = "copy fail: $d";
    else $st['bytes'] += filesize($d);
}

if (!is_dir($src)) { echo json_encode(['fatal' => "missing $src"]); exit; }
$head = trim(@file_get_contents("$src/.git/HEAD"));
if (strpos($head, 'ref:') === 0) $head = trim(@file_get_contents("$src/.git/" . substr($head, 5)));

foreach ($dirs as $d) {
    $sd = "$src/$d";
    if (!is_dir($sd)) { $st['errors'][] = "no src dir $d"; continue; }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sd, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        $p = $f->getPathname();
        $rel = substr($p, strlen($src));
        foreach ($deny as $bad) if (strpos($rel, $bad) !== false) continue 2;
        if ($f->isDir()) { $t = "$dst$rel"; if (!is_dir($t)) { @mkdir($t, 0755, true); $st['dirs']++; } continue; }
        put($p, "$dst$rel", $st, $bk);
    }
}
foreach ($root as $r) {
    if (is_file("$src/$r")) put("$src/$r", "$dst/$r", $st, $bk);
}

if (function_exists('opcache_reset')) opcache_reset();
echo json_encode(['head' => $head, 'backup' => $bk, 'stats' => $st], JSON_PRETTY_PRINT);
