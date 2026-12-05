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
try{ $out['widgets']=$pdo->query("SELECT reference,binding_reference,owner_id,agent_id,expires_at,ended_at FROM sg_voice_fish_widget_sessions ORDER BY expires_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['widgets']='ERR '.$e->getMessage();}
try{ $out['settle']=$pdo->query("SELECT * FROM sg_voice_fish_settlements ORDER BY settled_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['settle']='ERR '.$e->getMessage();}
try{ $out['events_max']=$pdo->query("SELECT agent_id, MAX(event_time) mx, COUNT(*) c FROM sg_voice_fish_call_events GROUP BY agent_id ORDER BY mx DESC")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['events_max']='ERR '.$e->getMessage();}
try{ $out['activity']=$pdo->query("SELECT * FROM sg_voice_fish_activity ORDER BY occurred_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['activity']='ERR '.$e->getMessage();}
try{ $out['agents']=$pdo->query("SELECT agent_id,user_id,sub_account_id,agent_type,agent_name,voice_runtime,status FROM sg_agents WHERE agent_id IN (23,36,38,39)")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['agents']='ERR '.$e->getMessage();}
try{ $out['conv_today']=$pdo->query("SELECT conversation_id,agent_id,channel,external_session_id,created_at FROM sg_conversations ORDER BY conversation_id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['conv_today']='ERR '.$e->getMessage();}
try{ $r=$pdo->query("SHOW GLOBAL STATUS LIKE 'Com_insert%'")->fetchAll(PDO::FETCH_ASSOC); $out['status_insert']=$r; }catch(Throwable $e){$out['status_insert']='ERR '.$e->getMessage();}
try{ $out['err_summary']=$pdo->query("SELECT ERROR_NUMBER,ERROR_NAME,SUM_ERROR_RAISED raised FROM performance_schema.events_errors_summary_global_by_error WHERE SUM_ERROR_RAISED>0 ORDER BY SUM_ERROR_RAISED DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$out['err_summary']='ERR '.$e->getMessage();}
echo json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
