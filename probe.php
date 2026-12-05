<?php
// read-only: fish schema + migrations
$env=[]; $cands=['/home/u408967787/domains/asksquirrel.tech/.env.persistent','/home/u408967787/domains/asksquirrel.tech/public_html/.env'];
$envFile=null; foreach($cands as $c){ if(@is_readable($c)){$envFile=$c;break;} }
if($envFile) foreach(@file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){
  $l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false) continue;
  list($k,$v)=explode('=',$l,2); $k=trim($k); $v=trim($v);
  if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0]) $v=substr($v,1,-1);
  $env[$k]=$v;
}
$pdo=new PDO("mysql:host=".($env['database.default.hostname']??'localhost').";dbname=".($env['database.default.database']??'').";charset=utf8mb4",
  $env['database.default.username']??'', $env['database.default.password']??'', [PDO::ATTR_TIMEOUT=>10,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$out=[];
$tables=['sg_voice_fish_call_events','sg_voice_fish_bindings','sg_voice_provider_migrations','sg_voice_fish_widget_sessions','sg_voice_fish_activity','sg_voice_fish_routes','sg_conversations'];
foreach($tables as $t){
  $cols=[]; $idx=[];
  try{
    foreach($pdo->query("SHOW FULL COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[]=$c['Field'].':'.$c['Type'].':'.$c['Null'].':'.$c['Key'].':'.($c['Default']===null?'NULL':$c['Default']);
    foreach($pdo->query("SHOW INDEX FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $i) $idx[]=$i['Key_name'].'('.$i['Column_name'].') u='.$i['Non_unique'];
    $out[$t]=['cols'=>$cols,'idx'=>$idx];
  }catch(Throwable $e){ $out[$t]=['error'=>$e->getMessage()]; }
}
$mig=[];
try{ foreach($pdo->query("SELECT * FROM sg_migrations ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC) as $r) $mig[]=$r; }catch(Throwable $e){ $mig=['err'=>$e->getMessage()]; }
$out['migrations']=$mig;
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
