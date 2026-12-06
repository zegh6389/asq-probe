<?php
$root = dirname(__DIR__);
function rmrf($p){
  if (is_link($p)) return @unlink($p);
  if (is_dir($p)) { foreach (scandir($p) as $n) { if ($n==='.'||$n==='..') continue; rmrf("$p/$n"); } return @rmdir($p); }
  return @unlink($p);
}
echo "rel67=".(is_dir($root.'/rel67')?'present':'absent')."\n";
echo "delete=".(rmrf($root.'/rel67')?'ok':'fail')."\n";
$env=[];
foreach (@file($root.'/.env') ?: [] as $line) if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/',$line,$m)) $env[$m[1]]=trim($m[2]," \t\n\r\0\x0B\"'");
$pfx=$env['database.default.DBPrefix']??'sg_';
try{
  $my=new mysqli($env['database.default.hostname']??'localhost',$env['database.default.username']??'',$env['database.default.password']??'',$env['database.default.database']??'');
  foreach(['signwell_templates','signwell_documents','voice_fish_call_events'] as $t){
    $q=$my->query("SHOW TABLES LIKE '".$pfx.$t."'"); echo "table $pfx$t ".(($q&&$q->num_rows)?'EXISTS':'missing')."\n";
  }
}catch(Throwable $e){ echo "DBEXC ".$e->getMessage()."\n"; }
@unlink(__FILE__);
echo "self_deleted\n";
