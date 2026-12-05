<?php
$env=[]; $cands=['/home/u408967787/domains/asksquirrel.tech/.env.persistent'];
foreach($cands as $c){ if(@is_readable($c)){$envFile=$c;break;} }
if(!empty($envFile)) foreach(@file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){
  $l=trim($l); if($l===''||$l[0]==='#'||strpos($l,'=')===false) continue;
  list($k,$v)=explode('=',$l,2); $k=trim($k); $v=trim($v);
  if(strlen($v)>1&&($v[0]==='"'||$v[0]==="'")&&substr($v,-1)===$v[0]) $v=substr($v,1,-1);
  $env[$k]=$v;
}
$pdo=new PDO("mysql:host=".($env['database.default.hostname']??'localhost').";dbname=".($env['database.default.database']??'').";charset=utf8mb4",
  $env['database.default.username']??'', $env['database.default.password']??'', [PDO::ATTR_TIMEOUT=>15,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$out=[];
// backup
try{ $pdo->exec("CREATE TABLE IF NOT EXISTS sg_credits_logs_bak_20261205 AS SELECT * FROM sg_credits_logs"); $out['backup']='ok'; }catch(Throwable $e){ $out['backup']='ERR '.$e->getMessage(); }
// check existing id column
$has=false; foreach($pdo->query("SHOW COLUMNS FROM sg_credits_logs")->fetchAll(PDO::FETCH_ASSOC) as $c){ if($c['Field']==='id') $has=true; }
$out['had_id']=$has;
if(!$has){
  try{
    $pdo->exec("ALTER TABLE sg_credits_logs ADD COLUMN id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
    $out['alter']='ok';
  }catch(Throwable $e){ $out['alter']='ERR '.$e->getMessage(); }
}else{ $out['alter']='skipped'; }
// verify
try{ $out['cols']=array_map(fn($c)=>$c['Field'].':'.$c['Type'].':'.$c['Key'].':'.$c['Extra'], $pdo->query("SHOW COLUMNS FROM sg_credits_logs")->fetchAll(PDO::FETCH_ASSOC)); }catch(Throwable $e){ $out['cols']='ERR '.$e->getMessage(); }
// test insert + insertID then rollback
$pdo->beginTransaction();
try{
  $st=$pdo->prepare("INSERT INTO sg_credits_logs (userID, credits, call_type, log, insITime) VALUES (?,?,?,?,?)");
  $st->execute([14, 0.01, 'voice', 'insertid probe', (string)time()]);
  $out['test_insert_id']=(int)$pdo->lastInsertId();
}catch(Throwable $e){ $out['test_insert_id']='ERR '.$e->getMessage(); }
$pdo->rollBack();
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
