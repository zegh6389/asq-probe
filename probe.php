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
  $env['database.default.username']??'', $env['database.default.password']??'', [PDO::ATTR_TIMEOUT=>10,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$out=[];
try{ $cols=[]; foreach($pdo->query("SHOW FULL COLUMNS FROM sg_credits_logs")->fetchAll(PDO::FETCH_ASSOC) as $x) $cols[]=$x['Field'].':'.$x['Type'].':'.$x['Null'].':'.$x['Key'].':'.($x['Extra']?:'-').':'.($x['Default']===null?'NULL':$x['Default']);
  $out['credits_logs']=$cols;
  $out['credits_logs_count']=$pdo->query("SELECT COUNT(*) c FROM sg_credits_logs")->fetch(PDO::FETCH_ASSOC)['c'];
  $out['credits_logs_sample']=$pdo->query("SELECT * FROM sg_credits_logs ORDER BY insITime DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
}catch(Throwable $e){$out['credits_logs']='ERR '.$e->getMessage();}
try{ $out['agents']=$pdo->query("SELECT agent_id,user_id,sub_account_id,agent_name,is_managed,status,used_voice_seconds FROM sg_agents WHERE agent_id IN (18,23,36,38)")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['agents']='ERR '.$e->getMessage();}
try{ $out['users_credit']=$pdo->query("SELECT userID,email,credit_point,paid_user FROM sg_users WHERE userID IN (14,16,17)")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['users_credit']='ERR '.$e->getMessage();}
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
