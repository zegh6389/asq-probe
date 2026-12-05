<?php
$env=[]; foreach(['/home/u408967787/domains/asksquirrel.tech/.env.persistent'] as $c){ if(@is_readable($c)){$envFile=$c;break;} }
if(!empty($envFile)) foreach(@file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){
  $l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false) continue;
  list($k,$v)=explode('=',$l,2); $k=trim($k); $v=trim($v);
  if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0]) $v=substr($v,1,-1);
  $env[$k]=$v;
}
$pdo=new PDO("mysql:host=".($env['database.default.hostname']??'localhost').";dbname=".($env['database.default.database']??'').";charset=utf8mb4",
  $env['database.default.username']??'', $env['database.default.password']??'', [PDO::ATTR_TIMEOUT=>10,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$out=[];
$t=$pdo->query("SELECT TABLE_NAME,CREATE_TIME,UPDATE_TIME,TABLE_ROWS,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('sg_credits_logs','sg_credits_logs_bak_20261205')")->fetchAll(PDO::FETCH_ASSOC);
$out['tables']=$t;
$out['create']=$pdo->query("SHOW CREATE TABLE sg_credits_logs")->fetch(PDO::FETCH_NUM)[1];
$out['indexes']=$pdo->query("SHOW INDEX FROM sg_credits_logs")->fetchAll(PDO::FETCH_ASSOC);
$mig=$pdo->query("SELECT version,migration,FROM_UNIXTIME(time) t FROM sg_migrations ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
$out['migrations']=$mig;
$out['ids']=$pdo->query("SELECT id,userID,credits,log,created_at FROM sg_credits_logs ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
