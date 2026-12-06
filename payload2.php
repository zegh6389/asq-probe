<?php
$dir = '/home/u408967787';
$doc = $dir . '/domains/asksquirrel.tech/public_html';
$pers = $dir . '/domains/asksquirrel.tech/.env.persistent';
$rf = $dir . '/.sf_result.json';
$kf = $dir . '/.sf_priv.pem';
if (!is_file($kf)) { echo is_file($rf) ? file_get_contents($rf) : '{"error":"no_key"}'; exit; }
$priv = file_get_contents($kf);
$ct = base64_decode('FhidURaoBR5XIWPg0xGh8mK7UPAo4b6CmxggHWMyKyq827Yn0Pd8v7rRTvJhJMM2z0qoFDgGIzaOih2FstwEwyqjkYH/kiAKmfERNhDp0vf1lo2K65rvjx0M414MNhWPCGj4oTSkpUgPNHS8LymWO16oVk886eciLK2PWR1HKCgL46E/nMlg/UhGs+HhACRuYD0fVCrLkHWr3g1CsGFIj1AR1fZs31WTl3aP7YHDSs7gO+HBKJexHNUzzHL83m+ynP18icixI5RDK58unwQWmxhQGSBcdfZ2SFfeP7ZU1ozscR8lYbZ7W5M1GIPVBH+VxlGw5KTIFp4IIKVEtTlIcA==');
$val = '';
if (!openssl_private_decrypt($ct, $val, $priv, OPENSSL_PKCS1_OAEP_PADDING)) { echo '{"error":"decrypt_failed"}'; exit; }
function env_dec($raw) {
    $raw = trim($raw);
    if ($raw === '') return '';
    if ($raw[0] === '"' || $raw[0] === "'") {
        $q = $raw[0]; $b = ''; $n = strlen($raw);
        for ($i = 1; $i < $n; $i++) {
            $ch = $raw[$i];
            if ($ch === '\\' && $i + 1 < $n) { $b .= $raw[$i + 1]; $i++; continue; }
            if ($ch === $q) break;
            $b .= $ch;
        }
        return $b;
    }
    $p = explode(' #', $raw, 2);
    return rtrim($p[0]);
}
function env_get($t, $k) {
    if ($t === false || $t === null) return null;
    if (preg_match('/^\s*' . preg_quote($k, '/') . '\s*=\s*(.*)$/m', $t, $m)) return env_dec($m[1]);
    return null;
}
function patch($file, $k, $v) {
    $t = @file_get_contents($file);
    if ($t === false) return ['file' => basename($file), 'status' => 'missing'];
    $line = $k . " = '" . $v . "'";
    $pat = '/^\s*' . preg_quote($k, '/') . '\s*=.*$/m';
    if (preg_match($pat, $t)) { $n = preg_replace($pat, $line, $t); $st = 'replaced'; }
    else { $n = rtrim($t, "\n") . "\n" . $line . "\n"; $st = 'appended'; }
    $tmp = $file . '.tmp' . bin2hex(random_bytes(4));
    $ok = (@file_put_contents($tmp, $n) !== false);
    if ($ok) { @chmod($tmp, 0600); $ok = @rename($tmp, $file); }
    if (!$ok) { @unlink($tmp); return ['file' => basename($file), 'status' => 'write_failed']; }
    $b = @file_get_contents($file);
    return ['file' => basename($file), 'status' => $st, 'key_ok' => (env_get($b, $k) === $v), 'bytes' => strlen($b), 'perms' => substr(sprintf('%o', @fileperms($file)), -4)];
}
$out = ['ts' => gmdate('c'), 'php' => PHP_VERSION, 'val_len' => strlen($val), 'steps' => []];
$out['steps'][] = patch($doc . '/.env', 'sendgrid.masterApiKey', $val);
if (is_file($pers)) { $out['steps'][] = patch($pers, 'sendgrid.masterApiKey', $val); }
else {
    $t = @file_get_contents($doc . '/.env');
    $tmp = $pers . '.tmp' . bin2hex(random_bytes(4));
    $ok = (@file_put_contents($tmp, $t) !== false);
    if ($ok) { @chmod($tmp, 0600); $ok = @rename($tmp, $pers); }
    $out['steps'][] = ['file' => '.env.persistent', 'status' => $ok ? 'created' : 'create_failed'];
}
$ch = curl_init('https://api.sendgrid.com/v3/user/profile');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $val]]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);
curl_close($ch);
$out['sendgrid_http'] = $code;
if ($err) $out['sendgrid_err'] = substr($err, 0, 100);
$allok = true;
foreach ($out['steps'] as $s) { if (empty($s['key_ok'])) $allok = false; }
if ($allok && $code === 200) { @unlink($kf); $out['key_removed'] = true; }
file_put_contents($rf, json_encode($out));
echo json_encode($out);
