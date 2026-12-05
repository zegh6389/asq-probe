<?php
$env=[]; foreach(['/home/u408967787/domains/asksquirrel.tech/.env.persistent'] as $c){ if(@is_readable($c)){$envFile=$c;break;} }
foreach(@file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){
  $l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false) continue;
  list($k,$v)=explode('=',$l,2); $k=trim($k); $v=trim($v);
  if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0]) $v=substr($v,1,-1);
  $env[$k]=$v;
}
$pdo=new PDO("mysql:host=".($env['database.default.hostname']??'localhost').";dbname=".($env['database.default.database']??'').";charset=utf8mb4",
  $env['database.default.username']??'', $env['database.default.password']??'', [PDO::ATTR_TIMEOUT=>10,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$out=[];
$out['cols']=array_map(fn($c)=>$c['Field'].':'.$c['Type'], $pdo->query("SHOW COLUMNS FROM sg_voice_fish_call_events")->fetchAll(PDO::FETCH_ASSOC));
$out['count']=$pdo->query("SELECT COUNT(*) c FROM sg_voice_fish_call_events")->fetch(PDO::FETCH_ASSOC)['c'];
$out['sample']=$pdo->query("SELECT * FROM sg_voice_fish_call_events ORDER BY event_time DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
