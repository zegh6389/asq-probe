<?php
// read-only diagnostics: reproduce event insert in a rolled-back transaction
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
$out['now']=date('c');
$out['php_tz']=date_default_timezone_get();
try{ $row=$pdo->query("SELECT NOW() n, @@system_time_zone stz, @@session.time_zone tz, @@sql_mode m, @@version v")->fetch(PDO::FETCH_ASSOC); $out['db']=$row; }catch(Throwable $e){ $out['db']='ERR '.$e->getMessage(); }
// triggers
try{ $out['triggers']=$pdo->query("SELECT TRIGGER_NAME,EVENT_MANIPULATION,EVENT_OBJECT_TABLE FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['triggers']='ERR '.$e->getMessage();}
// test event insert rolled back
$pdo->beginTransaction();
try{
  $evt='evt_'.bin2hex(random_bytes(16));
  $sql="INSERT IGNORE INTO sg_voice_fish_call_events (event_id,agent_id,draft_reference,session_id,event_name,event_time,dial_status,suspected_voicemail) VALUES (?,?,?,?,?,?,?,?)";
  $st=$pdo->prepare($sql);
  $st->execute([$evt,14,'c6b89a00c02e3f7a9d1b5e8c4a7f2d31','sess_probe_'.bin2hex(random_bytes(4)),'call.ended','2026-12-05 12:00:00.000000','answered',null]);
  $out['event_insert']=['ok'=>true,'rowCount'=>$st->rowCount(),'warnings'=>$pdo->query('SHOW WARNINGS')->fetchAll(PDO::FETCH_ASSOC)];
}catch(Throwable $e){ $out['event_insert']=['ok'=>false,'err'=>$e->getMessage(),'code'=>$e->getCode()]; }
$pdo->rollBack();
// activity upsert test rolled back
$pdo->beginTransaction();
try{
  $sql="INSERT INTO sg_voice_fish_activity (session_id,user_id,sub_account_id,agent_id,channel,occurred_at,duration_ms,ended_reason,source_priority)
        VALUES (?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE occurred_at=VALUES(occurred_at)";
  $st=$pdo->prepare($sql);
  $st->execute(['fish:sess_probe_'.bin2hex(random_bytes(4)),17,null,38,'voice','2026-12-05 12:00:00',19000,'llm_endpoint_failure',3]);
  $out['activity_insert']=['ok'=>true,'rowCount'=>$st->rowCount()];
}catch(Throwable $e){ $out['activity_insert']=['ok'=>false,'err'=>$e->getMessage(),'code'=>$e->getCode()]; }
$pdo->rollBack();
// schema of messages/conversations
foreach(['sg_messages','sg_conversations','sg_voice_fish_widget_sessions'] as $t){
  try{ $c=[]; foreach($pdo->query("SHOW FULL COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $x) $c[]=$x['Field'].':'.$x['Type'].':'.$x['Null'].':'.$x['Key']; $out['cols'][$t]=$c; }catch(Throwable $e){ $out['cols'][$t]='ERR '.$e->getMessage(); }
}
// today widget sessions + bindings snapshot
try{ $out['widget_recent']=$pdo->query("SELECT reference,agent_id,user_id,sub_account_id,started_at,ended_at FROM sg_voice_fish_widget_sessions ORDER BY id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['widget_recent']='ERR '.$e->getMessage();}
try{ $out['bindings']=$pdo->query("SELECT agent_id,owner_id,workspace_id,fish_agent_id,reference,activated_at,retired_at FROM sg_voice_fish_bindings ORDER BY agent_id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['bindings']='ERR '.$e->getMessage();}
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
