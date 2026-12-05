<?php
$res=['step'=>'start'];
try{
  $env=[]; $envFile=null;
  foreach(['/home/u408967787/domains/asksquirrel.tech/.env.persistent','/home/u408967787/domains/asksquirrel.tech/.env','/home/u408967787/domains/asksquirrel.tech/public_html/../.env'] as $c){ if(@is_readable($c)){$envFile=$c;break;} }
  $res['env_file']=$envFile;
  if($envFile) foreach(@file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){
    $l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false) continue;
    list($k,$v)=explode('=',$l,2); $k=trim($k); $v=trim($v);
    if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0]) $v=substr($v,1,-1);
    $env[$k]=$v;
  }
  $host=$env['database.default.hostname']??'localhost';
  $dbn=$env['database.default.database']??'';
  $res['db']=$dbn.'@'.$host;
  $pdo=new PDO("mysql:host=$host;dbname=$dbn;charset=utf8mb4", $env['database.default.username']??'', $env['database.default.password']??'', [PDO::ATTR_TIMEOUT=>10,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $out=[];
  $out['tables']=$pdo->query("SELECT TABLE_NAME,CREATE_TIME,UPDATE_TIME,TABLE_ROWS,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'sg_credits_logs%'")->fetchAll(PDO::FETCH_ASSOC);
  $out['create']=$pdo->query("SHOW CREATE TABLE sg_credits_logs")->fetch(PDO::FETCH_NUM)[1];
  $mig=$pdo->query("SELECT version,class,FROM_UNIXTIME(time) t FROM sg_migrations ORDER BY id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
  $out['migrations']=$mig;
  $out['ids']=$pdo->query("SELECT id,userID,credits,log,created_at FROM sg_credits_logs ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
  $res['data']=$out;
}catch(Throwable $e){
  $res['error']=get_class($e).': '.$e->getMessage();
}
$txt=json_encode($res, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
@file_put_contents(__DIR__.'/out.txt',$txt);
echo $txt;
