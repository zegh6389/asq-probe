<?php
$root = dirname(__DIR__);
$env = [];
foreach (file($root.'/.env') as $line) {
    if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/', $line, $m)) {
        $env[$m[1]] = trim($m[2], " \t\n\r\0\x0B\"'");
    }
}
$h = $env['database.default.hostname'] ?? 'localhost';
$u = $env['database.default.username'] ?? '';
$p = $env['database.default.password'] ?? '';
$d = $env['database.default.database'] ?? '';
echo "db=$d host=$h php=".PHP_VERSION."\n";
$my = @new mysqli($h, $u, $p, $d);
if ($my->connect_error) { echo "DB ERR: ".$my->connect_error."\n"; }
else {
    $r = $my->query("SELECT class FROM migrations WHERE class LIKE '%SignWell%' OR class LIKE '%AddAgentSettingsColumns%' OR class LIKE '%FishCallDiagnostics%' OR class LIKE '%AddAgentCallFlowGraph%' OR class LIKE '%WidenSecretColumns%' ORDER BY class");
    $n=0; while ($row = $r->fetch_row()) { echo "MIG ".$row[0]."\n"; $n++; }
    echo "migrations_found=$n\n";
    foreach (['sg_signwell_contracts','sg_signwell_billing','sg_signwell_delivery','sg_agent_call_flow_graph','sg_fish_call_diagnostics'] as $t) {
        $q=$my->query("SHOW TABLES LIKE '".$t."'");
        echo "table $t: ".($q && $q->num_rows ? 'EXISTS' : 'missing')."\n";
    }
}
foreach (['app/Services/CallFlow/CallFlowCompiler.php','app/Controllers/ContractsController.php','public/cdn/call_flow_editor.js','vendor/autoload.php'] as $f) {
    printf("file %s %s\n", $f, is_file($root.'/'.$f) ? filesize($root.'/'.$f) : 'MISSING');
}
$ctx = stream_context_create(['http'=>['timeout'=>20,'ignore_errors'=>true]]);
$body = @file_get_contents('https://asksquirrel.tech/', false, $ctx);
$code = $http_response_header[0] ?? 'no headers';
echo "SELF GET: $code len=".strlen((string)$body)."\n";
echo "title: ".substr(strip_tags((string)$body),0,0);
if (preg_match('/<title>(.*?)<\/title>/is', (string)$body, $m)) echo "TITLE ".trim($m[1])."\n";
