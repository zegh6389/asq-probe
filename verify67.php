<?php
$root = dirname(__DIR__);
$env=[];
foreach (@file($root.'/.env') ?: [] as $line) if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/',$line,$m)) $env[$m[1]]=trim($m[2]," \t\n\r\0\x0B\"'");
$pfx = $env['database.default.DBPrefix'] ?? 'sg_';
try {
  $my=new mysqli($env['database.default.hostname']??'localhost',$env['database.default.username']??'',$env['database.default.password']??'',$env['database.default.database']??'');
  echo "prefix=$pfx\n";
  $r=$my->query("SELECT class FROM {$pfx}migrations ORDER BY id DESC LIMIT 10");
  while($row=$r->fetch_row()) echo "MIG ".$row[0]."\n";
  foreach(['signwell_contracts','signwell_billing','signwell_delivery','agent_call_flow_graph','fish_call_diagnostics'] as $t){
    $q=$my->query("SHOW TABLES LIKE '".$pfx.$t."'"); echo "table $pfx$t ".(($q&&$q->num_rows)?'EXISTS':'missing')."\n";
  }
  $q=$my->query("SHOW COLUMNS FROM {$pfx}agents LIKE '%call_flow%'");
  while($q && ($c=$q->fetch_assoc())) echo "col sg_agents.".$c['Field']." ".$c['Type']."\n";
} catch (Throwable $e) { echo "DBEXC ".$e->getMessage()."\n"; }
function probe($u){ $ctx=stream_context_create(['http'=>['timeout'=>20,'ignore_errors'=>true,'follow_location'=>0]]); $b=@file_get_contents($u,false,$ctx); $h=$http_response_header[0]??'?'; echo "PROBE $u -> $h len=".strlen((string)$b)."\n"; }
probe('https://asksquirrel.tech/contracts');
probe('https://asksquirrel.tech/cdn/call_flow_editor.js');
probe('https://asksquirrel.tech/public/cdn/call_flow_editor.js');
probe('https://asksquirrel.tech/nonexistent-control-9f3a');
