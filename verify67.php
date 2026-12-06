<?php
error_reporting(E_ALL); ini_set('display_errors','1');
$root = dirname(__DIR__);
echo "php=".PHP_VERSION." mysqli=".(extension_loaded('mysqli')?'yes':'no')." pdo_mysql=".(extension_loaded('pdo_mysql')?'yes':'no')."\n";
$env=[];
foreach (@file($root.'/.env') ?: [] as $line) {
  if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/',$line,$m)) $env[$m[1]]=trim($m[2]," \t\n\r\0\x0B\"'");
}
echo "env_keys=".count($env)." db=".($env['database.default.database']??'?')." host=".($env['database.default.hostname']??'?')." user=".($env['database.default.username']??'?')."\n";
try {
  $my = new mysqli($env['database.default.hostname']??'localhost', $env['database.default.username']??'', $env['database.default.password']??'', $env['database.default.database']??'');
  echo "connected\n";
  $r=$my->query("SELECT class FROM migrations ORDER BY id DESC LIMIT 12");
  while($row=$r->fetch_row()) echo "MIG ".$row[0]."\n";
  foreach(['sg_signwell_contracts','sg_signwell_billing','sg_signwell_delivery','sg_agent_call_flow_graph','sg_fish_call_diagnostics'] as $t){
    $q=$my->query("SHOW TABLES LIKE '".$t."'"); echo "table $t ".(($q&&$q->num_rows)?'EXISTS':'missing')."\n";
  }
} catch (Throwable $e) { echo "DBEXC ".$e->getMessage()."\n"; }
foreach(['app/Services/CallFlow/CallFlowCompiler.php','app/Controllers/ContractsController.php','public/cdn/call_flow_editor.js','vendor/autoload.php'] as $f){
  printf("file %s %s\n",$f,is_file($root.'/'.$f)?filesize($root.'/'.$f):'MISSING');
}
$ctx=stream_context_create(['http'=>['timeout'=>25,'ignore_errors'=>true,'follow_location'=>1]]);
$body=@file_get_contents('https://asksquirrel.tech/',false,$ctx);
echo "self_headers=".json_encode($http_response_header ?? [])."\n";
echo "self_len=".strlen((string)$body)."\n";
if(preg_match('/<title>(.*?)<\/title>/is',(string)$body,$m)) echo "TITLE ".trim($m[1])."\n";
